<?php

namespace Tests\Feature;

use App\Models\Basket;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReadyMadeBasket;
use App\Models\User;
use App\Services\StripeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as StripeRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

/**
 * Card payments and the risks around them: taking over an account through Google, paying a cancelled order,
 * unpaid card orders moving on, a ready-made gift with a deleted product, and the demo admin on a live server.
 * Stripe is never called for real: Http::fake answers in its place.
 */
class CardPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function customer(): User
    {
        return User::where('email', 'customer@salla.jo')->first();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@salla.jo')->first();
    }

    /** A card order placed through the API, waiting on its Stripe page cs_test_1. */
    private function cardOrder(): Order
    {
        config(['services.stripe.secret' => 'sk_test_fake']);
        $this->actingAs($this->customer());
        $this->putJson('/api/cart/basket', ['basket_id' => Basket::where('slug', 'oval-picnic-basket')->value('id')])->assertOk();
        $this->putJson('/api/cart/items/' . Product::where('slug', 'medjool-dates-500g')->value('id'), ['quantity' => 1])->assertOk();

        $reference = $this->postJson('/api/orders', [
            'recipient_name' => 'Huda Haddad', 'recipient_phone' => '0795551234',
            'city' => 'Amman', 'area' => 'Abdoun', 'street' => 'Prince Hashem St', 'building' => '14',
            'delivery_date' => today()->addDays(2)->toDateString(), 'payment_method' => 'card',
        ])->assertCreated()->json('data.reference');

        $order = Order::where('reference', $reference)->first();
        $order->update(['stripe_session_id' => 'cs_test_1', 'payment_status' => 'pending']);

        return $order;
    }

    /** Stripe as seen from the shop: the session's state, and whether closing it works. */
    private function fakeStripe(string $status, string $paid, bool $expireWorks = true): void
    {
        Http::fake([
            'api.stripe.com/v1/checkout/sessions/cs_test_1/expire' => $expireWorks
                ? Http::response(['id' => 'cs_test_1', 'status' => 'expired', 'payment_status' => 'unpaid'])
                : Http::response(['error' => ['message' => 'already complete']], 400),
            'api.stripe.com/v1/checkout/sessions/cs_test_1' => Http::response(['id' => 'cs_test_1', 'status' => $status, 'payment_status' => $paid, 'payment_intent' => 'pi_test_1']),
            'api.stripe.com/v1/refunds' => Http::response(['id' => 're_test_1', 'status' => 'succeeded']),
        ]);
    }

    // ---------- A) Google sign-in on an e-mail someone else registered first ----------

    private function googleSignIn(string $email): void
    {
        $google = (new GoogleUser)->map(['id' => 'g-123', 'name' => 'Real Owner', 'email' => $email]);
        Socialite::shouldReceive('driver->user')->andReturn($google);
        $this->get('/auth/google/callback');
    }

    public function test_google_takes_back_an_unverified_account_from_whoever_set_its_password(): void
    {
        // a stranger registered with the owner's address and knows the password; the address was never proven
        $account = User::factory()->create(['email' => 'owner@example.com', 'password' => 'Stranger2026', 'email_verified_at' => null]);

        $this->googleSignIn('owner@example.com');

        $account->refresh();
        $this->assertAuthenticatedAs($account);
        $this->assertSame('g-123', $account->google_id);
        $this->assertNotNull($account->email_verified_at);
        $this->assertFalse(Hash::check('Stranger2026', $account->password));   // the stranger's password no longer works
    }

    public function test_google_keeps_the_password_of_a_verified_account(): void
    {
        $account = User::factory()->create(['email' => 'owner@example.com', 'password' => 'Owner2026x', 'email_verified_at' => now()]);

        $this->googleSignIn('owner@example.com');

        $this->assertTrue(Hash::check('Owner2026x', $account->fresh()->password));
        $this->assertSame('g-123', $account->fresh()->google_id);
    }

    // ---------- B) a cancelled order can no longer be paid ----------

    public function test_cancelling_a_card_order_closes_its_stripe_page(): void
    {
        $order = $this->cardOrder();
        $this->fakeStripe('open', 'unpaid');

        $this->patchJson("/api/orders/{$order->reference}/cancel")->assertOk();

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('failed', $order->fresh()->payment_status);
        Http::assertSent(fn (StripeRequest $r) => str_ends_with($r->url(), '/checkout/sessions/cs_test_1/expire'));
    }

    public function test_paid_at_the_last_second_the_cancelled_order_shows_refund_due(): void
    {
        $order = $this->cardOrder();
        $this->fakeStripe('complete', 'paid');

        $this->patchJson("/api/orders/{$order->reference}/cancel")->assertOk();

        $order->refresh();
        $this->assertSame('cancelled', $order->status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertTrue($order->refundDue());
    }

    public function test_when_stripe_cannot_be_reached_the_order_is_not_cancelled(): void
    {
        $order = $this->cardOrder();
        Http::fake(['api.stripe.com/*' => Http::response([], 500)]);

        $this->patchJson("/api/orders/{$order->reference}/cancel")->assertStatus(422);
        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_new_stripe_pages_close_by_themselves_after_an_hour(): void
    {
        $order = $this->cardOrder();
        $order->update(['stripe_session_id' => null]);
        Http::fake(['api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_test_2', 'url' => 'https://checkout.stripe.com/x'])]);

        $this->get("/payment/{$order->reference}/pay")->assertRedirect('https://checkout.stripe.com/x');

        Http::assertSent(function (StripeRequest $r) {
            $minutes = ($r['expires_at'] - time()) / 60;

            return $minutes > 55 && $minutes <= 61;
        });
    }

    public function test_trying_to_pay_again_closes_the_old_stripe_page_first(): void
    {
        $order = $this->cardOrder();
        Http::fake([
            'api.stripe.com/v1/checkout/sessions/cs_test_1/expire' => Http::response(['status' => 'expired']),
            'api.stripe.com/v1/checkout/sessions/cs_test_1' => Http::response(['status' => 'open', 'payment_status' => 'unpaid']),
            'api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_test_2', 'url' => 'https://checkout.stripe.com/x']),
        ]);

        $this->get("/payment/{$order->reference}/pay")->assertRedirect('https://checkout.stripe.com/x');

        Http::assertSent(fn (StripeRequest $r) => str_ends_with($r->url(), '/cs_test_1/expire'));
        $this->assertSame('cs_test_2', $order->fresh()->stripe_session_id);
    }

    public function test_card_payment_is_off_on_the_live_site_without_the_webhook_secret(): void
    {
        config(['services.stripe.secret' => 'sk_test_fake', 'services.stripe.webhook_secret' => null]);
        $stripe = app(StripeService::class);
        $this->assertTrue($stripe->isEnabled());   // a developer's machine

        $this->app['env'] = 'production';
        $this->assertFalse($stripe->isEnabled());
        config(['services.stripe.webhook_secret' => 'whsec_test']);
        $this->assertTrue($stripe->isEnabled());
    }

    // ---------- E) unpaid card orders, cash switch, real refund ----------

    public function test_the_team_cannot_prepare_an_unpaid_card_order(): void
    {
        $order = $this->cardOrder();
        $this->actingAs($this->admin());

        $this->patchJson("/api/admin/orders/{$order->id}/status", ['status' => 'confirmed'])
            ->assertStatus(422)->assertJsonPath('message', 'This card order is not paid yet.');
        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_switching_to_cash_closes_the_stripe_page(): void
    {
        $order = $this->cardOrder();
        $this->fakeStripe('open', 'unpaid');

        $this->patchJson("/api/orders/{$order->reference}/payment-method")->assertOk();

        $this->assertSame('cash', $order->fresh()->payment_method);
        Http::assertSent(fn (StripeRequest $r) => str_ends_with($r->url(), '/expire'));
    }

    public function test_switching_to_cash_is_refused_when_the_card_was_paid_meanwhile(): void
    {
        $order = $this->cardOrder();
        $this->fakeStripe('complete', 'paid', false);

        $this->patchJson("/api/orders/{$order->reference}/payment-method")->assertStatus(422);

        $this->assertSame('card', $order->fresh()->payment_method);
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_the_refund_button_returns_card_money_through_stripe_once(): void
    {
        $order = $this->cardOrder();
        $order->update(['payment_status' => 'paid', 'status' => 'cancelled']);
        $this->fakeStripe('complete', 'paid');
        $this->actingAs($this->admin());

        $this->getJson("/api/admin/orders/{$order->id}")->assertJsonPath('data.refund_by_stripe', true);
        $this->patchJson("/api/admin/orders/{$order->id}/refunded")->assertOk();

        Http::assertSent(fn (StripeRequest $r) => str_ends_with($r->url(), '/refunds')
            && $r['payment_intent'] === 'pi_test_1'
            && $r->hasHeader('Idempotency-Key', 'refund-' . $order->reference));
        $this->assertNotNull($order->fresh()->refunded_at);
        $this->patchJson("/api/admin/orders/{$order->id}/refunded")->assertStatus(422);
    }

    public function test_a_refused_stripe_refund_is_not_recorded(): void
    {
        $order = $this->cardOrder();
        $order->update(['payment_status' => 'paid', 'status' => 'cancelled']);
        Http::fake([
            'api.stripe.com/v1/checkout/sessions/cs_test_1' => Http::response(['payment_intent' => 'pi_test_1']),
            'api.stripe.com/v1/refunds' => Http::response(['error' => ['message' => 'no']], 400),
        ]);
        $this->actingAs($this->admin());

        $this->patchJson("/api/admin/orders/{$order->id}/refunded")->assertStatus(422);
        $this->assertNull($order->fresh()->refunded_at);
    }

    // the "payment cancelled" address opened by hand (or an old tab) after switching to cash
    public function test_a_cash_order_is_never_marked_as_a_failed_card_payment(): void
    {
        $order = $this->customer()->orders()->where('payment_method', 'cash')->firstOrFail();
        $order->update(['payment_status' => 'unpaid']);

        $this->actingAs($this->customer())->get(route('payment.cancel', $order))->assertRedirect();

        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    // ---------- C) ready-made gifts and deleted products ----------

    // a ready-made package is its own piece: a shop product with the same name can be deleted, the package still sells
    public function test_a_ready_made_package_does_not_depend_on_the_shops_products(): void
    {
        $gift = ReadyMadeBasket::where('is_active', true)->where('stock', '>', 0)->first();
        $product = Product::where('name', $gift->contents[0]['name'])->first();
        $this->actingAs($this->admin());

        if ($product) {
            $this->deleteJson("/api/admin/products/{$product->id}")->assertOk();
        }
        $this->assertTrue($gift->fresh()->isAvailable());
    }

    public function test_a_sold_out_ready_made_package_is_not_sold(): void
    {
        $gift = ReadyMadeBasket::where('is_active', true)->first();
        $gift->update(['stock' => 0]);

        $this->assertFalse($gift->fresh()->isAvailable());
        $this->actingAs($this->customer())->postJson('/api/cart/ready-made/' . $gift->id)->assertStatus(422);
    }
}
