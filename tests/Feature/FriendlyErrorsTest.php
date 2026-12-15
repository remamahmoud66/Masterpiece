<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/**
 * The JSON API never shows a customer a framework sentence (bootstrap/app.php). A page left open until the session
 * ended used to show "CSRF token mismatch." in red three times; now it is a plain sentence, and api.js retries first.
 */
class FriendlyErrorsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.debug' => true]);   // the worst case: with debug on, Laravel would put the crash text in the answer

        Route::middleware('api')->prefix('api/test-errors')->group(function () {
            Route::post('token', fn () => throw new TokenMismatchException('CSRF token mismatch.'));
            Route::post('forbidden', fn () => throw new AuthorizationException);
            Route::post('crash', fn () => throw new RuntimeException('SQLSTATE[42S02]: table orders_x not found'));
            Route::post('ours', fn () => abort(403, 'This card order is not paid yet.'));
            Route::post('invalid', fn () => response()->json(['message' => 'Choose a day.', 'errors' => ['day' => ['Choose a day.']]], 422));
        });
    }

    public function test_an_ended_session_is_a_plain_sentence_not_csrf_token_mismatch(): void
    {
        $this->postJson('/api/test-errors/token')->assertStatus(419)
            ->assertExactJson(['message' => 'This page was open for a while. Please try again.']);
    }

    public function test_framework_403_404_and_crashes_are_plain_sentences(): void
    {
        $this->postJson('/api/test-errors/forbidden')->assertStatus(403)->assertExactJson(['message' => 'You do not have access to this.']);
        $this->getJson('/api/no-such-route')->assertStatus(404)->assertExactJson(['message' => 'We could not find what you were looking for.']);

        $crash = $this->postJson('/api/test-errors/crash')->assertStatus(500)->assertExactJson(['message' => 'Something went wrong. Please try again.']);
        $this->assertStringNotContainsString('SQLSTATE', $crash->getContent());
    }

    public function test_our_own_messages_and_validation_pass_through(): void
    {
        $this->postJson('/api/test-errors/ours')->assertStatus(403)->assertJson(['message' => 'This card order is not paid yet.']);
        $this->postJson('/api/test-errors/invalid')->assertStatus(422)->assertJsonPath('errors.day.0', 'Choose a day.');
    }

    public function test_arabic_visitors_get_the_arabic_sentence(): void
    {
        $this->postJson('/api/test-errors/token', [], ['X-Locale' => 'ar'])->assertStatus(419)
            ->assertExactJson(['message' => 'الصفحة كانت مفتوحة من فترة طويلة. جرّب مرة ثانية.']);
    }

    public function test_pages_still_get_the_friendly_error_page_not_json(): void
    {
        $this->post('/api/test-errors/token')->assertStatus(419)->assertSee('Your session', false);
    }

    public function test_arabic_form_errors_name_every_field_in_arabic(): void
    {
        // the occasions form used to say "حقل person name مطلوب" (an English field name inside Arabic), and the summary
        // "(and 3 more errors)" stayed English
        $this->actingAs(User::factory()->create(['status' => 'active']));
        $response = $this->postJson('/api/occasions', [], ['X-Locale' => 'ar'])->assertStatus(422);

        $all = implode(' ', array_merge([$response->json('message')], ...array_values($response->json('errors'))));
        $this->assertStringContainsString('اسم الشخص', $all);
        $this->assertDoesNotMatchRegularExpression('/[A-Za-z]{3,}/', $all);
    }
}
