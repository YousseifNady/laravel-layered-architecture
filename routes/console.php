<?php

use App\Src\Business\Jobs\Loan\SendOverdueReminders;
use App\Src\Business\Jobs\Reservation\ExpireReservations;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(SendOverdueReminders::class)
    ->dailyAt('02:00')
    ->timezone(config('app.timezone'));

Schedule::job(ExpireReservations::class)
    ->hourly()
    ->timezone(config('app.timezone'));
