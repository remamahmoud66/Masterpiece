<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            CatalogSeeder::class,
            MoreReadyMadeSeeder::class,   // enough ready-made gifts for every gift-guide choice
            ConceptSeeder::class,         // the morning concept: only breakfast, coffee and get-well sets; off-theme products hidden
        ]);

        // Demo customers, the demo admin (known password) and invented orders exist only on a developer's machine
        // (see 'demo_data' in config/salla.php). A staging server copied from the live one does not get a known admin password.
        // The live site starts clean: the owner creates their admin with  php artisan salla:make-admin you@domain
        if (self::wantsDemoData()) {
            $this->call([UserSeeder::class, OrderSeeder::class]);
        }
    }

    // asked for (SALLA_DEMO_DATA, on by default only for APP_ENV local/testing) and never on the live site
    public static function wantsDemoData(): bool
    {
        return config('salla.demo_data') && ! app()->environment('production');
    }
}
