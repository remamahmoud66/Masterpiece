<?php

namespace Tests\Feature;

use App\Models\Basket;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReadyMadeBasket;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Money and stock safety: cancelling, refunds, unpaid card orders, price changes, and the background clean-ups.
 */
class OrderSafetyTest extends TestCase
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

    /** A real order placed through the API by the test customer. */
    private function placeOrder(array $extra = []): Order
    {
        $this->actingAs($this->customer());
        $this->putJson('/api/cart/basket', ['basket_id' => Basket::where('slug', 'oval-picnic-basket')->value('id')])->assertOk();
        $this->putJson('/api/cart/items/' . Product::where('slug', 'medjool-dates-500g')->value('id'), ['quantity' => 2])->assertOk();

        $reference = $this->postJson('/api/orders', array_merge([
            'recipient_name' => 'Huda Haddad', 'recipient_phone' => '0795551234',
            'city' => 'Amman', 'area' => 'Abdoun', 'street' => 'Prince Hashem St', 'building' => '14',
            'delivery_date' => today()->addDays(2)->toDateString(), 'payment_method' => 'cash',
        ], $extra))->assertCreated()->json('data.reference');

        return Order::where('reference', $reference)->with('items')->first();
    }

    public function test_a_customer_cannot_cancel_a_paid_order(): void
    {
        $order = $this->placeOrder();
        $order->update(['payment_method' => 'card', 'payment_status' => 'paid', 'status' => 'confirmed']);

        $this->patchJson("/api/orders/{$order->reference}/cancel")->assertStatus(422);
        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_the_team_cancels_a_paid_order_and_marks_the_refund(): void
    {
        $order = $this->placeOrder();
        $order->update(['payment_method' => 'card', 'payment_status' => 'paid', 'status' => 'confirmed']);

        $this->actingAs($this->admin());
        $this->patchJson("/api/admin/orders/{$order->id}/status", ['status' => 'cancelled'])->assertOk();
        $this->assertTrue($order->fresh()->refundDue());
        $this->getJson("/api/admin/orders/{$order->id}")->assertOk()->assertJsonPath('data.refund_due', true);

        $this->patchJson("/api/admin/orders/{$order->id}/refunded")->assertOk();
        $this->assertNotNull($order->fresh()->refunded_at);
        $this->assertFalse($order->fresh()->refundDue());

        // only once
        $this->patchJson("/api/admin/orders/{$order->id}/refunded")->assertStatus(422);
    }

    public function test_customers_cannot_mark_a_refund(): void
    {
        $order = $this->placeOrder();
        $this->patchJson("/api/admin/orders/{$order->id}/refunded")->assertForbidden();
    }

    public function test_cancelling_twice_puts_the_stock_back_only_once(): void
    {
        $order = $this->placeOrder();
        $product = Product::where('slug', 'medjool-dates-500g')->first();
        $before = $product->stock;

        app(OrderService::class)->cancel($order);
        app(OrderService::class)->cancel($order);   // a double click, or the customer and the team together

        $this->assertSame($before + 2, $product->fresh()->stock);
        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_a_hidden_product_in_the_basket_stops_the_order(): void
    {
        $this->actingAs($this->customer());
        $product = Product::where('slug', 'medjool-dates-500g')->first();
        $this->putJson('/api/cart/basket', ['basket_id' => Basket::where('slug', 'oval-picnic-basket')->value('id')]);
        $this->putJson("/api/cart/items/{$product->id}", ['quantity' => 1])->assertOk();

        $product->update(['is_active' => false]);

        $this->postJson('/api/orders', [
            'recipient_name' => 'Huda', 'recipient_phone' => '0795551234', 'city' => 'Amman', 'area' => 'Abdoun',
            'street' => 'Main', 'building' => '1', 'delivery_date' => today()->addDays(2)->toDateString(), 'payment_method' => 'cash',
        ])->assertStatus(422);
        $this->assertSame(0, Order::where('recipient_name', 'Huda')->count());
    }

    public function test_a_price_that_changed_while_ordering_stops_the_order(): void
    {
        $this->actingAs($this->customer());
        $product = Product::where('slug', 'medjool-dates-500g')->first();
        $this->putJson('/api/cart/basket', ['basket_id' => Basket::where('slug', 'oval-picnic-basket')->value('id')]);
        $this->putJson("/api/cart/items/{$product->id}", ['quantity' => 1])->assertOk();

        // The customer saw the old price; the team raises it in the same moment.
        $seen = app(CartService::class)->summary();
        $this->app->instance(CartService::class, new class($seen) extends CartService
        {
            public function __construct(private array $seen) {}

            public function summary(): array
            {
                return $this->seen;
            }
        });
        $product->update(['price' => $product->price + 1]);

        try {
            app(OrderService::class)->place($this->customer(), [
                'recipient_name' => 'Huda', 'recipient_phone' => '0795551234', 'city' => 'Amman', 'area' => 'Abdoun',
                'street' => 'Main', 'building' => '1', 'delivery_date' => today()->addDays(2)->toDateString(),
            ], 'cash');
            $this->fail('The order went through with a price the customer never saw.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('A price in your basket has just changed', $e->getMessage());
        }
        $this->assertSame(0, Order::where('recipient_name', 'Huda')->count());
    }

    /**
     * Freeze what the customer saw, let $meanwhile change the shop, then place the order.
     * This reaches the checks that run under the row lock. Returns the refusal message.
     */
    private function refusalAfter(callable $meanwhile): string
    {
        $seen = app(CartService::class)->summary();
        $this->app->instance(CartService::class, new class($seen) extends CartService
        {
            public function __construct(private array $seen) {}

            public function summary(): array
            {
                return $this->seen;
            }
        });
        $meanwhile();

        try {
            app(OrderService::class)->place($this->customer(), [
                'recipient_name' => 'Huda', 'recipient_phone' => '0795551234', 'city' => 'Amman', 'area' => 'Abdoun',
                'street' => 'Main', 'building' => '1', 'delivery_date' => today()->addDays(2)->toDateString(),
            ], 'cash');
        } catch (ValidationException $e) {
            $this->assertSame(0, Order::where('recipient_name', 'Huda')->count());

            return $e->getMessage();
        }
        $this->fail('The order went through although the shop changed under it.');
    }

    private function cartWithDates(int $quantity = 1): Product
    {
        $this->actingAs($this->customer());
        $product = Product::where('slug', 'medjool-dates-500g')->first();
        $this->putJson('/api/cart/basket', ['basket_id' => Basket::where('slug', 'oval-picnic-basket')->value('id')])->assertOk();
        $this->putJson("/api/cart/items/{$product->id}", ['quantity' => $quantity])->assertOk();

        return $product;
    }

    private function cartWithReadyMade(): ReadyMadeBasket
    {
        $this->actingAs($this->customer());
        $gift = ReadyMadeBasket::where('is_active', true)->get()->first(fn ($rm) => $rm->isAvailable());
        $this->postJson('/api/cart/ready-made/' . $gift->id)->assertOk();

        return $gift;
    }

    public function test_a_basket_that_sold_out_while_ordering_stops_the_order(): void
    {
        $this->cartWithDates();

        $message = $this->refusalAfter(fn () => Basket::where('slug', 'oval-picnic-basket')->update(['stock' => 0]));

        $this->assertSame('The basket you chose just sold out.', $message);
    }

    public function test_a_product_that_ran_short_while_ordering_stops_the_order(): void
    {
        $product = $this->cartWithDates(2);

        $message = $this->refusalAfter(fn () => $product->update(['stock' => 1]));

        $this->assertStringContainsString('is no longer available in this quantity.', $message);
    }

    public function test_a_ready_made_gift_that_sold_out_while_ordering_stops_the_order(): void
    {
        $gift = $this->cartWithReadyMade();

        $message = $this->refusalAfter(fn () => $gift->update(['stock' => 0]));

        $this->assertSame('This gift is sold out at the moment.', $message);
    }

    public function test_a_ready_made_price_that_changed_while_ordering_stops_the_order(): void
    {
        $gift = $this->cartWithReadyMade();

        $message = $this->refusalAfter(fn () => $gift->update(['price' => $gift->price + 1]));

        $this->assertStringContainsString('A price in your basket has just changed', $message);
    }

    public function test_a_late_payment_on_a_cancelled_order_shows_a_refund(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test']);
        $order = $this->placeOrder();
        $order->update(['payment_method' => 'card', 'payment_status' => 'pending', 'stripe_session_id' => 'cs_late']);
        app(OrderService::class)->cancel($order);

        $payload = json_encode(['type' => 'checkout.session.completed',
            'data' => ['object' => ['id' => 'cs_late', 'payment_status' => 'paid', 'client_reference_id' => $order->reference]]]);
        $time = time();
        $this->call('POST', '/api/stripe/webhook', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t={$time},v1=" . hash_hmac('sha256', $time . '.' . $payload, 'whsec_test'),
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk();

        $order->refresh();
        $this->assertSame('cancelled', $order->status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertTrue($order->refundDue());
    }

    public function test_unpaid_card_orders_are_released_after_two_hours(): void
    {
        $product = Product::where('slug', 'medjool-dates-500g')->first();
        $old = $this->placeOrder();
        $recent = $this->placeOrder();
        $paid = $this->placeOrder();
        $stock = $product->fresh()->stock;

        $old->update(['payment_method' => 'card', 'payment_status' => 'pending']);
        $old->forceFill(['created_at' => now()->subHours(3)])->save();
        $recent->update(['payment_method' => 'card', 'payment_status' => 'pending']);
        $paid->update(['payment_method' => 'card', 'payment_status' => 'paid', 'status' => 'confirmed']);
        $paid->forceFill(['created_at' => now()->subHours(3)])->save();

        $this->artisan('salla:release-unpaid')->assertSuccessful();

        $this->assertSame('cancelled', $old->fresh()->status);
        $this->assertSame('failed', $old->fresh()->payment_status);
        $this->assertSame('pending', $recent->fresh()->status);
        $this->assertSame('confirmed', $paid->fresh()->status);
        $this->assertSame($stock + 2, $product->fresh()->stock);
    }

    public function test_old_temporary_card_files_are_cleaned(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('cards/tmp/old.png', 'x');
        Storage::disk('public')->put('cards/tmp/new.png', 'x');
        Storage::disk('public')->put('cards/kept.png', 'x');
        touch(Storage::disk('public')->path('cards/tmp/old.png'), now()->subDays(2)->getTimestamp());

        $this->artisan('salla:clean-temp')->assertSuccessful();

        Storage::disk('public')->assertMissing('cards/tmp/old.png');
        Storage::disk('public')->assertExists('cards/tmp/new.png');
        Storage::disk('public')->assertExists('cards/kept.png');   // a placed order's card is never touched
    }

    public function test_the_recipient_cannot_change_the_address_once_preparing(): void
    {
        $this->actingAs($this->customer());
        $this->putJson('/api/cart/basket', ['basket_id' => Basket::where('slug', 'oval-picnic-basket')->value('id')]);
        $this->putJson('/api/cart/items/' . Product::where('slug', 'medjool-dates-500g')->value('id'), ['quantity' => 1]);
        $reference = $this->postJson('/api/orders', [
            'delivery_mode' => 'recipient', 'recipient_name' => 'Huda', 'recipient_phone' => '0795551234', 'payment_method' => 'cash',
        ])->assertCreated()->json('data.reference');
        $order = Order::where('reference', $reference)->first();
        $order->update(['status' => 'preparing']);

        auth()->forgetGuards();
        $this->postJson('/api/gift/' . $order->recipient_token . '/address', [
            'city' => 'Irbid', 'area' => 'University St', 'street' => 'Main', 'building' => '9',
            'delivery_date' => today()->addDays(3)->toDateString(),
        ])->assertStatus(422);
        $this->assertNull($order->fresh()->city);
    }

    public function test_the_profile_saves_and_checks_the_phone(): void
    {
        $this->actingAs($this->customer());

        $this->patchJson('/api/profile', ['name' => 'Rana', 'email' => 'customer@salla.jo', 'phone' => '0791234567', 'city' => 'Irbid'])->assertOk();
        $this->assertSame('Irbid', $this->customer()->city);

        $this->patchJson('/api/profile', ['name' => 'Rana', 'email' => 'customer@salla.jo', 'phone' => '12345'])
            ->assertStatus(422)->assertJsonValidationErrors('phone');
    }

    public function test_only_real_images_can_be_uploaded_as_a_profile_photo(): void
    {
        Storage::fake('public');
        $this->actingAs($this->customer());

        $this->post('/api/profile/avatar', ['avatar' => UploadedFile::fake()->create('cv.pdf', 20, 'application/pdf')], ['Accept' => 'application/json'])
            ->assertStatus(422);
        $this->post('/api/profile/avatar', ['avatar' => UploadedFile::fake()->createWithContent('x.svg', '<svg onload="alert(1)"/>')], ['Accept' => 'application/json'])
            ->assertStatus(422);
    }

    public function test_checkout_offers_the_last_addresses_without_filling_them(): void
    {
        $this->placeOrder();
        $this->putJson('/api/cart/basket', ['basket_id' => Basket::where('slug', 'oval-picnic-basket')->value('id')]);
        $this->putJson('/api/cart/items/' . Product::where('slug', 'medjool-dates-500g')->value('id'), ['quantity' => 1]);

        $this->get('/checkout')->assertOk();
        $page = $this->getJson('/api/pages/checkout')->assertOk()
            ->assertJsonPath('past_addresses.0.recipient_name', 'Huda Haddad')
            ->assertJsonPath('past_addresses.0.area', 'Abdoun');
        // offered as a "Send again to" choice only: the form itself starts empty
        $this->assertArrayNotHasKey('street', $page->json('user'));
    }
}
