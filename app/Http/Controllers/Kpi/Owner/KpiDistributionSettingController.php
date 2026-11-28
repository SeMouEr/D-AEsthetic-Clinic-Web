<?php

namespace App\Http\Controllers\Kpi\Owner;

use App\Enums\Kpi\PeriodStatus;
use App\Enums\Kpi\Qualification;
use App\Http\Controllers\Controller;
use App\Models\Kpi\KpiActivityLog;
use App\Models\Kpi\KpiBeauticianFactor;
use App\Models\Kpi\KpiDistributionShare;
use App\Models\Kpi\KpiEmployeeProfile;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiUnit;
use App\Services\Kpi\TargetResolver;
use App\Support\KpiFormatHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KpiDistributionSettingController extends Controller
{
    public function __construct(
        protected TargetResolver $targetResolver
    ) {}

    public function index(Request $request): View
    {
        $periods = KpiPeriod::orderByDesc('year')->get();
        $selectedPeriodId = $request->query('period_id');
        $period = $selectedPeriodId
            ? $periods->firstWhere('id', (int) $selectedPeriodId)
            : ($periods->firstWhere('status', PeriodStatus::BERJALAN) ?? $periods->first());

        $distributionGroups = [];
        $beauticianFactors = collect();
        $hasPerawatBidan = false;

        if ($period) {
            // Group shares by clinic indicator
            $shares = KpiDistributionShare::with(['clinicIndicator.targets', 'unitIndicator.unit', 'unitIndicator.targets'])
                ->where('period_id', $period->id)
                ->get()
                ->groupBy('clinic_indicator_id');

            foreach ($shares as $clinicId => $groupShares) {
                $clinicInd = $groupShares->first()->clinicIndicator;
                $hasPercentageAllocation = $groupShares->contains(
                    fn (KpiDistributionShare $s) => $s->share_percent !== null || (bool) $s->is_remainder
                );
                if (! $hasPercentageAllocation) {
                    continue;
                }

                $totalPercent = (float) $groupShares->sum('share_percent');

                // Simulation check using quarter 1 target of clinic indicator
                $q1Target = (float) ($clinicInd->targets->firstWhere('quarter', 1)?->value ?? 0);
                $shareArray = [];
                foreach ($groupShares as $s) {
                    $shareArray[$s->id] = [
                        'share_percent' => (float) $s->share_percent,
                        'is_remainder' => (bool) $s->is_remainder,
                    ];
                }
                $allocated = $this->targetResolver->resolveDistribution($q1Target, $shareArray, ! str_contains(strtolower($clinicInd->uom), '%'));
                $sumAllocated = array_sum($allocated);
                $matchesClinic = abs($sumAllocated - $q1Target) < 0.0001 || ($q1Target == 0 && $totalPercent > 0.999);

                $distributionGroups[] = [
                    'clinic_indicator' => $clinicInd,
                    'shares' => $groupShares,
                    'total_percent' => round($totalPercent, 4),
                    'is_valid' => abs($totalPercent - 1.0) < 0.0001,
                    'matches_clinic' => $matchesClinic,
                    'q1_target' => $q1Target,
                    'allocated_q1' => $allocated,
                ];
            }

            // Beautician factors
            $beauticianFactors = KpiBeauticianFactor::where('period_id', $period->id)->get();

            // Check if active Beautician unit has any Perawat/Bidan staff
            $beauticianUnit = KpiUnit::where('code', 'U2')->first();
            if ($beauticianUnit) {
                $hasPerawatBidan = KpiEmployeeProfile::where('unit_id', $beauticianUnit->id)
                    ->where('is_active', true)
                    ->whereIn('qualification', Qualification::medicalValues())
                    ->whereHas('user', fn ($q) => $q->where('status', 'active'))
                    ->exists();
            }

            // Active Mutual Fill pairs (U3 FO <-> U4 Marketing)
            $u3Unit = KpiUnit::where('code', 'U3')->first();
            $u4Unit = KpiUnit::where('code', 'U4')->first();
            $mutualFillPairs = [];
            if ($u3Unit && $u4Unit) {
                $u3Inds = KpiIndicator::where('period_id', $period->id)
                    ->where('unit_id', $u3Unit->id)
                    ->whereNotNull('mutual_group')
                    ->get()
                    ->keyBy('mutual_group');
                $u4Inds = KpiIndicator::where('period_id', $period->id)
                    ->where('unit_id', $u4Unit->id)
                    ->whereNotNull('mutual_group')
                    ->get()
                    ->keyBy('mutual_group');

                foreach ($u3Inds as $group => $foInd) {
                    $mktInd = $u4Inds->get($group);
                    if (! $mktInd) {
                        continue;
                    }
                    $clinicNum = $foInd->supports_clinic_numbers[0] ?? ($mktInd->supports_clinic_numbers[0] ?? null);
                    $mutualFillPairs[] = [
                        'group' => $group,
                        'clinic_number' => $clinicNum,
                        'fo_number' => $foInd->number,
                        'fo_name' => $foInd->name,
                        'mkt_number' => $mktInd->number,
                        'mkt_name' => $mktInd->name,
                    ];
                }
            }
        }

        return view('pages.kpi.kelola.distribusi', [
            'periods' => $periods,
            'selectedPeriod' => $period,
            'distributionGroups' => $distributionGroups,
            'beauticianFactors' => $beauticianFactors,
            'hasPerawatBidan' => $hasPerawatBidan,
            'mutualFillPairs' => $mutualFillPairs ?? [],
        ]);
    }

    public function updateShares(Request $request, KpiPeriod $period): RedirectResponse
    {
        if ($period->isLocked()) {
            return back()->with('error', 'Periode terkunci/ditetapkan dan tidak dapat diubah.');
        }

        if ($request->boolean('_human_scale') && is_array($request->input('shares'))) {
            $shares = $request->input('shares', []);
            foreach ($shares as $idx => $item) {
                if (array_key_exists('share_percent', $item)) {
                    $shares[$idx]['share_percent'] = KpiFormatHelper::toInternalIndicatorValue($item['share_percent'], '%');
                }
            }
            $request->merge(['shares' => $shares]);
        }

        $validated = $request->validate([
            'shares' => ['required', 'array'],
            'shares.*.id' => ['required', 'exists:kpi_distribution_shares,id'],
            'shares.*.share_percent' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'shares.*.is_remainder' => ['sometimes', 'boolean'],
        ]);

        $before = KpiDistributionShare::where('period_id', $period->id)->get()->toArray();

        DB::transaction(function () use ($validated, $period, $before, $request) {
            foreach ($validated['shares'] as $item) {
                $isRemainder = (bool) ($item['is_remainder'] ?? false);
                KpiDistributionShare::where('id', $item['id'])
                    ->where('period_id', $period->id)
                    ->update([
                        'share_percent' => $item['share_percent'] ?? ($isRemainder ? null : 0),
                        'is_remainder' => $isRemainder,
                    ]);
            }

            $this->targetResolver->syncPeriodTargets($period);

            KpiActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'update_distribution_shares',
                'subject_type' => KpiPeriod::class,
                'subject_id' => $period->id,
                'before' => $before,
                'after' => $validated['shares'],
                'ip' => $request->ip(),
            ]);
        });

        return back()->with('success', 'Persentase distribusi target klinik berhasil diperbarui.');
    }

    public function updateBeauticianFactors(Request $request, KpiPeriod $period): RedirectResponse
    {
        if ($period->isLocked()) {
            return back()->with('error', 'Periode terkunci/ditetapkan dan tidak dapat diubah.');
        }

        if ($request->boolean('_human_scale') && is_array($request->input('factors'))) {
            $factors = $request->input('factors', []);
            foreach ($factors as $idx => $item) {
                if (array_key_exists('treatment_factor', $item)) {
                    $factors[$idx]['treatment_factor'] = KpiFormatHelper::toInternalIndicatorValue($item['treatment_factor'], '%');
                }
                if (array_key_exists('infus_weight', $item)) {
                    $factors[$idx]['infus_weight'] = KpiFormatHelper::toInternalIndicatorValue($item['infus_weight'], '%');
                }
            }
            $request->merge(['factors' => $factors]);
        }

        $validated = $request->validate([
            'factors' => ['required', 'array'],
            'factors.*.id' => ['required', 'exists:kpi_beautician_factors,id'],
            'factors.*.treatment_factor' => ['required', 'numeric', 'min:0', 'max:2'],
            'factors.*.infus_weight' => ['required', 'numeric', 'min:0', 'max:2'],
        ]);

        $before = KpiBeauticianFactor::where('period_id', $period->id)->get()->toArray();

        DB::transaction(function () use ($validated, $period, $before, $request) {
            foreach ($validated['factors'] as $item) {
                KpiBeauticianFactor::where('id', $item['id'])
                    ->where('period_id', $period->id)
                    ->update([
                        'treatment_factor' => $item['treatment_factor'],
                        'infus_weight' => $item['infus_weight'],
                    ]);
            }

            $this->targetResolver->syncPeriodTargets($period);

            KpiActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'update_beautician_factors',
                'subject_type' => KpiPeriod::class,
                'subject_id' => $period->id,
                'before' => $before,
                'after' => $validated['factors'],
                'ip' => $request->ip(),
            ]);
        });

        return back()->with('success', 'Faktor pembagian target Beautician berhasil disimpan.');
    }
}
