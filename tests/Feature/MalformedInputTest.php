<?php

namespace Tests\Feature;

use App\Models\Basket;
use App\Models\Product;
use App\Models\ReadyMadeBasket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Nonsense sent to every address of the site, by a visitor, a customer and an admin: a list where a word is expected,
 * a huge text, a negative number, bytes that are not text. The answer may be "no", never a crash (500).
 * New routes are covered on their own: the list comes from the router.
 */
class MalformedInputTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    /** Every field name the site reads. */
    private const FIELDS = [
        'accent_color', 'address', 'address_notes', 'area', 'avatar', 'back', 'basket_id', 'basket_type_id', 'building', 'card_category_id',
        'card_design_id', 'category', 'category_id', 'city', 'code', 'color', 'contents', 'current_password', 'date', 'day', 'days',
        'delivery_date', 'delivery_mode', 'description', 'description_ar', 'design', 'drawing', 'email', 'errors', 'floor', 'font',
        'google', 'headline', 'headline_ar', 'icon', 'id', 'images', 'ink_color', 'is_accessory', 'is_active', 'items', 'lang', 'latitude',
        'layout', 'longitude', 'max', 'max_items', 'message', 'min', 'min_items', 'month', 'motif', 'name', 'name_ar', 'note', 'occasion',
        'paper_color', 'password', 'payment_method', 'person_name', 'phone', 'photo', 'price', 'product_ids', 'quantity', 'recipient_name',
        'recipient_phone', 'recipients', 'relation', 'remember', 'remind_days', 'reply_message', 'reply_name', 'reset_email',
        'reset_verified', 'role', 'search', 'sender_name', 'session_id', 'size', 'sold', 'sort', 'sort_order', 'source', 'status', 'stock',
        'street', 'type', 'voice',
    ];

    #[TestWith([null])]
    #[TestWith(['customer@salla.jo'])]
    #[TestWith(['admin@salla.jo'])]
    public function test_no_address_crashes_on_malformed_input(?string $email): void
    {
        Mail::fake();
        Http::fake(['*' => Http::response('unavailable', 503)]);
        Storage::fake('public');
        $this->withoutMiddleware(ThrottleRequests::class);

        $shapes = [
            'a list' => ['x', ['y' => ['z']]],
            'an empty list' => [],
            'a negative number' => -1,
            'a huge number' => '99999999999999999999999',
            'a fraction' => 1.5,
            'a yes' => true,
            'a long text' => str_repeat('ن"\'<script>', 500),
            'a zero byte' => "a\0b",
            'broken bytes' => "\xB1\x31\xFF",
            'nothing' => null,
        ];
        $user = $email ? User::where('email', $email)->firstOrFail() : null;

        $crashes = [];
        foreach ($this->addresses() as [$method, $uri]) {
            foreach ($shapes as $shape => $value) {
                $this->app['auth']->forgetGuards();
                $this->flushSession();
                if ($user) {
                    $this->actingAs($user->fresh() ?? $user);
                }
                $input = array_fill_keys(self::FIELDS, $value);
                $response = $this->call($method, $uri, $input, server: ['HTTP_ACCEPT' => 'application/json']);
                if ($response->getStatusCode() >= 500) {
                    $crashes["{$method} {$uri} · {$shape}"] = $response->exception?->getMessage() ?? $response->getStatusCode();
                }
            }
        }

        $this->assertSame([], $crashes);
    }

    /** Every address of our own routes, with a real key, a wrong key and a nonsense key in place of {…}. */
    private function addresses(): array
    {
        $ours = collect(Route::getRoutes()->getRoutes())->filter(fn (LaravelRoute $route) => ! $route->isFallback
            && ! str_starts_with($route->uri(), '_')
            && ! str_starts_with($route->uri(), 'storage/')
            && ! str_starts_with($route->uri(), 'sanctum/'));

        $order = User::where('email', 'customer@salla.jo')->firstOrFail()->orders()->whereHas('card')->firstOrFail();
        $real = ['order' => $order->reference, 'token' => $order->card->qr_token, 'group' => 'products', 'locale' => 'ar'];
        $slugs = ['product' => Product::firstOrFail()->slug, 'readyMade' => ReadyMadeBasket::firstOrFail()->slug];

        return $ours->flatMap(function (LaravelRoute $route) use ($real, $slugs) {
            $method = collect($route->methods())->first(fn (string $m) => $m !== 'HEAD');
            $wrong = str_contains($route->uri(), '{') ? ['0', '999999999999999999999', 'x%27%22'] : [];
            $with = fn (callable $key) => [$method, '/' . ltrim(preg_replace_callback('/\{(\w+)[^}]*\}/', fn ($m) => $key($m[1]), $route->uri()), '/')];

            return [
                $with(fn ($name) => $real[$name] ?? ($route->bindingFieldFor($name) === 'slug' ? $slugs[$name] : 1)),
                ...array_map(fn ($key) => $with(fn () => $key), $wrong),
            ];
        })->values()->all();
    }

    /** The rest is right, one field is not: the current password must be a word before it is compared. */
    public function test_a_list_as_current_password_is_refused(): void
    {
        $this->actingAs(User::where('email', 'customer@salla.jo')->firstOrFail())
            ->patchJson('/api/profile/password', ['current_password' => ['x'], 'password' => 'NewPass2026', 'password_confirmation' => 'NewPass2026'])
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');
    }

    /** An address with a list in it is an ordinary page, not an error page. */
    public function test_products_page_opens_with_an_odd_category(): void
    {
        $this->get('/products?category[]=coffee')->assertOk();
        $this->get('/products?category=%B1%31')->assertOk();
    }

    public function test_the_admin_finds_a_basket_by_its_arabic_name(): void
    {
        $basket = Basket::firstOrFail();

        $this->actingAs(User::where('email', 'admin@salla.jo')->firstOrFail())
            ->getJson('/api/admin/baskets?search=' . urlencode($basket->name_ar))
            ->assertOk()->assertJsonFragment(['id' => $basket->id]);
    }
}
