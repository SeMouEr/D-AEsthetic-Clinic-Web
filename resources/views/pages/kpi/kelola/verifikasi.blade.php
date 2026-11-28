@extends('layouts.kpi', ['title' => 'Verifikasi Realisasi KPI — Khusus Owner'])

@section('content')
@php
    $directIndicatorsMeta = $indicators->mapWithKeys(function ($ind) {
        $uom = (string) ($ind->uom ?? '');
        $scale = 'raw';
        if (\App\Support\KpiFormatHelper::isMillionRupiahUom($uom)) {
            $scale = 'million';
        } elseif (\App\Support\KpiFormatHelper::isThousandRupiahUom($uom)) {
            $scale = 'thousand';
        } elseif (\App\Support\KpiFormatHelper::isPercentUom($uom)) {
            $scale = 'percent';
        }

        return [$ind->id => ['scale' => $scale, 'uom' => $uom]];
    });
@endphp
<div class="space-y-6" x-data="{
    rejectModalOpen: false,
    rejectActionUrl: '',
    rejectIndicatorName: '',
    rejectReason: '',
    
    correctModalOpen: false,
    correctActionUrl: '',
    correctIndicatorName: '',
    correctUom: '',
    correctValue: '',
    correctNotes: '',
    
    directInputModalOpen: false,
    directIndicatorId: '',
    directValue: '',
    directMeta: @js($directIndicatorsMeta),

    isRupiahUom(uom) {
        const u = String(uom || '').toLowerCase();
        return u.includes('juta') || u.includes('ribu');
    },
    isPercentUom(uom) {
        return String(uom || '').includes('%');
    },
    formatRupiahText(str) {
        const digits = String(str || '').replace(/[^0-9]/g, '');
        if (!digits) return '';
        return parseInt(digits, 10).toLocaleString('id-ID');
    },
    rupiahReadText(str) {
        const digits = String(str || '').replace(/[^0-9]/g, '');
        const n = digits ? parseInt(digits, 10) : 0;
        if (!n) return '';
        if (n >= 1000000000) return 'Terbaca: ' + (n / 1000000000).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' Miliar Rupiah';
        if (n >= 1000000) return 'Terbaca: ' + (n / 1000000).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' Juta Rupiah';
        if (n >= 1000) return 'Terbaca: ' + (n / 1000).toLocaleString('id-ID', { maximumFractionDigits: 0 }) + ' Ribu Rupiah';
        return 'Terbaca: Rp ' + n.toLocaleString('id-ID');
    },
    onCorrectInput(e) {
        if (this.isRupiahUom(this.correctUom)) {
            this.correctValue = this.formatRupiahText(e.target.value);
            e.target.value = this.correctValue;
        } else {
            this.correctValue = e.target.value;
        }
    },
    directUom() {
        return this.directMeta[this.directIndicatorId]?.uom || '';
    },
    onDirectInput(e) {
        if (this.isRupiahUom(this.directUom())) {
            this.directValue = this.formatRupiahText(e.target.value);
            e.target.value = this.directValue;
        } else {
            this.directValue = e.target.value;
        }
    },

    openReject(url, name) {
        this.rejectActionUrl = url;
        this.rejectIndicatorName = name;
        this.rejectReason = '';
        this.rejectModalOpen = true;
    },
    openCorrect(url, name, currentValue, uom = '') {
        this.correctActionUrl = url;
        this.correctIndicatorName = name;
        this.correctUom = uom;
        this.correctValue = currentValue;
        this.correctNotes = '';
        this.correctModalOpen = true;
    }
}">
    <x-kpi.owner-workflow-tabs group="evaluasi" />

    <x-admin.page-header 
        title="Persetujuan Realisasi Staf & Unit" 
        description="Setujui langsung, sesuaikan angka, atau kembalikan realisasi triwulanan yang diajukan oleh kepala unit dan terapis."
    >
        <x-slot:actions>
            <button 
                type="button" 
                @click="directInputModalOpen = true"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold rounded-md bg-surface-raised border border-border-default hover:bg-surface-muted text-text-primary transition-colors min-h-[40px]"
            >
                <svg class="w-4 h-4 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Input Langsung Owner</span>
            </button>
        </x-slot:actions>
    </x-admin.page-header>

    <!-- Filter Periode & Triwulan -->
    <div class="bg-surface-raised rounded-lg border border-border-default p-4 sm:p-5">
        <form method="GET" action="{{ route('kpi.kelola.verifikasi') }}" class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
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
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-sm text-xs font-semibold {{ $pendingRealizations->count() > 0 ? 'bg-warning-subtle text-warning border border-warning/30' : 'bg-success-subtle text-success border border-success/30' }}">
                    <span class="w-2 h-2 rounded-full {{ $pendingRealizations->count() > 0 ? 'bg-warning animate-pulse' : 'bg-success' }}"></span>
                    <span><strong>{{ $pendingRealizations->count() }}</strong> Indikator Menunggu Verifikasi</span>
                </span>
            </div>
        </form>
    </div>

    @if($pendingRealizations->isEmpty())
        <!-- Empty State -->
        <div class="bg-surface-raised rounded-lg border border-border-default p-8 text-center space-y-3">
            <div class="w-12 h-12 rounded-md bg-success-subtle text-success flex items-center justify-center mx-auto border border-success/30">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <h3 class="text-base font-bold text-text-primary">Antrean Verifikasi Bersih</h3>
            <p class="text-xs text-text-secondary max-w-md mx-auto leading-relaxed">
                Tidak ada pengajuan realisasi berstatus <em>diajukan</em> pada Triwulan {{ $activeQuarter }}. Seluruh indikator yang telah diisi sudah diverifikasi atau belum diajukan oleh staf.
            </p>
            <div class="pt-2 flex justify-center gap-3">
                <a 
                    href="{{ route('kpi.kelola.monitoring', ['period_id' => $selectedPeriod?->id, 'quarter' => $activeQuarter]) }}"
                    class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold rounded-md bg-brand-primary text-white hover:bg-brand-primary/90 transition-colors"
                >
                    <span>Buka Monitoring Klinik &rarr;</span>
                </a>
            </div>
        </div>
    @else
        <!-- Daftar Antrean Per Kelompok Lembar -->
        <div class="space-y-6">
            @foreach($groupedQueues as $group)
                <div class="bg-surface-raised rounded-lg border border-border-default overflow-hidden">
                    <!-- Header Kelompok -->
                    <div class="p-4 sm:p-5 bg-surface-raised border-b border-border-default flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-brand-primary block">
                                {{ $group['subtitle'] }}
                            </span>
                            <h3 class="text-base font-bold text-text-primary mt-0.5">
                                {{ $group['title'] }}
                            </h3>
                        </div>

                        <!-- Bulk Approve Form -->
                        <form 
                            method="POST" 
                            action="{{ route('kpi.kelola.verifikasi.bulk-approve') }}"
                            onsubmit="return confirm('Apakah Anda yakin ingin menyetujui sekaligus seluruh {{ $group['items']->count() }} indikator pada lembar {{ $group['title'] }}?');"
                        >
                            @csrf
                            <input type="hidden" name="period_id" value="{{ $selectedPeriod->id }}">
                            <input type="hidden" name="quarter" value="{{ $activeQuarter }}">
                            @if($group['unit_id'])
                                <input type="hidden" name="unit_id" value="{{ $group['unit_id'] }}">
                            @endif
                            @if($group['employee_user_id'])
                                <input type="hidden" name="employee_user_id" value="{{ $group['employee_user_id'] }}">
                            @endif

                            <button 
                                type="submit" 
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold rounded-md bg-success hover:bg-success/90 text-white transition-colors min-h-[38px]"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                <span>Setujui Semua di Lembar Ini ({{ $group['items']->count() }})</span>
                            </button>
                        </form>
                    </div>

                    <!-- Tabel Realisasi Menunggu -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-surface-muted text-text-secondary border-b border-border-default text-xs font-semibold">
                                <tr>
                                    <th class="px-3 py-3 w-12 text-center">No</th>
                                    <th class="px-4 py-3 min-w-[220px]">Indikator & satuan</th>
                                    <th class="px-3 py-3 text-right">Target TW {{ $activeQuarter }}</th>
                                    <th class="px-3 py-3 text-right">Nilai diajukan</th>
                                    <th class="px-3 py-3 text-right">Estimasi capaian</th>
                                    <th class="px-3 py-3 text-center">Penginput</th>
                                    <th class="px-4 py-3 text-center w-48">Aksi verifikasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border-default/60">
                                @foreach($group['items'] as $item)
                                    @php
                                        $targetVal = $item->indicator->targets->firstWhere('quarter', $activeQuarter)?->value;
                                        $t = $targetVal !== null ? (float) $targetVal : null;
                                        $r = (float) $item->value;
                                        $ach = app(\App\Services\Kpi\ScoreCalculator::class)->calculateAchievement($t, $r, $item->indicator->direction);
                                    @endphp
                                    <tr class="hover:bg-surface-muted/30 transition-colors">
                                        <td class="px-3 py-3 font-mono font-bold text-center text-text-muted">
                                            #{{ $item->indicator->number }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <p class="font-bold text-text-primary">{{ $item->indicator->name }}</p>
                                            <div class="flex flex-wrap items-center gap-2 mt-0.5 text-xs text-text-muted">
                                                <span>Satuan: {{ \App\Support\KpiFormatHelper::isRupiahUom($item->indicator->uom) ? 'Rupiah Penuh' : ($item->indicator->uom ?: '—') }}</span>
                                                <span>•</span>
                                                <span>{{ \App\Support\KpiFormatHelper::humanDirectionLabel($item->indicator->direction->value, $t) }}</span>
                                            </div>
                                            @php $safeEvidenceUrl = \App\Support\KpiFormatHelper::safeExternalUrl($item->evidence_url); @endphp
                                            <div class="flex flex-wrap items-center gap-2 mt-1.5">
                                                @if($safeEvidenceUrl)
                                                    <a
                                                        href="{{ $safeEvidenceUrl }}"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-sm border border-brand-primary/30 bg-brand-primary/5 hover:bg-brand-primary/10 text-xs font-semibold text-brand-primary transition-colors"
                                                    >
                                                        <span>Lihat Bukti &nearr;</span>
                                                    </a>
                                                @else
                                                    <span class="text-xs text-text-muted">Tanpa link bukti</span>
                                                @endif
                                                @if(! empty($item->notes))
                                                    <span class="text-xs text-text-secondary">• Catatan: {{ $item->notes }}</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-3 py-3 text-right font-mono font-medium text-text-primary tabular-nums whitespace-nowrap">
                                            @if($t !== null)
                                                {{ \App\Support\KpiFormatHelper::formatHumanValue($t, $item->indicator->uom) }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="px-3 py-3 text-right font-mono font-bold text-brand-primary text-sm tabular-nums whitespace-nowrap">
                                            {{ \App\Support\KpiFormatHelper::formatHumanValue($r, $item->indicator->uom) }}
                                        </td>
                                        <td class="px-3 py-3 text-right font-mono font-bold tabular-nums">
                                            @if($ach !== null)
                                                <span class="{{ $ach >= 1.0 ? 'text-success' : ($ach >= 0.85 ? 'text-brand-primary' : 'text-danger') }}">
                                                    {{ number_format($ach * 100, 1) }}%
                                                </span>
                                            @else
                                                <span class="text-text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-3 text-center text-xs text-text-secondary">
                                            <span class="font-semibold block text-text-primary">{{ $item->inputter?->name ?? 'Staf' }}</span>
                                            <span class="text-xs text-text-muted">{{ $item->submitted_at ? $item->submitted_at->format('d/m/Y H:i') : '—' }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <div class="flex flex-wrap items-center justify-center gap-1.5">
                                                <!-- Setujui Single -->
                                                <form method="POST" action="{{ route('kpi.kelola.verifikasi.approve', $item) }}">
                                                    @csrf
                                                    <button 
                                                        type="submit" 
                                                        title="Setujui Realisasi"
                                                        class="px-2.5 py-1.5 min-h-[38px] inline-flex items-center justify-center gap-1 rounded-md bg-success-subtle hover:bg-success/20 text-success border border-success/30 text-xs font-bold transition-colors cursor-pointer whitespace-nowrap"
                                                    >
                                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                        </svg>
                                                        <span>Setujui</span>
                                                    </button>
                                                </form>

                                                <!-- Koreksi Nilai Modal -->
                                                <button 
                                                    type="button" 
                                                    @click="openCorrect('{{ route('kpi.kelola.verifikasi.correct', $item) }}', '{{ addslashes($item->indicator->name) }}', '{{ \App\Support\KpiFormatHelper::toHumanInputDisplay($item->value, $item->indicator->uom) }}', '{{ addslashes($item->indicator->uom ?? '') }}')"
                                                    title="Ubah / Koreksi Nilai Realisasi"
                                                    class="px-2.5 py-1.5 min-h-[38px] inline-flex items-center justify-center gap-1 rounded-md bg-brand-primary/10 hover:bg-brand-primary/20 text-brand-primary border border-brand-primary/30 text-xs font-bold transition-colors cursor-pointer whitespace-nowrap"
                                                >
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                    </svg>
                                                    <span>Ubah</span>
                                                </button>

                                                <!-- Tolak Modal -->
                                                <button 
                                                    type="button" 
                                                    @click="openReject('{{ route('kpi.kelola.verifikasi.reject', $item) }}', '{{ addslashes($item->indicator->name) }}')"
                                                    title="Tolak dan Minta Staf Perbaiki"
                                                    class="px-2.5 py-1.5 min-h-[38px] inline-flex items-center justify-center gap-1 rounded-md bg-danger-subtle hover:bg-danger/20 text-danger border border-danger/30 text-xs font-bold transition-colors cursor-pointer whitespace-nowrap"
                                                >
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                                    </svg>
                                                    <span>Tolak</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- MODAL TOLAK REALISASI -->
    <div 
        x-show="rejectModalOpen" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-text-primary/50 flex items-center justify-center p-4"
    >
        <div 
            @click.away="rejectModalOpen = false" 
            class="bg-surface-raised rounded-lg border border-border-default shadow-overlay max-w-md w-full p-6 space-y-4 animate-scale-in"
        >
            <div class="flex items-center justify-between border-b border-border-default/60 pb-3">
                <h3 class="text-base font-bold text-danger flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span>Tolak Realisasi Indikator</span>
                </h3>
                <button type="button" @click="rejectModalOpen = false" class="text-text-muted hover:text-text-primary p-1 rounded-sm hover:bg-surface-muted transition-colors" aria-label="Tutup modal">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <p class="text-xs text-text-secondary leading-relaxed">
                Anda akan menolak pengajuan realisasi untuk: <br>
                <strong class="text-text-primary" x-text="rejectIndicatorName"></strong>.
            </p>

            <form :action="rejectActionUrl" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="reject_reason" class="block text-xs font-bold text-text-primary mb-1">
                        Alasan Penolakan <span class="text-danger">*</span>
                    </label>
                    <textarea 
                        name="reject_reason" 
                        id="reject_reason" 
                        rows="3" 
                        required
                        x-model="rejectReason"
                        placeholder="Contoh: Bukti transaksi belum sesuai dengan data rekonsiliasi kasir. Harap cek kembali..."
                        class="w-full px-3 py-2 text-xs bg-surface-raised text-text-primary border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-danger focus:border-danger leading-relaxed"
                    ></textarea>
                    <span class="text-xs text-text-muted block mt-1">Alasan ini akan langsung tampil di dashboard staf terkait.</span>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-border-default/60">
                    <button 
                        type="button" 
                        @click="rejectModalOpen = false" 
                        class="px-4 py-2 text-xs font-semibold rounded-md bg-surface-raised hover:bg-surface-muted text-text-secondary border border-border-default min-h-[40px]"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        class="px-4 py-2 text-xs font-bold rounded-md bg-danger hover:bg-danger/90 text-white min-h-[40px]"
                    >
                        Konfirmasi Tolak
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL KOREKSI NILAI -->
    <div 
        x-show="correctModalOpen" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-text-primary/50 flex items-center justify-center p-4"
    >
        <div 
            @click.away="correctModalOpen = false" 
            class="bg-surface-raised rounded-lg border border-border-default shadow-overlay max-w-md w-full p-6 space-y-4 animate-scale-in"
        >
            <div class="flex items-center justify-between border-b border-border-default/60 pb-3">
                <h3 class="text-base font-bold text-brand-primary flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    <span>Koreksi Realisasi Indikator</span>
                </h3>
                <button type="button" @click="correctModalOpen = false" class="text-text-muted hover:text-text-primary p-1 rounded-sm hover:bg-surface-muted transition-colors" aria-label="Tutup modal">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <p class="text-xs text-text-secondary leading-relaxed">
                Koreksi nilai pengajuan untuk: <br>
                <strong class="text-text-primary" x-text="correctIndicatorName"></strong>.
            </p>

            <form :action="correctActionUrl" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="_human_scale" value="1">
                <div>
                    <label for="correct_value" class="block text-xs font-bold text-text-primary mb-1">
                        Nilai Hasil Koreksi Owner (<span x-text="isRupiahUom(correctUom) ? 'Rupiah Penuh' : (isPercentUom(correctUom) ? 'Persen 0–100%' : correctUom)"></span>) <span class="text-danger">*</span>
                    </label>
                    <input 
                        type="text" 
                        :inputmode="isRupiahUom(correctUom) ? 'numeric' : 'decimal'"
                        name="value" 
                        id="correct_value" 
                        required
                        :value="correctValue"
                        @input="onCorrectInput($event)"
                        class="w-full min-h-[44px] px-3 text-base sm:text-xs font-mono font-bold bg-surface-raised text-text-primary border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary focus:border-brand-primary tabular-nums"
                    />
                    <p
                        x-show="isRupiahUom(correctUom) && rupiahReadText(correctValue)"
                        x-text="rupiahReadText(correctValue)"
                        class="text-xs font-mono font-semibold text-brand-primary mt-1"
                    ></p>
                </div>

                <div>
                    <label for="correct_notes" class="block text-xs font-bold text-text-primary mb-1">
                        Catatan Koreksi Owner <span class="text-danger">*</span>
                    </label>
                    <textarea 
                        name="notes" 
                        id="correct_notes" 
                        rows="2" 
                        required
                        x-model="correctNotes"
                        placeholder="Contoh: Disesuaikan dengan rekapitulasi slip billing fisik klinik..."
                        class="w-full px-3 py-2 text-xs bg-surface-raised text-text-primary border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary focus:border-brand-primary leading-relaxed"
                    ></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-border-default/60">
                    <button 
                        type="button" 
                        @click="correctModalOpen = false" 
                        class="px-4 py-2 text-xs font-semibold rounded-md bg-surface-raised hover:bg-surface-muted text-text-secondary border border-border-default min-h-[40px]"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        class="px-4 py-2 text-xs font-bold rounded-md bg-brand-primary hover:bg-brand-primary/90 text-white min-h-[40px]"
                    >
                        Simpan & Verifikasi
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL DIRECT INPUT OWNER -->
    <div 
        x-show="directInputModalOpen" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-text-primary/50 flex items-center justify-center p-4"
    >
        <div 
            @click.away="directInputModalOpen = false" 
            class="bg-surface-raised rounded-lg border border-border-default shadow-overlay max-w-md w-full p-6 space-y-4 animate-scale-in"
        >
            <div class="flex items-center justify-between border-b border-border-default/60 pb-3">
                <h3 class="text-base font-bold text-text-primary flex items-center gap-2">
                    <svg class="w-5 h-5 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Input Langsung Terverifikasi</span>
                </h3>
                <button type="button" @click="directInputModalOpen = false" class="text-text-muted hover:text-text-primary p-1 rounded-sm hover:bg-surface-muted transition-colors" aria-label="Tutup modal">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('kpi.kelola.verifikasi.direct-input') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="_human_scale" value="1">
                <div>
                    <label for="direct_indicator_id" class="block text-xs font-bold text-text-primary mb-1">
                        Pilih Indikator <span class="text-danger">*</span>
                    </label>
                    <select 
                        name="indicator_id" 
                        id="direct_indicator_id" 
                        x-model="directIndicatorId"
                        required
                        class="w-full min-h-[44px] px-3 text-base sm:text-xs bg-surface-raised text-text-primary border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary focus:border-brand-primary"
                    >
                        <option value="">-- Pilih Indikator Lembar --</option>
                        @foreach($indicators as $ind)
                            @php
                                $friendlyScope = match ($ind->scope->value) {
                                    'clinic' => 'Klinik',
                                    'unit' => 'Unit ' . ($ind->unit?->code ?? ''),
                                    'individual' => 'Individu Terapis',
                                    default => $ind->scope->value,
                                };
                                $friendlyUom = \App\Support\KpiFormatHelper::isRupiahUom($ind->uom) ? 'Rupiah Penuh' : $ind->uom;
                            @endphp
                            <option value="{{ $ind->id }}">
                                #{{ $ind->number }} [{{ $friendlyScope }}] {{ $ind->name }} ({{ $friendlyUom }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="direct_quarter" class="block text-xs font-bold text-text-primary mb-1">
                            Triwulan <span class="text-danger">*</span>
                        </label>
                        <select 
                            name="quarter" 
                            id="direct_quarter" 
                            required
                            class="w-full min-h-[44px] px-3 text-base sm:text-xs bg-surface-raised text-text-primary border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary focus:border-brand-primary"
                        >
                            @for($q = 1; $q <= 4; $q++)
                                <option value="{{ $q }}" {{ $activeQuarter === $q ? 'selected' : '' }}>TW {{ $q }}</option>
                            @endfor
                        </select>
                    </div>

                    <div>
                        <label for="direct_value" class="block text-xs font-bold text-text-primary mb-1">
                            Nilai (Rupiah Penuh / %) <span class="text-danger">*</span>
                        </label>
                        <input 
                            type="text" 
                            :inputmode="isRupiahUom(directUom()) ? 'numeric' : 'decimal'"
                            name="value" 
                            id="direct_value" 
                            required
                            :value="directValue"
                            @input="onDirectInput($event)"
                            placeholder="Contoh: 83.000.000 atau 90"
                            class="w-full min-h-[44px] px-3 text-base sm:text-xs font-mono font-bold bg-surface-raised text-text-primary border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary focus:border-brand-primary tabular-nums"
                        />
                        <p
                            x-show="isRupiahUom(directUom()) && rupiahReadText(directValue)"
                            x-text="rupiahReadText(directValue)"
                            class="text-xs font-mono font-semibold text-brand-primary mt-1"
                        ></p>
                    </div>
                </div>

                <div>
                    <label for="direct_notes" class="block text-xs font-bold text-text-primary mb-1">
                        Catatan Owner (Opsional)
                    </label>
                    <input 
                        type="text" 
                        name="notes" 
                        id="direct_notes" 
                        placeholder="Catatan verifikasi..."
                        class="w-full min-h-[40px] px-3 text-base sm:text-xs bg-surface-raised text-text-primary border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary focus:border-brand-primary"
                    />
                </div>

                <div>
                    <label for="direct_evidence_url" class="block text-xs font-bold text-text-primary mb-1">
                        Link Bukti Pendukung (Opsional)
                    </label>
                    <input 
                        type="url" 
                        name="evidence_url" 
                        id="direct_evidence_url" 
                        placeholder="Tempel link Google Drive / bukti dokumen (opsional)..."
                        class="w-full min-h-[40px] px-3 text-base sm:text-xs bg-surface-raised text-text-primary border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary focus:border-brand-primary"
                    />
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-border-default/60">
                    <button 
                        type="button" 
                        @click="directInputModalOpen = false" 
                        class="px-4 py-2 text-xs font-semibold rounded-md bg-surface-raised hover:bg-surface-muted text-text-secondary border border-border-default min-h-[40px]"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        class="px-4 py-2 text-xs font-bold rounded-md bg-brand-primary hover:bg-brand-primary/90 text-white min-h-[40px]"
                    >
                        Simpan Terverifikasi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
