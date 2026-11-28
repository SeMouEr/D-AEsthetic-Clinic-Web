@extends('layouts.kpi', ['title' => 'Beranda Key Performance Indicators — D\'Aesthetic Clinic by dr. Eny'])

@section('content')
<div class="space-y-6">
    <!-- Header Page & Identity -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-border-default">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-semibold tracking-wide bg-brand-primary/10 text-brand-primary border border-brand-primary/20">
                    {{ $isOwner ? 'PUSAT KENDALI OWNER' : 'RINGKASAN KPI SAYA' }}
                </span>
                <span class="text-xs text-text-muted">•</span>
                <span class="text-xs font-medium text-text-secondary">
                    {{ $isOwner ? 'Owner Klinik (dr. Ummi Hani)' : 'Karyawan Unit' }}
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-sans font-bold text-text-primary tracking-tight">
                {{ $isOwner ? 'Pusat Kendali KPI Klinik — D\'Aesthetic Clinic by dr. Eny' : 'Ringkasan Kinerja & Target Triwulan Saya' }}
            </h1>
            <p class="text-xs sm:text-sm text-text-secondary mt-0.5">
                Selamat datang, <strong class="text-text-primary">{{ $user->name }}</strong>.
                @if(! $isOwner && $unit)
                    Unit Kerja: <strong class="text-text-primary">{{ $unit->name }} ({{ $unit->code }})</strong>
                    @if($profile?->is_unit_head)
                        • <span class="font-semibold text-brand-primary">Kepala Unit</span>
                    @endif
                @elseif($isOwner && $period)
                    Pantau antrean persetujuan staf, isi indikator klinik, dan kelola pembagian bonus triwulan dari satu layar.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($periods->count() > 1)
                <form method="GET" action="{{ route('kpi.dashboard') }}">
                    <select
                        name="period_id"
                        onchange="this.form.submit()"
                        class="min-h-[40px] rounded-md border border-border-default bg-surface-raised px-3 text-xs font-semibold text-text-primary"
                    >
                        @foreach($periods as $p)
                            <option value="{{ $p->id }}" {{ $period && $period->id === $p->id ? 'selected' : '' }}>
                                Tahun {{ $p->year }} ({{ $p->status->label() }})
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif

            @if($isOwner && $period)
                <a
                    href="{{ route('kpi.kelola.karyawan') }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 min-h-[40px] rounded-md border border-border-default bg-surface-raised hover:bg-surface-muted text-xs font-semibold text-text-primary transition-colors"
                >
                    <span>Akun Karyawan KPI</span>
                </a>
            @endif

            @if($period)
                <span class="inline-flex items-center whitespace-nowrap px-3.5 py-2 min-h-[40px] rounded-md bg-surface-raised border border-border-default text-xs font-semibold text-text-primary">
                    Tahun {{ $period->year }} • <strong class="ml-1 text-brand-primary">Triwulan {{ $activeQuarter }}</strong>
                </span>
            @endif
        </div>
    </div>

    @if(! $period)
        <div class="rounded-lg border border-border-default bg-surface-raised p-8 text-center space-y-3">
            <h2 class="text-base font-bold text-text-primary">Belum Ada Periode KPI Aktif</h2>
            <p class="text-xs text-text-secondary max-w-md mx-auto">
                Periode tahunan KPI belum dibuat. Owner dapat memulai tahun baru dalam satu klik dari menu Pengaturan Tahun.
            </p>
            @if($isOwner)
                <div class="pt-1">
                    <a href="{{ route('kpi.kelola.periode') }}" class="inline-flex items-center px-4 py-2.5 min-h-[44px] rounded-md bg-brand-primary hover:bg-brand-primary-hover text-xs font-semibold text-text-inverse">
                        Buka Pengaturan Tahun KPI
                    </a>
                </div>
            @endif
        </div>
    @elseif(! $isOwner)
        {{-- ================================================================= --}}
        {{-- TAMPILAN KARYAWAN (SEDERHANA, BAHASA AWAM, FOKUS AKSI)            --}}
        {{-- ================================================================= --}}
        @php
            $totalInd = $indicators->count();
            $filledInd = $realizationsMap->filter(fn ($r) => $r->value !== null)->count();
            $verifiedInd = $realizationsMap->filter(fn ($r) => $r->status === \App\Enums\Kpi\RealizationStatus::TERVERIFIKASI)->count();
            $submittedInd = $realizationsMap->filter(fn ($r) => $r->status === \App\Enums\Kpi\RealizationStatus::DIAJUKAN)->count();
            $scorePct = $sheetScore ? round($sheetScore->finalScore * 100, 1) : 0;
            $predicate = $sheetScore?->predicate ?? 'Belum Dinilai';
        @endphp

        @if($rejectedRealizations->isNotEmpty())
            <div class="rounded-lg border border-danger/40 bg-danger-subtle p-4 sm:p-5 space-y-2.5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-danger">
                            Ada {{ $rejectedRealizations->count() }} Indikator yang Perlu Diperbaiki pada TW {{ $activeQuarter }}
                        </h2>
                        <p class="text-xs text-text-secondary mt-0.5">
                            Silakan periksa catatan Owner di bawah lalu kirim ulang angka perbaikannya.
                        </p>
                    </div>
                    <a
                        href="{{ route('kpi.sheet') }}"
                        class="inline-flex items-center justify-center px-4 py-2 min-h-[44px] rounded-md bg-danger text-text-inverse text-xs font-bold shrink-0"
                    >
                        Perbaiki Sekarang
                    </a>
                </div>
                <ul class="space-y-1.5 pt-2 border-t border-danger/20 text-xs">
                    @foreach($rejectedRealizations as $indId => $rej)
                        @php $rejInd = $indicators->firstWhere('id', $indId); @endphp
                        <li class="text-text-primary">
                            <strong>#{{ $rejInd?->number }} {{ $rejInd?->name }}:</strong>
                            <span class="text-danger">{{ $rej->reject_reason ?: 'Mohon cek ulang kesesuaian data.' }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- 3 Kartu Utama Karyawan -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Kartu 1: Skor & Predikat -->
            <div class="rounded-lg border border-border-default bg-surface-raised p-5 flex flex-col justify-between space-y-3">
                <div>
                    <span class="text-xs font-semibold text-text-secondary block">Capaian Kinerja Saya (TW {{ $activeQuarter }})</span>
                    <div class="flex items-baseline justify-between gap-2 mt-1">
                        <span class="text-3xl font-bold font-mono text-text-primary tabular-nums">
                            {{ number_format($scorePct, 1, ',', '.') }}%
                        </span>
                        <span class="px-2.5 py-0.5 rounded-sm text-xs font-semibold {{ $scorePct >= 100 ? 'bg-success-subtle text-success border border-success/30' : ($scorePct >= 85 ? 'bg-brand-primary/10 text-brand-primary border border-brand-primary/20' : ($scorePct >= 70 ? 'bg-warning-subtle text-warning border border-warning/30' : 'bg-surface-muted text-text-secondary border border-border-default')) }}">
                            {{ $predicate }}
                        </span>
                    </div>
                </div>
                <div class="space-y-1.5">
                    <div class="w-full h-2 rounded-sm bg-surface-muted overflow-hidden">
                        <div class="h-full bg-brand-primary" style="width: {{ min(100, max(0, $scorePct)) }}%"></div>
                    </div>
                    <p class="text-xs text-text-muted">
                        Target minimal predikat Sangat Baik adalah <strong>100%</strong>.
                    </p>
                </div>
            </div>

            <!-- Kartu 2: Tugas Pengisian Triwulan Ini -->
            <div class="rounded-lg border border-border-default bg-surface-raised p-5 flex flex-col justify-between space-y-3">
                <div>
                    <span class="text-xs font-semibold text-text-secondary block">Progres Pengisian KPI TW {{ $activeQuarter }}</span>
                    <div class="flex items-baseline gap-2 mt-1">
                        <span class="text-3xl font-bold font-mono text-brand-primary tabular-nums">
                            {{ $filledInd }} / {{ $totalInd }}
                        </span>
                        <span class="text-xs text-text-secondary font-medium">indikator terisi</span>
                    </div>
                    <p class="text-xs text-text-muted mt-1">
                        {{ $verifiedInd }} disetujui Owner • {{ $submittedInd }} menunggu persetujuan
                    </p>
                </div>

                <a
                    href="{{ route('kpi.sheet') }}"
                    class="w-full inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] rounded-md bg-brand-primary hover:bg-brand-primary-hover text-xs sm:text-sm font-bold text-text-inverse transition-colors"
                >
                    {{ $filledInd < $totalInd ? 'Isi Capaian KPI Sekarang' : 'Lihat / Perbarui Isian KPI' }}
                </a>
            </div>

            <!-- Kartu 3: Estimasi Tunjangan & Bonus -->
            <div class="rounded-lg border border-border-default bg-surface-raised p-5 flex flex-col justify-between space-y-3">
                <div>
                    <span class="text-xs font-semibold text-text-secondary block">Estimasi Tunjangan &amp; Bonus TW {{ $activeQuarter }}</span>
                    <span class="text-2xl sm:text-3xl font-bold font-mono text-success tabular-nums block mt-1">
                        {{ \App\Support\KpiFormatHelper::idr($myReward?->totalRewardIdr ?? 0) }}
                    </span>
                    <p class="text-xs text-text-muted mt-1">
                        Tunjangan posisi: <strong class="text-text-primary tabular-nums">{{ \App\Support\KpiFormatHelper::idr($myReward?->allowanceIdr ?? 0) }}</strong>
                    </p>
                </div>

                <a
                    href="{{ route('kpi.reward') }}"
                    class="w-full inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] rounded-md border border-border-default bg-surface hover:bg-surface-muted text-xs font-semibold text-text-primary transition-colors"
                >
                    Lihat Rincian Tunjangan &amp; Slip PDF
                </a>
            </div>
        </div>

        <!-- Daftar Target & Realisasi Saya (Skala Manusia) -->
        <div class="rounded-lg border border-border-default bg-surface-raised overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-border-default flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-text-primary">
                        Daftar Target Triwulan {{ $activeQuarter }} Saya
                    </h2>
                    <p class="text-xs text-text-secondary mt-0.5">
                        Seluruh angka ditampilkan langsung dalam Rupiah penuh dan persentase yang mudah dibaca.
                    </p>
                </div>
                <a href="{{ route('kpi.print.my-sheet', ['period_id' => $period->id]) }}" target="_blank" class="text-xs font-semibold text-link hover:underline">
                    Cetak Lembar KPI PDF
                </a>
            </div>

            <div class="divide-y divide-border-default">
                @forelse($indicators as $ind)
                    @php
                        $targetVal = $ind->targets->first()?->value;
                        $realObj = $realizationsMap->get($ind->id);
                        $realVal = $realObj?->value;
                        $statusLabel = match ($realObj?->status?->value) {
                            'terverifikasi' => 'Disetujui',
                            'diajukan' => 'Menunggu Owner',
                            'ditolak' => 'Perlu Perbaikan',
                            'draft' => 'Draf Sementara',
                            default => 'Belum Diisi',
                        };
                        $statusBadge = match ($realObj?->status?->value) {
                            'terverifikasi' => 'bg-success-subtle text-success border-success/30',
                            'diajukan' => 'bg-brand-primary/10 text-brand-primary border-brand-primary/30',
                            'ditolak' => 'bg-danger-subtle text-danger border-danger/30',
                            'draft' => 'bg-warning-subtle text-warning border-warning/30',
                            default => 'bg-surface-muted text-text-muted border-border-default',
                        };
                    @endphp
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-surface-muted/30">
                        <div class="space-y-0.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold text-brand-primary">#{{ $ind->number }}</span>
                                <span class="text-sm font-semibold text-text-primary">{{ $ind->name }}</span>
                            </div>
                            <p class="text-xs text-text-secondary">
                                Porsi nilai {{ \App\Support\KpiFormatHelper::cleanPercent($ind->weight) }}
                                • {{ \App\Support\KpiFormatHelper::humanNatureLabel($ind->nature->value, $activeQuarter) }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center justify-between sm:justify-end gap-4 shrink-0">
                            <div class="text-left sm:text-right">
                                <span class="text-xs text-text-muted block">Target</span>
                                <span class="text-xs sm:text-sm font-mono font-semibold text-text-primary tabular-nums">
                                    {{ \App\Support\KpiFormatHelper::formatHumanValue($targetVal, $ind->uom) }}
                                </span>
                            </div>
                            <div class="text-left sm:text-right min-w-[110px]">
                                <span class="text-xs text-text-muted block">Capaian Saya</span>
                                <span class="text-xs sm:text-sm font-mono font-bold text-brand-primary tabular-nums">
                                    {{ $realVal !== null ? \App\Support\KpiFormatHelper::formatHumanValue($realVal, $ind->uom) : 'Belum diisi' }}
                                </span>
                            </div>
                            <span class="px-2.5 py-1 rounded-sm border text-xs font-semibold {{ $statusBadge }}">
                                {{ $statusLabel }}
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-text-secondary">
                        Belum ada indikator pada lembar Anda.
                    </div>
                @endforelse
            </div>
        </div>
    @else
        {{-- ================================================================= --}}
        {{-- TAMPILAN OWNER (PUSAT KENDALI TRIWULAN)                           --}}
        {{-- ================================================================= --}}
        @php
            $oc = $ownerControl ?? [];
            $clinicScoreDto = $oc['clinic_score'] ?? null;
            $pendingCount = (int) ($oc['pending_count'] ?? 0);
            $manualFilled = (int) ($oc['manual_filled_count'] ?? 0);
            $manualTotal = (int) ($oc['manual_total_count'] ?? 0);
            $manualUnfilled = (int) ($oc['manual_unfilled_count'] ?? 0);
            $rewardData = $oc['reward_summary'] ?? null;
            $totalRewardIdr = (int) ($rewardData['totalRewardIdr'] ?? 0);
            $unitCards = $oc['unit_cards'] ?? [];
            $beauticianCards = $oc['beautician_cards'] ?? [];
            $revTargetIdr = (int) ($oc['revenue_target_idr'] ?? 0);
            $revRealIdr = (int) ($oc['revenue_realization_idr'] ?? 0);
            $revPct = $revTargetIdr > 0 ? round(($revRealIdr / $revTargetIdr) * 100, 1) : 0;
            $doctorUnitCard = collect($unitCards)->first(fn ($c) => ($c['unit']?->code ?? null) === 'U1');
            $doctorScoreDto = $doctorUnitCard['score_dto'] ?? null;
            $doctorScorePct = $doctorScoreDto ? round($doctorScoreDto->finalScore * 100, 1) : 0;
        @endphp

        <!-- Capaian Omzet Klinik TW Berjalan vs Target -->
        <div class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-5 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-brand-primary block">Omzet Klinik Triwulan {{ $activeQuarter }}</span>
                    <div class="flex flex-wrap items-baseline gap-2 mt-1">
                        <span class="text-xl sm:text-2xl font-bold font-mono text-text-primary tabular-nums">
                            {{ \App\Support\KpiFormatHelper::idr($revRealIdr) }}
                        </span>
                        <span class="text-xs text-text-secondary tabular-nums">
                            dari target <strong class="text-text-primary">{{ \App\Support\KpiFormatHelper::idr($revTargetIdr) }}</strong>
                            ({{ number_format($revPct, 1, ',', '.') }}%)
                        </span>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    @if($revTargetIdr > 0 && $revRealIdr >= $revTargetIdr)
                        <span class="px-2.5 py-1 rounded-sm bg-success-subtle text-success border border-success/30 text-xs font-semibold">
                            Target Omzet Tercapai
                        </span>
                    @else
                        <span class="px-2.5 py-1 rounded-sm bg-warning-subtle text-warning border border-warning/30 text-xs font-semibold">
                            Belum Capai Target
                        </span>
                    @endif
                    <a href="{{ route('kpi.revenue') }}" class="px-3 py-1.5 min-h-[38px] inline-flex items-center rounded-md border border-border-default bg-surface hover:bg-surface-muted text-xs font-semibold text-brand-primary transition-colors">
                        Kelola Omzet
                    </a>
                </div>
            </div>
            <div class="w-full h-2.5 rounded-sm bg-surface-muted overflow-hidden">
                <div class="h-full {{ ($revTargetIdr > 0 && $revRealIdr >= $revTargetIdr) ? 'bg-success' : 'bg-brand-primary' }}" style="width: {{ min(100, max(0, $revPct)) }}%"></div>
            </div>
        </div>

        <!-- 4 Kartu Tindakan Cepat Owner -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <!-- Langkah 1: Isi KPI Dokter (U1) -->
            <div class="rounded-lg border border-border-default bg-surface-raised p-5 flex flex-col justify-between space-y-3">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-brand-primary">1. Isi KPI Dokter (U1)</span>
                        <span class="px-2 py-0.5 rounded-sm bg-brand-primary/10 text-brand-primary font-mono text-xs font-bold tabular-nums">
                            {{ number_format($doctorScorePct, 1, ',', '.') }}%
                        </span>
                    </div>
                    <p class="text-3xl font-bold font-mono text-text-primary tabular-nums mt-2">
                        {{ $doctorUnitCard['filled_indicators'] ?? 0 }}/{{ $doctorUnitCard['total_indicators'] ?? 0 }}
                        <span class="text-sm font-sans font-medium text-text-secondary">indikator terisi</span>
                    </p>
                    <p class="text-xs text-text-secondary mt-1">
                        Isi omzet bulanan dan capaian Layanan Medis Dokter secara langsung dari panel ini.
                    </p>
                </div>

                <a
                    href="{{ route('kpi.sheet', array_filter(['unit_id' => $doctorUnitCard['unit']?->id ?? null, 'period_id' => $period->id])) }}"
                    class="w-full inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] rounded-md bg-brand-primary hover:bg-brand-primary-hover text-text-inverse font-bold text-xs transition-colors"
                >
                    Isi KPI Dokter Sekarang
                </a>
            </div>

            <!-- Langkah 2: Persetujuan Staf -->
            <div class="rounded-lg border border-border-default bg-surface-raised p-5 flex flex-col justify-between space-y-3">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-brand-primary">2. Persetujuan Staf</span>
                        @if($pendingCount > 0)
                            <span class="px-2 py-0.5 rounded-sm bg-brand-accent text-brand-primary font-mono text-xs font-bold tabular-nums">
                                {{ $pendingCount }} Menunggu
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded-sm bg-success-subtle text-success border border-success/30 text-xs font-semibold">
                                Bersih
                            </span>
                        @endif
                    </div>
                    <p class="text-3xl font-bold font-mono text-text-primary tabular-nums mt-2">
                        {{ $pendingCount }} <span class="text-sm font-sans font-medium text-text-secondary">pengajuan baru</span>
                    </p>
                    <p class="text-xs text-text-secondary mt-1">
                        Setujui massal, koreksi, atau kembalikan realisasi yang dikirim oleh kepala unit dan terapis.
                    </p>
                </div>

                <a
                    href="{{ route('kpi.kelola.verifikasi') }}"
                    class="w-full inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] rounded-md {{ $pendingCount > 0 ? 'bg-brand-primary hover:bg-brand-primary-hover text-text-inverse font-bold' : 'border border-border-default bg-surface hover:bg-surface-muted text-text-primary font-semibold' }} text-xs transition-colors"
                >
                    {{ $pendingCount > 0 ? 'Periksa & Setujui Pengajuan' : 'Buka Halaman Verifikasi' }}
                </a>
            </div>

            <!-- Langkah 3: Isi Indikator Klinik Owner -->
            <div class="rounded-lg border border-border-default bg-surface-raised p-5 flex flex-col justify-between space-y-3">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-brand-primary">3. Indikator Klinik Owner</span>
                        <span class="text-xs font-mono font-bold text-text-secondary tabular-nums">
                            {{ $manualFilled }}/{{ $manualTotal }} Terisi
                        </span>
                    </div>
                    <p class="text-3xl font-bold font-mono text-text-primary tabular-nums mt-2">
                        {{ $manualUnfilled }} <span class="text-sm font-sans font-medium text-text-secondary">belum diisi</span>
                    </p>
                    <p class="text-xs text-text-secondary mt-1">
                        Isi indikator level Pimpinan Klinik langsung dalam satu halaman tanpa membuka modal satu per satu.
                    </p>
                </div>

                <a
                    href="{{ route('kpi.kelola.monitoring') }}"
                    class="w-full inline-flex items-center justify-center px-4 py-2.5 min-h-[44px] rounded-md {{ $manualUnfilled > 0 ? 'bg-brand-primary hover:bg-brand-primary-hover text-text-inverse font-bold' : 'border border-border-default bg-surface hover:bg-surface-muted text-text-primary font-semibold' }} text-xs transition-colors"
                >
                    Isi Cepat Indikator Klinik
                </a>
            </div>

            <!-- Langkah 4: Skor Klinik & Estimasi Reward -->
            <div class="rounded-lg border border-border-default bg-surface-raised p-5 flex flex-col justify-between space-y-3">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-brand-primary">4. Skor &amp; Reward Tim</span>
                        <span class="px-2 py-0.5 rounded-sm bg-surface-muted text-text-primary border border-border-default text-xs font-semibold">
                            {{ $clinicScoreDto?->predicate ?? '—' }}
                        </span>
                    </div>
                    <div class="flex items-baseline justify-between gap-2 mt-2">
                        <span class="text-3xl font-bold font-mono text-brand-primary tabular-nums">
                            {{ $clinicScoreDto ? number_format($clinicScoreDto->finalScore * 100, 1, ',', '.') . '%' : '—' }}
                        </span>
                        <span class="text-xs font-mono font-semibold text-success tabular-nums">
                            {{ \App\Support\KpiFormatHelper::compact($totalRewardIdr) }}
                        </span>
                    </div>
                    <p class="text-xs text-text-secondary mt-1">
                        Total estimasi tunjangan &amp; bonus seluruh staf pada TW {{ $activeQuarter }}: <strong class="text-text-primary tabular-nums">{{ \App\Support\KpiFormatHelper::idr($totalRewardIdr) }}</strong>.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <a
                        href="{{ route('kpi.kelola.rekap') }}"
                        class="inline-flex items-center justify-center px-3 py-2 min-h-[44px] rounded-md border border-border-default bg-surface hover:bg-surface-muted text-xs font-semibold text-text-primary transition-colors"
                    >
                        Rapor Unit
                    </a>
                    <a
                        href="{{ route('kpi.kelola.reward') }}"
                        class="inline-flex items-center justify-center px-3 py-2 min-h-[44px] rounded-md border border-border-default bg-surface hover:bg-surface-muted text-xs font-semibold text-brand-primary transition-colors"
                    >
                        Kelola Reward
                    </a>
                </div>
            </div>
        </div>

        <!-- Pantauan Progres 6 Unit Kerja -->
        <div class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-border-default">
                <div>
                    <h2 class="text-base font-bold text-text-primary">
                        Status Capaian 6 Unit Kerja (Triwulan {{ $activeQuarter }})
                    </h2>
                    <p class="text-xs text-text-secondary mt-0.5">
                        Klik salah satu unit untuk melihat atau mengisi langsung lembar KPI dan omzet bulanannya.
                    </p>
                </div>
                <a href="{{ route('kpi.revenue') }}" class="text-xs font-semibold text-link hover:underline">
                    Buka Rekap Omzet Bulanan Unit
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                @foreach($unitCards as $uc)
                    @php
                        $uObj = $uc['unit'];
                        $sDto = $uc['score_dto'];
                        $uPct = $sDto ? round($sDto->finalScore * 100, 1) : 0;
                    @endphp
                    <div class="rounded-md border border-border-default bg-surface p-4 flex flex-col justify-between space-y-3">
                        <div class="space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2 py-0.5 rounded-sm bg-brand-primary/10 text-brand-primary font-mono text-xs font-bold">
                                    {{ $uObj->code }}
                                </span>
                                @if($uc['pending_count'] > 0)
                                    <span class="px-2 py-0.5 rounded-sm bg-warning-subtle text-warning border border-warning/30 text-xs font-semibold">
                                        {{ $uc['pending_count'] }} menunggu setuju
                                    </span>
                                @else
                                    <span class="text-xs font-mono text-text-secondary tabular-nums">
                                        {{ $uc['filled_indicators'] }}/{{ $uc['total_indicators'] }} terisi
                                    </span>
                                @endif
                            </div>
                            <h3 class="text-sm font-bold text-text-primary">{{ $uObj->name }}</h3>
                        </div>

                        <div class="flex items-end justify-between gap-2 pt-2 border-t border-border-subtle">
                            <div>
                                <span class="text-xs text-text-muted block">Skor Unit</span>
                                <div class="flex flex-wrap items-baseline gap-1.5 mt-0.5">
                                    <span class="text-lg font-bold font-mono text-text-primary tabular-nums">
                                        {{ number_format($uPct, 1, ',', '.') }}%
                                    </span>
                                    <span class="text-xs font-medium text-text-secondary">
                                        {{ $sDto?->predicate ?? '—' }}
                                    </span>
                                </div>
                            </div>
                            <a
                                href="{{ route('kpi.sheet', ['unit_id' => $uObj->id, 'period_id' => $period->id]) }}"
                                class="px-3 py-1.5 min-h-[38px] inline-flex items-center whitespace-nowrap rounded-md border border-border-default bg-surface-raised hover:bg-surface-muted text-xs font-semibold text-brand-primary transition-colors shrink-0"
                            >
                                Buka Lembar
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        @if(! empty($beauticianCards))
            <!-- Pantauan Progres Individu Terapis Beautician (U2) -->
            <div class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-5 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-border-default">
                    <div>
                        <h2 class="text-base font-bold text-text-primary">
                            Progres Setor Individu Terapis Beautician (Triwulan {{ $activeQuarter }})
                        </h2>
                        <p class="text-xs text-text-secondary mt-0.5">
                            Nilai dari masing-masing terapis di bawah ini otomatis dihitung ke skor Unit Beautician (U2).
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                    @foreach($beauticianCards as $bc)
                        <div class="rounded-md border border-border-default bg-surface p-4 flex flex-col justify-between space-y-3">
                            <div class="space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="px-2 py-0.5 rounded-sm bg-brand-primary/10 text-brand-primary text-xs font-semibold">
                                        {{ $bc['qualification_label'] }}
                                    </span>
                                    @if($bc['pending_count'] > 0)
                                        <span class="px-2 py-0.5 rounded-sm bg-warning-subtle text-warning border border-warning/30 text-xs font-semibold">
                                            {{ $bc['pending_count'] }} menunggu setuju
                                        </span>
                                    @else
                                        <span class="text-xs font-mono text-text-secondary tabular-nums">
                                            {{ $bc['filled_indicators'] }}/{{ $bc['total_indicators'] }} terisi
                                        </span>
                                    @endif
                                </div>
                                <h3 class="text-sm font-bold text-text-primary">{{ $bc['user']->name }}</h3>
                            </div>

                            <div class="flex items-end justify-between gap-2 pt-2 border-t border-border-subtle">
                                <div>
                                    <span class="text-xs text-text-muted block">Capaian Individu</span>
                                    <div class="flex flex-wrap items-baseline gap-1.5 mt-0.5">
                                        <span class="text-lg font-bold font-mono text-text-primary tabular-nums">
                                            {{ number_format($bc['score_pct'], 1, ',', '.') }}%
                                        </span>
                                        <span class="text-xs font-medium text-text-secondary">
                                            {{ $bc['predicate'] }}
                                        </span>
                                    </div>
                                </div>
                                <a
                                    href="{{ route('kpi.sheet', ['employee_id' => $bc['user']->id, 'period_id' => $period->id]) }}"
                                    class="px-3 py-1.5 min-h-[38px] inline-flex items-center whitespace-nowrap rounded-md border border-border-default bg-surface-raised hover:bg-surface-muted text-xs font-semibold text-brand-primary transition-colors shrink-0"
                                >
                                    Buka Lembar
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Pintasan Pengaturan Awal Tahun (4 Langkah Rapi) -->
        <div class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-5 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-text-primary">Pengaturan Tahun, Staf, &amp; Target KPI</h2>
                    <p class="text-xs text-text-secondary">Gunakan urutan 4 langkah berikut saat menyiapkan awal tahun atau menyesuaikan target klinik.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <a href="{{ route('kpi.kelola.periode') }}" class="rounded-md border border-border-default bg-surface hover:bg-surface-muted p-3.5 space-y-1 transition-colors">
                    <span class="text-xs font-bold text-brand-primary">Langkah 1</span>
                    <h3 class="text-sm font-bold text-text-primary">Tahun &amp; Target Utama</h3>
                    <p class="text-xs text-text-secondary">Atur target omzet, kunjungan, dan triwulan aktif.</p>
                </a>
                <a href="{{ route('kpi.kelola.karyawan') }}" class="rounded-md border border-border-default bg-surface hover:bg-surface-muted p-3.5 space-y-1 transition-colors">
                    <span class="text-xs font-bold text-brand-primary">Langkah 2</span>
                    <h3 class="text-sm font-bold text-text-primary">Staf &amp; Unit Kerja</h3>
                    <p class="text-xs text-text-secondary">{{ $oc['active_staff_count'] ?? 0 }} akun staf aktif pada 6 unit kerja klinik.</p>
                </a>
                <a href="{{ route('kpi.kelola.indikator') }}" class="rounded-md border border-border-default bg-surface hover:bg-surface-muted p-3.5 space-y-1 transition-colors">
                    <span class="text-xs font-bold text-brand-primary">Langkah 3</span>
                    <h3 class="text-sm font-bold text-text-primary">Indikator &amp; Porsi Unit</h3>
                    <p class="text-xs text-text-secondary">Sesuaikan bobot indikator (100%) dan porsi pembagian target.</p>
                </a>
                <a href="{{ route('kpi.kelola.setting') }}" class="rounded-md border border-border-default bg-surface hover:bg-surface-muted p-3.5 space-y-1 transition-colors">
                    <span class="text-xs font-bold text-brand-primary">Langkah 4</span>
                    <h3 class="text-sm font-bold text-text-primary">Aturan Nilai &amp; PDF</h3>
                    <p class="text-xs text-text-secondary">Batas predikat penilaian dan nama penandatangan laporan.</p>
                </a>
            </div>
        </div>
    @endif
</div>
@endsection
