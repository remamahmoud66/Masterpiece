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
use Illuminate\Support\Facades\Vite;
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

        // `npm run dev` serves the React files on this computer only. A phone that opened a card or a gift link got
        // the page without them, and stayed on the opening bow: any other address uses the built files.
        if (! in_array(request()->getHost(), ['localhost', '127.0.0.1', '[::1]'], true)) {
            Vite::useHotFile(storage_path('framework/no-dev-server'));
        }

        // Voice notes and handwriting are saved on the server before any order (guests too).
        // Per visitor: 20 a minute and 60 an hour, so one machine cannot fill the disk overnight.
        RateLimiter::for('uploads', fn (Request $request) => [
            Limit::perMinute(20)->by('uploads-m:' . $request->ip()),
            Limit::perHour(60)->by('uploads-h:' . $request->ip()),
        ]);
    }
}
