<?php

namespace App\Http\Controllers\Kpi;

use App\Enums\Kpi\IndicatorScope;
use App\Enums\Kpi\PeriodStatus;
use App\Enums\Kpi\Qualification;
use App\Enums\Kpi\RealizationStatus;
use App\Http\Controllers\Controller;
use App\Models\Kpi\KpiEmployeeProfile;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiRealization;
use App\Models\Kpi\KpiSetting;
use App\Models\Kpi\KpiUnit;
use App\Models\User;
use App\Services\Kpi\KpiRewardCalculationService;
use App\Services\Kpi\KpiScoringService;
use App\Services\Kpi\RealizationAggregator;
use App\Services\Pdf\PdfDocumentService;
use App\Services\Pdf\PdfOptions;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class KpiPrintController extends Controller
{
    public function __construct(
        protected KpiScoringService $scoringService,
        protected KpiRewardCalculationService $rewardCalculationService,
        protected RealizationAggregator $aggregator,
        protected PdfDocumentService $pdfService
    ) {}

    /**
     * Helper untuk menghasilkan respon PDF biner atau tampilan HTML terpusat via PdfDocumentService.
     */
    protected function outputDocument(
        string $view,
        array $data,
        string $filename,
        Request $request,
        string $orientation = 'landscape',
        ?string $watermark = null
    ): Response {
        $options = new PdfOptions(
            filename: $filename,
            paper: 'a4',
            orientation: $orientation,
            mode: 'stream',
            watermark: $watermark,
            showPageNumbers: true,
            defaultFont: 'DejaVu Sans',
        );

        return $this->pdfService->render($view, $data, $options, $request);
    }

    /**
     * Resolusi periode dan triwulan dari request.
     */
    protected function resolvePeriodAndQuarter(Request $request): array
    {
        $periods = KpiPeriod::orderByDesc('year')->get();
        $selectedPeriodId = $request->query('period_id');
        $period = $selectedPeriodId
            ? $periods->firstWhere('id', (int) $selectedPeriodId)
            : ($periods->firstWhere('status', PeriodStatus::BERJALAN) ?? $periods->first());

        $quarter = (int) $request->query('quarter', $period?->active_quarter ?? 1);
        $isLocked = ($period && $period->status === PeriodStatus::DITETAPKAN);

        return [$period, $quarter, $isLocked];
    }

    /**
     * 1. Cetak / PDF Lembar KPI Unit (U1..U6).
     */
    public function unitSheet(Request $request, KpiUnit $unit): Response
    {
        $user = $request->user();

        // Otorisasi: Owner boleh cetak semua; Karyawan hanya boleh cetak unit miliknya
        if (! $user->isOwner()) {
            abort_unless($user->isKaryawan(), 403, 'Akses khusus untuk pengguna modul KPI.');
            $profile = $user->kpiProfile;
            abort_if(! $profile || $profile->unit_id !== $unit->id, 403, 'Akses ditolak: Anda tidak berhak mencetak lembar unit lain.');
        }

        [$period, $quarter, $isLocked] = $this->resolvePeriodAndQuarter($request);
        abort_unless($period, 404, 'Periode KPI tidak ditemukan.');

        // Ambil Indikator Unit
        $indicators = KpiIndicator::with('targets')
            ->where('period_id', $period->id)
            ->where('scope', IndicatorScope::UNIT)
            ->where('unit_id', $unit->id)
            ->where('is_active', true)
            ->orderBy('number')
            ->get();

        // Ambil Realisasi
        $realizations = KpiRealization::whereIn('indicator_id', $indicators->pluck('id'))
            ->whereNull('employee_user_id')
            ->get()
            ->groupBy('indicator_id');

        // Hitung Skor Lembar (termasuk agregasi U2 Beautician -> Unit & Mutual Fill U3 <-> U4)
        if ($unit->code === 'U2') {
            $u2ResolvedByQ = $this->scoringService->resolveUnitU2RealizationsForQuarters(
                periodId: $period->id,
                quarters: [$quarter],
                u2UnitIndicators: $indicators,
                existingUnitRealizationsByQuarter: null,
                onlyVerified: false
            );

            foreach ($indicators as $ind) {
                $aggInfo = $u2ResolvedByQ[$quarter][$ind->id] ?? null;
                if ($aggInfo && $aggInfo['is_auto_from_individuals'] && $aggInfo['value'] !== null) {
                    $col = $realizations->get($ind->id, collect())->reject(fn ($item) => (int) $item->quarter === $quarter);
                    $col->push(new KpiRealization([
                        'indicator_id' => $ind->id,
                        'quarter' => $quarter,
                        'value' => $aggInfo['value'],
                        'status' => RealizationStatus::TERVERIFIKASI,
                    ]));
                    $realizations->put($ind->id, $col);
                }
            }
        }

        $unitEval = $this->scoringService->evaluateAllUnits($period, $quarter);
        $sheetScore = $unitEval['unitScores'][$unit->code] ?? null;

        if ($sheetScore === null) {
            $rawIndicators = [];
            foreach ($indicators as $ind) {
                $t = $ind->targets->firstWhere('quarter', $quarter)?->value;
                $r = $realizations->get($ind->id, collect())->firstWhere('quarter', $quarter)?->value;

                $rawIndicators[] = [
                    'id' => $ind->id,
                    'number' => $ind->number,
                    'name' => $ind->name,
                    'target' => $t !== null ? (float) $t : null,
                    'realization' => $r !== null ? (float) $r : null,
                    'direction' => $ind->direction,
                    'weight' => (float) $ind->weight,
                ];
            }

            $sheetScore = $this->scoringService->scoreSheet(
                sheetKey: "unit_{$unit->code}",
                sheetTitle: "Lembar Unit: {$unit->name}",
                rawIndicators: $rawIndicators
            );
        }

        // Kepala Unit untuk Penandatangan
        $headProfile = KpiEmployeeProfile::with('user')
            ->where('unit_id', $unit->id)
            ->where('is_unit_head', true)
            ->where('is_active', true)
            ->first();

        $headName = $headProfile?->user?->name ?? '( ................................................. )';
        $headTitle = $unit->head_title ?: 'Kepala Unit Kerja';
        $ownerName = KpiSetting::get('owner_real_name', 'dr. Ummi Hani');
        $brandName = KpiSetting::get('brand_name', "D'Aesthetic Clinic by dr. Eny");
        $city = KpiSetting::get('city', 'Batam');

        $filename = 'kpi-unit-'.Str::slug($unit->name)."-{$period->year}-TW{$quarter}.pdf";

        $data = [
            'brandName' => $brandName,
            'title' => "Lembar KPI {$unit->name}",
            'documentTitle' => 'KEY PERFORMANCE INDICATORS',
            'subtitle' => "Lembar Penilaian Unit Kerja: {$unit->name} ({$unit->code})",
            'period' => $period,
            'quarter' => $quarter,
            'isLocked' => $isLocked,
            'unit' => $unit,
            'duties' => $unit->duties ?? [],
            'indicators' => $indicators,
            'realizations' => $realizations,
            'sheetScore' => $sheetScore,
            'city' => $city,
            'signDate' => $period->locked_at ? Carbon::parse($period->locked_at)->translatedFormat('d F Y') : Carbon::now()->translatedFormat('d F Y'),
            'signLeftTitle' => $headTitle,
            'signLeftName' => $headName,
            'signLeftSubtitle' => $unit->name,
            'signRightTitle' => 'Dokter Penanggung Jawab Klinik',
            'signRightName' => $ownerName,
            'signRightSubtitle' => $brandName,
        ];

        return $this->outputDocument('pages.kpi.print.sheet', $data, $filename, $request, 'landscape', $isLocked ? null : 'SIMULASI');
    }

    /**
     * 2. Cetak / PDF Lembar KPI Individu Beautician (U2).
     */
    public function individualSheet(Request $request, User $employee): Response
    {
        $user = $request->user();

        // Otorisasi: Owner boleh cetak semua; Karyawan hanya boleh cetak miliknya sendiri
        if (! $user->isOwner()) {
            abort_unless($user->isKaryawan(), 403, 'Akses khusus untuk pengguna modul KPI.');
            abort_if($user->id !== $employee->id, 403, 'Akses ditolak: Anda tidak berhak mencetak lembar karyawan lain.');
        }

        [$period, $quarter, $isLocked] = $this->resolvePeriodAndQuarter($request);
        abort_unless($period, 404, 'Periode KPI tidak ditemukan.');

        $profile = $employee->kpiProfile;
        $unit = $profile?->unit;
        abort_unless($profile && $unit, 404, 'Profil karyawan belum dikonfigurasi.');

        $userQual = $profile->qualification?->indicatorScope() ?? Qualification::NON_MEDIS->indicatorScope();

        // Ambil Indikator Individu sesuai Kualifikasi
        $indicators = KpiIndicator::with('targets')
            ->where('period_id', $period->id)
            ->where('scope', IndicatorScope::INDIVIDUAL)
            ->where('is_active', true)
            ->where(function ($q) use ($userQual) {
                $q->where('qualification_scope', 'all')
                    ->orWhere('qualification_scope', $userQual);
            })
            ->orderBy('number')
            ->get();

        // Ambil Realisasi Individu
        $realizations = KpiRealization::whereIn('indicator_id', $indicators->pluck('id'))
            ->where('employee_user_id', $employee->id)
            ->get()
            ->groupBy('indicator_id');

        // Hitung Skor Lembar
        $rawIndicators = [];
        foreach ($indicators as $ind) {
            $t = $ind->targets->firstWhere('quarter', $quarter)?->value;
            $r = $realizations->get($ind->id, collect())->firstWhere('quarter', $quarter)?->value;

            $rawIndicators[] = [
                'id' => $ind->id,
                'number' => $ind->number,
                'name' => $ind->name,
                'target' => $t !== null ? (float) $t : null,
                'realization' => $r !== null ? (float) $r : null,
                'direction' => $ind->direction,
                'weight' => (float) $ind->weight,
            ];
        }

        $sheetScore = $this->scoringService->scoreSheet(
            sheetKey: "ind_{$employee->id}",
            sheetTitle: "Lembar Individu: {$employee->name}",
            rawIndicators: $rawIndicators
        );

        $ownerName = KpiSetting::get('owner_real_name', 'dr. Ummi Hani');
        $brandName = KpiSetting::get('brand_name', "D'Aesthetic Clinic by dr. Eny");
        $city = KpiSetting::get('city', 'Batam');

        $filename = 'kpi-individu-'.Str::slug($employee->name)."-{$period->year}-TW{$quarter}.pdf";

        $data = [
            'brandName' => $brandName,
            'title' => "Lembar KPI {$employee->name}",
            'documentTitle' => 'KEY PERFORMANCE INDICATORS',
            'subtitle' => "Lembar Evaluasi Individu: {$employee->name} (".($profile->qualification?->label() ?? 'Non-Medis').')',
            'extraMeta' => "Jabatan: {$profile->position}",
            'period' => $period,
            'quarter' => $quarter,
            'isLocked' => $isLocked,
            'unit' => $unit,
            'duties' => $unit->duties ?? [],
            'indicators' => $indicators,
            'realizations' => $realizations,
            'sheetScore' => $sheetScore,
            'city' => $city,
            'signDate' => $period->locked_at ? Carbon::parse($period->locked_at)->translatedFormat('d F Y') : Carbon::now()->translatedFormat('d F Y'),
            'signLeftTitle' => $profile->position ?: 'Beautician & Terapis',
            'signLeftName' => $employee->name,
            'signLeftSubtitle' => $unit->name,
            'signRightTitle' => 'Dokter Penanggung Jawab Klinik',
            'signRightName' => $ownerName,
            'signRightSubtitle' => $brandName,
        ];

        return $this->outputDocument('pages.kpi.print.sheet', $data, $filename, $request, 'landscape', $isLocked ? null : 'SIMULASI');
    }

    /**
     * 3. Shortcut Lembar Saya (Karyawan mendownload lembarnya sendiri).
     */
    public function mySheet(Request $request): Response
    {
        $user = $request->user();

        if ($user->isOwner()) {
            return $this->clinicSheet($request);
        }

        abort_unless($user->isKaryawan(), 403, 'Akses khusus untuk pengguna modul KPI.');
        $profile = $user->kpiProfile;
        $unit = $profile?->unit;
        abort_unless($profile && $unit, 404, 'Profil karyawan belum dikonfigurasi.');

        if ($unit->code === 'U2') {
            return $this->individualSheet($request, $user);
        }

        return $this->unitSheet($request, $unit);
    }

    /**
     * 4. Cetak / PDF Monitoring Capaian Klinik (28 Indikator).
     */
    public function clinicSheet(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->isOwner(), 403, 'Hanya Owner yang dapat mencetak lembar KPI Klinik & Monitoring.');

        [$period, $quarter, $isLocked] = $this->resolvePeriodAndQuarter($request);
        abort_unless($period, 404, 'Periode KPI tidak ditemukan.');

        $monitoring = $this->scoringService->resolveClinicMonitoringData($period, $quarter);
        $clinicIndicators = $monitoring['clinicIndicators'];
        $clinicRows = $monitoring['clinicRows'];
        $tentativeDto = $monitoring['sheetScoreTentative'];
        $evalByNumber = collect($tentativeDto->indicators)->keyBy('number');

        $monitoringItems = [];

        foreach ($clinicRows as $row) {
            $ind = $row->indicator;
            $evalItem = $evalByNumber->get($ind->number);
            $rRecord = $row->realizationRecord;

            $monitoringItems[] = [
                'indicator' => $ind,
                'targets' => [
                    1 => $ind->targets->firstWhere('quarter', 1)?->value,
                    2 => $ind->targets->firstWhere('quarter', 2)?->value,
                    3 => $ind->targets->firstWhere('quarter', 3)?->value,
                    4 => $ind->targets->firstWhere('quarter', 4)?->value,
                ],
                'realization' => $row->realizationQ,
                'achievement' => $evalItem?->achievement !== null ? round($evalItem->achievement * 100, 1) : null,
                'score' => $evalItem?->score ?? 0,
                'status' => $rRecord?->status?->value ?? 'terverifikasi',
                'is_auto_aggregated' => $row->isAutoFromUnit,
            ];
        }

        $clinicAverageScore = $tentativeDto->finalScore;
        $clinicPredicate = $tentativeDto->predicate;

        $ownerName = KpiSetting::get('owner_real_name', 'dr. Ummi Hani');
        $brandName = KpiSetting::get('brand_name', "D'Aesthetic Clinic by dr. Eny");
        $city = KpiSetting::get('city', 'Batam');

        $filename = "kpi-klinik-monitoring-{$period->year}-TW{$quarter}.pdf";

        $data = [
            'brandName' => $brandName,
            'title' => 'Monitoring KPI Klinik',
            'documentTitle' => 'MONITORING KPI KLINIK',
            'subtitle' => 'Pemantauan 28 Indikator Kinerja Level Dokter Penanggung Jawab Klinik',
            'period' => $period,
            'quarter' => $quarter,
            'isLocked' => $isLocked,
            'monitoringItems' => $monitoringItems,
            'clinicAverageScore' => $clinicAverageScore,
            'clinicPredicate' => $clinicPredicate,
            'city' => $city,
            'signDate' => $period->locked_at ? Carbon::parse($period->locked_at)->translatedFormat('d F Y') : Carbon::now()->translatedFormat('d F Y'),
            'signLeftTitle' => 'Dokter Penanggung Jawab Klinik',
            'signLeftName' => $ownerName,
            'signLeftSubtitle' => $brandName,
            'signRightTitle' => 'Pemilik / Direktur Klinik',
            'signRightName' => $ownerName,
            'signRightSubtitle' => $brandName,
        ];

        return $this->outputDocument('pages.kpi.print.monitoring', $data, $filename, $request, 'landscape', $isLocked ? null : 'SIMULASI');
    }

    /**
     * Alias method untuk monitoring sheet.
     */
    public function monitoringSheet(Request $request): Response
    {
        return $this->clinicSheet($request);
    }

    /**
     * 5. Cetak / PDF Rekapitulasi Capaian & Peringkat.
     */
    public function recapSheet(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->isOwner(), 403, 'Hanya Owner yang dapat mencetak lembar Rekapitulasi.');

        [$period, $quarter, $isLocked] = $this->resolvePeriodAndQuarter($request);
        abort_unless($period, 404, 'Periode KPI tidak ditemukan.');

        // 1. Rekap 6 Unit Kerja (Beautician -> U2 agregat + Mutual Fill U3 <-> U4)
        $unitEval = $this->scoringService->evaluateAllUnits($period, $quarter);
        $units = $unitEval['units'];
        $unitRecap = [];
        $unitScoresList = [];

        foreach ($units as $u) {
            $sheetScore = $unitEval['unitScores'][$u->code];
            $unitRecap[] = [
                'code' => $u->code,
                'name' => $u->name,
                'head_title' => $u->head_title ?: 'Kepala Unit',
                'score' => $sheetScore->finalScore,
                'predicate' => $sheetScore->predicate,
            ];
            $unitScoresList[] = $sheetScore->finalScore;
        }

        // Rata-rata 6 Unit (AVERAGE U1:U6)
        $unitAverageScore = count($unitScoresList) > 0 ? (array_sum($unitScoresList) / count($unitScoresList)) : 0;
        $unitAveragePredicate = $this->scoringService->scoreCalculator->determinePredicate($unitAverageScore);

        // 2. Rekap Individu Beautician
        $beauticianUnit = $units->firstWhere('code', 'U2');
        $beauticianRecap = [];

        if ($beauticianUnit) {
            $indIndicators = KpiIndicator::with('targets')
                ->where('period_id', $period->id)
                ->where('scope', IndicatorScope::INDIVIDUAL)
                ->where('is_active', true)
                ->get();

            $indRealizations = KpiRealization::whereIn('indicator_id', $indIndicators->pluck('id'))
                ->where('quarter', $quarter)
                ->whereNotNull('employee_user_id')
                ->get()
                ->groupBy('employee_user_id');

            $beauticians = User::with('kpiProfile')
                ->whereHas('kpiProfile', fn ($q) => $q->where('unit_id', $beauticianUnit->id)->where('is_active', true))
                ->where('status', 'active')
                ->get();

            foreach ($beauticians as $bUser) {
                $qual = $bUser->kpiProfile?->qualification?->indicatorScope() ?? Qualification::NON_MEDIS->indicatorScope();
                $userInds = $indIndicators->filter(fn ($ind) => $ind->qualification_scope === 'all' || $ind->qualification_scope === $qual);
                $userReals = $indRealizations->get($bUser->id, collect())->keyBy('indicator_id');

                $rawB = [];
                foreach ($userInds as $bInd) {
                    $t = $bInd->targets->firstWhere('quarter', $quarter)?->value;
                    $r = $userReals->get($bInd->id)?->value;

                    $rawB[] = [
                        'id' => $bInd->id,
                        'number' => $bInd->number,
                        'name' => $bInd->name,
                        'target' => $t !== null ? (float) $t : null,
                        'realization' => $r !== null ? (float) $r : null,
                        'direction' => $bInd->direction,
                        'weight' => (float) $bInd->weight,
                    ];
                }

                $indScore = $this->scoringService->scoreSheet(
                    sheetKey: "ind_{$bUser->id}",
                    sheetTitle: $bUser->name,
                    rawIndicators: $rawB
                );

                $beauticianRecap[] = [
                    'name' => $bUser->name,
                    'position' => $bUser->kpiProfile?->position ?: 'Beautician',
                    'qualification' => $qual,
                    'score' => $indScore->finalScore,
                    'predicate' => $indScore->predicate,
                ];
            }
        }

        // 3. Skor Lembar Klinik (termasuk agregasi 5 indikator dari unit)
        $clinicMonitoring = $this->scoringService->resolveClinicMonitoringData($period, $quarter);
        $clinicScoreDto = $clinicMonitoring['sheetScoreTentative'];
        $clinicScore = $clinicScoreDto->finalScore;
        $clinicPredicate = $clinicScoreDto->predicate;

        // 4. Susun Peringkat
        $rankings = [];
        foreach ($unitRecap as $u) {
            $rankings[] = [
                'title' => $u['name'],
                'subtitle' => 'Unit Kerja ('.$u['code'].')',
                'score' => $u['score'],
                'predicate' => $u['predicate'],
            ];
        }
        foreach ($beauticianRecap as $b) {
            $rankings[] = [
                'title' => $b['name'],
                'subtitle' => 'Individu Beautician ('.($b['qualification'] === 'perawat_bidan' ? 'Medis' : 'Non-Medis').')',
                'score' => $b['score'],
                'predicate' => $b['predicate'],
            ];
        }
        usort($rankings, fn ($a, $b) => $b['score'] <=> $a['score']);

        $ownerName = KpiSetting::get('owner_real_name', 'dr. Ummi Hani');
        $brandName = KpiSetting::get('brand_name', "D'Aesthetic Clinic by dr. Eny");
        $city = KpiSetting::get('city', 'Batam');

        $filename = "kpi-rekapitulasi-peringkat-{$period->year}-TW{$quarter}.pdf";

        $data = [
            'brandName' => $brandName,
            'title' => 'Rekapitulasi Capaian & Peringkat',
            'documentTitle' => 'REKAPITULASI CAPAIAN & PERINGKAT',
            'subtitle' => 'Kompilasi Skor Capaian Kinerja Unit, Klinik, dan Individu Beautician',
            'period' => $period,
            'quarter' => $quarter,
            'isLocked' => $isLocked,
            'unitRecap' => $unitRecap,
            'unitAverageScore' => $unitAverageScore,
            'unitAveragePredicate' => $unitAveragePredicate,
            'beauticianRecap' => $beauticianRecap,
            'clinicScore' => $clinicScore,
            'clinicPredicate' => $clinicPredicate,
            'rankings' => $rankings,
            'city' => $city,
            'signDate' => $period->locked_at ? Carbon::parse($period->locked_at)->translatedFormat('d F Y') : Carbon::now()->translatedFormat('d F Y'),
            'signLeftTitle' => 'Dokter Penanggung Jawab Klinik',
            'signLeftName' => $ownerName,
            'signLeftSubtitle' => $brandName,
            'signRightTitle' => 'Pemilik / Direktur Klinik',
            'signRightName' => $ownerName,
            'signRightSubtitle' => $brandName,
        ];

        return $this->outputDocument('pages.kpi.print.recap', $data, $filename, $request, 'landscape', $isLocked ? null : 'SIMULASI');
    }

    /**
     * 6. Cetak / PDF Rekapitulasi Reward Tim (Khusus Owner).
     */
    public function rewardSummary(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->isOwner(), 403, 'Hanya Owner yang dapat mencetak lembar Rekapitulasi Reward Tim.');

        [$period, $quarter, $isLocked] = $this->resolvePeriodAndQuarter($request);
        abort_unless($period, 404, 'Periode KPI tidak ditemukan.');

        $rewardData = $this->rewardCalculationService->calculateForPeriodAndQuarter($period, $quarter);

        $ownerName = KpiSetting::get('owner_real_name', 'dr. Ummi Hani');
        $brandName = KpiSetting::get('brand_name', "D'Aesthetic Clinic by dr. Eny");
        $city = KpiSetting::get('city', 'Batam');

        $filename = "kpi-reward-tim-{$period->year}-TW{$quarter}.pdf";

        $data = [
            'brandName' => $brandName,
            'title' => 'Rekapitulasi Reward & Tunjangan Tim',
            'documentTitle' => 'REKAPITULASI REWARD & TUNJANGAN TIM',
            'subtitle' => 'Alokasi Tunjangan Kinerja & Pembagian Bonus Tim Triwulanan',
            'period' => $period,
            'quarter' => $quarter,
            'isLocked' => $isLocked,
            'calculation' => $rewardData['calculation'],
            'revenueTargetQ' => $rewardData['revenueTargetQ'],
            'revenueRealizationQ' => $rewardData['revenueRealizationQ'],
            'totalRewardPercentageOfRevenue' => $rewardData['totalRewardPercentageOfRevenue'],
            'city' => $city,
            'signDate' => $period->locked_at ? Carbon::parse($period->locked_at)->translatedFormat('d F Y') : Carbon::now()->translatedFormat('d F Y'),
            'signLeftTitle' => 'Dokter Penanggung Jawab Klinik',
            'signLeftName' => $ownerName,
            'signLeftSubtitle' => $brandName,
            'signRightTitle' => 'Pemilik / Direktur Klinik',
            'signRightName' => $ownerName,
            'signRightSubtitle' => $brandName,
        ];

        return $this->outputDocument('pages.kpi.print.reward_summary', $data, $filename, $request, 'landscape', $isLocked ? null : 'SIMULASI');
    }

    /**
     * 7. Cetak / PDF Slip Hak Reward Personal Karyawan.
     */
    public function personalReward(Request $request, ?User $employee = null): Response
    {
        $user = $request->user();
        $targetEmployee = $employee ?? $user;

        // Otorisasi: Owner boleh cetak slip siapa saja; Karyawan hanya boleh cetak miliknya sendiri
        if (! $user->isOwner()) {
            abort_unless($user->isKaryawan(), 403, 'Akses khusus untuk pengguna modul KPI.');
            abort_if($user->id !== $targetEmployee->id, 403, 'Akses ditolak: Anda tidak berhak mencetak slip reward karyawan lain.');
        }

        [$period, $quarter, $isLocked] = $this->resolvePeriodAndQuarter($request);
        abort_unless($period, 404, 'Periode KPI tidak ditemukan.');

        $rewardData = $this->rewardCalculationService->calculateForPeriodAndQuarter($period, $quarter);
        $myReward = collect($rewardData['calculation']->employeeRewards)->firstWhere('userId', $targetEmployee->id);
        abort_unless($myReward, 404, 'Data hak reward staf tidak ditemukan pada periode & triwulan ini.');

        $ownerName = KpiSetting::get('owner_real_name', 'dr. Ummi Hani');
        $brandName = KpiSetting::get('brand_name', "D'Aesthetic Clinic by dr. Eny");
        $city = KpiSetting::get('city', 'Batam');

        $filename = 'kpi-reward-personal-'.Str::slug($targetEmployee->name)."-{$period->year}-TW{$quarter}.pdf";

        $data = [
            'brandName' => $brandName,
            'title' => "Slip Reward {$targetEmployee->name}",
            'documentTitle' => 'SLIP HAK REWARD & TUNJANGAN',
            'subtitle' => "Pernyataan Hak Tunjangan Kinerja & Bonus: {$targetEmployee->name}",
            'period' => $period,
            'quarter' => $quarter,
            'isLocked' => $isLocked,
            'employee' => $targetEmployee,
            'myReward' => $myReward,
            'calculation' => $rewardData['calculation'],
            'city' => $city,
            'signDate' => $period->locked_at ? Carbon::parse($period->locked_at)->translatedFormat('d F Y') : Carbon::now()->translatedFormat('d F Y'),
            'signLeftTitle' => $targetEmployee->kpiProfile?->position ?: 'Karyawan Penerima',
            'signLeftName' => $targetEmployee->name,
            'signLeftSubtitle' => $targetEmployee->kpiProfile?->unit?->name ?? 'Klinik',
            'signRightTitle' => 'Dokter Penanggung Jawab Klinik',
            'signRightName' => $ownerName,
            'signRightSubtitle' => $brandName,
        ];

        return $this->outputDocument('pages.kpi.print.reward_personal', $data, $filename, $request, 'portrait', $isLocked ? null : 'SIMULASI');
    }
}
