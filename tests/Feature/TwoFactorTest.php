<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TwoFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

/**
 * Two-step sign-in for the team (QA-SEC-04): the password alone no longer opens an admin account that turned it on.
 */
class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function admin(): User
    {
        return User::where('email', 'admin@salla.jo')->first();
    }

    // an admin with two-step sign-in already on
    private function adminWithTwoFactor(): array
    {
        $secret = TwoFactor::newSecret();
        $this->admin()->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();

        return [$this->admin(), $secret];
    }

    private function codeNow(string $secret): string
    {
        return TwoFactor::code($secret, intdiv(time(), 30));
    }

    // the codes match the standard's own example (RFC 6238, SHA-1, 59 seconds -> 94287082, last 6 digits)
    public function test_the_codes_follow_the_totp_standard(): void
    {
        // "12345678901234567890" in base32
        $this->assertSame('287082', TwoFactor::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', intdiv(59, 30)));
        $this->assertSame('081804', TwoFactor::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', intdiv(1111111109, 30)));
        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', TwoFactor::newSecret());
    }

    public function test_the_password_alone_does_not_sign_in_when_two_step_is_on(): void
    {
        $this->adminWithTwoFactor();

        $this->postJson('/login', ['email' => 'admin@salla.jo', 'password' => 'Salla@2026'])
            ->assertOk()->assertJsonPath('redirect', route('two-factor.login'));
        $this->assertGuest();
        $this->getJson('/api/admin/stats')->assertUnauthorized();
    }

    public function test_the_right_code_signs_in_and_a_wrong_one_does_not(): void
    {
        [$admin, $secret] = $this->adminWithTwoFactor();
        $this->postJson('/login', ['email' => 'admin@salla.jo', 'password' => 'Salla@2026'])->assertOk();

        $wrong = $this->codeNow($secret) === '000000' ? '111111' : '000000';
        $this->postJson('/login/two-factor', ['code' => $wrong])->assertStatus(422);
        $this->assertGuest();

        $this->postJson('/login/two-factor', ['code' => $this->codeNow($secret)])
            ->assertOk()->assertJsonPath('redirect', route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    // a code that worked once cannot be used again (seen over a shoulder, copied from a screen)
    public function test_a_code_works_only_once(): void
    {
        [, $secret] = $this->adminWithTwoFactor();
        $code = $this->codeNow($secret);

        $this->postJson('/login', ['email' => 'admin@salla.jo', 'password' => 'Salla@2026']);
        $this->postJson('/login/two-factor', ['code' => $code])->assertOk();
        $this->postJson('/logout');

        $this->postJson('/login', ['email' => 'admin@salla.jo', 'password' => 'Salla@2026']);
        $this->postJson('/login/two-factor', ['code' => $code])->assertStatus(422);
        $this->assertGuest();
    }

    // the code page cannot be used without the password first
    public function test_the_code_step_needs_the_password_step(): void
    {
        [, $secret] = $this->adminWithTwoFactor();

        $this->get('/login/two-factor')->assertRedirect(route('login'));
        $this->postJson('/login/two-factor', ['code' => $this->codeNow($secret)])->assertStatus(422);
        $this->assertGuest();
    }

    // five wrong codes for one account = locked for a few minutes, even with the right code after
    public function test_too_many_wrong_codes_lock_the_account_for_a_while(): void
    {
        [, $secret] = $this->adminWithTwoFactor();
        $this->postJson('/login', ['email' => 'admin@salla.jo', 'password' => 'Salla@2026']);
        $wrong = $this->codeNow($secret) === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/login/two-factor', ['code' => $wrong])->assertStatus(422);
        }
        $this->withoutMiddleware(ThrottleRequests::class)
            ->postJson('/login/two-factor', ['code' => $this->codeNow($secret)])
            ->assertStatus(422)->assertJsonPath('errors.code.0', 'Too many wrong codes. Please wait a few minutes and try again.');
        $this->assertGuest();
    }

    // a password reset by e-mail is not the second step either
    public function test_a_password_reset_still_asks_for_the_code(): void
    {
        $this->adminWithTwoFactor();

        $this->withSession(['reset_verified' => 'admin@salla.jo'])
            ->postJson('/forgot-password/new', ['password' => 'NewPass2027', 'password_confirmation' => 'NewPass2027'])
            ->assertOk()->assertJsonPath('redirect', route('two-factor.login'));
        $this->assertGuest();
    }

    // accounts without it sign in as before
    public function test_accounts_without_two_step_sign_in_as_before(): void
    {
        $this->postJson('/login', ['email' => 'admin@salla.jo', 'password' => 'Salla@2026'])
            ->assertOk()->assertJsonPath('redirect', route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->admin());
    }

    // turning it on: a key, then the first code proves the app has it; the key is stored encrypted
    public function test_an_admin_turns_it_on_and_off(): void
    {
        $this->actingAs($this->admin());
        $this->getJson('/api/admin/two-factor')->assertOk()->assertJsonPath('enabled', false);

        $setup = $this->postJson('/api/admin/two-factor')->assertOk()->json();
        $this->assertStringStartsWith('otpauth://totp/', $setup['qr']);

        $this->postJson('/api/admin/two-factor/confirm', ['code' => '12345'])->assertStatus(422);
        $this->postJson('/api/admin/two-factor/confirm', ['code' => $this->codeNow($setup['secret'])])->assertOk()->assertJsonPath('enabled', true);

        $this->assertTrue($this->admin()->hasTwoFactor());
        $raw = \DB::table('users')->where('id', $this->admin()->id)->value('two_factor_secret');
        $this->assertStringNotContainsString($setup['secret'], $raw);   // encrypted in the database
        $this->assertArrayNotHasKey('two_factor_secret', $this->admin()->toArray());   // never in a JSON answer

        // off needs the password
        $this->deleteJson('/api/admin/two-factor', ['password' => 'wrong-one'])->assertStatus(422);
        $this->deleteJson('/api/admin/two-factor', ['password' => 'Salla@2026'])->assertOk()->assertJsonPath('enabled', false);
        $this->assertFalse($this->admin()->fresh()->hasTwoFactor());
    }

    // a customer cannot reach the admin setting
    public function test_customers_cannot_reach_the_setting(): void
    {
        $this->actingAs(User::where('email', 'customer@salla.jo')->first())
            ->postJson('/api/admin/two-factor')->assertForbidden();
    }

    // a lost phone: the owner turns it off on the server
    public function test_the_owner_can_turn_it_off_for_a_lost_phone(): void
    {
        $this->adminWithTwoFactor();

        $this->artisan('salla:two-factor-off', ['email' => 'admin@salla.jo'])->assertSuccessful();
        $this->assertFalse($this->admin()->fresh()->hasTwoFactor());
    }
}
