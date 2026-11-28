<?php

namespace App\Http\Controllers\Kpi\Owner;

use App\Enums\Kpi\PeriodStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kpi\Owner\PeriodSettingRequest;
use App\Http\Requests\Kpi\Owner\PeriodUnlockRequest;
use App\Models\Kpi\KpiActivityLog;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiPeriodParameter;
use App\Services\Kpi\KpiPeriodLifecycleService;
use App\Services\Kpi\KpiSheetWeightService;
use App\Services\Kpi\TargetResolver;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KpiPeriodSettingController extends Controller
{
    public function __construct(
        protected TargetResolver $targetResolver,
        protected KpiSheetWeightService $weightService,
        protected KpiPeriodLifecycleService $lifecycleService
    ) {}

    public function index(Request $request): View
    {
        $periods = KpiPeriod::orderByDesc('year')->get();

        $selectedPeriodId = $request->query('period_id');
        $period = $this->lifecycleService->resolvePeriod(
            $selectedPeriodId !== null ? (int) $selectedPeriodId : null,
            $periods
        );

        $parameters = [];
        $derivedTargets = [];
        $sheetsWeight = [];
        $allSheetsValid = false;
        $invalidSheets = [];
        $selectedHasIndicators = false;
        $selectedHasOperationalData = false;

        if ($period) {
            $rawParams = KpiPeriodParameter::where('period_id', $period->id)->pluck('value', 'key')->toArray();
            $parameters = $rawParams;
            $derivedTargets = $this->targetResolver->calculateDerivedTargets($rawParams);
            $sheetsWeight = $this->weightService->getSheetsWeightSummary($period);
            $allSheetsValid = $this->weightService->areAllSheetsValid($period);
            $invalidSheets = $this->weightService->getInvalidSheets($period);
            $selectedHasIndicators = $period->indicators()->exists();
            $selectedHasOperationalData = $this->lifecycleService->hasOperationalData($period);
        }

        return view('pages.kpi.kelola.periode', [
            'periods' => $periods,
            'selectedPeriod' => $period,
            'parameters' => $parameters,
            'derivedTargets' => $derivedTargets,
            'sheetsWeight' => $sheetsWeight,
            'allSheetsValid' => $allSheetsValid,
            'invalidSheets' => $invalidSheets,
            'selectedHasIndicators' => $selectedHasIndicators,
            'selectedHasOperationalData' => $selectedHasOperationalData,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2020', 'max:2100', 'unique:kpi_periods,year'],
            'label' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:draft,berjalan'],
            'source_period_id' => ['nullable', 'exists:kpi_periods,id'],
        ], [
            'year.unique' => 'Periode KPI untuk tahun tersebut sudah terdaftar dalam sistem.',
            'year.min' => 'Tahun periode minimal 2020.',
            'year.max' => 'Tahun periode maksimal 2100.',
        ]);

        $sourcePeriod = ! empty($validated['source_period_id'])
            ? KpiPeriod::findOrFail((int) $validated['source_period_id'])
            : null;

        $newPeriod = $this->lifecycleService->createPeriod(
            attributes: [
                'year' => (int) $validated['year'],
                'label' => $validated['label'] ?? null,
                'status' => $validated['status'] ?? PeriodStatus::BERJALAN->value,
            ],
            sourcePeriod: $sourcePeriod,
            actorId: auth()->id(),
            ip: $request->ip(),
        );

        $sourceNote = $sourcePeriod ? " beserta struktur indikator & reward dari Tahun {$sourcePeriod->year}" : '';

        return redirect()
            ->route('kpi.kelola.periode', ['period_id' => $newPeriod->id])
            ->with('success', "Periode KPI Tahun {$newPeriod->year} berhasil dibuat{$sourceNote}.");
    }

    public function activate(Request $request, KpiPeriod $period): RedirectResponse
    {
        if ($period->isLocked()) {
            return back()->with('error', 'Periode yang sudah ditetapkan/dikunci tidak dapat diaktifkan langsung tanpa membuka kunci terlebih dahulu.');
        }

        if ($period->status === PeriodStatus::BERJALAN) {
            return back()->with('info', "Periode {$period->year} sudah berstatus Berjalan / Aktif.");
        }

        $before = ['status' => $period->status->value];
        $period->update(['status' => PeriodStatus::BERJALAN]);

        KpiActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'activate_period',
            'subject_type' => KpiPeriod::class,
            'subject_id' => $period->id,
            'before' => $before,
            'after' => ['status' => PeriodStatus::BERJALAN->value],
            'ip' => $request->ip(),
        ]);

        return back()->with('success', "Periode {$period->year} berhasil diaktifkan sebagai periode berjalan.");
    }

    public function update(PeriodSettingRequest $request, KpiPeriod $period): RedirectResponse
    {
        if ($period->isLocked()) {
            return back()->with('error', 'Periode terkunci/ditetapkan dan tidak dapat diubah.');
        }

        $validated = $request->validated();
        $activeQuarter = $validated['active_quarter'] ?? null;
        unset($validated['active_quarter']);

        $before = KpiPeriodParameter::where('period_id', $period->id)->pluck('value', 'key')->toArray();

        DB::transaction(function () use ($period, $validated, $activeQuarter, $before, $request) {
            foreach ($validated as $key => $val) {
                KpiPeriodParameter::updateOrCreate(
                    ['period_id' => $period->id, 'key' => $key],
                    ['value' => $val]
                );
            }

            if ($activeQuarter) {
                $period->update(['active_quarter' => $activeQuarter]);
            }

            $this->targetResolver->syncPeriodTargets($period);

            KpiActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'update_period_parameters',
                'subject_type' => KpiPeriod::class,
                'subject_id' => $period->id,
                'before' => $before,
                'after' => $validated,
                'ip' => $request->ip(),
            ]);
        });

        return back()->with('success', 'Parameter asumsi periode berhasil diperbarui.');
    }

    public function updateQuarter(Request $request, KpiPeriod $period): RedirectResponse
    {
        $validated = $request->validate([
            'quarter' => ['required', 'integer', 'min:1', 'max:4'],
        ]);

        $oldQuarter = $period->active_quarter;
        $period->update(['active_quarter' => $validated['quarter']]);

        KpiActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'change_active_quarter',
            'subject_type' => KpiPeriod::class,
            'subject_id' => $period->id,
            'before' => ['active_quarter' => $oldQuarter],
            'after' => ['active_quarter' => $validated['quarter']],
            'ip' => $request->ip(),
        ]);

        return back()->with('success', "Triwulan dinilai berhasil diubah menjadi TW {$validated['quarter']}.");
    }

    public function lock(Request $request, KpiPeriod $period): RedirectResponse
    {
        if ($period->isLocked()) {
            return back()->with('info', 'Periode sudah dalam status terkunci/ditetapkan.');
        }

        if (! $this->weightService->areAllSheetsValid($period)) {
            $invalid = $this->weightService->getInvalidSheets($period);
            $names = array_map(fn ($s) => "{$s['name']} (".($s['total_weight'] * 100).'%)', $invalid);
            $msg = 'Periode TIDAK DAPAT ditetapkan karena total bobot belum 100% pada: '.implode(', ', $names);

            return back()->with('error', $msg);
        }

        $before = ['status' => $period->status->value];
        $period->update([
            'status' => PeriodStatus::DITETAPKAN,
            'locked_at' => now(),
            'set_at' => now(),
            'set_by' => auth()->id(),
        ]);

        KpiActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'lock_period',
            'subject_type' => KpiPeriod::class,
            'subject_id' => $period->id,
            'before' => $before,
            'after' => ['status' => PeriodStatus::DITETAPKAN->value, 'set_at' => now()->toDateTimeString()],
            'ip' => $request->ip(),
        ]);

        return back()->with('success', "Periode {$period->year} berhasil ditetapkan dan dikunci.");
    }

    public function unlock(PeriodUnlockRequest $request, KpiPeriod $period): RedirectResponse
    {
        if (! $period->isLocked()) {
            return back()->with('info', 'Periode belum dikunci.');
        }

        $reason = $request->validated('reason');
        $before = ['status' => $period->status->value, 'locked_at' => $period->locked_at?->toDateTimeString()];

        $period->update([
            'status' => PeriodStatus::BERJALAN,
            'locked_at' => null,
        ]);

        KpiActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'unlock_period',
            'subject_type' => KpiPeriod::class,
            'subject_id' => $period->id,
            'before' => $before,
            'after' => ['status' => PeriodStatus::BERJALAN->value, 'reason' => $reason],
            'ip' => $request->ip(),
        ]);

        return back()->with('success', "Periode {$period->year} berhasil dibuka kembali. Alasan tercatat di log aktivitas.");
    }

    public function copyPrevious(Request $request, KpiPeriod $period): RedirectResponse
    {
        $validated = $request->validate([
            'from_period_id' => ['required', 'exists:kpi_periods,id'],
            'replace_existing' => ['sometimes', 'boolean'],
        ]);

        $sourcePeriod = KpiPeriod::findOrFail((int) $validated['from_period_id']);

        try {
            $summary = $this->lifecycleService->copyFromPeriod(
                sourcePeriod: $sourcePeriod,
                targetPeriod: $period,
                replaceExisting: $request->boolean('replace_existing'),
                actorId: auth()->id(),
                ip: $request->ip(),
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Berhasil menyalin {$summary['indicators_count']} indikator, distribusi, asumsi, dan master posisi reward dari Periode {$sourcePeriod->year}.");
    }
}
