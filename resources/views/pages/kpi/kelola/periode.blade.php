@extends('layouts.kpi', ['title' => 'Pengaturan Periode & Asumsi — Modul KPI'])

@section('content')
<div class="space-y-6" x-data="{ 
    unlockModalOpen: false, 
    copyModalOpen: false,
    createModalOpen: {{ ($errors->has('year') || $errors->has('label') || $errors->has('status') || $errors->has('source_period_id')) ? 'true' : 'false' }},
    revLastYear: '{{ (int) round((float) ($parameters['revenue_last_year_million'] ?? 1300) * 1000000) }}',
    revQ1: '{{ (int) round((float) ($parameters['target_revenue_q1_million'] ?? 330) * 1000000) }}',
    visitsLastYear: '{{ (int) old('visits_last_year', $parameters['visits_last_year'] ?? 6000) }}',
    patientsLastYear: '{{ (int) old('new_patients_last_year', $parameters['new_patients_last_year'] ?? 1500) }}',
    formatMillionHelper(val) {
        if (!val && val !== 0) return '';
        const cleanStr = String(val).replace(/\D/g, '');
        const idr = parseInt(cleanStr, 10);
        if (!idr || isNaN(idr) || idr <= 0) return '';
        if (idr >= 1000000000) {
            const b = (idr / 1000000000).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 2 });
            return 'Terbaca: ' + b + ' Miliar Rupiah';
        }
        if (idr >= 1000000) {
            const m = (idr / 1000000).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 1 });
            return 'Terbaca: ' + m + ' Juta Rupiah';
        }
        return 'Terbaca: Rp ' + idr.toLocaleString('id-ID');
    },
    formatDots(val) {
        if (!val && val !== 0) return '';
        const cleanStr = String(val).replace(/\D/g, '');
        const num = parseInt(cleanStr, 10);
        if (isNaN(num)) return '';
        return num.toLocaleString('id-ID');
    },
    parseDots(val) {
        if (!val) return 0;
        const cleanStr = String(val).replace(/\D/g, '');
        return parseInt(cleanStr, 10) || 0;
    }
}">
    <x-kpi.owner-workflow-tabs group="pengaturan" />

    <!-- Header Page & Periode Switcher -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-border-default">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-semibold tracking-wide bg-brand-primary/10 text-brand-primary border border-brand-primary/20">
                    PENGELOLAAN MASTER
                </span>
                <span class="text-xs text-text-muted">/</span>
                <span class="text-xs font-medium text-text-secondary">Periode & Asumsi</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-sans font-bold text-text-primary tracking-tight">
                Pengaturan Periode & Parameter Asumsi
            </h1>
            <p class="text-xs sm:text-sm text-text-secondary mt-0.5">
                Kelola tahun anggaran, parameter pertumbuhan, triwulan dinilai, dan penetapan status periode KPI.
            </p>
        </div>

        <!-- Period Selector & Create New Year -->
        <div class="flex flex-wrap items-center gap-2.5">
            @if($periods->isNotEmpty())
                <form method="GET" action="{{ route('kpi.kelola.periode') }}" class="flex items-center gap-2">
                    <label for="period-select" class="text-xs font-medium text-text-secondary whitespace-nowrap">Pilih Tahun:</label>
                    <select 
                        id="period-select"
                        name="period_id" 
                        onchange="this.form.submit()" 
                        class="h-9 text-xs sm:text-sm rounded-lg border border-border-default bg-surface-raised px-3 py-1 font-medium text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                        class="min-h-[40px] text-base sm:text-sm rounded-lg border border-border-default bg-surface-raised px-3 py-1 font-medium text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                    >
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" {{ $selectedPeriod && $selectedPeriod->id === $p->id ? 'selected' : '' }}>
                                Tahun {{ $p->year }} ({{ $p->status->label() }})
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif

            <button 
                type="button" 
                @click="createModalOpen = true"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold rounded-md bg-brand-primary hover:bg-brand-primary-hover text-text-inverse transition-colors min-h-[36px] cursor-pointer whitespace-nowrap"
            >
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Buat Tahun Baru</span>
            </button>
        </div>
    </div>

    @if(! $selectedPeriod)
        <div class="p-8 text-center bg-surface-raised rounded-md border border-border-default space-y-3">
            <p class="text-sm text-text-secondary">Belum ada periode KPI yang terdaftar dalam sistem.</p>
            <button 
                type="button" 
                @click="createModalOpen = true"
                class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold rounded-md bg-brand-primary hover:bg-brand-primary-hover text-text-inverse transition-colors min-h-[40px] cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Buat Periode Tahun Pertama</span>
            </button>
        </div>
    @else
        <!-- Periode Status Banner & Action Toolbar -->
        <div class="rounded-md border p-4 sm:p-5 transition-colors {{ $selectedPeriod->isLocked() ? 'bg-warning-subtle border-warning/30' : 'bg-surface-raised border-border-default' }}">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex items-start sm:items-center gap-3.5">
                    <div class="w-10 h-10 rounded-md flex items-center justify-center shrink-0 {{ $selectedPeriod->isLocked() ? 'bg-warning/15 text-warning' : 'bg-success/15 text-success' }}">
                        @if($selectedPeriod->isLocked())
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        @else
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" />
                            </svg>
                        @endif
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base sm:text-lg font-bold text-text-primary">
                                Periode {{ $selectedPeriod->year }} — {{ $selectedPeriod->label }}
                            </h2>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-sm text-xs font-semibold {{ $selectedPeriod->isLocked() ? 'bg-warning-subtle text-warning border border-warning/30' : 'bg-success-subtle text-success border border-success/30' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $selectedPeriod->isLocked() ? 'bg-warning' : 'bg-success' }}"></span>
                                Status: {{ $selectedPeriod->status->label() }}
                            </span>
                        </div>
                        <p class="text-xs text-text-secondary mt-0.5">
                            Triwulan dinilai saat ini: <strong class="text-text-primary font-bold">Triwulan {{ $selectedPeriod->active_quarter }} (TW {{ $selectedPeriod->active_quarter }})</strong>.
                            @if($selectedPeriod->isLocked() && $selectedPeriod->set_at)
                                Ditetapkan pada {{ $selectedPeriod->set_at->format('d/m/Y H:i') }}
                                @if($selectedPeriod->setter) oleh {{ $selectedPeriod->setter->name }} @endif.
                            @endif
                        </p>
                    </div>
                </div>

                <!-- Quick Action Buttons -->
                <div class="flex flex-wrap items-center gap-2 pt-2 lg:pt-0 border-t lg:border-t-0 border-border-default">
                    <!-- Change Active Quarter Form -->
                    <form method="POST" action="{{ route('kpi.kelola.periode.quarter', $selectedPeriod) }}" class="flex items-center gap-1.5">
                        @csrf
                        <label for="tw-select" class="text-xs text-text-secondary whitespace-nowrap">Ubah TW Dinilai:</label>
                        <select 
                            id="tw-select" 
                            name="quarter" 
                            onchange="this.form.submit()" 
                            class="h-8 text-xs rounded-lg border border-border-default bg-surface-raised px-2 py-0.5 font-medium text-text-primary focus:border-brand-primary"
                            class="min-h-[40px] text-base sm:text-xs rounded-lg border border-border-default bg-surface-raised px-2.5 py-0.5 font-medium text-text-primary focus:border-brand-primary"
                        >
                            @for($q = 1; $q <= 4; $q++)
                                <option value="{{ $q }}" {{ $selectedPeriod->active_quarter === $q ? 'selected' : '' }}>
                                    TW {{ $q }}
                                </option>
                            @endfor
                        </select>
                    </form>

                    <!-- Salin dari Periode Sebelumnya Button -->
                    @if(! $selectedPeriod->isLocked())
                        <button 
                            type="button" 
                            @click="copyModalOpen = true"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium rounded-lg border border-border-default bg-surface-raised hover:bg-surface-muted text-text-primary transition-colors min-h-[36px]"
                        >
                            <svg class="w-3.5 h-3.5 text-text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                            <span>Salin Indikator Lalu</span>
                        </button>
                    @endif

                    @if($selectedPeriod->status === \App\Enums\Kpi\PeriodStatus::DRAFT)
                        <form method="POST" action="{{ route('kpi.kelola.periode.activate', $selectedPeriod) }}">
                            @csrf
                            <button 
                                type="submit" 
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold rounded-md bg-brand-primary hover:bg-brand-primary-hover text-text-inverse transition-colors min-h-[36px] cursor-pointer"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                </svg>
                                <span>Aktifkan Periode</span>
                            </button>
                        </form>
                    @endif

                    <!-- Lock / Unlock Action -->
                    @if($selectedPeriod->isLocked())
                        <button 
                            type="button" 
                            @click="unlockModalOpen = true"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold rounded-md bg-warning hover:bg-warning/90 text-text-inverse transition-colors min-h-[36px]"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" />
                            </svg>
                            <span>Buka Kunci Periode</span>
                        </button>
                    @else
                        <form method="POST" action="{{ route('kpi.kelola.periode.lock', $selectedPeriod) }}" onsubmit="return confirm('Apakah Anda yakin ingin MENETAPKAN dan MENGUNCI periode ini? Parameter dan indikator tidak dapat diubah setelah dikunci.')">
                            @csrf
                            <button 
                                type="submit" 
                                @if(! $allSheetsValid) disabled title="Tidak dapat ditetapkan: ada lembar yang total bobotnya belum 100%" @endif
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold rounded-md text-text-inverse transition-colors min-h-[36px] {{ $allSheetsValid ? 'bg-success hover:bg-success/90 cursor-pointer' : 'bg-text-muted/50 cursor-not-allowed opacity-60' }}"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                <span>Tetapkan & Kunci Periode</span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <!-- Sheet Weight Health Status (100% Check) -->
        <div class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-5">
            <div class="flex items-center justify-between pb-3 border-b border-border-default">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full {{ $allSheetsValid ? 'bg-success' : 'bg-warning' }}"></span>
                    <h3 class="text-sm font-bold text-text-primary">Status Kesiapan Bobot Lembar KPI (Wajib 100%)</h3>
                </div>
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-0.5 rounded-sm {{ $allSheetsValid ? 'bg-success-subtle text-success border border-success/30' : 'bg-warning-subtle text-warning border border-warning/30' }}">
                    @if($allSheetsValid)
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Semua lembar siap (100%)</span>
                    @else
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <span>Periksa: Terdapat lembar ≠ 100%</span>
                    @endif
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 mt-3.5">
                @foreach($sheetsWeight as $sheet)
                    <div class="flex items-center justify-between p-2.5 rounded-md border {{ $sheet['is_valid'] ? 'border-border-default bg-surface-raised' : 'border-warning/40 bg-warning-subtle' }}">
                        <div class="min-w-0 pr-2">
                            <p class="text-xs font-medium text-text-primary truncate">{{ $sheet['name'] }}</p>
                            <p class="text-xs text-text-muted tabular-nums">{{ $sheet['count'] }} Indikator</p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-sm text-xs font-semibold tabular-nums {{ $sheet['is_valid'] ? 'text-success bg-success-subtle border border-success/30' : 'text-warning bg-warning-subtle border border-warning/30' }}">
                                @if($sheet['is_valid'])
                                    <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    <span>OK (100%)</span>
                                @else
                                    <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                    </svg>
                                    <span>{{ $sheet['total_weight'] * 100 }}%</span>
                                @endif
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- 2 Column Layout: Form Asumsi & Derived Target Live Preview -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Form Parameter Asumsi (Col 7) -->
            <div class="lg:col-span-7 bg-surface-raised rounded-lg border border-border-default p-4 sm:p-6">
                <div class="flex items-center justify-between pb-3 border-b border-border-default mb-5">
                    <div>
                        <h3 class="text-base font-bold text-text-primary">Parameter Asumsi Periode</h3>
                        <p class="text-xs text-text-secondary mt-0.5">Parameter dasar untuk menurunkan target pendapatan, kunjungan, dan pasien baru.</p>
                    </div>
                    @if($selectedPeriod->isLocked())
                        <span class="text-xs text-warning bg-warning-subtle border border-warning/30 px-2 py-0.5 rounded-sm font-medium">Terkunci</span>
                    @endif
                </div>

                <form method="POST" action="{{ route('kpi.kelola.periode.update', $selectedPeriod) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_human_scale" value="1">

                    <!-- Parameter Pendapatan -->
                    <div class="p-3.5 rounded-md bg-surface-raised/40 border border-border-default space-y-3">
                        <h4 class="text-xs font-bold text-brand-primary">A. Target Dasar Pendapatan (Rupiah Penuh)</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label for="rev_last" class="block text-xs font-medium text-text-primary mb-1">
                                    Total Pendapatan Tahun Lalu
                                </label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted">Rp</span>
                                    <input 
                                        type="text" 
                                        inputmode="numeric"
                                        id="rev_last"
                                        name="revenue_last_year_million" 
                                        :value="formatDots(revLastYear)" 
                                        @input="
                                            const raw = parseDots($event.target.value);
                                            revLastYear = raw;
                                            $event.target.value = raw > 0 ? formatDots(raw) : '';
                                        "
                                        @if($selectedPeriod->isLocked()) disabled @endif
                                        required 
                                        class="w-full min-h-[44px] rounded-md border border-border-default bg-surface-raised pl-9 pr-3 text-base sm:text-sm font-mono font-bold text-text-primary tabular-nums focus:border-brand-primary focus:ring-1 focus:ring-brand-primary disabled:opacity-60"
                                    >
                                </div>
                                <div class="mt-1 space-y-0.5">
                                    <p class="text-xs font-mono text-brand-primary font-semibold tabular-nums" x-text="formatMillionHelper(revLastYear)"></p>
                                    @error('revenue_last_year_million')
                                        <p class="text-xs text-danger">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            <div>
                                <label for="rev_q1" class="block text-xs font-medium text-text-primary mb-1">
                                    Target Pendapatan Triwulan 1
                                </label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted">Rp</span>
                                    <input 
                                        type="text" 
                                        inputmode="numeric"
                                        id="rev_q1"
                                        name="target_revenue_q1_million" 
                                        :value="formatDots(revQ1)" 
                                        @input="
                                            const raw = parseDots($event.target.value);
                                            revQ1 = raw;
                                            $event.target.value = raw > 0 ? formatDots(raw) : '';
                                        "
                                        @if($selectedPeriod->isLocked()) disabled @endif
                                        required 
                                        class="w-full min-h-[44px] rounded-md border border-border-default bg-surface-raised pl-9 pr-3 text-base sm:text-sm font-mono font-bold text-text-primary tabular-nums focus:border-brand-primary focus:ring-1 focus:ring-brand-primary disabled:opacity-60"
                                    >
                                </div>
                                <div class="mt-1 space-y-0.5">
                                    <p class="text-xs font-mono text-brand-primary font-semibold tabular-nums" x-text="formatMillionHelper(revQ1)"></p>
                                    @error('target_revenue_q1_million')
                                        <p class="text-xs text-danger">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            <div class="sm:col-span-2">
                                <label for="rev_growth" class="block text-xs font-medium text-text-primary mb-1">
                                    Target Kenaikan Pendapatan Tiap Triwulan (%)
                                </label>
                                <div class="relative">
                                    <input 
                                        type="text" 
                                        inputmode="decimal"
                                        id="rev_growth"
                                        name="target_revenue_growth_per_quarter" 
                                        value="{{ \App\Support\KpiFormatHelper::toHumanInputDisplay($parameters['target_revenue_growth_per_quarter'] ?? 0.10, '%') }}" 
                                        @if($selectedPeriod->isLocked()) disabled @endif
                                        required 
                                        class="w-full min-h-[44px] rounded-md border border-border-default bg-surface-raised pl-3 pr-16 text-base sm:text-sm font-mono font-bold text-text-primary tabular-nums focus:border-brand-primary focus:ring-1 focus:ring-brand-primary disabled:opacity-60"
                                    >
                                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted">% / TW</span>
                                </div>
                                <p class="text-xs text-text-muted mt-1">Contoh: ketik <strong>10</strong> jika target omzet naik 10% di tiap triwulan berikutnya.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Parameter Kunjungan & Pasien Baru -->
                    <div class="p-3.5 rounded-md bg-surface-raised/40 border border-border-default space-y-3">
                        <h4 class="text-xs font-bold text-brand-primary">B. Target Pasien &amp; Kunjungan</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label for="vis_last" class="block text-xs font-medium text-text-primary mb-1">Total Kunjungan Tahun Lalu</label>
                                <div class="relative">
                                    <input 
                                        type="text" 
                                        inputmode="numeric"
                                        id="vis_last"
                                        name="visits_last_year" 
                                        :value="formatDots(visitsLastYear)" 
                                        @input="
                                            const raw = parseDots($event.target.value);
                                            visitsLastYear = raw;
                                            $event.target.value = raw > 0 ? formatDots(raw) : '';
                                        "
                                        @if($selectedPeriod->isLocked()) disabled @endif
                                        required 
                                        class="w-full min-h-[44px] rounded-md border border-border-default bg-surface-raised pl-3 pr-20 text-base sm:text-sm font-mono font-bold text-text-primary tabular-nums focus:border-brand-primary disabled:opacity-60"
                                    >
                                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-text-muted">Kunjungan</span>
                                </div>
                            </div>
                            <div>
                                <label for="vis_growth" class="block text-xs font-medium text-text-primary mb-1">Target Kenaikan Kunjungan (%)</label>
                                <div class="relative">
                                    <input 
                                        type="text" 
                                        inputmode="decimal"
                                        id="vis_growth"
                                        name="target_visits_growth" 
                                        value="{{ \App\Support\KpiFormatHelper::toHumanInputDisplay($parameters['target_visits_growth'] ?? 0.15, '%') }}" 
                                        @if($selectedPeriod->isLocked()) disabled @endif
                                        required 
                                        class="w-full min-h-[44px] rounded-md border border-border-default bg-surface-raised pl-3 pr-10 text-base sm:text-sm font-mono font-bold text-text-primary tabular-nums focus:border-brand-primary disabled:opacity-60"
                                    >
                                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted">%</span>
                                </div>
                            </div>
                            <div>
                                <label for="pat_last" class="block text-xs font-medium text-text-primary mb-1">Total Pasien Baru Tahun Lalu</label>
                                <div class="relative">
                                    <input 
                                        type="text" 
                                        inputmode="numeric"
                                        id="pat_last"
                                        name="new_patients_last_year" 
                                        :value="formatDots(patientsLastYear)" 
                                        @input="
                                            const raw = parseDots($event.target.value);
                                            patientsLastYear = raw;
                                            $event.target.value = raw > 0 ? formatDots(raw) : '';
                                        "
                                        @if($selectedPeriod->isLocked()) disabled @endif
                                        required 
                                        class="w-full min-h-[44px] rounded-md border border-border-default bg-surface-raised pl-3 pr-16 text-base sm:text-sm font-mono font-bold text-text-primary tabular-nums focus:border-brand-primary disabled:opacity-60"
                                    >
                                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-text-muted">Pasien</span>
                                </div>
                            </div>
                            <div>
                                <label for="pat_growth" class="block text-xs font-medium text-text-primary mb-1">Target Kenaikan Pasien Baru (%)</label>
                                <div class="relative">
                                    <input 
                                        type="text" 
                                        inputmode="decimal"
                                        id="pat_growth"
                                        name="target_new_patients_growth" 
                                        value="{{ \App\Support\KpiFormatHelper::toHumanInputDisplay($parameters['target_new_patients_growth'] ?? 0.20, '%') }}" 
                                        @if($selectedPeriod->isLocked()) disabled @endif
                                        required 
                                        class="w-full min-h-[44px] rounded-md border border-border-default bg-surface-raised pl-3 pr-10 text-base sm:text-sm font-mono font-bold text-text-primary tabular-nums focus:border-brand-primary disabled:opacity-60"
                                    >
                                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted">%</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Proporsi Kumulatif Triwulan -->
                    <div class="p-3.5 rounded-md bg-surface-raised/40 border border-border-default space-y-3">
                        <h4 class="text-xs font-bold text-brand-primary">C. Pembagian Target Akumulasi per Triwulan (%)</h4>
                        <p class="text-xs text-text-secondary">Berapa persen dari total target setahun yang ditargetkan tercapai pada akhir tiap triwulan (TW 4 selalu 100%).</p>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            <div>
                                <label class="block text-xs font-medium text-text-muted mb-1">Akhir TW 1 (%)</label>
                                <div class="relative">
                                    <input 
                                        type="text" 
                                        inputmode="decimal"
                                        name="cumulative_share_q1" 
                                        value="{{ \App\Support\KpiFormatHelper::toHumanInputDisplay($parameters['cumulative_share_q1'] ?? 0.23, '%') }}" 
                                        @if($selectedPeriod->isLocked()) disabled @endif
                                        required 
                                        class="w-full min-h-[40px] text-base sm:text-xs font-mono font-bold rounded-md border border-border-default bg-surface-raised pl-2.5 pr-7 text-text-primary tabular-nums focus:border-brand-primary disabled:opacity-60"
                                    >
                                    <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs text-text-muted">%</span>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-text-muted mb-1">Akhir TW 2 (%)</label>
                                <div class="relative">
                                    <input 
                                        type="text" 
                                        inputmode="decimal"
                                        name="cumulative_share_q2" 
                                        value="{{ \App\Support\KpiFormatHelper::toHumanInputDisplay($parameters['cumulative_share_q2'] ?? 0.48, '%') }}" 
                                        @if($selectedPeriod->isLocked()) disabled @endif
                                        required 
                                        class="w-full min-h-[40px] text-base sm:text-xs font-mono font-bold rounded-md border border-border-default bg-surface-raised pl-2.5 pr-7 text-text-primary tabular-nums focus:border-brand-primary disabled:opacity-60"
                                    >
                                    <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs text-text-muted">%</span>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-text-muted mb-1">Akhir TW 3 (%)</label>
                                <div class="relative">
                                    <input 
                                        type="text" 
                                        inputmode="decimal"
                                        name="cumulative_share_q3" 
                                        value="{{ \App\Support\KpiFormatHelper::toHumanInputDisplay($parameters['cumulative_share_q3'] ?? 0.73, '%') }}" 
                                        @if($selectedPeriod->isLocked()) disabled @endif
                                        required 
                                        class="w-full min-h-[40px] text-base sm:text-xs font-mono font-bold rounded-md border border-border-default bg-surface-raised pl-2.5 pr-7 text-text-primary tabular-nums focus:border-brand-primary disabled:opacity-60"
                                    >
                                    <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs text-text-muted">%</span>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-text-muted mb-1">Akhir TW 4 (%)</label>
                                <div class="relative">
                                    <input 
                                        type="text" 
                                        inputmode="decimal"
                                        name="cumulative_share_q4" 
                                        value="{{ \App\Support\KpiFormatHelper::toHumanInputDisplay($parameters['cumulative_share_q4'] ?? 1.00, '%') }}" 
                                        @if($selectedPeriod->isLocked()) disabled @endif
                                        required 
                                        class="w-full min-h-[40px] text-base sm:text-xs font-mono font-bold rounded-md border border-border-default bg-surface-raised pl-2.5 pr-7 text-text-primary tabular-nums focus:border-brand-primary disabled:opacity-60"
                                    >
                                    <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs text-text-muted">%</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if(! $selectedPeriod->isLocked())
                        <div class="flex justify-end pt-2">
                            <button 
                                type="submit" 
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-md bg-brand-primary hover:bg-brand-primary-hover text-text-inverse text-xs sm:text-sm font-semibold transition-colors min-h-[44px]"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                <span>Simpan Perubahan Asumsi</span>
                            </button>
                        </div>
                    @endif
                </form>
            </div>

            <!-- Derived Targets Live Preview (Col 5) -->
            <div class="lg:col-span-5 bg-surface-raised rounded-lg border border-border-default p-4 sm:p-6 space-y-4">
                <div class="pb-3 border-b border-border-default">
                    <div class="flex items-center gap-1.5 text-brand-primary font-bold text-xs uppercase tracking-wider mb-0.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                        <span>Pratinjau Target Turunan (Live)</span>
                    </div>
                    <h3 class="text-sm font-bold text-text-primary">Pratinjau Target Tahunan Otomatis</h3>
                    <p class="text-xs text-text-secondary mt-0.5">Dihitung otomatis dan dibagikan langsung ke lembar KPI Klinik &amp; 6 Unit Kerja.</p>
                </div>

                <!-- 1. Revenue Cumulative Table -->
                <div class="space-y-1.5">
                    <p class="text-xs font-semibold text-text-primary">1. Target Pendapatan Akumulasi (Rupiah)</p>
                    <div class="overflow-x-auto rounded-md border border-border-default">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-surface-muted text-text-secondary border-b border-border-default text-xs font-semibold">
                                <tr>
                                    <th class="px-2.5 py-2">TW 1</th>
                                    <th class="px-2.5 py-2">TW 2</th>
                                    <th class="px-2.5 py-2">TW 3</th>
                                    <th class="px-2.5 py-2">TW 4 (Akhir)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border-default font-mono">
                                <tr>
                                    @for($q = 1; $q <= 4; $q++)
                                        @php $v = $derivedTargets['revenue_cumulative'][$q] ?? 0; @endphp
                                        <td class="px-2.5 py-2 font-semibold text-text-primary tabular-nums">
                                            <span class="block font-bold {{ $q === 4 ? 'text-brand-primary' : 'text-text-primary' }}">{{ \App\Support\KpiFormatHelper::fromMillion($v) }}</span>
                                            <span class="text-xs text-text-muted font-normal block font-sans">{{ \App\Support\KpiFormatHelper::idr(round($v * 1_000_000)) }}</span>
                                        </td>
                                    @endfor
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="text-xs text-text-muted">
                        Target Kenaikan Omzet dari Tahun Lalu: <strong class="text-text-primary font-bold tabular-nums">{{ number_format(($derivedTargets['yoy_growth'] ?? 0) * 100, 2) }}%</strong>
                    </p>
                </div>

                <!-- 2. Visits Cumulative Table -->
                <div class="space-y-1.5 pt-2">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold text-text-primary">2. Target Kunjungan Kumulatif</p>
                        <span class="text-xs font-bold text-text-primary tabular-nums">Total: {{ \App\Support\KpiFormatHelper::formatCount($derivedTargets['total_visits_target'] ?? 0) }} Kunjungan</span>
                    </div>
                    <div class="overflow-x-auto rounded-md border border-border-default">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-surface-muted text-text-secondary border-b border-border-default text-xs font-semibold">
                                <tr>
                                    <th class="px-2.5 py-2">TW 1</th>
                                    <th class="px-2.5 py-2">TW 2</th>
                                    <th class="px-2.5 py-2">TW 3</th>
                                    <th class="px-2.5 py-2">TW 4</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border-default font-mono">
                                <tr>
                                    <td class="px-2.5 py-2 font-medium text-text-primary tabular-nums">{{ \App\Support\KpiFormatHelper::formatCount($derivedTargets['visits_cumulative'][1] ?? 0) }}</td>
                                    <td class="px-2.5 py-2 font-medium text-text-primary tabular-nums">{{ \App\Support\KpiFormatHelper::formatCount($derivedTargets['visits_cumulative'][2] ?? 0) }}</td>
                                    <td class="px-2.5 py-2 font-medium text-text-primary tabular-nums">{{ \App\Support\KpiFormatHelper::formatCount($derivedTargets['visits_cumulative'][3] ?? 0) }}</td>
                                    <td class="px-2.5 py-2 font-bold text-brand-primary tabular-nums">{{ \App\Support\KpiFormatHelper::formatCount($derivedTargets['visits_cumulative'][4] ?? 0) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 3. New Patients Cumulative Table -->
                <div class="space-y-1.5 pt-2">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold text-text-primary">3. Target Pasien Baru Kumulatif</p>
                        <span class="text-xs font-bold text-text-primary tabular-nums">Total: {{ \App\Support\KpiFormatHelper::formatCount($derivedTargets['total_new_patients_target'] ?? 0) }} Pasien</span>
                    </div>
                    <div class="overflow-x-auto rounded-md border border-border-default">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-surface-muted text-text-secondary border-b border-border-default text-xs font-semibold">
                                <tr>
                                    <th class="px-2.5 py-2">TW 1</th>
                                    <th class="px-2.5 py-2">TW 2</th>
                                    <th class="px-2.5 py-2">TW 3</th>
                                    <th class="px-2.5 py-2">TW 4</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border-default font-mono">
                                <tr>
                                    <td class="px-2.5 py-2 font-medium text-text-primary tabular-nums">{{ \App\Support\KpiFormatHelper::formatCount($derivedTargets['new_patients_cumulative'][1] ?? 0) }}</td>
                                    <td class="px-2.5 py-2 font-medium text-text-primary tabular-nums">{{ \App\Support\KpiFormatHelper::formatCount($derivedTargets['new_patients_cumulative'][2] ?? 0) }}</td>
                                    <td class="px-2.5 py-2 font-medium text-text-primary tabular-nums">{{ \App\Support\KpiFormatHelper::formatCount($derivedTargets['new_patients_cumulative'][3] ?? 0) }}</td>
                                    <td class="px-2.5 py-2 font-bold text-brand-primary tabular-nums">{{ \App\Support\KpiFormatHelper::formatCount($derivedTargets['new_patients_cumulative'][4] ?? 0) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Unlock Periode (Alasan Wajib Tercatat) -->
    <div 
        x-show="unlockModalOpen" 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-text-primary/50"
        x-transition:enter="ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-cloak
    >
        <div 
            @click.away="unlockModalOpen = false" 
            class="bg-surface-raised rounded-lg border border-border-default shadow-overlay w-full max-w-md p-5 space-y-4"
        >
            <div class="flex items-center justify-between pb-3 border-b border-border-default">
                <div class="flex items-center gap-2 text-warning">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <h3 class="text-sm font-bold text-text-primary">Buka Kunci Periode</h3>
                </div>
                <button type="button" @click="unlockModalOpen = false" class="text-text-muted hover:text-text-primary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <p class="text-xs text-text-secondary leading-relaxed">
                Membuka kembali periode memungkinkan perubahan parameter dan bobot indikator. Alasan pembukaan wajib diisi dan akan dicatat secara permanen di log aktivitas.
            </p>

            @if($selectedPeriod)
                <form method="POST" action="{{ route('kpi.kelola.periode.unlock', $selectedPeriod) }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label for="unlock_reason" class="block text-xs font-semibold text-text-primary mb-1">
                            Alasan Membuka Kunci <span class="text-danger">*</span>
                        </label>
                        <textarea 
                            id="unlock_reason" 
                            name="reason" 
                            rows="3" 
                            required 
                            minlength="5"
                            placeholder="Contoh: Penyesuaian target triwulan II setelah penambahan unit baru..." 
                            class="w-full text-xs rounded-lg border border-border-default bg-surface-raised p-2.5 text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                        ></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button 
                            type="button" 
                            @click="unlockModalOpen = false" 
                            class="px-3 py-1.5 text-xs font-medium rounded-md border border-border-default hover:bg-surface-muted text-text-secondary transition-colors"
                        >
                            Batal
                        </button>
                        <button 
                            type="submit" 
                            class="px-4 py-1.5 text-xs font-semibold rounded-md bg-warning hover:bg-warning/90 text-text-inverse transition-colors"
                        >
                            Buka Kunci & Catat Log
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <!-- Modal Salin Indikator Periode Lain -->
    <div 
        x-show="copyModalOpen" 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-text-primary/50"
        x-transition:enter="ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-cloak
    >
        <div 
            @click.away="copyModalOpen = false" 
            class="bg-surface-raised rounded-lg border border-border-default shadow-overlay w-full max-w-md p-5 space-y-4"
        >
            <div class="flex items-center justify-between pb-3 border-b border-border-default">
                <h3 class="text-sm font-bold text-text-primary">Salin Indikator & Distribusi</h3>
                <button type="button" @click="copyModalOpen = false" class="text-text-muted hover:text-text-primary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <p class="text-xs text-text-secondary leading-relaxed">
                Pilih periode sumber. Seluruh indikator, target, pembagian distribusi, faktor beautician, asumsi, dan master posisi reward yang belum ada akan disalin ke periode {{ $selectedPeriod?->year }}.
            </p>

            @if($selectedPeriod)
                <form method="POST" action="{{ route('kpi.kelola.periode.copy', $selectedPeriod) }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label for="from_period_select" class="block text-xs font-semibold text-text-primary mb-1">Periode Sumber</label>
                        <select 
                            id="from_period_select" 
                            name="from_period_id" 
                            required 
                            class="w-full h-9 text-xs rounded-lg border border-border-default bg-surface-raised px-3 text-text-primary focus:border-brand-primary"
                        >
                            <option value="">-- Pilih Periode Sumber --</option>
                            @foreach($periods->where('id', '!=', $selectedPeriod->id) as $src)
                                <option value="{{ $src->id }}">Tahun {{ $src->year }} ({{ $src->label }})</option>
                            @endforeach
                        </select>
                    </div>

                    @if($selectedHasIndicators)
                        @if($selectedHasOperationalData)
                            <div class="rounded-md border border-warning/40 bg-warning-subtle p-3 text-xs text-warning leading-relaxed">
                                Periode {{ $selectedPeriod->year }} sudah memiliki indikator serta data realisasi atau entri pendapatan, sehingga struktur indikatornya dilindungi dari penimpaan agar riwayat nilai tidak hilang.
                            </div>
                        @else
                            <div class="rounded-md border border-border-default bg-surface-muted/40 p-3 space-y-2">
                                <p class="text-xs text-text-secondary leading-relaxed">
                                    Periode {{ $selectedPeriod->year }} sudah memiliki indikator (tanpa realisasi). Centang opsi di bawah jika ingin menimpa ulang seluruh struktur indikator &amp; distribusinya.
                                </p>
                                <label class="flex items-start gap-2 cursor-pointer">
                                    <input 
                                        type="checkbox" 
                                        name="replace_existing" 
                                        value="1" 
                                        class="mt-0.5 rounded border-border-control text-brand-primary focus:ring-brand-primary"
                                    >
                                    <span class="text-xs font-semibold text-text-primary">
                                        Timpa struktur indikator &amp; distribusi yang sudah ada
                                    </span>
                                </label>
                            </div>
                        @endif
                    @endif

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button 
                            type="button" 
                            @click="copyModalOpen = false" 
                            class="px-3 py-1.5 text-xs font-medium rounded-md border border-border-default hover:bg-surface-muted text-text-secondary transition-colors"
                        >
                            Batal
                        </button>
                        <button 
                            type="submit" 
                            @if(($selectedHasIndicators && $selectedHasOperationalData) || $periods->where('id', '!=', $selectedPeriod->id)->isEmpty()) disabled @endif
                            class="px-4 py-1.5 text-xs font-semibold rounded-md bg-brand-primary hover:bg-brand-primary-hover text-text-inverse transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            Salin ke Periode {{ $selectedPeriod->year }}
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <!-- Modal Buat Periode Tahun Baru -->
    @php
        $suggestedYear = $periods->isNotEmpty()
            ? max((int) now()->year, (int) $periods->max('year')) + 1
            : (int) now()->year;
        $defaultSourcePeriod = $periods->first();
    @endphp
    <div 
        x-show="createModalOpen" 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-text-primary/50"
        x-transition:enter="ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-cloak
    >
        <div 
            @click.away="createModalOpen = false" 
            class="bg-surface-raised rounded-lg border border-border-default shadow-overlay w-full max-w-md p-5 space-y-4"
        >
            <div class="flex items-center justify-between pb-3 border-b border-border-default">
                <h3 class="text-sm font-bold text-text-primary">Buat Periode KPI Tahun Baru</h3>
                <button type="button" @click="createModalOpen = false" class="text-text-muted hover:text-text-primary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <p class="text-xs text-text-secondary leading-relaxed">
                Tambahkan tahun anggaran KPI baru secara instan. Jika disalin dari tahun sebelumnya, seluruh indikator, distribusi unit, asumsi dasar, serta plafon &amp; poin jabatan reward ikut disiapkan untuk tahun baru.
            </p>

            <form method="POST" action="{{ route('kpi.kelola.periode.store') }}" class="space-y-3.5">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="create_period_year" class="block text-xs font-semibold text-text-primary mb-1">
                            Tahun KPI <span class="text-danger">*</span>
                        </label>
                        <input 
                            type="number" 
                            id="create_period_year"
                            name="year" 
                            min="2020" 
                            max="2100" 
                            value="{{ old('year', $suggestedYear) }}" 
                            required 
                            class="w-full h-9 text-xs sm:text-sm rounded-lg border border-border-default bg-surface-raised px-3 font-mono font-semibold text-text-primary tabular-nums focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                        >
                        @error('year')
                            <p class="text-xs text-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="create_period_status" class="block text-xs font-semibold text-text-primary mb-1">
                            Status Awal
                        </label>
                        <select 
                            id="create_period_status"
                            name="status" 
                            class="w-full h-9 text-xs rounded-lg border border-border-default bg-surface-raised px-2.5 text-text-primary focus:border-brand-primary"
                        >
                            <option value="berjalan" {{ old('status', 'berjalan') === 'berjalan' ? 'selected' : '' }}>
                                Berjalan / Aktif
                            </option>
                            <option value="draft" {{ old('status') === 'draft' ? 'selected' : '' }}>
                                Draf Rencana
                            </option>
                        </select>
                        @error('status')
                            <p class="text-xs text-danger mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="create_period_label" class="block text-xs font-semibold text-text-primary mb-1">
                        Nama / Label Periode (Opsional)
                    </label>
                    <input 
                        type="text" 
                        id="create_period_label"
                        name="label" 
                        maxlength="100" 
                        value="{{ old('label') }}" 
                        placeholder="Kosongkan untuk otomatis: Periode Tahun {{ $suggestedYear }}" 
                        class="w-full h-9 text-xs rounded-lg border border-border-default bg-surface-raised px-3 text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                    >
                    @error('label')
                        <p class="text-xs text-danger mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="create_source_period_id" class="block text-xs font-semibold text-text-primary mb-1">
                        Templat Struktur &amp; Reward
                    </label>
                    <select 
                        id="create_source_period_id"
                        name="source_period_id" 
                        class="w-full h-9 text-xs rounded-lg border border-border-default bg-surface-raised px-3 text-text-primary focus:border-brand-primary"
                    >
                        @foreach($periods as $src)
                            <option value="{{ $src->id }}" {{ (string) old('source_period_id', $defaultSourcePeriod?->id) === (string) $src->id ? 'selected' : '' }}>
                                Salin lengkap dari Tahun {{ $src->year }} ({{ $src->status->label() }})
                            </option>
                        @endforeach
                        <option value="" {{ old('source_period_id') === '' && $periods->isEmpty() ? 'selected' : '' }}>
                            Kosong (Hanya Parameter Asumsi &amp; Jabatan Dasar)
                        </option>
                    </select>
                    @error('source_period_id')
                        <p class="text-xs text-danger mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button 
                        type="button" 
                        @click="createModalOpen = false" 
                        class="px-3 py-1.5 text-xs font-medium rounded-md border border-border-default hover:bg-surface-muted text-text-secondary transition-colors min-h-[36px]"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        class="px-4 py-1.5 text-xs font-semibold rounded-md bg-brand-primary hover:bg-brand-primary-hover text-text-inverse transition-colors min-h-[36px] cursor-pointer"
                    >
                        Simpan &amp; Buat Periode
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
