@extends('layouts.kpi', ['title' => 'Rekapitulasi & Peringkat Capaian KPI — Khusus Owner'])

@section('content')
<div class="space-y-6" x-data="kpiRekapView()">
    <x-kpi.owner-workflow-tabs group="hasil" />

    <x-admin.page-header 
        title="Rapor Capaian & Peringkat Kinerja" 
        description="Perbandingan capaian keseluruhan Klinik, 6 Unit Kerja, serta evaluasi individu Terapis Beautician."
    >
        <x-slot:actions>
            <div class="flex items-center gap-2">
                <a 
                    href="{{ route('kpi.print.recap', ['period_id' => $selectedPeriod?->id, 'quarter' => $activeQuarter]) }}"
                    target="_blank"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold rounded-md bg-surface-raised border border-border-default hover:bg-surface-muted text-text-primary transition-colors min-h-[40px]"
                    title="Buka pratinjau dan cetak Dokumen PDF Resmi Rekapitulasi Capaian & Peringkat"
                >
                    <svg class="w-4 h-4 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Lihat / Cetak PDF</span>
                </a>

                <a 
                    href="{{ route('kpi.kelola.monitoring', ['period_id' => $selectedPeriod?->id, 'quarter' => $activeQuarter]) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold rounded-md bg-surface-raised border border-border-default hover:bg-surface-muted text-text-primary transition-colors min-h-[40px]"
                >
                    <svg class="w-4 h-4 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    <span>Monitoring Klinik 28 Indikator &rarr;</span>
                </a>
            </div>
        </x-slot:actions>
    </x-admin.page-header>

    <!-- Filter Periode & Triwulan -->
    <div class="bg-surface-raised rounded-lg border border-border-default p-4 sm:p-5">
        <form method="GET" action="{{ route('kpi.kelola.rekap') }}" class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <div>
                    <label for="period_id" class="block text-xs font-bold text-text-muted uppercase tracking-wider mb-1">
                        Tahun Evaluasi
                    </label>
                    <select 
                        name="period_id" 
                        id="period_id" 
                        onchange="this.form.submit()"
                        class="h-9 px-3 text-xs bg-surface-raised text-text-primary border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary focus:border-brand-primary font-medium"
                        class="min-h-[40px] px-3 text-base sm:text-xs bg-surface-raised text-text-primary border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary focus:border-brand-primary font-medium"
                    >
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" {{ $selectedPeriod && $selectedPeriod->id === $p->id ? 'selected' : '' }}>
                                {{ $p->year }} — {{ $p->label }} ({{ $p->status->label() }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="quarter" class="block text-xs font-bold text-text-muted uppercase tracking-wider mb-1">
                        Triwulan Dinilai
                    </label>
                    <select 
                        name="quarter" 
                        id="quarter" 
                        onchange="this.form.submit()"
                        class="h-9 px-3 text-xs bg-surface-raised text-text-primary border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary focus:border-brand-primary font-bold"
                        class="min-h-[40px] px-3 text-base sm:text-xs bg-surface-raised text-text-primary border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary focus:border-brand-primary font-bold"
                    >
                        @for($q = 1; $q <= 4; $q++)
                            <option value="{{ $q }}" {{ $activeQuarter === $q ? 'selected' : '' }}>
                                Triwulan {{ $q }} (TW {{ $q }}) {{ $selectedPeriod && $selectedPeriod->active_quarter === $q ? '(Aktif)' : '' }}
                            </option>
                        @endfor
                    </select>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <span class="inline-flex items-center px-3 py-1.5 rounded-sm text-xs font-semibold bg-surface-muted text-text-secondary border border-border-default">
                    Status Periode: <strong class="ml-1 text-text-primary">{{ $selectedPeriod?->status->label() }}</strong>
                </span>
            </div>
        </form>
    </div>

    <!-- Ringkasan 4 Kartu Metrik -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Skor Total Klinik -->
        <div class="p-5 rounded-lg border border-border-default bg-surface-raised space-y-2">
            <span class="text-xs font-bold uppercase tracking-wider text-brand-primary block">
                Total Capaian Klinik
            </span>
            <div class="flex items-baseline justify-between">
                <span class="text-3xl font-bold font-mono text-text-primary tabular-nums">
                    {{ $clinicScore ? number_format($clinicScore->finalScore * 100, 1) . '%' : '—' }}
                </span>
                <span class="text-xs font-bold font-sans {{ ($clinicScore?->finalScore ?? 0) >= 1.0 ? 'text-success' : 'text-brand-primary' }}">
                    {{ $clinicScore?->predicate ?? '—' }}
                </span>
            </div>
            <p class="text-xs text-text-muted">
                Dokter Penanggung Jawab / Pimpinan Klinik
            </p>
        </div>

        <!-- Rata-rata Skor 6 Unit Kerja -->
        <div class="p-5 rounded-lg border border-border-default bg-surface-raised space-y-2">
            <span class="text-xs font-bold uppercase tracking-wider text-text-secondary block">
                Rata-rata Skor 6 Unit
            </span>
            <div class="flex items-baseline justify-between">
                <span class="text-3xl font-bold font-mono text-text-primary tabular-nums">
                    {{ number_format($averageUnitScore * 100, 1) }}%
                </span>
                <span class="text-xs font-bold font-sans {{ $averageUnitScore >= 1.0 ? 'text-success' : ($averageUnitScore >= 0.85 ? 'text-brand-primary' : 'text-danger') }}">
                    {{ $averageUnitPredicate }}
                </span>
            </div>
            <p class="text-xs text-text-muted">
                Rata-rata capaian 6 unit kerja pelaksana
            </p>
        </div>

        <!-- Unit Terbaik -->
        @php
            $bestUnit = $rankings->firstWhere('type', 'unit');
        @endphp
        <div class="p-5 rounded-lg border border-border-default bg-surface-raised space-y-2">
            <span class="text-xs font-bold uppercase tracking-wider text-success block">
                Unit Kinerja Tertinggi (#1)
            </span>
            <div>
                <span class="text-lg font-bold text-text-primary block truncate">
                    {{ $bestUnit?->name ?? '—' }}
                </span>
                <span class="text-xs font-mono font-bold text-success tabular-nums">
                    {{ $bestUnit ? number_format($bestUnit->score * 100, 1) . '% (' . $bestUnit->predicate . ')' : '—' }}
                </span>
            </div>
            <p class="text-xs text-text-muted truncate">
                {{ $bestUnit?->subtitle ?? 'Unit Kerja' }}
            </p>
        </div>

        <!-- Beautician Terbaik -->
        @php
            $bestBeautician = $rankings->firstWhere('type', 'individual');
        @endphp
        <div class="p-5 rounded-lg border border-border-default bg-surface-raised space-y-2">
            <span class="text-xs font-bold uppercase tracking-wider text-brand-primary block">
                Beautician Terbaik (#1)
            </span>
            <div>
                <span class="text-lg font-bold text-text-primary block truncate">
                    {{ $bestBeautician?->name ?? '—' }}
                </span>
                <span class="text-xs font-mono font-bold text-brand-primary tabular-nums">
                    {{ $bestBeautician ? number_format($bestBeautician->score * 100, 1) . '% (' . $bestBeautician->predicate . ')' : '—' }}
                </span>
            </div>
            <p class="text-xs text-text-muted truncate">
                {{ $bestBeautician?->subtitle ?? 'Terapis Beautician' }}
            </p>
        </div>
    </div>

    <!-- Grafik Visualisasi ApexCharts -->
    <div class="bg-surface-raised rounded-lg border border-border-default p-5 sm:p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-border-default/60 pb-3">
            <div>
                <h3 class="text-base font-bold text-text-primary">
                    Visualisasi Perbandingan Skor Kinerja
                </h3>
                <p class="text-xs text-text-secondary mt-0.5">
                    Grafik perbandingan skor triwulan {{ $activeQuarter }} untuk Klinik dan 6 Unit Kerja terhadap target 100%.
                </p>
            </div>
            <div class="flex items-center gap-3 text-xs">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 text-xs">
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-success"></span> ≥100% Sangat Baik</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-brand-primary"></span> 85-99% Baik</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-warning"></span> 70-84% Cukup</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-danger"></span> &lt;70% Kurang</span>
            </div>
        </div>

        <div id="kpi-rekap-chart" class="w-full h-72"></div>
    </div>

    <!-- Tabel Rekapitulasi Lengkap -->
    <div class="bg-surface-raised rounded-lg border border-border-default overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-border-default/60">
            <h3 class="text-base font-bold text-text-primary">
                Tabel Rekapitulasi Skor & Peringkat (TW {{ $activeQuarter }})
            </h3>
            <p class="text-xs text-text-secondary mt-0.5">
                Kompilasi resmi performa Klinik, 6 Unit Kerja, rata-rata unit, dan evaluasi individu Beautician.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-surface-muted text-text-secondary border-b border-border-default text-xs font-semibold">
                    <tr>
                        <th class="px-4 py-3 w-16 text-center">Tipe</th>
                        <th class="px-4 py-3 min-w-[200px]">Entitas / lembar evaluasi</th>
                        <th class="px-4 py-3 min-w-[200px]">Unit Kerja / Nama Staf</th>
                        <th class="px-3 py-3">Penanggung jawab / jabatan</th>
                        <th class="px-3 py-3 text-center">Kualifikasi</th>
                        <th class="px-3 py-3 text-right">Indikator</th>
                        <th class="px-3 py-3 text-right">Capaian (%)</th>
                        <th class="px-3 py-3 text-center">Predikat</th>
                        <th class="px-3 py-3 text-center w-20">Peringkat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-default/60">
                    <!-- 1. Baris Klinik -->
                    @if($clinicScore)
                        <tr class="bg-brand-primary/5 font-semibold">
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-sm text-xs font-bold bg-brand-primary text-white">KLINIK</span>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-bold text-text-primary text-sm">D'Aesthetic Clinic</p>
                                <span class="text-xs text-text-muted">Monitoring 28 Indikator Agregat</span>
                            </td>
                            <td class="px-3 py-3 text-text-primary">
                                dr. Ummi Hani (Pimpinan Klinik)
                            </td>
                            <td class="px-3 py-3 text-center text-text-muted">—</td>
                            <td class="px-3 py-3 text-right font-mono tabular-nums">{{ $clinicScore->filledCount }}/{{ $clinicScore->totalActiveIndicators }}</td>
                            <td class="px-3 py-3 text-right font-mono font-bold text-sm text-brand-primary tabular-nums">
                                {{ number_format($clinicScore->finalScore * 100, 1) }}%
                            </td>
                            <td class="px-3 py-3 text-center whitespace-nowrap">
                                <span class="inline-flex items-center whitespace-nowrap px-2.5 py-0.5 rounded-sm text-xs font-semibold {{ $clinicScore->finalScore >= 1.0 ? 'bg-success-subtle text-success border border-success/30' : 'bg-brand-primary/10 text-brand-primary border border-brand-primary/30' }}">
                                    {{ $clinicScore->predicate }}
                                </span>
                            </td>
                            <td class="px-3 py-3 text-center font-mono font-bold text-text-muted">—</td>
                        </tr>
                    @endif

                    <!-- Header Bagian Unit -->
                    <tr class="bg-surface-raised font-bold text-xs uppercase tracking-wider text-text-muted">
                        <td colspan="8" class="px-4 py-2">
                            6 Unit Kerja Pelaksana (U1 s.d. U6)
                        </td>
                    </tr>

                    <!-- 2. Baris 6 Unit Kerja -->
                    @foreach($unitScores as $u)
                        @php
                            $rankIndex = $rankings->where('type', 'unit')->values()->search(fn ($r) => str_contains($r->name, $u->unit->code));
                            $rankNo = $rankIndex !== false ? $rankIndex + 1 : '—';
                        @endphp
                        <tr class="hover:bg-surface-muted/30 transition-colors">
                            <td class="px-4 py-3 text-center font-mono font-bold text-text-muted">
                                {{ $u->unit->code }}
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-bold text-text-primary">{{ $u->unit->name }}</p>
                            </td>
                            <td class="px-3 py-3 text-text-secondary">
                                {{ $u->unit->head_title ?: 'Kepala Unit' }}
                            </td>
                            <td class="px-3 py-3 text-center text-text-muted">—</td>
                            <td class="px-3 py-3 text-right font-mono text-text-muted tabular-nums">{{ $u->score->filledCount }}/{{ $u->score->totalActiveIndicators }}</td>
                            <td class="px-3 py-3 text-right font-mono font-bold tabular-nums {{ $u->score->finalScore >= 1.0 ? 'text-success' : ($u->score->finalScore >= 0.85 ? 'text-brand-primary' : 'text-danger') }}">
                                {{ number_format($u->score->finalScore * 100, 1) }}%
                            </td>
                            <td class="px-3 py-3 text-center whitespace-nowrap">
                                <span class="inline-flex items-center whitespace-nowrap px-2.5 py-0.5 rounded-sm text-xs font-semibold {{ $u->score->finalScore >= 1.0 ? 'bg-success-subtle text-success border border-success/30' : ($u->score->finalScore >= 0.85 ? 'bg-brand-primary/10 text-brand-primary border border-brand-primary/30' : 'bg-danger-subtle text-danger border border-danger/30') }}">
                                    {{ $u->score->predicate }}
                                </span>
                            </td>
                            <td class="px-3 py-3 text-center font-mono font-bold text-text-primary tabular-nums">
                                #{{ $rankNo }}
                            </td>
                        </tr>
                    @endforeach

                    <!-- Baris Rata-rata Skor Unit -->
                    <tr class="bg-surface-raised/80 font-bold border-y-2 border-border-default">
                        <td class="px-4 py-3 text-center font-mono text-text-muted">AVG</td>
                        <td class="px-4 py-3 text-text-primary" colspan="3">
                            Rata-rata Capaian 6 Unit Kerja (U1–U6)
                        </td>
                        <td class="px-3 py-3 text-right font-mono text-text-muted">—</td>
                        <td class="px-3 py-3 text-right font-mono text-sm text-text-primary tabular-nums">
                            {{ number_format($averageUnitScore * 100, 1) }}%
                        </td>
                        <td class="px-3 py-3 text-center whitespace-nowrap">
                            <span class="inline-flex items-center whitespace-nowrap px-2.5 py-0.5 rounded-sm text-xs font-bold bg-surface-muted text-text-primary border border-border-default">
                                {{ $averageUnitPredicate }}
                            </span>
                        </td>
                        <td class="px-3 py-3 text-center font-mono text-text-muted">—</td>
                    </tr>

                    <!-- Header Bagian Beautician Individu -->
                    @if($beauticianScores->isNotEmpty())
                        <tr class="bg-surface-raised font-bold text-xs uppercase tracking-wider text-text-muted">
                            <td colspan="8" class="px-4 py-2">
                                Evaluasi Kinerja Individu Terapis / Beautician (U2)
                            </td>
                        </tr>

                        @foreach($beauticianScores as $b)
                            @php
                                $bRankIndex = $rankings->where('type', 'individual')->values()->search(fn ($r) => $r->name === $b->user->name);
                                $bRankNo = $bRankIndex !== false ? $bRankIndex + 1 : '—';
                            @endphp
                            <tr class="hover:bg-surface-muted/30 transition-colors">
                                <td class="px-4 py-3 text-center font-mono text-text-muted">IND</td>
                                <td class="px-4 py-3">
                                    <p class="font-bold text-text-primary">{{ $b->user->name }}</p>
                                    <span class="text-xs text-text-muted">{{ $b->user->email }}</span>
                                </td>
                                <td class="px-3 py-3 text-text-secondary">Terapis Beautician</td>
                                <td class="px-3 py-3 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center whitespace-nowrap px-2.5 py-0.5 rounded-sm text-xs font-semibold bg-surface-muted text-text-secondary border border-border-default">
                                        {{ $b->qualification === 'perawat_bidan' ? 'Perawat / Bidan' : 'Non-Medis' }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-right font-mono text-text-muted tabular-nums whitespace-nowrap">{{ $b->score->filledCount }}/{{ $b->score->totalActiveIndicators }}</td>
                                <td class="px-3 py-3 text-right font-mono font-bold tabular-nums whitespace-nowrap {{ $b->score->finalScore >= 1.0 ? 'text-success' : ($b->score->finalScore >= 0.85 ? 'text-brand-primary' : 'text-danger') }}">
                                    {{ number_format($b->score->finalScore * 100, 1) }}%
                                </td>
                                <td class="px-3 py-3 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center whitespace-nowrap px-2.5 py-0.5 rounded-sm text-xs font-semibold {{ $b->score->finalScore >= 1.0 ? 'bg-success-subtle text-success border border-success/30' : ($b->score->finalScore >= 0.85 ? 'bg-brand-primary/10 text-brand-primary border border-brand-primary/30' : 'bg-danger-subtle text-danger border border-danger/30') }}">
                                        {{ $b->score->predicate }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-center font-mono font-bold text-brand-primary tabular-nums">
                                    #{{ $bRankNo }}
                                </td>
                            </tr>
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function kpiRekapView() {
    return {
        chart: null,
        init() {
            this.$nextTick(() => {
                this.renderChart();
            });
        },
        renderChart() {
            if (typeof window.ApexCharts === 'undefined') return;

            const categories = @json($chartCategories);
            const data = @json($chartSeriesData);
            const colors = @json($chartColors);

            const options = {
                series: [{
                    name: 'Skor Capaian (%)',
                    data: data
                }],
                chart: {
                    type: 'bar',
                    height: 280,
                    toolbar: { show: false },
                    fontFamily: 'inherit'
                },
                plotOptions: {
                    bar: {
                        borderRadius: 4,
                        horizontal: true,
                        distributed: true,
                        dataLabels: {
                            position: 'bottom'
                        }
                    }
                },
                colors: colors,
                dataLabels: {
                    enabled: true,
                    textAnchor: 'start',
                    style: {
                        colors: ['#1f2937'],
                        fontSize: '11px',
                        fontWeight: 700
                    },
                    formatter: function (val, opt) {
                        return opt.w.globals.labels[opt.dataPointIndex] + ":  " + val + "%";
                    },
                    offsetX: 0,
                    dropShadow: { enabled: false }
                },
                xaxis: {
                    categories: categories,
                    max: 120,
                    labels: {
                        formatter: function (val) {
                            return val + "%";
                        }
                    }
                },
                yaxis: {
                    labels: { show: false }
                },
                grid: {
                    borderColor: '#e5e7eb',
                    strokeDashArray: 4
                },
                annotations: {
                    xaxis: [{
                        x: 100,
                        borderColor: '#10B981',
                        label: {
                            borderColor: '#10B981',
                            style: {
                                color: '#fff',
                                background: '#10B981',
                                fontSize: '10px',
                                fontWeight: 600
                            },
                            text: 'Target 100%'
                        }
                    }]
                },
                tooltip: {
                    theme: 'light',
                    y: {
                        formatter: function (val) {
                            return val + "%";
                        }
                    }
                },
                legend: { show: false }
            };

            const chartEl = document.querySelector("#kpi-rekap-chart");
            if (chartEl) {
                this.chart = new window.ApexCharts(chartEl, options);
                this.chart.render();
            }
        }
    };
}
</script>
@endsection
