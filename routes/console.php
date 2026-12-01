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
