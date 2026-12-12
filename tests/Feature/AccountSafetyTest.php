<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\GoogleController;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Round 11, from the outside pre-launch review (each one tried, then fixed):
 * 1. changing the e-mail in the profile no longer keeps it "proven" (the way around the Google pre-hijacking fix)
 * 2. a stranger typing wrong passwords locks only himself, not the real owner
 * 3. the language switch never sends the visitor to another site
 * 4. dashboard revenue counts a card order only once it is paid
 */
class AccountSafetyTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_a_new_email_in_the_profile_is_not_proven_and_google_takes_the_account_back(): void
    {
        $attacker = User::where('email', 'customer@salla.jo')->first();
        $attacker->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($attacker)->patchJson('/api/profile', ['name' => $attacker->name, 'email' => 'victim@gmail.com'])->assertOk();
        $this->assertNull($attacker->fresh()->email_verified_at);

        // the real owner of victim@gmail.com signs in with Google: the attacker's password stops working
        GoogleController::linkByEmail($attacker->fresh(), 'google-123');
        $this->assertFalse(Hash::check('Salla@2026', $attacker->fresh()->password));

        // saving the profile without changing the e-mail keeps a proven e-mail proven
        $owner = User::where('email', 'admin@salla.jo')->first();
        $owner->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($owner)->patchJson('/api/profile', ['name' => 'New Name', 'email' => 'admin@salla.jo'])->assertOk();
        $this->assertNotNull($owner->fresh()->email_verified_at);
    }

    public function test_wrong_passwords_from_one_address_lock_only_that_address(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);   // the per-address route limit is not what is tested here

        for ($i = 0; $i < 10; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.66'])
                ->postJson('/login', ['email' => 'customer@salla.jo', 'password' => 'wrong-' . $i])->assertStatus(422);
        }

        // the stranger is locked, even with the right password
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.66'])
            ->postJson('/login', ['email' => 'customer@salla.jo', 'password' => 'Salla@2026'])
            ->assertStatus(422)->assertJsonPath('errors.email.0', fn ($m) => str_starts_with($m, 'Too many wrong passwords for this account'));

        // the owner, on his own connection, still signs in
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->postJson('/login', ['email' => 'customer@salla.jo', 'password' => 'Salla@2026'])->assertOk();
    }

    public function test_language_switch_ignores_a_referer_from_another_site(): void
    {
        $this->get('/language/ar', ['Referer' => 'https://evil.example/phish'])->assertRedirect('/');

        $this->get('/language/en', ['Referer' => url('/catalog?lang=ar&page=2')])->assertRedirect(url('/catalog?page=2'));
    }

    public function test_dashboard_revenue_skips_unpaid_card_orders(): void
    {
        $admin = User::where('role', 'admin')->first();
        $order = Order::where('status', '!=', 'cancelled')->where('created_at', '>=', today()->subDays(29))->first();
        $this->assertNotNull($order, 'the demo data has a recent order');
        $order->forceFill(['payment_method' => 'card', 'payment_status' => 'paid'])->save();

        $paid = $this->actingAs($admin)->getJson('/api/admin/stats?days=30')->json('kpis.revenue.value');

        $order->forceFill(['payment_status' => 'pending'])->save();
        $unpaid = $this->actingAs($admin)->getJson('/api/admin/stats?days=30')->json('kpis.revenue.value');

        $this->assertEqualsWithDelta((float) $paid - (float) $order->total, (float) $unpaid, 0.01);
    }
}
