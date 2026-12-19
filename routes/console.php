<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('analytics:aggregate-daily today')
    ->everyTenMinutes()
    ->withoutOverlapping(10);

Schedule::command('analytics:aggregate-daily')
    ->dailyAt('00:15')
    ->withoutOverlapping(30);

Schedule::command('analytics:recalculate-trending')
    ->everyTenMinutes()
    ->withoutOverlapping(10);

Schedule::command('search-console:sync')
    ->dailyAt('06:00')
    ->withoutOverlapping(60);

Schedule::command('analytics:prune-raw-views')
    ->dailyAt('02:00')
    ->withoutOverlapping(30);
