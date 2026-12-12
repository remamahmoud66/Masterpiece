<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Basket;
use App\Models\BasketType;
use App\Models\CardCategory;
use App\Models\Category;
use App\Models\Image;
use App\Models\Occasion;
use App\Models\Order;
use App\Models\OrderCard;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ReadyMadeBasket;
use App\Services\CartService;
use App\Services\StripeService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * What each React page needs to draw itself (GET /api/pages/...): its filters, its product, its order.
 * The lists inside the pages still come from the catalogue API (/api/baskets, /api/products, /api/cards).
 */
class PageController extends Controller
{
    private const BASKET_ICONS = ['wicker' => 'bi-basket', 'wooden' => 'bi-box2', 'gift-boxes' => 'bi-gift'];

    private const CARD_ICONS = [
        'birthday' => 'bi-balloon', 'love' => 'bi-heart', 'friends' => 'bi-people', 'thank-you' => 'bi-flower2',
        'get-well' => 'bi-bandaid', 'congratulations' => 'bi-stars', 'formal' => 'bi-briefcase',
    ];

    // Step 1: the basket types
    public function baskets()
    {
        return response()->json([
            'types' => BasketType::orderBy('sort_order')->get()->map(fn ($t) => [
                'slug' => $t->slug, 'name' => $t->localized('name'), 'icon' => self::BASKET_ICONS[$t->slug] ?? 'bi-box',
            ]),
        ]);
    }

    // Step 2: the product categories
    public function products()
    {
        return response()->json([
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->get()->map(fn ($c) => [
                'slug' => $c->slug, 'name' => $c->localized('name'), 'icon' => $c->icon,
            ]),
        ]);
    }

    // A product page: big photos, details, and suggestions from real orders.
    public function product(Product $product)
    {
        abort_unless($product->is_active, 404);
        $product->load('images', 'category');

        // "Customers also added": products bought in the same orders
        // counted by the database (one query, 4 rows back), not by loading every order line into PHP
        $alsoIds = OrderItem::whereIn('order_id', OrderItem::select('order_id')->where('product_id', $product->id))
            ->where('product_id', '!=', $product->id)
            ->groupBy('product_id')
            ->orderByRaw('count(*) desc')->orderBy('product_id')
            ->limit(4)->pluck('product_id');

        $alsoAdded = Product::available()->with('images', 'category')->whereIn('id', $alsoIds)->get()
            ->sortBy(fn ($p) => $alsoIds->search($p->id))->values();

        $more = Product::available()->with('images', 'category')
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->whereNotIn('id', $alsoIds)
            ->take(4)->get();

        $small = fn (Product $p) => [
            'id' => $p->id, 'slug' => $p->slug, 'name' => $p->localized('name'), 'price' => (float) $p->price,
            'category' => $p->category?->localized('name'), 'images' => $p->imageUrls('sm'),
        ];

        return response()->json([
            'product' => $product->toCard() + [
                'photos' => $product->imageUrls('full'),
                'thumbs' => $product->images->map(fn ($i) => $i->url('sm'))->all(),
            ],
            'also_added' => $alsoAdded->map($small),
            'more' => $more->map($small),
            'baskets' => Basket::available()->with('images')->orderBy('price')->take(3)->get()->map(fn ($b) => [
                'id' => $b->id, 'name' => $b->localized('name'), 'image' => $b->coverUrl('sm'),
                'min_items' => $b->min_items, 'max_items' => $b->max_items, 'price' => (float) $b->price,
            ]),
        ]);
    }

    // Step 3: the card occasions and the price of a card designed with AI
    public function cards()
    {
        return response()->json([
            'categories' => CardCategory::orderBy('sort_order')->get()->map(fn ($c) => [
                'slug' => $c->slug, 'name' => $c->localized('name'), 'icon' => self::CARD_ICONS[$c->slug] ?? 'bi-envelope',
            ]),
            'ai_price' => (float) config('salla.ai_card_price'),
        ]);
    }

