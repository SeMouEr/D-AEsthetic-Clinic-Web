<?php

use App\Http\Controllers\Kpi\KpiDashboardController;
use App\Http\Controllers\Kpi\KpiGuideController;
use App\Http\Controllers\Kpi\KpiPasswordController;
use App\Http\Controllers\Kpi\KpiPrintController;
use App\Http\Controllers\Kpi\KpiRevenueController;
use App\Http\Controllers\Kpi\KpiRewardController;
use App\Http\Controllers\Kpi\KpiSheetController;
use App\Http\Controllers\Kpi\Owner\KpiDistributionSettingController;
use App\Http\Controllers\Kpi\Owner\KpiEmployeeController;
use App\Http\Controllers\Kpi\Owner\KpiGeneralSettingController;
use App\Http\Controllers\Kpi\Owner\KpiIndicatorSettingController;
use App\Http\Controllers\Kpi\Owner\KpiMonitoringController;
use App\Http\Controllers\Kpi\Owner\KpiOwnerRewardController;
use App\Http\Controllers\Kpi\Owner\KpiPeriodSettingController;
use App\Http\Controllers\Kpi\Owner\KpiRecapController;
use App\Http\Controllers\Kpi\Owner\KpiUnitSettingController;
use App\Http\Controllers\Kpi\Owner\KpiVerificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| KPI Module Routes
|--------------------------------------------------------------------------
|
| Hanya dapat diakses oleh role 'owner' dan 'karyawan'.
| Admin dan Customer ditolak (403).
|
*/

