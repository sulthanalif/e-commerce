<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('shipper:sync')->hourly();
Schedule::command('orders:auto-cancel')->hourly();
Schedule::command('points:reset')->dailyAt('00:05');
Schedule::command('chat:close-idle')->everyFifteenMinutes();

// Piggybacks on the same cron entry running `schedule:run` — processes queued
// jobs (product import, image download, etc.) every minute without needing a
// separate always-on `queue:work` daemon on shared hosting.
// Antrean "ai" (baca spek produk) dikerjakan setelah default, supaya Shipper dan impor tidak ikut menunggu.
Schedule::command('queue:work --queue=default,ai --stop-when-empty --max-time=50 --tries=1')
    ->everyMinute()
    ->withoutOverlapping();