    // Step 4: delivery. A gift with no basket, or with a problem, is sent back to the step that fixes it.
    public function checkout(Request $request, CartService $cart, StripeService $stripe)
    {
        $summary = $cart->summary();
        if (! $summary['basket'] && ! $summary['ready_made']) {
            return response()->json(['back' => '/baskets', 'message' => __('Your basket is empty.')]);
        }
        if ($summary['errors']) {
            // a ready-made package that sold out goes back to the ready-made gifts; a built basket to its products
            return response()->json(['back' => $summary['ready_made'] ? '/ready-made' : '/products', 'message' => $summary['errors'][0]]);
        }

        $user = $request->user();

        return response()->json([
            'user' => ['name' => $user->name, 'phone' => $user->phone, 'city' => $user->city ?: 'Amman'],
            'cities' => collect(config('salla.cities'))->map(fn ($c) => ['value' => $c, 'name' => __($c)]),
            'min_date' => today()->addDays(config('salla.min_delivery_days'))->toDateString(),
            'max_date' => today()->addDays(config('salla.max_delivery_days'))->toDateString(),
            'stripe' => $stripe->isEnabled(),
            'past_addresses' => $this->pastAddresses($user),
        ]);
    }

    /**
     * The last three different places this customer sent a gift to. A gift usually goes to someone else, so the form
     * is never filled silently: these show as "send again to" links and fill the form only when tapped.
     */
    private function pastAddresses($user): array
    {
        $fields = ['recipient_name', 'recipient_phone', 'city', 'area', 'street', 'building', 'floor', 'address_notes', 'latitude', 'longitude'];

        return $user->orders()
            ->where('delivery_mode', 'address')->whereNotNull('area')
            ->latest()->limit(20)->get($fields)
            ->unique(fn ($o) => mb_strtolower($o->recipient_name . '|' . $o->street . '|' . $o->building))
            ->take(3)->values()
            ->map(fn ($o) => $o->only($fields))
            ->all();
    }

    // The thank-you page after an order (only the customer's own order: anyone else gets "not found")
    public function success(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        $order->load('items.product.images', 'card', 'basket.images', 'readyMadeBasket.images', 'user');

        $whatsapp = $order->awaitingRecipient()
            ? 'https://wa.me/962' . substr($order->recipient_phone, 1) . '?text=' . rawurlencode(__(':sender sent you a gift 🎁 Choose where and when you would like it: :url', [
                'sender' => strtok($order->user->name, ' '), 'url' => $order->recipientUrl(),
            ]))
            : null;

        return response()->json([
            'reference' => $order->reference,
            'paid_online' => $order->payment_method === 'card' && $order->payment_status === 'paid',
            'recipient_name' => $order->recipient_name,
            'recipient_link' => $order->awaitingRecipient() ? $order->recipientUrl() : null,
            'whatsapp' => $whatsapp,
            'delivery_date' => $order->delivery_date?->translatedFormat(__('D, j M')),
            'total' => (float) $order->total,
            'basket' => ['name' => $order->basket_name, 'image' => $order->isPackage() ? $order->readyMadeBasket?->coverUrl() : $order->basket?->coverUrl()],
            'items' => $order->items->take(4)->map(fn ($i) => ['name' => $i->product_name, 'image' => $i->product?->coverUrl()])->values(),
            'card_url' => $order->card?->publicUrl(),
        ]);
    }

