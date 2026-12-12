<?php

namespace App\Providers;

use App\Models\Basket;
use App\Models\CardDesign;
use App\Models\Product;
use App\Models\ReadyMadeBasket;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Store short names ("product") instead of class names in images / favorites.
        Relation::enforceMorphMap([
            'product' => Product::class,
            'basket' => Basket::class,
            'ready_made' => ReadyMadeBasket::class,
            'card_design' => CardDesign::class,
        ]);

        // Voice notes and handwriting are saved on the server before any order (guests too).
        // Per visitor: 20 a minute and 60 an hour, so one machine cannot fill the disk overnight.
        RateLimiter::for('uploads', fn (Request $request) => [
            Limit::perMinute(20)->by('uploads-m:' . $request->ip()),
            Limit::perHour(60)->by('uploads-h:' . $request->ip()),
        ]);
    }
}
