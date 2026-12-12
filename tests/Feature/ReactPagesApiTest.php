<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The data the React gift steps ask for (/api/pages/...): what each page gets, and who may see it.
 */
class ReactPagesApiTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function customer(): User
    {
        return User::where('email', 'customer@salla.jo')->first();
    }

    public function test_the_shop_pages_get_their_filters(): void
    {
        $this->getJson('/api/pages/baskets')->assertOk()->assertJsonStructure(['types' => [['slug', 'name', 'icon']]]);
        $this->getJson('/api/pages/products')->assertOk()->assertJsonStructure(['categories' => [['slug', 'name', 'icon']]]);
        $this->getJson('/api/pages/cards')->assertOk()->assertJsonStructure(['categories' => [['slug', 'name', 'icon']], 'ai_price']);
    }

    public function test_a_product_page_gets_the_product_and_suggestions(): void
    {
        $product = Product::where('is_active', true)->first();

        $this->getJson('/api/pages/products/' . $product->slug)->assertOk()
            ->assertJsonPath('product.slug', $product->slug)
            ->assertJsonStructure(['product' => ['photos', 'thumbs'], 'also_added', 'more', 'baskets']);
    }

    public function test_a_hidden_product_is_not_found(): void
    {
        $product = Product::first();
        $product->update(['is_active' => false]);

        $this->getJson('/api/pages/products/' . $product->slug)->assertNotFound();
    }

    public function test_the_checkout_needs_a_login_and_a_gift(): void
    {
        $this->getJson('/api/pages/checkout')->assertUnauthorized();

        // signed in, but nothing chosen yet: React sends them back to the first step
        $this->actingAs($this->customer())->getJson('/api/pages/checkout')
            ->assertOk()->assertJsonPath('back', '/baskets');
    }

    public function test_only_the_owner_sees_the_thank_you_page(): void
    {
        $customer = $this->customer();
        $mine = Order::where('user_id', $customer->id)->first();
        $someoneElses = Order::where('user_id', '!=', $customer->id)->first();

        $this->actingAs($customer)->getJson('/api/pages/orders/' . $mine->reference . '/thank-you')
            ->assertOk()->assertJsonPath('reference', $mine->reference);

        $this->actingAs($customer)->getJson('/api/pages/orders/' . $someoneElses->reference . '/thank-you')
            ->assertNotFound();
    }

    public function test_after_logging_in_the_guest_goes_back_to_the_react_page(): void
    {
        $this->get('/login?back=' . urlencode('/checkout'))->assertOk();
        $this->post('/login', ['email' => 'customer@salla.jo', 'password' => 'Salla@2026'])
            ->assertRedirect(url('/checkout'));
    }

    public function test_back_never_sends_anyone_to_another_site(): void
    {
        foreach (['//evil.example', 'https://evil.example', '/\\evil.example'] as $back) {
            $this->get('/login?back=' . urlencode($back))->assertOk();
            $this->post('/login', ['email' => 'customer@salla.jo', 'password' => 'Salla@2026'])
                ->assertRedirect(route('home'));
            $this->post('/logout');
        }
    }

    public function test_the_account_pages_are_react_pages_behind_the_login(): void
    {
        $order = Order::where('user_id', $this->customer()->id)->first();
        $pages = ['/my-basket', '/my-basket/' . $order->reference, '/favorites', '/occasions', '/profile'];

        foreach ($pages as $page) {
            $this->get($page)->assertRedirect('/login?back=' . rawurlencode($page));   // a guest signs in first
            $this->actingAs($this->customer())->get($page)->assertOk()->assertSee('<div id="root"></div>', false);
            auth()->logout();
        }
    }

    public function test_the_profile_page_gets_its_choices_and_numbers(): void
    {
        $this->getJson('/api/pages/profile')->assertUnauthorized();

        $this->actingAs($this->customer())->getJson('/api/pages/profile')->assertOk()
            ->assertJsonStructure(['cities' => [['value', 'name']], 'favorites_count', 'member_year']);
    }

    public function test_the_occasion_form_gets_its_choices_in_arabic(): void
    {
        config(['app.locale' => 'ar']);

        $res = $this->actingAs($this->customer())->getJson('/api/pages/occasions')->assertOk()
            ->assertJsonCount(4, 'types')->assertJsonCount(12, 'months')->assertJsonCount(4, 'remind');

        $this->assertSame(__('occasion_type.birthday'), $res->json('types.0.name'));
        $this->assertDoesNotMatchRegularExpression('/[A-Za-z]/', $res->json('months.0.name'));
    }
}
