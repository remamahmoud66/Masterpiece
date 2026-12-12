<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Basket;
use App\Models\CardDesign;
use App\Models\Product;
use App\Models\ReadyMadeBasket;
use App\Services\CardDesignerService;
use App\Services\CartService;
use App\Support\SvgDrawing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The gift being built. Every action returns the fresh summary
 * (prices calculated by the server) so the summary box always matches.
 */
class CartController extends Controller
{
    public function __construct(private CartService $cart) {}

    public function show()
    {
        return response()->json($this->cart->summary());
    }

    // PUT /api/cart/basket {basket_id}
    public function basket(Request $request)
    {
        $data = $request->validate(['basket_id' => 'required|integer|exists:baskets,id']);
        $this->cart->setBasket(Basket::findOrFail($data['basket_id']));

        return response()->json($this->cart->summary());
    }

    // PUT /api/cart/items/{product} {quantity}
    public function item(Request $request, Product $product)
    {
        $data = $request->validate(['quantity' => 'required|integer|min:0|max:30']);
        $this->cart->setItem($product, $data['quantity']);

        return response()->json($this->cart->summary());
    }

    public function removeItem(Product $product)
    {
        $this->cart->setItem($product, 0);

        return response()->json($this->cart->summary());
    }

    // "Order as it is" from the home page
    public function readyMade(ReadyMadeBasket $readyMade)
    {
        $this->cart->loadReadyMade($readyMade);

        return response()->json($this->cart->summary());
    }

    // Load a basket suggested by the AI assistant: {basket_id, items: [{id, quantity}]}
    public function load(Request $request)
    {
        $data = $request->validate([
            'basket_id' => 'required|integer|exists:baskets,id',
            'items' => 'required|array|max:20',
            'items.*.id' => 'required|integer|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1|max:10',
        ]);

        $card = $this->cart->get()['card'];
        $this->cart->clear();
        if ($card) {
            $this->cart->setCard($card);
        }

        $this->cart->setBasket(Basket::findOrFail($data['basket_id']));
        foreach ($data['items'] as $row) {
            $this->cart->setItem(Product::findOrFail($row['id']), $row['quantity']);
        }

        return response()->json($this->cart->summary());
    }

    /**
     * POST /api/cart/card
     * Template card: card_design_id + message + optional handwriting (PNG data URL).
     * AI card: source=ai + design (from /api/cards/ai-design).
     */
    public function card(Request $request)
    {
        $data = $request->validate([
            'source' => 'required|in:template,ai',
            'card_design_id' => 'required_if:source,template|nullable|integer|exists:card_designs,id',
            'sender_name' => 'nullable|string|max:80',
            'message' => 'nullable|string|max:400',
            'drawing' => 'nullable|string|max:3000000',
            'design' => 'required_if:source,ai|nullable|array',
            'design.paper' => ['nullable', 'string', 'regex:/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/'],   // a real colour only: it is written into the SVG
            'design.ink' => ['nullable', 'string', 'regex:/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/'],   // a real colour only: it is written into the SVG
            'design.accent' => ['nullable', 'string', 'regex:/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/'],   // a real colour only: it is written into the SVG
            'design.motif' => 'nullable|in:custom,' . implode(',', CardDesignerService::MOTIFS),
            'design.drawing' => 'nullable|string|max:40000',
            'design.border' => 'nullable|in:' . implode(',', CardDesignerService::BORDERS),
            'design.layout' => 'nullable|in:' . implode(',', CardDesignerService::LAYOUTS),
            'design.pattern' => 'nullable|in:' . implode(',', CardDesignerService::PATTERNS),
            'design.font' => 'nullable|in:' . implode(',', CardDesignerService::FONTS),
            'design.headline' => 'nullable|string|max:40',
        ]);

        if (empty($data['message']) && empty($data['drawing'])) {
            return response()->json(['message' => __('Write a message or draw on the card first.'),
                'errors' => ['message' => [__('Write a message or draw on the card first.')]]], 422);
        }

        if ($data['source'] === 'template') {
            $design = CardDesign::findOrFail($data['card_design_id']);
            abort_unless($design->is_active, 422, __('This card is not available.'));
        }

        $card = [
            'source' => $data['source'],
            'card_design_id' => $data['source'] === 'template' ? (int) $data['card_design_id'] : null,
            'sender_name' => $data['sender_name'] ?? null,
            'message' => isset($data['message']) ? strip_tags($data['message']) : null,
            'drawing_path' => $this->saveDrawing($data['drawing'] ?? null),
            'design' => $data['source'] === 'ai' ? $this->safeDesign($data['design']) : null,
            // changing the card keeps the voice message already recorded
            'voice_path' => $this->cart->get()['card']['voice_path'] ?? null,
        ];

        $this->cart->setCard($card);

        return response()->json($this->cart->summary());
    }

