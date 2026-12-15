<?php

namespace App\Services;

use App\Models\Basket;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ReadyMadeBasket;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Admin AI. The NUMBERS are always calculated here with Eloquent;
 * Gemini is only used to write them as short, readable advice.
 *
 * A) Prep & restock: what to prepare for upcoming deliveries and what will run out.
 * B) New basket ideas: products customers often buy together.
 */
class AdminInsightsService
{
    private const ACTIVE = ['pending', 'confirmed', 'preparing', 'out_for_delivery'];

    /** True when Gemini actually wrote part of the last answer (shown honestly in the admin). */
    public bool $usedAi = false;

    public function __construct(private GeminiService $gemini) {}

    // ---------- A) Prep list + restock ----------

    public function prepAndRestock(int $days = 3): array
    {
        $from = today()->addDay();
        $to = today()->addDays($days);

        $prep = $this->piecesToPrepare($from, $to);
        $basketsNeeded = $this->basketsToPrepare($from, $to);
        $restock = $this->runningLow();
        $lowBaskets = $this->basketsRunningLow();

        $data = [
            'period' => $from->isSameDay($to)   // "6 Dec 2026" or "6 Dec – 8 Dec 2026" in the admin's language (an arrow points the wrong way in Arabic)
                ? $to->translatedFormat('j M Y')
                : $from->translatedFormat('j M') . ' – ' . $to->translatedFormat('j M Y'),
            'prep' => $prep->all(),
            'baskets_needed' => $basketsNeeded->all(),
            'restock' => $restock->all(),
            'low_baskets' => $lowBaskets->toArray(),
        ];

        $data['advice'] = $this->narrate(
            'You are the operations assistant of a morning gift basket shop in Jordan. Using ONLY these numbers, '
            . 'write exactly 3 short bullet points (max 25 words each) for the manager: '
            . '1) what to prepare: the total pieces and the top 3 items only (not the whole list); '
            . '2) what to reorder first, from "restock" (stock = pieces left, days_left = days of sales left, null = no recent sales, suggested_order = pieces to order for 14 days; when it is 0 say to keep an eye on that low stock, not to reorder); '
            . '3) one real risk taken from the numbers, or say clearly that stock is fine. Never invent numbers, never report a zero as a risk. '
            . $this->gemini->languageHint() . ' ' . $this->reportTone() . ' Return JSON {"bullets": ["...", "...", "..."]}. Numbers: ',
            $data,
            fn () => $this->prepFallback($data)
        );

        return $data;
    }

    // Pieces needed for orders that will be delivered in the next days.
    private function piecesToPrepare(Carbon $from, Carbon $to): Collection
    {
        $upcoming = OrderItem::with('product')
            ->whereHas('order', fn ($q) => $q->whereIn('status', self::ACTIVE)
                ->whereBetween('delivery_date', [$from->toDateString(), $to->toDateString()]))
            ->get();

        return $upcoming->groupBy('product_id')->map(fn (Collection $rows) => [
            'product' => $rows->first()->product?->localized('name') ?? $rows->first()->product_name,
            'quantity' => (int) $rows->sum('quantity'),
        ])->sortByDesc('quantity')->values();
    }

    private function basketsToPrepare(Carbon $from, Carbon $to): Collection
    {
        return Order::with('basket', 'readyMadeBasket')->whereIn('status', self::ACTIVE)
            ->whereBetween('delivery_date', [$from->toDateString(), $to->toDateString()])
            ->get()
            ->groupBy(fn ($o) => $o->basket_id ? 'b' . $o->basket_id : 'r' . $o->ready_made_basket_id)
            ->map(fn ($rows) => [
                'basket' => ($rows->first()->basket ?? $rows->first()->readyMadeBasket)?->localized('name') ?? $rows->first()->basket_name,
                'quantity' => $rows->count(),
            ])
            ->values();
    }

