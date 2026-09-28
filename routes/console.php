<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;

// Penjadwal Tugas Harian & Mingguan SI TALA RSUD Sidawangi
Schedule::command('tala:check-expiry')->dailyAt('07:00')->withoutOverlapping();
Schedule::command('tala:send-weekly-digest')->weeklyOn(1, '08:00')->withoutOverlapping();
