<?php

use App\Support\PublicUrl;

// Business settings for Salla, kept in one place so they are easy to change.
return [

    // Flat delivery fee (JOD) added to every order, anywhere in Jordan.
    'delivery_fee' => 2.000,

    // The address printed inside QR codes and the gift link. A phone must be able to reach it, so in local
    // testing this is the laptop's Wi-Fi address, not 127.0.0.1. PUBLIC_URL=auto finds that address by itself
    // each time the site starts (it changes with every network); empty means APP_URL. See App\Support\PublicUrl.
    'public_url' => PublicUrl::resolve(env('PUBLIC_URL'), env('APP_URL', 'http://localhost')),

    // Orders can be delivered starting from tomorrow (fresh bakery items).
    'min_delivery_days' => 1,
    'max_delivery_days' => 30,

    // Proxies in front of the live server (Cloudflare, a load balancer): see App\Http\Middleware\TrustProxies.
    'trusted_proxies' => env('TRUSTED_PROXIES', ''),

    'currency' => 'JOD',

    // Voice notes and handwriting waiting for an order (storage/app/public/cards/tmp) may use at most this much disk.
    // Past it, new uploads wait until salla:clean-temp (hourly) frees space, instead of the disk filling up.
    'temp_uploads_mb' => (int) env('SALLA_TEMP_UPLOADS_MB', 1024),

    // Demo customers, the demo admin (known password) and invented orders, added by  php artisan db:seed.
    // Only a developer's own machine gets them by default (APP_ENV local or testing). A staging or demo server
    // must say so on purpose (SALLA_DEMO_DATA=true), and the live site (production) never gets them.
    'demo_data' => (bool) env('SALLA_DEMO_DATA', in_array(env('APP_ENV'), ['local', 'testing'], true)),

    // Price of a greeting card designed with AI (no printed template needed).
    'ai_card_price' => 1.500,

    'cities' => [
        'Amman', 'Zarqa', 'Irbid', 'Aqaba', 'Salt', 'Madaba', 'Jerash',
        'Ajloun', 'Mafraq', 'Karak', 'Tafilah', "Ma'an",
    ],

    'contact' => [
        'email' => 'hello@salla.jo',
        // the real shop number, set SALLA_PHONE in .env; while it is empty the site shows no phone at all
        'phone' => env('SALLA_PHONE'),
    ],
];
