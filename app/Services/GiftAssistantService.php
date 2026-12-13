<?php

namespace App\Services;

use App\Models\Basket;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * "I want a gift for 25 JOD, she loves coffee" -> a real basket + products.
 *
 * 1. Read the budget from the message.
 * 2. Give Gemini ONLY real, in-stock products with their prices.
 * 3. Check Gemini's answer on the server (ids, stock, capacity, budget).
 * 4. If anything is wrong (or no AI key), build the basket with simple rules.
 */
class GiftAssistantService
{
    // Words that point to a product category (English + Arabic).
    private const KEYWORDS = [
        'coffee' => ['coffee', 'espresso', 'latte', 'قهوة', 'قهوه', 'كوفي'],
        'breakfast' => ['breakfast', 'morning', 'croissant', 'فطور', 'فطار', 'صباح', 'كرواسون'],
        'sweets' => ['sweet', 'cake', 'chocolate', 'cookie', 'dessert', 'حلو', 'كيك', 'شوكولا', 'كوكيز', 'حلويات'],
        'drinks' => ['juice', 'drink', 'milk', 'عصير', 'مشروب', 'حليب'],
        'fruits' => ['fruit', 'healthy', 'sick', 'get well', 'فواكه', 'فاكهة', 'مريض', 'سلامتك', 'صحي'],
        'accessories' => ['flower', 'rose', 'scarf', 'candle', 'ورد', 'وردة', 'شال', 'شمعة'],
    ];

    public function __construct(private GeminiService $gemini) {}

    public function suggest(string $message): array
    {
        $budget = $this->readBudget($message);
        $baskets = Basket::available()->with('images', 'type')->orderBy('price')->get();
        $products = Product::available()->with('images', 'category')->orderBy('price')->get();

        if ($budget === null) {
            return [
                'reply' => __('Tell me your budget (for example: "25 JOD") and who the gift is for, and I will build it for you.'),
                'suggestion' => null,
            ];
        }

        $minimum = (float) $baskets->min('price') + (float) $products->min('price') * 2;
        if ($budget < $minimum) {
            return [
                'reply' => __('The smallest gift starts at about :min JOD. Can you raise the budget a little?', ['min' => jod($minimum)]),
                'suggestion' => null,
            ];
        }

        $suggestion = $this->askAi($message, $budget, $baskets, $products)
            ?? $this->byRules($message, $budget, $baskets, $products);

        return [
            'reply' => $suggestion['reply'],
            'suggestion' => $this->present($suggestion, $baskets, $products, $budget),
        ];
    }

    /**
     * The budget in the message. "my dad is 60, budget 35" is 35, not 60:
     * a number next to a money word wins (JOD, دينار…, or "budget", "بحدود", "بـ" before it);
     * with none, the last number is the budget ("2 croissants for 20" → 20).
     */
    private function readBudget(string $message): ?float
    {
        // Arabic digits and decimal mark -> English
        $message = strtr($message, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '٫' => '.']);
        $number = '(\d+(?:\.\d+)?)';
        $after = '\s*(?:jod|jd|dinars?|د\.?\s?أ|دينار|دنانير|ليرة|ليرات)';
        $before = '(?:^|\s)(?:budget|around|about|under|ميزانية|ميزانيتي|بحدود|حدود|بـ|ب)\s*(?:of\s*|is\s*|:\s*)?';

        $value = null;
        if (preg_match('/' . $number . $after . '/iu', $message, $match)
            || preg_match('/' . $before . $number . '/iu', $message, $match)) {
            $value = (float) $match[1];
        } elseif (preg_match_all('/' . $number . '/', $message, $all)) {
            $value = (float) end($all[1]);
        }

