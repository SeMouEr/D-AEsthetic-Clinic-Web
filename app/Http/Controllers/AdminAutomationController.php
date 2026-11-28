<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminAutomationController extends Controller
{
    /**
     * Get backup files and automation status data.
     */
    public function index(): JsonResponse
    {
        $backupDir = storage_path('app/backups');
        $backups = [];

        if (File::exists($backupDir)) {
            foreach (File::files($backupDir) as $file) {
                $backups[] = [
                    'filename' => $file->getFilename(),
                    'size' => $this->formatBytes($file->getSize()),
                    'created_at' => Carbon::createFromTimestamp($file->getMTime())->translatedFormat('d M Y H:i:s'),
                    'timestamp' => $file->getMTime(),
                ];
            }

            usort($backups, fn ($a, $b) => $b['timestamp'] <=> $a['timestamp']);
        }

        return response()->json([
            'success' => true,
            'backups' => $backups,
            'cron_command' => '* * * * * cd '.base_path().' && php artisan schedule:run >> /dev/null 2>&1',
            'tasks' => [

                [
                    'name' => 'Backup Database Harian',
                    'command' => 'clinic:backup --keep-days=7',
                    'schedule' => 'Setiap Hari pukul 02:00 WIB',
                    'key' => 'backup',
                ],
                [
                    'name' => 'Hadiah Ulang Tahun Member',
                    'command' => 'clinic:process-birthdays',
                    'schedule' => 'Setiap Hari pukul 08:00 WIB',
                    'key' => 'birthdays',
                ],
                [
                    'name' => 'Pengingat Poin Kedaluwarsa',
                    'command' => 'clinic:notify-expiring-points --days=30',
                    'schedule' => 'Setiap Hari pukul 09:00 WIB',
                    'key' => 'expiring_points',
                ],
                [
                    'name' => 'Pembersihan Poin Inaktif (Rolling Expiry)',
                    'command' => 'clinic:process-point-expiry',
                    'schedule' => 'Setiap Hari pukul 00:15 WIB',
                    'key' => 'point_expiry',
                ],
                [
                    'name' => 'Evaluasi Retensi Tier Tahunan',
                    'command' => 'clinic:evaluate-tier-retention',
                    'schedule' => 'Setiap Hari pukul 00:30 WIB',
                    'key' => 'tier_retention_eval',
                ],
                [
                    'name' => 'Pengingat Retensi Tier Member',
                    'command' => 'clinic:notify-tier-retention',
                    'schedule' => 'Setiap Hari pukul 09:15 WIB',
                    'key' => 'tier_retention_notify',
                ],
            ],
        ]);
    }

    /**
     * Manually trigger an automation task from admin console.
     */
    public function run(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'task' => ['required', 'string', 'in:birthdays,expiring_points,point_expiry,tier_retention_eval,tier_retention_notify,backup'],
        ]);

        $taskKey = $validated['task'];
        $output = '';

        switch ($taskKey) {
            case 'birthdays':
                Artisan::call('clinic:process-birthdays');
                $output = Artisan::output();
                $message = 'Pemberian bonus poin ulang tahun member berhasil dijalankan.';
                break;

            case 'expiring_points':
                Artisan::call('clinic:notify-expiring-points', ['--days' => 30]);
                $output = Artisan::output();
                $message = 'Pengecekan pengingat poin mendekati kedaluwarsa berhasil dijalankan.';
                break;

            case 'point_expiry':
                Artisan::call('clinic:process-point-expiry');
                $output = Artisan::output();
                $message = 'Pembersihan poin kedaluwarsa otomatis berhasil dijalankan.';
                break;

            case 'tier_retention_eval':
                Artisan::call('clinic:evaluate-tier-retention');
                $output = Artisan::output();
                $message = 'Evaluasi retensi tier tahunan berhasil dijalankan.';
                break;

            case 'tier_retention_notify':
                Artisan::call('clinic:notify-tier-retention');
                $output = Artisan::output();
                $message = 'Pengingat retensi tier member berhasil dijalankan.';
                break;

            case 'backup':
                Artisan::call('clinic:backup', ['--keep-days' => 7]);
                $output = Artisan::output();
                $message = 'Salinan cadangan (backup) database berhasil dibuat dan disimpan.';
                break;

            default:
                return response()->json(['success' => false, 'message' => 'Tugas tidak valid.'], 400);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'output' => trim($output),
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Securely download a database backup file.
     */
    public function download(string $filename): BinaryFileResponse
    {
        // Prevent path traversal
        $filename = basename($filename);
        $filePath = storage_path('app/backups/'.$filename);

        if (! File::exists($filePath)) {
            abort(404, 'File cadangan tidak ditemukan.');
        }

        return response()->download($filePath, $filename, [
            'Content-Type' => 'application/octet-stream',
        ]);
    }

    /**
     * Delete an old backup file.
     */
    public function destroy(string $filename): JsonResponse|RedirectResponse
    {
        $filename = basename($filename);
        $filePath = storage_path('app/backups/'.$filename);

        if (File::exists($filePath)) {
            File::delete($filePath);
        }

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "File cadangan '{$filename}' berhasil dihapus.",
            ]);
        }

        return back()->with('success', "File cadangan '{$filename}' berhasil dihapus.");
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2).' KB';
        }

        return $bytes.' B';
    }
}
