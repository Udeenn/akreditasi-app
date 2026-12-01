<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('dashboard:warm', function () {
    app(DashboardController::class)->totalStatistik();
    $this->info('Dashboard cache warmed.');
})->purpose('Pre-warm Redis cache untuk statistik Dashboard');

Schedule::command('dashboard:warm')->everyThirtyMinutes()->withoutOverlapping();
