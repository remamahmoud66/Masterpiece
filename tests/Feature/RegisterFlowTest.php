<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Signing up does not sign in: the new customer is sent to the login page, signs in there with what they chose,
 * and lands on the home page (not on a page remembered from before, such as /favorites).
 */
class RegisterFlowTest extends TestCase
{
    use RefreshDatabase;

    private array $form = [
        'name' => 'Lina Test',
        'email' => 'lina.test@example.test',
        'phone' => '0791234567',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
    ];

    public function test_sign_up_goes_to_login_then_home_not_the_remembered_page(): void
    {
        // a guest tried to open the favourites first, so that page is remembered
        $this->get('/favorites')->assertRedirect();

        $this->postJson('/register', $this->form)
            ->assertOk()
            ->assertJson(['redirect' => route('login')]);

        $this->assertGuest();
        $this->assertDatabaseHas('users', ['email' => 'lina.test@example.test', 'role' => 'customer']);
        $this->assertNull(session('url.intended'));
        $this->assertStringContainsString('Lina Test', (string) session('success'));

        $this->postJson('/login', ['email' => 'lina.test@example.test', 'password' => 'secret123'])
            ->assertOk()
            ->assertJson(['redirect' => route('home')]);
        $this->assertAuthenticatedAs(User::where('email', 'lina.test@example.test')->first());
    }

    public function test_sign_up_from_checkout_keeps_the_way_back(): void
    {
        $this->postJson('/register', $this->form + ['back' => '/checkout'])
            ->assertOk()
            ->assertJson(['redirect' => route('login') . '?back=' . rawurlencode('/checkout')]);

        $this->assertGuest();
    }

    public function test_a_browsing_guest_who_starts_checkout_comes_back_to_it(): void
    {
        // has an account: page → login (with the way back) → signed in → back on the page
        User::factory()->create(['email' => 'has.account@example.test', 'password' => 'secret123']);
        $this->get('/checkout')->assertRedirect('/login?back=' . rawurlencode('/checkout'));
        $this->get('/login?back=' . rawurlencode('/checkout'))->assertOk();
        $this->postJson('/login', ['email' => 'has.account@example.test', 'password' => 'secret123', 'back' => '/checkout'])
            ->assertJson(['redirect' => url('/checkout')]);
        $this->post('/logout');

        // no account yet: page → login → "Create an account" (keeps the way back) → login → back on the page
        $this->get('/checkout')->assertRedirect('/login?back=' . rawurlencode('/checkout'));
        $this->postJson('/register', $this->form + ['back' => '/checkout'])
            ->assertJson(['redirect' => route('login') . '?back=' . rawurlencode('/checkout')]);
        $this->assertGuest();
        $this->postJson('/login', ['email' => 'lina.test@example.test', 'password' => 'secret123', 'back' => '/checkout'])
            ->assertJson(['redirect' => url('/checkout')]);
    }

    public function test_a_back_to_another_site_is_ignored(): void
    {
        $this->postJson('/register', $this->form + ['back' => '//evil.example'])
            ->assertOk()
            ->assertJson(['redirect' => route('login')]);
    }
}