    // Sales speed of the last 30 days -> how many days the stock will last.
    private function runningLow(): Collection
    {
        $sold = OrderItem::whereHas('order', fn ($q) => $q->where('status', '!=', 'cancelled')
            ->where('created_at', '>=', now()->subDays(30)))
            ->get()
            ->groupBy('product_id')
            ->map(fn ($rows) => (int) $rows->sum('quantity'));

        return Product::where('is_active', true)->get()->map(function (Product $product) use ($sold) {
            $perDay = ($sold[$product->id] ?? 0) / 30;
            $daysLeft = $perDay > 0 ? (int) floor($product->stock / $perDay) : null;

            return [
                'id' => $product->id,
                'product' => $product->localized('name'),
                'stock' => $product->stock,
                'sold_30_days' => $sold[$product->id] ?? 0,
                'days_left' => $daysLeft,
                // Order enough for the next 14 days.
                'suggested_order' => $perDay > 0 ? max(0, (int) ceil($perDay * 14) - $product->stock) : 0,
            ];
        })->filter(fn ($row) => $row['stock'] <= 5 || ($row['days_left'] !== null && $row['days_left'] <= 10))
            ->sortBy(fn ($row) => $row['days_left'] ?? 999)
            ->values();
    }

    private function basketsRunningLow(): Collection
    {
        return Basket::where('is_active', true)->where('stock', '<=', 3)->get()
            ->map(fn ($b) => ['id' => $b->id, 'name' => $b->localized('name'), 'stock' => $b->stock]);
    }

    private function prepFallback(array $data): array
    {
        $bullets = [];
        $prepCount = array_sum(array_column($data['prep'], 'quantity'));
        $bullets[] = $prepCount > 0
            ? trans_choice('Prepare :count piece for deliveries in :period; top item: :item (:qty).|Prepare :count pieces for deliveries in :period; top item: :item (:qty).', $prepCount, ['period' => $data['period'], 'item' => $data['prep'][0]['product'], 'qty' => $data['prep'][0]['quantity']])
            : __('No deliveries planned in the next days — a good time for a promotion.');

        $first = $data['restock'][0] ?? null;
        if (! $first) {
            $bullets[] = __('Stock levels are healthy for the next 10 days.');
        } elseif ($first['suggested_order'] === 0) {
            // few left but slow (or no) sales: nothing to order yet, only to watch
            $bullets[] = __('Keep an eye on :item: only :stock left.', ['item' => $first['product'], 'stock' => $first['stock']]);
        } else {
            $bullets[] = trans_choice('Reorder :item first: :stock left, about :count day of sales.|Reorder :item first: :stock left, about :count days of sales.',
                $first['days_left'], ['item' => $first['product'], 'stock' => $first['stock']]);
        }

        $bullets[] = ! empty($data['low_baskets'])
            ? __('Low basket stock: :list.', ['list' => collect($data['low_baskets'])->pluck('name')->implode(__(', '))])
            : __('Basket stock is fine.');

        return $bullets;
    }

    // ---------- B) New basket ideas from orders ----------

    public function basketIdeas(): array
    {
        $orders = Order::with('items')->where('status', '!=', 'cancelled')->get();
        $existing = $this->readyMadeProductSets();
        $pairs = $this->pairsBoughtTogether($orders);

        // only what a customer can buy today: products switched off or sold out never become an idea
        $products = Product::with('category')->where('is_active', true)->where('stock', '>', 0)->get()->keyBy('id');
        $ideas = [];
        $used = [];

        foreach (array_slice($pairs, 0, 12, true) as $key => $times) {
            [$a, $b] = array_map('intval', explode('-', $key));
            if (isset($used[$a]) && isset($used[$b])) {
                continue;
            }
            if (! $products->has($a) || ! $products->has($b)) {
                continue;
            }

            // Grow the pair into a small basket with the product most bought with both.
            $third = $this->bestCompanion([$a, $b], $pairs, $products);
            $ids = array_values(array_filter([$a, $b, $third]));
            $sorted = collect($ids)->sort()->values()->all();
            if ($existing->contains(fn ($set) => ! array_diff($sorted, $set))) {
                continue;   // a ready-made gift already holds all of these
            }

            $idea = $this->idea($ids, $times, $products);
            if (! $idea) {
                continue;
            }
            $ideas[] = $idea;

            foreach ($ids as $id) {
                $used[$id] = true;
            }
            if (count($ideas) === 3) {
                break;
            }
        }

        if ($ideas) {
            $ideas = $this->nameIdeas($ideas, $products);
        }

        return ['ideas' => $ideas, 'orders_analysed' => $orders->count()];
    }

