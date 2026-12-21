<?php

use Illuminate\Foundation\Console\ClosureCommand;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    /** @var ClosureCommand $this */
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;

Schedule::command('logs:rotate')->quarterly();
Schedule::command('ai:usage-cost-alert')->hourly();
Schedule::command('site-visitors:monthly-export')->lastDayOfMonth('23:55');
Schedule::command('site-visitors:rotate')->quarterly();
Schedule::command('visit-logs:rotate')->monthly();
Schedule::job(new \App\Jobs\CleanGuestViewHistoryJob)->daily();
Schedule::command('map:monitor-layers')->everyMinute();
Schedule::command('vrtour:process-publish-schedules')->everyMinute();
Schedule::command('legal:check-expiring')->dailyAt('07:00');
Schedule::command('bi:send-dashboard-digest')->dailyAt('07:30');
Schedule::command('reports:run-scheduled')->dailyAt('07:45');
Schedule::command('kpi:check-thresholds')->dailyAt('07:00');
Schedule::command('system:health-check')->everyFiveMinutes();
