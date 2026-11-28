<?php

namespace App\Console\Commands;

use App\Services\LoyaltyPointService;
use Illuminate\Console\Command;

class EvaluateTierRetention extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'clinic:evaluate-tier-retention
                            {--dry-run : Simulasi evaluasi retensi tier tanpa mengubah database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Evaluasi masa berlaku tier Silver/Gold berdasarkan minimal belanja periode berjalan';

    /**
     * Execute the console command.
     */
    public function handle(LoyaltyPointService $service): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $result = $service->evaluateTierRetentions($dryRun);

        if (! $result['enabled']) {
            $this->info('Evaluasi retensi tier sedang nonaktif (Lifetime Tier aktif).');

            return self::SUCCESS;
        }

        $prefix = $dryRun ? '[DRY-RUN] ' : '';
        $this->info("{$prefix}Evaluasi retensi tier selesai: inisialisasi={$result['initialized']}, diperpanjang={$result['renewed']}, disesuaikan={$result['downgraded']}.");

        return self::SUCCESS;
    }
}