    // The pieces in the cheapest basket that holds them, priced about 8% under buying them one by one; null when no basket can hold them.
    private function idea(array $ids, int $times, Collection $products): ?array
    {
        $items = collect($ids)->map(fn ($id) => [
            'id' => $id,
            'name' => $products[$id]->localized('name'),
            'price' => (float) $products[$id]->price,
        ]);
        $basket = Basket::where('is_active', true)->where('stock', '>', 0)
            ->where('min_items', '<=', count($ids))->where('max_items', '>=', count($ids))->orderBy('price')->first();
        if (! $basket) {
            return null;   // no basket can hold it today: the "create" button would have nothing to put it in
        }
        $separate = $items->sum('price') + (float) $basket->price;

        return [
            'times_bought_together' => $times,
            'items' => $items->all(),
            'basket' => ['id' => $basket->id, 'name' => $basket->localized('name')],
            'separate_price' => round($separate, 3),
            'suggested_price' => round(floor($separate * 0.92 * 2) / 2, 3), // ~8% off, rounded to 0.5
        ];
    }

    /**
     * Product sets that already exist as ready-made gifts (on or draft), so an idea is always new.
     * A package lists its contents by name, so each name is matched back to the shop's product id.
     */
    private function readyMadeProductSets(): Collection
    {
        $idByName = Product::withTrashed()->pluck('id', 'name');

        return ReadyMadeBasket::all()->map(fn ($set) => collect($set->contents ?? [])
            ->map(fn ($content) => $idByName[$content['name'] ?? ''] ?? null)
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all());
    }

    /** How often each pair of products was bought in the same order: ['3-17' => 5, …], most frequent first. */
    private function pairsBoughtTogether(Collection $orders): array
    {
        $pairs = [];
        foreach ($orders as $order) {
            $ids = $order->items->pluck('product_id')->unique()->sort()->values()->all();
            for ($i = 0; $i < count($ids); $i++) {
                for ($j = $i + 1; $j < count($ids); $j++) {
                    $key = $ids[$i] . '-' . $ids[$j];
                    $pairs[$key] = ($pairs[$key] ?? 0) + 1;
                }
            }
        }
        arsort($pairs);

        return $pairs;
    }

    /** Give each idea an English and an Arabic name and description (from the AI, or plain words when it is off). */
    private function nameIdeas(array $ideas, Collection $products): array
    {
        // both languages are asked for: a draft made from the idea fills the English AND the Arabic fields of the shop
        $names = $this->narrate(
            'You name morning gift baskets for a premium Jordanian gift shop. For each idea, in the same order, give: '
            . 'an elegant English name (max 4 words), an Arabic name (max 4 words), a one-sentence English description '
            . 'and the same sentence in warm, simple Arabic, each naming only the products in that idea. '
            . 'Return JSON {"ideas": [{"name": "", "name_ar": "", "description": "", "description_ar": ""}]}. Ideas: ',
            $ideas,
            fn () => null,
            'ideas'
        );

        $text = fn ($value, int $max) => is_string($value) && trim($value) !== '' ? mb_substr(trim(strip_tags($value)), 0, $max) : null;
        foreach ($ideas as $index => &$idea) {
            $named = is_array($names) && is_array($names[$index] ?? null) ? $names[$index] : [];
            $first = $products[$idea['items'][0]['id']];
            $why = fn () => trans_choice('Customers bought these together :count time — offer them as one gift.|Customers bought these together :count times — offer them as one gift.', $idea['times_bought_together']);
            $idea['name'] = $text($named['name'] ?? null, 120) ?? "The {$first->name} Set";
            $idea['name_ar'] = $text($named['name_ar'] ?? null, 120) ?? 'مجموعة ' . ($first->name_ar ?: $first->name);
            $idea['description_en'] = $text($named['description'] ?? null, 1000) ?? $this->inLocale('en', $why);
            $idea['description_ar'] = $text($named['description_ar'] ?? null, 1000) ?? $this->inLocale('ar', $why);
            $idea['description'] = app()->getLocale() === 'ar' ? $idea['description_ar'] : $idea['description_en'];   // shown on the card
        }
        unset($idea);

        return $ideas;
    }

