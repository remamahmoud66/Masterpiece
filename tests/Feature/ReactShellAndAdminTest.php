<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderCard;
use App\Models\ReadyMadeBasket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The last pages moved to React: ready-made gifts, signing in, the recipient's pages and the admin dashboard.
 */
class ReactShellAndAdminTest extends TestCase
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

    // ---------- ready-made gifts ----------

    public function test_the_ready_made_pages_get_the_gifts_and_the_guide(): void
    {
        $this->getJson('/api/pages/ready-made')->assertOk()
            ->assertJsonStructure(['sets' => [['slug', 'name', 'price', 'recipients']], 'recipients' => [['value', 'name']], 'occasions']);

        $set = ReadyMadeBasket::where('is_active', true)->first();
        $this->getJson('/api/pages/ready-made/' . $set->slug)->assertOk()
            ->assertJsonPath('set.slug', $set->slug)
            ->assertJsonStructure(['set' => ['photos', 'items' => [['name', 'quantity']], 'stock'], 'others']);
    }

    public function test_a_draft_ready_made_gift_is_not_shown(): void
    {
        $set = ReadyMadeBasket::first();
        $set->update(['is_active' => false]);

        $this->getJson('/api/pages/ready-made/' . $set->slug)->assertNotFound();
    }

    // ---------- signing in from React ----------

    public function test_react_logs_in_with_json_and_is_told_where_to_go(): void
    {
        // the "back" address travels with the form (React pages skip the controller's show())
        $this->postJson('/login', ['email' => 'customer@salla.jo', 'password' => 'Salla@2026', 'back' => '/checkout'])
            ->assertOk()->assertJsonPath('redirect', url('/checkout'));
        $this->assertAuthenticatedAs($this->customer());
    }

    public function test_a_wrong_password_answers_with_the_error_for_the_form(): void
    {
        $this->postJson('/login', ['email' => 'customer@salla.jo', 'password' => 'wrong-password'])
            ->assertStatus(422)->assertJsonValidationErrors('email');
        $this->assertGuest();
    }

    public function test_the_sign_in_pages_get_their_pictures_and_no_reset_yet(): void
    {
        // from the site itself (the browser says where it comes from: Sanctum then gives the request its session)
        $this->withHeader('Referer', config('app.url'))->getJson('/api/pages/auth')->assertOk()
            ->assertJsonCount(2, 'columns')
            ->assertJsonPath('reset_email', null)
            ->assertJsonPath('reset_verified', false);

        // asked directly, with no session at all: still an answer, not a crash
        $this->getJson('/api/pages/auth')->assertOk()
            ->assertJsonCount(2, 'columns')
            ->assertJsonPath('reset_email', null)
            ->assertJsonPath('reset_verified', false);
    }

    // ---------- the recipient's pages (no login) ----------

    public function test_the_demo_card_opens_and_a_cancelled_order_card_does_not(): void
    {
        $this->getJson('/api/pages/card/demo')->assertOk()->assertJsonStructure(['token', 'message', 'design']);
        $this->getJson('/api/pages/card/no-such-card')->assertNotFound();

        $card = OrderCard::with('order')->first();
        $card->order->update(['status' => 'cancelled']);
        $this->getJson('/api/pages/card/' . $card->qr_token)->assertNotFound();
    }

    public function test_opening_a_card_counts_a_view(): void
    {
        $card = OrderCard::whereHas('order', fn ($q) => $q->where('status', '!=', 'cancelled'))->first();
        $views = $card->views;

        $this->getJson('/api/pages/card/' . $card->qr_token)->assertOk()->assertJsonPath('token', $card->qr_token);
        $this->assertSame($views + 1, $card->fresh()->views);
    }

    public function test_the_gift_link_shows_no_price_and_an_unknown_link_is_not_found(): void
    {
        $this->getJson('/api/pages/gift/no-such-link')->assertNotFound();

        $order = Order::where('status', 'pending')->first();
        $order->update(['recipient_token' => 'test-token-123']);

        $res = $this->getJson('/api/pages/gift/test-token-123')->assertOk()
            ->assertJsonStructure(['sender', 'confirmed', 'can_change', 'address', 'cities', 'min_date', 'max_date']);
        $this->assertArrayNotHasKey('total', $res->json());   // it is a surprise: no price
    }

    // ---------- the admin dashboard ----------

    public function test_the_admin_pages_are_the_react_admin_shell_for_admins_only(): void
    {
        $this->get('/admin')->assertRedirect('/login?back=' . rawurlencode('/admin'));                          // a guest signs in first
        $this->actingAs($this->customer())->get('/admin/orders')->assertForbidden();   // a customer is not let in

        foreach (['/admin', '/admin/orders', '/admin/products', '/admin/cards', '/admin/insights', '/admin/subscribers'] as $page) {
            $this->actingAs($this->admin())->get($page)->assertOk()
                ->assertSee('<div id="root"></div>', false)
                ->assertSee('data-shell="admin"', false)
                ->assertSee('/css/admin.css', false)
                ->assertDontSee('/css/maison.css', false)     // no shop styles in the admin
                ->assertDontSee('maison-veil', false);
        }
    }

    public function test_the_shop_shell_keeps_its_own_styles(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('data-shell="shop"', false)
            ->assertSee('/css/maison.css', false)
            ->assertDontSee('/css/admin.css', false);
    }

    public function test_the_csv_export_is_still_a_download(): void
    {
        $this->actingAs($this->admin())->get('/admin/subscribers/export')
            ->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_the_admin_forms_get_their_choices(): void
    {
        $this->actingAs($this->customer())->getJson('/api/admin/options')->assertForbidden();

        $this->actingAs($this->admin())->getJson('/api/admin/options')->assertOk()
            ->assertJsonStructure([
                'statuses', 'motifs', 'layouts',
                'categories' => [['value', 'label']], 'types' => [['value', 'label']], 'card_categories' => [['value', 'label']],
                'baskets' => [['value', 'label']], 'products' => [['id', 'name', 'price']], 'recipients' => [['value', 'label']],
            ])
            ->assertJsonMissing(['moon']);   // the moon drawing is kept for Ramadan cards made by AI only
    }

    public function test_the_bell_speaks_the_admins_language(): void
    {
        config(['app.locale' => 'ar']);

        $text = $this->actingAs($this->admin())->getJson('/api/admin/notifications')->assertOk()->json('data.0.text');

        $this->assertNotNull($text);
        $this->assertDoesNotMatchRegularExpression('/[A-Za-z]/', $text);
    }
}
