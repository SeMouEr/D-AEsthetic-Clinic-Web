@extends('layouts.kpi', ['title' => 'Monitoring Capaian KPI Klinik — Khusus Owner'])

@section('content')
@php
    $manualRows = $clinicRows->where('isAutoFromUnit', false);
    $autoRows = $clinicRows->where('isAutoFromUnit', true);
    $manualFilledCount = $manualRows->filter(fn ($r) => $r->realizationQ !== null)->count();
    $manualTotalCount = $manualRows->count();
    $groupedClinicRows = $clinicRows->groupBy(fn ($r) => $r->indicator->perspective ?: 'Indikator Klinik');

    $monitoringMeta = [];
    $initialValues = [];
    $initialNotes = [];

    foreach ($clinicRows as $row) {
        $ind = $row->indicator;
        $uom = (string) ($ind->uom ?? '');
        $scale = 'raw';
        if (\App\Support\KpiFormatHelper::isMillionRupiahUom($uom)) {
            $scale = 'million';
        } elseif (\App\Support\KpiFormatHelper::isThousandRupiahUom($uom)) {
            $scale = 'thousand';
        } elseif (\App\Support\KpiFormatHelper::isPercentUom($uom)) {
            $scale = 'percent';
        }

        $monitoringMeta[$ind->id] = [
            'scale' => $scale,
            'target' => $row->targetQ,
            'direction' => $ind->direction->value,
            'weight' => (float) $ind->weight,
            'is_auto' => (bool) $row->isAutoFromUnit,
            'ratio_meta' => \App\Support\KpiFormatHelper::ratioHelperMeta($ind->name, $uom),
        ];

        $initialValues[$ind->id] = $row->realizationQ !== null
            ? \App\Support\KpiFormatHelper::toHumanInputDisplay($row->realizationQ, $uom)
            : '';

        $initialNotes[$ind->id] = $row->realizationRecord?->notes ?? '';
        $initialEvidenceUrls[$ind->id] = $row->realizationRecord?->evidence_url ?? '';
    }
@endphp

