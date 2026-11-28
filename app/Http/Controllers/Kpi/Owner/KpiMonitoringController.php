<?php

namespace App\Http\Controllers\Kpi\Owner;

use App\Enums\Kpi\IndicatorScope;
use App\Enums\Kpi\PeriodStatus;
use App\Enums\Kpi\RealizationStatus;
use App\Http\Controllers\Controller;
use App\Models\Kpi\KpiActivityLog;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiRealization;
use App\Services\Kpi\KpiClinicDataSuggestionService;
use App\Services\Kpi\KpiScoringService;
use App\Services\Kpi\RealizationAggregator;
use App\Support\KpiFormatHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KpiMonitoringController extends Controller
{
    public function __construct(
        protected KpiScoringService $scoringService,
        protected RealizationAggregator $aggregator,
        protected KpiClinicDataSuggestionService $suggestionService
    ) {}

    /**
     * Halaman Monitoring Capaian KPI Klinik (28 Indikator) - Khusus Owner.
     */
    public function index(Request $request): View
    {
        $periods = KpiPeriod::orderByDesc('year')->get();
        $selectedPeriodId = $request->query('period_id');
        $period = $selectedPeriodId
            ? $periods->firstWhere('id', (int) $selectedPeriodId)
            : ($periods->firstWhere('status', PeriodStatus::BERJALAN) ?? $periods->first());

        $quarter = (int) $request->query('quarter', $period?->active_quarter ?? 1);

        $clinicRows = collect();
        $sheetScoreOfficial = null;
        $sheetScoreTentative = null;
        $suggestions = [];

        if ($period) {
            $monitoringData = $this->scoringService->resolveClinicMonitoringData($period, $quarter);
            $clinicRows = $monitoringData['clinicRows'];
            $sheetScoreOfficial = $monitoringData['sheetScoreOfficial'];
            $sheetScoreTentative = $monitoringData['sheetScoreTentative'];
            $suggestions = $this->suggestionService->forIndicators($period, $quarter, $monitoringData['clinicIndicators']);
        }

        return view('pages.kpi.kelola.monitoring', [
            'periods' => $periods,
            'selectedPeriod' => $period,
            'activeQuarter' => $quarter,
            'clinicRows' => $clinicRows,
            'sheetScoreOfficial' => $sheetScoreOfficial,
            'sheetScoreTentative' => $sheetScoreTentative,
            'suggestions' => $suggestions,
            'user' => $request->user(),
        ]);
    }

    /**
     * Input / Update Realisasi Indikator Klinik oleh Owner.
     */
    public function directInput(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isOwner(), 403, 'Hanya Owner yang dapat mengisi realisasi monitoring klinik.');

        if ($request->boolean('_human_scale') && $request->filled('indicator_id')) {
            $indForScale = KpiIndicator::find($request->input('indicator_id'));
            $request->merge([
                'value' => KpiFormatHelper::toInternalIndicatorValue($request->input('value'), $indForScale?->uom),
            ]);
        }

        if ($request->filled('evidence_url')) {
            $request->merge([
                'evidence_url' => KpiFormatHelper::normalizeEvidenceUrl((string) $request->input('evidence_url')),
            ]);
        }

        $validated = $request->validate([
            'indicator_id' => ['required', 'exists:kpi_indicators,id'],
            'quarter' => ['required', 'integer', 'min:1', 'max:4'],
            'value' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
            'evidence_url' => ['nullable', 'string', 'max:2000', 'url:http,https'],
        ], [
            'evidence_url.url' => 'Format link bukti tidak valid. Gunakan link website yang diawali http:// atau https://.',
        ]);

        $indicator = KpiIndicator::findOrFail($validated['indicator_id']);
        abort_unless($indicator->scope === IndicatorScope::CLINIC, 422, 'Hanya indikator level klinik yang dapat diisi melalui menu ini.');

        if ($indicator->is_summable_to_clinic) {
            return back()->with('error', "Indikator #{$indicator->number} terhitung otomatis dari unit dan tidak dapat diubah manual.");
        }

        $existing = KpiRealization::where('indicator_id', $indicator->id)
            ->where('quarter', $validated['quarter'])
            ->whereNull('employee_user_id')
            ->first();

        $before = $existing ? $existing->toArray() : null;

        $realization = KpiRealization::updateOrCreate(
            [
                'indicator_id' => $indicator->id,
                'quarter' => $validated['quarter'],
                'employee_user_id' => null,
            ],
            [
                'value' => (float) $validated['value'],
                'status' => RealizationStatus::TERVERIFIKASI,
                'input_by' => $user->id,
                'verified_by' => $user->id,
                'verified_at' => now(),
                'notes' => $validated['notes'] ?? 'Input langsung oleh Owner Klinik.',
                'evidence_url' => array_key_exists('evidence_url', $validated)
                    ? ($validated['evidence_url'] ?: null)
                    : $existing?->evidence_url,
                'reject_reason' => null,
            ]
        );

        KpiActivityLog::create([
            'user_id' => $user->id,
            'action' => 'owner_clinic_direct_input',
            'subject_type' => KpiRealization::class,
            'subject_id' => $realization->id,
            'before' => $before,
            'after' => $realization->fresh()->toArray(),
            'ip' => $request->ip(),
        ]);

        return back()->with('success', "Realisasi #{$indicator->number} ({$indicator->name}) untuk TW {$validated['quarter']} berhasil disimpan.");
    }

    /**
     * Batch Input / Update seluruh indikator manual Klinik sekaligus tanpa modal satu per satu.
     */
    public function batchDirectInput(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isOwner(), 403, 'Hanya Owner yang dapat mengisi realisasi monitoring klinik.');

        if (is_array($request->input('evidence_urls'))) {
            $normalizedUrls = [];
            foreach ($request->input('evidence_urls', []) as $indId => $rawUrl) {
                $normalizedUrls[$indId] = KpiFormatHelper::normalizeEvidenceUrl(
                    $rawUrl !== null ? (string) $rawUrl : null
                );
            }
            $request->merge(['evidence_urls' => $normalizedUrls]);
        }

        $validated = $request->validate([
            'period_id' => ['required', 'exists:kpi_periods,id'],
            'quarter' => ['required', 'integer', 'min:1', 'max:4'],
            'values' => ['required', 'array'],
            'notes' => ['nullable', 'array'],
            'notes.*' => ['nullable', 'string', 'max:500'],
            'evidence_urls' => ['nullable', 'array'],
            'evidence_urls.*' => ['nullable', 'string', 'max:2000', 'url:http,https'],
        ], [
            'evidence_urls.*.url' => 'Format link bukti tidak valid. Gunakan link website yang diawali http:// atau https://.',
        ]);

        $period = KpiPeriod::findOrFail($validated['period_id']);
        if ($period->isLocked()) {
            return back()->with('error', 'Periode terkunci/ditetapkan. Realisasi klinik tidak dapat diubah.');
        }

        $quarter = (int) $validated['quarter'];
        $isHumanScale = $request->boolean('_human_scale');
        $rawValues = $validated['values'];
        $notesMap = $validated['notes'] ?? [];
        $evidenceMap = $validated['evidence_urls'] ?? [];

        $clinicIndicators = KpiIndicator::where('period_id', $period->id)
            ->where('scope', IndicatorScope::CLINIC)
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $savedCount = 0;

        DB::transaction(function () use ($rawValues, $notesMap, $evidenceMap, $clinicIndicators, $quarter, $isHumanScale, $user, $period, $request, &$savedCount) {
            foreach ($rawValues as $indId => $rawVal) {
                $indicator = $clinicIndicators->get((int) $indId);
                if (! $indicator || $indicator->is_summable_to_clinic) {
                    continue;
                }

                if ($rawVal === null || trim((string) $rawVal) === '') {
                    continue;
                }

                $internalVal = $isHumanScale
                    ? KpiFormatHelper::toInternalIndicatorValue($rawVal, $indicator->uom)
                    : (is_numeric($rawVal) ? (float) $rawVal : null);

                if ($internalVal === null || $internalVal < 0) {
                    continue;
                }

                $note = array_key_exists($indId, $notesMap) && trim((string) $notesMap[$indId]) !== ''
                    ? trim((string) $notesMap[$indId])
                    : null;

                $existing = KpiRealization::where('indicator_id', $indicator->id)
                    ->where('quarter', $quarter)
                    ->whereNull('employee_user_id')
                    ->first();

                $evidenceUrl = array_key_exists($indId, $evidenceMap)
                    ? ($evidenceMap[$indId] ?: null)
                    : $existing?->evidence_url;

                KpiRealization::updateOrCreate(
                    [
                        'indicator_id' => $indicator->id,
                        'quarter' => $quarter,
                        'employee_user_id' => null,
                    ],
                    [
                        'value' => $internalVal,
                        'status' => RealizationStatus::TERVERIFIKASI,
                        'input_by' => $user->id,
                        'verified_by' => $user->id,
                        'verified_at' => now(),
                        'notes' => $note ?? ($existing?->notes ?? 'Input langsung oleh Owner Klinik.'),
                        'evidence_url' => $evidenceUrl,
                        'reject_reason' => null,
                    ]
                );

                $savedCount++;
            }

            if ($savedCount > 0) {
                KpiActivityLog::create([
                    'user_id' => $user->id,
                    'action' => 'owner_clinic_batch_input',
                    'subject_type' => KpiPeriod::class,
                    'subject_id' => $period->id,
                    'before' => null,
                    'after' => ['quarter' => $quarter, 'saved_count' => $savedCount],
                    'ip' => $request->ip(),
                ]);
            }
        });

        if ($savedCount === 0) {
            return back()->with('warning', 'Belum ada angka indikator klinik baru yang diisi untuk disimpan.');
        }

        return back()->with('success', "Berhasil menyimpan {$savedCount} indikator klinik untuk Triwulan {$quarter}.");
    }
}
