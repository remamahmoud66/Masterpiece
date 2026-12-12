<?php

use App\Http\Controllers\Api\Admin\BasketController;
use App\Http\Controllers\Api\Admin\CardDesignController;
use App\Http\Controllers\Api\Admin\CategoryController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\ImageController;
use App\Http\Controllers\Api\Admin\InsightsController;
use App\Http\Controllers\Api\Admin\OrderController;
use App\Http\Controllers\Api\Admin\ProductController;
use App\Http\Controllers\Api\Admin\ReadyMadeController;
use App\Http\Controllers\Api\Admin\SecurityController;
use App\Http\Controllers\Api\Admin\SubscriberController;
use App\Http\Controllers\Api\Admin\UserController;
use Illuminate\Support\Facades\Route;

// Admin JSON API (prefix /api/admin, middleware: api + auth:sanctum + admin).

Route::get('/stats', [DashboardController::class, 'stats']);
Route::get('/notifications', [DashboardController::class, 'notifications']);
Route::get('/options', [DashboardController::class, 'options']);

// Two-step sign-in for the signed-in admin (/admin/security)
Route::get('/two-factor', [SecurityController::class, 'show']);
Route::post('/two-factor', [SecurityController::class, 'start'])->middleware('throttle:10,1');
Route::post('/two-factor/confirm', [SecurityController::class, 'confirm'])->middleware('throttle:6,1');
Route::delete('/two-factor', [SecurityController::class, 'destroy'])->middleware('throttle:6,1');

Route::apiResource('products', ProductController::class);
Route::apiResource('baskets', BasketController::class);
Route::apiResource('ready-made', ReadyMadeController::class)->parameters(['ready-made' => 'readyMade']);
Route::apiResource('cards', CardDesignController::class)->parameters(['cards' => 'card']);

// Product categories, basket types and card categories share one controller.
Route::get('/categories/{group}', [CategoryController::class, 'index'])->whereIn('group', CategoryController::GROUPS);
Route::post('/categories/{group}', [CategoryController::class, 'store'])->whereIn('group', CategoryController::GROUPS);
Route::put('/categories/{group}/{id}', [CategoryController::class, 'update'])->whereIn('group', CategoryController::GROUPS);
Route::delete('/categories/{group}/{id}', [CategoryController::class, 'destroy'])->whereIn('group', CategoryController::GROUPS);

// Photos for products, baskets, ready-made baskets and cards
Route::post('/images/{type}/{id}', [ImageController::class, 'store'])->whereIn('type', ['product', 'basket', 'ready_made', 'card_design']);
Route::delete('/images/{image}', [ImageController::class, 'destroy']);

Route::get('/orders', [OrderController::class, 'index']);
Route::get('/orders/{order}', [OrderController::class, 'show']);
Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus']);
Route::post('/orders/{order}/packed-photo', [OrderController::class, 'packedPhoto']);
Route::patch('/orders/{order}/refunded', [OrderController::class, 'markRefunded']);

Route::get('/users', [UserController::class, 'index']);
Route::patch('/users/{user}', [UserController::class, 'update']);

Route::get('/subscribers', [SubscriberController::class, 'index']);
Route::delete('/subscribers/{subscriber}', [SubscriberController::class, 'destroy']);

Route::get('/insights/prep', [InsightsController::class, 'prep'])->middleware('throttle:10,1');
Route::get('/insights/ideas', [InsightsController::class, 'ideas'])->middleware('throttle:10,1');
Route::post('/insights/ideas', [InsightsController::class, 'createFromIdea']);
