<?php

namespace Tests\Feature;

use App\Mail\PasswordCodeMail;
use App\Models\PasswordResetToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Forgot password: email code -> verify -> new password.
 */
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_reset_flow_changes_the_password(): void
    {
        Mail::fake();
        $user = User::factory()->create(['password' => 'Old12345x']);

        $this->post('/forgot-password', ['email' => $user->email])->assertRedirect('/forgot-password/code');

        $code = null;
        Mail::assertSent(PasswordCodeMail::class, function ($mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        $this->post('/forgot-password/code', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/forgot-password/code', ['code' => $code])->assertRedirect('/forgot-password/new');
        $this->post('/forgot-password/new', ['password' => 'NewPass2026', 'password_confirmation' => 'NewPass2026'])->assertRedirect('/');

        $this->assertTrue(Hash::check('NewPass2026', $user->fresh()->password));
        $this->assertFalse(PasswordResetToken::where('email', $user->email)->exists());
        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_mail_server_down_shows_a_message_instead_of_crashing(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP unreachable'));
        $user = User::factory()->create();

        $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect('/forgot-password')
            ->assertSessionHasErrors('email');

        $this->assertFalse(PasswordResetToken::where('email', $user->email)->exists());
    }
}
