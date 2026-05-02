<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Scheduled Tasks - Auto Sync Data
|--------------------------------------------------------------------------
|
| Semua jadwal sync otomatis berjalan di sini.
| Pastikan Windows Task Scheduler menjalankan:
|   php artisan schedule:run >> NUL 2>&1
| setiap 1 menit.
|
*/

// Sync fixtures setiap 3 jam (data pertandingan kemarin + 7 hari ke depan)
Schedule::command('football:sync-fixtures --by-date --predict --past=1 --days=7')
    ->everyThreeHours()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/sync-fixtures.log'))
    ->description('Sync fixtures & generate predictions');

// Sync fixtures lebih sering pas hari match (setiap 30 menit antara jam 12-23 WIB)
Schedule::command('football:sync-fixtures --by-date --predict --past=0 --days=0')
    ->everyThirtyMinutes()
    ->between('12:00', '23:59')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/sync-fixtures-live.log'))
    ->description('Sync live fixtures during match hours');

// Sync standings 2x sehari (jam 6 pagi & 6 sore WIB)
Schedule::command('football:sync-standings')
    ->twiceDaily(6, 18)
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/sync-standings.log'))
    ->description('Sync league standings');

// Sync leagues setiap minggu (Senin pagi jam 5)
Schedule::command('football:sync-leagues')
    ->weeklyOn(1, '05:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/sync-leagues.log'))
    ->description('Sync leagues weekly');

// Update parlay results setiap 2 jam
Schedule::command('football:update-parlays')
    ->everyTwoHours()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/update-parlays.log'))
    ->description('Update parlay results from finished matches');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