    // The profile page: the lists the form needs and the small numbers on the card (the details come from /api/profile).
    public function profile(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'cities' => collect(config('salla.cities'))->map(fn ($c) => ['value' => $c, 'name' => __($c)]),
            'favorites_count' => $user->favorites()->count(),
            'member_year' => $user->created_at->translatedFormat('Y'),
        ]);
    }

    // The occasions form: its choices, in the visitor's language (the dates themselves come from /api/occasions).
    public function occasions()
    {
        return response()->json([
            'types' => collect(Occasion::TYPES)->map(fn ($t) => ['value' => $t, 'name' => __('occasion_type.' . $t)]),
            'months' => collect(range(1, 12))->map(fn ($m) => ['value' => $m, 'name' => Carbon::create(2024, $m, 1)->translatedFormat('F')]),
            'remind' => collect([1, 3, 7, 14])->map(fn ($n) => ['value' => $n, 'name' => trans_choice(':count day before|:count days before', $n, ['count' => $n])]),
        ]);
    }

    // A ready-made gift as a card in a grid: what the gift guide filters on (who it is for, occasion, price) and what the card shows.
    private function readyMadeCard(ReadyMadeBasket $set): array
    {
        $card = $set->toCard();

        return $card + [
            'occasion_label' => __('gift_occasion.' . $set->occasion),
            'recipients' => $set->recipients ?? [],
            'pieces' => collect($card['items'])->sum('quantity'),
        ];
    }

    // The ready-made gifts with the gift guide's choices (only the "for whom" choices some gift actually has).
    public function readyMade()
    {
        $sets = ReadyMadeBasket::with('images')->where('is_active', true)->latest('id')->get();
        $used = $sets->pluck('recipients')->flatten()->filter()->unique();

        return response()->json([
            'sets' => $sets->map(fn ($s) => $this->readyMadeCard($s)),
            'recipients' => collect(ReadyMadeBasket::RECIPIENTS)->filter(fn ($r) => $used->contains($r))->values()
                ->map(fn ($r) => ['value' => $r, 'name' => __('gift_for.' . $r)]),
            'occasions' => $sets->pluck('occasion')->unique()->values()
                ->map(fn ($o) => ['value' => $o, 'name' => __('gift_occasion.' . $o)]),
        ]);
    }

    // One ready-made gift: its photos, what is inside (a written list), and four more gifts.
    public function readyMadeShow(ReadyMadeBasket $readyMade)
    {
        abort_unless($readyMade->is_active, 404);
        $readyMade->load('images');

        $others = ReadyMadeBasket::with('images')->where('is_active', true)
            ->where('id', '!=', $readyMade->id)->latest('id')->take(4)->get();

        return response()->json([
            'set' => $this->readyMadeCard($readyMade) + [
                'photos' => $readyMade->imageUrls('full'),
                'thumbs' => $readyMade->images->map(fn ($i) => $i->url('sm'))->all(),
            ],

            'others' => $others->map(fn ($s) => $this->readyMadeCard($s)),
        ]);
    }

    // The login / sign-up / forgot-password pages: the pictures beside the form, and how far the reset has gone
    // (the code page needs the e-mail it was sent to; the new-password page needs a checked code).
    public function auth(Request $request)
    {
        // a call from outside the site has no session (Sanctum gives one only to the site's own pages)
        $session = $request->hasSession() ? $request->session() : null;

        return response()->json([
            'columns' => Image::authColumns(),
            'reset_email' => $session?->get('reset_email'),
            'reset_verified' => (bool) $session?->has('reset_verified'),
            'google' => (bool) config('services.google.client_id'),
        ]);
    }

    // The card a QR code opens (no login: the secret token in the link is the permission). Opening it counts a view.
    public function card(string $token)
    {
        $card = OrderCard::openByToken($token);
        abort_unless($card, 404);

        return response()->json([
            'token' => $card->exists ? $card->qr_token : 'demo',
            'sender_name' => $card->sender_name,
            'message' => $card->message,
            'design' => $card->design ?? $card->cardDesign?->design,   // an animated design, or …
            'image' => $card->cardDesign?->coverUrl('full'),            // … a photo card with the message written on it
            'ink' => $card->cardDesign?->ink_color ?? '#2B1D16',
            'drawing' => $card->drawingUrl(),
            'voice' => $card->voiceUrl(),
            'reply' => $card->replied_at ? $card->reply_message : null,
        ]);
    }

    // "Let them choose": the recipient's private page (no login, no price). Where and when, and whether it can still change.
    public function gift(string $token)
    {
        $order = Order::with('user', 'card')->where('recipient_token', $token)->firstOrFail();
        abort_if($order->status === 'cancelled', 404);

        return response()->json([
            'sender' => $order->card?->sender_name ?: strtok($order->user->name, ' '),
            'confirmed' => (bool) $order->recipient_confirmed_at,
            'can_change' => ! in_array($order->status, ['preparing', 'out_for_delivery', 'delivered'], true),
            'address' => $order->only(['city', 'area', 'street', 'building', 'floor', 'address_notes', 'latitude', 'longitude']),
            'delivery_date' => $order->delivery_date?->toDateString(),
            'cities' => collect(config('salla.cities'))->map(fn ($c) => ['value' => $c, 'name' => __($c)]),
            'min_date' => today()->addDays(config('salla.min_delivery_days'))->toDateString(),
            'max_date' => today()->addDays(config('salla.max_delivery_days'))->toDateString(),
        ]);
    }
}
