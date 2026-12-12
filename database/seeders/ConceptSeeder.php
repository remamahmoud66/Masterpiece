<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ReadyMadeBasket;
use Illuminate\Database\Seeder;

/**
 * The Salla concept (Dec 2026): morning treats in wicker, metal or a box.
 *   — breakfast (pastries, juices, honey, jam…), coffee with something sweet, and get-well (citrus, juices, a scarf, flowers).
 * Ready-made gifts outside those three are hidden (not deleted: past orders keep their link), and so are the two
 * products that do not belong in a morning basket. Safe to run again.
 */
class ConceptSeeder extends Seeder
{
    public const OCCASIONS = ['breakfast', 'coffee', 'get-well'];

    public const HIDDEN_PRODUCTS = ['scented-soy-candle', 'sparkling-red-grape-750ml'];

    public function run(): void
    {
        Product::whereIn('slug', self::HIDDEN_PRODUCTS)->update(['is_active' => false]);

        ReadyMadeBasket::whereNotIn('occasion', self::OCCASIONS)->update(['is_active' => false]);

        // Warm Wishes (get-well) had a candle: a bottle of fresh orange juice instead.
        $warm = ReadyMadeBasket::where('slug', 'warm-wishes')->first();
        $candle = Product::where('slug', 'scented-soy-candle')->first();
        $juice = Product::where('slug', 'fresh-orange-juice-500ml')->first();
        if ($warm && $candle && $juice) {
            $warm->update(['contents' => collect($warm->contents ?? [])->map(fn ($c) => ($c['name'] ?? '') === $candle->name
                ? ['name' => $juice->name, 'name_ar' => $juice->name_ar, 'quantity' => $c['quantity']]
                : $c)->all()]);
        }
        // ...and its description says so too (only while it still names the candle, so an admin's own text stays)
        if ($warm && str_contains($warm->description, 'candle')) {
            $warm->update([
                'description' => 'A soft knitted scarf, wild thyme honey, fresh orange juice and fresh milk — for slow, warm days.',
                'description_ar' => 'شال صوف ناعم، عسل زعتر بري، عصير برتقال طازج وحليب طازة — لأيام دافية وهادية.',
            ]);
        }
    }
}
