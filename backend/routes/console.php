<?php

use App\Support\MaintenanceScheduler;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('maintenance:sync', function () {
    $count = MaintenanceScheduler::syncExpired();
    $this->info("Completed {$count} scheduled maintenance record(s).");
})->purpose('Automatically mark vehicles available once their scheduled maintenance period ends');

Schedule::command('maintenance:sync')->everyMinute();
