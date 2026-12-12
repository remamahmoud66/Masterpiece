<?php

namespace Database\Seeders;

use App\Models\Basket;
use App\Models\CardDesign;
use App\Models\Favorite;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReadyMadeBasket;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * About 90 days of realistic orders so the dashboard charts have real data.
 * mt_srand() makes the "random" data the same every time.
 */
class OrderSeeder extends Seeder
{
    private const AREAS = [
        'Amman' => ['Abdoun', 'Sweifieh', 'Khalda', 'Jabal Amman', 'Dabouq', 'Tla Al Ali', 'Shmeisani', 'Marj Al Hamam'],
        'Irbid' => ['University St', 'Al Husn'], 'Zarqa' => ['New Zarqa'], 'Aqaba' => ['Al Shallaleh'],
        'Salt' => ['Al Balqa'], 'Madaba' => ['City Centre'],
    ];

    private const MESSAGES = [
        'Happy birthday! Wishing you a year as sweet as this basket.',
        'Thank you for always being there. Enjoy your coffee ☕',
        'Get well soon — we miss you at the office.',
        'كل عام وأنت بخير يا أغلى الناس',
        'Congratulations on the new job!',
        'سلامتك، الله يشفيك ويعافيك',
        'For my favourite person. Love you.',
    ];

