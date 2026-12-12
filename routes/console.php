<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Every morning: email customers whose saved occasion is coming (a week before by default).
Schedule::command('salla:remind-occasions')->dailyAt('09:00')->timezone('Asia/Amman');

// Card orders never paid: after two hours ask Stripe once more, otherwise cancel and put the stock back.
Schedule::command('salla:release-unpaid')->everyFifteenMinutes()->withoutOverlapping();

// Handwriting / voice files from baskets that were never ordered (older than a day).
Schedule::command('salla:clean-temp')->hourly()->withoutOverlapping();
