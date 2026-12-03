<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

foreach (config('vigimarches.collection.times', []) as $time) {
    Schedule::command('vigimarches:collect')
        ->dailyAt($time)
        ->timezone(config('vigimarches.timezone'))
        ->withoutOverlapping();
}

Schedule::command('vigimarches:revue')
    ->dailyAt(config('vigimarches.revue.starts_at'))
    ->timezone(config('vigimarches.timezone'))
    ->withoutOverlapping();

Schedule::command('vigimarches:alertes')
    ->dailyAt('04:00')
    ->timezone(config('vigimarches.timezone'))
    ->withoutOverlapping();

Schedule::command('vigimarches:coffre')
    ->dailyAt('04:15')
    ->timezone(config('vigimarches.timezone'))
    ->withoutOverlapping();

Schedule::command('vigimarches:ia-qualifier')
    ->dailyAt('03:20')
    ->timezone(config('vigimarches.timezone'))
    ->withoutOverlapping();

Schedule::command('vigimarches:embeddings')
    ->everyThirtyMinutes()
    ->withoutOverlapping();
