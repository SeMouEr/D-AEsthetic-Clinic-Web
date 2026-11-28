<?php

namespace App\Http\Controllers\Kpi;

use App\Enums\Kpi\PeriodStatus;
use App\Enums\Kpi\RealizationStatus;
use App\Enums\Kpi\SourceCode;
use App\Http\Controllers\Controller;
use App\Models\Kpi\KpiActivityLog;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiRealization;
use App\Models\Kpi\KpiRevenueEntry;
use App\Models\Kpi\KpiUnit;
use App\Services\Kpi\RealizationAggregator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KpiRevenueController extends Controller
{
    public function __construct(
        protected RealizationAggregator $aggregator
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

        $unit = null;
        if ($isOwner) {
            $requestedUnitId = $request->query('unit_id');
            $unit = $requestedUnitId
                ? KpiUnit::find($requestedUnitId)
                : KpiUnit::whereIn('code', ['U1', 'U2', 'U3', 'U4'])->orderBy('sort')->first();
        } else {
            $profile = $user->kpiProfile;
            $unit = $profile?->unit;
        }

        // Tentukan kode sumber yang diizinkan untuk unit ini
        $allowedSources = [];
        if ($unit) {
            $allowedSources = match ($unit->code) {
                'U1' => [SourceCode::DOKTER],
                'U2' => [SourceCode::BEAUTICIAN, SourceCode::INFUS],
                'U3' => [SourceCode::FRONT_OFFICE],
                'U4' => [SourceCode::ONLINE],
                default => [],
            };
        }

        $revenueEntries = collect();
        $quarterTotals = [];
        $quarterCumulative = [];

        if ($period && $unit && ! empty($allowedSources)) {
            $sourceValues = array_map(fn ($s) => $s->value, $allowedSources);
            $revenueEntries = KpiRevenueEntry::where('period_id', $period->id)
                ->where('unit_id', $unit->id)
                ->whereIn('source_code', $sourceValues)
                ->get();

            // Hitung akumulasi per sumber dan triwulan
            foreach ($allowedSources as $src) {
                $srcEntries = $revenueEntries->where('source_code', $src)->toArray();
                for ($q = 1; $q <= 4; $q++) {
                    $res = $this->aggregator->aggregateRevenueToQuarter($srcEntries, $q);
                    $quarterCumulative[$src->value][$q] = $res['amount_million'];
                    $quarterTotals[$src->value][$q] = $res['amount_idr'];
                }
            }
        }

        $eligibleUnits = KpiUnit::whereIn('code', ['U1', 'U2', 'U3', 'U4'])->orderBy('sort')->get();

        return view('pages.kpi.revenue', [
            'periods' => $periods,
            'selectedPeriod' => $period,
            'unit' => $unit,
            'allowedSources' => $allowedSources,
            'revenueEntries' => $revenueEntries,
            'quarterCumulative' => $quarterCumulative,
            'quarterTotals' => $quarterTotals,
            'isOwner' => $isOwner,
            'eligibleUnits' => $eligibleUnits,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isOwner = $user->isOwner();

        // Normalisasi format ribuan (titik/koma) sebelum validasi
        $rawEntries = $request->input('entries', []);
        if (is_array($rawEntries)) {
            foreach ($rawEntries as $k => $e) {
                if (isset($e['amount_idr'])) {
                    $cleaned = str_replace(['.', ',', ' '], '', (string) $e['amount_idr']);
                    $rawEntries[$k]['amount_idr'] = $cleaned === '' ? null : $cleaned;
                }
            }
            $request->merge(['entries' => $rawEntries]);
        }

        $validated = $request->validate([
            'period_id' => ['required', 'exists:kpi_periods,id'],
            'unit_id' => ['required', 'exists:kpi_units,id'],
            'entries' => ['required', 'array'],
            'entries.*.source_code' => ['required', 'string'],
            'entries.*.month' => ['required', 'integer', 'min:1', 'max:12'],
            'entries.*.amount_idr' => ['nullable', 'numeric', 'min:0', 'max:5000000000'],
        ]);

        $period = KpiPeriod::findOrFail($validated['period_id']);
        if ($period->isLocked()) {
            return back()->with('error', 'Periode terkunci/ditetapkan. Data pendapatan tidak dapat diubah.');
        }

        $unit = KpiUnit::findOrFail($validated['unit_id']);

        // Otorisasi unit & kode sumber
        if (! $isOwner) {
            $profile = $user->kpiProfile;
            if ($profile?->unit_id !== $unit->id) {
                abort(403, 'Akses ditolak: Anda hanya dapat mengisi pendapatan untuk unit Anda sendiri.');
            }
        }

        $allowedUnitCode = match ($unit->code) {
            'U1' => ['DOKTER'],
            'U2' => ['BEAUTICIAN', 'INFUS'],
            'U3' => ['FRONT_OFFICE'],
            'U4' => ['ONLINE'],
            default => [],
        };

        if (empty($allowedUnitCode)) {
            return back()->with('error', "Unit {$unit->code} tidak memiliki modul entri pendapatan bulanan.");
        }

        DB::transaction(function () use ($validated, $period, $unit, $allowedUnitCode, $user) {
            $savedEntries = [];

            foreach ($validated['entries'] as $item) {
                $sourceCodeStr = strtoupper($item['source_code']);

                if (! in_array($sourceCodeStr, $allowedUnitCode, true)) {
                    abort(403, "Kode sumber {$sourceCodeStr} tidak diizinkan untuk unit {$unit->code}.");
                }

                $month = (int) $item['month'];
                $amountIdr = isset($item['amount_idr']) && $item['amount_idr'] !== '' ? (int) $item['amount_idr'] : 0;

                $entry = KpiRevenueEntry::updateOrCreate(
                    [
                        'period_id' => $period->id,
                        'unit_id' => $unit->id,
                        'source_code' => $sourceCodeStr,
                        'month' => $month,
                    ],
                    [
                        'amount_idr' => $amountIdr,
                        'input_by' => $user->id,
                    ]
                );

                $savedEntries[$sourceCodeStr][] = [
                    'month' => $month,
                    'amount_idr' => $amountIdr,
                ];
            }

            // SINKRONISASI OTOMATIS: Update realisasi indikator pendapatan di unit terkait
            foreach ($allowedUnitCode as $sourceCodeStr) {
                $allEntries = KpiRevenueEntry::where('period_id', $period->id)
                    ->where('unit_id', $unit->id)
                    ->where('source_code', $sourceCodeStr)
                    ->get()
                    ->toArray();

                // Cari target indikator di unit
                $targetIndicator = null;
                if ($unit->code === 'U1') {
                    $targetIndicator = KpiIndicator::where('period_id', $period->id)->where('unit_id', $unit->id)->where('number', 1)->first();
                } elseif ($unit->code === 'U2') {
                    if ($sourceCodeStr === 'BEAUTICIAN') {
                        $targetIndicator = KpiIndicator::where('period_id', $period->id)->where('unit_id', $unit->id)->where('number', 1)->first();
                    } elseif ($sourceCodeStr === 'INFUS') {
                        $targetIndicator = KpiIndicator::where('period_id', $period->id)->where('unit_id', $unit->id)->where('number', 2)->first();
                    }
                } elseif ($unit->code === 'U3') {
                    $targetIndicator = KpiIndicator::where('period_id', $period->id)->where('unit_id', $unit->id)->where('number', 1)->first();
                } elseif ($unit->code === 'U4') {
                    $targetIndicator = KpiIndicator::where('period_id', $period->id)->where('unit_id', $unit->id)->where('number', 1)->first();
                }

                if ($targetIndicator) {
                    for ($q = 1; $q <= 4; $q++) {
                        $agg = $this->aggregator->aggregateRevenueToQuarter($allEntries, $q);
                        $realizationMillion = $agg['amount_million'];

                        // Update or create realisasi unit
                        $realization = KpiRealization::where('indicator_id', $targetIndicator->id)
                            ->where('quarter', $q)
                            ->whereNull('employee_user_id')
                            ->first();

                        if ($realization) {
                            if ($realization->status !== RealizationStatus::TERVERIFIKASI) {
                                $realization->update([
                                    'value' => $realizationMillion,
                                    'input_by' => $user->id,
                                ]);
                            }
                        } else {
                            KpiRealization::create([
                                'indicator_id' => $targetIndicator->id,
                                'employee_user_id' => null,
                                'quarter' => $q,
                                'value' => $realizationMillion,
                                'status' => RealizationStatus::DRAFT,
                                'input_by' => $user->id,
                            ]);
                        }
                    }
                }
            }

            KpiActivityLog::create([
                'user_id' => $user->id,
                'action' => 'save_revenue_entries',
                'subject_type' => KpiUnit::class,
                'subject_id' => $unit->id,
                'before' => [],
                'after' => ['unit_code' => $unit->code, 'count' => count($validated['entries'])],
                'ip' => request()->ip(),
            ]);
        });

        return back()->with('success', 'Entri pendapatan bulanan berhasil disimpan dan disinkronkan otomatis ke indikator KPI unit.');
    }
}
