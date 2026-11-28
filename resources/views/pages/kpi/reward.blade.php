@extends('layouts.kpi', ['title' => 'Reward & Tunjangan Saya — Modul KPI'])

@section('content')
<div class="space-y-6">
    <!-- Header Page & Controls -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-border-default">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-semibold tracking-wide bg-brand-primary/10 text-brand-primary border border-brand-primary/20">
                    REWARD & TUNJANGAN
                </span>
                <span class="text-xs text-text-muted">/</span>
                <span class="text-xs font-medium text-text-secondary">Hak Kinerja Saya</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-sans font-bold text-text-primary tracking-tight">
                Tunjangan Kinerja & Estimasi Bonus Saya
            </h1>
            <p class="text-xs sm:text-sm text-text-secondary mt-0.5">
                Karyawan: <strong>{{ $user->name }}</strong> • Jabatan: <strong>{{ $myReward?->positionTitle ?? ($profile?->position ?? 'Staf') }}</strong>
                @if($unit) ({{ $unit->name }}) @endif
            </p>
        </div>

        <!-- Filter Periode & Triwulan -->
        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('kpi.reward') }}" class="flex items-center gap-2">
            <form method="GET" action="{{ route('kpi.reward') }}" class="flex flex-wrap items-center gap-2">
                @if($periods->count() > 1)
                    <select name="period_id" onchange="this.form.submit()" class="text-xs rounded-lg border border-border-default bg-surface-raised py-1.5 pl-2.5 pr-8 text-text-primary font-medium focus:border-brand-primary focus:ring-brand-primary/20">
                    <select name="period_id" onchange="this.form.submit()" class="min-h-[44px] text-base sm:text-xs rounded-lg border border-border-default bg-surface-raised py-1.5 pl-2.5 pr-8 text-text-primary font-medium focus:border-brand-primary focus:ring-brand-primary/20">
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" {{ $selectedPeriod?->id === $p->id ? 'selected' : '' }}>
                                Periode {{ $p->year }}
                            </option>
                        @endforeach
                    </select>
                @endif

                <select name="quarter" onchange="this.form.submit()" class="text-xs rounded-lg border border-border-default bg-surface-raised py-1.5 pl-2.5 pr-8 text-text-primary font-medium focus:border-brand-primary focus:ring-brand-primary/20">
                <select name="quarter" onchange="this.form.submit()" class="min-h-[44px] text-base sm:text-xs rounded-lg border border-border-default bg-surface-raised py-1.5 pl-2.5 pr-8 text-text-primary font-medium focus:border-brand-primary focus:ring-brand-primary/20">
                    @for($q = 1; $q <= 4; $q++)
                        <option value="{{ $q }}" {{ $activeQuarter === $q ? 'selected' : '' }}>
                            Triwulan {{ $q }} (TW {{ $q }})
                        </option>
                    @endfor
                </select>
            </form>

            <a 
                href="{{ route('kpi.print.my-reward', ['quarter' => $activeQuarter, 'period_id' => $selectedPeriod?->id]) }}" 
                target="_blank"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-semibold bg-surface-raised border border-border-default text-text-primary hover:bg-surface-muted transition-colors min-h-[36px]"
                title="Buka pratinjau dan cetak Slip Pernyataan Hak Reward & Tunjangan Resmi (PDF)"
            >
                <svg class="w-4 h-4 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Lihat / Cetak Slip PDF</span>
            </a>

            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-semibold {{ $isLocked ? 'bg-success-subtle text-success border border-success/30' : 'bg-warning-subtle text-warning border border-warning/30' }}">
                <span class="w-2 h-2 rounded-full {{ $isLocked ? 'bg-success' : 'bg-warning' }}"></span>
                {{ $isLocked ? 'REWARD RESMI TW ' . $activeQuarter : 'SIMULASI SEMENTARA TW ' . $activeQuarter }}
            </span>
        </div>
    </div>

    <!-- Alert Status Simulasi vs Final -->
    @if(! $isLocked)
        <div class="rounded-md border border-warning/30 bg-warning-subtle p-4 flex items-start gap-3.5">
            <div class="w-8 h-8 rounded-md bg-warning/15 text-warning flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="text-xs text-text-primary">
                <p class="font-bold text-sm mb-0.5 text-warning">Catatan Perhitungan Simulasi</p>
                <p class="leading-relaxed text-text-secondary">
                    Perhitungan ini bersifat estimasi live berdasarkan pencapaian berjalan. Nominal reward resmi akan dikunci setelah periode triwulan <strong>ditetapkan secara final oleh Owner Klinik</strong>.
                </p>
            </div>
        </div>
    @endif

    <!-- Alert Override Catatan Khusus Owner Jika Ada -->
    @if($myReward?->overrideNote)
        <div class="rounded-md border border-danger/30 bg-danger-subtle p-4 flex items-start gap-3.5">
            <div class="w-8 h-8 rounded-md bg-danger/15 text-danger flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <div class="text-xs text-text-primary">
                <p class="font-bold text-sm mb-0.5 text-danger">Catatan Khusus Penetapan Owner:</p>
                <p class="leading-relaxed font-medium text-danger">
                    {{ $myReward->overrideNote }}
                </p>
            </div>
        </div>
    @endif

    <!-- Ringkasan Total Reward Banner -->
    <div class="rounded-lg border border-border-default bg-surface-raised p-6 flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div class="space-y-1">
            <span class="text-xs font-semibold text-text-secondary">
                Total Estimasi Hak Reward TW {{ $activeQuarter }}
            </span>
            <div class="flex flex-wrap items-baseline gap-2 sm:gap-3">
                <span class="text-3xl sm:text-4xl font-sans font-bold text-brand-primary tracking-tight tabular-nums">
                    Rp {{ number_format($myReward?->totalRewardIdr ?? 0, 0, ',', '.') }}
                </span>
                @if(($myReward?->totalRewardIdr ?? 0) > 0)
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-brand-primary/10 text-brand-primary border border-brand-primary/20">
                        {{ \App\Support\KpiFormatHelper::terbilangRingkas($myReward?->totalRewardIdr ?? 0) }}
                    </span>
                @endif
                <span class="text-xs text-text-muted font-medium">
                    (Tunjangan + Bagian Bonus)
                </span>
            </div>
            <p class="text-xs text-text-secondary">
                Berdasarkan capaian kinerja: <strong class="font-mono text-text-primary tabular-nums">{{ number_format(($myReward?->score ?? 0) * 100, 1, ',', '.') }}%</strong> •
                Predikat: <strong class="font-bold {{ ($myReward?->predicate ?? '') === 'Sangat Baik' ? 'text-success' : (($myReward?->predicate ?? '') === 'Baik' ? 'text-brand-primary' : (($myReward?->predicate ?? '') === 'Cukup' ? 'text-warning' : 'text-danger')) }}">{{ $myReward?->predicate ?? 'Kurang' }}</strong>
            </p>
        </div>

        <div class="flex items-center gap-3 self-start md:self-center">
            <div class="p-3 rounded-md bg-surface-raised border border-border-default text-right min-w-[140px]">
                <span class="text-xs text-text-muted block">Status Bonus Tim</span>
                <span class="text-xs font-bold {{ ($calculation?->bonusStatus ?? '') === 'Cair penuh' ? 'text-success' : (($calculation?->bonusStatus ?? '') === 'Cair sebagian' ? 'text-warning' : 'text-text-muted') }}">
                    {{ $calculation?->bonusStatus ?? 'Tidak cair' }}
                </span>
            </div>
            <div class="p-3 rounded-md bg-surface-raised border border-border-default text-right min-w-[140px]">
                <span class="text-xs text-text-muted block">Persentase Hak Tunjangan</span>
                <span class="text-xs font-mono font-bold text-text-primary tabular-nums">
                    {{ number_format(($myReward?->predicateFactor ?? 0) * 100, 0) }}% dari Plafon
                </span>
            </div>
        </div>
    </div>

    <!-- Reward Cards: 2 Columns (Tunjangan Kinerja & Bonus Tim) -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 items-stretch">
        <!-- 1. Tunjangan Kinerja Individu -->
        <div class="rounded-lg border border-border-default bg-surface-raised p-5 sm:p-6 flex flex-col justify-between space-y-4">
            <div>
                <div class="flex items-center justify-between pb-3 border-b border-border-default">
                    <span class="text-xs font-bold text-brand-primary">
                        1. Tunjangan Kinerja Triwulan
                    </span>
                    <span class="px-2 py-0.5 rounded-sm text-xs font-semibold bg-success-subtle text-success border border-success/30">
                        Pasti Cair Sesuai Predikat
                    </span>
                </div>

                <div class="mt-4 space-y-3">
                    <div>
                        <span class="text-xs text-text-muted block">Tunjangan Kinerja Diterima:</span>
                        <div class="flex flex-wrap items-baseline gap-2 mt-0.5">
                            <span class="text-2xl sm:text-3xl font-bold font-mono text-success tabular-nums">
                                Rp {{ number_format($myReward?->allowanceIdr ?? 0, 0, ',', '.') }}
                            </span>
                            @if(($myReward?->allowanceIdr ?? 0) > 0)
                                <span class="text-xs font-semibold text-success bg-success-subtle px-1.5 py-0.5 rounded border border-success/20">
                                    {{ \App\Support\KpiFormatHelper::terbilangRingkas($myReward?->allowanceIdr ?? 0) }}
                                </span>
                            @endif
                            <span class="text-xs text-text-muted font-mono">
                                / Triwulan
                            </span>
                        </div>
                    </div>

                    <div class="p-3 rounded-md bg-surface-raised border border-border-default space-y-2 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-text-secondary">Plafon Maksimal Jabatan:</span>
                            <span class="font-mono font-bold text-text-primary tabular-nums">
                                Rp {{ number_format($myReward?->allowanceCapIdr ?? 0, 0, ',', '.') }}
                                @if(($myReward?->allowanceCapIdr ?? 0) > 0)
                                    <span class="text-xs font-normal text-text-muted">({{ \App\Support\KpiFormatHelper::compact($myReward?->allowanceCapIdr ?? 0) }})</span>
                                @endif
                            </span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-text-secondary">Predikat Kinerja Anda:</span>
                            <span class="font-bold font-sans {{ ($myReward?->predicate ?? '') === 'Sangat Baik' ? 'text-success' : (($myReward?->predicate ?? '') === 'Baik' ? 'text-brand-primary' : (($myReward?->predicate ?? '') === 'Cukup' ? 'text-warning' : 'text-danger')) }}">
                                {{ $myReward?->predicate ?? 'Kurang' }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-text-secondary">Hak Tunjangan Sesuai Predikat:</span>
                            <span class="font-mono font-bold text-text-primary tabular-nums">
                                {{ number_format(($myReward?->predicateFactor ?? 0) * 100, 0) }}% dari Plafon
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <p class="text-xs text-text-muted leading-relaxed pt-2 border-t border-border-default">
                * Tunjangan kinerja tetap dibayarkan penuh sesuai predikat Anda walaupun target pendapatan klinik belum tercapai.
            </p>
        </div>

        <!-- 2. Bonus Tim Klinik -->
        <div class="rounded-lg border border-border-default bg-surface-raised p-5 sm:p-6 flex flex-col justify-between space-y-4">
            <div>
                <div class="flex items-center justify-between pb-3 border-b border-border-default">
                    <span class="text-xs font-bold text-brand-primary">
                        2. Bagian Bonus Tim Klinik
                    </span>
                    <span class="px-2 py-0.5 rounded-sm text-xs font-semibold bg-brand-primary/10 text-brand-primary border border-brand-primary/20">
                        Tergantung Omzet Klinik
                    </span>
                </div>

                <div class="mt-4 space-y-3">
                    <div>
                        <span class="text-xs text-text-muted block">Bagian Bonus Anda:</span>
                        <div class="flex flex-wrap items-baseline gap-2 mt-0.5">
                            <span class="text-2xl sm:text-3xl font-bold font-mono text-text-primary tabular-nums">
                                Rp {{ number_format($myReward?->bonusShareIdr ?? 0, 0, ',', '.') }}
                            </span>
                            @if(($myReward?->bonusShareIdr ?? 0) > 0)
                                <span class="text-xs font-semibold text-brand-primary bg-brand-primary/10 px-1.5 py-0.5 rounded border border-brand-primary/20">
                                    {{ \App\Support\KpiFormatHelper::terbilangRingkas($myReward?->bonusShareIdr ?? 0) }}
                                </span>
                            @endif
                            <span class="text-xs text-text-muted tabular-nums">
                                ({{ number_format($myReward?->weightedBonusPoints ?? 0, 2) }} Poin)
                            </span>
                        </div>
                    </div>

                    <div class="p-3 rounded-md bg-surface-raised border border-border-default space-y-2 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-text-secondary">Poin Dasar Jabatan:</span>
                            <span class="font-mono font-bold text-text-primary tabular-nums">
                                {{ $myReward?->baseBonusPoints ?? 0 }} Poin
                            </span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-text-secondary">Poin Pembagi Bonus Anda:</span>
                            <span class="font-mono font-bold text-text-primary tabular-nums">
                                {{ number_format($myReward?->weightedBonusPoints ?? 0, 2) }} Poin
                            </span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-text-secondary">Status Bonus Triwulan:</span>
                            <span class="font-bold {{ ($calculation?->bonusStatus ?? '') === 'Cair penuh' ? 'text-success' : (($calculation?->bonusStatus ?? '') === 'Cair sebagian' ? 'text-warning' : 'text-text-muted') }}">
                                {{ $calculation?->bonusStatus ?? 'Tidak cair' }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <p class="text-xs text-text-muted leading-relaxed pt-2 border-t border-border-default">
                * Alokasi bonus tim dibagikan secara proporsional berdasarkan poin pembagi bonus seluruh karyawan yang berhak.
            </p>
        </div>
    </div>

    <!-- 7 Ketentuan Resmi Pembayaran Reward (Transparansi) -->
    <div class="rounded-lg border border-border-default bg-surface-raised p-5 sm:p-6 space-y-3">
        <h3 class="text-xs font-bold text-brand-primary">
            Ketentuan Resmi Pembayaran Tunjangan & Bonus Kinerja
        </h3>
        <ol class="list-decimal list-inside space-y-2 text-xs text-text-secondary leading-relaxed">
            <li>
                <strong>Waktu Pembayaran:</strong> Penilaian dan pembayaran reward dilakukan per triwulan setelah laporan KPI triwulan bersangkutan ditetapkan dan ditandatangani oleh Owner Klinik (dr. Ummi Hani).
            </li>
            <li>
                <strong>Tunjangan Kinerja:</strong> Tetap dibayarkan sesuai predikat pencapaian masing-masing staf, meskipun target pendapatan klinik secara keseluruhan belum tercapai.
            </li>
            <li>
                <strong>Bonus Tim:</strong> Hanya cair apabila target pendapatan triwulan klinik tercapai dan seluruh 6 unit kerja mencapai skor minimal (default 1.00). Status bonus: <em>Cair Penuh</em>, <em>Cair Sebagian</em>, atau <em>Tidak Cair</em>.
            </li>
            <li>
                <strong>Predikat Kurang:</strong> Karyawan dengan predikat akhir "Kurang" tidak berhak memperoleh tunjangan kinerja maupun bagian bonus tim.
            </li>
            <li>
                <strong>Kejadian Tidak Diharapkan (KTD):</strong> Staf Perawat atau Bidan yang mengalami KTD pada tindakan infus medis di triwulan dinilai otomatis memperoleh faktor pengali 0.
            </li>
            <li>
                <strong>Penetapan Khusus Owner:</strong> Unit atau staf dengan KTD serius atau pelanggaran SOP berat dapat dibatalkan hak bonus timnya setelah ditinjau langsung oleh Owner.
            </li>
            <li>
                <strong>Plafon & Poin:</strong> Besaran persentase bonus, plafon tunjangan, dan poin bonus posisi ditetapkan secara resmi oleh Owner Klinik.
            </li>
        </ol>
    </div>
</div>
@endsection
