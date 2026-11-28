<?php

namespace App\Http\Controllers\Kpi\Owner;

use App\Enums\Kpi\IndicatorScope;
use App\Enums\Kpi\PeriodStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kpi\Owner\IndicatorSettingRequest;
use App\Models\Kpi\KpiActivityLog;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiIndicatorTarget;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiUnit;
use App\Services\Kpi\KpiSheetWeightService;
use App\Services\Kpi\TargetResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KpiIndicatorSettingController extends Controller
{
    public function __construct(
        protected KpiSheetWeightService $weightService,
        protected TargetResolver $targetResolver
    ) {}

    public function index(Request $request): View
    {
        $periods = KpiPeriod::orderByDesc('year')->get();
        $selectedPeriodId = $request->query('period_id');
        $period = $selectedPeriodId
            ? $periods->firstWhere('id', (int) $selectedPeriodId)
            : ($periods->firstWhere('status', PeriodStatus::BERJALAN) ?? $periods->first());

        $units = KpiUnit::orderBy('sort')->get();
        $sheetsWeight = $period ? $this->weightService->getSheetsWeightSummary($period) : [];

        $activeSheetKey = $request->query('sheet', 'clinic');
        if (! isset($sheetsWeight[$activeSheetKey])) {
            $activeSheetKey = 'clinic';
        }

        $indicators = collect();
        if ($period) {
            $query = KpiIndicator::with(['targets', 'unit'])
                ->where('period_id', $period->id);

            if ($activeSheetKey === 'clinic') {
                $query->where('scope', IndicatorScope::CLINIC);
            } elseif (str_starts_with($activeSheetKey, 'unit_')) {
                $unitId = (int) str_replace('unit_', '', $activeSheetKey);
                $query->where('scope', IndicatorScope::UNIT)->where('unit_id', $unitId);
            } elseif ($activeSheetKey === 'individual_non_medis') {
                $query->where('scope', IndicatorScope::INDIVIDUAL)
                    ->whereIn('qualification_scope', ['all', 'non_medis']);
            } elseif ($activeSheetKey === 'individual_perawat_bidan') {
                $query->where('scope', IndicatorScope::INDIVIDUAL)
                    ->whereIn('qualification_scope', ['all', 'perawat_bidan']);
            }

            $indicators = $query->orderBy('number')->get();
        }

        return view('pages.kpi.kelola.indikator', [
            'periods' => $periods,
            'selectedPeriod' => $period,
            'units' => $units,
            'sheetsWeight' => $sheetsWeight,
            'activeSheetKey' => $activeSheetKey,
            'activeSheet' => $sheetsWeight[$activeSheetKey] ?? null,
            'indicators' => $indicators,
        ]);
    }

    public function store(IndicatorSettingRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $period = KpiPeriod::findOrFail($validated['period_id']);

        if ($period->isLocked()) {
            return back()->with('error', 'Periode terkunci/ditetapkan dan tidak dapat diubah.');
        }

        $targetsData = $validated['targets'] ?? [];
        $targetModes = $validated['target_modes'] ?? [];
        unset($validated['targets'], $validated['target_modes']);

        DB::transaction(function () use ($period, $validated, $targetsData, $targetModes, $request) {
            $indicator = KpiIndicator::create($validated);
            $hasAutoMode = false;

            for ($q = 1; $q <= 4; $q++) {
                $mode = $targetModes[$q] ?? 'manual';
                if ($mode !== 'manual') {
                    $hasAutoMode = true;
                }

                KpiIndicatorTarget::create([
                    'indicator_id' => $indicator->id,
                    'quarter' => $q,
                    'mode' => $mode,
                    'value' => isset($targetsData[$q]) && $targetsData[$q] !== '' ? $targetsData[$q] : null,
                ]);
            }

            if ($hasAutoMode) {
                $this->targetResolver->syncPeriodTargets($period);
            }

            KpiActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'create_indicator',
                'subject_type' => KpiIndicator::class,
                'subject_id' => $indicator->id,
                'before' => [],
                'after' => $indicator->toArray(),
                'ip' => $request->ip(),
            ]);
        });

        return back()->with('success', "Indikator #{$validated['number']} ({$validated['name']}) berhasil ditambahkan.");
    }

    public function update(IndicatorSettingRequest $request, KpiIndicator $indicator): RedirectResponse
    {
        if ($indicator->period->isLocked()) {
            return back()->with('error', 'Periode terkunci/ditetapkan dan tidak dapat diubah.');
        }

        $validated = $request->validated();
        $targetsData = $validated['targets'] ?? [];
        $targetModes = $validated['target_modes'] ?? [];
        unset($validated['targets'], $validated['target_modes']);

        $before = $indicator->toArray();

        DB::transaction(function () use ($indicator, $validated, $targetsData, $targetModes, $before, $request) {
            $indicator->update($validated);
            $hasAutoMode = false;

            for ($q = 1; $q <= 4; $q++) {
                $mode = $targetModes[$q] ?? 'manual';
                if ($mode !== 'manual') {
                    $hasAutoMode = true;
                }

                KpiIndicatorTarget::updateOrCreate(
                    ['indicator_id' => $indicator->id, 'quarter' => $q],
                    [
                        'mode' => $mode,
                        'value' => isset($targetsData[$q]) && $targetsData[$q] !== '' ? $targetsData[$q] : null,
                    ]
                );
            }

            if ($hasAutoMode && $indicator->period) {
                $this->targetResolver->syncPeriodTargets($indicator->period);
            }

            KpiActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'update_indicator',
                'subject_type' => KpiIndicator::class,
                'subject_id' => $indicator->id,
                'before' => $before,
                'after' => $indicator->fresh()->toArray(),
                'ip' => $request->ip(),
            ]);
        });

        return back()->with('success', "Indikator #{$indicator->number} ({$indicator->name}) berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, KpiIndicator $indicator): RedirectResponse
    {
        if ($indicator->period->isLocked()) {
            return back()->with('error', 'Periode terkunci/ditetapkan dan tidak dapat diubah.');
        }

        $oldStatus = $indicator->is_active;
        $indicator->update(['is_active' => ! $oldStatus]);

        KpiActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'toggle_indicator_status',
            'subject_type' => KpiIndicator::class,
            'subject_id' => $indicator->id,
            'before' => ['is_active' => $oldStatus],
            'after' => ['is_active' => ! $oldStatus],
            'ip' => $request->ip(),
        ]);

        $statusText = ! $oldStatus ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Indikator #{$indicator->number} berhasil {$statusText}.");
    }

    public function destroy(Request $request, KpiIndicator $indicator): RedirectResponse
    {
        if ($indicator->period->isLocked()) {
            return back()->with('error', 'Periode terkunci/ditetapkan dan tidak dapat dihapus.');
        }

        $before = $indicator->toArray();

        DB::transaction(function () use ($indicator, $before, $request) {
            $indicator->targets()->delete();
            $indicator->delete();

            KpiActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'delete_indicator',
                'subject_type' => KpiIndicator::class,
                'subject_id' => $before['id'],
                'before' => $before,
                'after' => [],
                'ip' => $request->ip(),
            ]);
        });

        return back()->with('success', "Indikator #{$before['number']} berhasil dihapus.");
    }
}
