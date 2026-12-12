<?php

namespace Tests\Feature;

use App\Models\Basket;
use App\Models\Product;
use App\Models\ReadyMadeBasket;
use Database\Seeders\ConceptSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The Salla concept (Dec 2026): morning treats — breakfast, coffee with something sweet, get-well —
 * in wicker, metal or a box. These checks keep the shop on that line after any reseed.
 */
class CatalogueRulesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_only_morning_coffee_and_get_well_sets_are_offered(): void
    {
        $occasions = ReadyMadeBasket::where('is_active', true)->pluck('occasion')->unique()->sort()->values()->all();
        $this->assertSame(['breakfast', 'coffee', 'get-well'], $occasions);

        $this->get('/ready-made')->assertOk()->assertDontSee('Roses &amp; Bubbles', false)->assertDontSee('Eid Majlis');
    }

    public function test_off_theme_products_are_hidden_from_the_shop(): void
    {
        $slugs = collect($this->getJson('/api/products?per_page=100')->assertOk()->json('data'))->pluck('slug');

        foreach (ConceptSeeder::HIDDEN_PRODUCTS as $hidden) {
            $this->assertFalse($slugs->contains($hidden), "$hidden should not be on sale");
            $this->assertFalse((bool) Product::where('slug', $hidden)->value('is_active'));
        }
        $this->assertTrue($slugs->contains('fresh-orange-juice-500ml'));
    }

    // a ready-made basket is a package: every one on show says what is inside (in both languages) and has its own stock
    public function test_every_active_ready_made_package_lists_its_contents(): void
    {
        ReadyMadeBasket::where('is_active', true)->get()->each(function ($set) {
            $this->assertNotEmpty($set->contents, "{$set->slug} has no contents");
            foreach ($set->contents as $line) {
                $this->assertNotSame('', $line['name']);
                $this->assertNotSame('', $line['name_ar'], "{$set->slug}: {$line['name']} has no Arabic name");
                $this->assertGreaterThan(0, $line['quantity']);
            }
            $this->assertGreaterThan(0, $set->stock);
        });
    }

    public function test_metal_baskets_are_offered_with_photos(): void
    {
        $metal = Basket::whereHas('type', fn ($q) => $q->where('slug', 'metal'))->with('images')->get();

        $this->assertCount(3, $metal);
        $metal->each(fn ($basket) => $this->assertGreaterThan(0, $basket->images->count(), "{$basket->slug} has no photo"));

        $this->getJson('/api/baskets')->assertOk()->assertJsonFragment(['slug' => 'white-mesh-basket']);
    }

    public function test_the_404_page_speaks_the_visitors_language(): void
    {
        $this->get('/language/ar');
        $this->get('/no-such-page')->assertNotFound()->assertSee('dir="rtl"', false);
    }
}
