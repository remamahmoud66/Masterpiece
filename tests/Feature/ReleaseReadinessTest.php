<?php

namespace Tests\Feature;

use App\Models\Occasion;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * What the live server relies on at hand-over: a clean start, the owner's own admin, proxies, and friendly limits.
 */
class ReleaseReadinessTest extends TestCase
{
    use RefreshDatabase;

    /** The in-memory test database is shared by every test (each one rolls back): start these from empty tables. */
    private function emptyDatabase(): void
    {
        DB::statement('PRAGMA defer_foreign_keys = ON');   // inside the test transaction: checked at the end, never mid-way
        foreach (Schema::getTableListing() as $table) {
            if ($table !== 'migrations') {
                DB::table($table)->delete();
            }
        }
    }

    public function test_the_live_site_is_seeded_with_the_catalogue_only(): void
    {
        $this->emptyDatabase();
        $this->app['env'] = 'production';
        $this->app->make(DatabaseSeeder::class)->setContainer($this->app)->__invoke();   // db:seed itself would ask "are you sure?" in production

        $this->assertGreaterThan(0, Product::count());
        $this->assertSame(0, User::count(), 'no demo accounts with a known password on the live site');
        $this->assertSame(0, Order::count());
    }

    public function test_a_test_machine_still_gets_the_demo_accounts(): void
    {
        $this->emptyDatabase();
        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(User::where('email', 'admin@salla.jo')->exists());
    }

    public function test_the_owner_creates_their_admin_with_a_secret_password(): void
    {
        $this->artisan('salla:make-admin', ['email' => 'Owner@Shop.jo'])
            ->expectsQuestion('Password (at least 10 characters, letters and numbers)', 'MorningBaskets2027')
            ->expectsQuestion('Type the password again', 'MorningBaskets2027')
            ->assertSuccessful();

        $admin = User::where('email', 'owner@shop.jo')->first();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->isActive());
        $this->assertTrue(Hash::check('MorningBaskets2027', $admin->password));
    }

    public function test_a_weak_admin_password_is_refused(): void
    {
        $this->artisan('salla:make-admin', ['email' => 'owner@shop.jo'])
            ->expectsQuestion('Password (at least 10 characters, letters and numbers)', 'salla')
            ->expectsQuestion('Type the password again', 'salla')
            ->assertFailed();

        $this->assertFalse(User::where('email', 'owner@shop.jo')->exists());
    }

    public function test_https_behind_a_trusted_proxy_turns_on_strict_transport(): void
    {
        $headers = ['X-Forwarded-Proto' => 'https', 'X-Forwarded-For' => '203.0.113.9'];

        config(['salla.trusted_proxies' => '']);
        $this->get('/', $headers)->assertOk()->assertHeaderMissing('Strict-Transport-Security');

        config(['salla.trusted_proxies' => '*']);
        $this->get('/', $headers)->assertOk()->assertHeader('Strict-Transport-Security');
    }

    public function test_too_many_tries_show_a_friendly_page(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/login', ['email' => 'nobody@shop.jo', 'password' => 'wrong-password']);
        }

        $this->post('/login', ['email' => 'nobody@shop.jo', 'password' => 'wrong-password'])
            ->assertStatus(429)->assertSee('slower', false);
    }

    public function test_common_relationship_words_appear_in_arabic(): void
    {
        $this->emptyDatabase();
        $this->seed(DatabaseSeeder::class);
        $customer = User::where('email', 'customer@salla.jo')->first();
        Occasion::create(['user_id' => $customer->id, 'person_name' => 'Lulu', 'relation' => 'Sister', 'type' => 'birthday', 'month' => 5, 'day' => 4]);

        config(['app.locale' => 'ar']);
        $rows = collect($this->actingAs($customer)->getJson('/api/occasions')->assertOk()->json('data'));

        $this->assertSame('أختي', $rows->firstWhere('person_name', 'Lulu')['relation_label']);
    }
}
