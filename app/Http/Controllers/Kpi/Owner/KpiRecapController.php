<?php

namespace App\Http\Controllers\Kpi\Owner;

use App\Enums\Kpi\IndicatorScope;
use App\Enums\Kpi\PeriodStatus;
use App\Enums\Kpi\Qualification;
use App\Http\Controllers\Controller;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiRealization;
use App\Models\User;
use App\Services\Kpi\KpiScoringService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KpiRecapController extends Controller
{
    public function __construct(
        protected KpiScoringService $scoringService
    ) {}

    /**
     * Halaman Rekapitulasi Capaian Kinerja Seluruh Unit & Individu (Khusus Owner).
     */
    public function index(Request $request): View
    {
        $periods = KpiPeriod::orderByDesc('year')->get();
        $selectedPeriodId = $request->query('period_id');
        $period = $selectedPeriodId
            ? $periods->firstWhere('id', (int) $selectedPeriodId)
            : ($periods->firstWhere('status', PeriodStatus::BERJALAN) ?? $periods->first());

        $quarter = (int) $request->query('quarter', $period?->active_quarter ?? 1);

        $clinicScore = null;
        $unitScores = collect();
        $beauticianScores = collect();
        $averageUnitScore = 0.0;
        $averageUnitPredicate = 'Kurang';
        $rankings = collect();

        if ($period) {
            // 1. Hitung Skor Klinik (28 Indikator, agregasi 5 indikator dari unit yang valid)
            $monitoringData = $this->scoringService->resolveClinicMonitoringData($period, $quarter);
            $clinicScore = $monitoringData['sheetScoreTentative'];

            // 2. Hitung Skor 6 Unit Kerja (U1..U6) dengan U2 Beautician -> Unit & Mutual Fill U3 <-> U4
            $unitEval = $this->scoringService->evaluateAllUnits($period, $quarter);
            $units = $unitEval['units'];

            foreach ($units as $unit) {
                $unitScores->push((object) [
                    'unit' => $unit,
                    'score' => $unitEval['unitScores'][$unit->code],
                ]);
            }

            // Rata-rata Skor 6 Unit Kerja (hanya baris Unit!)
            if ($unitScores->isNotEmpty()) {
                $totalUnitFinalScore = $unitScores->sum(fn ($u) => $u->score->finalScore);
                $averageUnitScore = round($totalUnitFinalScore / $unitScores->count(), 4);
                $averageUnitPredicate = $this->scoringService->scoreCalculator->determinePredicate($averageUnitScore);
            }

            // 3. Hitung Skor Individu Beautician (U2)
            $beauticianUnit = $units->firstWhere('code', 'U2');
            if ($beauticianUnit) {
                $beauticianUsers = User::with('kpiProfile')
                    ->whereHas('kpiProfile', fn ($q) => $q->where('unit_id', $beauticianUnit->id)->where('is_active', true))
                    ->where('status', 'active')
                    ->orderBy('name')
                    ->get();

                $individualIndicators = KpiIndicator::with('targets')
                    ->where('period_id', $period->id)
                    ->where('scope', IndicatorScope::INDIVIDUAL)
                    ->where('is_active', true)
                    ->orderBy('number')
                    ->get();

                $individualRealizations = KpiRealization::whereIn('indicator_id', $individualIndicators->pluck('id'))
                    ->where('quarter', $quarter)
                    ->whereNotNull('employee_user_id')
                    ->get()
                    ->groupBy('employee_user_id');

                foreach ($beauticianUsers as $bUser) {
                    $bQual = $bUser->kpiProfile?->qualification?->indicatorScope() ?? Qualification::NON_MEDIS->indicatorScope();
                    $userIndicators = $individualIndicators->filter(function ($ind) use ($bQual) {
                        return $ind->qualification_scope === 'all' || $ind->qualification_scope === $bQual;
                    });

                    $userReals = $individualRealizations->get($bUser->id, collect())->keyBy('indicator_id');
                    $rawInd = [];

                    foreach ($userIndicators as $ind) {
                        $t = $ind->targets->firstWhere('quarter', $quarter)?->value;
                        $t = $t !== null ? (float) $t : null;

                        $rRecord = $userReals->get($ind->id);
                        $r = ($rRecord && $rRecord->value !== null) ? (float) $rRecord->value : null;

                        $rawInd[] = [
                            'id' => $ind->id,
                            'number' => $ind->number,
                            'name' => $ind->name,
                            'target' => $t,
                            'realization' => $r,
                            'direction' => $ind->direction,
                            'weight' => (float) $ind->weight,
                        ];
                    }

                    $indScore = $this->scoringService->scoreSheet(
                        sheetKey: "ind_{$bUser->id}",
                        sheetTitle: "Lembar Individu: {$bUser->name}",
                        rawIndicators: $rawInd
                    );

                    $beauticianScores->push((object) [
                        'user' => $bUser,
                        'qualification' => $bQual,
                        'score' => $indScore,
                    ]);
                }
            }

            // 4. Susun Peringkat (Ranking)
            $rankList = collect();
            foreach ($unitScores as $uItem) {
                $rankList->push((object) [
                    'type' => 'unit',
                    'name' => "{$uItem->unit->name} ({$uItem->unit->code})",
                    'subtitle' => $uItem->unit->head_title ?? 'Kepala Unit',
                    'score' => $uItem->score->finalScore,
                    'predicate' => $uItem->score->predicate,
                    'isTemporary' => $uItem->score->isTemporary,
                ]);
            }

            foreach ($beauticianScores as $bItem) {
                $rankList->push((object) [
                    'type' => 'individual',
                    'name' => $bItem->user->name,
                    'subtitle' => 'Beautician • '.($bItem->qualification === 'perawat_bidan' ? 'Perawat / Bidan' : 'Non-Medis'),
                    'score' => $bItem->score->finalScore,
                    'predicate' => $bItem->score->predicate,
                    'isTemporary' => $bItem->score->isTemporary,
                ]);
            }

            $rankings = $rankList->sortByDesc('score')->values();
        }

        // Siapkan Payload Chart untuk ApexCharts
        $chartCategories = [];
        $chartSeriesData = [];
        $chartColors = [];

        if ($clinicScore) {
            $chartCategories[] = 'Klinik';
            $chartSeriesData[] = round($clinicScore->finalScore * 100, 1);
            $chartColors[] = '#8A5A36'; // brand-primary
        }

        foreach ($unitScores as $u) {
            $chartCategories[] = $u->unit->code;
            $chartSeriesData[] = round($u->score->finalScore * 100, 1);
            $chartColors[] = $u->score->finalScore >= 1.0 ? '#10B981' : ($u->score->finalScore >= 0.85 ? '#8A5A36' : ($u->score->finalScore >= 0.70 ? '#F59E0B' : '#EF4444'));
        }

        return view('pages.kpi.kelola.rekap', [
            'periods' => $periods,
            'selectedPeriod' => $period,
            'activeQuarter' => $quarter,
            'clinicScore' => $clinicScore,
            'unitScores' => $unitScores,
            'averageUnitScore' => $averageUnitScore,
            'averageUnitPredicate' => $averageUnitPredicate,
            'beauticianScores' => $beauticianScores,
            'rankings' => $rankings,
            'chartCategories' => $chartCategories,
            'chartSeriesData' => $chartSeriesData,
            'chartColors' => $chartColors,
            'user' => $request->user(),
        ]);
    }
}