<div
    class="space-y-6 pb-24 sm:pb-8"
    x-data="{
        viewMode: 'quick',
        rowFilter: 'all',
        meta: @js($monitoringMeta),
        values: @js($initialValues),
        notes: @js($initialNotes),
        evidenceUrls: @js($initialEvidenceUrls ?? []),
        evidenceOpen: {},
        calcOpen: {},
        calcNum: {},
        calcDen: {},

        evidenceHref(indId) {
            const raw = String(this.evidenceUrls[indId] ?? '').trim();
            if (!raw) return null;
            if (/^https?:\/\//i.test(raw)) return raw;
            if (/^[a-z][a-z0-9+\-.]*:/i.test(raw)) return null;
            if (raw.includes('.')) return 'https://' + raw;
            return null;
        },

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

        onTypeValue(indId, event) {
            const m = this.meta[indId];
            if (!m) return;
            if (m.scale === 'million' || m.scale === 'thousand') {
                const digits = String(event.target.value || '').replace(/[^0-9]/g, '');
                const formatted = digits ? parseInt(digits, 10).toLocaleString('id-ID') : '';
                this.values[indId] = formatted;
                event.target.value = formatted;
            } else {
                this.values[indId] = event.target.value;
            }
        },

        toInternal(indId) {
            const m = this.meta[indId];
            if (!m) return null;
            const num = this.parseHuman(this.values[indId] ?? '', m.scale);
            if (num === null) return null;
            if (m.scale === 'million') return num / 1000000;
            if (m.scale === 'thousand') return num / 1000;
            if (m.scale === 'percent') return num / 100;
            return num;
        },

        calcAch(indId) {
            const m = this.meta[indId];
            if (!m || m.target === null) return null;
            const real = this.toInternal(indId);
            if (real === null) return null;
            const cap = 1.2;
            let raw = 0;
            if (m.direction === 'higher') {
                if (m.target === 0) return real > 0 ? cap : 1.0;
                raw = real / m.target;
            } else {
                if (m.target === 0) return real === 0 ? 1.0 : 0.0;
                if (real === 0) return cap;
                raw = m.target / real;
            }
            return Math.max(0, Math.min(raw, cap));
        },

        applyRatio(indId) {
            const m = this.meta[indId];
            if (!m || !m.ratio_meta) return;
            const a = this.parseHuman(this.calcNum[indId] ?? '', 'raw');
            const b = this.parseHuman(this.calcDen[indId] ?? '', 'raw');
            if (a === null || b === null || b === 0) return;
            if (m.ratio_meta.mode === 'growth_percent') {
                const r = ((a - b) / b) * 100;
                this.values[indId] = r.toFixed(2).replace(/\.?0+$/, '').replace('.', ',');
            } else if (m.ratio_meta.mode === 'percent') {
                const r = (a / b) * 100;
                this.values[indId] = r.toFixed(2).replace(/\.?0+$/, '').replace('.', ',');
            } else if (m.ratio_meta.mode === 'divide_idr') {
                this.values[indId] = Math.round(a / b).toLocaleString('id-ID');
            } else {
                const r = a / b;
                this.values[indId] = r.toFixed(2).replace(/\.?0+$/, '').replace('.', ',');
            }
        },

        matchesRow(indId) {
            const m = this.meta[indId];
            const hasVal = String(this.values[indId] ?? '').trim() !== '';
            if (this.rowFilter === 'unfilled_owner') return !m.is_auto && !hasVal;
            if (this.rowFilter === 'owner_only') return !m.is_auto;
            if (this.rowFilter === 'auto_only') return m.is_auto;
            return true;
        },

        filledOwnerCount() {
            let c = 0;
            for (const id in this.meta) {
                if (!this.meta[id].is_auto && String(this.values[id] ?? '').trim() !== '') c++;
            }
            return c;
        },

        unfilledOwnerCount() {
            let c = 0;
            for (const id in this.meta) {
                if (!this.meta[id].is_auto && String(this.values[id] ?? '').trim() === '') c++;
            }
            return c;
        },

        rupiahHelperText(indId) {
            const m = this.meta[indId];
            if (!m || (m.scale !== 'million' && m.scale !== 'thousand')) return '';
            const n = this.parseHuman(this.values[indId] ?? '', m.scale);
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

        decimalHabitWarning(indId) {
            const m = this.meta[indId];
            if (!m || m.scale !== 'percent') return false;
            const n = this.parseHuman(this.values[indId] ?? '', 'percent');
            if (n === null || n <= 0 || n >= 1) return false;
            return m.target !== null && m.target >= 0.10;
        }
    }"
>
    <x-kpi.owner-workflow-tabs group="evaluasi" />

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-border-default">
        <div>
            <h1 class="text-xl sm:text-2xl font-sans font-bold text-text-primary tracking-tight">
                Monitoring Capaian KPI Klinik
            </h1>
            <p class="text-xs sm:text-sm text-text-secondary mt-0.5">
                Isi langsung seluruh indikator level Pimpinan Klinik dalam satu halaman. 5 indikator utama dijumlahkan otomatis dari unit kerja.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($selectedPeriod)
                <a
                    href="{{ route('kpi.print.monitoring', ['period_id' => $selectedPeriod->id, 'quarter' => $activeQuarter]) }}"
                    target="_blank"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 min-h-[40px] text-xs font-semibold rounded-md bg-surface-raised border border-border-default hover:bg-surface-muted text-text-primary transition-colors"
                >
                    <span>Cetak PDF Klinik</span>
                </a>
            @endif
            <a
                href="{{ route('kpi.kelola.rekap', ['period_id' => $selectedPeriod?->id, 'quarter' => $activeQuarter]) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 min-h-[40px] text-xs font-semibold rounded-md bg-brand-primary hover:bg-brand-primary-hover text-text-inverse transition-colors"
            >
                <span>Lanjut ke Rapor &amp; Peringkat</span>
            </a>
        </div>
    </div>

    <!-- Filter Bar & View Switcher -->
    <div class="rounded-lg border border-border-default bg-surface-raised p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <form method="GET" action="{{ route('kpi.kelola.monitoring') }}" class="flex flex-wrap items-center gap-3">
            <div>
                <label for="period_id" class="block text-xs font-semibold text-text-secondary mb-1">Tahun Evaluasi</label>
                <select
                    name="period_id"
                    id="period_id"
                    onchange="this.form.submit()"
                    class="min-h-[40px] px-3 text-xs bg-surface text-text-primary border border-border-default rounded-md font-semibold"
                >
                    @foreach($periods as $p)
                        <option value="{{ $p->id }}" {{ $selectedPeriod && $selectedPeriod->id === $p->id ? 'selected' : '' }}>
                            Tahun {{ $p->year }} ({{ $p->status->label() }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="quarter" class="block text-xs font-semibold text-text-secondary mb-1">Triwulan Dinilai</label>
                <select
                    name="quarter"
                    id="quarter"
                    onchange="this.form.submit()"
                    class="min-h-[40px] px-3 text-xs bg-surface text-text-primary border border-border-default rounded-md font-bold"
                >
                    @for($q = 1; $q <= 4; $q++)
                        <option value="{{ $q }}" {{ $activeQuarter === $q ? 'selected' : '' }}>
                            TW {{ $q }} {{ $selectedPeriod && $selectedPeriod->active_quarter === $q ? '(Triwulan Aktif)' : '' }}
                        </option>
                    @endfor
                </select>
            </div>
        </form>

        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                @click="viewMode = 'quick'"
                :class="viewMode === 'quick' ? 'bg-brand-primary text-text-inverse border-brand-primary font-bold' : 'bg-surface text-text-secondary border-border-default hover:text-text-primary font-semibold'"
                class="px-3.5 py-2 min-h-[40px] rounded-md border text-xs transition-colors cursor-pointer"
            >
                Isi Cepat Sekaligus
            </button>
            <button
                type="button"
                @click="viewMode = 'table'"
                :class="viewMode === 'table' ? 'bg-brand-primary text-text-inverse border-brand-primary font-bold' : 'bg-surface text-text-secondary border-border-default hover:text-text-primary font-semibold'"
                class="px-3.5 py-2 min-h-[40px] rounded-md border text-xs transition-colors cursor-pointer"
            >
                Tabel Lengkap TW 1–4
            </button>
        </div>
    </div>

    @if($sheetScoreOfficial)
        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-5 space-y-1">
                <span class="text-xs font-semibold text-text-secondary">Skor Klinik Resmi (Terverifikasi)</span>
                <div class="flex items-baseline justify-between gap-2">
                    <span class="text-2xl sm:text-3xl font-bold font-mono text-text-primary tabular-nums">
                        {{ number_format($sheetScoreOfficial->finalScore * 100, 1, ',', '.') }}%
                    </span>
                    <span class="px-2.5 py-0.5 rounded-sm text-xs font-semibold bg-brand-primary/10 text-brand-primary border border-brand-primary/20">
                        {{ $sheetScoreOfficial->predicate }}
                    </span>
                </div>
                <p class="text-xs text-text-muted">Berdasarkan angka staf &amp; Owner yang sudah disetujui.</p>
            </div>

            <div class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-5 space-y-1">
                <span class="text-xs font-semibold text-text-secondary">Skor Klinik Berjalan (Termasuk Draf)</span>
                <div class="flex items-baseline justify-between gap-2">
                    <span class="text-2xl sm:text-3xl font-bold font-mono text-brand-primary tabular-nums">
                        {{ number_format(($sheetScoreTentative?->finalScore ?? 0) * 100, 1, ',', '.') }}%
                    </span>
                    <span class="px-2.5 py-0.5 rounded-sm text-xs font-semibold bg-surface-muted text-text-primary border border-border-default">
                        {{ $sheetScoreTentative?->predicate ?? '—' }}
                    </span>
                </div>
                <p class="text-xs text-text-muted">Gambaran skor jika draf unit saat ini disetujui seluruhnya.</p>
            </div>

            <div class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-5 space-y-1">
                <span class="text-xs font-semibold text-text-secondary">Progres Isian Indikator Owner</span>
                <div class="flex items-baseline justify-between gap-2">
                    <span class="text-2xl sm:text-3xl font-bold font-mono text-text-primary tabular-nums">
                        <span x-text="filledOwnerCount()">{{ $manualFilledCount }}</span> / {{ $manualTotalCount }}
                    </span>
                    <span class="text-xs font-semibold text-success">+ {{ $autoRows->count() }} Otomatis Unit</span>
                </div>
                <p class="text-xs text-text-muted">Cukup ketik semua angka yang tersedia lalu klik Simpan Semua di bawah.</p>
            </div>
        </div>
    @endif

    @if(! $selectedPeriod || $clinicRows->isEmpty())
        <div class="rounded-lg border border-border-default bg-surface-raised p-8 text-center text-xs text-text-secondary">
            Belum ada indikator klinik aktif pada periode ini.
        </div>
    @else
        <!-- MODE 1: QUICK INLINE BATCH INPUT -->
        <div x-show="viewMode === 'quick'" class="space-y-5">
            <!-- Quick Filter Pills -->
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    @click="rowFilter = 'all'"
                    :class="rowFilter === 'all' ? 'bg-brand-primary text-text-inverse border-brand-primary' : 'bg-surface-raised text-text-secondary border-border-default hover:text-text-primary'"
                    class="px-3 py-1.5 min-h-[40px] rounded-md border text-xs font-semibold cursor-pointer"
                >
                    Semua Indikator ({{ $clinicRows->count() }})
                </button>
                <button
                    type="button"
                    @click="rowFilter = 'unfilled_owner'"
                    :class="rowFilter === 'unfilled_owner' ? 'bg-brand-primary text-text-inverse border-brand-primary' : 'bg-surface-raised text-text-secondary border-border-default hover:text-text-primary'"
                    class="px-3 py-1.5 min-h-[40px] rounded-md border text-xs font-semibold cursor-pointer"
                >
                    Belum Diisi Owner (<span x-text="unfilledOwnerCount()">{{ max(0, $manualTotalCount - $manualFilledCount) }}</span>)
                </button>
                <button
                    type="button"
                    @click="rowFilter = 'owner_only'"
                    :class="rowFilter === 'owner_only' ? 'bg-brand-primary text-text-inverse border-brand-primary' : 'bg-surface-raised text-text-secondary border-border-default hover:text-text-primary'"
                    class="px-3 py-1.5 min-h-[40px] rounded-md border text-xs font-semibold cursor-pointer"
                >
                    Semua Isian Owner ({{ $manualTotalCount }})
                </button>
                <button
                    type="button"
                    @click="rowFilter = 'auto_only'"
                    :class="rowFilter === 'auto_only' ? 'bg-brand-primary text-text-inverse border-brand-primary' : 'bg-surface-raised text-text-secondary border-border-default hover:text-text-primary'"
                    class="px-3 py-1.5 min-h-[40px] rounded-md border text-xs font-semibold cursor-pointer"
                >
                    Otomatis dari Unit ({{ $autoRows->count() }})
                </button>
            </div>

            <form method="POST" action="{{ route('kpi.kelola.monitoring.batch-input') }}" class="space-y-6">
                @csrf
                <input type="hidden" name="_human_scale" value="1">
                <input type="hidden" name="period_id" value="{{ $selectedPeriod->id }}">
                <input type="hidden" name="quarter" value="{{ $activeQuarter }}">

                @foreach($groupedClinicRows as $perspective => $rowsInGroup)
                    <div class="space-y-3">
                        <h2 class="text-xs sm:text-sm font-bold uppercase tracking-wider text-brand-primary px-1">
                            {{ $perspective }}
                        </h2>

                        <div class="space-y-3">
                            @foreach($rowsInGroup as $row)
                                @php
                                    $ind = $row->indicator;
                                    $uom = (string) ($ind->uom ?? '');
                                    $isMillion = \App\Support\KpiFormatHelper::isMillionRupiahUom($uom);
                                    $isThousand = \App\Support\KpiFormatHelper::isThousandRupiahUom($uom);
                                    $isRupiah = $isMillion || $isThousand;
                                    $isPercent = \App\Support\KpiFormatHelper::isPercentUom($uom);
                                    $ratioMeta = \App\Support\KpiFormatHelper::ratioHelperMeta($ind->name, $uom);
                                    $suggestion = $suggestions[$ind->id] ?? null;
                                @endphp

                                <div
                                    x-show="matchesRow({{ $ind->id }})"
                                    class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-5 space-y-3"
                                >
                                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                                        <!-- Col 5: Indicator Title & Plain Hints -->
                                        <div class="lg:col-span-5 space-y-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="px-2 py-0.5 rounded-sm bg-brand-primary/10 text-brand-primary font-mono text-xs font-bold tabular-nums">
                                                    #{{ $ind->number }}
                                                </span>
                                                <span class="text-xs text-text-secondary font-semibold tabular-nums">
                                                    Bobot {{ \App\Support\KpiFormatHelper::cleanPercent($ind->weight) }}
                                                </span>
                                                @if($row->isAutoFromUnit)
                                                    <span class="px-2 py-0.5 rounded-sm bg-success-subtle text-success border border-success/30 text-xs font-semibold">
                                                        Otomatis dari Unit Kerja
                                                    </span>
                                                @endif
                                            </div>
                                            <h3 class="text-sm sm:text-base font-bold text-text-primary leading-snug">
                                                {{ $ind->name }}
                                            </h3>
                                            <p class="text-xs text-text-secondary">
                                                {{ \App\Support\KpiFormatHelper::humanNatureLabel($ind->nature->value, $activeQuarter) }}
                                                • {{ \App\Support\KpiFormatHelper::humanDirectionLabel($ind->direction->value, $row->targetQ) }}
                                            </p>
                                        </div>

                                        <!-- Col 2: Target TW -->
                                        <div class="lg:col-span-2 rounded-md bg-surface p-2.5 border border-border-subtle">
                                            <span class="text-xs text-text-secondary block">Target TW {{ $activeQuarter }}</span>
                                            <span class="text-sm sm:text-base font-bold font-mono text-text-primary tabular-nums block mt-0.5">
                                                {{ \App\Support\KpiFormatHelper::formatHumanValue($row->targetQ, $uom) }}
                                            </span>
                                        </div>

                                        <!-- Col 3: Input or Auto Display -->
                                        <div class="lg:col-span-3 space-y-2">
                                            <label class="block text-xs font-semibold text-text-primary">
                                                Realisasi TW {{ $activeQuarter }}
                                            </label>

                                            @if($row->isAutoFromUnit)
                                                <div class="rounded-md border border-success/30 bg-success-subtle px-3 py-2.5 min-h-[44px] flex flex-col justify-center">
                                                    <span class="text-sm font-bold font-mono text-text-primary tabular-nums">
                                                        {{ $row->realizationQ !== null ? \App\Support\KpiFormatHelper::formatHumanValue($row->realizationQ, $uom) : 'Menunggu isian unit' }}
                                                    </span>
                                                    <span class="text-xs text-success">Dijumlahkan otomatis dari unit</span>
                                                </div>
                                            @else
                                                @if($isRupiah || $isPercent)
                                                    <div class="relative">
                                                        @if($isRupiah)
                                                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted">Rp</span>
                                                        @endif
                                                        <input
                                                            type="text"
                                                            inputmode="{{ $isRupiah ? 'numeric' : 'decimal' }}"
                                                            name="values[{{ $ind->id }}]"
                                                            :value="values[{{ $ind->id }}]"
                                                            @input="onTypeValue({{ $ind->id }}, $event)"
                                                            @if($selectedPeriod->isLocked()) disabled @endif
                                                            placeholder="{{ $isMillion ? 'Contoh: 330.000.000' : ($isThousand ? 'Contoh: 420.000' : 'Contoh: 65') }}"
                                                            class="w-full min-h-[44px] {{ $isRupiah ? 'pl-9 pr-3' : 'pl-3 pr-10' }} rounded-md border border-border-control bg-surface-raised text-base sm:text-sm font-mono font-bold text-text-primary tabular-nums focus:border-brand-primary focus:outline-none disabled:opacity-60"
                                                        >
                                                        @if($isPercent)
                                                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted">%</span>
                                                        @endif
                                                    </div>
                                                @else
                                                    <div class="flex items-stretch">
                                                        <input
                                                            type="text"
                                                            inputmode="decimal"
                                                            name="values[{{ $ind->id }}]"
                                                            :value="values[{{ $ind->id }}]"
                                                            @input="onTypeValue({{ $ind->id }}, $event)"
                                                            @if($selectedPeriod->isLocked()) disabled @endif
                                                            placeholder="Ketik angka..."
                                                            class="flex-1 min-w-0 min-h-[44px] px-3 {{ trim($uom) !== '' ? 'rounded-l-md' : 'rounded-md' }} border border-border-control bg-surface-raised text-base sm:text-sm font-mono font-bold text-text-primary tabular-nums focus:border-brand-primary focus:outline-none disabled:opacity-60"
                                                        >
                                                        @if(trim($uom) !== '')
                                                            <span class="inline-flex items-center px-2.5 rounded-r-md border border-l-0 border-border-control bg-surface-muted text-xs font-semibold text-text-secondary whitespace-nowrap select-none">
                                                                {{ $uom }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                @endif

                                                @if($isRupiah)
                                                    <p class="text-xs font-mono font-semibold text-brand-primary tabular-nums" x-show="rupiahHelperText({{ $ind->id }})" x-text="rupiahHelperText({{ $ind->id }})"></p>
                                                @endif

                                                @if($isPercent)
                                                    <p x-show="decimalHabitWarning({{ $ind->id }})" x-cloak class="text-xs text-warning font-medium">
                                                        Tips: Ketik angka persen langsung (misal ketik <strong>65</strong> untuk 65%, bukan 0,65).
                                                    </p>
                                                @endif

                                                @if(! $selectedPeriod->isLocked())
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        @if($suggestion)
                                                            <button
                                                                type="button"
                                                                @click="values[{{ $ind->id }}] = '{{ $suggestion['human_value'] }}'"
                                                                title="{{ $suggestion['source_note'] }}"
                                                                class="px-2.5 py-1 min-h-[34px] rounded-md border border-brand-primary/30 bg-brand-primary/5 hover:bg-brand-primary/10 text-xs font-semibold text-brand-primary cursor-pointer"
                                                            >
                                                                Data Sistem: <strong>{{ $suggestion['display'] }}</strong>
                                                            </button>
                                                        @endif

                                                        @if($ratioMeta)
                                                            <button
                                                                type="button"
                                                                @click="calcOpen[{{ $ind->id }}] = !calcOpen[{{ $ind->id }}]"
                                                                class="px-2.5 py-1 min-h-[34px] rounded-md border border-border-default bg-surface hover:bg-surface-muted text-xs font-semibold text-text-secondary hover:text-text-primary cursor-pointer"
                                                            >
                                                                <span x-text="calcOpen[{{ $ind->id }}] ? 'Tutup Hitung' : 'Bantu Hitung'"></span>
                                                            </button>
                                                        @endif

                                                        <button
                                                            type="button"
                                                            @click="evidenceOpen[{{ $ind->id }}] = !evidenceOpen[{{ $ind->id }}]"
                                                            class="px-2.5 py-1 min-h-[34px] rounded-md border border-border-default bg-surface hover:bg-surface-muted text-xs font-semibold text-text-secondary hover:text-text-primary cursor-pointer"
                                                        >
                                                            <span x-text="(evidenceUrls[{{ $ind->id }}] || evidenceOpen[{{ $ind->id }}]) ? 'Link Bukti' : '+ Link Bukti'"></span>
                                                        </button>
                                                    </div>

                                                    <div x-show="evidenceOpen[{{ $ind->id }}] || String(evidenceUrls[{{ $ind->id }}] ?? '').trim() !== ''" x-cloak class="space-y-1 pt-1">
                                                        <div class="flex items-stretch gap-1.5">
                                                            <input
                                                                type="url"
                                                                name="evidence_urls[{{ $ind->id }}]"
                                                                x-model="evidenceUrls[{{ $ind->id }}]"
                                                                placeholder="Tempel link Google Drive / dokumen bukti (opsional)..."
                                                                class="flex-1 min-w-0 min-h-[40px] px-3 rounded-md border border-border-default bg-surface text-base sm:text-xs text-text-primary focus:border-brand-primary focus:outline-none"
                                                            >
                                                            <a
                                                                x-show="evidenceHref({{ $ind->id }})"
                                                                x-cloak
                                                                :href="evidenceHref({{ $ind->id }})"
                                                                target="_blank"
                                                                rel="noopener noreferrer"
                                                                class="inline-flex items-center px-2.5 min-h-[40px] rounded-md border border-brand-primary/30 bg-brand-primary/5 hover:bg-brand-primary/10 text-xs font-semibold text-brand-primary whitespace-nowrap shrink-0"
                                                            >
                                                                Buka &nearr;
                                                            </a>
                                                        </div>
                                                    </div>
                                                @endif
                                            @endif
                                        </div>

                                        <!-- Col 2: Live Achievement -->
                                        <div class="lg:col-span-2 rounded-md bg-surface p-2.5 border border-border-subtle">
                                            <span class="text-xs text-text-secondary block">Capaian</span>
                                            <template x-if="calcAch({{ $ind->id }}) !== null">
                                                <div>
                                                    <span
                                                        class="text-sm sm:text-base font-bold font-mono tabular-nums block mt-0.5"
                                                        :class="{
                                                            'text-success': calcAch({{ $ind->id }}) >= 1.0,
                                                            'text-brand-primary': calcAch({{ $ind->id }}) >= 0.85 && calcAch({{ $ind->id }}) < 1.0,
                                                            'text-danger': calcAch({{ $ind->id }}) < 0.85
                                                        }"
                                                        x-text="(calcAch({{ $ind->id }}) * 100).toFixed(1).replace('.', ',') + '%'"
                                                    ></span>
                                                </div>
                                            </template>
                                            <template x-if="calcAch({{ $ind->id }}) === null">
                                                <span class="text-xs text-text-muted block mt-1">Belum dihitung</span>
                                            </template>
                                        </div>
                                    </div>

                                    @if(! $row->isAutoFromUnit && $ratioMeta && ! $selectedPeriod->isLocked())
                                        <div x-show="calcOpen[{{ $ind->id }}]" x-cloak class="rounded-md border border-border-default bg-surface p-3 space-y-2">
                                            <p class="text-xs font-semibold text-brand-primary">{{ $ratioMeta['hint'] }}</p>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                                <div>
                                                    <label class="block text-xs text-text-secondary mb-1">{{ $ratioMeta['num_label'] }}</label>
                                                    <input
                                                        type="text"
                                                        inputmode="decimal"
                                                        x-model="calcNum[{{ $ind->id }}]"
                                                        @input="applyRatio({{ $ind->id }})"
                                                        class="w-full min-h-[40px] px-3 rounded-md border border-border-control bg-surface-raised text-base sm:text-xs font-mono tabular-nums"
                                                    >
                                                </div>
                                                <div>
                                                    <label class="block text-xs text-text-secondary mb-1">{{ $ratioMeta['den_label'] }}</label>
                                                    <input
                                                        type="text"
                                                        inputmode="decimal"
                                                        x-model="calcDen[{{ $ind->id }}]"
                                                        @input="applyRatio({{ $ind->id }})"
                                                        class="w-full min-h-[40px] px-3 rounded-md border border-border-control bg-surface-raised text-base sm:text-xs font-mono tabular-nums"
                                                    >
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                @if(! $selectedPeriod->isLocked())
                    <div class="sticky bottom-3 z-20 rounded-lg border border-border-default bg-surface-raised p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-xs text-text-secondary">
                            Terisi <strong class="font-mono text-text-primary tabular-nums" x-text="filledOwnerCount() + ' / {{ $manualTotalCount }}'"></strong> indikator manual Owner pada <strong>TW {{ $activeQuarter }}</strong>. Semua angka tersimpan langsung berstatus disetujui.
                        </div>
                        <button
                            type="submit"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 min-h-[44px] rounded-md bg-brand-primary hover:bg-brand-primary-hover text-xs sm:text-sm font-bold text-text-inverse transition-colors cursor-pointer"
                        >
                            <span>Simpan Semua Indikator Klinik (TW {{ $activeQuarter }})</span>
                        </button>
                    </div>
                @endif
            </form>
        </div>

        <!-- MODE 2: COMPACT COMPARISON TABLE TW 1 - TW 4 -->
        <div x-show="viewMode === 'table'" x-cloak class="rounded-lg border border-border-default bg-surface-raised overflow-hidden">
            <div class="p-4 border-b border-border-default">
                <h3 class="text-sm font-bold text-text-primary">Tabel Perbandingan Realisasi Klinik TW 1 – TW 4</h3>
                <p class="text-xs text-text-secondary mt-0.5">Seluruh nominal telah ditampilkan dalam satuan Rupiah dan persentase utuh.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-surface-muted text-text-secondary border-b border-border-default font-semibold">
                        <tr>
                            <th class="px-3 py-3 w-12 text-center">#</th>
                            <th class="px-3 py-3 min-w-[220px]">Indikator Klinik</th>
                            <th class="px-3 py-3 text-right whitespace-nowrap">Target TW {{ $activeQuarter }}</th>
                            <th class="px-3 py-3 text-right whitespace-nowrap">TW 1</th>
                            <th class="px-3 py-3 text-right whitespace-nowrap">TW 2</th>
                            <th class="px-3 py-3 text-right whitespace-nowrap">TW 3</th>
                            <th class="px-3 py-3 text-right whitespace-nowrap">TW 4</th>
                            <th class="px-3 py-3 text-right whitespace-nowrap">Capaian TW {{ $activeQuarter }}</th>
                            <th class="px-3 py-3 text-center whitespace-nowrap">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-default">
                        @foreach($clinicRows as $row)
                            @php $uom = $row->indicator->uom; @endphp
                            <tr class="hover:bg-surface-muted/40">
                                <td class="px-3 py-3 text-center font-mono font-bold text-text-muted">{{ $row->indicator->number }}</td>
                                <td class="px-3 py-3">
                                    <p class="font-semibold text-text-primary">{{ $row->indicator->name }}</p>
                                    <span class="text-xs text-text-muted">Bobot {{ \App\Support\KpiFormatHelper::cleanPercent($row->indicator->weight) }} • {{ $row->isAutoFromUnit ? 'Otomatis dari Unit' : 'Isian Owner' }}</span>
                                </td>
                                <td class="px-3 py-3 text-right font-mono font-semibold text-text-primary whitespace-nowrap tabular-nums">
                                    {{ \App\Support\KpiFormatHelper::formatHumanValue($row->targetQ, $uom) }}
                                </td>
                                @for($q = 1; $q <= 4; $q++)
                                    @php $valQ = $row->realizationPerQuarter[$q] ?? null; @endphp
                                    <td class="px-3 py-3 text-right font-mono whitespace-nowrap tabular-nums {{ $q === $activeQuarter ? 'bg-brand-primary/5 font-bold text-text-primary' : 'text-text-secondary' }}">
                                        {{ $valQ !== null ? \App\Support\KpiFormatHelper::formatHumanValue($valQ, $uom) : '—' }}
                                    </td>
                                @endfor
                                <td class="px-3 py-3 text-right font-mono font-bold whitespace-nowrap tabular-nums {{ ($row->achievementQ ?? 0) >= 1.0 ? 'text-success' : (($row->achievementQ ?? 0) >= 0.85 ? 'text-brand-primary' : 'text-danger') }}">
                                    {{ $row->achievementQ !== null ? number_format($row->achievementQ * 100, 1, ',', '.') . '%' : '—' }}
                                </td>
                                <td class="px-3 py-3 text-center whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-sm text-xs font-semibold bg-surface-muted text-text-primary border border-border-default">
                                        {{ $row->statusMutu }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
