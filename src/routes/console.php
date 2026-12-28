<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('backup:buat --otomatis')->dailyAt('01:00')->timezone('Asia/Jakarta');

// Menyusul backup yang terlewat, misalnya karena komputer mati pada pukul 01.00.
Schedule::command('backup:buat --otomatis --jika-perlu')->hourlyAt(30);
