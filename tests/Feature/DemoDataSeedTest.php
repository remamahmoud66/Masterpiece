<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

/**
 * D) The demo admin has a password everybody knows (it is in the README).
 * db:seed adds the demo accounts and orders only on a developer's machine:
 * never on a staging copy by accident, never on the live site.
 */
class DemoDataSeedTest extends TestCase
{
    public function test_a_server_that_did_not_ask_gets_no_demo_accounts(): void
    {
        config(['salla.demo_data' => false]);

        $this->assertFalse(DatabaseSeeder::wantsDemoData());
    }

    public function test_the_live_site_never_gets_them_even_if_asked(): void
    {
        config(['salla.demo_data' => true]);
        $this->app['env'] = 'production';

        $this->assertFalse(DatabaseSeeder::wantsDemoData());
    }

    public function test_a_developer_machine_gets_them(): void
    {
        config(['salla.demo_data' => true]);

        $this->assertTrue(DatabaseSeeder::wantsDemoData());
    }

    // the default without SALLA_DEMO_DATA: only APP_ENV local or testing
    public function test_the_default_follows_app_env(): void
    {
        $config = file_get_contents(config_path('salla.php'));

        $this->assertStringContainsString("env('SALLA_DEMO_DATA', in_array(env('APP_ENV'), ['local', 'testing'], true))", $config);
    }
}
