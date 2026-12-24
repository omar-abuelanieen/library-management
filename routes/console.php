<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\ReservationService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('borrowings:mark-lost')->dailyAt('02:00');
Schedule::call(fn () => app(ReservationService::class)->expireDue())
    ->name('reservations:expire')
    ->everyFifteenMinutes()
    ->withoutOverlapping();
