<?php

namespace Tests\Feature;

use App\Models\Basket;
use App\Models\CardDesign;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReadyMadeBasket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A ready-made basket is a finished package bought from outside and sold as ONE piece:
 * its own price and stock, its contents a written list, no basket and no products from "Build your own".
 */
class ReadyMadePackageTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function customer(): User
    {
        return User::where('email', 'customer@salla.jo')->first();
    }

    private function delivery(): array
    {
        return [
            'recipient_name' => 'Huda Haddad', 'recipient_phone' => '0795551234',
            'city' => 'Amman', 'area' => 'Abdoun', 'street' => 'Prince Hashem St', 'building' => '14',
            'delivery_date' => today()->addDays(2)->toDateString(), 'payment_method' => 'cash',
        ];
    }

    private function package(array $changes = []): ReadyMadeBasket
    {
        return ReadyMadeBasket::create($changes + [
            'name' => 'Sunrise Box', 'name_ar' => 'صندوق الشروق', 'slug' => 'sunrise-box-' . uniqid(), 'occasion' => 'breakfast',
            'price' => 24.5, 'stock' => 3, 'is_active' => true,
            'contents' => [
                ['name' => 'Butter croissant', 'name_ar' => 'كرواسون بالزبدة', 'quantity' => 3],
                ['name' => 'Orange juice', 'name_ar' => 'عصير برتقال', 'quantity' => 1],
            ],
        ]);
    }

    public function test_the_package_is_the_whole_gift_in_the_cart(): void
    {
        $set = $this->package();
        $this->actingAs($this->customer());

        $cart = $this->postJson('/api/cart/ready-made/' . $set->id)->assertOk();

        $cart->assertJsonPath('basket', null)
            ->assertJsonPath('items', [])
            ->assertJsonPath('ready_made.id', $set->id)
            ->assertJsonPath('ready_made.contents.0.name', 'Butter croissant')
            ->assertJsonPath('gift_price', 24.5)
            ->assertJsonPath('total', 24.5 + (float) config('salla.delivery_fee'))
            ->assertJsonPath('errors', []);
    }

    public function test_the_contents_are_shown_in_the_visitors_language(): void
    {
        $set = $this->package();
        $this->withSession(['locale' => 'ar'])->get('/language/ar');

        $this->getJson('/api/pages/ready-made/' . $set->slug)->assertOk()
            ->assertJsonPath('set.items.0.name', 'كرواسون بالزبدة')
            ->assertJsonPath('set.items.0.quantity', 3);
    }

    public function test_ordering_a_package_takes_one_from_its_stock_and_keeps_its_contents(): void
    {
        $set = $this->package();
        $basketStock = Basket::pluck('stock', 'id');
        $productStock = Product::pluck('stock', 'id');
        $this->actingAs($this->customer());

        $this->postJson('/api/cart/ready-made/' . $set->id)->assertOk();
        $this->postJson('/api/cart/card', ['source' => 'template', 'card_design_id' => CardDesign::first()->id, 'message' => 'Good morning'])->assertOk();
        $reference = $this->postJson('/api/orders', $this->delivery())->assertCreated()->json('data.reference');

        $order = Order::where('reference', $reference)->with('items', 'card')->first();
        $this->assertNull($order->basket_id);
        $this->assertSame($set->id, $order->ready_made_basket_id);
        $this->assertTrue((bool) $order->isPackage());
        $this->assertCount(0, $order->items);
        $this->assertSame('Sunrise Box', $order->basket_name);
        $this->assertSame(4, $order->itemsCount());
        $this->assertSame('Good morning', $order->card->message);
        $this->assertSame(2, $set->fresh()->stock);

        // nothing else moved: no basket, no product
        $this->assertEquals($basketStock, Basket::pluck('stock', 'id'));
        $this->assertEquals($productStock, Product::pluck('stock', 'id'));

        // the team edits the package later: the order still shows what was inside when it was bought
        $set->update(['contents' => [['name' => 'Something else', 'name_ar' => 'شي ثاني', 'quantity' => 1]]]);
        $this->getJson('/api/orders/' . $reference)->assertOk()
            ->assertJsonPath('data.is_package', true)
            ->assertJsonPath('data.contents.0.name', 'Butter croissant');
    }

    public function test_cancelling_a_package_order_puts_it_back_on_the_shelf(): void
    {
        $set = $this->package(['stock' => 1]);
        $this->actingAs($this->customer());
        $this->postJson('/api/cart/ready-made/' . $set->id)->assertOk();
        $reference = $this->postJson('/api/orders', $this->delivery())->assertCreated()->json('data.reference');
        $this->assertSame(0, $set->fresh()->stock);

        $this->patchJson('/api/orders/' . $reference . '/cancel')->assertOk();
        $this->assertSame(1, $set->fresh()->stock);
    }

    public function test_the_last_package_cannot_be_sold_twice(): void
    {
        $set = $this->package(['stock' => 1]);
        $this->actingAs($this->customer());
        $this->postJson('/api/cart/ready-made/' . $set->id)->assertOk();

        $set->update(['stock' => 0]);   // someone else bought the last one meanwhile

        $this->postJson('/api/orders', $this->delivery())->assertStatus(422);
        $this->assertSame(0, Order::where('ready_made_basket_id', $set->id)->count());
    }

    public function test_a_product_cannot_be_added_to_a_package_and_a_basket_replaces_it(): void
    {
        $set = $this->package();
        $this->actingAs($this->customer());
        $this->postJson('/api/cart/ready-made/' . $set->id)->assertOk();

        $product = Product::where('is_active', true)->where('stock', '>', 0)->first();
        $this->putJson('/api/cart/items/' . $product->id, ['quantity' => 1])->assertStatus(422);

        $basket = Basket::where('is_active', true)->where('stock', '>', 0)->first();
        $this->putJson('/api/cart/basket', ['basket_id' => $basket->id])->assertOk()
            ->assertJsonPath('ready_made', null)
            ->assertJsonPath('basket.id', $basket->id);
    }

    public function test_the_admin_writes_a_package_with_its_contents_and_stock(): void
    {
        $this->actingAs(User::where('role', 'admin')->first());

        $id = $this->postJson('/api/admin/ready-made', [
            'name' => 'Tea Time', 'name_ar' => 'وقت الشاي', 'occasion' => 'coffee', 'price' => 18, 'stock' => 5, 'is_active' => true,
            'contents' => json_encode([
                ['name' => ' Earl grey tea ', 'name_ar' => 'شاي إيرل غراي', 'quantity' => 1],
                ['name' => 'Shortbread', 'name_ar' => '', 'quantity' => 6],
            ]),
        ])->assertCreated()->assertJsonPath('data.pieces', 7)->json('data.id');

        $set = ReadyMadeBasket::find($id);
        $this->assertNull($set->basket_id);
        $this->assertSame(5, $set->stock);
        $this->assertSame('Earl grey tea', $set->contents[0]['name']);

        // a package needs at least one written piece and a stock
        $this->postJson('/api/admin/ready-made', ['name' => 'Empty', 'name_ar' => 'فاضي', 'occasion' => 'coffee', 'price' => 10, 'contents' => []])
            ->assertStatus(422)->assertJsonValidationErrors(['contents', 'stock']);
    }

    public function test_the_admin_sees_a_package_order_with_its_contents(): void
    {
        $set = $this->package();
        $this->actingAs($this->customer());
        $this->postJson('/api/cart/ready-made/' . $set->id)->assertOk();
        $reference = $this->postJson('/api/orders', $this->delivery())->assertCreated()->json('data.reference');
        $order = Order::where('reference', $reference)->first();

        $this->actingAs(User::where('role', 'admin')->first());
        $this->getJson('/api/admin/orders/' . $order->id)->assertOk()
            ->assertJsonPath('data.is_package', true)
            ->assertJsonPath('data.basket', 'Sunrise Box')
            ->assertJsonPath('data.contents.1.name', 'Orange juice');
        $row = collect($this->getJson('/api/admin/orders')->assertOk()->json('data'))->firstWhere('reference', $reference);
        $this->assertSame(4, $row['pieces']);
    }
}
