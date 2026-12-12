<?php

use App\Http\Controllers\TranslationsController;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        then: function () {
            // the Arabic words for React, cacheable (no session, no cookie): see TranslationsController
            Route::get('/i18n/ar.js', TranslationsController::class)->name('i18n');
            Route::middleware('web')->group(base_path('routes/auth.php'));
            Route::middleware(['web', 'auth', 'admin'])->prefix('admin')->name('admin.')
                ->group(base_path('routes/admin.php'));
            Route::middleware(['api', 'auth:sanctum', 'admin'])->prefix('api/admin')
                ->group(base_path('routes/api_admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Browser pages call /api with the same session cookie (Sanctum SPA mode).
        $middleware->statefulApi();

        $middleware->alias([
            'admin' => EnsureAdmin::class,
        ]);

        // security headers on every response (pages, API, files served by Laravel)
        $middleware->append(SecurityHeaders::class);

        // which proxies to believe about https and the visitor address: a setting (TRUSTED_PROXIES), see the class
        $middleware->replace(TrustProxies::class, App\Http\Middleware\TrustProxies::class);

        $middleware->web(append: [SetLocale::class, EnsureActiveUser::class]);
        $middleware->api(append: [SetLocale::class, EnsureActiveUser::class]);
        // the language is set BEFORE a product / ready-made gift is looked up from the address,
        // so "page not found" for an old link speaks the visitor's language (not always English)
        $middleware->prependToPriorityList(SubstituteBindings::class, SetLocale::class);

        // A guest who opens a page that needs an account goes to log in with ?back=<that page>: the way back then
        // survives "Create an account" too (sign-up passes it on to the login page). Only page loads carry it.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->isMethod('GET') && ! $request->expectsJson()
            ? route('login') . '?back=' . rawurlencode($request->getRequestUri())
            : route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A missing record answers in plain words. Laravel's own message names the internal class and id
        // ("No query results for model [App\Models\Product] 99"), and it would be shown even with debug off.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->expectsJson() && $e->getPrevious() instanceof ModelNotFoundException) {
                return response()->json(['message' => __('We could not find what you were looking for.')], 404);
            }
        });
    })->create();
