<?php

namespace App\Console\Commands;

use App\Models\Notification;
use App\Models\PointTransaction;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;

class NotifyExpiringPoints extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'clinic:notify-expiring-points 
                            {--days=30 : Batas sisa hari untuk memicu pengingat}
                            {--dry-run : Simulasi pengecekan tanpa mengirim notifikasi}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mendeteksi member yang memiliki poin loyalty mendekati masa kedaluwarsa dan mengirimkan notifikasi pengingat';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $expiryMonths = Setting::getPointsExpiryMonths();
        $daysThreshold = (int) $this->option('days');
        $isDryRun = (bool) $this->option('dry-run');

        $this->info("Memeriksa member dengan poin aktif yang akan kedaluwarsa dalam <= {$daysThreshold} hari (Masa aktif: {$expiryMonths} bulan)".($isDryRun ? ' [MODE DRY-RUN]' : ''));

        // Query customers with positive available points
        $members = User::where('role', 'customer')
            ->where('available_points', '>', 0)
            ->get();

        if ($members->isEmpty()) {
            $this->info('Tidak ada member dengan saldo poin aktif.');

            return self::SUCCESS;
        }

        $notifiedCount = 0;
        $today = Carbon::today();

        foreach ($members as $member) {
            if ($member->points_expire_at !== null) {
                $expiryDate = Carbon::parse($member->points_expire_at);
            } else {
                // Fallback for historical records without precomputed points_expire_at
                $oldestEarning = PointTransaction::where('user_id', $member->id)
                    ->where('direction', 'credit')
                    ->oldest('created_at')
                    ->first();

                $baseDate = $oldestEarning ? $oldestEarning->created_at : ($member->joined_at ?: $member->created_at);
                $expiryDate = Carbon::parse($baseDate)->addMonthsNoOverflow($expiryMonths);
            }

            $daysRemaining = (int) ceil($today->diffInDays($expiryDate, false));

            // If points are expiring within the threshold window and haven't expired yet
            if ($daysRemaining >= 0 && $daysRemaining <= $daysThreshold) {
                // Check if reminder was already sent today
                $alreadySentToday = Notification::where('user_id', $member->id)
                    ->where('type', 'point_expiry_reminder')
                    ->whereDate('created_at', $today)
                    ->exists();

                if ($alreadySentToday) {
                    $this->line(" - Member [{$member->id}] {$member->name}: Pengingat sudah dikirim hari ini. Dilewati.");

                    continue;
                }

                if ($isDryRun) {
                    $this->info(" - [SIMULASI] Member [{$member->id}] {$member->name}: {$member->available_points} poin akan kedaluwarsa dalam {$daysRemaining} hari ({$expiryDate->format('d/m/Y')}).");
                    $notifiedCount++;

                    continue;
                }

                Notification::create([
                    'user_id' => $member->id,
                    'title' => 'Pengingat: Poin Loyalty Segera Kedaluwarsa ⏳',
                    'message' => "Halo {$member->name}, saldo {$member->available_points} poin loyalty Anda akan kedaluwarsa dalam {$daysRemaining} hari ({$expiryDate->translatedFormat('d F Y')}). Segera tukarkan poin Anda sebagai potongan langsung transaksi perawatan atau produk skincare sebelum hangus!",
                    'icon' => 'clock',
                    'type' => 'point_expiry_reminder',
                ]);

                $this->info(" - NOTIFIKASI DIKIRIM: Member [{$member->id}] {$member->name} ({$member->available_points} poin kedaluwarsa dalam {$daysRemaining} hari).");
                $notifiedCount++;
            }
        }

        $this->newLine();
        $this->info("Selesai! Pengingat berhasil dikirim kepada {$notifiedCount} member.");

        return self::SUCCESS;
    }
}
