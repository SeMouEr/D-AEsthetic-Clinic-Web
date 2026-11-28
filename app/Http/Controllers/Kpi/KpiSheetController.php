<?php

namespace App\Http\Controllers\Kpi;

use App\Enums\Kpi\IndicatorScope;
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
use App\Models\User;
use App\Services\Kpi\KpiClinicDataSuggestionService;
use App\Services\Kpi\KpiScoringService;
use App\Services\Kpi\RealizationAggregator;
use App\Support\KpiFormatHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KpiSheetController extends Controller
{
    public function __construct(
        protected KpiScoringService $scoringService,
        protected RealizationAggregator $aggregator,
        protected KpiClinicDataSuggestionService $suggestionService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $isOwner = $user->isOwner();

        // 1. Ambil Periode Aktif
        $periods = KpiPeriod::orderByDesc('year')->get();
        $selectedPeriodId = $request->query('period_id');
        $period = $selectedPeriodId
            ? $periods->firstWhere('id', (int) $selectedPeriodId)
            : ($periods->firstWhere('status', PeriodStatus::BERJALAN) ?? $periods->first());

        $activeQuarter = $period?->active_quarter ?? 1;

        // 2. Tentukan Subjek Lembar & Otorisasi
        $targetUser = $user;
        $profile = $user->kpiProfile;
        $unit = $profile?->unit;

        if ($isOwner) {
            // Owner dapat melihat lembar unit atau karyawan tertentu
            $requestedUnitId = $request->query('unit_id');
            $requestedEmployeeId = $request->query('employee_id');

            if ($requestedEmployeeId) {
                $targetUser = User::with('kpiProfile.unit')->find($requestedEmployeeId);
                $profile = $targetUser?->kpiProfile;
                $unit = $profile?->unit;
            } elseif ($requestedUnitId) {
                $unit = KpiUnit::find($requestedUnitId);
                $profile = null;
                $targetUser = null;
            } else {
                $unit = KpiUnit::orderBy('sort')->first();
            }
        } else {
            // Karyawan: cek apakah akun karyawan valid
            abort_unless($user->isKaryawan(), 403, 'Akses khusus untuk karyawan KPI.');
            abort_if(! $profile || ! $unit, 403, 'Profil unit karyawan KPI belum dikonfigurasi. Hubungi owner.');
        }

        $isBeauticianIndividual = ($unit && $unit->code === 'U2' && $targetUser && $profile);
        $userQual = $profile?->qualification?->indicatorScope();

        // 3. Ambil Indikator Lembar
        $indicators = collect();
        $realizations = collect();
        $sheetScore = null;

        if ($period && $unit) {
            $query = KpiIndicator::with('targets')
                ->where('period_id', $period->id)
                ->where('is_active', true);

            if ($isBeauticianIndividual) {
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

            // 4. Ambil Realisasi (TW 1 s.d. 4)
            $realQuery = KpiRealization::whereIn('indicator_id', $indicators->pluck('id'));
            if ($isBeauticianIndividual) {
                $realQuery->where('employee_user_id', $targetUser->id);
            } else {
                $realQuery->whereNull('employee_user_id');
            }

            $realizations = $realQuery->get()->groupBy('indicator_id');

            // Agregasi otomatis U2 Beautician -> Lembar Unit U2 (Q1..Q4) bila ada isian individu
            if (! $isBeauticianIndividual && $unit->code === 'U2') {
                $u2ResolvedByQ = $this->scoringService->resolveUnitU2RealizationsForQuarters(
                    periodId: $period->id,
                    quarters: [1, 2, 3, 4],
                    u2UnitIndicators: $indicators,
                    existingUnitRealizationsByQuarter: null,
                    onlyVerified: false
                );

                foreach ($indicators as $ind) {
                    $col = $realizations->get($ind->id, collect());
                    foreach ([1, 2, 3, 4] as $q) {
                        $aggInfo = $u2ResolvedByQ[$q][$ind->id] ?? null;
                        if ($aggInfo && $aggInfo['is_auto_from_individuals'] && $aggInfo['value'] !== null) {
                            $col = $col->reject(fn ($item) => (int) $item->quarter === $q);
                            $virtual = new KpiRealization([
                                'indicator_id' => $ind->id,
                                'quarter' => $q,
                                'value' => $aggInfo['value'],
                                'status' => RealizationStatus::TERVERIFIKASI,
                            ]);
                            $col->push($virtual);
                        }
                    }
                    $realizations->put($ind->id, $col);
                }
            }

            // 5. Hitung Skor Live untuk Triwulan Dinilai
            if (! $isBeauticianIndividual) {
                $unitEval = $this->scoringService->evaluateAllUnits($period, $activeQuarter);
                $sheetScore = $unitEval['unitScores'][$unit->code] ?? null;
            }

            if ($sheetScore === null) {
                $rawIndicators = [];
                foreach ($indicators as $ind) {
                    $t = $ind->targets->firstWhere('quarter', $activeQuarter);
                    $indReals = $realizations->get($ind->id, collect());
                    $r = $indReals->firstWhere('quarter', $activeQuarter);

                    $rawIndicators[] = [
                        'id' => $ind->id,
                        'number' => $ind->number,
                        'name' => $ind->name,
                        'target' => $t && $t->value !== null ? (float) $t->value : null,
                        'realization' => $r && $r->value !== null ? (float) $r->value : null,
                        'direction' => $ind->direction,
                        'weight' => (float) $ind->weight,
                    ];
                }

                $sheetTitle = $isBeauticianIndividual
                    ? "Lembar Individu: {$targetUser->name}"
                    : "Lembar Unit: {$unit->name}";

                $sheetScore = $this->scoringService->scoreSheet(
                    sheetKey: $isBeauticianIndividual ? "ind_{$targetUser->id}" : "unit_{$unit->id}",
                    sheetTitle: $sheetTitle,
                    rawIndicators: $rawIndicators
                );
            }
        }

        $allUnits = $isOwner ? KpiUnit::where('is_active', true)->orderBy('sort')->get() : collect();
        $beauticianEmployees = $isOwner
            ? User::where('role', 'karyawan')
                ->whereHas('kpiProfile', fn ($q) => $q->where('is_active', true)->whereHas('unit', fn ($uq) => $uq->where('code', 'U2')))
                ->with('kpiProfile.unit')
                ->orderBy('name')
                ->get()
            : collect();

        $allowedSources = [];
        $revenueEntries = collect();
        if ($period && $unit && ! $isBeauticianIndividual) {
            $allowedSources = match ($unit->code) {
                'U1' => [SourceCode::DOKTER],
                'U2' => [SourceCode::BEAUTICIAN, SourceCode::INFUS],
                'U3' => [SourceCode::FRONT_OFFICE],
                'U4' => [SourceCode::ONLINE],
                default => [],
            };

            if (! empty($allowedSources)) {
                $revenueEntries = KpiRevenueEntry::where('period_id', $period->id)
                    ->where('unit_id', $unit->id)
                    ->whereIn('source_code', array_map(fn ($s) => $s->value, $allowedSources))
                    ->get();
            }
        }

        $suggestions = ($period && $indicators->isNotEmpty())
            ? $this->suggestionService->forIndicators($period, $activeQuarter, $indicators)
            : [];

        return view('pages.kpi.sheet', [
            'periods' => $periods,
            'selectedPeriod' => $period,
            'activeQuarter' => $activeQuarter,
            'user' => $user,
            'isOwner' => $isOwner,
            'targetUser' => $targetUser,
            'unit' => $unit,
            'profile' => $profile,
            'isBeauticianIndividual' => $isBeauticianIndividual,
            'indicators' => $indicators,
            'realizations' => $realizations,
            'sheetScore' => $sheetScore,
            'allUnits' => $allUnits,
            'beauticianEmployees' => $beauticianEmployees,
            'allowedSources' => $allowedSources,
            'revenueEntries' => $revenueEntries,
            'suggestions' => $suggestions,
        ]);
    }

    public function saveDraft(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isOwner = $user->isOwner();

        if ($request->boolean('_human_scale') && is_array($request->input('realizations'))) {
            $rawRealizations = $request->input('realizations', []);
            $uomMap = KpiIndicator::whereIn('id', array_keys($rawRealizations))->pluck('uom', 'id');
            $normalized = [];
            foreach ($rawRealizations as $indId => $rawVal) {
                $normalized[$indId] = KpiFormatHelper::toInternalIndicatorValue(
                    $rawVal,
                    $uomMap[$indId] ?? null
                );
            }
            $request->merge(['realizations' => $normalized]);
        }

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
            'realizations' => ['required', 'array'],
            'realizations.*' => ['nullable', 'numeric'],
            'notes' => ['nullable', 'array'],
            'notes.*' => ['nullable', 'string', 'max:500'],
            'evidence_urls' => ['nullable', 'array'],
            'evidence_urls.*' => ['nullable', 'string', 'max:2000', 'url:http,https'],
            'target_user_id' => ['nullable', 'exists:users,id'],
            'submit_mode' => ['nullable', 'string', 'in:draft,submit'],
        ], [
            'evidence_urls.*.url' => 'Format link bukti tidak valid. Gunakan link website yang diawali http:// atau https:// (mis. link Google Drive).',
            'evidence_urls.*.max' => 'Link bukti terlalu panjang (maksimal 2.000 karakter).',
        ]);

        $period = KpiPeriod::findOrFail($validated['period_id']);

        if ($period->isLocked()) {
            return back()->with('error', 'Periode terkunci/ditetapkan. Realisasi tidak dapat diubah.');
        }

        $activeQuarter = $period->active_quarter;
        $quarter = (int) $validated['quarter'];

        // Aturan: Hanya boleh mengisi triwulan dinilai dan sebelumnya
        if ($quarter > $activeQuarter && ! $isOwner) {
            return back()->with('error', "Anda hanya dapat mengisi realisasi s.d. Triwulan dinilai (TW {$activeQuarter}).");
        }

        // Tentukan employee_user_id untuk lembar individu
        $employeeUserId = null;
        if (! $isOwner) {
            $profile = $user->kpiProfile;
            if ($profile && $profile->unit?->code === 'U2') {
                $employeeUserId = $user->id;
            }
        } elseif (! empty($validated['target_user_id'])) {
            $employeeUserId = (int) $validated['target_user_id'];
        }

        $submitMode = (string) ($validated['submit_mode'] ?? 'draft');
        $submittedCount = 0;

        DB::transaction(function () use ($validated, $period, $quarter, $employeeUserId, $user, $isOwner, $submitMode, &$submittedCount) {
            $savedIndicatorIds = [];
            $notesInput = $validated['notes'] ?? [];
            $evidenceInput = $validated['evidence_urls'] ?? [];

            foreach ($validated['realizations'] as $indicatorId => $value) {
                $indicator = KpiIndicator::with('unit')->findOrFail($indicatorId);

                // Otorisasi kepemilikan indikator jika role karyawan
                if (! $isOwner) {
                    $profile = $user->kpiProfile;
                    if ($indicator->scope === IndicatorScope::UNIT && $indicator->unit_id !== $profile?->unit_id) {
                        abort(403, 'Akses ditolak: Anda tidak berhak mengubah indikator unit lain.');
                    }
                    if ($indicator->scope === IndicatorScope::INDIVIDUAL && $profile?->unit?->code !== 'U2') {
                        abort(403, 'Akses ditolak: Anda bukan staf unit Beautician.');
                    }
                }

                $savedIndicatorIds[] = $indicator->id;

                // Cari realisasi yang ada
                $existingQuery = KpiRealization::where('indicator_id', $indicator->id)
                    ->where('quarter', $quarter);

                if ($employeeUserId) {
                    $existingQuery->where('employee_user_id', $employeeUserId);
                } else {
                    $existingQuery->whereNull('employee_user_id');
                }

                $existing = $existingQuery->first();

                // Jangan ubah jika sudah terverifikasi atau sudah diajukan (kecuali owner)
                if ($existing && in_array($existing->status, [RealizationStatus::TERVERIFIKASI, RealizationStatus::DIAJUKAN], true) && ! $isOwner) {
                    continue;
                }

                $realizationValue = ($value !== null && $value !== '') ? (float) $value : null;

                // Pertahankan angka sinkronisasi dari menu Pendapatan Bulanan jika sudah pernah diinput
                if ($employeeUserId === null && $indicator->isAutoSyncedUnitRevenue()) {
                    $sourceCode = $indicator->autoSyncedSourceCode();
                    $revenueEntries = $sourceCode
                        ? KpiRevenueEntry::where('period_id', $period->id)
                            ->where('unit_id', $indicator->unit_id)
                            ->where('source_code', $sourceCode)
                            ->get()
                        : collect();

                    if ($revenueEntries->isNotEmpty()) {
                        $agg = $this->aggregator->aggregateRevenueToQuarter($revenueEntries->toArray(), $quarter);
                        $realizationValue = $agg['amount_million'];
                    }
                }

                $hasNoteUpdate = array_key_exists($indicatorId, $notesInput);
                $hasEvidenceUpdate = array_key_exists($indicatorId, $evidenceInput);

                if ($existing) {
                    $payload = [
                        'value' => $realizationValue,
                        'input_by' => $user->id,
                        // Jika sebelumnya ditolak, setelah diedit kembali ke draft
                        'status' => $existing->status === RealizationStatus::DITOLAK ? RealizationStatus::DRAFT : $existing->status,
                    ];
                    if ($hasNoteUpdate) {
                        $payload['notes'] = $notesInput[$indicatorId];
                    }
                    if ($hasEvidenceUpdate) {
                        $payload['evidence_url'] = $evidenceInput[$indicatorId] ?: null;
                    }
                    $existing->update($payload);
                } else {
                    KpiRealization::create([
                        'indicator_id' => $indicator->id,
                        'employee_user_id' => $employeeUserId,
                        'quarter' => $quarter,
                        'value' => $realizationValue,
                        'notes' => $hasNoteUpdate ? $notesInput[$indicatorId] : null,
                        'evidence_url' => $hasEvidenceUpdate ? ($evidenceInput[$indicatorId] ?: null) : null,
                        'status' => RealizationStatus::DRAFT,
                        'input_by' => $user->id,
                    ]);
                }
            }

            KpiActivityLog::create([
                'user_id' => $user->id,
                'action' => 'save_draft_realizations',
                'subject_type' => KpiPeriod::class,
                'subject_id' => $validated['period_id'],
                'before' => [],
                'after' => ['quarter' => $quarter, 'entries_count' => count($validated['realizations'])],
                'ip' => request()->ip(),
            ]);

            if ($submitMode === 'submit' && ! empty($savedIndicatorIds)) {
                if (! $isOwner) {
                    $submitQuery = KpiRealization::whereIn('indicator_id', $savedIndicatorIds)
                        ->where('quarter', $quarter)
                        ->whereNotNull('value')
                        ->whereIn('status', [RealizationStatus::DRAFT, RealizationStatus::DITOLAK]);

                    if ($employeeUserId) {
                        $submitQuery->where('employee_user_id', $employeeUserId);
                    } else {
                        $submitQuery->whereNull('employee_user_id');
                    }

                    $submittedCount = $submitQuery->count();
                    if ($submittedCount > 0) {
                        $submitQuery->update([
                            'status' => RealizationStatus::DIAJUKAN,
                            'submitted_at' => now(),
                        ]);

                        KpiActivityLog::create([
                            'user_id' => $user->id,
                            'action' => 'submit_realizations',
                            'subject_type' => KpiPeriod::class,
                            'subject_id' => $period->id,
                            'before' => ['status' => 'draft/ditolak'],
                            'after' => ['status' => RealizationStatus::DIAJUKAN->value, 'quarter' => $quarter, 'count' => $submittedCount],
                            'ip' => request()->ip(),
                        ]);
                    }
                } else {
                    $verifyQuery = KpiRealization::whereIn('indicator_id', $savedIndicatorIds)
                        ->where('quarter', $quarter)
                        ->whereNotNull('value');

                    if ($employeeUserId) {
                        $verifyQuery->where('employee_user_id', $employeeUserId);
                    } else {
                        $verifyQuery->whereNull('employee_user_id');
                    }

                    $submittedCount = $verifyQuery->count();
                    if ($submittedCount > 0) {
                        $verifyQuery->update([
                            'status' => RealizationStatus::TERVERIFIKASI,
                            'verified_by' => $user->id,
                            'verified_at' => now(),
                            'reject_reason' => null,
                        ]);
                    }
                }
            }
        });

        if ($submitMode === 'submit') {
            if ($submittedCount === 0) {
                return back()->with('warning', "Draf tersimpan, namun belum ada angka realisasi baru yang siap diajukan pada Triwulan {$quarter}.");
            }

            if ($isOwner) {
                return back()->with('success', "Sebanyak {$submittedCount} indikator Triwulan {$quarter} berhasil disimpan dan langsung diverifikasi.");
            }

            return back()->with('success', "Simpan & Kirim berhasil: {$submittedCount} indikator Triwulan {$quarter} telah diajukan ke Owner untuk verifikasi.");
        }

        return back()->with('success', "Draf realisasi Triwulan {$quarter} berhasil disimpan.");
    }

    public function submitAll(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isOwner = $user->isOwner();

        $validated = $request->validate([
            'period_id' => ['required', 'exists:kpi_periods,id'],
            'quarter' => ['required', 'integer', 'min:1', 'max:4'],
            'target_user_id' => ['nullable', 'exists:users,id'],
        ]);

        $period = KpiPeriod::findOrFail($validated['period_id']);

        if ($period->isLocked()) {
            return back()->with('error', 'Periode terkunci/ditetapkan. Tidak dapat mengajukan lembar.');
        }

        $quarter = (int) $validated['quarter'];
        $employeeUserId = null;

        if (! $isOwner) {
            $profile = $user->kpiProfile;
            if ($profile && $profile->unit?->code === 'U2') {
                $employeeUserId = $user->id;
            }
        } elseif (! empty($validated['target_user_id'])) {
            $employeeUserId = (int) $validated['target_user_id'];
        }

        // Ambil semua indikator lembar terkait
        $profile = $user->kpiProfile;
        $unit = $profile?->unit;

        $indQuery = KpiIndicator::where('period_id', $period->id)->where('is_active', true);
        if ($employeeUserId) {
            $indQuery->where('scope', IndicatorScope::INDIVIDUAL);
        } elseif ($unit) {
            $indQuery->where('scope', IndicatorScope::UNIT)->where('unit_id', $unit->id);
        }

        $indicatorIds = $indQuery->pluck('id');

        $query = KpiRealization::whereIn('indicator_id', $indicatorIds)
            ->where('quarter', $quarter)
            ->whereIn('status', [RealizationStatus::DRAFT, RealizationStatus::DITOLAK]);

        if ($employeeUserId) {
            $query->where('employee_user_id', $employeeUserId);
        } else {
            $query->whereNull('employee_user_id');
        }

        $count = $query->count();

        if ($count === 0) {
            return back()->with('warning', "Tidak ada realisasi draf yang perlu diajukan pada Triwulan {$quarter}.");
        }

        $query->update([
            'status' => RealizationStatus::DIAJUKAN,
            'submitted_at' => now(),
        ]);

        KpiActivityLog::create([
            'user_id' => $user->id,
            'action' => 'submit_realizations',
            'subject_type' => KpiPeriod::class,
            'subject_id' => $period->id,
            'before' => ['status' => 'draft/ditolak'],
            'after' => ['status' => RealizationStatus::DIAJUKAN->value, 'quarter' => $quarter, 'count' => $count],
            'ip' => $request->ip(),
        ]);

        return back()->with('success', "Sebanyak {$count} indikator realisasi Triwulan {$quarter} berhasil diajukan ke owner untuk verifikasi.");
    }
}
