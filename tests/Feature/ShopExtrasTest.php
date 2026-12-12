<?php

namespace Tests\Feature;

use App\Models\Basket;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Product pages, basket size range, newsletter and the Stripe webhook.
 */
class ShopExtrasTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_every_product_has_its_own_page(): void
    {
        $product = Product::where('slug', 'medjool-dates-500g')->first();

        $this->get('/products/' . $product->slug)->assertOk()->assertSee('og:image', false);
        $this->getJson('/api/pages/products/' . $product->slug)->assertOk()->assertJsonPath('product.name', $product->name);

        // a product that is not in the shop has no page
        $this->get('/products/no-such-product')->assertNotFound();
    }

    public function test_hidden_products_have_no_page(): void
    {
        $product = Product::first();
        $product->update(['is_active' => false]);

        $this->get('/products/' . $product->slug)->assertNotFound();
    }

    public function test_basket_range_filter_returns_only_baskets_that_fit(): void
    {
        $data = $this->getJson('/api/baskets?min=8&max=12')->assertOk()->json('data');

        $this->assertNotEmpty($data);
        foreach ($data as $basket) {
            $this->assertTrue($basket['max_items'] >= 8 && $basket['min_items'] <= 12);
        }
    }

    public function test_newsletter_saves_the_email_once(): void
    {
        $this->postJson('/api/newsletter', ['email' => 'New.Person@Example.com'])->assertCreated();
        $this->postJson('/api/newsletter', ['email' => 'new.person@example.com'])->assertOk();

        $this->assertDatabaseCount('newsletter_subscribers', 13); // 12 seeded + 1
        $this->assertDatabaseHas('newsletter_subscribers', ['email' => 'new.person@example.com']);
    }

    public function test_stripe_webhook_rejects_a_wrong_signature(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test']);

        $this->postJson('/api/stripe/webhook', ['type' => 'checkout.session.completed'], ['Stripe-Signature' => 't=1,v1=fake'])
            ->assertStatus(400);
    }

    public function test_stripe_webhook_marks_the_order_paid(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test']);
        $order = Order::where('status', 'pending')->first();
        $order->update(['payment_method' => 'card', 'payment_status' => 'pending', 'stripe_session_id' => 'cs_test_123']);

        $payload = json_encode([
            'type' => 'checkout.session.completed',
            'data' => ['object' => ['id' => 'cs_test_123', 'payment_status' => 'paid', 'client_reference_id' => $order->reference]],
        ]);
        $time = time();
        $signature = hash_hmac('sha256', $time . '.' . $payload, 'whsec_test');

        $this->call('POST', '/api/stripe/webhook', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t={$time},v1={$signature}",
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk();

        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_seeded_card_designs_are_animated_designs(): void
    {
        $cards = $this->getJson('/api/cards')->assertOk()->json('data');

        $this->assertNotEmpty($cards);
        $this->assertNotEmpty($cards[0]['design']['motif']);
    }
}
