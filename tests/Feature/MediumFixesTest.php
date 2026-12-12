<?php

namespace Tests\Feature;

use App\Mail\OrderPlacedMail;
use App\Mail\PasswordCodeMail;
use App\Models\Basket;
use App\Models\CardDesign;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PasswordResetToken;
use App\Models\Product;
use App\Models\User;
use App\Services\GeminiService;
use App\Services\StripeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The medium findings of the QA review (round 6):
 * F) AI calls cannot tie up the server, G) one account cannot be guessed from many machines,
 * H) "we have your order" e-mail, sent after the answer, I) uploads cannot fill the disk, K) lighter pages.
 * Gemini is never called for real: Http::fake answers in its place.
 */
class MediumFixesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function customer(): User
    {
        return User::where('email', 'customer@salla.jo')->first();
    }

    // ---------- F) Gemini ----------

    public function test_after_gemini_fails_the_next_minute_uses_the_fallback_at_once(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([], 503)]);
        $gemini = app(GeminiService::class);

        $this->assertNull($gemini->json('hello'));
        $calls = count(Http::recorded());
        $this->assertGreaterThan(0, $calls);

        $this->assertNull($gemini->json('hello again'));
        $this->assertCount($calls, Http::recorded());   // no new call to Google: resting
    }

    public function test_the_whole_site_has_an_ai_budget_per_minute(): void
    {
        config(['services.gemini.key' => 'test-key', 'services.gemini.per_minute' => 2]);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => '{"ok": true}']]]]]])]);
        $gemini = app(GeminiService::class);

        $this->assertSame(['ok' => true], $gemini->json('one'));
        $this->assertSame(['ok' => true], $gemini->json('two'));
        $this->assertNull($gemini->json('three'));   // budget used: the non-AI fallback answers
        Http::assertSentCount(2);
    }

    // ---------- G) sign-in guessing ----------

    // round 11: 10 wrong tries lock one address (LaunchFixesTest); 50 from many addresses lock the account everywhere
    public function test_fifty_wrong_passwords_lock_the_account_even_from_new_addresses(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);   // the per-address limit is not what is tested here

        for ($i = 0; $i < 50; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.' . intdiv($i, 5) . '.' . $i])   // 5 tries per address, under its own lock
                ->postJson('/login', ['email' => 'customer@salla.jo', 'password' => 'wrong-' . $i])
                ->assertStatus(422);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.9.9.9'])->postJson('/login', ['email' => 'customer@salla.jo', 'password' => 'Salla@2026'])
            ->assertStatus(422)->assertJsonPath('errors.email.0', fn ($m) => str_starts_with($m, 'Too many wrong passwords for this account'));
        $this->assertGuest();

        // another account is not affected
        $this->postJson('/login', ['email' => 'admin@salla.jo', 'password' => 'Salla@2026'])->assertOk();
    }

    public function test_a_right_password_clears_the_count(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        for ($i = 0; $i < 9; $i++) {
            $this->postJson('/login', ['email' => 'customer@salla.jo', 'password' => 'wrong'])->assertStatus(422);
        }
        $this->postJson('/login', ['email' => 'customer@salla.jo', 'password' => 'Salla@2026'])->assertOk();
        $this->postJson('/logout');

        $this->postJson('/login', ['email' => 'customer@salla.jo', 'password' => 'wrong'])->assertStatus(422);
        $this->postJson('/login', ['email' => 'customer@salla.jo', 'password' => 'Salla@2026'])->assertOk();
    }

    public function test_new_sessions_do_not_give_more_guesses_at_a_reset_code(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        Mail::fake();
        $email = 'customer@salla.jo';
        $this->post('/forgot-password', ['email' => $email]);
        Mail::assertSent(PasswordCodeMail::class);

        // 5 wrong codes, each from a fresh browser session (each session alone would allow 5)
        for ($i = 0; $i < 5; $i++) {
            $this->flushSession();
            $this->withSession(['reset_email' => $email, 'reset_tries' => 0])
                ->post('/forgot-password/code', ['code' => '000000'])->assertSessionHasErrors('code');
        }

        $this->assertFalse(PasswordResetToken::where('email', $email)->exists());   // the code is gone
    }

    public function test_one_email_gets_at_most_five_codes_an_hour(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        Mail::fake();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/forgot-password', ['email' => 'customer@salla.jo'])->assertSessionHasNoErrors();
        }
        $this->post('/forgot-password', ['email' => 'customer@salla.jo'])->assertSessionHasErrors('email');
        Mail::assertSentCount(5);
    }

    // ---------- H) order e-mail ----------

    private function placeOrder(string $payment): Order
    {
        $this->actingAs($this->customer());
        $this->putJson('/api/cart/basket', ['basket_id' => Basket::where('slug', 'oval-picnic-basket')->value('id')])->assertOk();
        $this->putJson('/api/cart/items/' . Product::where('slug', 'medjool-dates-500g')->value('id'), ['quantity' => 1])->assertOk();

        $reference = $this->postJson('/api/orders', [
            'recipient_name' => 'Huda Haddad', 'recipient_phone' => '0795551234',
            'city' => 'Amman', 'area' => 'Abdoun', 'street' => 'Prince Hashem St', 'building' => '14',
            'delivery_date' => today()->addDays(2)->toDateString(), 'payment_method' => $payment,
        ])->assertCreated()->json('data.reference');

        return Order::where('reference', $reference)->first();
    }

    public function test_a_cash_order_gets_the_we_have_your_order_email(): void
    {
        Mail::fake();
        $order = $this->placeOrder('cash');

        Mail::assertSent(OrderPlacedMail::class, fn ($mail) => $mail->order->is($order) && $mail->hasTo('customer@salla.jo'));
        $html = (new OrderPlacedMail($order))->render();
        $this->assertStringContainsString($order->reference, $html);
    }

    public function test_a_card_order_gets_it_once_when_paid_and_never_when_cancelled(): void
    {
        Mail::fake();
        config(['services.stripe.secret' => 'sk_test_fake']);
        $order = $this->placeOrder('card');
        Mail::assertNotSent(OrderPlacedMail::class);   // not paid yet

        $stripe = app(StripeService::class);
        $stripe->markPaid($order);
        $stripe->markPaid($order->fresh());   // the webhook and the return page at the same time
        $this->app->terminate();
        Mail::assertSent(OrderPlacedMail::class, 1);

        $cancelled = $this->placeOrder('card');
        $cancelled->update(['status' => 'cancelled', 'payment_status' => 'failed']);
        $stripe->markPaid($cancelled);   // paid after cancelling: refund due, no "we have your order"
        $this->app->terminate();
        Mail::assertSent(OrderPlacedMail::class, 1);
    }

    // ---------- I) uploads ----------

    public function test_voice_and_drawing_uploads_are_limited_per_hour(): void
    {
        foreach (['/api/cart/voice', '/api/cart/card'] as $uri) {
            $route = app('router')->getRoutes()->match(request()->create($uri, 'POST'));
            $this->assertContains('throttle:uploads', $route->gatherMiddleware());
        }
    }

    public function test_uploads_pause_when_the_temporary_folder_is_full(): void
    {
        Storage::fake('public');
        $this->actingAs($this->customer());
        $this->putJson('/api/cart/basket', ['basket_id' => Basket::where('slug', 'oval-picnic-basket')->value('id')])->assertOk();
        $this->postJson('/api/cart/card', ['source' => 'template', 'card_design_id' => CardDesign::value('id'), 'message' => 'For you'])->assertOk();

        config(['salla.temp_uploads_mb' => 1]);
        Cache::put('cards-tmp-bytes', 2 * 1024 * 1024, 300);

        $this->post('/api/cart/voice', ['voice' => UploadedFile::fake()->create('voice.webm', 40, 'audio/webm')], ['Accept' => 'application/json'])
            ->assertStatus(503);
        $this->assertEmpty(Storage::disk('public')->files('cards/tmp'));

        // the hourly clean-up measures again, and uploads start again
        $this->artisan('salla:clean-temp')->assertSuccessful();
        $this->assertFalse(Cache::has('cards-tmp-bytes'));
    }

    // ---------- K) lighter pages ----------

    public function test_the_arabic_words_are_a_cacheable_file_not_inside_every_page(): void
    {
        $this->get('/language/ar');
        $page = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('/i18n/ar.js?v=', $page);
        $this->assertStringNotContainsString('"Your password was changed."', $page);   // the words are not inline any more

        $js = $this->get('/i18n/ar.js?v=1')->assertOk();
        $this->assertStringStartsWith('window.SALLA.i18n = {', $js->getContent());
        $this->assertStringContainsString('immutable', $js->headers->get('Cache-Control'));
        $this->assertEmpty($js->headers->getCookies());   // no session cookie: browsers and proxies may keep it
    }

    public function test_customers_also_added_still_ranks_by_shared_orders(): void
    {
        $product = Product::whereHas('orderItems')->where('is_active', true)->first();

        // the old way (every order line into PHP, counted there) gives the same top counts
        $orderIds = OrderItem::where('product_id', $product->id)->pluck('order_id');
        $counts = OrderItem::whereIn('order_id', $orderIds)->where('product_id', '!=', $product->id)->get()->countBy('product_id');

        $shown = collect($this->getJson('/api/pages/products/' . $product->slug)->assertOk()->json('also_added') ?? $this->getJson('/api/pages/products/' . $product->slug)->json('data.also_added'));
        $this->assertNotEmpty($shown);
        $shownCounts = $shown->map(fn ($p) => $counts[$p['id']] ?? 0)->values()->all();
        $this->assertSame($shownCounts, collect($shownCounts)->sortDesc()->values()->all());   // best first
        $this->assertSame($counts->max(), $shownCounts[0]);
    }

    // found in the final check: an old product / ready-made link answered "not found" in English to Arabic visitors
    public function test_not_found_for_an_old_product_link_speaks_arabic(): void
    {
        $this->get('/language/ar');

        foreach (['/products/no-such-product', '/ready-made/no-such-gift'] as $path) {
            app()->setLocale('en');   // like a fresh request on the server (the test app would otherwise keep the last language)
            $this->get($path)->assertNotFound()->assertSee('<html lang="ar"', false);
        }
    }
}
