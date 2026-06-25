<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('catalog:import')
    ->twiceDaily(
        (int) config('remote_feed.cron_hour_morning', 9),
        (int) config('remote_feed.cron_hour_evening', 21),
    )
    ->withoutOverlapping();
