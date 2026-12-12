<?php

use App\Http\Controllers\Api\AssistantController;
use App\Http\Controllers\Api\CardDesignController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\FavoriteController;
use App\Http\Controllers\Api\NewsletterController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\StripeWebhookController;
use Illuminate\Support\Facades\Route;

/*
| JSON API used by the website's JavaScript (prefix /api).
| The browser sends the session cookie + CSRF token, Sanctum checks them.
*/

// ---------- Public catalogue (GET) ----------
Route::get('/home', \App\Http\Controllers\Api\HomeController::class);

// ---------- What each React page needs to draw itself ----------
Route::get('/pages/baskets', [\App\Http\Controllers\Api\PageController::class, 'baskets']);
Route::get('/pages/products', [\App\Http\Controllers\Api\PageController::class, 'products']);
Route::get('/pages/products/{product:slug}', [\App\Http\Controllers\Api\PageController::class, 'product']);
Route::get('/pages/cards', [\App\Http\Controllers\Api\PageController::class, 'cards']);
Route::get('/pages/auth', [\App\Http\Controllers\Api\PageController::class, 'auth']);
Route::get('/pages/ready-made', [\App\Http\Controllers\Api\PageController::class, 'readyMade']);
Route::get('/pages/ready-made/{readyMade:slug}', [\App\Http\Controllers\Api\PageController::class, 'readyMadeShow']);
Route::get('/baskets', [CatalogController::class, 'baskets']);
Route::get('/products', [CatalogController::class, 'products']);
Route::get('/cards', [CatalogController::class, 'cards']);

// ---------- The gift being built (session cart, guests allowed) ----------
Route::get('/cart', [CartController::class, 'show']);
Route::put('/cart/basket', [CartController::class, 'basket']);
Route::put('/cart/items/{product}', [CartController::class, 'item']);
Route::delete('/cart/items/{product}', [CartController::class, 'removeItem']);
Route::post('/cart/ready-made/{readyMade}', [CartController::class, 'readyMade']);
Route::post('/cart/load', [CartController::class, 'load']);
Route::post('/cart/card', [CartController::class, 'card'])->middleware('throttle:uploads');   // stores a drawing: limited so nobody can fill the disk
Route::delete('/cart/card', [CartController::class, 'removeCard']);
Route::post('/cart/voice', [CartController::class, 'voice'])->middleware('throttle:uploads');   // per minute and per hour, see AppServiceProvider
Route::delete('/cart/voice', [CartController::class, 'removeVoice']);
Route::delete('/cart', [CartController::class, 'clear']);

// ---------- Stripe calls this after a payment (server to server, signed) ----------
Route::post('/stripe/webhook', [StripeWebhookController::class, 'handle']);

// ---------- The recipient replies from the QR card page (no login, the token is the key) ----------
Route::get('/pages/card/{token}', [\App\Http\Controllers\Api\PageController::class, 'card']);
Route::get('/pages/gift/{token}', [\App\Http\Controllers\Api\PageController::class, 'gift']);
Route::post('/card/{token}/thanks', [\App\Http\Controllers\Api\CardReplyController::class, 'store'])->middleware('throttle:6,1');

// ---------- "Let them choose": the recipient saves the address and the day ----------
Route::post('/gift/{token}/address', [\App\Http\Controllers\Api\GiftRecipientController::class, 'store'])->middleware('throttle:10,1');

// ---------- Newsletter (footer form) ----------
Route::post('/newsletter', [NewsletterController::class, 'store'])->middleware('throttle:5,1');

// ---------- AI ----------
Route::post('/assistant', [AssistantController::class, 'suggest'])->middleware('throttle:10,1');
Route::post('/cards/ai-design', [CardDesignController::class, 'generate'])->middleware('throttle:8,1');

// ---------- Logged-in customer ----------
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/pages/checkout', [\App\Http\Controllers\Api\PageController::class, 'checkout']);
    Route::get('/pages/orders/{order:reference}/thank-you', [\App\Http\Controllers\Api\PageController::class, 'success']);
    Route::get('/pages/profile', [\App\Http\Controllers\Api\PageController::class, 'profile']);
    Route::get('/pages/occasions', [\App\Http\Controllers\Api\PageController::class, 'occasions']);

    Route::get('/orders', [OrderController::class, 'index']);
    // block(): two "place order" requests from the same session run one after the other, never together,
    // so a double click (or a slow network retry) cannot turn one cart into two orders.
    Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:10,1')->block(10, 10);
    Route::get('/orders/{order:reference}', [OrderController::class, 'show']);
    Route::patch('/orders/{order:reference}/cancel', [OrderController::class, 'cancel']);
    Route::patch('/orders/{order:reference}/payment-method', [OrderController::class, 'switchToCash']);
    // "Order it again": the same basket and pieces go back into the cart (what is still available)
    Route::post('/orders/{order:reference}/reorder', [OrderController::class, 'reorder'])->middleware('throttle:20,1');

    Route::get('/favorites', [FavoriteController::class, 'index']);
    Route::post('/favorites', [FavoriteController::class, 'toggle']);
    Route::delete('/favorites/{favorite}', [FavoriteController::class, 'destroy']);

    // occasions calendar (reminded by email a week before)
    Route::get('/occasions', [\App\Http\Controllers\Api\OccasionController::class, 'index']);
    Route::post('/occasions', [\App\Http\Controllers\Api\OccasionController::class, 'store']);
    Route::put('/occasions/{occasion}', [\App\Http\Controllers\Api\OccasionController::class, 'update']);
    Route::delete('/occasions/{occasion}', [\App\Http\Controllers\Api\OccasionController::class, 'destroy']);

    Route::get('/profile', [ProfileController::class, 'show']);
    Route::patch('/profile', [ProfileController::class, 'update']);
    Route::post('/profile/avatar', [ProfileController::class, 'avatar'])->middleware('throttle:10,1');
    Route::patch('/profile/password', [ProfileController::class, 'password'])->middleware('throttle:6,1');   // no guessing the current password
});