    // The sender records their voice; it plays when the recipient opens the card.
    public function voice(Request $request)
    {
        $request->validate([
            'voice' => 'required|file|max:3072|mimetypes:audio/webm,video/webm,audio/ogg,audio/mp4,video/mp4,audio/mpeg,audio/wav,audio/x-wav,audio/aac,audio/x-m4a',
        ], [], ['voice' => __('voice message')]);

        $card = $this->cart->get()['card'];
        if (! $card) {
            return response()->json(['message' => __('Choose your card first, then add your voice.')], 422);
        }
        $this->ensureRoom();

        if (! empty($card['voice_path'])) {
            Storage::disk('public')->delete($card['voice_path']);   // replace the old recording
        }

        $file = $request->file('voice');
        $ext = in_array($file->extension(), ['webm', 'ogg', 'mp4', 'm4a', 'mp3', 'wav', 'aac'], true) ? $file->extension() : 'webm';
        $path = $file->storeAs('cards/tmp', 'voice-' . Str::uuid() . '.' . $ext, 'public');

        $this->cart->setVoice($path);

        return response()->json($this->cart->summary());
    }

    public function removeVoice()
    {
        $card = $this->cart->get()['card'];
        if (! empty($card['voice_path'])) {
            Storage::disk('public')->delete($card['voice_path']);
        }
        $this->cart->setVoice(null);

        return response()->json($this->cart->summary());
    }

    public function removeCard()
    {
        $this->cart->removeCard();

        return response()->json($this->cart->summary());
    }

    public function clear()
    {
        $this->cart->clear();

        return response()->json($this->cart->summary());
    }

    /**
     * The design comes back from the browser, so it is never stored as sent: only the known keys are kept
     * and an AI drawing is rebuilt shape by shape (App\Support\SvgDrawing) before it can be shown to anyone.
     */
    private function safeDesign(array $design): array
    {
        $keep = array_intersect_key($design, array_flip(['paper', 'ink', 'accent', 'motif', 'layout', 'pattern', 'border', 'font', 'headline', 'message', 'drawing']));
        $keep['headline'] = isset($keep['headline']) ? strip_tags((string) $keep['headline']) : null;
        $keep['message'] = isset($keep['message']) ? strip_tags((string) $keep['message']) : null;
        $keep['drawing'] = SvgDrawing::clean($keep['drawing'] ?? null);
        if (($keep['motif'] ?? null) === 'custom' && ! $keep['drawing']) {
            $keep['motif'] = 'confetti';
        }

        return $keep;
    }

    // The handwriting comes as "data:image/png;base64,...". We check it IS a PNG before saving.
    private function saveDrawing(?string $dataUrl): ?string
    {
        if (! $dataUrl || ! str_starts_with($dataUrl, 'data:image/png;base64,')) {
            return null;
        }
        $this->ensureRoom();

        $binary = base64_decode(substr($dataUrl, strlen('data:image/png;base64,')), true);
        if ($binary === false || strlen($binary) > 2 * 1024 * 1024 || ! str_starts_with($binary, "\x89PNG")) {
            return null;
        }

        $path = 'cards/tmp/' . Str::uuid() . '.png';
        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    /**
     * The temporary folder has a size limit (config salla.temp_uploads_mb). Its size is measured at most every
     * 5 minutes (counting thousands of files on every upload would be slow). Full = a polite "try later".
     */
    private function ensureRoom(): void
    {
        $bytes = Cache::remember('cards-tmp-bytes', 300, function () {
            $disk = Storage::disk('public');

            return array_sum(array_map(fn ($file) => $disk->size($file), $disk->files('cards/tmp')));
        });

        abort_if($bytes >= config('salla.temp_uploads_mb') * 1024 * 1024, 503, __('Uploads are paused for a little while. Please try again later.'));
    }
}
