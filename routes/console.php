<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('audit-logs:archive-prune')
    ->dailyAt((string) config('cendekia.audit.archive_schedule', '02:30'))
    ->withoutOverlapping()
    ->onOneServer();
