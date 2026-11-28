<?php

namespace App\Http\Controllers\Kpi;

use App\Enums\Kpi\PeriodStatus;
use App\Http\Controllers\Controller;
use App\Models\Kpi\KpiPeriod;
use App\Services\Kpi\KpiRewardCalculationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KpiRewardController extends Controller
{
    public function __construct(
        protected KpiRewardCalculationService $rewardCalculationService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $isOwner = $user->isOwner();

        $periods = KpiPeriod::orderByDesc('year')->get();
        $selectedPeriodId = $request->query('period_id');
        $period = $selectedPeriodId
            ? $periods->firstWhere('id', (int) $selectedPeriodId)
            : ($periods->firstWhere('status', PeriodStatus::BERJALAN) ?? $periods->first());

        $activeQuarter = (int) $request->query('quarter', $period?->active_quarter ?? 1);
        $isLocked = ($period && $period->status === PeriodStatus::DITETAPKAN);

        $profile = $user->kpiProfile?->loadMissing(['unit', 'rewardPosition']);
        $unit = $profile?->unit;
        $rewardPosition = $profile?->rewardPosition;

        $myReward = null;
        $calculation = null;
        $rewardParams = null;

        if ($period) {
            $data = $this->rewardCalculationService->calculateForPeriodAndQuarter($period, $activeQuarter);
            $calculation = $data['calculation'];
            $rewardParams = $data['rewardParams'];
            $rewardPosition = $this->rewardCalculationService->resolvePositionForPeriod(
                $profile,
                $data['rewardPositions'],
                $unit?->code ?? 'U1',
                $profile?->qualification?->indicatorScope()
            ) ?? $rewardPosition;

            // Karyawan hanya melihat miliknya sendiri
            $myReward = collect($calculation->employeeRewards)->firstWhere('userId', $user->id);
        }

        $allowanceRp = $myReward ? $myReward->allowanceIdr : 0;
        $predicate = $myReward ? $myReward->predicate : 'Kurang';
        $predicateFactor = $myReward ? $myReward->predicateFactor : 0.0;
        $weightedPoints = $myReward ? $myReward->weightedBonusPoints : 0.0;

        return view('pages.kpi.reward', [
            'periods' => $periods,
            'selectedPeriod' => $period,
            'activeQuarter' => $activeQuarter,
            'isLocked' => $isLocked,
            'user' => $user,
            'profile' => $profile,
            'unit' => $unit,
            'rewardPosition' => $rewardPosition,
            'myReward' => $myReward,
            'allowanceRp' => $allowanceRp,
            'predicate' => $predicate,
            'predicateFactor' => $predicateFactor,
            'weightedPoints' => $weightedPoints,
            'calculation' => $calculation,
            'rewardParams' => $rewardParams,
            'isOwner' => $isOwner,
        ]);
    }
}
