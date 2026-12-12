<?php

use App\Http\Controllers\Api\Admin\SubscriberController;
use App\Http\Controllers\SpaController;
use Illuminate\Support\Facades\Route;

// Admin pages (prefix /admin, middleware: web + auth + admin — see bootstrap/app.php).
// Each page is the React shell; the React admin (resources/react/admin) draws it and loads its data from /api/admin.
Route::get('/', SpaController::class)->name('dashboard');
Route::get('/orders', SpaController::class)->name('orders');
Route::get('/products', SpaController::class)->name('products');
Route::get('/baskets', SpaController::class)->name('baskets');
Route::get('/ready-made', SpaController::class)->name('ready-made');
Route::get('/cards', SpaController::class)->name('cards');
Route::get('/categories', SpaController::class)->name('categories');
Route::get('/customers', SpaController::class)->name('customers');
Route::get('/insights', SpaController::class)->name('insights');
Route::get('/subscribers', SpaController::class)->name('subscribers');
Route::get('/security', SpaController::class)->name('security');   // two-step sign-in

// a real file download (CSV), not a page
Route::get('/subscribers/export', [SubscriberController::class, 'export'])->name('subscribers.export');
