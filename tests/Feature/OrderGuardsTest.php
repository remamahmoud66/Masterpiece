<?php

namespace Tests\Feature;

use App\Models\Basket;
use App\Models\CardDesign;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReadyMadeBasket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * The fixes from the QA audit (documentation/QA-REPORT.md): each test proves one of them stays fixed.
 */
class OrderGuardsTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function customer(): User
    {
        return User::where('email', 'customer@salla.jo')->first();
    }

    /** One real cash order placed through the API by the test customer. */
    private function placeCashOrder(): Order
    {
        $this->actingAs($this->customer());
        $this->putJson('/api/cart/basket', ['basket_id' => Basket::where('slug', 'oval-picnic-basket')->value('id')])->assertOk();
        $this->putJson('/api/cart/items/' . Product::where('slug', 'medjool-dates-500g')->value('id'), ['quantity' => 1])->assertOk();

        $reference = $this->postJson('/api/orders', [
            'recipient_name' => 'Huda Haddad', 'recipient_phone' => '0795551234',
            'city' => 'Amman', 'area' => 'Abdoun', 'street' => 'Prince Hashem St', 'building' => '14',
            'delivery_date' => today()->addDays(2)->toDateString(), 'payment_method' => 'cash',
        ])->assertCreated()->json('data.reference');

        return Order::where('reference', $reference)->first();
    }

    // QA-SEC-01: placing an order is locked per session, so a double submit cannot make two orders
    public function test_placing_an_order_runs_one_request_at_a_time_per_session(): void
    {
        $route = Route::getRoutes()->match(request()->create('/api/orders', 'POST'));

        $this->assertSame(10, $route->locksFor());
        $this->assertSame(10, $route->waitsFor());
    }

    // QA-SEC-01: the second submit of the same cart finds it empty and is refused
    public function test_the_same_cart_cannot_be_ordered_twice(): void
    {
        $this->placeCashOrder();
        $count = Order::count();

        $this->postJson('/api/orders', [
            'recipient_name' => 'Huda Haddad', 'recipient_phone' => '0795551234',
            'city' => 'Amman', 'area' => 'Abdoun', 'street' => 'Prince Hashem St', 'building' => '14',
            'delivery_date' => today()->addDays(2)->toDateString(), 'payment_method' => 'cash',
        ])->assertStatus(422);

        $this->assertSame($count, Order::count());
    }

    // QA-BL-01: a cancelled cash order was never paid, it did not "fail"
    public function test_a_cancelled_cash_order_stays_unpaid(): void
    {
        $order = $this->placeCashOrder();

        $this->patchJson("/api/orders/{$order->reference}/cancel")->assertOk();

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    // QA-SEC-02: a wrong password gets the same answer, suspended or not
    public function test_a_suspended_account_is_only_named_to_someone_with_the_password(): void
    {
        $this->customer()->update(['status' => 'suspended']);

        $this->postJson('/login', ['email' => 'customer@salla.jo', 'password' => 'not-the-password'])
            ->assertStatus(422)->assertJsonPath('errors.email.0', 'The email or password is incorrect.');

        $this->postJson('/login', ['email' => 'customer@salla.jo', 'password' => 'Salla@2026'])
            ->assertStatus(422)->assertJsonPath('errors.email.0', 'Your account is suspended.');
        $this->assertGuest();
    }

    // login itself still works after the change
    public function test_an_active_customer_still_logs_in(): void
    {
        $this->postJson('/login', ['email' => 'customer@salla.jo', 'password' => 'Salla@2026'])->assertOk();
        $this->assertAuthenticatedAs($this->customer());

        $this->postJson('/logout');
        $this->postJson('/login', ['email' => 'nobody@example.test', 'password' => 'whatever1'])->assertStatus(422);
    }

    // QA-API-01: an admin cannot suspend another admin (the list shows no switch for admins)
    public function test_an_admin_cannot_suspend_another_admin(): void
    {
        $admin = User::where('email', 'admin@salla.jo')->first();
        $other = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->patchJson('/api/admin/users/' . $other->id, ['status' => 'suspended'])->assertStatus(422);
        $this->assertSame('active', $other->fresh()->status);

        // a customer can still be suspended
        $this->patchJson('/api/admin/users/' . $this->customer()->id, ['status' => 'suspended'])->assertOk();
        $this->assertSame('suspended', $this->customer()->fresh()->status);
    }

    // QA-UX-01: a wrong upload names "photo", not "images.0"
    public function test_a_wrong_upload_names_the_photo(): void
    {
        $admin = User::where('email', 'admin@salla.jo')->first();
        $product = Product::first();
        $fake = UploadedFile::fake()->create('notes.txt', 1, 'text/plain');

        $message = $this->actingAs($admin)
            ->post('/api/admin/images/product/' . $product->id, ['images' => [$fake]], ['Accept' => 'application/json'])
            ->assertStatus(422)->json('errors')['images.0'][0];

        $this->assertStringContainsString('photo', $message);
        $this->assertStringNotContainsString('images.0', $message);
    }

    private const DELIVERY = [
        'recipient_name' => 'Huda Haddad', 'recipient_phone' => '0795551234',
        'city' => 'Amman', 'area' => 'Abdoun', 'street' => 'Prince Hashem St', 'building' => '14',
        'payment_method' => 'cash',
    ];

    /** The test customer's cart with a basket, one product and a template card. */
    private function cartWithCard(): CardDesign
    {
        $this->actingAs($this->customer());
        $this->putJson('/api/cart/basket', ['basket_id' => Basket::where('slug', 'oval-picnic-basket')->value('id')])->assertOk();
        $this->putJson('/api/cart/items/' . Product::where('slug', 'medjool-dates-500g')->value('id'), ['quantity' => 1])->assertOk();
        $design = CardDesign::where('is_active', true)->first();
        $this->postJson('/api/cart/card', ['source' => 'template', 'card_design_id' => $design->id, 'message' => 'Happy birthday'])->assertOk();

        return $design;
    }

    private function order()
    {
        return $this->postJson('/api/orders', self::DELIVERY + ['delivery_date' => today()->addDays(2)->toDateString()]);
    }

    // QA-BL-02: a card hidden after it went into the cart is not ordered
    public function test_a_hidden_card_design_cannot_be_ordered(): void
    {
        $design = $this->cartWithCard();
        $design->update(['is_active' => false]);
        $count = Order::count();

        $this->order()->assertStatus(422)->assertJsonPath('errors.cart.0', 'The card you chose is no longer available. Please choose another.');
        $this->assertSame($count, Order::count());
    }

    // QA-BL-02: a deleted card is not quietly charged at the AI card price
    public function test_a_deleted_card_design_cannot_be_ordered(): void
    {
        $design = $this->cartWithCard();
        $design->delete();

        $this->getJson('/api/cart')->assertOk()->assertJsonPath('card_price', 0);
        $this->order()->assertStatus(422);
    }

    // QA-BL-02: the card is charged the price it has when the order is placed
    public function test_the_order_keeps_the_card_price_shown(): void
    {
        $design = $this->cartWithCard();

        $reference = $this->order()->assertCreated()->json('data.reference');
        $this->assertEquals((float) $design->price, (float) Order::where('reference', $reference)->value('card_price'));
    }

    // QA-BL-03: a ready-made gift hidden after it went into the cart is not ordered
    public function test_a_hidden_ready_made_gift_cannot_be_ordered(): void
    {
        $this->actingAs($this->customer());
        $gift = ReadyMadeBasket::where('is_active', true)->get()->first(fn ($rm) => $rm->isAvailable());
        $this->postJson('/api/cart/ready-made/' . $gift->id)->assertOk();
        $gift->update(['is_active' => false]);
        $count = Order::count();

        $this->order()->assertStatus(422)->assertJsonPath('errors.cart.0', 'This ready-made gift is no longer available.');
        $this->assertSame($count, Order::count());
    }

    // QA-SEC-03: a Content-Security-Policy runs only Salla's own scripts and the inline ones with this page's nonce
    public function test_pages_send_a_content_security_policy_with_a_nonce(): void
    {
        $response = $this->get('/')->assertOk();
        $policy = $response->headers->get('Content-Security-Policy');

        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-([A-Za-z0-9]+)'/", $policy);
        preg_match("/'nonce-([A-Za-z0-9]+)'/", $policy, $nonce);
        $this->assertStringNotContainsString("'unsafe-inline' ", explode(';', explode('script-src', $policy)[1])[0]);
        $this->assertStringContainsString("object-src 'none'", $policy);
        $this->assertStringContainsString("frame-ancestors 'self'", $policy);

        // every inline script of the page carries that nonce (none would run otherwise)
        $html = $response->getContent();
        $this->assertSame(0, preg_match('/<script(?![^>]*\bnonce=)[^>]*>/', $html));
        $this->assertStringContainsString('nonce="' . $nonce[1] . '"', $html);

        // a new page gets a new nonce
        $this->assertNotSame($policy, $this->get('/')->headers->get('Content-Security-Policy'));
    }

    // UX-01 (shorter delivery form): a place pinned on the map needs no street; without a pin the street is still asked
    public function test_the_street_is_needed_only_without_a_map_pin(): void
    {
        $this->actingAs($this->customer());
        $fill = function () {
            $this->putJson('/api/cart/basket', ['basket_id' => Basket::where('slug', 'oval-picnic-basket')->value('id')])->assertOk();
            $this->putJson('/api/cart/items/' . Product::where('slug', 'medjool-dates-500g')->value('id'), ['quantity' => 1])->assertOk();
        };
        $delivery = ['street' => '', 'delivery_date' => today()->addDays(2)->toDateString()] + self::DELIVERY;

        $fill();
        $this->postJson('/api/orders', $delivery)->assertStatus(422)->assertJsonValidationErrors('street');

        $reference = $this->postJson('/api/orders', ['latitude' => '31.9539', 'longitude' => '35.9106'] + $delivery)
            ->assertCreated()->json('data.reference');
        $order = Order::where('reference', $reference)->first();
        $this->assertNull($order->street);
        $this->assertStringNotContainsString(', ,', $order->fullAddress());
    }
}
