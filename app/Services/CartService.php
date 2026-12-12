<?php

namespace App\Services;

use App\Models\Basket;
use App\Models\CardDesign;
use App\Models\Product;
use App\Models\ReadyMadeBasket;
use Illuminate\Validation\ValidationException;

/**
 * The basket the customer is building, saved in the session.
 * Prices are ALWAYS calculated here on the server, never taken from the browser.
 *
 * Session shape:
 * [
 *   'basket_id' => 3,
 *   'ready_made_id' => null,
 *   'items' => [product_id => quantity],
 *   'card' => null | ['source' => 'template'|'ai', 'card_design_id', 'sender_name', 'message', 'drawing_path', 'design'],
 * ]
 */
class CartService
{
    private const KEY = 'salla_cart';

    public function get(): array
    {
        return session(self::KEY, [
            'basket_id' => null,
            'ready_made_id' => null,
            'items' => [],
            'card' => null,
        ]);
    }

    private function save(array $cart): void
    {
        session([self::KEY => $cart]);
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    public function count(): int
    {
        return (int) array_sum($this->get()['items']);
    }

    public function isEmpty(): bool
    {
        $cart = $this->get();

        return empty($cart['basket_id']) && empty($cart['ready_made_id']);
    }

    public function setBasket(Basket $basket): void
    {
        if (! $basket->is_active || $basket->stock < 1) {
            throw ValidationException::withMessages(['basket' => __('This basket is not available right now.')]);
        }

        $cart = $this->get();
        $cart['basket_id'] = $basket->id;
        $cart['ready_made_id'] = null; // a basket = building your own (a package in the cart is replaced)
        $this->save($cart);
    }

    public function setItem(Product $product, int $quantity): void
    {
        $cart = $this->get();

        if ($quantity <= 0) {
            unset($cart['items'][$product->id]);
            $cart['ready_made_id'] = null;
            $this->save($cart);

            return;
        }

        if (! $product->is_active) {
            throw ValidationException::withMessages(['product' => __('This product is not available.')]);
        }

        if ($quantity > $product->stock) {
            throw ValidationException::withMessages([
                'quantity' => __('Only :count left in stock.', ['count' => $product->stock]),
            ]);
        }

        // Capacity check: all pieces must fit in the chosen basket.
        if ($cart['basket_id']) {
            $basket = Basket::find($cart['basket_id']);
            $others = array_sum($cart['items']) - ($cart['items'][$product->id] ?? 0);

            if ($basket && $others + $quantity > $basket->max_items) {
                throw ValidationException::withMessages([
                    'quantity' => trans_choice('This basket holds up to :max pieces. Choose a bigger basket or remove something.', $basket->max_items, ['max' => $basket->max_items]),
                ]);
            }
        }

        if ($cart['ready_made_id']) {
            throw ValidationException::withMessages(['product' => __('Your basket holds a ready-made gift. Choose a basket to build your own.')]);
        }

        $cart['items'][$product->id] = $quantity;
        $this->save($cart);
    }

    // "Order it": the package becomes the whole gift (it replaces a basket being built; the card stays).
    public function loadReadyMade(ReadyMadeBasket $readyMade): void
    {
        if (! $readyMade->isAvailable()) {
            throw ValidationException::withMessages(['ready_made' => __('This gift is sold out at the moment.')]);
        }

        $cart = $this->get();
        $this->save([
            'basket_id' => null,
            'ready_made_id' => $readyMade->id,
            'items' => [],
            'card' => $cart['card'],
        ]);
    }

    public function setCard(array $card): void
    {
        $cart = $this->get();
        $cart['card'] = $card;
        $this->save($cart);
    }

    /** The sender's recorded voice belongs to the card (null removes it). */
    public function setVoice(?string $path): void
    {
        $cart = $this->get();
        if (! $cart['card']) {
            return;
        }
        $cart['card']['voice_path'] = $path;
        $this->save($cart);
    }

    public function removeCard(): void
    {
        $cart = $this->get();
        $cart['card'] = null;
        $this->save($cart);
    }

    /**
     * Everything the order summary box needs, calculated from the database.
     */
    public function summary(): array
    {
        $cart = $this->get();

        $basket = $cart['basket_id'] ? Basket::with('images', 'type')->find($cart['basket_id']) : null;

        $products = Product::with('images', 'category')
            ->whereIn('id', array_keys($cart['items']))
            ->get()
            ->keyBy('id');

        $items = [];
        $productsTotal = 0;
        foreach ($cart['items'] as $productId => $quantity) {
            $product = $products->get($productId);
            if (! $product) {
                continue; // product was deleted meanwhile
            }

            $line = round($product->price * $quantity, 3);
            $productsTotal += $line;
            $items[] = [
                'id' => $product->id,
                'slug' => $product->slug,
                'name' => $product->localized('name'),
                'category' => $product->category?->localized('name'),
                'price' => (float) $product->price,
                'quantity' => $quantity,
                'line_total' => $line,
                'stock' => $product->stock,
                'image' => $product->coverUrl(),
                'cutout' => $product->cutoutUrl(),
                'cutout_soft' => $product->cutoutIsSoft(),
            ];
        }

        $card = null;
        $cardPrice = 0;
        $unavailable = [];   // things in the cart that can no longer be ordered
        if ($cart['card']) {
            $design = ! empty($cart['card']['card_design_id'])
                ? CardDesign::with('images')->find($cart['card']['card_design_id'])
                : null;

            // a template card whose design was hidden or deleted meanwhile cannot be ordered (and is never charged at another price)
            if (! empty($cart['card']['card_design_id']) && (! $design || ! $design->is_active)) {
                $unavailable[] = __('The card you chose is no longer available. Please choose another.');
            }

            $cardPrice = $design ? (float) $design->price : (! empty($cart['card']['card_design_id']) ? 0 : (float) config('salla.ai_card_price', 1.5));
            $card = [
                'source' => $cart['card']['source'],
                'name' => $design ? $design->localized('name') : __('AI designed card'),
                'image' => $design?->coverUrl(),
                'price' => $cardPrice,
                'message' => $cart['card']['message'] ?? null,
                'sender_name' => $cart['card']['sender_name'] ?? null,
                'drawing' => ! empty($cart['card']['drawing_path']) ? asset('storage/' . $cart['card']['drawing_path']) : null,
                'design' => $cart['card']['design'] ?? null,
                'voice' => ! empty($cart['card']['voice_path']) ? asset('storage/' . $cart['card']['voice_path']) : null,
            ];
        }

        $count = array_sum(array_column($items, 'quantity'));
        $basketPrice = $basket ? (float) $basket->price : 0;
        $giftPrice = $basketPrice + $productsTotal;

        // A ready-made package is the whole gift: its own price, nothing built around it.
        $readyMade = null;
        if ($cart['ready_made_id']) {
            $rm = ReadyMadeBasket::with('images')->find($cart['ready_made_id']);
            if (! $rm || ! $rm->is_active) {
                $unavailable[] = __('This ready-made gift is no longer available.');
            } elseif ($rm->stock < 1) {
                $unavailable[] = __('This gift is sold out at the moment.');
            }
            if ($rm) {
                $readyMade = [
                    'id' => $rm->id,
                    'slug' => $rm->slug,
                    'name' => $rm->localized('name'),
                    'price' => (float) $rm->price,
                    'image' => $rm->coverUrl(),
                    'contents' => $rm->contentList(),
                ];
                $giftPrice = (float) $rm->price;
            }
        }

        $deliveryFee = ($basket || $readyMade) ? (float) config('salla.delivery_fee') : 0;

        return [
            'basket' => $basket ? [
                'id' => $basket->id,
                'slug' => $basket->slug,
                'name' => $basket->localized('name'),
                'type' => $basket->type?->localized('name'),
                'price' => $basketPrice,
                'min_items' => $basket->min_items,
                'max_items' => $basket->max_items,
                'image' => $basket->coverUrl(),
                'cutout' => $basket->cutoutUrl(),
            ] : null,
            'ready_made' => $readyMade,
            'items' => $items,
            'count' => $count,
            'card' => $card,
            'basket_price' => round($basketPrice, 3),
            'products_total' => round($productsTotal, 3),
            'gift_price' => round($giftPrice, 3),
            'card_price' => round($cardPrice, 3),
            'delivery_fee' => round($deliveryFee, 3),
            'total' => round($giftPrice + $cardPrice + $deliveryFee, 3),
            'errors' => array_merge($unavailable, $readyMade ? [] : $this->problems($basket, $count)),
        ];
    }

    // Reasons why the customer cannot check out yet.
    private function problems(?Basket $basket, int $count): array
    {
        $problems = [];

        if (! $basket) {
            $problems[] = __('Choose a basket first.');

            return $problems;
        }

        if ($count < $basket->min_items) {
            $problems[] = __('Add at least :min pieces to this basket.', ['min' => $basket->min_items]);
        }

        if ($count > $basket->max_items) {
            $problems[] = trans_choice('This basket holds up to :max pieces.', $basket->max_items, ['max' => $basket->max_items]);
        }

        return $problems;
    }
}
