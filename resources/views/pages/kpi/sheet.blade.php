@extends('layouts.kpi', ['title' => 'Isi Capaian KPI Triwulan — D\'Aesthetic Clinic by dr. Eny'])

@section('content')
@php
    $monthNames = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
        4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September',
        10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $quarterLabels = [
        1 => 'TW 1 (Jan–Mar)',
        2 => 'TW 2 (Apr–Jun)',
        3 => 'TW 3 (Jul–Sep)',
        4 => 'TW 4 (Okt–Des)',
    ];

    $indicatorsMeta = [];
    $initialRealizations = [];

    foreach ($indicators as $ind) {
        $tMap = $ind->targets->keyBy('quarter');
        $uom = (string) ($ind->uom ?? '');
        $scale = 'raw';
        if (\App\Support\KpiFormatHelper::isMillionRupiahUom($uom)) {
            $scale = 'million';
        } elseif (\App\Support\KpiFormatHelper::isThousandRupiahUom($uom)) {
            $scale = 'thousand';
        } elseif (\App\Support\KpiFormatHelper::isPercentUom($uom)) {
            $scale = 'percent';
        }

        $indicatorsMeta[$ind->id] = [
            1 => $tMap->get(1)?->value !== null ? (float) $tMap->get(1)->value : null,
            2 => $tMap->get(2)?->value !== null ? (float) $tMap->get(2)->value : null,
            3 => $tMap->get(3)?->value !== null ? (float) $tMap->get(3)->value : null,
            4 => $tMap->get(4)?->value !== null ? (float) $tMap->get(4)->value : null,
            'human_targets' => [
                1 => \App\Support\KpiFormatHelper::formatHumanValue($tMap->get(1)?->value, $uom),
                2 => \App\Support\KpiFormatHelper::formatHumanValue($tMap->get(2)?->value, $uom),
                3 => \App\Support\KpiFormatHelper::formatHumanValue($tMap->get(3)?->value, $uom),
                4 => \App\Support\KpiFormatHelper::formatHumanValue($tMap->get(4)?->value, $uom),
            ],
            'direction' => $ind->direction->value,
            'weight' => (float) $ind->weight,
            'nature' => $ind->nature->value,
            'uom' => $uom,
            'scale' => $scale,
            'auto_revenue' => ! $isBeauticianIndividual && $ind->isAutoSyncedUnitRevenue($unit?->code),
            'ratio_meta' => \App\Support\KpiFormatHelper::ratioHelperMeta($ind->name, $uom),
        ];

        $indReals = $realizations->get($ind->id, collect())->keyBy('quarter');
        $initialRealizations[$ind->id] = [];
        for ($q = 1; $q <= 4; $q++) {
            $r = $indReals->get($q);
            $initialRealizations[$ind->id][$q] = [
                'human' => $r && $r->value !== null ? \App\Support\KpiFormatHelper::toHumanInputDisplay($r->value, $uom) : '',
                'status' => $r ? $r->status->value : 'belum_diisi',
                'reject_reason' => $r?->reject_reason ?? '',
                'notes' => $r?->notes ?? '',
                'evidence_url' => $r?->evidence_url ?? '',
            ];
        }
    }

    $groupedIndicators = $indicators->groupBy(fn ($i) => $i->perspective ?: 'Indikator Kinerja');
    $revenueMap = ($revenueEntries ?? collect())
        ->groupBy('source_code')
        ->map(fn ($grp) => $grp->keyBy('month')->map(fn ($e) => (int) $e->amount_idr));

    $activeQuarterFilledMonths = 0;
    $activeQuarterTotalMonths = 0;
    $activeQuarterTotalIdr = 0;
    if (! empty($allowedSources) && ! $isBeauticianIndividual && $unit) {
        $qStart = (((int) $activeQuarter - 1) * 3) + 1;
        $qEnd = ((int) $activeQuarter) * 3;
        foreach ($allowedSources as $src) {
            $monthsBySrc = $revenueMap->get($src->value, collect());
            for ($m = $qStart; $m <= $qEnd; $m++) {
                $activeQuarterTotalMonths++;
                $amt = (int) ($monthsBySrc->get($m) ?? 0);
                if ($amt > 0) {
                    $activeQuarterFilledMonths++;
                    $activeQuarterTotalIdr += $amt;
                }
            }
        }
    }
    $shouldAutoOpenRevenue = ! empty($allowedSources)
        && ! $isBeauticianIndividual
        && $unit
        && $activeQuarterFilledMonths === 0
        && ! $selectedPeriod?->isLocked();
    $isDoctorUnitSheet = $isOwner && ! $isBeauticianIndividual && $unit?->code === 'U1';
@endphp