        return $value !== null && $value >= 1 && $value <= 1000 ? $value : null;
    }

    private function askAi(string $message, float $budget, Collection $baskets, Collection $products): ?array
    {
        if (! $this->gemini->isEnabled()) {
            return null;
        }

        $answer = $this->gemini->json($this->prompt($message, $budget, $baskets, $products));
        $chosen = $this->readAnswer($answer, $baskets, $products);
        if (! $chosen) {
            return null;
        }
        [$basket, $items] = $chosen;

        $repaired = $this->fitStockAndBudget($items, $basket, $products, $budget);
        if (array_sum($items) < max(1, $basket->min_items)) {
            return null;
        }
        $this->topUp($items, $basket, $products, $budget);

        // the AI's words describe its own choice: after a repair (or with no usable words) the plain sentence is used
        $reply = is_string($answer['reply'] ?? null) ? trim(strip_tags($answer['reply'])) : '';

        return ['basket_id' => $basket->id, 'items' => $items, 'reply' => $repaired || $reply === '' ? $this->plainReply() : mb_substr($reply, 0, 400)];
    }

    private function prompt(string $message, float $budget, Collection $baskets, Collection $products): string
    {
        // names in the visitor's language, so the reply names the pieces the way the page shows them
        $catalog = [
            'baskets' => $baskets->map(fn ($b) => [
                'id' => $b->id, 'name' => $b->localized('name'), 'type' => $b->type?->localized('name'),
                'price' => (float) $b->price, 'min_items' => $b->min_items, 'max_items' => $b->max_items,
            ])->values(),
            'products' => $products->map(fn ($p) => [
                'id' => $p->id, 'name' => $p->localized('name'), 'category' => $p->category?->slug,
                'price' => (float) $p->price, 'stock' => $p->stock,
            ])->values(),
        ];

        $language = app()->getLocale() === 'ar'
            ? 'Jordanian Arabic (spoken, warm, simple; talk to the customer in the masculine like the rest of the shop; no English words)'
            : 'English (warm and simple)';

        return "You are the gift assistant of Salla, a Jordanian shop for morning gift baskets (breakfast, coffee, get-well).\n"
            . "Customer message: \"{$message}\"\n"
            . "Budget for the gift (basket + products): {$budget} JOD. Delivery (2 JOD) is NOT part of the budget.\n"
            . "Use ONLY these items:\n" . json_encode($catalog, JSON_UNESCAPED_UNICODE) . "\n"
            . 'Rules: choose exactly one basket. Total pieces must be between the basket min_items and max_items. '
            . 'Total price (basket + products) must be <= budget and should use 80–100% of it. Never more of a product than its stock. '
            . "Match the customer's taste, the person and the occasion; vary the pieces (repeat a product only when it makes sense). "
            . "The reply: 2 short sentences in {$language}, it may name only pieces you chose, and it never states prices, totals or delivery. "
            . 'Return JSON: {"basket_id": int, "items": [{"product_id": int, "quantity": int}], "reply": "..."}';
    }

    // The basket and the pieces the AI chose ([product id => quantity]), or null when it named something not in the shop.
    private function readAnswer(?array $answer, Collection $baskets, Collection $products): ?array
    {
        if (! $answer || empty($answer['basket_id']) || empty($answer['items']) || ! is_array($answer['items'])) {
            return null;
        }

        $basket = $baskets->firstWhere('id', (int) $answer['basket_id']);
        if (! $basket) {
            return null;
        }

        $items = [];
        foreach ($answer['items'] as $row) {
            $product = is_array($row) ? $products->firstWhere('id', (int) ($row['product_id'] ?? 0)) : null;
            if (! $product) {
                return null;   // AI invented a product -> use the rules instead
            }
            $items[$product->id] = ($items[$product->id] ?? 0) + max(1, (int) ($row['quantity'] ?? 1));
        }

        return [$basket, $items];
    }

    // A nearly-right answer is repaired instead of thrown away: never more than the stock,
    // then the most expensive pieces come out one by one until it fits the budget and the basket. True when anything changed.
    private function fitStockAndBudget(array &$items, Basket $basket, Collection $products, float $budget): bool
    {
        $repaired = false;
        foreach ($items as $id => $quantity) {
            $stock = (int) $products->firstWhere('id', $id)->stock;
            if ($quantity > $stock) {
                $items[$id] = $stock;
                $repaired = true;
            }
        }
        $items = array_filter($items);

        while ($items && ($this->total($items, $basket, $products) > $budget + 0.001 || array_sum($items) > $basket->max_items)) {
            $priciest = collect($items)->keys()->sortByDesc(fn ($id) => (float) $products->firstWhere('id', $id)->price)->first();
            $items[$priciest]--;
            $items = array_filter($items);
            $repaired = true;
        }

        return $repaired;
    }

    // The AI often spends too little ("20 JOD" → 12.50): top up with new pieces of the same kinds it chose
    // (coffee stays coffee; biggest that still fits first) until 80% of the budget, the basket is full, or nothing fits.
    private function topUp(array &$items, Basket $basket, Collection $products, float $budget): void
    {
        $kinds = collect(array_keys($items))->map(fn ($id) => $products->firstWhere('id', $id)->category_id)->unique()->all();
        while ($this->total($items, $basket, $products) < $budget * 0.8 && array_sum($items) < $basket->max_items) {
            $room = $budget - $this->total($items, $basket, $products);
            $extra = $products->filter(fn ($p) => ! isset($items[$p->id]) && in_array($p->category_id, $kinds, true)
                    && $p->stock > 0 && (float) $p->price <= $room + 0.001)
                ->sortByDesc(fn ($p) => (float) $p->price)
                ->first();
            if (! $extra) {
                break;
            }
            $items[$extra->id] = 1;
        }
    }

    private function total(array $items, Basket $basket, Collection $products): float
    {
        $sum = (float) $basket->price;
        foreach ($items as $id => $quantity) {
            $sum += (float) $products->firstWhere('id', $id)->price * $quantity;
        }

        return $sum;
    }

    private function plainReply(): string
    {
        return app()->getLocale() === 'ar'
            ? 'جهّزتلك سلة على ذوقك ضمن ميزانيتك. تقدر تعدّل أي قطعة قبل ما تكمل.'
            : 'I put together a basket that matches what you described and fits your budget. You can still change any piece.';
    }

    // Simple rules: preferred categories first, cheapest fitting basket, fill the budget.
    private function byRules(string $message, float $budget, Collection $baskets, Collection $products): array
    {
        $text = mb_strtolower($message);
        $wanted = [];
        foreach (self::KEYWORDS as $category => $words) {
            foreach ($words as $word) {
                if (str_contains($text, $word)) {
                    $wanted[] = $category;
                    break;
                }
            }
        }
        if (empty($wanted)) {
            $wanted = ['breakfast', 'sweets', 'drinks'];
        }

        // Pick a basket that leaves ~70% of the budget for products.
        $basket = $baskets->filter(fn ($b) => $b->price <= $budget * 0.35)->sortByDesc('max_items')->first()
            ?? $baskets->first();

        $left = $budget - $basket->price;
        $items = [];

        $preferred = $products->filter(fn ($p) => in_array($p->category?->slug, $wanted, true))->shuffle();
        $others = $products->reject(fn ($p) => in_array($p->category?->slug, $wanted, true))->sortBy('price');

        foreach ([$preferred, $others] as $group) {
            foreach ($group as $product) {
                if (array_sum($items) >= $basket->max_items) {
                    break 2;
                }
                if ($product->price <= $left && ! isset($items[$product->id])) {
                    $items[$product->id] = 1;
                    $left -= $product->price;
                }
            }
            if (array_sum($items) >= $basket->min_items && $left < $budget * 0.2) {
                break;
            }
        }

        return ['basket_id' => $basket->id, 'items' => $items, 'reply' => $this->plainReply()];
    }

    private function present(array $suggestion, Collection $baskets, Collection $products, float $budget): array
    {
        $basket = $baskets->firstWhere('id', $suggestion['basket_id']);
        $total = (float) $basket->price;
        $rows = [];

        foreach ($suggestion['items'] as $productId => $quantity) {
            $product = $products->firstWhere('id', $productId);
            $total += $product->price * $quantity;
            $rows[] = [
                'id' => $product->id,
                'name' => $product->localized('name'),
                'price' => (float) $product->price,
                'quantity' => $quantity,
                'image' => $product->coverUrl(),
            ];
        }

        return [
            'basket' => [
                'id' => $basket->id,
                'name' => $basket->localized('name'),
                'price' => (float) $basket->price,
                'image' => $basket->coverUrl(),
            ],
            'items' => $rows,
            'total' => round($total, 3),
            'budget' => $budget,
        ];
    }
}
