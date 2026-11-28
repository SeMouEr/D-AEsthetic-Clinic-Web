<?php

namespace App\Http\Controllers\Kpi\Owner;

use App\Enums\Kpi\PeriodStatus;
use App\Http\Controllers\Controller;
use App\Models\Kpi\KpiActivityLog;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiRewardOverride;
use App\Models\Kpi\KpiRewardParameter;
use App\Models\Kpi\KpiRewardPosition;
use App\Models\Kpi\KpiUnit;
use App\Models\User;
use App\Services\Kpi\KpiRewardCalculationService;
use App\Services\Kpi\KpiScoringService;
use App\Services\Kpi\RealizationAggregator;
use App\Support\KpiFormatHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KpiOwnerRewardController extends Controller
{
    public function __construct(
        protected KpiScoringService $scoringService,
        protected RealizationAggregator $aggregator,
        protected KpiRewardCalculationService $rewardCalculationService
    ) {}

    /**
     * Halaman Pengelolaan & Simulasi Reward Triwulanan (Khusus Owner).
     */
    public function index(Request $request): View
    {
        $periods = KpiPeriod::orderByDesc('year')->get();
        $selectedPeriodId = $request->query('period_id');
        $period = $selectedPeriodId
            ? $periods->firstWhere('id', (int) $selectedPeriodId)
            : ($periods->firstWhere('status', PeriodStatus::BERJALAN) ?? $periods->first());

        $quarter = (int) $request->query('quarter', $period?->active_quarter ?? 1);
        $isFinal = ($period && $period->status === PeriodStatus::DITETAPKAN);

        $rewardParams = null;
        $rewardPositions = collect();
        $overrides = collect();
        $calculation = null;
        $totalAllowanceIdr = 0;
        $totalBonusIdr = 0;
        $totalRewardIdr = 0;
        $totalRewardPercentageOfRevenue = 0.0;
        $revenueTargetQ = 0.0;
        $revenueRealizationQ = 0.0;

        if ($period) {
            $data = $this->rewardCalculationService->calculateForPeriodAndQuarter($period, $quarter);

            $rewardParams = $data['rewardParams'];
            $rewardPositions = $data['rewardPositions'];
            $overrides = $data['overrides'];
            $revenueTargetQ = $data['revenueTargetQ'];
            $revenueRealizationQ = $data['revenueRealizationQ'];
            $calculation = $data['calculation'];
            $totalAllowanceIdr = $data['totalAllowanceIdr'];
            $totalBonusIdr = $data['totalBonusIdr'];
            $totalRewardIdr = $data['totalRewardIdr'];
            $totalRewardPercentageOfRevenue = $data['totalRewardPercentageOfRevenue'];
        }

        // Ambil daftar karyawan dan unit untuk dropdown modal override
        $allStaff = User::where('role', User::ROLE_KARYAWAN)->where('status', 'active')->orderBy('name')->get();
        $allUnits = KpiUnit::where('is_active', true)->orderBy('sort')->get();

        return view('pages.kpi.kelola.reward', [
            'periods' => $periods,
            'selectedPeriod' => $period,
            'activeQuarter' => $quarter,
            'isFinal' => $isFinal,
            'rewardParams' => $rewardParams,
            'rewardPositions' => $rewardPositions,
            'overrides' => $overrides,
            'revenueTargetQ' => $revenueTargetQ,
            'revenueRealizationQ' => $revenueRealizationQ,
            'calculation' => $calculation,
            'totalAllowanceIdr' => $totalAllowanceIdr,
            'totalBonusIdr' => $totalBonusIdr,
            'totalRewardIdr' => $totalRewardIdr,
            'totalRewardPercentageOfRevenue' => $totalRewardPercentageOfRevenue,
            'allStaff' => $allStaff,
            'allUnits' => $allUnits,
            'user' => $request->user(),
        ]);
    }

    /**
     * Update Parameter Reward Periode.
     */
    public function updateParameters(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isOwner(), 403, 'Hanya Owner yang dapat mengubah parameter reward.');

        if ($request->boolean('_human_scale')) {
            foreach (['bonus_percent_revenue', 'bonus_percent_excess', 'min_unit_score', 'partial_share'] as $pctField) {
                if ($request->has($pctField)) {
                    $request->merge([
                        $pctField => KpiFormatHelper::toInternalIndicatorValue($request->input($pctField), '%'),
                    ]);
                }
            }
        }

        $validated = $request->validate([
            'period_id' => ['required', 'exists:kpi_periods,id'],
            'bonus_percent_revenue' => ['required', 'numeric', 'min:0', 'max:1'],
            'bonus_percent_excess' => ['required', 'numeric', 'min:0', 'max:1'],
            'min_unit_score' => ['required', 'numeric', 'min:0', 'max:2'],
            'partial_share' => ['required', 'numeric', 'min:0', 'max:1'],
        ]);

        $period = KpiPeriod::findOrFail($validated['period_id']);
        if ($period->isLocked()) {
            return back()->with('error', 'Periode terkunci/ditetapkan. Parameter tidak dapat diubah.');
        }

        $param = KpiRewardParameter::firstOrCreate(['period_id' => $period->id]);
        $before = $param->toArray();

        $param->update([
            'bonus_percent_revenue' => (float) $validated['bonus_percent_revenue'],
            'bonus_percent_excess' => (float) $validated['bonus_percent_excess'],
            'min_unit_score' => (float) $validated['min_unit_score'],
            'partial_share' => (float) $validated['partial_share'],
        ]);

        KpiActivityLog::create([
            'user_id' => $user->id,
            'action' => 'update_reward_parameters',
            'subject_type' => KpiRewardParameter::class,
            'subject_id' => $param->id,
            'before' => $before,
            'after' => $param->fresh()->toArray(),
            'ip' => $request->ip(),
        ]);

        return back()->with('success', 'Parameter reward tim berhasil diperbarui.');
    }

    /**
     * Update Plafon Tunjangan & Poin Bonus Jabatan.
     */
    public function updatePositions(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isOwner(), 403, 'Hanya Owner yang dapat mengubah plafon posisi reward.');

        $rawPositions = $request->input('positions', []);
        if (is_array($rawPositions)) {
            foreach ($rawPositions as $k => $p) {
                if (isset($p['allowance_cap_idr'])) {
                    $rawPositions[$k]['allowance_cap_idr'] = str_replace(['.', ',', ' '], '', (string) $p['allowance_cap_idr']);
                }
            }
            $request->merge(['positions' => $rawPositions]);
        }

        $validated = $request->validate([
            'period_id' => ['required', 'exists:kpi_periods,id'],
            'positions' => ['required', 'array'],
            'positions.*.id' => ['required', 'exists:kpi_reward_positions,id'],
            'positions.*.allowance_cap_idr' => ['required', 'integer', 'min:0', 'max:50000000'],
            'positions.*.bonus_points' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $period = KpiPeriod::findOrFail($validated['period_id']);
        if ($period->isLocked()) {
            return back()->with('error', 'Periode terkunci/ditetapkan. Posisi reward tidak dapat diubah.');
        }

        DB::transaction(function () use ($validated, $period, $user, $request) {
            foreach ($validated['positions'] as $item) {
                $pos = KpiRewardPosition::where('period_id', $period->id)->findOrFail($item['id']);
                $before = $pos->toArray();

                $pos->update([
                    'allowance_cap_idr' => (int) $item['allowance_cap_idr'],
                    'bonus_points' => (float) $item['bonus_points'],
                ]);

                KpiActivityLog::create([
                    'user_id' => $user->id,
                    'action' => 'update_reward_position',
                    'subject_type' => KpiRewardPosition::class,
                    'subject_id' => $pos->id,
                    'before' => $before,
                    'after' => $pos->fresh()->toArray(),
                    'ip' => $request->ip(),
                ]);
            }
        });

        return back()->with('success', 'Plafon tunjangan dan poin bonus posisi berhasil diperbarui.');
    }

    /**
     * Simpan Override Owner (KTD Infus atau Hangus Bonus Tim).
     */
    public function storeOverride(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isOwner(), 403, 'Hanya Owner yang dapat melakukan override reward.');

        $validated = $request->validate([
            'period_id' => ['required', 'exists:kpi_periods,id'],
            'quarter' => ['required', 'integer', 'min:1', 'max:4'],
            'type' => ['required', 'string', 'in:ktd_infus,forfeit_team_bonus'],
            'employee_user_id' => ['nullable', 'exists:users,id'],
            'unit_id' => ['nullable', 'exists:kpi_units,id'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'reason.required' => 'Alasan penetapan override wajib dicantumkan.',
        ]);

        if (empty($validated['employee_user_id']) && empty($validated['unit_id'])) {
            return back()->with('error', 'Pilih minimal satu karyawan atau unit kerja untuk override.');
        }

        $override = KpiRewardOverride::create([
            'period_id' => $validated['period_id'],
            'quarter' => $validated['quarter'],
            'type' => $validated['type'],
            'employee_user_id' => ! empty($validated['employee_user_id']) ? $validated['employee_user_id'] : null,
            'unit_id' => ! empty($validated['unit_id']) ? $validated['unit_id'] : null,
            'reason' => $validated['reason'],
            'set_by' => $user->id,
        ]);

        KpiActivityLog::create([
            'user_id' => $user->id,
            'action' => 'store_reward_override',
            'subject_type' => KpiRewardOverride::class,
            'subject_id' => $override->id,
            'before' => null,
            'after' => $override->toArray(),
            'ip' => $request->ip(),
        ]);

        return back()->with('success', 'Catatan override reward berhasil disimpan dan diterapkan pada perhitungan.');
    }

    /**
     * Hapus Override Owner.
     */
    public function destroyOverride(Request $request, KpiRewardOverride $override): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isOwner(), 403, 'Hanya Owner yang dapat membatalkan override reward.');

        $before = $override->toArray();
        $override->delete();

        KpiActivityLog::create([
            'user_id' => $user->id,
            'action' => 'destroy_reward_override',
            'subject_type' => KpiRewardOverride::class,
            'subject_id' => $before['id'],
            'before' => $before,
            'after' => null,
            'ip' => $request->ip(),
        ]);

        return back()->with('success', 'Override reward berhasil dibatalkan.');
    }
}
