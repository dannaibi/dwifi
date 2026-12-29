<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('dwifi:expire-subscriptions')->everyMinute();
Schedule::command('dwifi:sync-sessions')->everyMinute();
Schedule::command('dwifi:backup')->dailyAt('02:30');
