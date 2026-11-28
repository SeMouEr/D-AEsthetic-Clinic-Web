@extends('layouts.kpi', ['title' => 'Input Pendapatan Bulanan — Modul KPI'])

@section('content')
<div 
    class="space-y-6" 
    x-data="{ 
        entries: {{ json_encode($revenueEntries->groupBy('source_code')->map(fn($group) => $group->keyBy('month')->map(fn($e) => (int)$e->amount_idr))) }},
        getVal(src, m) {
            if (!this.entries[src]) return '';
            const val = this.entries[src][m];
            return (val !== undefined && val !== null && val !== 0) ? val : '';
        },
        formatRupiah(val) {
            if (!val && val !== 0) return '';
            const num = parseInt(val.toString().replace(/[^0-9]/g, ''), 10);
            if (isNaN(num)) return '';
            return num.toLocaleString('id-ID');
        },
        parseNumber(val) {
            if (!val && val !== 0) return 0;
            const clean = val.toString().replace(/[^0-9]/g, '');
            return parseInt(clean, 10) || 0;
        },
        terbilangRingkas(val) {
            const num = this.parseNumber(val);
            if (!num || num === 0) return '';
            if (num >= 1000000000) {
                const b = (num / 1000000000).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 2 });
                return b + ' Miliar Rp';
            }
            if (num >= 1000000) {
                const m = (num / 1000000).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 1 });
                return m + ' Juta Rp';
            }
            if (num >= 1000) {
                const k = (num / 1000).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
                return k + ' Ribu Rp';
            }
            return num.toLocaleString('id-ID') + ' Rp';
        },
        calculateQuarterTotal(src, q) {
            let total = 0;
            const startMonth = (q - 1) * 3 + 1;
            const endMonth = q * 3;
            for (let m = startMonth; m <= endMonth; m++) {
                const v = this.parseNumber(this.getVal(src, m));
                total += v;
            }
            return total;
        },
        calculateCumulativeMillion(src, q) {
            let total = 0;
            const endMonth = q * 3;
            for (let m = 1; m <= endMonth; m++) {
                const v = this.parseNumber(this.getVal(src, m));
                total += v;
            }
            return (total / 1000000.0).toFixed(2);
        },
        calculateCumulativeIdr(src, q) {
            let total = 0;
            const endMonth = q * 3;
            for (let m = 1; m <= endMonth; m++) {
                const v = this.parseNumber(this.getVal(src, m));
                total += v;
            }
            return total;
        }
    }"
