<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\PointTransaction;
use App\Models\User;
use Illuminate\Console\Command;

class ResetAnnualPoints extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'clinic:reset-annual-points 
                            {--force : Jalankan reset poin tanpa konfirmasi prompt}
                            {--dry-run : Tampilkan simulasi reset poin tanpa mengubah database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mereset saldo Available Points tahunan yang telah habis masa berlakunya dengan tetap mempertahankan akumulasi Lifetime Points';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $isForce = (bool) $this->option('force');

        if (! $isDryRun && ! $isForce && $this->input->isInteractive()) {
            if (! $this->confirm('PERINGATAN: Perintah ini akan mereset Available Points seluruh member menjadi 0 (Lifetime Points tetap aman). Lanjutkan?')) {
                $this->info('Dibatalkan oleh pengguna.');

                return self::SUCCESS;
            }
        }

        $this->info('Memulai proses penyesuaian & reset Available Points tahunan'.($isDryRun ? ' [MODE DRY-RUN]' : ''));

        $members = User::where('role', 'customer')
            ->where('available_points', '>', 0)
            ->get();

        if ($members->isEmpty()) {
            $this->info('Tidak ada member yang memiliki saldo Available Points untuk direset.');

            return self::SUCCESS;
        }

        $totalMembersReset = 0;
        $totalPointsDeducted = 0;
        $currentYear = now()->year;

        foreach ($members as $member) {
            $pointsToDeduct = (int) $member->available_points;

            if ($isDryRun) {
                $this->info(" - [SIMULASI] Member [{$member->id}] {$member->name}: {$pointsToDeduct} poin akan direset ke 0 (Lifetime: {$member->lifetime_points} poin tetap aman).");
                $totalMembersReset++;
                $totalPointsDeducted += $pointsToDeduct;

                continue;
            }

            // Deduct available points atomically, preserving lifetime_points
            $member->update(['available_points' => 0]);

            // Record Debit Point Transaction
            PointTransaction::create([
                'user_id' => $member->id,
                'amount' => $pointsToDeduct,
                'direction' => 'debit',
                'type' => 'expiry_reset',
                'source' => 'Annual Reset Scheduler',
                'description' => "Penyesuaian / Reset Masa Berlaku Available Points Tahunan Periode {$currentYear} ({$pointsToDeduct} Poin)",
                'created_by' => 'Sistem Otomatisasi',
            ]);

            // Inform the customer via in-app notification
            Notification::create([
                'user_id' => $member->id,
                'title' => 'Pemberitahuan: Reset Masa Berlaku Poin Tahunan 📅',
                'message' => "Sesuai kebijakan masa aktif poin tahunan, saldo Available Points Anda sebesar {$pointsToDeduct} poin untuk periode tahun {$currentYear} telah disesuaikan. Perlu diketahui bahwa akumulasi Lifetime Points ({$member->lifetime_points} poin) Anda tetap utuh untuk menjaga status tier membership Anda.",
                'icon' => 'refresh-cw',
                'type' => 'point_reset',
            ]);

            // Audit log
            AuditLog::create([
                'user_id' => null,
                'actor_name' => 'Scheduler Otomatisasi',
                'action' => "Reset Poin Tahunan #{$member->id}",
                'description' => "Reset saldo available points sebesar {$pointsToDeduct} poin menjadi 0 untuk member {$member->name}. Lifetime points aman ({$member->lifetime_points}).",
                'ip_address' => '127.0.0.1',
            ]);

            $this->info(" - BERHASIL: Member [{$member->id}] {$member->name}: {$pointsToDeduct} poin direset.");
            $totalMembersReset++;
            $totalPointsDeducted += $pointsToDeduct;
        }

        $this->newLine();
        $this->info("Selesai! Sebanyak {$totalPointsDeducted} poin dari {$totalMembersReset} member telah berhasil direset.");

        return self::SUCCESS;
    }
}
