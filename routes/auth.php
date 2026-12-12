<?php

use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\TwoFactorController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:6,1');

    // two-step sign-in: the 6-digit code from the authenticator app, after the password
    Route::get('/login/two-factor', [TwoFactorController::class, 'show'])->name('two-factor.login');
    Route::post('/login/two-factor', [TwoFactorController::class, 'verify'])->middleware('throttle:6,1');

    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:6,1');

    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');

    // Forgot password: email -> 6-digit code -> new password
    Route::get('/forgot-password', [PasswordResetController::class, 'showEmail'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendCode'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/forgot-password/code', [PasswordResetController::class, 'showCode'])->name('password.code');
    Route::post('/forgot-password/code', [PasswordResetController::class, 'verifyCode'])->middleware('throttle:6,1')->name('password.verify');
    Route::get('/forgot-password/new', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/forgot-password/new', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');