<div
    class="space-y-6 pb-24 sm:pb-8"
    x-data="{
        quarter: {{ (int) request('quarter', $activeQuarter) }},
        activeQuarter: {{ (int) $activeQuarter }},
        isOwner: {{ $isOwner ? 'true' : 'false' }},
        isLocked: {{ $selectedPeriod?->isLocked() ? 'true' : 'false' }},
        filterMode: 'all',
        switcherOpen: {{ $isOwner && ! $isDoctorUnitSheet ? 'true' : 'false' }},
        revenuePanelOpen: {{ $shouldAutoOpenRevenue ? 'true' : 'false' }},
        submitConfirmOpen: false,
        submitMode: 'draft',
        meta: @js($indicatorsMeta),
        realizations: @js($initialRealizations),
        calcOpen: {},
        calcNum: {},
        calcDen: {},
        noteOpen: {},

        parseHuman(str, scale) {
            if (str === null || str === undefined) return null;
            let s = String(str).trim().replace(/rp|%/gi, '').replace(/\s+/g, '');
            if (s === '' || s === '-') return null;
            const hasDot = s.includes('.');
            const hasComma = s.includes(',');
            if (hasDot && hasComma) {
                s = s.replace(/\./g, '').replace(',', '.');
            } else if (hasComma) {
                s = s.replace(',', '.');
            } else if (hasDot) {
                const dots = (s.match(/\./g) || []).length;
                if (dots > 1 || ((scale === 'million' || scale === 'thousand' || scale === 'raw') && /^-?\d{1,3}\.\d{3}$/.test(s))) {
                    s = s.replace(/\./g, '');
                }
            }
            const n = parseFloat(s);
            return isNaN(n) ? null : n;
        },

        toInternal(indId, q) {
            const m = this.meta[indId];
            if (!m) return null;
            const rawStr = this.realizations[indId]?.[q]?.human ?? '';
            const num = this.parseHuman(rawStr, m.scale);
            if (num === null) return null;
            if (m.scale === 'million') return num / 1000000;
            if (m.scale === 'thousand') return num / 1000;
            if (m.scale === 'percent') return num / 100;
            return num;
        },

        formatInputOnType(indId, q, event) {
            const m = this.meta[indId];
            if (!m) return;
            if (m.scale === 'million' || m.scale === 'thousand') {
                const digits = String(event.target.value || '').replace(/[^0-9]/g, '');
                if (digits === '') {
                    this.realizations[indId][q].human = '';
                    event.target.value = '';
                    return;
                }
                const formatted = parseInt(digits, 10).toLocaleString('id-ID');
                this.realizations[indId][q].human = formatted;
                event.target.value = formatted;
            } else {
                this.realizations[indId][q].human = event.target.value;
            }
        },

        rupiahHelperText(indId, q) {
            const m = this.meta[indId];
            if (!m || (m.scale !== 'million' && m.scale !== 'thousand')) return '';
            const n = this.parseHuman(this.realizations[indId]?.[q]?.human ?? '', m.scale);
            if (n === null || n <= 0) return '';
            if (n >= 1000000000) {
                return 'Terbaca: ' + (n / 1000000000).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' Miliar Rupiah';
            }
            if (n >= 1000000) {
                return 'Terbaca: ' + (n / 1000000).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' Juta Rupiah';
            }
            if (n >= 1000) {
                return 'Terbaca: ' + (n / 1000).toLocaleString('id-ID', { maximumFractionDigits: 0 }) + ' Ribu Rupiah';
            }
            return 'Terbaca: Rp ' + n.toLocaleString('id-ID');
        },

        decimalHabitWarning(indId, q) {
            const m = this.meta[indId];
            if (!m || m.scale !== 'percent') return false;
            const target = m[q];
            const n = this.parseHuman(this.realizations[indId]?.[q]?.human ?? '', 'percent');
            if (n === null || n <= 0 || n >= 1) return false;
            return target !== null && target >= 0.10;
        },

        applySuggestion(indId, humanVal) {
            if (!this.canEdit(indId, this.quarter)) return;
            this.realizations[indId][this.quarter].human = String(humanVal);
        },

        applyRatioCalc(indId) {
            const m = this.meta[indId];
            if (!m || !m.ratio_meta) return;
            const a = this.parseHuman(this.calcNum[indId] ?? '', 'raw');
            const b = this.parseHuman(this.calcDen[indId] ?? '', 'raw');
            if (a === null || b === null || b === 0) return;

            let res = 0;
            if (m.ratio_meta.mode === 'growth_percent') {
                res = ((a - b) / b) * 100;
                this.realizations[indId][this.quarter].human = res.toFixed(2).replace(/\.?0+$/, '').replace('.', ',');
            } else if (m.ratio_meta.mode === 'percent') {
                res = (a / b) * 100;
                this.realizations[indId][this.quarter].human = res.toFixed(2).replace(/\.?0+$/, '').replace('.', ',');
            } else if (m.ratio_meta.mode === 'divide_idr') {
                res = Math.round(a / b);
                this.realizations[indId][this.quarter].human = res.toLocaleString('id-ID');
            } else {
                res = a / b;
                this.realizations[indId][this.quarter].human = res.toFixed(2).replace(/\.?0+$/, '').replace('.', ',');
            }
        },

        canEdit(indId, q) {
            if (this.isLocked) return false;
            const m = this.meta[indId];
            if (!m || m.auto_revenue) return false;
            if (!this.isOwner && q > this.activeQuarter) return false;
            const st = this.realizations[indId]?.[q]?.status ?? 'belum_diisi';
            if (!this.isOwner && (st === 'diajukan' || st === 'terverifikasi')) return false;
            return true;
        },

        isAutoSyncedRevenue(indId) {
            return Boolean(this.meta[indId]?.auto_revenue);
        },

        calcAchievement(indId, q) {
            const m = this.meta[indId];
            if (!m) return null;
            const target = m[q];
            const real = this.toInternal(indId, q);
            if (target === null || real === null) return null;
            const cap = 1.2;
            let raw = 0;
            if (m.direction === 'higher') {
                if (target === 0) return real > 0 ? cap : 1.0;
                raw = real / target;
            } else {
                if (target === 0) return real === 0 ? 1.0 : 0.0;
                if (real === 0) return cap;
                raw = target / real;
            }
            return Math.max(0, Math.min(raw, cap));
        },

        matchesFilter(indId) {
            const r = this.realizations[indId]?.[this.quarter];
            const hasVal = (r?.human ?? '').toString().trim() !== '';
            if (this.filterMode === 'unfilled') return !hasVal;
            if (this.filterMode === 'filled') return hasVal;
            if (this.filterMode === 'rejected') return r?.status === 'ditolak';
            return true;
        },

        totalScorePercent() {
            let total = 0;
            let anyFilled = false;
            for (const id in this.meta) {
                const ach = this.calcAchievement(id, this.quarter);
                if (ach !== null) {
                    total += ach * this.meta[id].weight;
                    anyFilled = true;
                }
            }
            return anyFilled ? (total * 100).toFixed(1).replace('.', ',') + '%' : '—';
        },

        filledCount() {
            let count = 0;
            for (const id in this.meta) {
                const h = this.realizations[id]?.[this.quarter]?.human ?? '';
                if (String(h).trim() !== '') count++;
            }
            return count;
        },

        unfilledCount() {
            return Math.max(0, this.totalIndicatorsCount() - this.filledCount());
        },

        rejectedCount() {
            let count = 0;
            for (const id in this.meta) {
                if (this.realizations[id]?.[this.quarter]?.status === 'ditolak') count++;
            }
            return count;
        },

        totalIndicatorsCount() {
            return Object.keys(this.meta).length;
        },

        quarterNatureHint(nature, q) {
            if (nature === 'cumulative') {
                return q === 1
                    ? 'Total akumulasi selama TW 1 (Jan–Mar)'
                    : 'Total akumulasi dari awal tahun s/d akhir TW ' + q;
            }
            return 'Khusus capaian pada TW ' + q + ' saja';
        },

        directionHint(indId, q) {
            const m = this.meta[indId];
            if (!m) return '';
            const target = m[q];
            if (m.direction === 'lower') {
                if (target !== null && target === 0) {
                    return 'Harus 0 (semakin sedikit semakin baik)';
                }
                return 'Batas maksimal (semakin rendah semakin baik)';
            }
            return 'Target minimal (semakin tinggi semakin baik)';
        },

        canEditEvidence(indId, q) {
            if (this.isLocked) return false;
            if (!this.isOwner && q > this.activeQuarter) return false;
            const st = this.realizations[indId]?.[q]?.status ?? 'belum_diisi';
            if (!this.isOwner && (st === 'diajukan' || st === 'terverifikasi')) return false;
            return true;
        },

        evidenceLinkHref(indId, q) {
            const raw = String(this.realizations[indId]?.[q]?.evidence_url ?? '').trim();
            if (!raw) return null;
            if (/^https?:\/\//i.test(raw)) return raw;
            if (/^[a-z][a-z0-9+\-.]*:/i.test(raw)) return null;
            if (raw.includes('.')) return 'https://' + raw;
            return null;
        },

        evidenceFilledCount() {
            let count = 0;
            for (const id in this.meta) {
                const u = String(this.realizations[id]?.[this.quarter]?.evidence_url ?? '').trim();
                if (u !== '') count++;
            }
            return count;
        }
    }"
