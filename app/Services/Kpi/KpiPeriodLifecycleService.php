<?php

namespace App\Services\Kpi;

use App\Enums\Kpi\PeriodStatus;
use App\Enums\Kpi\Qualification;
use App\Models\Kpi\KpiActivityLog;
use App\Models\Kpi\KpiBeauticianFactor;
use App\Models\Kpi\KpiDistributionShare;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiIndicatorTarget;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiPeriodParameter;
use App\Models\Kpi\KpiRealization;
use App\Models\Kpi\KpiRevenueEntry;
use App\Models\Kpi\KpiRewardParameter;
use App\Models\Kpi\KpiRewardPosition;
use App\Models\Kpi\KpiUnit;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class KpiPeriodLifecycleService
{
    public function __construct(
        protected TargetResolver $targetResolver
    ) {}

    /**
     * Resolve the active or selected KPI period consistently across controllers.
     *
     * @param  Collection<int, KpiPeriod>|null  $periods
     */
    public function resolvePeriod(?int $selectedPeriodId = null, ?Collection $periods = null): ?KpiPeriod
    {
        $periods ??= KpiPeriod::orderByDesc('year')->get();

        if ($selectedPeriodId) {
            return $periods->firstWhere('id', $selectedPeriodId);
        }

        return $periods->firstWhere('status', PeriodStatus::BERJALAN) ?? $periods->first();
    }

    /**
     * Create a new KPI period, optionally cloning structure and reward master from a source period.
     *
     * @param  array{year: int, label?: ?string, status?: ?string}  $attributes
     */
    public function createPeriod(
        array $attributes,
        ?KpiPeriod $sourcePeriod = null,
        ?int $actorId = null,
        ?string $ip = null
    ): KpiPeriod {
        return DB::transaction(function () use ($attributes, $sourcePeriod, $actorId, $ip): KpiPeriod {
            $year = (int) $attributes['year'];
            $label = trim((string) ($attributes['label'] ?? ''));
            if ($label === '') {
                $label = "Periode Tahun {$year}";
            }

            $status = PeriodStatus::tryFrom((string) ($attributes['status'] ?? PeriodStatus::BERJALAN->value))
                ?? PeriodStatus::BERJALAN;

            if (! in_array($status, [PeriodStatus::DRAFT, PeriodStatus::BERJALAN], true)) {
                $status = PeriodStatus::BERJALAN;
            }

            $period = KpiPeriod::create([
                'year' => $year,
                'label' => $label,
                'active_quarter' => 1,
                'status' => $status,
            ]);

            if ($sourcePeriod) {
                $summary = $this->cloneConfiguration($sourcePeriod, $period, overwriteExisting: true);
            } else {
                $this->seedBlankDefaults($period);
                $summary = ['indicators_count' => 0, 'positions_count' => $period->rewardPositions()->count()];
            }

            KpiActivityLog::create([
                'user_id' => $actorId,
                'action' => 'create_period',
                'subject_type' => KpiPeriod::class,
                'subject_id' => $period->id,
                'before' => [],
                'after' => [
                    'year' => $period->year,
                    'label' => $period->label,
                    'status' => $period->status->value,
                    'source_period_id' => $sourcePeriod?->id,
                    'indicators_count' => $summary['indicators_count'],
                ],
                'ip' => $ip,
            ]);

            return $period->fresh();
        });
    }

    /**
     * Copy full KPI configuration (indicators, distribution, assumptions, reward positions) from another period.
     *
     * @return array{indicators_count: int, positions_count: int}
     */
    public function copyFromPeriod(
        KpiPeriod $sourcePeriod,
        KpiPeriod $targetPeriod,
        bool $replaceExisting = false,
        ?int $actorId = null,
        ?string $ip = null
    ): array {
        if ($targetPeriod->isLocked()) {
            throw new DomainException('Periode tujuan terkunci dan tidak dapat diubah.');
        }

        if ($sourcePeriod->id === $targetPeriod->id) {
            throw new DomainException('Periode sumber tidak boleh sama dengan periode tujuan.');
        }

        return DB::transaction(function () use ($sourcePeriod, $targetPeriod, $replaceExisting, $actorId, $ip): array {
            $hasIndicators = $targetPeriod->indicators()->exists();
            if ($hasIndicators && ! $replaceExisting) {
                $count = $targetPeriod->indicators()->count();
                throw new DomainException("Periode {$targetPeriod->year} sudah memiliki {$count} indikator. Aktifkan opsi timpa struktur jika ingin mengganti konfigurasi indikator yang ada.");
            }

            if ($hasIndicators && $replaceExisting && $this->hasOperationalData($targetPeriod)) {
                throw new DomainException("Periode {$targetPeriod->year} sudah memiliki data realisasi atau entri pendapatan, sehingga struktur indikatornya tidak boleh ditimpa.");
            }

            $summary = $this->cloneConfiguration($sourcePeriod, $targetPeriod, overwriteExisting: $replaceExisting);

            KpiActivityLog::create([
                'user_id' => $actorId,
                'action' => 'copy_from_previous_period',
                'subject_type' => KpiPeriod::class,
                'subject_id' => $targetPeriod->id,
                'before' => [],
                'after' => [
                    'copied_from_period_id' => $sourcePeriod->id,
                    'indicators_count' => $summary['indicators_count'],
                    'positions_count' => $summary['positions_count'],
                    'replace_existing' => $replaceExisting,
                ],
                'ip' => $ip,
            ]);

            return $summary;
        });
    }

    /**
     * Check whether a period already has employee/clinic realizations or monthly revenue entries.
     */
    public function hasOperationalData(KpiPeriod $period): bool
    {
        if (KpiRevenueEntry::where('period_id', $period->id)->exists()) {
            return true;
        }

        return KpiRealization::whereHas('indicator', fn ($q) => $q->where('period_id', $period->id))->exists();
    }

    /**
     * Clone parameters, indicators, targets, distribution shares, beautician factors, and reward setup.
     *
     * @return array{indicators_count: int, positions_count: int}
     */
    protected function cloneConfiguration(KpiPeriod $sourcePeriod, KpiPeriod $targetPeriod, bool $overwriteExisting): array
    {
        if ($overwriteExisting) {
            KpiDistributionShare::where('period_id', $targetPeriod->id)->delete();
            KpiBeauticianFactor::where('period_id', $targetPeriod->id)->delete();
            KpiIndicator::where('period_id', $targetPeriod->id)->delete();
        }

        // 1. Copy period assumption parameters (preserve existing values on target when not overwriting)
        $sourceParams = KpiPeriodParameter::where('period_id', $sourcePeriod->id)->get();
        if ($sourceParams->isEmpty()) {
            $this->seedDefaultParameters($targetPeriod);
        } else {
            foreach ($sourceParams as $param) {
                $val = match ($param->key) {
                    'year' => (float) $targetPeriod->year,
                    'active_quarter' => 1.0,
                    default => $param->value,
                };
                $query = ['period_id' => $targetPeriod->id, 'key' => $param->key];
                $attrs = [
                    'value' => $val,
                    'note' => null,
                    'is_example' => false,
                ];

                if ($overwriteExisting) {
                    KpiPeriodParameter::updateOrCreate($query, $attrs);
                } else {
                    KpiPeriodParameter::firstOrCreate($query, $attrs);
                }
            }
        }

        // 2. Copy indicators & targets, remapping linked indicators afterwards
        $sourceIndicators = KpiIndicator::with('targets')
            ->where('period_id', $sourcePeriod->id)
            ->get();
        $indicatorMapping = [];

        foreach ($sourceIndicators as $src) {
            $newInd = $src->replicate();
            $newInd->period_id = $targetPeriod->id;
            $newInd->save();

            $indicatorMapping[$src->id] = $newInd->id;

            foreach ($src->targets as $target) {
                $newTarget = $target->replicate();
                $newTarget->indicator_id = $newInd->id;
                $newTarget->save();
            }
        }

        if ($indicatorMapping !== []) {
            KpiIndicatorTarget::whereIn('indicator_id', array_values($indicatorMapping))
                ->whereNotNull('link_indicator_id')
                ->each(function (KpiIndicatorTarget $t) use ($indicatorMapping): void {
                    if (isset($indicatorMapping[$t->link_indicator_id])) {
                        $t->update(['link_indicator_id' => $indicatorMapping[$t->link_indicator_id]]);
                    }
                });
        }

        // 3. Copy distribution shares
        $sourceShares = KpiDistributionShare::where('period_id', $sourcePeriod->id)->get();
        foreach ($sourceShares as $share) {
            $newClinicId = $indicatorMapping[$share->clinic_indicator_id] ?? null;
            $newUnitId = $indicatorMapping[$share->unit_indicator_id] ?? null;

            if ($newClinicId && $newUnitId) {
                KpiDistributionShare::create([
                    'period_id' => $targetPeriod->id,
                    'clinic_indicator_id' => $newClinicId,
                    'unit_indicator_id' => $newUnitId,
                    'share_percent' => $share->share_percent,
                    'is_remainder' => $share->is_remainder,
                ]);
            }
        }

        // 4. Copy beautician factors
        $sourceFactors = KpiBeauticianFactor::where('period_id', $sourcePeriod->id)->get();
        foreach ($sourceFactors as $factor) {
            KpiBeauticianFactor::firstOrCreate(
                [
                    'period_id' => $targetPeriod->id,
                    'qualification' => $factor->qualification,
                ],
                [
                    'treatment_factor' => $factor->treatment_factor,
                    'infus_weight' => $factor->infus_weight,
                ]
            );
        }

        // 5. Copy reward parameters
        $sourceRewardParam = KpiRewardParameter::where('period_id', $sourcePeriod->id)->first();
        if ($sourceRewardParam) {
            KpiRewardParameter::firstOrCreate(
                ['period_id' => $targetPeriod->id],
                [
                    'bonus_percent_revenue' => $sourceRewardParam->bonus_percent_revenue,
                    'bonus_percent_excess' => $sourceRewardParam->bonus_percent_excess,
                    'min_unit_score' => $sourceRewardParam->min_unit_score,
                    'partial_share' => $sourceRewardParam->partial_share,
                    'predicate_factors' => $sourceRewardParam->predicate_factors,
                ]
            );
        } else {
            $this->seedDefaultRewardParameters($targetPeriod);
        }

        // 6. Copy reward positions (caps & bonus points per role for this period)
        $positionsCopied = 0;
        $sourcePositions = KpiRewardPosition::where('period_id', $sourcePeriod->id)->get();
        foreach ($sourcePositions as $pos) {
            $created = KpiRewardPosition::firstOrCreate(
                [
                    'period_id' => $targetPeriod->id,
                    'code' => $pos->code,
                ],
                [
                    'title' => $pos->title,
                    'unit_id' => $pos->unit_id,
                    'qualification' => $pos->qualification,
                    'allowance_cap_idr' => $pos->allowance_cap_idr,
                    'bonus_points' => $pos->bonus_points,
                ]
            );
            if ($created->wasRecentlyCreated) {
                $positionsCopied++;
            }
        }

        if ($indicatorMapping !== []) {
            $this->targetResolver->syncPeriodTargets($targetPeriod);
        }

        return [
            'indicators_count' => count($indicatorMapping),
            'positions_count' => $positionsCopied,
        ];
    }

    /**
     * Initialize baseline defaults when creating an empty period without cloning an older year.
     */
    protected function seedBlankDefaults(KpiPeriod $period): void
    {
        $this->seedDefaultParameters($period);

        KpiBeauticianFactor::firstOrCreate(
            ['period_id' => $period->id, 'qualification' => Qualification::PERAWAT_BIDAN],
            ['treatment_factor' => 0.90, 'infus_weight' => 1.00]
        );
        KpiBeauticianFactor::firstOrCreate(
            ['period_id' => $period->id, 'qualification' => Qualification::NON_MEDIS],
            ['treatment_factor' => 1.00, 'infus_weight' => 0.00]
        );

        $this->seedDefaultRewardParameters($period);

        $unitsByCode = KpiUnit::all()->keyBy('code');
        $defaultPositions = [
            ['code' => 'DOKTER', 'title' => 'Dokter Pelaksana', 'unit_code' => 'U1', 'qualification' => null, 'allowance_cap_idr' => 3000000, 'bonus_points' => 3.0],
            ['code' => 'BEAUTICIAN_PB', 'title' => 'Beautician (Perawat/Bidan)', 'unit_code' => 'U2', 'qualification' => Qualification::PERAWAT_BIDAN, 'allowance_cap_idr' => 2250000, 'bonus_points' => 2.5],
            ['code' => 'BEAUTICIAN_NM', 'title' => 'Beautician (Non-medis)', 'unit_code' => 'U2', 'qualification' => Qualification::NON_MEDIS, 'allowance_cap_idr' => 1500000, 'bonus_points' => 2.0],
            ['code' => 'FRONT_OFFICE', 'title' => 'Admin Front Office & Kasir', 'unit_code' => 'U3', 'qualification' => null, 'allowance_cap_idr' => 1000000, 'bonus_points' => 1.5],
            ['code' => 'MARKETING', 'title' => 'Marketing & CS Online', 'unit_code' => 'U4', 'qualification' => null, 'allowance_cap_idr' => 1500000, 'bonus_points' => 2.0],
            ['code' => 'FARMASI', 'title' => 'Staf Farmasi & Gudang', 'unit_code' => 'U5', 'qualification' => null, 'allowance_cap_idr' => 1000000, 'bonus_points' => 1.5],
            ['code' => 'KEUANGAN', 'title' => 'Staf Keuangan, SDM & Umum', 'unit_code' => 'U6', 'qualification' => null, 'allowance_cap_idr' => 1000000, 'bonus_points' => 1.5],
        ];

        foreach ($defaultPositions as $pos) {
            KpiRewardPosition::firstOrCreate(
                ['period_id' => $period->id, 'code' => $pos['code']],
                [
                    'title' => $pos['title'],
                    'unit_id' => $unitsByCode->get($pos['unit_code'])?->id,
                    'qualification' => $pos['qualification'],
                    'allowance_cap_idr' => $pos['allowance_cap_idr'],
                    'bonus_points' => $pos['bonus_points'],
                ]
            );
        }
    }

    protected function seedDefaultParameters(KpiPeriod $period): void
    {
        $defaults = [
            'revenue_last_year_million' => 1300.0,
            'target_revenue_q1_million' => 330.0,
            'target_revenue_growth_per_quarter' => 0.10,
            'visits_last_year' => 6000.0,
            'target_visits_growth' => 0.15,
            'new_patients_last_year' => 1500.0,
            'target_new_patients_growth' => 0.20,
            'cumulative_share_q1' => 0.23,
            'cumulative_share_q2' => 0.48,
            'cumulative_share_q3' => 0.73,
            'cumulative_share_q4' => 1.00,
        ];

        foreach ($defaults as $key => $val) {
            KpiPeriodParameter::firstOrCreate(
                ['period_id' => $period->id, 'key' => $key],
                ['value' => $val, 'is_example' => false]
            );
        }
    }

    protected function seedDefaultRewardParameters(KpiPeriod $period): void
    {
        KpiRewardParameter::firstOrCreate(
            ['period_id' => $period->id],
            [
                'bonus_percent_revenue' => 0.02,
                'bonus_percent_excess' => 0.10,
                'min_unit_score' => 1.00,
                'partial_share' => 0.50,
                'predicate_factors' => [
                    'Sangat Baik' => 1.0,
                    'Baik' => 0.75,
                    'Cukup' => 0.5,
                    'Kurang' => 0.0,
                ],
            ]
        );
    }
}
