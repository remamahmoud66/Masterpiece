<?php

namespace Tests\Feature;

use App\Mail\GiftThanksMail;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\ReadyMadeBasket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Holes found in the December 2026 audit, each one locked so it cannot come back.
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function aiCard(array $design): TestResponse
    {
        return $this->postJson('/api/cart/card', [
            'source' => 'ai',
            'message' => 'Good morning',
            'design' => $design + ['motif' => 'coffee', 'layout' => 'classic', 'font' => 'script'],
        ]);
    }

    // The card colours go straight into the SVG the recipient opens from the QR code:
    // anything that is not a real colour could break out of the attribute and run code on their phone.
    public function test_ai_card_colours_must_be_real_colours(): void
    {
        $this->aiCard(['paper' => '"><img', 'ink' => '#241A12', 'accent' => '#9B4433'])
            ->assertUnprocessable()->assertJsonValidationErrors('design.paper');
        $this->aiCard(['paper' => '#F7F4EE', 'ink' => 'red" a=', 'accent' => '#9B4433'])
            ->assertUnprocessable()->assertJsonValidationErrors('design.ink');
        $this->aiCard(['paper' => '#F7F4EE', 'ink' => '#241A12', 'accent' => 'url(#x)'])
            ->assertUnprocessable()->assertJsonValidationErrors('design.accent');
    }

    public function test_real_colours_are_still_accepted(): void
    {
        $this->aiCard(['paper' => '#F7F4EE', 'ink' => '#241a12', 'accent' => '#C43'])
            ->assertOk()->assertJsonPath('card.design.accent', '#C43');
    }

    // The thank-you is one message: it cannot be sent again and again to flood the sender's inbox
    // or to replace what the recipient really wrote.
    public function test_a_card_can_be_thanked_only_once(): void
    {
        Mail::fake();
        $card = Order::where('status', '!=', 'cancelled')->whereHas('card', fn ($q) => $q->whereNull('replied_at'))->first()->card;

        $this->postJson('/api/card/' . $card->qr_token . '/thanks', ['reply_message' => 'Thank you so much'])->assertOk();
        $this->postJson('/api/card/' . $card->qr_token . '/thanks', ['reply_message' => 'replaced by someone else'])->assertUnprocessable();

        $this->assertSame('Thank you so much', $card->fresh()->reply_message);
        Mail::assertSent(GiftThanksMail::class, 1);
    }

    // An e-mail like "=1+2@x.com" is valid, but Excel runs it as a formula when the team opens the export.
    public function test_the_subscriber_export_never_starts_a_cell_with_a_formula(): void
    {
        NewsletterSubscriber::create(['email' => '=1+2@evil.com', 'locale' => 'en']);
        NewsletterSubscriber::create(['email' => '@sum@evil.com', 'locale' => 'en']);

        $csv = $this->actingAs(User::where('email', 'admin@salla.jo')->first())
            ->get('/admin/subscribers/export')->assertOk()->streamedContent();

        $this->assertStringContainsString("'=1+2@evil.com", $csv);
        $this->assertStringContainsString("'@sum@evil.com", $csv);
        $this->assertDoesNotMatchRegularExpression('/^[=+\-@]/m', $csv);
    }

    // A customer who once opened an admin address lands on the home page after signing in, not on "Admins only";
    // a guest on the way to the checkout still goes back to it.
    public function test_signing_in_never_lands_a_customer_on_an_admin_page(): void
    {
        $this->get('/admin/orders')->assertRedirect('/login?back=' . rawurlencode('/admin/orders'));
        $this->post('/login', ['email' => 'customer@salla.jo', 'password' => 'Salla@2026'])->assertRedirect(route('home'));

        $this->post('/logout');
        $this->get('/my-basket')->assertRedirect('/login?back=' . rawurlencode('/my-basket'));
        $this->post('/login', ['email' => 'customer@salla.jo', 'password' => 'Salla@2026'])->assertRedirect(url('/my-basket'));
    }

    public function test_a_search_for_percent_or_underscore_does_not_list_everything(): void
    {
        $this->getJson('/api/products?search=' . urlencode('%'))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/products?search=_')->assertOk()->assertJsonCount(0, 'data');
        $this->assertNotEmpty($this->getJson('/api/products?search=Dates')->assertOk()->json('data'));   // a normal word still finds it

        $this->actingAs(User::where('email', 'admin@salla.jo')->first());
        $this->getJson('/api/admin/users?search=' . urlencode('%'))->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_a_missing_record_never_names_the_code_behind_it(): void
    {
        config(['app.debug' => false]);

        $response = $this->putJson('/api/cart/items/999999', ['quantity' => 1])->assertNotFound();

        $this->assertStringNotContainsString('App\\Models', $response->getContent());
        $response->assertJsonPath('message', 'We could not find what you were looking for.');
    }

    public function test_a_hidden_ready_made_gift_is_called_unavailable_not_sold_out(): void
    {
        $gift = ReadyMadeBasket::where('is_active', true)->first();
        $gift->update(['is_active' => false, 'stock' => 5]);

        $this->postJson('/api/cart/ready-made/' . $gift->id)
            ->assertStatus(422)
            ->assertJsonPath('errors.ready_made.0', 'This ready-made gift is no longer available.');
    }
}
