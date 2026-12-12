<?php

namespace Tests\Feature;

use App\Models\Basket;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReadyMadeBasket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// "Order it again" in My Basket: a delivered gift goes back into the cart, as far as it is still on sale.
class ReorderTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function customer(): User
    {
        return User::where('email', 'customer@salla.jo')->first();
    }

    /** Places a real order (basket + two products) through the API and marks it delivered. */
    private function deliveredOrder(int $qtyA = 2, int $qtyB = 1): array
    {
        $basket = Basket::where('is_active', true)->where('stock', '>', 0)->where('max_items', '>=', $qtyA + $qtyB)->first();
        [$a, $b] = Product::where('is_active', true)->where('stock', '>=', 5)->take(2)->get()->all();
        $this->actingAs($this->customer());
        $this->putJson('/api/cart/basket', ['basket_id' => $basket->id])->assertOk();
        $this->putJson("/api/cart/items/{$a->id}", ['quantity' => $qtyA])->assertOk();
        $this->putJson("/api/cart/items/{$b->id}", ['quantity' => $qtyB])->assertOk();
        $ref = $this->postJson('/api/orders', [
            'recipient_name' => 'Huda', 'recipient_phone' => '0795551234', 'city' => 'Amman', 'area' => 'Abdoun',
            'street' => 'Prince Hashem St', 'building' => '14', 'delivery_date' => today()->addDays(2)->toDateString(), 'payment_method' => 'cash',
        ])->assertCreated()->json('data.reference');
        Order::where('reference', $ref)->update(['status' => 'delivered', 'delivered_at' => now()]);

        return [$ref, $basket, $a, $b];
    }

    public function test_a_delivered_gift_goes_back_into_the_cart(): void
    {
        [$ref, $basket, $a, $b] = $this->deliveredOrder();
        $this->getJson('/api/orders')->assertJsonPath('data.0.can_reorder', true);

        $res = $this->postJson("/api/orders/$ref/reorder")->assertOk()
            ->assertJsonPath('next', '/products')->assertJsonPath('skipped', [])
            ->assertJsonPath('cart.basket.id', $basket->id)->assertJsonPath('cart.count', 3);
        $this->assertNull($res->json('cart.card'));   // the old card is not copied
    }

    public function test_pieces_that_are_gone_or_short_are_reported(): void
    {
        [$ref, , $a, $b] = $this->deliveredOrder(3, 1);
        $a->update(['stock' => 1]);          // only one left of three
        $b->update(['is_active' => false]);  // no longer sold

        $res = $this->postJson("/api/orders/$ref/reorder")->assertOk()->assertJsonPath('cart.count', 1);
        $this->assertCount(2, $res->json('skipped'));
    }

    public function test_only_delivered_and_only_mine(): void
    {
        [$ref] = $this->deliveredOrder();
        Order::where('reference', $ref)->update(['status' => 'preparing']);
        $this->postJson("/api/orders/$ref/reorder")->assertStatus(422);

        Order::where('reference', $ref)->update(['status' => 'delivered']);
        $this->actingAs(User::where('role', 'customer')->where('email', '!=', 'customer@salla.jo')->first());
        $this->postJson("/api/orders/$ref/reorder")->assertNotFound();
    }

    public function test_a_ready_made_gift_is_ordered_again_and_goes_to_the_card_step(): void
    {
        $readyMade = ReadyMadeBasket::where('is_active', true)->where('stock', '>', 0)->first();
        $this->actingAs($this->customer());
        $this->postJson("/api/cart/ready-made/{$readyMade->id}")->assertOk();
        $ref = $this->postJson('/api/orders', [
            'recipient_name' => 'Huda', 'recipient_phone' => '0795551234', 'city' => 'Amman', 'area' => 'Abdoun',
            'street' => 'Prince Hashem St', 'building' => '14', 'delivery_date' => today()->addDays(2)->toDateString(), 'payment_method' => 'cash',
        ])->assertCreated()->json('data.reference');
        Order::where('reference', $ref)->update(['status' => 'delivered']);

        $this->postJson("/api/orders/$ref/reorder")->assertOk()->assertJsonPath('next', '/cards')
            ->assertJsonPath('cart.ready_made.id', $readyMade->id);

        $readyMade->update(['stock' => 0]);
        $this->postJson("/api/orders/$ref/reorder")->assertStatus(422);
    }
}
