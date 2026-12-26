<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Vite;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Safety guard: tests rebuild the database from scratch (RefreshDatabase). They must only ever touch the
     * throw-away in-memory SQLite database from phpunit.xml — never the real MySQL one. If the settings were
     * cached (php artisan config:cache) phpunit.xml is ignored and Laravel would point the tests at the real
     * database, so we refuse to start instead. Fix: php artisan config:clear, then run the tests again.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");
        if ($connection !== 'sqlite' || $database !== ':memory:' || $app->configurationIsCached()) {
            throw new RuntimeException("Tests refused to run on the '{$connection}' database ({$database}). "
                . 'Run "php artisan config:clear" and try again: tests may only use the in-memory test database.');
        }

        // always the built React files, also while `npm run dev` is running
        Vite::useHotFile(storage_path('framework/testing/no-dev-server'));

        return $app;
    }
}