>
    @if($isOwner && ! $isDoctorUnitSheet)
        <x-kpi.owner-workflow-tabs group="evaluasi" />
    @endif

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-border-default">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-semibold bg-brand-primary/10 text-brand-primary border border-brand-primary/20">
                    {{ $isBeauticianIndividual ? 'LEMBAR INDIVIDU TERAPIS' : ($isDoctorUnitSheet ? 'LEMBAR KPI DOKTER (UNIT U1)' : 'LEMBAR UNIT KERJA') }}
                </span>
                @if($selectedPeriod)
                    <span class="text-xs font-medium text-text-secondary">
                        Tahun {{ $selectedPeriod->year }} • Triwulan Aktif: <strong class="text-text-primary">TW {{ $activeQuarter }}</strong>
                    </span>
                @endif
            </div>
            <h1 class="text-xl sm:text-2xl font-sans font-bold text-text-primary tracking-tight">
                @if($isBeauticianIndividual)
                    Isi KPI Individu: {{ $targetUser?->name }}
                @elseif($isDoctorUnitSheet)
                    Isi KPI Dokter: {{ $unit?->name }} ({{ $unit?->code }})
                @else
                    Isi KPI Unit: {{ $unit?->name }} ({{ $unit?->code }})
                @endif
            </h1>
            <p class="text-xs sm:text-sm text-text-secondary mt-0.5">
                @if($isDoctorUnitSheet)
                    Isi langsung omzet Layanan Medis Dokter 3 bulan dan indikator kerja Dokter dalam <strong>Rupiah penuh</strong> atau <strong>persen (0–100%)</strong> — otomatis langsung disetujui.
                @else
                    Masukkan angka capaian apa adanya dalam <strong>Rupiah penuh</strong> atau <strong>persen (0–100%)</strong> tanpa perlu menghitung desimal.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if(! $isOwner && $periods->count() > 1)
                <form method="GET" action="{{ route('kpi.sheet') }}">
                    <select name="period_id" onchange="this.form.submit()" class="min-h-[40px] rounded-md border border-border-default bg-surface-raised px-3 text-xs font-semibold text-text-primary">
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" {{ $selectedPeriod && $selectedPeriod->id === $p->id ? 'selected' : '' }}>
                                Tahun {{ $p->year }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif

            @if($isOwner)
                <button
                    type="button"
                    @click="switcherOpen = !switcherOpen"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 min-h-[40px] rounded-md border border-border-default bg-surface-raised hover:bg-surface-muted text-xs font-semibold text-brand-primary transition-colors cursor-pointer"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                    <span x-text="switcherOpen ? 'Tutup Pilihan Unit' : 'Ganti Unit / Terapis Lain'">Ganti Unit / Terapis Lain</span>
                </button>
            @endif

            @if($selectedPeriod && $unit)
                @php
                    $pdfUrl = $isOwner
                        ? ($isBeauticianIndividual && $targetUser
                            ? route('kpi.print.individual', ['employee' => $targetUser->id, 'period_id' => $selectedPeriod->id])
                            : route('kpi.print.unit', ['unit' => $unit->id, 'period_id' => $selectedPeriod->id]))
                        : route('kpi.print.my-sheet', ['period_id' => $selectedPeriod->id]);
                @endphp
                <a
                    href="{{ $pdfUrl }}"
                    target="_blank"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 min-h-[40px] rounded-md border border-border-default bg-surface-raised hover:bg-surface-muted text-xs font-semibold text-text-primary transition-colors"
                >
                    <svg class="w-4 h-4 text-brand-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Cetak Lembar PDF</span>
                </a>
            @endif
        </div>
    </div>

    @if($isOwner)
        @php $doctorU1 = $allUnits->firstWhere('code', 'U1'); @endphp
        <!-- Owner Sheet Switcher (Collapsible) -->
        <div x-show="switcherOpen" x-cloak class="rounded-lg border border-border-default bg-surface-raised p-4 space-y-3">
            @if(! $isDoctorUnitSheet && $doctorU1)
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-border-subtle">
                    <span class="text-xs font-semibold text-text-secondary">Pilih unit kerja atau lembar terapis yang ingin ditinjau:</span>
                    <a
                        href="{{ route('kpi.sheet', array_filter(['unit_id' => $doctorU1->id, 'period_id' => $selectedPeriod?->id])) }}"
                        class="text-xs font-bold text-brand-primary hover:underline"
                    >
                        &larr; Kembali ke KPI Dokter (U1)
                    </a>
                </div>
            @endif

            <form method="GET" action="{{ route('kpi.sheet') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                @if($periods->count() > 1)
                    <div class="sm:col-span-3">
                        <label class="block text-xs font-semibold text-text-secondary mb-1">Tahun KPI</label>
                        <select name="period_id" onchange="this.form.submit()" class="w-full min-h-[40px] rounded-md border border-border-default bg-surface px-3 text-xs font-semibold text-text-primary">
                            @foreach($periods as $p)
                                <option value="{{ $p->id }}" {{ $selectedPeriod && $selectedPeriod->id === $p->id ? 'selected' : '' }}>
                                    Tahun {{ $p->year }} ({{ $p->status->label() }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="{{ $periods->count() > 1 ? 'sm:col-span-5' : 'sm:col-span-6' }}">
                    <label class="block text-xs font-semibold text-text-secondary mb-1">Lihat Lembar Unit Kerja</label>
                    <select
                        name="unit_id"
                        onchange="this.form.employee_id.value=''; this.form.submit();"
                        class="w-full min-h-[40px] rounded-md border border-border-default bg-surface px-3 text-xs font-semibold text-text-primary"
                    >
                        @foreach($allUnits as $u)
                            <option value="{{ $u->id }}" {{ ! $isBeauticianIndividual && $unit && $unit->id === $u->id ? 'selected' : '' }}>
                                {{ $u->code }} — {{ $u->name }}{{ $u->code === 'U1' ? ' (KPI Dokter)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if($beauticianEmployees->isNotEmpty())
                    <div class="{{ $periods->count() > 1 ? 'sm:col-span-4' : 'sm:col-span-6' }}">
                        <label class="block text-xs font-semibold text-text-secondary mb-1">Atau Lembar Individu Terapis (U2)</label>
                        <select
                            name="employee_id"
                            onchange="if(this.value){ this.form.submit(); }"
                            class="w-full min-h-[40px] rounded-md border border-border-default bg-surface px-3 text-xs font-semibold text-text-primary"
                        >
                            <option value="">-- Pilih Terapis Beautician --</option>
                            @foreach($beauticianEmployees as $emp)
                                <option value="{{ $emp->id }}" {{ $isBeauticianIndividual && $targetUser && $targetUser->id === $emp->id ? 'selected' : '' }}>
                                    {{ $emp->name }} ({{ $emp->kpiProfile?->qualification?->label() ?? 'Terapis' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </form>
        </div>
    @endif

    @if(! $selectedPeriod || $indicators->isEmpty())
        <div class="rounded-lg border border-border-default bg-surface-raised p-8 text-center space-y-2">
            <p class="text-sm font-semibold text-text-primary">Belum ada daftar indikator aktif untuk lembar ini.</p>
            <p class="text-xs text-text-secondary">Silakan hubungi Owner Klinik untuk memastikan periode tahunan dan indikator telah disiapkan.</p>
        </div>
    @else
        <!-- Quarter Tabs + Live Progress Card -->
        <div class="rounded-lg border border-border-default bg-surface-raised p-4 space-y-4">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                @foreach($quarterLabels as $qNum => $qLabel)
                    <button
                        type="button"
                        @click="quarter = {{ $qNum }}"
                        :class="quarter === {{ $qNum }}
                            ? 'bg-brand-primary text-text-inverse border-brand-primary font-bold'
                            : 'bg-surface text-text-secondary border-border-default hover:bg-surface-muted hover:text-text-primary font-semibold'"
                        class="flex flex-col items-start justify-center rounded-md border px-3 py-2.5 min-h-[44px] text-left transition-colors cursor-pointer"
                    >
                        <div class="flex items-center justify-between w-full gap-1">
                            <span class="text-xs">{{ $qLabel }}</span>
                            @if($qNum === (int) $activeQuarter)
                                <span
                                    :class="quarter === {{ $qNum }} ? 'bg-brand-accent text-brand-primary' : 'bg-brand-primary/10 text-brand-primary'"
                                    class="px-1.5 py-0.5 rounded-sm text-xs font-bold"
                                >
                                    Aktif
                                </span>
                            @elseif(! $isOwner && $qNum > (int) $activeQuarter)
                                <span class="text-xs opacity-75">Terkunci</span>
                            @endif
                        </div>
                    </button>
                @endforeach
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-border-subtle">
                @php
                    $initialFilledCount = $indicators->filter(function ($ind) use ($realizations, $activeQuarter) {
                        $r = $realizations->get($ind->id, collect())->firstWhere('quarter', $activeQuarter);
                        return $r && $r->value !== null;
                    })->count();
                    $initialScoreDisplay = $sheetScore && $initialFilledCount > 0
                        ? number_format($sheetScore->finalScore * 100, 1, ',', '.') . '%'
                        : '—';
                @endphp
                <div class="flex flex-wrap items-center gap-4">
                    <div>
                        <span class="text-xs text-text-secondary block">Progres Isian Triwulan Ini</span>
                        <p class="text-sm font-bold text-text-primary font-mono tabular-nums">
                            <span x-text="filledCount()">{{ $initialFilledCount }}</span> dari <span x-text="totalIndicatorsCount()">{{ $indicators->count() }}</span> indikator terisi
                        </p>
                    </div>
                    <div class="h-8 w-px bg-border-default hidden sm:block"></div>
                    <div>
                        <span class="text-xs text-text-secondary block">Estimasi Skor Sementara</span>
                        <p class="text-base font-bold text-brand-primary font-mono tabular-nums" x-text="totalScorePercent()">{{ $initialScoreDisplay }}</p>
                    </div>
                    <span class="block sm:hidden text-xs text-text-muted w-full pt-1 border-t border-border-subtle">
                        Ketik angka langsung tanpa desimal, lalu simpan di bagian bawah layar.
                    </span>
                </div>

                <!-- Filter Pills -->
                @php
                    $initialRejectedCount = $indicators->filter(function ($ind) use ($realizations, $activeQuarter) {
                        $r = $realizations->get($ind->id, collect())->firstWhere('quarter', $activeQuarter);
                        return $r && $r->status === \App\Enums\Kpi\RealizationStatus::DITOLAK;
                    })->count();
                    $initialUnfilledCount = max(0, $indicators->count() - $initialFilledCount);
                @endphp
                <div class="flex flex-wrap items-center gap-1.5">
                    <button
                        type="button"
                        @click="filterMode = 'all'"
                        :class="filterMode === 'all' ? 'bg-brand-primary text-text-inverse border-brand-primary' : 'bg-surface text-text-secondary border-border-default hover:text-text-primary'"
                        class="px-3 py-1.5 min-h-[40px] rounded-md border text-xs font-semibold transition-colors cursor-pointer"
                    >
                        Semua (<span x-text="totalIndicatorsCount()">{{ $indicators->count() }}</span>)
                    </button>
                    <button
                        type="button"
                        @click="filterMode = 'unfilled'"
                        :class="filterMode === 'unfilled' ? 'bg-brand-primary text-text-inverse border-brand-primary' : 'bg-surface text-text-secondary border-border-default hover:text-text-primary'"
                        class="px-3 py-1.5 min-h-[40px] rounded-md border text-xs font-semibold transition-colors cursor-pointer"
                    >
                        Belum Diisi (<span x-text="unfilledCount()">{{ $initialUnfilledCount }}</span>)
                    </button>
                    <button
                        type="button"
                        @click="filterMode = 'rejected'"
                        :class="filterMode === 'rejected' ? 'bg-danger text-text-inverse border-danger' : 'bg-surface text-text-secondary border-border-default hover:text-text-primary'"
                        class="px-3 py-1.5 min-h-[40px] rounded-md border text-xs font-semibold transition-colors cursor-pointer"
                    >
                        Perlu Perbaikan (<span x-text="rejectedCount()">{{ $initialRejectedCount }}</span>)
                    </button>
                    <button
                        type="button"
                        @click="filterMode = 'filled'"
                        :class="filterMode === 'filled' ? 'bg-brand-primary text-text-inverse border-brand-primary' : 'bg-surface text-text-secondary border-border-default hover:text-text-primary'"
                        class="px-3 py-1.5 min-h-[40px] rounded-md border text-xs font-semibold transition-colors cursor-pointer"
                    >
                        Selesai (<span x-text="filledCount()">{{ $initialFilledCount }}</span>)
                    </button>
                </div>
            </div>
        </div>

        <!-- Embedded Step 1: Omzet Bulanan Unit (Untuk Unit U1, U2 Unit, U3, U4) -->
        @if(! empty($allowedSources) && ! $isBeauticianIndividual && $unit)
            <div class="rounded-lg border border-border-default bg-surface-raised overflow-hidden">
                <button
                    type="button"
                    @click="revenuePanelOpen = !revenuePanelOpen"
                    class="w-full p-4 sm:p-5 flex items-center justify-between gap-3 text-left hover:bg-surface-muted/40 transition-colors cursor-pointer min-h-[52px]"
                >
                    <div class="space-y-0.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2 py-0.5 rounded-sm bg-brand-accent text-brand-primary text-xs font-bold">
                                LANGKAH 1 — OMZET BULANAN
                            </span>
                            <span class="px-2 py-0.5 rounded-sm text-xs font-mono font-semibold {{ $activeQuarterFilledMonths === $activeQuarterTotalMonths && $activeQuarterTotalMonths > 0 ? 'bg-success-subtle text-success border border-success/30' : 'bg-warning-subtle text-warning border border-warning/30' }}">
                                {{ $activeQuarterFilledMonths }}/{{ $activeQuarterTotalMonths }} bulan terisi • {{ \App\Support\KpiFormatHelper::idr($activeQuarterTotalIdr) }}
                            </span>
                            <span class="text-xs font-semibold text-success">
                                Otomatis mengisi indikator pendapatan di bawah
                            </span>
                        </div>
                        <h2 class="text-sm sm:text-base font-bold text-text-primary">
                            Catat Omzet 3 Bulan pada Triwulan Ini ({{ $unit->name }})
                        </h2>
                        <p class="text-xs text-text-secondary">
                            Klik di sini untuk mengisi omzet per bulan dalam Rupiah penuh tanpa perlu pindah menu.
                        </p>
                    </div>
                    <span class="px-3 py-1.5 rounded-md border border-border-default bg-surface text-xs font-semibold text-brand-primary shrink-0" x-text="revenuePanelOpen ? 'Tutup Panel' : 'Buka & Isi Omzet'">Buka &amp; Isi Omzet</span>
                </button>

                <div x-show="revenuePanelOpen" x-cloak class="p-4 sm:p-5 border-t border-border-default bg-surface space-y-4">
                    <form method="POST" action="{{ route('kpi.revenue.store') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="period_id" value="{{ $selectedPeriod->id }}">
                        <input type="hidden" name="unit_id" value="{{ $unit->id }}">

                        @foreach($allowedSources as $src)
                            @php
                                $srcVal = $src->value;
                                $monthsBySrc = $revenueMap->get($srcVal, collect());
                            @endphp
                            <div class="rounded-md border border-border-default bg-surface-raised p-3.5 sm:p-4 space-y-3">
                                <div class="flex items-center justify-between">
                                    <h3 class="text-xs sm:text-sm font-bold text-text-primary">
                                        Sumber Pendapatan: {{ $src->label() }}
                                    </h3>
                                    <span class="text-xs font-mono text-text-muted">{{ $srcVal }}</span>
                                </div>

                                @for($qBlock = 1; $qBlock <= 4; $qBlock++)
                                    @php
                                        $mStart = (($qBlock - 1) * 3) + 1;
                                        $mEnd = $qBlock * 3;
                                    @endphp
                                    <div x-show="quarter === {{ $qBlock }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                        @for($m = $mStart; $m <= $mEnd; $m++)
                                            @php
                                                $existingIdr = (int) ($monthsBySrc->get($m) ?? 0);
                                                $formattedIdr = $existingIdr > 0 ? number_format($existingIdr, 0, ',', '.') : '';
                                            @endphp
                                            <div x-data="{ revVal: '{{ $formattedIdr }}' }">
                                                <label class="block text-xs font-semibold text-text-secondary mb-1">
                                                    Bulan {{ $monthNames[$m] }}
                                                </label>
                                                <input type="hidden" name="entries[{{ $srcVal }}_{{ $m }}][source_code]" value="{{ $srcVal }}">
                                                <input type="hidden" name="entries[{{ $srcVal }}_{{ $m }}][month]" value="{{ $m }}">
                                                <div class="relative">
                                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted">Rp</span>
                                                    <input
                                                        type="text"
                                                        inputmode="numeric"
                                                        name="entries[{{ $srcVal }}_{{ $m }}][amount_idr]"
                                                        :value="revVal"
                                                        @input="
                                                            const digits = String($event.target.value || '').replace(/[^0-9]/g, '');
                                                            revVal = digits ? parseInt(digits, 10).toLocaleString('id-ID') : '';
                                                            $event.target.value = revVal;
                                                        "
                                                        placeholder="0"
                                                        @if($selectedPeriod->isLocked()) disabled @endif
                                                        class="w-full min-h-[44px] pl-9 pr-3 rounded-md border border-border-control bg-surface text-base sm:text-sm font-mono font-semibold text-text-primary tabular-nums focus:border-brand-primary focus:outline-none"
                                                    >
                                                </div>
                                            </div>
                                        @endfor
                                    </div>
                                @endfor
                            </div>
                        @endforeach

                        @if(! $selectedPeriod->isLocked())
                            <div class="flex items-center justify-end">
                                <button
                                    type="submit"
                                    class="inline-flex items-center gap-2 px-4 py-2.5 min-h-[44px] rounded-md bg-brand-primary hover:bg-brand-primary-hover text-text-inverse text-xs sm:text-sm font-semibold transition-colors cursor-pointer"
                                >
                                    Simpan Omzet &amp; Perbarui Indikator Pendapatan
                                </button>
                            </div>
                        @endif
                    </form>
                </div>
            </div>
        @endif

        <!-- Unified Sheet Form (Save Draft OR Save & Submit in One Atomic Form) -->
        <form id="kpi-unified-sheet-form" x-ref="unifiedForm" method="POST" action="{{ route('kpi.sheet.draft') }}" class="space-y-6">
            @csrf
            <input type="hidden" name="_human_scale" value="1">
            <input type="hidden" name="submit_mode" :value="submitMode">
            <input type="hidden" name="period_id" value="{{ $selectedPeriod->id }}">
            <input type="hidden" name="quarter" :value="quarter">
            @if($isBeauticianIndividual && $targetUser)
                <input type="hidden" name="target_user_id" value="{{ $targetUser->id }}">
            @endif

            @foreach($groupedIndicators as $perspective => $groupItems)
                <div class="space-y-3">
                    <div class="flex items-center justify-between px-1">
                        <h2 class="text-xs sm:text-sm font-bold uppercase tracking-wider text-brand-primary">
                            {{ $perspective }}
                        </h2>
                        <span class="text-xs text-text-muted font-medium">
                            {{ $groupItems->count() }} indikator
                        </span>
                    </div>

                    <div class="space-y-3">
                        @foreach($groupItems as $ind)
                            @php
                                $uom = (string) ($ind->uom ?? '');
                                $isMillion = \App\Support\KpiFormatHelper::isMillionRupiahUom($uom);
                                $isThousand = \App\Support\KpiFormatHelper::isThousandRupiahUom($uom);
                                $isRupiah = $isMillion || $isThousand;
                                $isPercent = \App\Support\KpiFormatHelper::isPercentUom($uom);
                                $isAutoRev = ! $isBeauticianIndividual && $ind->isAutoSyncedUnitRevenue($unit?->code);
                                $ratioMeta = \App\Support\KpiFormatHelper::ratioHelperMeta($ind->name, $uom);
                                $suggestion = $suggestions[$ind->id] ?? null;
                            @endphp

                            <div
                                x-show="matchesFilter({{ $ind->id }})"
                                class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-5 space-y-3.5 transition-colors"
                                :class="{
                                    'border-danger/50 bg-danger-subtle/15': realizations[{{ $ind->id }}]?.[quarter]?.status === 'ditolak'
                                }"
                            >
                                <!-- Top Row: Number, Title, Weight & Status -->
                                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2.5">
                                    <div class="space-y-1 min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-sm bg-brand-primary/10 text-brand-primary font-mono text-xs font-bold tabular-nums">
                                                #{{ $ind->number }}
                                            </span>
                                            <span class="text-xs font-semibold text-text-secondary tabular-nums">
                                                Porsi Nilai: <strong class="text-text-primary">{{ \App\Support\KpiFormatHelper::cleanPercent($ind->weight) }}</strong>
                                            </span>
                                            <span class="text-xs text-text-muted">•</span>
                                            <span class="text-xs text-text-secondary" x-text="quarterNatureHint('{{ $ind->nature->value }}', quarter)"></span>
                                        </div>

                                        <h3 class="text-sm sm:text-base font-bold text-text-primary leading-snug">
                                            {{ $ind->name }}
                                        </h3>

                                        <p class="text-xs text-text-secondary">
                                            <span x-text="directionHint({{ $ind->id }}, quarter)">{{ \App\Support\KpiFormatHelper::humanDirectionLabel($ind->direction->value, $ind->targets->firstWhere('quarter', $activeQuarter)?->value) }}</span>
                                            @if($ind->source)
                                                • Sumber catatan: <span class="font-medium text-text-primary">{{ $ind->source }}</span>
                                            @endif
                                        </p>
                                    </div>

                                    <!-- Status Pill -->
                                    <div class="shrink-0">
                                        <template x-if="realizations[{{ $ind->id }}]?.[quarter]?.status === 'terverifikasi'">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-sm text-xs font-semibold bg-success-subtle text-success border border-success/30">
                                                Disetujui Owner
                                            </span>
                                        </template>
                                        <template x-if="realizations[{{ $ind->id }}]?.[quarter]?.status === 'diajukan'">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-sm text-xs font-semibold bg-brand-primary/10 text-brand-primary border border-brand-primary/30">
                                                Menunggu Persetujuan Owner
                                            </span>
                                        </template>
                                        <template x-if="realizations[{{ $ind->id }}]?.[quarter]?.status === 'ditolak'">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-sm text-xs font-semibold bg-danger-subtle text-danger border border-danger/30">
                                                Perlu Diperbaiki
                                            </span>
                                        </template>
                                        <template x-if="realizations[{{ $ind->id }}]?.[quarter]?.status === 'draft'">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-sm text-xs font-semibold bg-warning-subtle text-warning border border-warning/30">
                                                Tersimpan Sementara
                                            </span>
                                        </template>
                                        <template x-if="!realizations[{{ $ind->id }}]?.[quarter] || realizations[{{ $ind->id }}][quarter].status === 'belum_diisi'">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-sm text-xs font-medium bg-surface-muted text-text-muted border border-border-default">
                                                Belum Diisi
                                            </span>
                                        </template>
                                    </div>
                                </div>

                                <!-- Rejection Reason Alert -->
                                <template x-if="realizations[{{ $ind->id }}]?.[quarter]?.status === 'ditolak' && realizations[{{ $ind->id }}]?.[quarter]?.reject_reason">
                                    <div class="rounded-md border border-danger/30 bg-danger-subtle p-3 text-xs text-danger">
                                        <strong>Catatan Perbaikan dari Owner:</strong>
                                        <span x-text="realizations[{{ $ind->id }}][quarter].reject_reason"></span>
                                    </div>
                                </template>

                                <!-- Main Target vs Input Grid -->
                                <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-start pt-2 border-t border-border-subtle">
                                    <!-- Target Box (Col 4) -->
                                    <div class="md:col-span-4 rounded-md bg-surface p-3 border border-border-subtle">
                                        <span class="text-xs text-text-secondary block">Target Triwulan Ini</span>
                                        <span
                                            class="text-base sm:text-lg font-bold font-mono text-text-primary tabular-nums block mt-0.5"
                                            x-text="meta[{{ $ind->id }}].human_targets[quarter]"
                                        >{{ \App\Support\KpiFormatHelper::formatHumanValue($ind->targets->firstWhere('quarter', $activeQuarter)?->value, $uom) }}</span>
                                        @if($ind->explanation)
                                            <p class="text-xs text-text-muted mt-1 leading-relaxed">
                                                {{ $ind->explanation }}
                                            </p>
                                        @endif
                                    </div>

                                    <!-- Realization Input Box (Col 5) -->
                                    <div class="md:col-span-5 space-y-2">
                                        <label class="block text-xs font-semibold text-text-primary">
                                            Capaian / Realisasi Aktual
                                        </label>

                                        @if($isAutoRev)
                                            <div class="space-y-1.5">
                                                <div class="relative">
                                                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted select-none">Rp</span>
                                                    <input
                                                        type="text"
                                                        inputmode="numeric"
                                                        name="realizations[{{ $ind->id }}]"
                                                        :value="realizations[{{ $ind->id }}][quarter].human"
                                                        :readonly="isAutoSyncedRevenue({{ $ind->id }})"
                                                        placeholder="Terisi otomatis dari omzet bulanan"
                                                        class="w-full min-h-[44px] pl-10 pr-28 rounded-md border border-success/40 bg-success-subtle text-base sm:text-sm font-mono font-bold text-text-primary tabular-nums cursor-not-allowed"
                                                    >
                                                    <button
                                                        type="button"
                                                        @click="revenuePanelOpen = true; window.scrollTo({ top: 0, behavior: 'smooth' })"
                                                        class="absolute right-2 top-1/2 -translate-y-1/2 px-2.5 py-1 rounded-sm bg-surface-raised border border-border-default text-xs font-semibold text-brand-primary hover:bg-surface-muted transition-colors cursor-pointer"
                                                    >
                                                        Isi Omzet
                                                    </button>
                                                </div>
                                                <p class="text-xs text-success font-semibold">
                                                    Terisi otomatis dari Pendapatan Bulanan di atas (tidak perlu ketik ulang).
                                                </p>
                                            </div>
                                        @else
                                            @if($isRupiah || $isPercent)
                                                <div class="relative">
                                                    @if($isRupiah)
                                                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted select-none">Rp</span>
                                                    @endif

                                                    <input
                                                        type="text"
                                                        inputmode="{{ $isRupiah ? 'numeric' : 'decimal' }}"
                                                        name="realizations[{{ $ind->id }}]"
                                                        :value="realizations[{{ $ind->id }}][quarter].human"
                                                        @input="formatInputOnType({{ $ind->id }}, quarter, $event)"
                                                        :readonly="!canEdit({{ $ind->id }}, quarter)"
                                                        placeholder="{{ $isMillion ? 'Contoh: 83.000.000' : ($isThousand ? 'Contoh: 420.000' : 'Contoh: 90') }}"
                                                        class="w-full min-h-[44px] {{ $isRupiah ? 'pl-10 pr-3.5' : 'pl-3.5 pr-12' }} rounded-md border border-border-control bg-surface-raised text-base sm:text-sm font-mono font-bold text-text-primary tabular-nums focus:border-brand-primary focus:outline-none read-only:bg-surface-muted read-only:text-text-secondary read-only:cursor-not-allowed"
                                                    >

                                                    @if($isPercent)
                                                        <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted select-none">%</span>
                                                    @endif
                                                </div>
                                            @else
                                                <div class="flex items-stretch">
                                                    <input
                                                        type="text"
                                                        inputmode="decimal"
                                                        name="realizations[{{ $ind->id }}]"
                                                        :value="realizations[{{ $ind->id }}][quarter].human"
                                                        @input="formatInputOnType({{ $ind->id }}, quarter, $event)"
                                                        :readonly="!canEdit({{ $ind->id }}, quarter)"
                                                        placeholder="Ketik angka capaian..."
                                                        class="flex-1 min-w-0 min-h-[44px] px-3.5 {{ trim($uom) !== '' ? 'rounded-l-md' : 'rounded-md' }} border border-border-control bg-surface-raised text-base sm:text-sm font-mono font-bold text-text-primary tabular-nums focus:border-brand-primary focus:outline-none read-only:bg-surface-muted read-only:text-text-secondary read-only:cursor-not-allowed"
                                                    >
                                                    @if(trim($uom) !== '')
                                                        <span class="inline-flex items-center px-3 rounded-r-md border border-l-0 border-border-control bg-surface-muted text-xs font-semibold text-text-secondary whitespace-nowrap select-none">
                                                            {{ $uom }}
                                                        </span>
                                                    @endif
                                                </div>
                                            @endif

                                            @if($isRupiah)
                                                <p class="text-xs font-mono font-semibold text-brand-primary tabular-nums" x-show="rupiahHelperText({{ $ind->id }}, quarter)" x-text="rupiahHelperText({{ $ind->id }}, quarter)"></p>
                                            @endif

                                            @if($isPercent)
                                                <p x-show="decimalHabitWarning({{ $ind->id }}, quarter)" x-cloak class="text-xs text-warning font-medium">
                                                    Tips: Ketik angka persen langsung (misal ketik <strong>85</strong> untuk 85%, bukan 0,85).
                                                </p>
                                            @endif

                                            <!-- Helper Tools Row: Smart Suggestion & Ratio Calculator & Note -->
                                            <div class="flex flex-wrap items-center gap-2 pt-0.5">
                                                @if($suggestion)
                                                    <button
                                                        type="button"
                                                        x-show="quarter === activeQuarter && canEdit({{ $ind->id }}, quarter)"
                                                        @click="applySuggestion({{ $ind->id }}, '{{ $suggestion['human_value'] }}')"
                                                        title="{{ $suggestion['source_note'] }}"
                                                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 min-h-[36px] rounded-md border border-brand-primary/30 bg-brand-primary/5 hover:bg-brand-primary/10 text-xs font-semibold text-brand-primary transition-colors cursor-pointer"
                                                    >
                                                        <span>Pakai Data Sistem: <strong>{{ $suggestion['display'] }}</strong></span>
                                                    </button>
                                                @endif

                                                @if($ratioMeta)
                                                    <button
                                                        type="button"
                                                        x-show="canEdit({{ $ind->id }}, quarter)"
                                                        @click="calcOpen[{{ $ind->id }}] = !calcOpen[{{ $ind->id }}]"
                                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 min-h-[36px] rounded-md border border-border-default bg-surface hover:bg-surface-muted text-xs font-semibold text-text-secondary hover:text-text-primary transition-colors cursor-pointer"
                                                    >
                                                        <span x-text="calcOpen[{{ $ind->id }}] ? 'Tutup Alat Hitung' : 'Bantu Hitung Otomatis'"></span>
                                                    </button>
                                                @endif

                                                <button
                                                    type="button"
                                                    x-show="canEdit({{ $ind->id }}, quarter)"
                                                    @click="noteOpen[{{ $ind->id }}] = !noteOpen[{{ $ind->id }}]"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 min-h-[36px] rounded-md text-xs font-medium text-text-secondary hover:text-text-primary cursor-pointer"
                                                >
                                                    <span x-text="(realizations[{{ $ind->id }}]?.[quarter]?.notes || noteOpen[{{ $ind->id }}]) ? 'Catatan Bukti' : '+ Tambah Catatan'"></span>
                                                </button>
                                            </div>

                                            <!-- Collapsible Ratio Mini-Calculator -->
                                            @if($ratioMeta)
                                                <div
                                                    x-show="calcOpen[{{ $ind->id }}] && canEdit({{ $ind->id }}, quarter)"
                                                    x-cloak
                                                    class="rounded-md border border-border-default bg-surface p-3 space-y-2.5"
                                                >
                                                    <p class="text-xs font-semibold text-brand-primary">{{ $ratioMeta['hint'] }}</p>
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                                        <div>
                                                            <label class="block text-xs text-text-secondary mb-1">{{ $ratioMeta['num_label'] }}</label>
                                                            <input
                                                                type="text"
                                                                inputmode="decimal"
                                                                x-model="calcNum[{{ $ind->id }}]"
                                                                @input="applyRatioCalc({{ $ind->id }})"
                                                                placeholder="Masukkan angka..."
                                                                class="w-full min-h-[40px] px-2.5 rounded-md border border-border-control bg-surface-raised text-base sm:text-xs font-mono tabular-nums text-text-primary"
                                                            >
                                                        </div>
                                                        <div>
                                                            <label class="block text-xs text-text-secondary mb-1">{{ $ratioMeta['den_label'] }}</label>
                                                            <input
                                                                type="text"
                                                                inputmode="decimal"
                                                                x-model="calcDen[{{ $ind->id }}]"
                                                                @input="applyRatioCalc({{ $ind->id }})"
                                                                placeholder="Masukkan angka..."
                                                                class="w-full min-h-[40px] px-2.5 rounded-md border border-border-control bg-surface-raised text-base sm:text-xs font-mono tabular-nums text-text-primary"
                                                            >
                                                        </div>
                                                    </div>
                                                </div>
                                            @endif

                                            <!-- Optional Note Field -->
                                            <div x-show="noteOpen[{{ $ind->id }}] || (realizations[{{ $ind->id }}]?.[quarter]?.notes ?? '') !== ''" x-cloak>
                                                <input
                                                    type="text"
                                                    name="notes[{{ $ind->id }}]"
                                                    x-model="realizations[{{ $ind->id }}][quarter].notes"
                                                    :readonly="!canEdit({{ $ind->id }}, quarter)"
                                                    placeholder="Tulis keterangan sumber data / bukti singkat (opsional)..."
                                                    class="w-full min-h-[40px] px-3 rounded-md border border-border-default bg-surface text-base sm:text-xs text-text-primary"
                                                >
                                            </div>
                                        @endif

                                        <!-- Link Bukti Pendukung (Opsional — untuk Karyawan & Dokter, termasuk baris omzet otomatis) -->
                                        <div class="pt-1 space-y-1">
                                            <label class="block text-xs font-medium text-text-secondary">
                                                Link Bukti Pendukung (Opsional)
                                            </label>
                                            <div class="flex items-stretch gap-1.5">
                                                <input
                                                    type="url"
                                                    name="evidence_urls[{{ $ind->id }}]"
                                                    x-model="realizations[{{ $ind->id }}][quarter].evidence_url"
                                                    :readonly="!canEditEvidence({{ $ind->id }}, quarter)"
                                                    placeholder="Tempel link Google Drive / foto bukti / sheet (opsional)..."
                                                    class="flex-1 min-w-0 min-h-[40px] px-3 rounded-md border border-border-default bg-surface text-base sm:text-xs text-text-primary focus:border-brand-primary focus:outline-none read-only:bg-surface-muted read-only:text-text-secondary read-only:cursor-not-allowed"
                                                >
                                                <a
                                                    x-show="evidenceLinkHref({{ $ind->id }}, quarter)"
                                                    x-cloak
                                                    :href="evidenceLinkHref({{ $ind->id }}, quarter)"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="inline-flex items-center gap-1 px-2.5 min-h-[40px] rounded-md border border-brand-primary/30 bg-brand-primary/5 hover:bg-brand-primary/10 text-xs font-semibold text-brand-primary whitespace-nowrap shrink-0 transition-colors"
                                                >
                                                    <span>Buka Link &nearr;</span>
                                                </a>
                                            </div>
                                            @error("evidence_urls.{$ind->id}")
                                                <p class="text-xs text-danger font-medium">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>

                                    <!-- Live Achievement Result Box (Col 3) -->
                                    <div class="md:col-span-3 rounded-md bg-surface p-3 border border-border-subtle">
                                        <span class="text-xs text-text-secondary block">Hasil Pencapaian</span>
                                        <template x-if="calcAchievement({{ $ind->id }}, quarter) !== null">
                                            <div class="mt-0.5">
                                                <span
                                                    class="text-base sm:text-lg font-bold font-mono tabular-nums block"
                                                    :class="{
                                                        'text-success': calcAchievement({{ $ind->id }}, quarter) >= 1.0,
                                                        'text-brand-primary': calcAchievement({{ $ind->id }}, quarter) >= 0.85 && calcAchievement({{ $ind->id }}, quarter) < 1.0,
                                                        'text-danger': calcAchievement({{ $ind->id }}, quarter) < 0.85
                                                    }"
                                                    x-text="(calcAchievement({{ $ind->id }}, quarter) * 100).toFixed(1).replace('.', ',') + '%'"
                                                ></span>
                                                <span
                                                    class="text-xs font-semibold"
                                                    :class="{
                                                        'text-success': calcAchievement({{ $ind->id }}, quarter) >= 1.0,
                                                        'text-brand-primary': calcAchievement({{ $ind->id }}, quarter) >= 0.85 && calcAchievement({{ $ind->id }}, quarter) < 1.0,
                                                        'text-danger': calcAchievement({{ $ind->id }}, quarter) < 0.85
                                                    }"
                                                    x-text="calcAchievement({{ $ind->id }}, quarter) >= 1.0 ? 'Target Tercapai' : (calcAchievement({{ $ind->id }}, quarter) >= 0.85 ? 'Hampir Tercapai' : 'Perlu Ditingkatkan')"
                                                ></span>
                                            </div>
                                        </template>
                                        <template x-if="calcAchievement({{ $ind->id }}, quarter) === null">
                                            <span class="text-xs text-text-muted block mt-1">Otomatis dihitung setelah angka diisi</span>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <!-- Sticky Action Bar (Single Atomic Form: Zero Data Loss on Submit) -->
            @if(! $selectedPeriod->isLocked())
                <div class="sticky bottom-3 z-20 rounded-lg border border-border-default bg-surface-raised p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="text-xs text-text-secondary">
                        <span class="font-bold text-text-primary">Triwulan <span x-text="quarter">{{ $activeQuarter }}</span>:</span>
                        Terisi <strong class="font-mono text-text-primary tabular-nums" x-text="filledCount() + '/' + totalIndicatorsCount()">{{ $initialFilledCount }}/{{ $indicators->count() }}</strong> indikator
                        • Estimasi skor <strong class="font-mono text-brand-primary tabular-nums" x-text="totalScorePercent()">{{ $initialScoreDisplay }}</strong>
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                        <button
                            type="submit"
                            @click="submitMode = 'draft'"
                            :disabled="!isOwner && quarter > activeQuarter"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 min-h-[44px] rounded-md border border-border-default bg-surface hover:bg-surface-muted text-xs sm:text-sm font-semibold text-text-primary transition-colors disabled:opacity-50 cursor-pointer"
                        >
                            <span>Simpan Sementara</span>
                        </button>

                        <button
                            type="button"
                            @click="submitConfirmOpen = true"
                            :disabled="!isOwner && quarter > activeQuarter"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 min-h-[44px] rounded-md bg-brand-primary hover:bg-brand-primary-hover text-xs sm:text-sm font-bold text-text-inverse transition-colors disabled:opacity-50 cursor-pointer"
                        >
                            <span>{{ $isOwner ? 'Simpan & Setujui Langsung' : 'Simpan & Kirim ke Owner' }}</span>
                        </button>
                    </div>
                </div>
            @endif
        </form>

        <!-- Confirmation Modal Before Sending to Owner -->
        @if(! $selectedPeriod->isLocked())
            <div
                x-show="submitConfirmOpen"
                x-cloak
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-text-primary/50 p-0 sm:p-4"
            >
                <div
                    @click.away="submitConfirmOpen = false"
                    class="w-full sm:max-w-md max-h-[90dvh] overflow-y-auto rounded-t-lg sm:rounded-lg border border-border-default bg-surface-raised p-5 sm:p-6 space-y-4 shadow-overlay"
                >
                    <div class="flex items-center justify-between gap-3 border-b border-border-default pb-3">
                        <h3 class="text-base font-bold text-text-primary">
                            {{ $isOwner ? 'Konfirmasi Simpan & Setujui' : 'Konfirmasi Kirim KPI ke Owner' }}
                        </h3>
                        <button
                            type="button"
                            @click="submitConfirmOpen = false"
                            class="min-w-[40px] min-h-[40px] inline-flex items-center justify-center rounded-md text-text-muted hover:text-text-primary hover:bg-surface-muted cursor-pointer"
                            aria-label="Tutup konfirmasi"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div class="space-y-3 text-xs">
                        <p class="text-text-secondary leading-relaxed">
                            Ringkasan isian Anda untuk <strong class="text-text-primary">Triwulan <span x-text="quarter"></span></strong>:
                        </p>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div class="rounded-md border border-success/30 bg-success-subtle p-3">
                                <span class="text-xs text-success block">Sudah Terisi</span>
                                <span class="text-xl font-bold font-mono text-success tabular-nums" x-text="filledCount() + ' indikator'"></span>
                            </div>
                            <div class="rounded-md border border-border-default bg-surface p-3">
                                <span class="text-xs text-text-secondary block">Masih Kosong</span>
                                <span class="text-xl font-bold font-mono text-text-primary tabular-nums" x-text="unfilledCount() + ' indikator'"></span>
                            </div>
                        </div>

                        <p class="text-xs text-text-secondary">
                            Link bukti pendukung dilampirkan:
                            <strong class="font-mono text-text-primary tabular-nums" x-text="evidenceFilledCount() + ' dari ' + filledCount()"></strong>
                            indikator terisi (opsional).
                        </p>

                        <div x-show="unfilledCount() > 0" class="rounded-md border border-warning/30 bg-warning-subtle p-3 text-xs text-warning leading-relaxed">
                            Masih ada <strong x-text="unfilledCount()"></strong> indikator yang belum diisi. Anda tetap dapat mengirim indikator yang sudah terisi sekarang, atau pilih <strong>Periksa Lagi</strong> jika ingin melengkapinya dulu.
                        </div>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:items-center justify-end gap-2 pt-3 border-t border-border-default">
                        <button
                            type="button"
                            @click="submitConfirmOpen = false"
                            class="min-h-[44px] px-4 py-2 rounded-md border border-border-default bg-surface hover:bg-surface-muted text-xs font-semibold text-text-secondary cursor-pointer"
                        >
                            Periksa Lagi
                        </button>
                        <button
                            type="button"
                            @click="submitMode = 'submit'; submitConfirmOpen = false; $nextTick(() => $refs.unifiedForm.submit())"
                            class="min-h-[44px] px-5 py-2 rounded-md bg-brand-primary hover:bg-brand-primary-hover text-xs font-bold text-text-inverse cursor-pointer"
                        >
                            {{ $isOwner ? 'Ya, Simpan & Setujui' : 'Ya, Simpan & Kirim Sekarang' }}
                        </button>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
@endsection
