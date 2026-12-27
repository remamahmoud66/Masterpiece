<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

/**
 * The React frontend: Laravel serves one shell page, React draws the page and reads its data from the JSON API.
 */
class ReactFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_the_home_page_is_the_react_shell(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('<div id="root"></div>', false)
            ->assertSee('window.SALLA.user = null', false)
            ->assertSee('/build/assets/', false);   // the built React app
    }

    public function test_a_phone_gets_the_built_files_while_npm_run_dev_is_running(): void
    {
        foreach (['http://localhost' => false, 'http://172.20.10.2:8000' => true] as $address => $phone) {
            $this->app->instance('request', Request::create($address . '/card/demo'));
            Vite::useHotFile(public_path('hot'));
            (new AppServiceProvider($this->app))->boot();

            $this->assertSame($phone, Vite::hotFile() !== public_path('hot'), $address);
        }
    }

    public function test_the_shell_knows_who_is_signed_in_without_their_password(): void
    {
        $customer = User::where('email', 'customer@salla.jo')->first();

        $this->actingAs($customer)->get('/')->assertOk()
            ->assertSee('"email":"customer@salla.jo"', false)
            ->assertSee('"is_admin":false', false)
            ->assertDontSee($customer->password, false);
    }

    public function test_every_page_is_the_same_react_shell(): void
    {
        foreach (['/', '/baskets', '/products', '/cards', '/ready-made', '/login', '/register', '/forgot-password', '/card/demo'] as $page) {
            $this->get($page)->assertOk()->assertSee('<div id="root"></div>', false);
        }
    }

    public function test_an_unknown_product_or_gift_is_a_real_404(): void
    {
        $this->get('/products/no-such-product')->assertNotFound();
        $this->get('/ready-made/no-such-gift')->assertNotFound();
        $this->get('/no-such-page')->assertNotFound();
    }

    public function test_a_customer_cannot_open_someone_elses_order(): void
    {
        $customer = User::where('email', 'customer@salla.jo')->first();
        $other = Order::where('user_id', '!=', $customer->id)->first();

        $this->actingAs($customer)->get('/my-basket/' . $other->reference)->assertNotFound();
        $this->actingAs($customer)->get('/orders/' . $other->reference . '/thank-you')->assertNotFound();
    }

    public function test_the_password_steps_keep_their_order(): void
    {
        // no code was asked for: the code page and the new-password page send them to the first step
        $this->get('/forgot-password/code')->assertRedirect(route('password.request'));
        $this->get('/forgot-password/new')->assertRedirect(route('password.request'));
    }

    public function test_the_home_api_gives_the_shelf_and_the_categories(): void
    {
        $res = $this->getJson('/api/home')->assertOk();

        $this->assertNotEmpty($res->json('ready_made'));
        $this->assertNotEmpty($res->json('ready_made.0.occasion_label'));
        $this->assertNotEmpty($res->json('categories'));
        $this->assertLessThanOrEqual(5, count($res->json('categories.0.products')));
        $this->assertArrayHasKey('image', $res->json('categories.0.products.0'));
    }
}
