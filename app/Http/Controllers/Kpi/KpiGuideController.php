<?php

namespace App\Http\Controllers\Kpi;

use App\Http\Controllers\Controller;
use App\Models\Kpi\KpiPeriod;
use App\Services\Kpi\KpiPeriodLifecycleService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KpiGuideController extends Controller
{
    public function __construct(
        protected KpiPeriodLifecycleService $lifecycleService
    ) {}

    /**
     * Tampilkan halaman Panduan Lengkap Penggunaan Modul KPI untuk Owner dan Karyawan.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $isOwner = $user->isOwner();
        $profile = $user->kpiProfile;
        $unit = $profile?->unit;
        $periods = KpiPeriod::orderByDesc('year')->get();
        $period = $this->lifecycleService->resolvePeriod(null, $periods);
        $activeQuarter = $period?->active_quarter ?? 1;

        return view('pages.kpi.panduan', [
            'user' => $user,
            'isOwner' => $isOwner,
            'profile' => $profile,
            'unit' => $unit,
            'period' => $period,
            'activeQuarter' => $activeQuarter,
        ]);
    }
}
