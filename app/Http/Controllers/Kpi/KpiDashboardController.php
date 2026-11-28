<?php

namespace App\Http\Controllers\Kpi;

use App\Enums\Kpi\IndicatorScope;
use App\Enums\Kpi\RealizationStatus;
use App\Http\Controllers\Controller;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiRealization;
use App\Models\User;
use App\Services\Kpi\KpiPeriodLifecycleService;
use App\Services\Kpi\KpiRewardCalculationService;
use App\Services\Kpi\KpiScoringService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KpiDashboardController extends Controller
{
    public function __construct(
        protected KpiScoringService $scoringService,
        protected KpiPeriodLifecycleService $lifecycleService,
        protected KpiRewardCalculationService $rewardService
    ) {}

    /**
     * Tampilkan Beranda KPI untuk Karyawan atau Owner.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $isOwner = $user->isOwner();

        // 1. Ambil Periode Terpilih atau Periode Aktif Terbaru
        $periods = KpiPeriod::orderByDesc('year')->get();
        $selectedPeriodId = $request->query('period_id');
        $period = $this->lifecycleService->resolvePeriod(
            $selectedPeriodId !== null ? (int) $selectedPeriodId : null,
            $periods
        );

        $activeQuarter = $period?->active_quarter ?? 1;

        $sheetScore = null;
        $rejectedRealizations = collect();
        $indicators = collect();
        $realizationsMap = collect();
        $unit = null;
        $profile = null;
        $myReward = null;
        $ownerControl = null;

        if ($period && ! $isOwner) {
            $profile = $user->kpiProfile;
            $unit = $profile?->unit;

            if ($profile && $unit) {
                $isBeautician = ($unit->code === 'U2');
                $userQual = $profile->qualification?->indicatorScope();

                // Tentukan indikator lembar sendiri
                $query = KpiIndicator::with(['targets' => fn ($q) => $q->where('quarter', $activeQuarter)])
                    ->where('period_id', $period->id)
                    ->where('is_active', true);

                if ($isBeautician) {
                    $query->where('scope', IndicatorScope::INDIVIDUAL)
                        ->where(function ($q) use ($userQual) {
                            $q->where('qualification_scope', 'all');
                            if ($userQual) {
                                $q->orWhere('qualification_scope', $userQual);
                            }
                        });
                } else {
                    $query->where('scope', IndicatorScope::UNIT)
                        ->where('unit_id', $unit->id);
                }

                $indicators = $query->orderBy('number')->get();

                // Ambil Realisasi triwulan dinilai
                $realizationsQuery = KpiRealization::whereIn('indicator_id', $indicators->pluck('id'))
                    ->where('quarter', $activeQuarter);

                if ($isBeautician) {
                    $realizationsQuery->where('employee_user_id', $user->id);
                } else {
                    $realizationsQuery->whereNull('employee_user_id');
                }

                $realizations = $realizationsQuery->get()->keyBy('indicator_id');
                $realizationsMap = $realizations;

                // Ambil realisasi yang DITOLAK beserta alasannya
                $rejectedRealizations = $realizations->filter(fn ($r) => $r->status === RealizationStatus::DITOLAK);

                if (! $isBeautician) {
                    $unitEval = $this->scoringService->evaluateAllUnits($period, $activeQuarter);
                    $sheetScore = $unitEval['unitScores'][$unit->code] ?? null;
                }

                if ($sheetScore === null) {
                    // Siapkan data untuk KpiScoringService
                    $rawIndicators = [];
                    foreach ($indicators as $ind) {
                        $targetVal = $ind->targets->first()?->value;
                        $realizationObj = $realizations->get($ind->id);
                        $realizationVal = $realizationObj?->value;

                        $rawIndicators[] = [
                            'id' => $ind->id,
                            'number' => $ind->number,
                            'name' => $ind->name,
                            'target' => $targetVal !== null ? (float) $targetVal : null,
                            'realization' => $realizationVal !== null ? (float) $realizationVal : null,
                            'direction' => $ind->direction,
                            'weight' => (float) $ind->weight,
                        ];
                    }

                    $sheetTitle = $isBeautician
                        ? "Lembar Individu: {$user->name} ({$unit->name})"
                        : "Lembar Unit: {$unit->name}";

                    $sheetScore = $this->scoringService->scoreSheet(
                        sheetKey: $isBeautician ? "ind_{$user->id}" : "unit_{$unit->id}",
                        sheetTitle: $sheetTitle,
                        rawIndicators: $rawIndicators
                    );
                }

                $rewardSummary = $this->rewardService->calculateForPeriodAndQuarter($period, $activeQuarter);
                $myReward = collect($rewardSummary['calculation']->employeeRewards)->firstWhere('userId', $user->id);
            }
        } elseif ($period && $isOwner) {
            $monitoringData = $this->scoringService->resolveClinicMonitoringData($period, $activeQuarter);
            $clinicRows = $monitoringData['clinicRows'];
            $manualClinicRows = $clinicRows->where('isAutoFromUnit', false);
            $manualFilledCount = $manualClinicRows->filter(fn ($r) => $r->realizationQ !== null)->count();
            $manualTotalCount = $manualClinicRows->count();

            $pendingRealizations = KpiRealization::with(['indicator.unit', 'employee'])
                ->whereHas('indicator', fn ($q) => $q->where('period_id', $period->id))
                ->where('quarter', $activeQuarter)
                ->where('status', RealizationStatus::DIAJUKAN)
                ->get();

            $unitEval = $this->scoringService->evaluateAllUnits($period, $activeQuarter);
            $rewardSummary = $this->rewardService->calculateForPeriodAndQuarter($period, $activeQuarter);

            $unitCards = [];
            foreach ($unitEval['units'] as $u) {
                $rawList = $unitEval['rawUnits'][$u->code] ?? [];
                $totalInd = count($rawList);
                $filledInd = count(array_filter($rawList, fn ($item) => ($item['realization'] ?? null) !== null));
                $scoreDto = $unitEval['unitScores'][$u->code] ?? null;
                $pendingForUnit = $pendingRealizations->filter(fn ($r) => $r->employee_user_id === null && $r->indicator?->unit_id === $u->id)->count();

                $unitCards[] = [
                    'unit' => $u,
                    'total_indicators' => $totalInd,
                    'filled_indicators' => $filledInd,
                    'pending_count' => $pendingForUnit,
                    'score_dto' => $scoreDto,
                ];
            }

            $beauticianPending = $pendingRealizations->filter(fn ($r) => $r->employee_user_id !== null)->count();
            $beauticianStaff = User::where('role', 'karyawan')
                ->whereHas('kpiProfile', fn ($q) => $q->where('is_active', true)->whereHas('unit', fn ($uq) => $uq->where('code', 'U2')))
                ->with('kpiProfile.unit')
                ->orderBy('name')
                ->get();

            $indIndicators = KpiIndicator::where('period_id', $period->id)
                ->where('scope', IndicatorScope::INDIVIDUAL)
                ->where('is_active', true)
                ->get();

            $beauticianRealizations = ($beauticianStaff->isNotEmpty() && $indIndicators->isNotEmpty())
                ? KpiRealization::whereIn('indicator_id', $indIndicators->pluck('id'))
                    ->where('quarter', $activeQuarter)
                    ->whereIn('employee_user_id', $beauticianStaff->pluck('id'))
                    ->get()
                    ->groupBy('employee_user_id')
                : collect();

            $empRewardByUserId = collect($rewardSummary['calculation']->employeeRewards)->keyBy('userId');

            $beauticianCards = [];
            foreach ($beauticianStaff as $bUser) {
                $bQual = $bUser->kpiProfile?->qualification?->indicatorScope();
                $applicableInds = $indIndicators->filter(function ($ind) use ($bQual) {
                    return $ind->qualification_scope === 'all' || ($bQual && $ind->qualification_scope === $bQual);
                });
                $bReals = $beauticianRealizations->get($bUser->id, collect());
                $bFilled = $bReals->filter(fn ($r) => $r->value !== null && $applicableInds->contains('id', $r->indicator_id))->count();
                $bPending = $bReals->filter(fn ($r) => $r->status === RealizationStatus::DIAJUKAN)->count();
                $empReward = $empRewardByUserId->get($bUser->id);

                $beauticianCards[] = [
                    'user' => $bUser,
                    'qualification_label' => $bUser->kpiProfile?->qualification?->label() ?? 'Terapis',
                    'filled_indicators' => $bFilled,
                    'total_indicators' => $applicableInds->count(),
                    'pending_count' => $bPending,
                    'score_pct' => round(($empReward?->score ?? 0) * 100, 1),
                    'predicate' => $empReward?->predicate ?? 'Belum dinilai',
                ];
            }

            $activeStaffCount = User::where('role', 'karyawan')
                ->whereHas('kpiProfile', fn ($q) => $q->where('is_active', true))
                ->count();

            $ownerControl = [
                'clinic_score' => $monitoringData['sheetScoreTentative'],
                'clinic_score_official' => $monitoringData['sheetScoreOfficial'],
                'manual_filled_count' => $manualFilledCount,
                'manual_total_count' => $manualTotalCount,
                'manual_unfilled_count' => max(0, $manualTotalCount - $manualFilledCount),
                'pending_count' => $pendingRealizations->count(),
                'beautician_pending_count' => $beauticianPending,
                'unit_cards' => $unitCards,
                'beautician_cards' => $beauticianCards,
                'revenue_target_idr' => (int) round(($rewardSummary['revenueTargetQ'] ?? 0) * 1_000_000),
                'revenue_realization_idr' => (int) round(($rewardSummary['revenueRealizationQ'] ?? 0) * 1_000_000),
                'reward_summary' => $rewardSummary,
                'active_staff_count' => $activeStaffCount,
            ];
        }

        return view('pages.kpi.dashboard', [
            'user' => $user,
            'isOwner' => $isOwner,
            'periods' => $periods,
            'period' => $period,
            'activeQuarter' => $activeQuarter,
            'profile' => $profile,
            'unit' => $unit,
            'sheetScore' => $sheetScore,
            'indicators' => $indicators,
            'realizationsMap' => $realizationsMap,
            'rejectedRealizations' => $rejectedRealizations,
            'myReward' => $myReward,
            'ownerControl' => $ownerControl,
        ]);
    }
}
