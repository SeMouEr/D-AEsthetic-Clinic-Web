@extends('layouts.kpi', ['title' => 'Pengelolaan & Simulasi Reward KPI — Khusus Owner'])

@section('content')
<div class="space-y-6" x-data="{
    overrideModalOpen: false,
    paramsModalOpen: false,
    positionsModalOpen: false,
    overrideType: 'forfeit_team_bonus',
    overrideUserId: '',
    overrideUnitId: '',
    overrideReason: '',

    openOverrideModal(type, userId = '', unitId = '') {
        this.overrideType = type;
        this.overrideUserId = userId;
        this.overrideUnitId = unitId;
        this.overrideReason = '';
        this.overrideModalOpen = true;
    },
    formatRupiah(val) {
        if (!val && val !== 0) return '';
        const num = parseInt(val.toString().replace(/[^0-9]/g, ''), 10);
        if (isNaN(num)) return '';
        return num.toLocaleString('id-ID');
    },
    parseNumber(val) {
        if (!val && val !== 0) return 0;
        return parseInt(val.toString().replace(/[^0-9]/g, ''), 10) || 0;
    },
    terbilangRingkas(val) {
        const num = this.parseNumber(val);
        if (!num || num === 0) return '';
        if (num >= 1000000000) {
            return (num / 1000000000).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 2 }) + ' Miliar Rp';
        }
        if (num >= 1000000) {
            return (num / 1000000).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 1 }) + ' Juta Rp';
        }
        if (num >= 1000) {
            return (num / 1000).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }) + ' Ribu Rp';
        }
        return num.toLocaleString('id-ID') + ' Rp';
    }
}">
    <x-kpi.owner-workflow-tabs group="hasil" />

    <x-admin.page-header 
        title="Kelola Reward, Tunjangan, & Bonus Tim" 
        description="Perhitungan otomatis tunjangan posisi, pembagian bonus tim klinik, serta cetak slip resmi triwulan."
    >
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <!-- Status Mode Badge -->
                @if($isFinal)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-sm text-xs font-semibold bg-success-subtle text-success border border-success/30">
                        <span class="w-2 h-2 rounded-full bg-success"></span>
                        <span>Reward final (Ditetapkan)</span>
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-sm text-xs font-semibold bg-warning-subtle text-warning border border-warning/30">
                        <span class="w-2 h-2 rounded-full bg-warning animate-pulse"></span>
                        <span>Simulasi reward & bonus</span>
                    </span>
                @endif

                <a 
                    href="{{ route('kpi.print.reward-summary', ['period_id' => $selectedPeriod?->id, 'quarter' => $activeQuarter]) }}"
                    target="_blank"
                    class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-medium rounded-md bg-surface-raised border border-border-default hover:bg-surface-muted text-text-primary transition-colors min-h-[40px]"
                    title="Buka pratinjau dan cetak Dokumen PDF Resmi Rekapitulasi Reward Tim"
                >
                    <svg class="w-4 h-4 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Lihat / Cetak PDF</span>
                </a>

                <button 
                    type="button" 
                    @click="paramsModalOpen = true"
                    class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-medium rounded-md bg-surface-raised border border-border-default hover:bg-surface text-text-primary transition-colors min-h-[40px]"
                >
                    <svg class="w-4 h-4 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                    </svg>
                    <span>Parameter bonus</span>
                </button>

                <button 
                    type="button" 
                    @click="positionsModalOpen = true"
                    class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-medium rounded-md bg-surface-raised border border-border-default hover:bg-surface text-text-primary transition-colors min-h-[40px]"
                >
                    <svg class="w-4 h-4 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                    <span>Plafon & poin jabatan</span>
                </button>

                <button 
                    type="button" 
                    @click="openOverrideModal('forfeit_team_bonus')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-medium rounded-md bg-brand-primary hover:bg-brand-primary/90 text-white transition-colors min-h-[40px]"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span>Penetapan khusus</span>
                </button>
            </div>
        </x-slot:actions>
    </x-admin.page-header>

    <!-- Filter Periode & Triwulan -->
    <div class="bg-surface-raised rounded-lg border border-border-default p-4 sm:p-5">
        <form method="GET" action="{{ route('kpi.kelola.reward') }}" class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <div>
                    <label for="period_id" class="block text-xs font-semibold text-text-secondary mb-1.5">
                        Tahun evaluasi
                    </label>
                    <select 
                        name="period_id" 
                        id="period_id" 
                        onchange="this.form.submit()"
                        class="min-h-[40px] px-3 text-xs bg-surface-raised text-text-primary border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary focus:border-brand-primary font-medium"
                    >
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" {{ $selectedPeriod && $selectedPeriod->id === $p->id ? 'selected' : '' }}>
                                {{ $p->year }} — {{ $p->label }} ({{ $p->status->label() }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="quarter" class="block text-xs font-semibold text-text-secondary mb-1.5">
                        Triwulan dinilai
                    </label>
                    <select 
                        name="quarter" 
                        id="quarter" 
                        onchange="this.form.submit()"
                        class="min-h-[40px] px-3 text-xs bg-surface-raised text-text-primary border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary focus:border-brand-primary font-bold"
                    >
                        @for($q = 1; $q <= 4; $q++)
                            <option value="{{ $q }}" {{ $activeQuarter === $q ? 'selected' : '' }}>
                                Triwulan {{ $q }} (TW {{ $q }}) {{ $selectedPeriod && $selectedPeriod->active_quarter === $q ? '(Aktif)' : '' }}
                            </option>
                        @endfor
                    </select>
                </div>
            </div>

            <div class="text-xs text-text-secondary leading-relaxed sm:text-right space-y-1">
                <span class="block">Periode: <strong class="text-text-primary">{{ $selectedPeriod?->label }}</strong></span>
                <span class="text-xs text-text-muted block">Status: <strong class="text-text-primary">{{ $selectedPeriod?->status->label() }}</strong> (Hanya final setelah periode ditetapkan)</span>
                @if(! $isFinal && $selectedPeriod)
                    <a
                        href="{{ route('kpi.kelola.periode', ['period_id' => $selectedPeriod->id]) }}"
                        class="inline-flex items-center gap-1 text-xs font-bold text-link hover:underline"
                    >
                        <span>Tetapkan &amp; Kunci Periode &rarr;</span>
                    </a>
                @endif
            </div>
        </form>
    </div>

    @if($calculation)
        <!-- Bagian B: Status Pencapaian TW Dinilai (3 Kartu Metrik Utama) -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 items-stretch">
            <!-- 1. Pencapaian Pendapatan TW Dinilai -->
            <div class="rounded-lg border border-border-default bg-surface-raised p-5 flex flex-col justify-between space-y-3">
                <div>
                    <div class="flex items-center justify-between pb-2 border-b border-border-default">
                        <span class="text-xs font-semibold text-text-secondary">
                            Pendapatan TW {{ $activeQuarter }}
                        </span>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-sm text-xs font-semibold {{ $calculation->isRevenueAchieved ? 'bg-success-subtle text-success border border-success/20' : 'bg-danger-subtle text-danger border border-danger/20' }}">
                            @if($calculation->isRevenueAchieved)
                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>Target tercapai</span>
                            @else
                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                                <span>Tidak tercapai</span>
                            @endif
                        </span>
                    </div>

                    <div class="mt-3 space-y-2 font-mono tabular-nums">
                        <div class="flex items-center justify-between text-xs gap-2">
                            <span class="text-text-muted font-sans">Target TW {{ $activeQuarter }}:</span>
                            <span class="font-semibold text-text-primary text-right">
                                {{ \App\Support\KpiFormatHelper::idr(round($revenueTargetQ * 1_000_000)) }}
                                <span class="text-xs text-text-muted font-normal font-sans block sm:inline">({{ \App\Support\KpiFormatHelper::fromMillion($revenueTargetQ) }})</span>
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-xs gap-2">
                            <span class="text-text-muted font-sans">Realisasi TW {{ $activeQuarter }}:</span>
                            <span class="font-bold text-right {{ $calculation->isRevenueAchieved ? 'text-success' : 'text-danger' }}">
                                {{ \App\Support\KpiFormatHelper::idr(round($revenueRealizationQ * 1_000_000)) }}
                                <span class="text-xs font-normal font-sans block sm:inline">({{ \App\Support\KpiFormatHelper::fromMillion($revenueRealizationQ) }})</span>
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-xs pt-2 border-t border-border-default gap-2">
                            <span class="text-text-muted font-sans">Kelebihan di atas target:</span>
                            <span class="font-bold text-brand-primary text-right">
                                {{ \App\Support\KpiFormatHelper::idr(round(max(0, $revenueRealizationQ - $revenueTargetQ) * 1_000_000)) }}
                                <span class="text-xs font-normal font-sans text-text-muted block sm:inline">({{ \App\Support\KpiFormatHelper::fromMillion(max(0, $revenueRealizationQ - $revenueTargetQ)) }})</span>
                            </span>
                        </div>
                    </div>
                </div>

                <p class="text-xs text-text-muted pt-2 border-t border-border-default">
                    Formula: Realisasi kumulatif TW {{ $activeQuarter }} dikurangi realisasi kumulatif TW {{ $activeQuarter - 1 }}.
                </p>
            </div>

            <!-- 2. Evaluasi Ambang Batas 6 Unit Kerja -->
            <div class="rounded-lg border border-border-default bg-surface-raised p-5 flex flex-col justify-between space-y-3">
                <div>
                    <div class="flex items-center justify-between pb-2 border-b border-border-default">
                        <span class="text-xs font-semibold text-text-secondary">
                            Ambang batas 6 unit
                        </span>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-sm text-xs font-semibold {{ $calculation->allUnitsMetMinScore ? 'bg-success-subtle text-success border border-success/20' : 'bg-warning-subtle text-warning border border-warning/20' }}">
                            @if($calculation->allUnitsMetMinScore)
                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>Semua unit memenuhi</span>
                            @else
                                <span>Ada unit &lt; {{ number_format($calculation->minUnitScore * 100, 0) }}%</span>
                            @endif
                        </span>
                    </div>

                    <div class="grid grid-cols-3 gap-2 mt-3 text-center font-mono tabular-nums text-xs">
                        @foreach(['U1', 'U2', 'U3', 'U4', 'U5', 'U6'] as $uCode)
                            @php $uScore = $calculation->unitScores[$uCode] ?? 0.0; @endphp
                            <div class="p-2 rounded-sm border {{ $uScore >= $calculation->minUnitScore ? 'border-success/30 bg-success-subtle/50 text-success' : 'border-danger/30 bg-danger-subtle/50 text-danger font-bold' }}">
                                <span class="block text-xs text-text-muted font-sans font-semibold">{{ $uCode }}</span>
                                <span>{{ number_format($uScore * 100, 1, ',', '.') }}%</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <p class="text-xs text-text-muted pt-2 border-t border-border-default">
                    Syarat cair penuh: Seluruh 6 unit kerja harus memiliki skor minimal ≥ {{ number_format($calculation->minUnitScore * 100, 0) }}%.
                </p>
            </div>

            <!-- 3. Status Bonus Tim & Nilai Pool Bonus -->
            <div class="rounded-lg border border-border-default bg-surface-raised p-5 flex flex-col justify-between space-y-3">
                <div>
                    <div class="flex items-center justify-between pb-2 border-b border-border-default">
                        <span class="text-xs font-semibold text-text-secondary">
                            Status bonus tim klinik
                        </span>
                        @php
                            $statusBadgeClass = match($calculation->bonusStatus) {
                                'Cair penuh' => 'bg-success-subtle text-success border-success/30',
                                'Cair sebagian' => 'bg-brand-primary/10 text-brand-primary border-brand-primary/30',
                                default => 'bg-danger-subtle text-danger border-danger/30',
                            };
                        @endphp
                        <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-semibold border {{ $statusBadgeClass }}">
                            {{ $calculation->bonusStatus }}
                        </span>
                    </div>

                    <div class="mt-3">
                        <span class="text-xs text-text-muted block">Total pool bonus tersedia:</span>
                        <div class="flex items-baseline gap-2 mt-0.5">
                            <span class="text-2xl sm:text-3xl font-bold font-mono tabular-nums text-text-primary block">
                                Rp {{ number_format($calculation->poolBonusIdr, 0, ',', '.') }}
                            </span>
                            @if($calculation->poolBonusIdr > 0)
                                <span class="text-xs font-semibold text-brand-primary font-sans">
                                    ({{ \App\Support\KpiFormatHelper::compact($calculation->poolBonusIdr) }})
                                </span>
                            @endif
                        </div>
                        <span class="text-xs text-text-secondary block mt-1 font-mono tabular-nums">
                            Total poin pembagi bonus: <strong class="text-text-primary">{{ number_format($calculation->totalWeightedPoints, 2) }}</strong> poin
                        </span>
                    </div>
                </div>

                <p class="text-xs text-text-muted pt-2 border-t border-border-default">
                    Formula: ({{ $calculation->bonusPercentRevenue * 100 }}% Omzet + {{ $calculation->bonusPercentExcess * 100 }}% Kelebihan) × {{ $calculation->bonusStatus === 'Cair sebagian' ? ($calculation->partialShareFactor * 100) . '%' : '100%' }}.
                </p>
            </div>
        </div>

        <!-- Bagian C: Tabel Rekapitulasi Pembagian Reward Karyawan -->
        <div class="bg-surface-raised rounded-lg border border-border-default overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-border-default flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-text-primary">
                        Daftar pembagian reward karyawan (TW {{ $activeQuarter }})
                    </h3>
                    <p class="text-xs text-text-secondary mt-0.5">
                        Rincian tunjangan kinerja dan bagian bonus tim per staf pelaksana. Pemilik klinik tidak masuk dalam alokasi tim.
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-surface-muted text-text-secondary text-xs font-semibold border-b border-border-default">
                        <tr>
                            <th class="px-3 py-3 w-10 text-center whitespace-nowrap">No</th>
                            <th class="px-4 py-3 min-w-[200px] whitespace-nowrap">Nama karyawan</th>
                            <th class="px-3 py-3 min-w-[170px] whitespace-nowrap">Unit / jabatan</th>
                            <th class="px-3 py-3 text-right whitespace-nowrap">Capaian (%)</th>
                            <th class="px-3 py-3 text-center whitespace-nowrap">Predikat</th>
                            <th class="px-2.5 py-3 text-center whitespace-nowrap">Porsi Tunjangan</th>
                            <th class="px-3 py-3 text-right whitespace-nowrap">Plafon (Rp)</th>
                            <th class="px-3 py-3 text-right font-semibold text-text-primary whitespace-nowrap">Tunjangan (Rp)</th>
                            <th class="px-2.5 py-3 text-right text-text-muted whitespace-nowrap">Poin Dasar</th>
                            <th class="px-2.5 py-3 text-right text-text-muted whitespace-nowrap">Poin Pembagi</th>
                            <th class="px-3 py-3 text-right font-semibold text-brand-primary whitespace-nowrap">Bonus tim (Rp)</th>
                            <th class="px-4 py-3 text-right font-semibold text-success whitespace-nowrap">Total reward</th>
                            <th class="px-3 py-3 text-center whitespace-nowrap">Status / catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-default">
                        @forelse($calculation->employeeRewards as $idx => $r)
                            <tr class="hover:bg-surface-muted/40 transition-colors {{ $r->predicate === 'Kurang' ? 'bg-danger-subtle/30' : '' }}">
                                <td class="px-3 py-3 font-mono tabular-nums text-center text-text-muted whitespace-nowrap">
                                    {{ $idx + 1 }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <p class="font-semibold text-text-primary">{{ $r->name }}</p>
                                    @if($r->qualification)
                                        <span class="text-xs text-text-muted block mt-0.5">
                                            Kualifikasi: {{ $r->qualification === 'perawat_bidan' ? 'Perawat / Bidan' : 'Non-Medis' }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-text-secondary whitespace-nowrap">
                                    <span class="font-medium block text-text-primary">{{ $r->positionTitle }}</span>
                                    <span class="inline-flex items-center px-1.5 py-0.5 mt-0.5 rounded-sm bg-brand-primary/10 text-brand-primary text-xs font-mono font-semibold">{{ $r->unitCode }}</span>
                                </td>
                                <td class="px-3 py-3 text-right font-mono tabular-nums font-semibold text-text-primary whitespace-nowrap">
                                    {{ number_format($r->score * 100, 1, ',', '.') }}%
                                </td>
                                <td class="px-3 py-3 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-sm text-xs font-semibold {{ $r->score >= 1.0 ? 'bg-success-subtle text-success border border-success/30' : ($r->score >= 0.85 ? 'bg-brand-primary/10 text-brand-primary border border-brand-primary/30' : ($r->score >= 0.70 ? 'bg-warning-subtle text-warning border border-warning/30' : 'bg-danger-subtle text-danger border border-danger/30')) }}">
                                        {{ $r->predicate }}
                                    </span>
                                </td>
                                <td class="px-2.5 py-3 text-center font-mono tabular-nums font-bold text-text-primary whitespace-nowrap">
                                    {{ number_format($r->predicateFactor * 100, 0) }}%
                                </td>
                                <td class="px-3 py-3 text-right font-mono tabular-nums text-text-muted whitespace-nowrap">
                                    {{ number_format($r->allowanceCapIdr, 0, ',', '.') }}
                                </td>
                                <td class="px-3 py-3 text-right font-mono tabular-nums font-semibold text-text-primary whitespace-nowrap">
                                    {{ number_format($r->allowanceIdr, 0, ',', '.') }}
                                </td>
                                <td class="px-2.5 py-3 text-right font-mono tabular-nums text-text-muted whitespace-nowrap">
                                    {{ number_format($r->baseBonusPoints, 1) }}
                                </td>
                                <td class="px-2.5 py-3 text-right font-mono tabular-nums text-text-muted whitespace-nowrap">
                                    {{ number_format($r->weightedBonusPoints, 2) }}
                                </td>
                                <td class="px-3 py-3 text-right font-mono tabular-nums font-semibold text-brand-primary whitespace-nowrap">
                                    {{ number_format($r->bonusShareIdr, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums font-bold text-success text-sm whitespace-nowrap">
                                    Rp {{ number_format($r->totalRewardIdr, 0, ',', '.') }}
                                </td>
                                <td class="px-3 py-3 text-center text-xs whitespace-nowrap">
                                    @if($r->overrideNote)
                                        <span class="inline-flex items-center whitespace-nowrap px-2 py-0.5 rounded-sm bg-warning-subtle text-warning border border-warning/30 font-semibold text-xs" title="{{ $r->overrideNote }}">
                                            Keputusan Owner
                                        </span>
                                    @elseif($r->predicate === 'Kurang')
                                        <span class="inline-flex items-center whitespace-nowrap text-danger font-medium text-xs">Kurang (0)</span>
                                    @else
                                        <span class="text-text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" class="px-4 py-8 text-center text-text-muted">
                                    Belum ada data karyawan aktif pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-surface-raised font-bold border-t-2 border-border-default text-text-primary">
                        <tr>
                            <td colspan="7" class="px-4 py-3 text-right text-xs font-semibold text-text-secondary whitespace-nowrap">
                                Total akumulasi (TW {{ $activeQuarter }}):
                            </td>
                            <td class="px-3 py-3 text-right font-mono tabular-nums text-sm text-text-primary whitespace-nowrap">
                                Rp {{ number_format($totalAllowanceIdr, 0, ',', '.') }}
                            </td>
                            <td colspan="2" class="px-2.5 py-3 text-right font-mono tabular-nums text-text-muted whitespace-nowrap">
                                {{ number_format($calculation->totalWeightedPoints, 2) }} Poin
                            </td>
                            <td class="px-3 py-3 text-right font-mono tabular-nums text-sm text-brand-primary whitespace-nowrap">
                                Rp {{ number_format($totalBonusIdr, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono tabular-nums text-base text-success whitespace-nowrap">
                                Rp {{ number_format($totalRewardIdr, 0, ',', '.') }}
                            </td>
                            <td class="px-3 py-3 text-center text-xs text-text-muted font-normal whitespace-nowrap">
                                Terbagi Penuh (100%)
                            </td>
                        </tr>
                        <tr class="bg-surface-raised border-t border-border-default text-xs">
                            <td colspan="7" class="px-4 py-2.5 text-right font-medium text-text-secondary whitespace-nowrap">
                                Porsi total reward terhadap pendapatan realisasi TW {{ $activeQuarter }}:
                            </td>
                            <td colspan="6" class="px-4 py-2.5 text-left font-mono tabular-nums font-bold text-text-primary whitespace-nowrap">
                                {{ $totalRewardPercentageOfRevenue }}% dari omzet TW {{ $activeQuarter }} (Rp {{ number_format($revenueRealizationQ * 1000000, 0, ',', '.') }})
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif

    <!-- Bagian D: Riwayat Penetapan Khusus Aktif -->
    @if($overrides->isNotEmpty())
        <div class="bg-surface-raised rounded-lg border border-border-default p-5 space-y-3">
            <h3 class="text-sm font-semibold text-text-primary flex items-center gap-2">
                <svg class="w-4 h-4 text-warning" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span>Catatan penetapan khusus owner aktif (TW {{ $activeQuarter }})</span>
            </h3>

            <div class="divide-y divide-border-default">
                @foreach($overrides as $o)
                    <div class="py-2.5 flex items-center justify-between text-xs gap-3">
                        <div>
                            <span class="font-semibold text-text-primary">
                                {{ $o->employee ? $o->employee->name : ($o->unit ? 'Unit: ' . $o->unit->name : 'Umum') }}
                            </span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-semibold {{ $o->type === 'ktd_infus' ? 'bg-danger-subtle text-danger border border-danger/30' : 'bg-warning-subtle text-warning border border-warning/30' }}">
                                {{ $o->type === 'ktd_infus' ? 'KTD infus (Faktor 0)' : 'Hak bonus tim hangus' }}
                            </span>
                            <p class="text-xs text-text-secondary mt-0.5">
                                Alasan: "{{ $o->reason }}" • Oleh: {{ $o->setter?->name ?? 'Owner' }} ({{ $o->created_at->format('d/m/Y') }})
                            </p>
                        </div>

                        <form method="POST" action="{{ route('kpi.kelola.reward.override.destroy', $o) }}" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan penyesuaian khusus ini?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs text-danger font-semibold hover:underline">
                                Hapus
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Bagian E: Teks 7 Ketentuan Resmi Reward Klinik -->
    <div class="bg-surface-raised rounded-lg border border-border-default p-5 sm:p-6 space-y-4">
        <div class="border-b border-border-default pb-3">
            <h3 class="text-sm font-semibold text-text-primary flex items-center gap-2">
                <svg class="w-5 h-5 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Ketentuan penilaian & pembayaran reward kinerja (D'Aesthetic Clinic by dr. Eny)</span>
            </h3>
            <p class="text-xs text-text-secondary mt-0.5">
                Klausul resmi pedoman evaluasi kinerja triwulanan sesuai dokumen rencana induk klinik.
            </p>
        </div>

        <ol class="list-decimal list-inside space-y-2 text-xs text-text-secondary leading-relaxed">
            <li><strong>Penilaian & Pembayaran:</strong> Dilakukan per triwulan setelah laporan KPI resmi ditetapkan oleh Owner / Dokter Penanggung Jawab (dr. Ummi Hani).</li>
            <li><strong>Tunjangan Posisi:</strong> Tetap dibayarkan sesuai predikat kinerja individu/unit masing-masing, meskipun target pendapatan klinik belum tercapai.</li>
            <li><strong>Bonus Tim Klinik:</strong> Berstatus <em>Cair penuh</em> jika target omzet tercapai dan seluruh 6 unit kerja memenuhi skor minimal (≥ 100%); <em>Cair sebagian</em> (50%) jika target omzet tercapai namun ada unit kerja yang belum memenuhi skor minimal; atau <em>Tidak cair</em> jika target omzet klinik tidak tercapai.</li>
            <li><strong>Predikat Kurang:</strong> Karyawan atau unit yang memperoleh predikat "Kurang" tidak berhak mendapatkan tunjangan kinerja maupun bagian bonus tim (faktor predikat = 0).</li>
            <li><strong>Insiden KTD Infus:</strong> Perawat atau Bidan yang mengalami Kejadian Tidak Diharapkan (KTD) pada tindakan infus pada triwulan yang dinilai, secara otomatis memperoleh faktor predikat 0 (tunjangan & bonus gugur).</li>
            <li><strong>Pelanggaran Berat:</strong> Unit kerja atau staf yang mengalami KTD serius atau pelanggaran SOP berat dapat dibatalkan hak bonus timnya melalui keputusan penyesuaian khusus tertulis oleh Owner.</li>
            <li><strong>Contoh Plafon & Poin:</strong> Seluruh plafon rupiah, poin jabatan, dan persentase bonus merupakan contoh acuan yang ditetapkan dan dapat disesuaikan sewaktu-waktu oleh Owner.</li>
        </ol>
    </div>

    <!-- MODAL PARAMETER BONUS TIM -->
    <div 
        x-show="paramsModalOpen" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-text-primary/50 flex items-center justify-center p-4"
    >
        <div 
            @click.away="paramsModalOpen = false" 
            class="bg-surface-raised rounded-lg border border-border-default shadow-overlay max-w-md w-full p-6 space-y-4"
        >
            <div class="flex items-center justify-between border-b border-border-default pb-3">
                <h3 class="text-sm font-semibold text-text-primary">
                    Ubah parameter bonus tim
                </h3>
                <button type="button" @click="paramsModalOpen = false" class="text-text-muted hover:text-text-primary p-1 rounded hover:bg-surface-muted transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form action="{{ route('kpi.kelola.reward.parameters') }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="_human_scale" value="1">
                <input type="hidden" name="period_id" value="{{ $selectedPeriod?->id }}">

                <div>
                    <label class="block text-xs font-semibold text-text-secondary mb-1.5">
                        Persentase Bonus dari Omzet Klinik (%)
                    </label>
                    <div class="relative">
                        <input 
                            type="text" 
                            inputmode="decimal"
                            name="bonus_percent_revenue" 
                            value="{{ \App\Support\KpiFormatHelper::toHumanInputDisplay($rewardParams?->bonus_percent_revenue ?? 0.02, '%') }}" 
                            required
                            class="w-full min-h-[44px] pl-3 pr-10 text-base sm:text-xs font-mono tabular-nums font-bold bg-surface-raised text-text-primary border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary focus:border-brand-primary"
                        />
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted">%</span>
                    </div>
                    <p class="text-xs text-text-muted mt-1">Contoh: ketik <strong>2</strong> untuk 2% dari omzet triwulan.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text-secondary mb-1.5">
                        Persentase Bonus Tambahan jika Melebihi Target (%)
                    </label>
                    <div class="relative">
                        <input 
                            type="text" 
                            inputmode="decimal"
                            name="bonus_percent_excess" 
                            value="{{ \App\Support\KpiFormatHelper::toHumanInputDisplay($rewardParams?->bonus_percent_excess ?? 0.10, '%') }}" 
                            required
                            class="w-full min-h-[44px] pl-3 pr-10 text-base sm:text-xs font-mono tabular-nums font-bold bg-surface-raised text-text-primary border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary focus:border-brand-primary"
                        />
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted">%</span>
                    </div>
                    <p class="text-xs text-text-muted mt-1">Contoh: ketik <strong>10</strong> untuk 10% dari selisih lebih omzet.</p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-text-secondary mb-1.5">
                            Skor Minimal Unit (%)
                        </label>
                        <div class="relative">
                            <input 
                                type="text" 
                                inputmode="decimal"
                                name="min_unit_score" 
                                value="{{ \App\Support\KpiFormatHelper::toHumanInputDisplay($rewardParams?->min_unit_score ?? 1.00, '%') }}" 
                                required
                                class="w-full min-h-[44px] pl-3 pr-10 text-base sm:text-xs font-mono tabular-nums font-bold bg-surface-raised text-text-primary border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary focus:border-brand-primary"
                            />
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted">%</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-text-secondary mb-1.5">
                            Porsi Cair Sebagian (%)
                        </label>
                        <div class="relative">
                            <input 
                                type="text" 
                                inputmode="decimal"
                                name="partial_share" 
                                value="{{ \App\Support\KpiFormatHelper::toHumanInputDisplay($rewardParams?->partial_share ?? 0.50, '%') }}" 
                                required
                                class="w-full min-h-[44px] pl-3 pr-10 text-base sm:text-xs font-mono tabular-nums font-bold bg-surface-raised text-text-primary border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary focus:border-brand-primary"
                            />
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted">%</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-border-default">
                    <button type="button" @click="paramsModalOpen = false" class="px-4 py-2 text-xs font-medium rounded-md bg-surface-raised hover:bg-surface text-text-secondary border border-border-default min-h-[40px]">Batal</button>
                    <button type="submit" class="px-4 py-2 text-xs font-medium rounded-md bg-brand-primary hover:bg-brand-primary/90 text-white min-h-[40px]">Simpan parameter</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL PLAFON & POIN JABATAN -->
    <div 
        x-show="positionsModalOpen" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-text-primary/50 flex items-center justify-center p-4"
    >
        <div 
            @click.away="positionsModalOpen = false" 
            class="bg-surface-raised rounded-lg border border-border-default shadow-overlay max-w-lg w-full p-6 space-y-4"
        >
            <div class="flex items-center justify-between border-b border-border-default pb-3">
                <h3 class="text-sm font-semibold text-text-primary">
                    Plafon tunjangan & poin bonus jabatan
                </h3>
                <button type="button" @click="positionsModalOpen = false" class="text-text-muted hover:text-text-primary p-1 rounded hover:bg-surface-muted transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form action="{{ route('kpi.kelola.reward.positions') }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="period_id" value="{{ $selectedPeriod?->id }}">

                <div class="max-h-72 overflow-y-auto space-y-3 pr-1 divide-y divide-border-default">
                    @foreach($rewardPositions as $idx => $pos)
                        <div class="pt-2.5 first:pt-0 space-y-1.5">
                            <input type="hidden" name="positions[{{ $idx }}][id]" value="{{ $pos->id }}">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-text-primary">{{ $pos->title }}</span>
                                <span class="text-xs text-text-muted font-mono">{{ $pos->code }}</span>
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                <div x-data="{ capVal: '{{ number_format($pos->allowance_cap_idr, 0, ',', '.') }}' }">
                                    <label class="block text-xs text-text-muted mb-1">Plafon tunjangan (Rp)</label>
                                    <div class="relative">
                                        <span class="absolute left-2.5 top-2 text-xs text-text-muted font-mono font-bold">Rp</span>
                                        <input 
                                            type="text" 
                                            inputmode="numeric"
                                            name="positions[{{ $idx }}][allowance_cap_idr]" 
                                            :value="capVal" 
                                            @input="
                                                const el = $event.target;
                                                const cursor = el.selectionStart;
                                                const oldLength = el.value.length;
                                                const n = parseNumber(el.value);
                                                capVal = n > 0 ? formatRupiah(n) : '';
                                                el.value = capVal;
                                                const newLength = capVal.length;
                                                const newCursor = Math.max(0, cursor + (newLength - oldLength));
                                                try { el.setSelectionRange(newCursor, newCursor); } catch(e) {}
                                            "
                                            required
                                            class="w-full min-h-[36px] pl-8 pr-2.5 text-xs font-mono tabular-nums font-bold bg-surface-raised border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary"
                                        />
                                    </div>
                                    <template x-if="parseNumber(capVal) > 0">
                                        <p class="text-xs font-mono text-brand-primary font-semibold mt-0.5" x-text="terbilangRingkas(capVal)"></p>
                                    </template>
                                </div>
                                <div>
                                    <label class="block text-xs text-text-muted mb-1">Poin bonus</label>
                                    <input 
                                        type="number" 
                                        step="0.1" 
                                        name="positions[{{ $idx }}][bonus_points]" 
                                        value="{{ $pos->bonus_points }}" 
                                        required
                                        class="w-full min-h-[36px] px-2.5 text-xs font-mono tabular-nums font-bold bg-surface-raised border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary"
                                    />
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-border-default">
                    <button type="button" @click="positionsModalOpen = false" class="px-4 py-2 text-xs font-medium rounded-md bg-surface-raised hover:bg-surface text-text-secondary border border-border-default min-h-[40px]">Batal</button>
                    <button type="submit" class="px-4 py-2 text-xs font-medium rounded-md bg-brand-primary hover:bg-brand-primary/90 text-white min-h-[40px]">Simpan plafon & poin</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL OVERRIDE OWNER -->
    <div 
        x-show="overrideModalOpen" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-text-primary/50 flex items-center justify-center p-4"
    >
        <div 
            @click.away="overrideModalOpen = false" 
            class="bg-surface-raised rounded-lg border border-border-default shadow-overlay max-w-md w-full p-6 space-y-4"
        >
            <div class="flex items-center justify-between border-b border-border-default pb-3">
                <h3 class="text-sm font-semibold text-danger flex items-center gap-2">
                    <svg class="w-5 h-5 text-danger" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span>Penyesuaian khusus reward</span>
                </h3>
                <button type="button" @click="overrideModalOpen = false" class="text-text-muted hover:text-text-primary p-1 rounded hover:bg-surface-muted transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form action="{{ route('kpi.kelola.reward.override') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="period_id" value="{{ $selectedPeriod?->id }}">
                <input type="hidden" name="quarter" value="{{ $activeQuarter }}">

                <div>
                    <label class="block text-xs font-semibold text-text-secondary mb-1.5">Jenis penyesuaian khusus</label>
                    <select 
                        name="type" 
                        x-model="overrideType" 
                        required
                        class="w-full min-h-[40px] px-3 text-xs bg-surface-raised text-text-primary border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary focus:border-brand-primary font-bold"
                    >
                        <option value="forfeit_team_bonus">Pembatalan hak bonus tim (Ketentuan 6)</option>
                        <option value="ktd_infus">Insiden KTD infus - Faktor menjadi 0 (Ketentuan 5)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text-secondary mb-1.5">Pilih karyawan target</label>
                    <select 
                        name="employee_user_id" 
                        x-model="overrideUserId"
                        class="w-full min-h-[40px] px-3 text-xs bg-surface-raised text-text-primary border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary focus:border-brand-primary"
                    >
                        <option value="">-- Pilih karyawan (Opsional jika unit) --</option>
                        @foreach($allStaff as $s)
                            <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->kpiProfile?->unit?->code }} - {{ $s->kpiProfile?->position }})</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="overrideType === 'forfeit_team_bonus'">
                    <label class="block text-xs font-semibold text-text-secondary mb-1.5">Atau pilih unit kerja (Bonus unit hangus)</label>
                    <select 
                        name="unit_id" 
                        x-model="overrideUnitId"
                        class="w-full min-h-[40px] px-3 text-xs bg-surface-raised text-text-primary border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary focus:border-brand-primary"
                    >
                        <option value="">-- Pilih unit kerja (Opsional jika individu) --</option>
                        @foreach($allUnits as $u)
                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->code }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text-secondary mb-1.5">
                        Alasan penyesuaian khusus <span class="text-danger">*</span>
                    </label>
                    <textarea 
                        name="reason" 
                        rows="3" 
                        required
                        x-model="overrideReason"
                        placeholder="Contoh: Terjadi komplikasi insiden tertusuk jarum/KTD infus pada tanggal..."
                        class="w-full px-3 py-2 text-xs bg-surface-raised text-text-primary border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-danger focus:border-danger leading-relaxed"
                    ></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-border-default">
                    <button type="button" @click="overrideModalOpen = false" class="px-4 py-2 text-xs font-medium rounded-md bg-surface-raised hover:bg-surface text-text-secondary border border-border-default min-h-[40px]">Batal</button>
                    <button type="submit" class="px-4 py-2 text-xs font-medium rounded-md bg-danger hover:bg-danger/90 text-white min-h-[40px]">Simpan penyesuaian</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
