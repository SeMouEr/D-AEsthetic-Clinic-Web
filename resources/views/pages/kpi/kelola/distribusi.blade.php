@extends('layouts.kpi', ['title' => 'Distribusi Target & Saling Isi — Modul KPI'])

@section('content')
<div class="space-y-6">
    <x-kpi.owner-workflow-tabs group="pengaturan" />

    <!-- Header Page & Period Selector -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-border-default">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-semibold tracking-wide bg-brand-primary/10 text-brand-primary border border-brand-primary/20">
                    PENGELOLAAN MASTER
                </span>
                <span class="text-xs text-text-muted">/</span>
                <span class="text-xs font-medium text-text-secondary">Distribusi & Saling Isi</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-sans font-bold text-text-primary tracking-tight">
                Distribusi Target Klinik, Saling Isi, & Faktor Beautician
            </h1>
            <p class="text-xs sm:text-sm text-text-secondary mt-0.5">
                Atur pembagian persentase KPI klinik ke unit pelaksana, mekanisme saling isi Front Office ↔ Marketing, dan faktor individu Beautician.
            </p>
        </div>

        <!-- Period Selector -->
        <div class="flex items-center gap-3">
            <form method="GET" action="{{ route('kpi.kelola.distribusi') }}" class="flex items-center gap-2">
                <label for="period-select" class="text-xs font-medium text-text-secondary whitespace-nowrap">Tahun:</label>
                <select 
                    id="period-select"
                    name="period_id" 
                    onchange="this.form.submit()" 
                    class="h-9 text-xs sm:text-sm rounded-lg border border-border-default bg-surface-raised px-3 py-1 font-medium text-text-primary focus:border-brand-primary"
                >
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" {{ $selectedPeriod && $selectedPeriod->id === $p->id ? 'selected' : '' }}>
                            Tahun {{ $p->year }} ({{ $p->status->label() }})
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    <!-- Alert Warning Beautician jika belum ada staf Perawat / Bidan -->
    @if(! $hasPerawatBidan)
        <div class="rounded-md border border-warning/30 bg-warning-subtle p-4 sm:p-5 text-text-primary flex items-start gap-3.5">
            <svg class="w-5 h-5 shrink-0 text-warning mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <div class="text-xs leading-relaxed">
                <p class="font-bold text-warning text-sm mb-0.5">Peringatan Kualifikasi Unit Beautician</p>
                <p class="text-text-secondary">
                    Saat ini <strong>belum ada karyawan berkualifikasi Perawat atau Bidan yang aktif</strong> di Unit Beautician. 
                    Target indikator <em>Tindakan Infus</em> tidak akan terdistribusi ke lembar individu sebelum karyawan berkualifikasi terkait didaftarkan di modul akun karyawan.
                </p>
            </div>
        </div>
    @endif

    <!-- 1. Blok Distribusi Target Klinik -> Unit -->
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-text-primary">1. Porsi Distribusi Target Klinik ke Unit</h2>
                <p class="text-xs text-text-secondary mt-0.5">
                    Target indikator klinik dibagikan berdasarkan persentase porsi. Unit penampung sisa memastikan total alokasi selalu tepat sama dengan target klinik.
                </p>
            </div>
        </div>

        @if($selectedPeriod)
            <form method="POST" action="{{ route('kpi.kelola.distribusi.shares', $selectedPeriod) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="_human_scale" value="1">

                @forelse($distributionGroups as $group)
                    @php 
                        $clinic = $group['clinic_indicator'];
                    @endphp
                    <div class="bg-surface-raised rounded-lg border border-border-default overflow-hidden">
                        <div class="p-3.5 sm:p-4 bg-surface-raised flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-border-default">
                            <div class="flex items-center gap-2.5">
                                <span class="px-2 py-0.5 rounded-sm bg-brand-primary/10 text-brand-primary font-mono font-bold text-xs tabular-nums">
                                    KPI #{{ $clinic->number }}
                                </span>
                                <div>
                                    <h3 class="text-xs sm:text-sm font-bold text-text-primary">{{ $clinic->name }}</h3>
                                    <p class="text-xs text-text-muted tabular-nums">
                                        Satuan: {{ \App\Support\KpiFormatHelper::isRupiahUom($clinic->uom) ? 'Rupiah Penuh' : $clinic->uom }} • Target TW 1: <strong>{{ \App\Support\KpiFormatHelper::formatHumanValue($group['q1_target'], $clinic->uom) }}</strong>
                                    </p>
                                </div>
                            </div>

                            <div>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-sm text-xs font-semibold tabular-nums {{ $group['matches_clinic'] ? 'bg-success-subtle text-success border border-success/30' : 'bg-danger-subtle text-danger border border-danger/30' }}">
                                    @if($group['matches_clinic'])
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        <span>Sesuai target klinik ({{ $group['total_percent'] * 100 }}%)</span>
                                    @else
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                        <span>Tidak sama dengan target klinik ({{ $group['total_percent'] * 100 }}%)</span>
                                    @endif
                                </span>
                            </div>
                        </div>

                        <!-- Shares Table -->
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-surface-muted text-text-secondary border-b border-border-default text-xs font-semibold">
                                    <tr>
                                        <th class="px-4 py-2.5">Unit penerima</th>
                                        <th class="px-4 py-2.5">Indikator terkait</th>
                                        <th class="px-4 py-2.5 text-center w-36">Porsi distribusi (%)</th>
                                        <th class="px-4 py-2.5 text-center w-32">Penampung sisa</th>
                                        <th class="px-4 py-2.5 text-right w-36">Simulasi TW 1</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-border-default">
                                    @foreach($group['shares'] as $share)
                                        <tr class="hover:bg-surface-muted/40 transition-colors">
                                            <td class="px-4 py-3 font-semibold text-text-primary whitespace-nowrap">
                                                {{ $share->unitIndicator->unit?->name ?? '—' }}
                                                <span class="text-text-muted font-mono font-normal">({{ $share->unitIndicator->unit?->code }})</span>
                                            </td>
                                            <td class="px-4 py-3 text-text-secondary">
                                                #{{ $share->unitIndicator->number }} — {{ $share->unitIndicator->name }}
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                <input type="hidden" name="shares[{{ $share->id }}][id]" value="{{ $share->id }}">
                                                <div class="relative inline-block w-28">
                                                    <input 
                                                        type="text" 
                                                        inputmode="decimal"
                                                        name="shares[{{ $share->id }}][share_percent]" 
                                                        value="{{ $share->is_remainder ? \App\Support\KpiFormatHelper::toHumanInputDisplay($share->share_percent, '%') : \App\Support\KpiFormatHelper::toHumanInputDisplay($share->share_percent ?? 0, '%') }}" 
                                                        @if($selectedPeriod->isLocked())
                                                            disabled
                                                        @elseif($share->is_remainder)
                                                            readonly
                                                            placeholder="Sisa"
                                                        @else
                                                            required
                                                        @endif
                                                        class="w-full min-h-[40px] text-base sm:text-xs font-mono font-bold text-center rounded-md border border-border-default bg-surface-raised pl-2 pr-6 text-text-primary tabular-nums focus:border-brand-primary disabled:opacity-60 read-only:bg-surface-muted/60 read-only:text-text-muted"
                                                    >
                                                    <span class="absolute right-2 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted">%</span>
                                                </div>
                                                <span class="block text-xs text-text-muted mt-0.5 tabular-nums">
                                                    {{ $share->is_remainder ? 'Menyesuaikan sisa 100%' : 'Ketik persen (0–100)' }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                @if($share->is_remainder)
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-sm text-xs font-semibold bg-brand-primary/10 text-brand-primary border border-brand-primary/20">
                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                                        </svg>
                                                        <span>Penampung sisa</span>
                                                    </span>
                                                    <input type="hidden" name="shares[{{ $share->id }}][is_remainder]" value="1">
                                                @else
                                                    <span class="text-text-muted text-xs">—</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-right font-mono font-bold text-text-primary whitespace-nowrap tabular-nums">
                                                <span>{{ \App\Support\KpiFormatHelper::formatHumanValue($group['allocated_q1'][$share->id] ?? 0, $clinic->uom) }}</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center bg-surface-raised rounded-lg border border-border-default text-xs text-text-muted">
                        Belum ada skema distribusi indikator klinik pada periode ini.
                    </div>
                @endforelse

                @if(! $selectedPeriod->isLocked() && count($distributionGroups) > 0)
                    <div class="flex justify-end pt-1">
                        <button 
                            type="submit" 
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-md bg-brand-primary hover:bg-brand-primary-hover text-text-inverse text-xs sm:text-sm font-semibold transition-colors min-h-[44px]"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Simpan Perubahan Porsi Distribusi</span>
                        </button>
                    </div>
                @endif
            </form>
        @endif
    </div>

    <!-- 2 Column Layout: Blok Saling Isi FO ↔ MKT & Blok Beautician Factors -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Blok Saling Isi Front Office ↔ Marketing (Col 7) -->
        <div class="lg:col-span-7 bg-surface-raised rounded-lg border border-border-default p-4 sm:p-6 space-y-4">
            <div class="pb-3 border-b border-border-default">
                <div class="flex items-center gap-1.5 text-brand-primary font-bold text-xs uppercase tracking-wider mb-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                    <span>Mekanisme Saling Isi Otomatis</span>
                </div>
                <h3 class="text-sm sm:text-base font-bold text-text-primary">
                    Front Office (U3) ↔ Marketing (U4)
                </h3>
                <p class="text-xs text-text-secondary mt-0.5 leading-relaxed">
                    Kedua unit saling melengkapi. Jika capaian gabungan lebih tinggi daripada capaian sendiri, sistem secara otomatis menerapkan capaian gabungan pada triwulan tersebut.
                </p>
            </div>

            <div class="p-3.5 rounded-md bg-surface border border-border-default space-y-1.5 text-xs text-text-secondary leading-relaxed">
                <p class="font-bold text-text-primary">Cara Kerja Saling Bantu secara Sederhana:</p>
                <p>
                    Apabila salah satu unit (misal Front Office) sedang kurang dari targetnya sendiri, namun unit pasangannya (Marketing) melampaui target sehingga <strong>total gabungan keduanya lebih tinggi</strong>, maka sistem otomatis mengangkat nilai unit tersebut menggunakan capaian gabungan. Sebaliknya, unit yang sudah tinggi nilainya tidak akan pernah dirugikan.
                </p>
            </div>

            <!-- List Grup Saling Isi -->
            <div class="space-y-2.5 pt-1">
                <h4 class="text-xs font-bold text-text-primary">Indikator yang Berlaku Saling Isi:</h4>
                @if(! empty($mutualFillPairs))
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach($mutualFillPairs as $idx => $mf)
                            <div class="p-3 rounded-lg border border-border-default bg-surface-raised">
                                <span class="block text-xs font-bold text-brand-primary">
                                    {{ $idx + 1 }}. {{ $mf['group'] === 'revenue' ? 'Pendapatan' : ($mf['group'] === 'new_patients' ? 'Pasien Baru' : ucfirst(str_replace('_', ' ', $mf['group']))) }}
                                </span>
                                <span class="text-xs text-text-muted">
                                    {{ $mf['clinic_number'] ? "Klinik #{$mf['clinic_number']} (" : '' }}FO #{{ $mf['fo_number'] }} &amp; MKT #{{ $mf['mkt_number'] }}{{ $mf['clinic_number'] ? ')' : '' }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-text-muted">Tidak ada pasangan indikator saling isi yang aktif pada periode ini.</p>
                @endif
            </div>
        </div>

        <!-- Blok Faktor Individu Beautician (Col 5) -->
        <div class="lg:col-span-5 bg-surface-raised rounded-lg border border-border-default p-4 sm:p-6 space-y-4">
            <div class="pb-3 border-b border-border-default">
                <h3 class="text-sm sm:text-base font-bold text-text-primary">Faktor Pembagian Target Beautician</h3>
                <p class="text-xs text-text-secondary mt-0.5">
                    Pengali pembagian target treatment dan bobot tindakan infus untuk staf Non-medis vs Perawat/Bidan. Saat disimpan, angka target triwulan pada Lembar Individu Beautician (#1 Pendapatan Treatment, #2 Pendapatan Infus, dan #5 Kunjungan Treatment) langsung diperbarui otomatis.
                </p>
            </div>

            @if($selectedPeriod)
                <form method="POST" action="{{ route('kpi.kelola.distribusi.beautician', $selectedPeriod) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_human_scale" value="1">

                    <div class="space-y-3">
                        @foreach($beauticianFactors as $fac)
                            <div class="p-3.5 rounded-md bg-surface-raised/50 border border-border-default space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-brand-primary uppercase">
                                        Kualifikasi: {{ $fac->qualification->label() }}
                                    </span>
                                </div>
                                <input type="hidden" name="factors[{{ $fac->id }}][id]" value="{{ $fac->id }}">

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-medium text-text-primary mb-1">Porsi Target Treatment (%)</label>
                                        <div class="relative">
                                            <input 
                                                type="text" 
                                                inputmode="decimal"
                                                name="factors[{{ $fac->id }}][treatment_factor]" 
                                                value="{{ \App\Support\KpiFormatHelper::toHumanInputDisplay($fac->treatment_factor, '%') }}" 
                                                @if($selectedPeriod->isLocked()) disabled @endif
                                                required 
                                                class="w-full min-h-[40px] text-base sm:text-xs font-mono font-bold rounded-md border border-border-default bg-surface-raised pl-2.5 pr-7 text-text-primary tabular-nums focus:border-brand-primary disabled:opacity-60"
                                            >
                                            <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted">%</span>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-text-primary mb-1">Porsi Target Infus (%)</label>
                                        <div class="relative">
                                            <input 
                                                type="text" 
                                                inputmode="decimal"
                                                name="factors[{{ $fac->id }}][infus_weight]" 
                                                value="{{ \App\Support\KpiFormatHelper::toHumanInputDisplay($fac->infus_weight, '%') }}" 
                                                @if($selectedPeriod->isLocked()) disabled @endif
                                                required 
                                                class="w-full min-h-[40px] text-base sm:text-xs font-mono font-bold rounded-md border border-border-default bg-surface-raised pl-2.5 pr-7 text-text-primary tabular-nums focus:border-brand-primary disabled:opacity-60"
                                            >
                                            <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted">%</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if(! $selectedPeriod->isLocked() && $beauticianFactors->isNotEmpty())
                        <div class="flex justify-end pt-1">
                            <button 
                                type="submit" 
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-md bg-brand-primary hover:bg-brand-primary-hover text-text-inverse text-xs font-semibold transition-colors min-h-[40px]"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                <span>Simpan Faktor Beautician</span>
                            </button>
                        </div>
                    @endif
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