    public function run(): void
    {
        mt_srand(2026);

        $customers = User::where('role', 'customer')->get();
        $baskets = Basket::all();
        $products = Product::all();
        $readyMade = ReadyMadeBasket::all();
        $cards = CardDesign::all();

        // Some products sell together more often (gives the admin AI real patterns).
        $favouriteCombos = [
            ['Butter Croissant Duo', 'Fresh Orange Juice 500ml', 'Homemade Strawberry Jam 300g'],
            ['Turkish Coffee Medium Roast 250g', 'Chocolate Chip Cookies (6)', 'Dark Chocolate Bar 70%'],
            ['Red Rose Bouquet (7)', 'Salted Caramel Truffles (9)'],
            ['Medjool Dates 500g', 'Arabic Coffee with Cardamom 250g'],
        ];

        for ($n = 0; $n < 72; $n++) {
            $customer = $n < 6 ? $customers->firstWhere('email', 'customer@salla.jo') : $customers[mt_rand(0, $customers->count() - 1)];

            // Most orders in the past; a few are upcoming deliveries.
            $daysAgo = $n < 8 ? -mt_rand(1, 4) : mt_rand(1, 90);
            $createdAt = $daysAgo < 0
                ? now()->subHours(mt_rand(2, 30))
                : now()->subDays($daysAgo)->setTime(mt_rand(9, 22), mt_rand(0, 59));
            $deliveryDate = $daysAgo < 0 ? today()->addDays(-$daysAgo) : $createdAt->copy()->addDays(mt_rand(1, 3))->startOfDay();

            $useReadyMade = mt_rand(1, 100) <= 40;
            $items = [];

            if ($useReadyMade) {
                // a package: no basket and no product lines, its contents kept on the order
                $set = $readyMade[mt_rand(0, $readyMade->count() - 1)];
                $basket = null;
            } else {
                $set = null;
                $basket = $baskets[mt_rand(0, $baskets->count() - 1)];
                $target = mt_rand($basket->min_items, min($basket->max_items, $basket->min_items + 4));

                if (mt_rand(1, 100) <= 55) {
                    foreach ($favouriteCombos[mt_rand(0, 3)] as $name) {
                        $items[$products->firstWhere('name', $name)->id] = 1;
                    }
                }
                while (array_sum($items) < $target) {
                    $product = $products[mt_rand(0, $products->count() - 1)];
                    $items[$product->id] = ($items[$product->id] ?? 0) + 1;
                }
                while (array_sum($items) > $basket->max_items) {
                    array_pop($items);
                }
            }

            $productsTotal = 0;
            foreach ($items as $id => $qty) {
                $productsTotal += $products->firstWhere('id', $id)->price * $qty;
            }

            $card = mt_rand(1, 100) <= 75 ? $cards[mt_rand(0, $cards->count() - 1)] : null;
            $cardPrice = $card ? (float) $card->price : 0;
            $giftPrice = $set ? (float) $set->price : $basket->price + $productsTotal;

            $status = $this->statusFor($daysAgo);
            $method = mt_rand(1, 100) <= 45 ? 'card' : 'cash';
            $city = $customer->city && isset(self::AREAS[$customer->city]) ? $customer->city : 'Amman';
            $areas = self::AREAS[$city];

            $order = Order::create([
                'reference' => 'SL-' . $createdAt->format('ymd') . '-' . strtoupper(Str::random(4)),
                'user_id' => $customer->id,
                'basket_id' => $basket?->id,
                'ready_made_basket_id' => $set?->id,
                'ready_made_contents' => $set?->contents,
                'basket_name' => $set ? $set->name : $basket->name,
                'basket_price' => $set ? $set->price : $basket->price,
                'products_total' => $set ? 0 : $productsTotal,
                'card_price' => $cardPrice,
                'delivery_fee' => 2,
                'total' => $giftPrice + $cardPrice + 2,
                'recipient_name' => ['Mama', 'Rasha Odeh', 'Dr. Samer', 'Yara', 'Teta Huda', 'Khaled Nimri', 'Maya'][mt_rand(0, 6)],
                'recipient_phone' => '079' . mt_rand(1000000, 9999999),
                'city' => $city,
                'area' => $areas[mt_rand(0, count($areas) - 1)],
                'street' => ['Prince Hashem St', 'Wasfi Al Tal St', 'Mecca St', 'Al Madina St', 'Zahran St'][mt_rand(0, 4)],
                'building' => (string) mt_rand(2, 60),
                'floor' => (string) mt_rand(0, 6),
                'delivery_date' => $deliveryDate,
                'payment_method' => $method,
                'payment_status' => $method === 'card' && $status !== 'cancelled' ? 'paid' : ($status === 'delivered' ? 'paid' : 'unpaid'),
                'status' => $status,
                'cancelled_at' => $status === 'cancelled' ? $createdAt->copy()->addHours(3) : null,
                'delivered_at' => $status === 'delivered' ? $deliveryDate->copy()->setTime(mt_rand(10, 18), 0) : null,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            foreach ($items as $id => $qty) {
                $product = $products->firstWhere('id', $id);
                $order->items()->create([
                    'product_id' => $id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => $qty,
                    'line_total' => round($product->price * $qty, 3),
                    'created_at' => $createdAt,
                ]);
            }

            if ($card) {
                // About 4 in 5 recipients scan the QR after delivery.
                $views = $status === 'delivered' && mt_rand(1, 100) <= 78 ? mt_rand(1, 6) : 0;
                $order->card()->create([
                    'card_design_id' => $card->id,
                    'source' => 'template',
                    'sender_name' => explode(' ', $customer->name)[0],
                    'message' => self::MESSAGES[mt_rand(0, count(self::MESSAGES) - 1)],
                    'qr_token' => Str::random(32),
                    'views' => $views,
                    'opened_at' => $views ? $deliveryDate->copy()->setTime(19, 0) : null,
                ]);
            }
        }

        // A few favourites for the demo customer.
        $lina = User::where('email', 'customer@salla.jo')->first();
        foreach (['Ethiopian Single-Origin Beans 250g', 'Red Rose Bouquet (7)', 'Pistachio Maamoul (8)'] as $name) {
            Favorite::create(['user_id' => $lina->id, 'favoritable_type' => 'product', 'favoritable_id' => Product::where('name', $name)->value('id')]);
        }
        Favorite::create(['user_id' => $lina->id, 'favoritable_type' => 'basket', 'favoritable_id' => Basket::where('slug', 'oval-picnic-basket')->value('id')]);
        Favorite::create(['user_id' => $lina->id, 'favoritable_type' => 'ready_made', 'favoritable_id' => ReadyMadeBasket::where('slug', 'coffee-lovers')->value('id')]);
    }

    private function statusFor(int $daysAgo): string
    {
        if ($daysAgo < 0) {
            return ['pending', 'confirmed', 'preparing'][mt_rand(0, 2)];
        }
        if ($daysAgo <= 2) {
            return ['confirmed', 'preparing', 'out_for_delivery', 'delivered'][mt_rand(0, 3)];
        }

        return mt_rand(1, 100) <= 9 ? 'cancelled' : 'delivered';
    }
}