>
    <!-- Header Page & Period Selector -->
    @if($isOwner)
        <x-kpi.owner-workflow-tabs group="evaluasi" />
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-border-default">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-semibold tracking-wide bg-brand-primary/10 text-brand-primary border border-brand-primary/20">
                    OMZET BULANAN UNIT
                </span>
                <span class="text-xs text-text-muted">/</span>
                <span class="text-xs font-medium text-text-secondary">Input Rupiah Penuh</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-sans font-bold text-text-primary tracking-tight">
                Input Omzet Bulanan Unit Kerja
            </h1>
            <p class="text-xs sm:text-sm text-text-secondary mt-0.5">
                Masukkan omzet bulanan dalam Rupiah penuh. Totalnya langsung terhubung otomatis ke indikator pendapatan di lembar KPI.
            </p>
        </div>

        @if($isOwner)
            <div class="flex items-center gap-2">
                <form method="GET" action="{{ route('kpi.revenue') }}" class="flex items-center gap-2">
                    <label for="unit-select" class="text-xs font-medium text-text-secondary">Pilih Unit:</label>
                    <select 
                        id="unit-select" 
                        name="unit_id" 
                        onchange="this.form.submit()" 
                        class="h-9 text-xs rounded-md border border-border-default bg-surface-raised px-3 font-medium text-text-primary focus:border-brand-primary"
                    >
                        @foreach($eligibleUnits as $eu)
                            <option value="{{ $eu->id }}" {{ $unit && $unit->id === $eu->id ? 'selected' : '' }}>
                                {{ $eu->code }} - {{ $eu->name }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>
        @endif
    </div>

    @if(! $unit || empty($allowedSources))
        <!-- State jika unit bukan U1..U4 -->
        <div class="p-8 text-center bg-surface-raised rounded-lg border border-border-default max-w-xl mx-auto space-y-3">
            <div class="w-12 h-12 rounded-full bg-brand-primary/10 text-brand-primary flex items-center justify-center mx-auto">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h3 class="text-base font-bold text-text-primary">Tidak Ada Modul Pendapatan untuk Unit Ini</h3>
            <p class="text-xs text-text-secondary leading-relaxed">
                Unit <strong>{{ $unit?->name ?? 'Anda' }}</strong> tidak memiliki target pendapatan langsung. Modul pendapatan bulanan hanya berlaku untuk Layanan Medis (U1), Beautician (U2), Front Office (U3), dan CS Online / Marketing (U4).
            </p>
            <div class="pt-2">
                <a href="{{ route('kpi.sheet') }}" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold rounded-md bg-brand-primary hover:bg-brand-primary-hover text-text-inverse transition-colors">
                    <span>Buka Lembar KPI Saya</span>
                </a>
            </div>
        </div>
    @else
        <!-- Banner Edukasi Auto-Sync -->
        <div class="rounded-md border border-success/30 bg-success-subtle p-4 flex items-start gap-3.5">
            <div class="w-8 h-8 rounded-md bg-success/15 text-success flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </div>
            <div class="text-xs text-text-primary">
                <p class="font-bold text-sm mb-0.5 text-success">Sinkronisasi Otomatis ke Lembar KPI</p>
                <p class="leading-relaxed text-text-secondary">
                    Total akumulasi rupiah bulanan yang Anda simpan akan <strong>dihitung otomatis dan langsung masuk</strong> ke realisasi indikator pendapatan unit Anda. Tidak perlu input ganda!
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route('kpi.revenue.store') }}" class="space-y-6">
            @csrf
            <input type="hidden" name="period_id" value="{{ $selectedPeriod?->id }}">
            <input type="hidden" name="unit_id" value="{{ $unit->id }}">

            @php 
                $monthNames = [
                    1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
                    4 => 'April', 5 => 'Mei', 6 => 'Juni',
                    7 => 'Juli', 8 => 'Agustus', 9 => 'September',
                    10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                ];
            @endphp

            @foreach($allowedSources as $src)
                <div class="bg-surface-raised rounded-lg border border-border-default overflow-hidden space-y-4 p-4 sm:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-border-default">
                        <div>
                            <span class="px-2 py-0.5 rounded-sm bg-brand-primary/10 text-brand-primary font-mono font-bold text-xs">
                                KODE: {{ $src->value }}
                            </span>
                            <h3 class="text-base font-bold text-text-primary mt-1">{{ $src->label() }}</h3>
                            <p class="text-xs text-text-secondary">Input nilai omzet kotor dalam Rupiah untuk masing-masing bulan.</p>
                        </div>
                    </div>

                    <!-- 12 Months Input Grid (3 Triwulan Blocks) -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        @for($q = 1; $q <= 4; $q++)
                            <div class="p-3.5 rounded-md bg-surface-muted/40 border border-border-default space-y-3">
                                <div class="flex items-center justify-between pb-2 border-b border-border-default">
                                    <span class="text-xs font-bold text-brand-primary uppercase">Triwulan {{ $q }}</span>
                                    <span class="text-xs text-text-muted">Bulan {{ ($q-1)*3 + 1 }}–{{ $q*3 }}</span>
                                </div>

                                <div class="space-y-2.5">
                                    @for($m = ($q-1)*3 + 1; $m <= $q*3; $m++)
                                        @php 
                                             $entry = $revenueEntries->where('source_code', $src)->firstWhere('month', $m);
                                             $val = $entry ? $entry->amount_idr : '';
                                        @endphp
                                        <div>
                                            <label class="block text-xs font-medium text-text-secondary mb-1">
                                                {{ $monthNames[$m] }}
                                            </label>
                                            <input type="hidden" name="entries[{{ $src->value }}_{{ $m }}][source_code]" value="{{ $src->value }}">
                                            <input type="hidden" name="entries[{{ $src->value }}_{{ $m }}][month]" value="{{ $m }}">
                                            <div class="relative">
                                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-text-muted font-mono font-bold">Rp</span>
                                                <input 
                                                    type="text" 
                                                    inputmode="numeric"
                                                    name="entries[{{ $src->value }}_{{ $m }}][amount_idr]" 
                                                    :value="formatRupiah(getVal('{{ $src->value }}', {{ $m }}))"
                                                    @input="
                                                        const el = $event.target;
                                                        const cursor = el.selectionStart;
                                                        const oldLength = el.value.length;
                                                        const raw = parseNumber(el.value);
                                                        if (!entries['{{ $src->value }}']) entries['{{ $src->value }}'] = {};
                                                        entries['{{ $src->value }}'][{{ $m }}] = raw;
                                                        const formatted = raw > 0 ? formatRupiah(raw) : '';
                                                        el.value = formatted;
                                                        const newLength = formatted.length;
                                                        const newCursor = Math.max(0, cursor + (newLength - oldLength));
                                                        try { el.setSelectionRange(newCursor, newCursor); } catch(e) {}
                                                    "
                                                    placeholder="0"
                                                    class="w-full min-h-[44px] pl-9 pr-2.5 text-base sm:text-xs font-mono font-bold rounded-md border border-border-default bg-surface-raised text-text-primary tabular-nums focus:border-brand-primary"
                                                >
                                            </div>
                                            <!-- Live Terbilang Ringkas Badge -->
                                            <template x-if="getVal('{{ $src->value }}', {{ $m }}) > 0">
                                                <div class="mt-1 flex items-center gap-1">
                                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-sm text-xs font-semibold bg-brand-primary/10 text-brand-primary font-mono tabular-nums border border-brand-primary/20">
                                                        <svg class="w-2.5 h-2.5 text-brand-primary shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                                        </svg>
                                                        <span x-text="terbilangRingkas(getVal('{{ $src->value }}', {{ $m }}))"></span>
                                                    </span>
                                                </div>
                                            </template>
                                        </div>
                                    @endfor
                                </div>

                                <!-- Subtotal Triwulan & Kumulatif Live Card -->
                                <div class="pt-2 border-t border-border-default text-xs font-mono space-y-1">
                                    <div class="flex items-center justify-between text-xs text-text-muted">
                                        <span>Total TW {{ $q }}:</span>
                                        <span class="font-bold text-text-primary tabular-nums">
                                            Rp <span x-text="Number(calculateQuarterTotal('{{ $src->value }}', {{ $q }})).toLocaleString('id-ID')"></span>
                                        </span>
                                    </div>
                                    <div class="flex items-center justify-between text-xs font-bold text-brand-primary">
                                        <span>Akumulasi s/d TW {{ $q }}:</span>
                                        <span class="tabular-nums text-right">
                                            <span x-text="'Rp ' + Number(calculateCumulativeIdr('{{ $src->value }}', {{ $q }})).toLocaleString('id-ID')"></span>
                                            <span class="block text-xs font-normal text-text-muted" x-text="'(' + calculateCumulativeMillion('{{ $src->value }}', {{ $q }}) + ' Juta)'"></span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        @endfor
                    </div>
                </div>
            @endforeach

            @if(! $selectedPeriod?->isLocked())
                <div class="flex justify-end pt-2">
                    <button 
                        type="submit" 
                        class="inline-flex items-center gap-2 px-6 py-2.5 rounded-md bg-brand-primary hover:bg-brand-primary-hover text-text-inverse text-xs sm:text-sm font-semibold transition-colors min-h-[44px]"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan & Sinkronkan ke Lembar KPI</span>
                    </button>
                </div>
            @endif
        </form>
    @endif
</div>
@endsection
