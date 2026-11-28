<?php

namespace App\Console\Commands;

use App\Services\LoyaltyPointService;
use Illuminate\Console\Command;

class NotifyTierRetention extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'clinic:notify-tier-retention
                            {--days= : Batas sisa hari sebelum masa berlaku tier berakhir}
                            {--dry-run : Simulasi pengingat retensi tier tanpa mengirim notifikasi}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mengirim notifikasi pengingat kepada member Silver/Gold yang masa berlaku tier-nya segera berakhir';

    /**
     * Execute the console command.
     */
    public function handle(LoyaltyPointService $service): int
    {
        $daysOption = $this->option('days');
        $days = $daysOption !== null && $daysOption !== '' ? (int) $daysOption : null;
        $dryRun = (bool) $this->option('dry-run');

        $result = $service->notifyTierRetentionReminders($days, $dryRun);

        if (! $result['enabled']) {
            $this->info('Pengingat retensi tier dilewati karena evaluasi retensi tier sedang nonaktif.');

            return self::SUCCESS;
        }

        $prefix = $dryRun ? '[DRY-RUN] ' : '';
        $this->info("{$prefix}Pengingat retensi tier selesai: terkirim={$result['notified']}, dilewati={$result['skipped']}.");

        return self::SUCCESS;
    }
}