    private function bestCompanion(array $ids, array $pairs, Collection $products): ?int
    {
        $scores = [];
        foreach ($pairs as $key => $times) {
            [$x, $y] = array_map('intval', explode('-', $key));
            foreach ($ids as $id) {
                $other = $x === $id ? $y : ($y === $id ? $x : null);
                if ($other && ! in_array($other, $ids, true) && $products->has($other)) {
                    $scores[$other] = ($scores[$other] ?? 0) + $times;
                }
            }
        }
        arsort($scores);

        return array_key_first($scores);
    }

    /**
     * A report for the manager, not a chat: no greetings or pet names ("يا هلا", "يا غالي"), product names exactly as
     * given, and a piece is a piece ("قطعة"), never renamed to a biscuit or a box (QA row 166).
     */
    private function reportTone(): string
    {
        $tone = 'Tone: a clear, calm work note for the shop manager. No greetings, no exclamations, no pet names or slang, no emojis. '
            . 'Use each product name exactly as written in the numbers and never translate or rename it. '
            . 'When a point has nothing in it (0 pieces to prepare, nothing to reorder), say so in one plain sentence instead of filling a template with 0 or "none". '
            . 'Check the spelling of every word. ';

        return app()->getLocale() === 'ar'
            ? $tone . 'Write in clear Modern Standard Arabic (not dialect). Call a piece "قطعة" (plural "قطع"); never call it a biscuit, a box or anything else. '
                . 'Examples of the style: "جهّزوا 12 قطعة، أكثرها طلباً: فطور الريف." / "لا توجد طلبات للتجهيز في هذه الفترة." / "لا يحتاج أي صنف لإعادة الطلب حالياً."'
            : $tone . 'Examples of the style: "Prepare 12 pieces; the most ordered is Country Breakfast." / "No orders to prepare in this period." / "Nothing needs reordering right now."';
    }

    /** The same sentence in another language (the fallback text of an idea, for both fields of the draft). */
    private function inLocale(string $locale, callable $sentence): string
    {
        $current = app()->getLocale();
        app()->setLocale($locale);
        try {
            return $sentence();
        } finally {
            app()->setLocale($current);
        }
    }

    /**
     * Ask Gemini to phrase the numbers; use the fallback if it is off or fails.
     * The same numbers in the same language give the same words for 30 minutes: opening the page again
     * (or switching back to a tab) is instant and costs no new AI call. New orders change the numbers, so the advice.
     */
    private function narrate(string $instruction, array $numbers, callable $fallback, string $key = 'bullets')
    {
        $prompt = $instruction . json_encode($numbers, JSON_UNESCAPED_UNICODE);
        $cacheKey = 'insights.ai.' . md5($prompt . app()->getLocale());
        if (is_array($saved = Cache::get($cacheKey))) {
            $this->usedAi = true;

            return $saved;
        }

        $answer = $this->gemini->json($prompt, 0.4);
        $list = is_array($answer) && is_array($answer[$key] ?? null) ? array_values($answer[$key]) : [];
        if ($key === 'bullets') {
            // advice is shown as text: only real sentences, at most three
            $list = array_slice(array_values(array_filter(array_map(
                fn ($b) => is_string($b) && trim($b) !== '' ? mb_substr(trim(strip_tags($b)), 0, 300) : null, $list
            ))), 0, 3);
        }

        if ($list) {
            $this->usedAi = true;
            Cache::put($cacheKey, $list, now()->addMinutes(30));

            return $list;
        }

        return $fallback();
    }
}
