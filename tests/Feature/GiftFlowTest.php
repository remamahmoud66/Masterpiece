<?php

namespace Tests\Feature;

use App\Models\Basket;
use App\Models\CardDesign;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The most important business rules of Salla, checked automatically.
 */
class GiftFlowTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function delivery(array $extra = []): array
    {
        return array_merge([
            'recipient_name' => 'Huda Haddad',
            'recipient_phone' => '0795551234',
            'city' => 'Amman',
            'area' => 'Abdoun',
            'street' => 'Prince Hashem St',
            'building' => '14',
            'delivery_date' => today()->addDays(2)->toDateString(),
            'payment_method' => 'cash',
        ], $extra);
    }

    public function test_prices_are_calculated_by_the_server(): void
    {
        $basket = Basket::where('slug', 'oval-picnic-basket')->first();
        $product = Product::where('slug', 'butter-croissant-duo')->first();

        $this->putJson('/api/cart/basket', ['basket_id' => $basket->id])->assertOk();
        $response = $this->putJson("/api/cart/items/{$product->id}", ['quantity' => 2])->assertOk();

        $expected = (float) $basket->price + $product->price * 2 + config('salla.delivery_fee');
        $this->assertEquals($expected, $response->json('total'));
    }

    public function test_a_basket_cannot_hold_more_than_its_capacity(): void
    {
        $basket = Basket::where('slug', 'petite-round-wicker')->first(); // 1–4 pieces
        $product = Product::where('slug', 'dark-chocolate-bar-70')->first();

        $this->putJson('/api/cart/basket', ['basket_id' => $basket->id]);
        $this->putJson("/api/cart/items/{$product->id}", ['quantity' => 5])->assertStatus(422);
    }

    public function test_guests_must_log_in_before_ordering(): void
    {
        $this->postJson('/api/orders', $this->delivery())->assertUnauthorized();
    }

    public function test_placing_an_order_saves_items_card_and_reduces_stock(): void
    {
        $user = User::where('email', 'customer@salla.jo')->first();
        $basket = Basket::where('slug', 'oval-picnic-basket')->first();
        $product = Product::where('slug', 'medjool-dates-500g')->first();
        $card = CardDesign::first();
        $stockBefore = $product->stock;

        $this->actingAs($user);
        $this->putJson('/api/cart/basket', ['basket_id' => $basket->id]);
        $this->putJson("/api/cart/items/{$product->id}", ['quantity' => 4]);
        $this->postJson('/api/cart/card', ['source' => 'template', 'card_design_id' => $card->id, 'message' => 'Happy birthday!'])->assertOk();

        $response = $this->postJson('/api/orders', $this->delivery())->assertCreated();

        $order = Order::where('reference', $response->json('data.reference'))->with('items', 'card')->first();
        $this->assertSame(4, $order->items->first()->quantity);
        $this->assertSame('Happy birthday!', $order->card->message);
        $this->assertSame($stockBefore - 4, $product->fresh()->stock);
        $this->assertSame('pending', $order->status);

        // The recipient can open the QR card page without logging in.
        $this->app['auth']->forgetGuards();
        $this->get('/card/' . $order->card->qr_token)->assertOk();
        $this->getJson('/api/pages/card/' . $order->card->qr_token)->assertOk()->assertJsonPath('message', 'Happy birthday!');
    }

    public function test_delivery_date_must_be_tomorrow_or_later(): void
    {
        $this->actingAs(User::where('email', 'customer@salla.jo')->first());
        $this->putJson('/api/cart/basket', ['basket_id' => Basket::first()->id]);
        $this->putJson('/api/cart/items/' . Product::first()->id, ['quantity' => 2]);

        $this->postJson('/api/orders', $this->delivery(['delivery_date' => today()->toDateString()]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('delivery_date');
    }

    public function test_customers_only_see_their_own_orders(): void
    {
        $other = Order::where('user_id', '!=', User::where('email', 'customer@salla.jo')->value('id'))->first();

        $this->actingAs(User::where('email', 'customer@salla.jo')->first())
            ->getJson('/api/orders/' . $other->reference)
            ->assertNotFound();
    }

    public function test_only_admins_can_use_the_admin_api(): void
    {
        $this->actingAs(User::where('email', 'customer@salla.jo')->first())
            ->getJson('/api/admin/stats')
            ->assertForbidden();

        $this->actingAs(User::where('email', 'admin@salla.jo')->first())
            ->getJson('/api/admin/stats')
            ->assertOk()
            ->assertJsonStructure(['kpis' => ['revenue', 'orders'], 'trend', 'top_products']);
    }

    public function test_cancelling_puts_the_stock_back(): void
    {
        $order = Order::where('status', 'pending')->with('items')->first();
        $item = $order->items->first();
        $before = Product::find($item->product_id)->stock;

        $this->actingAs(User::where('email', 'admin@salla.jo')->first())
            ->patchJson("/api/admin/orders/{$order->id}/status", ['status' => 'cancelled'])
            ->assertOk();

        $this->assertSame($before + $item->quantity, Product::find($item->product_id)->stock);
    }

    public function test_an_order_cannot_skip_steps(): void
    {
        $order = Order::where('status', 'pending')->first();

        $this->actingAs(User::where('email', 'admin@salla.jo')->first())
            ->patchJson("/api/admin/orders/{$order->id}/status", ['status' => 'delivered'])
            ->assertStatus(422);
    }

    public function test_suspended_users_are_logged_out(): void
    {
        $user = User::where('email', 'customer@salla.jo')->first();
        $user->update(['status' => 'suspended']);

        $this->actingAs($user)->getJson('/api/orders')->assertForbidden();
    }

    public function test_the_ai_assistant_stays_within_budget(): void
    {
        $response = $this->postJson('/api/assistant', ['message' => 'a coffee gift for 30 JOD'])->assertOk();

        $this->assertNotNull($response->json('suggestion'));
        $this->assertLessThanOrEqual(30, $response->json('suggestion.total'));
    }
}
