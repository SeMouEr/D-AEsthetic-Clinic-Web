{{-- Tab 1: Panduan Halaman Ini (Otomatis Mendeteksi Rute Aktif) --}}
@php
    $currentRoute = request()->route() ? request()->route()->getName() : '';
    $pageMap = [
        'kpi.dashboard' => 'dashboard',
        'kpi.panduan' => 'dashboard',
        'kpi.sheet' => 'sheet',
        'kpi.revenue' => 'revenue',
        'kpi.reward' => 'reward',
        'kpi.password' => 'password',
        'kpi.kelola.periode' => 'period',
        'kpi.kelola.indikator' => 'indicator',
        'kpi.kelola.distribusi' => 'distribution',
        'kpi.kelola.karyawan' => 'employee',
        'kpi.kelola.unit' => 'unit',
        'kpi.kelola.setting' => 'setting',
        'kpi.kelola.verifikasi' => 'verification',
        'kpi.kelola.monitoring' => 'monitoring',
        'kpi.kelola.rekap' => 'recap',
        'kpi.kelola.reward' => 'owner-reward',
    ];

    $pageLabels = [
        'dashboard' => 'Beranda KPI',
        'sheet' => 'Isi KPI Triwulan',
        'revenue' => 'Omzet Bulanan Unit',
        'reward' => 'Tunjangan & Slip',
        'password' => 'Ganti Password',
        'period' => 'Tahun & Target Utama',
        'indicator' => 'Indikator & Bobot',
        'distribution' => 'Distribusi Target & Saling Bantu',
        'employee' => 'Akun Karyawan KPI',
        'unit' => 'Master 6 Unit Kerja',
        'setting' => 'Aturan Nilai & Dokumen',
        'verification' => 'Persetujuan Staf',
        'monitoring' => 'Isi Indikator Klinik',
        'recap' => 'Rapor & Peringkat Unit',
        'owner-reward' => 'Kelola Reward & Bonus',
        'print' => 'Dokumen Cetak PDF',
    ];

    $matchedPage = $pageMap[$currentRoute] ?? null;

    if (!$matchedPage && str_starts_with($currentRoute, 'kpi.print.')) {
        $matchedPage = 'print';
    }

    $matchedPage = $matchedPage ?? 'dashboard';
@endphp

<div class="space-y-4">
    {{-- Banner Notifikasi Kontekstual --}}
    <div class="flex items-center justify-between px-3 py-2 rounded-md bg-surface-muted/60 border border-border-subtle text-xs">
        <span class="text-text-secondary flex items-center gap-1.5">
            <span class="w-2 h-2 rounded-full bg-success shrink-0 animate-pulse"></span>
            <span>Mendeteksi halaman aktif: <strong class="text-text-primary">{{ $matchedPage }}</strong></span>
            <span>Halaman aktif: <strong class="text-text-primary">{{ $pageLabels[$matchedPage] ?? $matchedPage }}</strong></span>
        </span>
        <button
            type="button"
            @click="activeTab = 'all'"
            class="text-xs font-semibold text-brand-primary hover:underline cursor-pointer"
        >
            Pilih Halaman Lain &rarr;
        </button>
    </div>

    {{-- Render Komponen Halaman Sesuai Deteksi --}}
    @include('components.kpi.guide.pages.' . $matchedPage)
</div>
