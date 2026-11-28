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
use App\Models\Kpi\KpiUnit;
use App\Models\User;
use App\Services\Kpi\KpiScoringService;
use App\Support\KpiFormatHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KpiVerificationController extends Controller
{
    public function __construct(
        protected KpiScoringService $scoringService
    ) {}

    /**
     * Tampilkan antrean verifikasi realisasi (Khusus Owner).
     */
    public function index(Request $request): View
    {
        $periods = KpiPeriod::orderByDesc('year')->get();
        $selectedPeriodId = $request->query('period_id');
        $period = $selectedPeriodId
            ? $periods->firstWhere('id', (int) $selectedPeriodId)
            : ($periods->firstWhere('status', PeriodStatus::BERJALAN) ?? $periods->first());

        $quarter = (int) $request->query('quarter', $period?->active_quarter ?? 1);

        // Ambil semua realisasi berstatus DIAJUKAN untuk periode & triwulan ini
        $pendingRealizations = collect();
        $groupedQueues = collect();

        if ($period) {
            $pendingRealizations = KpiRealization::with(['indicator.unit', 'employee.kpiProfile', 'inputter'])
                ->whereHas('indicator', fn ($q) => $q->where('period_id', $period->id))
                ->where('quarter', $quarter)
                ->where('status', RealizationStatus::DIAJUKAN)
                ->orderBy('indicator_id')
                ->get();

            // Kelompokkan berdasarkan unit / individu
            foreach ($pendingRealizations as $realization) {
                $indicator = $realization->indicator;
                $groupKey = '';
                $groupTitle = '';
                $groupSubtitle = '';

                if ($indicator->scope === IndicatorScope::INDIVIDUAL && $realization->employee) {
                    $groupKey = 'ind_'.$realization->employee->id;
                    $qual = $realization->employee->kpiProfile?->qualification;
                    $groupTitle = $realization->employee->name;
                    $groupSubtitle = 'Lembar Individu Beautician • '.($qual?->label() ?? 'Non-medis');
                } else {
                    $unit = $indicator->unit;
                    $groupKey = 'unit_'.($unit?->id ?? 'clinic');
                    $groupTitle = $unit ? "{$unit->name} ({$unit->code})" : 'Klinik';
                    $groupSubtitle = 'Lembar Unit Kerja • '.($unit?->head_title ?? 'Kepala Unit');
                }

                if (! $groupedQueues->has($groupKey)) {
                    $groupedQueues->put($groupKey, [
                        'key' => $groupKey,
                        'title' => $groupTitle,
                        'subtitle' => $groupSubtitle,
                        'unit_id' => $indicator->unit_id,
                        'employee_user_id' => $realization->employee_user_id,
                        'items' => collect(),
                    ]);
                }

                $group = $groupedQueues->get($groupKey);
                $group['items']->push($realization);
                $groupedQueues->put($groupKey, $group);
            }
        }

        // Ambil unit dan user untuk dropdown direct-input
        $units = KpiUnit::where('is_active', true)->orderBy('sort')->get();
        $indicators = $period
            ? KpiIndicator::where('period_id', $period->id)->where('is_active', true)->orderBy('number')->get()
            : collect();

        return view('pages.kpi.kelola.verifikasi', [
            'periods' => $periods,
            'selectedPeriod' => $period,
            'activeQuarter' => $quarter,
            'pendingRealizations' => $pendingRealizations,
            'groupedQueues' => $groupedQueues,
            'units' => $units,
            'indicators' => $indicators,
            'user' => $request->user(),
        ]);
    }

    /**
     * Setujui sebuah realisasi (Status -> TERVERIFIKASI).
     */
    public function approve(Request $request, KpiRealization $realization): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isOwner(), 403, 'Hanya Owner yang dapat memverifikasi realisasi.');

        $before = $realization->toArray();

        $realization->update([
            'status' => RealizationStatus::TERVERIFIKASI,
            'verified_by' => $user->id,
            'verified_at' => now(),
            'reject_reason' => null,
        ]);

        KpiActivityLog::create([
            'user_id' => $user->id,
            'action' => 'verify_approve',
            'subject_type' => KpiRealization::class,
            'subject_id' => $realization->id,
            'before' => $before,
            'after' => $realization->fresh()->toArray(),
            'ip' => $request->ip(),
        ]);

        return back()->with('success', "Realisasi #{$realization->indicator->number} ({$realization->indicator->name}) berhasil disetujui.");
    }

    /**
     * Tolak sebuah realisasi (Status -> DITOLAK, Alasan Wajib).
     */
    public function reject(Request $request, KpiRealization $realization): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isOwner(), 403, 'Hanya Owner yang dapat menolak realisasi.');

        $validated = $request->validate([
            'reject_reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'reject_reason.required' => 'Alasan penolakan wajib diisi agar staf dapat memperbaikinya.',
            'reject_reason.min' => 'Alasan penolakan minimal 3 karakter.',
        ]);

        $before = $realization->toArray();

        $realization->update([
            'status' => RealizationStatus::DITOLAK,
            'reject_reason' => $validated['reject_reason'],
            'verified_by' => $user->id,
            'verified_at' => now(),
        ]);

        KpiActivityLog::create([
            'user_id' => $user->id,
            'action' => 'verify_reject',
            'subject_type' => KpiRealization::class,
            'subject_id' => $realization->id,
            'before' => $before,
            'after' => $realization->fresh()->toArray(),
            'ip' => $request->ip(),
        ]);

        return back()->with('success', "Realisasi #{$realization->indicator->number} ditolak. Notifikasi perbaikan telah dikirim ke staf.");
    }

    /**
     * Koreksi sebuah realisasi (Ubah nilai dengan catatan, langsung TERVERIFIKASI).
     */
    public function correct(Request $request, KpiRealization $realization): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isOwner(), 403, 'Hanya Owner yang dapat mengoreksi realisasi.');

        if ($request->boolean('_human_scale')) {
            $realization->loadMissing('indicator');
            $request->merge([
                'value' => KpiFormatHelper::toInternalIndicatorValue(
                    $request->input('value'),
                    $realization->indicator?->uom
                ),
            ]);
        }

        $validated = $request->validate([
            'value' => ['required', 'numeric', 'min:0'],
            'notes' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'value.required' => 'Nilai hasil koreksi wajib diisi.',
            'notes.required' => 'Catatan koreksi wajib dicantumkan sebagai pertanggungjawaban owner.',
        ]);

        $before = $realization->toArray();

        $realization->update([
            'value' => (float) $validated['value'],
            'status' => RealizationStatus::TERVERIFIKASI,
            'notes' => $validated['notes'],
            'verified_by' => $user->id,
            'verified_at' => now(),
            'reject_reason' => null,
        ]);

        KpiActivityLog::create([
            'user_id' => $user->id,
            'action' => 'verify_correct',
            'subject_type' => KpiRealization::class,
            'subject_id' => $realization->id,
            'before' => $before,
            'after' => $realization->fresh()->toArray(),
            'ip' => $request->ip(),
        ]);

        return back()->with('success', "Realisasi #{$realization->indicator->number} berhasil dikoreksi dan diverifikasi.");
    }

    /**
     * Setujui seluruh realisasi dalam satu kelompok lembar (Bulk Approve).
     */
    public function bulkApprove(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isOwner(), 403, 'Hanya Owner yang dapat menyetujui massal.');

        $validated = $request->validate([
            'period_id' => ['required', 'exists:kpi_periods,id'],
            'quarter' => ['required', 'integer', 'min:1', 'max:4'],
            'unit_id' => ['nullable', 'exists:kpi_units,id'],
            'employee_user_id' => ['nullable', 'exists:users,id'],
        ]);

        $query = KpiRealization::whereHas('indicator', fn ($q) => $q->where('period_id', $validated['period_id']))
            ->where('quarter', $validated['quarter'])
            ->where('status', RealizationStatus::DIAJUKAN);

        if (! empty($validated['employee_user_id'])) {
            $query->where('employee_user_id', $validated['employee_user_id']);
        } elseif (! empty($validated['unit_id'])) {
            $query->whereHas('indicator', fn ($q) => $q->where('unit_id', $validated['unit_id']));
            $query->whereNull('employee_user_id');
        }

        $items = $query->get();
        if ($items->isEmpty()) {
            return back()->with('info', 'Tidak ada realisasi berstatus diajukan pada lembar ini.');
        }

        DB::transaction(function () use ($items, $user, $request) {
            foreach ($items as $item) {
                $before = $item->toArray();
                $item->update([
                    'status' => RealizationStatus::TERVERIFIKASI,
                    'verified_by' => $user->id,
                    'verified_at' => now(),
                    'reject_reason' => null,
                ]);

                KpiActivityLog::create([
                    'user_id' => $user->id,
                    'action' => 'bulk_verify_approve',
                    'subject_type' => KpiRealization::class,
                    'subject_id' => $item->id,
                    'before' => $before,
                    'after' => $item->fresh()->toArray(),
                    'ip' => $request->ip(),
                ]);
            }
        });

        return back()->with('success', "Sebanyak {$items->count()} indikator dalam lembar ini berhasil disetujui.");
    }

    /**
     * Owner menginput / mengubah realisasi secara langsung (Status -> TERVERIFIKASI).
     */
    public function directInput(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isOwner(), 403, 'Hanya Owner yang dapat melakukan input langsung terverifikasi.');

        if ($request->boolean('_human_scale') && $request->filled('indicator_id')) {
            $indForScale = KpiIndicator::find($request->input('indicator_id'));
            $request->merge([
                'value' => KpiFormatHelper::toInternalIndicatorValue(
                    $request->input('value'),
                    $indForScale?->uom
                ),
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
            'employee_user_id' => ['nullable', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:500'],
            'evidence_url' => ['nullable', 'string', 'max:2000', 'url:http,https'],
        ], [
            'evidence_url.url' => 'Format link bukti tidak valid. Gunakan link website yang diawali http:// atau https://.',
        ]);

        $indicator = KpiIndicator::findOrFail($validated['indicator_id']);
        $employeeUserId = ! empty($validated['employee_user_id']) ? (int) $validated['employee_user_id'] : null;

        $existing = KpiRealization::where('indicator_id', $indicator->id)
            ->where('quarter', $validated['quarter'])
            ->where(function ($q) use ($employeeUserId) {
                if ($employeeUserId) {
                    $q->where('employee_user_id', $employeeUserId);
                } else {
                    $q->whereNull('employee_user_id');
                }
            })
            ->first();

        $before = $existing ? $existing->toArray() : null;

        $realization = KpiRealization::updateOrCreate(
            [
                'indicator_id' => $indicator->id,
                'quarter' => $validated['quarter'],
                'employee_user_id' => $employeeUserId,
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
            'action' => 'owner_direct_input',
            'subject_type' => KpiRealization::class,
            'subject_id' => $realization->id,
            'before' => $before,
            'after' => $realization->fresh()->toArray(),
            'ip' => $request->ip(),
        ]);

        return back()->with('success', "Realisasi #{$indicator->number} berhasil disimpan dan langsung berstatus terverifikasi.");
    }
}
