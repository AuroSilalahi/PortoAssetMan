<?php

use App\Services\SystemStatusSynchronizer;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => app(SystemStatusSynchronizer::class)->sync())
    ->dailyAt('00:05')
    ->name('synchronize-rental-and-payment-statuses')
    ->withoutOverlapping();
