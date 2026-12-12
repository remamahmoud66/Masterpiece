<?php

use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SpaController;
use Illuminate\Support\Facades\Route;

/*
| Every page is drawn by React (resources/react): each route below answers with the React shell
| (SpaController), and React Router draws the page for that address. The data and every action
| inside the pages go through the JSON API in routes/api.php.
| The route names stay, so e-mails, redirects and tests can still use route('shop.product', ...).
*/

Route::get('/', SpaController::class)->name('home');
Route::get('/language/{locale}', [LocaleController::class, 'switch'])->name('locale')->whereIn('locale', ['en', 'ar']);

// The 5 steps of building a gift
Route::get('/baskets', SpaController::class)->name('shop.baskets');
Route::get('/products', SpaController::class)->name('shop.products');
Route::get('/products/{product:slug}', [SpaController::class, 'product'])->name('shop.product');
Route::get('/cards', SpaController::class)->name('shop.cards');

// Ready-made baskets: ordered as they are
Route::get('/ready-made', SpaController::class)->name('shop.readyMade');
Route::get('/ready-made/{readyMade:slug}', [SpaController::class, 'readyMade'])->name('shop.readyMadeShow');

Route::middleware('auth')->group(function () {
    Route::get('/checkout', SpaController::class)->name('shop.checkout');
    Route::get('/orders/{order:reference}/thank-you', [SpaController::class, 'order'])->name('shop.success');

    Route::get('/my-basket', SpaController::class)->name('account.orders');
    Route::get('/my-basket/{order:reference}', [SpaController::class, 'order'])->name('account.order');
    Route::get('/favorites', SpaController::class)->name('account.favorites');
    Route::get('/occasions', SpaController::class)->name('account.occasions');
    Route::get('/profile', SpaController::class)->name('account.profile');

    // Stripe sends the customer back here (server work, not pages: they redirect to a React page)
    Route::get('/payment/{order:reference}/pay', [PaymentController::class, 'pay'])->name('payment.pay');
    Route::get('/payment/{order:reference}/success', [PaymentController::class, 'success'])->name('payment.success');
    Route::get('/payment/{order:reference}/cancel', [PaymentController::class, 'cancel'])->name('payment.cancel');
});

// The page the recipient opens by scanning the QR code on the wrapping (React asks /api/pages/card/{token})
Route::get('/card/{token}', SpaController::class)->name('cards.public');

// "Let them choose": the recipient picks the address and the day from a private link
Route::get('/gift/{token}', SpaController::class)->name('gift.recipient');

// What search engines read
Route::get('/robots.txt', [SeoController::class, 'robots']);
Route::get('/sitemap.xml', [SeoController::class, 'sitemap']);

// Unknown addresses go through the web middleware too, so the 404 page speaks the visitor's language.
Route::fallback(fn () => abort(404));
