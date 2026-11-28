<?php

use Illuminate\Foundation\DevCommands;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| D'AEsthetic Clinic Task Scheduling
|--------------------------------------------------------------------------
| Setup Cron Job hosting (cPanel / VPS Linux / Crontab):
| * * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
*/

// 2. Backup Database Harian (Tiap Hari 02:00 Dini Hari)
Schedule::command('clinic:backup --keep-days=7')
    ->dailyAt('02:00')
    ->withoutOverlapping(60)
    ->description('Pencadangan database harian otomatis dengan retensi 7 hari');

// 3. Birthday Reward & Notifikasi (Tiap Hari 08:00 Pagi)
Schedule::command('clinic:process-birthdays')
    ->dailyAt('08:00')
    ->withoutOverlapping(60)
    ->description('Pemberian kado poin loyalitas dan ucapan ulang tahun member');

// 4. Pengingat Poin Loyalty Kedaluwarsa (Tiap Hari 09:00 Pagi)
Schedule::command('clinic:notify-expiring-points --days=30')
    ->dailyAt('09:00')
    ->withoutOverlapping(60)
    ->description('Notifikasi pengingat poin loyalty mendekati masa kedaluwarsa');

// 5. Otomasi Kedaluwarsa Poin Berbasis Inaktivitas (Tiap Hari 00:15 Dini Hari)
Schedule::command('clinic:process-point-expiry')
    ->dailyAt('00:15')
    ->withoutOverlapping(60)
    ->description('Otomasi debit kedaluwarsa saldo poin yang telah melewati batas masa aktif');

// 6. Evaluasi Retensi Tier Tahunan (Tiap Hari 00:30 Dini Hari)
Schedule::command('clinic:evaluate-tier-retention')
    ->dailyAt('00:30')
    ->withoutOverlapping(60)
    ->description('Evaluasi perpanjangan atau penyesuaian tier Silver/Gold berdasarkan minimal belanja');

// 7. Pengingat Retensi Tier Sebelum Berakhir (Tiap Hari 09:15 Pagi)
Schedule::command('clinic:notify-tier-retention')
    ->dailyAt('09:15')
    ->withoutOverlapping(60)
    ->description('Notifikasi pengingat member Silver/Gold yang masa tier-nya mendekati batas');

if (class_exists(DevCommands::class)) {
    DevCommands::artisan('serve --host=0.0.0.0', 'server');
}
