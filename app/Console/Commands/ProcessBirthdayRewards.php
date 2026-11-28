<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\LoyaltyPointService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ProcessBirthdayRewards extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'clinic:process-birthdays 
                            {--dry-run : Simulasi pemberian hadiah tanpa menyimpan perubahan ke database}
                            {--date= : Tanggal simulasi khusus (YYYY-MM-DD)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mendeteksi pelanggan berulang tahun hari ini dan memberikan reward bonus poin loyalitas serta notifikasi';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $targetDate = $this->option('date') ? Carbon::parse($this->option('date')) : Carbon::today();
        $isDryRun = (bool) $this->option('dry-run');

        $service = app(LoyaltyPointService::class);
        $points = Setting::getBirthdayRewardPoints();

        $query = User::where('role', 'customer')->whereNotNull('birthdate');

        // Check if target date is Feb 28 on a non-leap year (include Feb 29 birthdays)
        $isFeb28NonLeap = ($targetDate->month === 2 && $targetDate->day === 28 && ! $targetDate->isLeapYear());

        if ($isFeb28NonLeap) {
            $query->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereMonth('birthdate', 2)->whereDay('birthdate', 28);
                })->orWhere(function ($sub) {
                    $sub->whereMonth('birthdate', 2)->whereDay('birthdate', 29);
                });
            });
        } else {
            $query->whereMonth('birthdate', $targetDate->month)
                ->whereDay('birthdate', $targetDate->day);
        }

        $members = $query->get();

        if ($members->isEmpty()) {
            $this->info('Tidak ada member yang berulang tahun hari ini.');

            return self::SUCCESS;
        }

        $rewardedCount = 0;
        $skippedCount = 0;

        foreach ($members as $member) {
            $result = $service->awardBirthdayReward($member, $targetDate, $isDryRun);

            if ($result['awarded']) {
                $this->info(" - [SUKSES] Member [{$member->id}] {$member->name}: {$result['reason']}");
                $rewardedCount++;

                if (! $isDryRun) {
                    AuditLog::create([
                        'user_id' => null,
                        'actor_name' => 'Scheduler Otomatisasi',
                        'action' => "Birthday Reward #{$member->id}",
                        'description' => "Pemberian kado loyalty ulang tahun +{$points} poin untuk member {$member->name} ({$member->phone}).",
                        'ip_address' => '127.0.0.1',
                    ]);
                }
            } else {
                $this->line(" - [DILEWATI] Member [{$member->id}] {$member->name}: {$result['reason']}");
                $skippedCount++;
            }
        }

        $this->newLine();
        $this->info("Selesai! Diberikan: {$rewardedCount} member, Dilewati: {$skippedCount} member.");

        return self::SUCCESS;
    }
}