Route::prefix('kpi')->name('kpi.')->middleware(['auth', 'role:owner,karyawan'])->group(function () {
    // Rute ganti password awal (dikecualikan dari pencegatan MustChangePasswordMiddleware)
    Route::get('/password', [KpiPasswordController::class, 'edit'])->name('password');
    Route::post('/password', [KpiPasswordController::class, 'update'])->name('password.update');

    // Area yang mewajibkan password sudah diganti
    Route::middleware('must.change.password')->group(function () {
        Route::get('/', [KpiDashboardController::class, 'index'])->name('dashboard');

        // Lembar KPI Karyawan & Simpan Realisasi
        Route::get('/lembar', [KpiSheetController::class, 'index'])->name('sheet');
        Route::post('/lembar/draft', [KpiSheetController::class, 'saveDraft'])->name('sheet.draft');
        Route::post('/lembar/submit', [KpiSheetController::class, 'submitAll'])->name('sheet.submit');

        // Input Pendapatan Bulanan per Kode Sumber Unit
        Route::get('/pendapatan', [KpiRevenueController::class, 'index'])->name('revenue');
        Route::post('/pendapatan', [KpiRevenueController::class, 'store'])->name('revenue.store');

        // Tunjangan & Reward Karyawan
        Route::get('/reward', [KpiRewardController::class, 'index'])->name('reward');

        // Panduan Lengkap KPI (Owner & Karyawan)
        Route::get('/panduan', [KpiGuideController::class, 'index'])->name('panduan');

        // Cetak & Unduh Dokumen PDF Resmi (Sesi 10)
        Route::prefix('cetak')->name('print.')->group(function () {
            // Lembar Unit & Individu
            Route::get('/lembar-saya', [KpiPrintController::class, 'mySheet'])->name('my-sheet');
            Route::get('/unit/{unit}', [KpiPrintController::class, 'unitSheet'])->name('unit');
            Route::get('/individu/{employee}', [KpiPrintController::class, 'individualSheet'])->name('individual');

            // Reward Personal & Slip
            Route::get('/reward-saya', [KpiPrintController::class, 'personalReward'])->name('my-reward');
            Route::get('/reward-personal/{employee}', [KpiPrintController::class, 'personalReward'])->name('personal-reward');

            // Khusus Owner
            Route::middleware('role:owner')->group(function () {
                Route::get('/klinik', [KpiPrintController::class, 'clinicSheet'])->name('clinic');
                Route::get('/monitoring', [KpiPrintController::class, 'monitoringSheet'])->name('monitoring');
                Route::get('/rekap', [KpiPrintController::class, 'recapSheet'])->name('recap');
                Route::get('/reward-tim', [KpiPrintController::class, 'rewardSummary'])->name('reward-summary');
            });
        });

        // Area Pengelolaan Khusus Owner (Master Settings & Monitoring)
        Route::prefix('kelola')->name('kelola.')->middleware('role:owner')->group(function () {
            // Verifikasi Realisasi (Antrean, Approve, Reject, Correct, Bulk, Direct Input)
            Route::get('/verifikasi', [KpiVerificationController::class, 'index'])->name('verifikasi');
            Route::post('/verifikasi/{realization}/approve', [KpiVerificationController::class, 'approve'])->name('verifikasi.approve');
            Route::post('/verifikasi/{realization}/reject', [KpiVerificationController::class, 'reject'])->name('verifikasi.reject');
            Route::post('/verifikasi/{realization}/correct', [KpiVerificationController::class, 'correct'])->name('verifikasi.correct');
            Route::post('/verifikasi/bulk-approve', [KpiVerificationController::class, 'bulkApprove'])->name('verifikasi.bulk-approve');
            Route::post('/verifikasi/direct-input', [KpiVerificationController::class, 'directInput'])->name('verifikasi.direct-input');

            // Monitoring Capaian KPI Klinik
            Route::get('/monitoring', [KpiMonitoringController::class, 'index'])->name('monitoring');
            Route::post('/monitoring/direct-input', [KpiMonitoringController::class, 'directInput'])->name('monitoring.direct-input');
            Route::post('/monitoring/batch-input', [KpiMonitoringController::class, 'batchDirectInput'])->name('monitoring.batch-input');

            // Rekapitulasi Capaian Unit & Individu
            Route::get('/rekap', [KpiRecapController::class, 'index'])->name('rekap');

            // Modul Reward, Tunjangan, & Pool Bonus Tim (Sesi 9)
            Route::get('/reward', [KpiOwnerRewardController::class, 'index'])->name('reward');
            Route::put('/reward/parameters', [KpiOwnerRewardController::class, 'updateParameters'])->name('reward.parameters');
            Route::put('/reward/positions', [KpiOwnerRewardController::class, 'updatePositions'])->name('reward.positions');
            Route::post('/reward/override', [KpiOwnerRewardController::class, 'storeOverride'])->name('reward.override');
            Route::delete('/reward/override/{override}', [KpiOwnerRewardController::class, 'destroyOverride'])->name('reward.override.destroy');

            // 1. Periode & Parameter Asumsi
            Route::get('/periode', [KpiPeriodSettingController::class, 'index'])->name('periode');
            Route::post('/periode', [KpiPeriodSettingController::class, 'store'])->name('periode.store');
            Route::put('/periode/{period}', [KpiPeriodSettingController::class, 'update'])->name('periode.update');
            Route::post('/periode/{period}/activate', [KpiPeriodSettingController::class, 'activate'])->name('periode.activate');
            Route::post('/periode/{period}/quarter', [KpiPeriodSettingController::class, 'updateQuarter'])->name('periode.quarter');
            Route::post('/periode/{period}/lock', [KpiPeriodSettingController::class, 'lock'])->name('periode.lock');
            Route::post('/periode/{period}/unlock', [KpiPeriodSettingController::class, 'unlock'])->name('periode.unlock');
            Route::post('/periode/{period}/copy', [KpiPeriodSettingController::class, 'copyPrevious'])->name('periode.copy');

            // 2. Unit Master
            Route::get('/unit', [KpiUnitSettingController::class, 'index'])->name('unit');
            Route::put('/unit/{unit}', [KpiUnitSettingController::class, 'update'])->name('unit.update');

            // 3. Indikator & Bobot Lembar
            Route::get('/indikator', [KpiIndicatorSettingController::class, 'index'])->name('indikator');
            Route::post('/indikator', [KpiIndicatorSettingController::class, 'store'])->name('indikator.store');
            Route::put('/indikator/{indicator}', [KpiIndicatorSettingController::class, 'update'])->name('indikator.update');
            Route::post('/indikator/{indicator}/toggle', [KpiIndicatorSettingController::class, 'toggleStatus'])->name('indikator.toggle');
            Route::delete('/indikator/{indicator}', [KpiIndicatorSettingController::class, 'destroy'])->name('indikator.destroy');

            // 4. Distribusi Target & Saling Isi
            Route::get('/distribusi', [KpiDistributionSettingController::class, 'index'])->name('distribusi');
            Route::put('/distribusi/{period}/shares', [KpiDistributionSettingController::class, 'updateShares'])->name('distribusi.shares');
            Route::put('/distribusi/{period}/beautician', [KpiDistributionSettingController::class, 'updateBeauticianFactors'])->name('distribusi.beautician');

            // 5. Pengaturan Umum
            Route::get('/setting', [KpiGeneralSettingController::class, 'index'])->name('setting');
            Route::put('/setting', [KpiGeneralSettingController::class, 'update'])->name('setting.update');

            // 6. Manajemen Karyawan KPI
            Route::get('/karyawan', [KpiEmployeeController::class, 'index'])->name('karyawan');
            Route::post('/karyawan', [KpiEmployeeController::class, 'store'])->name('karyawan.store');
            Route::put('/karyawan/{employee}', [KpiEmployeeController::class, 'update'])->name('karyawan.update');
            Route::post('/karyawan/{employee}/toggle', [KpiEmployeeController::class, 'toggleStatus'])->name('karyawan.toggle');
            Route::post('/karyawan/{employee}/reset-password', [KpiEmployeeController::class, 'resetPassword'])->name('karyawan.reset-password');
        });
    });
});
