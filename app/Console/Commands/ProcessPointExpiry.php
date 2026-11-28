<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\LoyaltyPointService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ProcessPointExpiry extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'clinic:process-point-expiry 
                            {--dry-run : Simulasi pengecekan tanpa mendebit saldo}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mengecek dan mendebit saldo poin yang telah melewati batas masa aktif ketidakaktifan (Rolling Inactivity Expiry)';

    /**
     * Execute the console command.
     */
    public function handle(LoyaltyPointService $service): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $now = Carbon::now();

        $this->info("Menjalankan pengecekan kedaluwarsa saldo poin (Waktu acuan: {$now->format('d M Y H:i')})".($isDryRun ? ' [MODE DRY-RUN]' : ''));

        $expiredMembers = User::where('role', 'customer')
            ->where('available_points', '>', 0)
            ->whereNotNull('points_expire_at')
            ->where('points_expire_at', '<=', $now)
            ->get();

        if ($expiredMembers->isEmpty()) {
            $this->info('Tidak ada saldo member yang kedaluwarsa hari ini.');

            return self::SUCCESS;
        }

        $totalMembers = 0;
        $totalPoints = 0;

        foreach ($expiredMembers as $member) {
            $points = (int) $member->available_points;

            if ($isDryRun) {
                $this->info(" - [SIMULASI] Member [{$member->id}] {$member->name}: {$points} poin akan didebit kedaluwarsa. Tanggal exp: {$member->points_expire_at->format('d M Y')}.");
                $totalMembers++;
                $totalPoints += $points;

                continue;
            }

            $tx = $service->expirePointsForUser($member, $now);
            if ($tx) {
                $this->info(" - [KEDALUWARSA] Member [{$member->id}] {$member->name}: {$points} poin telah didebit. Status tier aman ({$member->lifetime_points} pts).");
                $totalMembers++;
                $totalPoints += $points;

                AuditLog::create([
                    'user_id' => null,
                    'actor_name' => 'Scheduler Otomatisasi',
                    'action' => "Point Expiry #{$member->id}",
                    'description' => "Poin kedaluwarsa sebesar {$points} poin didebit dari member {$member->name}. Lifetime points aman ({$member->lifetime_points} pts).",
                    'ip_address' => '127.0.0.1',
                ]);
            }
        }

        $this->newLine();
        $this->info("Selesai! {$totalPoints} poin dari {$totalMembers} member berhasil diproses kedaluwarsa.");

        return self::SUCCESS;
    }
}
