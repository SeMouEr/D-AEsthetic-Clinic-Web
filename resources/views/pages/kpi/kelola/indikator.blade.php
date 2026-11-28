@extends('layouts.kpi', ['title' => 'Master Indikator & Bobot — Modul KPI'])

@section('content')
<div 
    class="space-y-6" 
    x-data="{ 
        modalOpen: false, 
        isEditing: false,
        modalTitle: 'Tambah Indikator Baru',
        formAction: '{{ route('kpi.kelola.indikator.store') }}',
        formMethod: 'POST',
        formData: {
            id: null,
            period_id: '{{ $selectedPeriod?->id }}',
            scope: '{{ $activeSheet['scope'] ?? 'clinic' }}',
            unit_id: '{{ $activeSheet['unit_id'] ?? '' }}',
            qualification_scope: 'all',
            perspective: '',
            number: '',
            name: '',
            source: '',
            uom: '',
            nature: 'cumulative',
            direction: 'higher',
            weight: '10',
            explanation: '',
            targets: { 1: '', 2: '', 3: '', 4: '' },
            target_modes: { 1: 'manual', 2: 'manual', 3: 'manual', 4: 'manual' }
        },
        openAddModal() {
            this.isEditing = false;
            this.modalTitle = 'Tambah Indikator Baru';
            this.formAction = '{{ route('kpi.kelola.indikator.store') }}';
            this.formMethod = 'POST';
            this.formData.id = null;
            this.formData.scope = '{{ $activeSheet['scope'] ?? 'clinic' }}';
            this.formData.unit_id = '{{ $activeSheet['unit_id'] ?? '' }}';
            this.formData.qualification_scope = '{{ $activeSheetKey === 'individual_non_medis' ? 'non_medis' : ($activeSheetKey === 'individual_perawat_bidan' ? 'perawat_bidan' : 'all') }}';
            this.formData.perspective = '';
            this.formData.number = '{{ ($indicators->max('number') ?? 0) + 1 }}';
            this.formData.name = '';
            this.formData.source = '';
            this.formData.uom = '';
            this.formData.nature = 'cumulative';
            this.formData.direction = 'higher';
            this.formData.weight = '5';
            this.formData.explanation = '';
            this.formData.targets = { 1: '', 2: '', 3: '', 4: '' };
            this.formData.target_modes = { 1: 'manual', 2: 'manual', 3: 'manual', 4: 'manual' };
            this.modalOpen = true;
        },
        toHumanTargetVal(val, uom) {
            if (val === null || val === undefined || val === '') return '';
            const n = parseFloat(val);
            if (isNaN(n)) return '';
            const u = String(uom || '').toLowerCase();
            if (u.includes('juta')) return Math.round(n * 1000000).toLocaleString('id-ID');
            if (u.includes('ribu')) return Math.round(n * 1000).toLocaleString('id-ID');
            if (u.includes('%')) return parseFloat((n * 100).toFixed(2)).toString().replace('.', ',');
            return parseFloat(n.toFixed(4)).toString().replace('.', ',');
        },
        openEditModal(item) {
            this.isEditing = true;
            this.modalTitle = 'Ubah Indikator #' + item.number;
            this.formAction = '/kpi/kelola/indikator/' + item.id;
            this.formMethod = 'POST';
            this.formData.id = item.id;
            this.formData.scope = item.scope;
            this.formData.unit_id = item.unit_id || '';
            this.formData.qualification_scope = item.qualification_scope || 'all';
            this.formData.perspective = item.perspective || '';
            this.formData.number = item.number;
            this.formData.name = item.name;
            this.formData.source = item.source || '';
            this.formData.uom = item.uom;
            this.formData.nature = item.nature;
            this.formData.direction = item.direction;
            this.formData.weight = parseFloat((parseFloat(item.weight || 0) * 100).toFixed(2)).toString().replace('.', ',');
            this.formData.explanation = item.explanation || '';
            
            this.formData.targets = { 1: '', 2: '', 3: '', 4: '' };
            this.formData.target_modes = { 1: 'manual', 2: 'manual', 3: 'manual', 4: 'manual' };
            if (item.targets) {
                item.targets.forEach(t => {
                    this.formData.targets[t.quarter] = t.value !== null ? this.toHumanTargetVal(t.value, item.uom) : '';
                    this.formData.target_modes[t.quarter] = t.mode || 'manual';
                });
            }
            this.modalOpen = true;
        }
    }"
>
    <x-kpi.owner-workflow-tabs group="pengaturan" />

    <!-- Header Page & Period Selector -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-border-default">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-semibold tracking-wide bg-brand-primary/10 text-brand-primary border border-brand-primary/20">
                    PENGELOLAAN MASTER
                </span>
                <span class="text-xs text-text-muted">/</span>
                <span class="text-xs font-medium text-text-secondary">Indikator & Bobot</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-sans font-bold text-text-primary tracking-tight">
                Master Indikator, Target, & Bobot Lembar KPI
            </h1>
            <p class="text-xs sm:text-sm text-text-secondary mt-0.5">
                Kelola indikator, arah, satuan, sifat, target TW I–IV, dan pastikan total bobot setiap lembar tepat 100%.
            </p>
        </div>

        <!-- Period Selector -->
        <div class="flex items-center gap-3">
            <form method="GET" action="{{ route('kpi.kelola.indikator') }}" class="flex items-center gap-2">
                <input type="hidden" name="sheet" value="{{ $activeSheetKey }}">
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

    <!-- Sheet Navigation Tabs (9 Sheets) -->
    <div class="border-b border-border-default overflow-x-auto scrollbar-thin pb-1">
        <nav class="flex items-center gap-1.5 min-w-max" aria-label="Pilihan Lembar KPI">
            @foreach($sheetsWeight as $key => $sheet)
                @php $isActive = $activeSheetKey === $key; @endphp
                <a 
                    href="{{ route('kpi.kelola.indikator', ['period_id' => $selectedPeriod?->id, 'sheet' => $key]) }}"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-md text-xs font-semibold transition-colors border {{ $isActive ? 'bg-surface-raised text-brand-primary border-brand-primary font-bold' : 'border-transparent text-text-secondary hover:text-text-primary hover:bg-surface-muted/50' }}"
                >
                    <span>{{ $sheet['name'] }}</span>
                    <span class="inline-flex items-center px-1.5 py-0.2 rounded-sm text-xs font-mono tabular-nums {{ $sheet['is_valid'] ? 'bg-success-subtle text-success border border-success/30 font-semibold' : 'bg-warning-subtle text-warning border border-warning/30 font-bold' }}">
                        {{ $sheet['total_weight'] * 100 }}%
                    </span>
                </a>
            @endforeach
        </nav>
    </div>

    <!-- Active Sheet Weight Health Status Banner -->
    <div class="rounded-md border p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 {{ ($activeSheet['is_valid'] ?? false) ? 'bg-success-subtle border-success/30' : 'bg-warning-subtle border-warning/30' }}">
        <div class="flex items-start sm:items-center gap-3">
            <div class="w-10 h-10 rounded-md flex items-center justify-center shrink-0 {{ ($activeSheet['is_valid'] ?? false) ? 'bg-success/15 text-success' : 'bg-warning/15 text-warning' }}">
                @if($activeSheet['is_valid'] ?? false)
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                @else
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                @endif
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="text-sm sm:text-base font-bold text-text-primary">
                        {{ $activeSheet['name'] ?? 'Lembar Indikator' }}
                    </h3>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-sm text-xs font-semibold {{ ($activeSheet['is_valid'] ?? false) ? 'bg-success-subtle text-success border border-success/30' : 'bg-warning-subtle text-warning border border-warning/30' }}">
                        @if($activeSheet['is_valid'] ?? false)
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>OK (100%)</span>
                        @else
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                            <span>Periksa: harus 100%</span>
                        @endif
                    </span>
                </div>
                <p class="text-xs text-text-secondary mt-0.5">
                    Total porsi nilai saat ini: <strong class="text-text-primary font-mono text-sm tabular-nums">{{ round(($activeSheet['total_weight'] ?? 0) * 100, 2) }}%</strong> dari 100%.
                    @if(! ($activeSheet['is_valid'] ?? false))
                        @php $diffPct = round(100 - (($activeSheet['total_weight'] ?? 0) * 100), 2); @endphp
                        <span class="text-warning font-semibold">
                            ({{ $diffPct > 0 ? 'Kurang ' . $diffPct . '% lagi' : 'Kelebihan ' . abs($diffPct) . '%' }} — sesuaikan porsi nilai agar pas 100%).
                        </span>
                    @endif
                </p>
            </div>
        </div>

        @if(! $selectedPeriod?->isLocked())
            <button 
                type="button" 
                @click="openAddModal()"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-md bg-brand-primary hover:bg-brand-primary-hover text-text-inverse text-xs sm:text-sm font-semibold transition-colors shrink-0 min-h-[44px]"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Indikator</span>
            </button>
        @else
            <span class="text-xs text-warning bg-warning-subtle border border-warning/30 px-3 py-1 rounded-sm font-medium shrink-0">
                Periode Terkunci (Hanya Lihat)
            </span>
        @endif
    </div>

    <!-- Indicators Table (Responsive: Desktop Table / Mobile Card Layout) -->
    <div class="bg-surface-raised rounded-lg border border-border-default overflow-hidden">
        <!-- Desktop Table View (>= 768px) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-surface-muted text-text-secondary border-b border-border-default text-xs font-semibold">
                    <tr>
                        <th class="px-3 py-3 w-12 text-center">No</th>
                        <th class="px-4 py-3 min-w-[220px]">Indikator & Penjelasan</th>
                        <th class="px-3 py-3">Perspektif</th>
                        <th class="px-3 py-3">Satuan</th>
                        <th class="px-3 py-3">Sifat / Arah</th>
                        <th class="px-3 py-3 text-right">Bobot</th>
                        <th class="px-4 py-3 min-w-[180px] text-center">Target TW I–IV</th>
                        <th class="px-3 py-3 text-center">Status</th>
                        <th class="px-3 py-3 text-right w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-default">
                    @forelse($indicators as $ind)
                        @php 
                            $targetsMap = $ind->targets->keyBy('quarter');
                        @endphp
                        <tr class="hover:bg-surface-muted/40 transition-colors {{ ! $ind->is_active ? 'opacity-50 bg-surface-raised/10' : '' }}">
                            <td class="px-3 py-3 font-mono font-bold text-center text-text-muted tabular-nums">
                                #{{ $ind->number }}
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-text-primary text-xs">{{ $ind->name }}</p>
                                @if($ind->explanation)
                                    <p class="text-xs text-text-muted mt-0.5 line-clamp-2" title="{{ $ind->explanation }}">
                                        {{ $ind->explanation }}
                                    </p>
                                @endif
                                @if($ind->source)
                                    <span class="inline-block mt-1 text-xs text-brand-primary bg-brand-primary/10 px-1.5 py-0.2 rounded-sm font-medium">
                                        Sumber: {{ $ind->source }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-text-secondary whitespace-nowrap">
                                {{ $ind->perspective ?: '—' }}
                            </td>
                            <td class="px-3 py-3 font-medium text-text-primary whitespace-nowrap">
                                {{ \App\Support\KpiFormatHelper::isRupiahUom($ind->uom) ? 'Rupiah Penuh' : $ind->uom }}
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                <div class="text-xs space-y-0.5">
                                    <span class="px-1.5 py-0.5 rounded-sm bg-surface-raised border border-border-default text-text-secondary font-medium">
                                        {{ $ind->nature->value === 'cumulative' ? 'Akumulasi' : 'Per Triwulan' }}
                                    </span>
                                    <span class="block text-xs text-text-muted">
                                        {{ $ind->direction->value === 'lower' ? 'Makin Kecil Makin Baik' : 'Makin Tinggi Makin Baik' }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-3 py-3 text-right font-mono font-bold text-xs text-text-primary whitespace-nowrap tabular-nums">
                                {{ $ind->weight * 100 }}%
                            </td>
                            <td class="px-4 py-3 font-mono text-xs">
                                <div class="grid grid-cols-4 gap-1 text-center bg-surface-raised/60 p-1 rounded-md border border-border-default">
                                    @for($q = 1; $q <= 4; $q++)
                                        <div class="px-1">
                                            <span class="block text-xs text-text-muted font-sans font-medium">TW {{ $q }}</span>
                                            <span class="font-bold text-text-primary tabular-nums">
                                                @if($targetsMap[$q]?->value !== null)
                                                    {{ \App\Support\KpiFormatHelper::isMillionRupiahUom($ind->uom) ? \App\Support\KpiFormatHelper::fromMillion($targetsMap[$q]->value) : \App\Support\KpiFormatHelper::formatHumanValue($targetsMap[$q]->value, $ind->uom, false) }}
                                                @else
                                                    —
                                                @endif
                                            </span>
                                        </div>
                                    @endfor
                                </div>
                            </td>
                            <td class="px-3 py-3 text-center whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-sm text-xs font-semibold {{ $ind->is_active ? 'bg-success-subtle text-success border border-success/30' : 'bg-surface-raised text-text-muted border border-border-default font-medium' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $ind->is_active ? 'bg-success' : 'bg-text-muted' }}"></span>
                                    {{ $ind->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-3 py-3 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1">
                                    <button 
                                        type="button" 
                                        @click="openEditModal({{ json_encode($ind->load('targets')) }})"
                                        class="p-1.5 text-text-muted hover:text-brand-primary rounded-md hover:bg-surface-muted transition-colors"
                                        title="Ubah Indikator"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>

                                    @if(! $selectedPeriod?->isLocked())
                                        <form method="POST" action="{{ route('kpi.kelola.indikator.toggle', $ind) }}" class="inline">
                                            @csrf
                                            <button 
                                                type="submit" 
                                                class="p-1.5 text-text-muted hover:text-warning rounded-md hover:bg-surface-muted transition-colors"
                                                title="{{ $ind->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                                </svg>
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('kpi.kelola.indikator.destroy', $ind) }}" class="inline" onsubmit="return confirm('Hapus indikator #{{ $ind->number }} ({{ $ind->name }})?')">
                                            @csrf
                                            @method('DELETE')
                                            <button 
                                                type="submit" 
                                                class="p-1.5 text-text-muted hover:text-danger rounded-md hover:bg-surface-muted transition-colors"
                                                title="Hapus Indikator"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="p-8 text-center text-text-muted text-xs">
                                Belum ada indikator pada lembar ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile Card View (< 768px) -->
        <div class="block md:hidden divide-y divide-border-default p-2 space-y-3">
            @forelse($indicators as $ind)
                @php $targetsMap = $ind->targets->keyBy('quarter'); @endphp
                <div class="p-3 rounded-lg border border-border-default bg-surface-raised space-y-2.5 {{ ! $ind->is_active ? 'opacity-60' : '' }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-sm bg-brand-primary/10 text-brand-primary font-mono font-bold text-xs tabular-nums">
                                #{{ $ind->number }}
                            </span>
                            <span class="text-xs font-mono font-bold text-brand-primary tabular-nums">{{ $ind->weight * 100 }}%</span>
                        </div>
                        <span class="px-2 py-0.5 rounded-sm text-xs font-semibold {{ $ind->is_active ? 'bg-success-subtle text-success border border-success/30' : 'bg-surface-raised text-text-muted border border-border-default' }}">
                            {{ $ind->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>

                    <div>
                        <h4 class="text-sm font-semibold text-text-primary">{{ $ind->name }}</h4>
                        <div class="flex flex-wrap items-center gap-1.5 text-xs text-text-muted mt-1">
                            <span>Satuan: <strong class="text-text-primary">{{ $ind->uom }}</strong></span>
                            <span>•</span>
                            <span>{{ $ind->nature->label() }}</span>
                            <span>•</span>
                            <span>{{ $ind->direction->label() }}</span>
                        </div>
                    </div>

                    <!-- Target TW I-IV Pills -->
                    <div class="grid grid-cols-4 gap-1 text-center bg-surface-raised p-1.5 rounded-md font-mono text-xs tabular-nums">
                        @for($q = 1; $q <= 4; $q++)
                            <div>
                                <span class="block text-xs text-text-muted font-sans font-medium">TW {{ $q }}</span>
                                <span class="font-bold text-text-primary">
                                    @if($targetsMap[$q]?->value !== null)
                                        {{ \App\Support\KpiFormatHelper::isMillionRupiahUom($ind->uom) ? \App\Support\KpiFormatHelper::fromMillion($targetsMap[$q]->value) : \App\Support\KpiFormatHelper::formatHumanValue($targetsMap[$q]->value, $ind->uom, false) }}
                                    @else
                                        —
                                    @endif
                                </span>
                            </div>
                        @endfor
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-border-default">
                        <button 
                            type="button" 
                            @click="openEditModal({{ json_encode($ind->load('targets')) }})"
                            class="px-3 py-1.5 text-xs font-medium rounded-md border border-border-default text-text-primary hover:bg-surface-muted min-h-[36px] transition-colors"
                        >
                            Ubah
                        </button>
                        @if(! $selectedPeriod?->isLocked())
                            <form method="POST" action="{{ route('kpi.kelola.indikator.toggle', $ind) }}" class="inline">
                                @csrf
                                <button type="submit" class="px-2.5 py-1.5 text-xs font-medium rounded-md border border-border-default text-warning hover:bg-surface-muted min-h-[36px] transition-colors">
                                    {{ $ind->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="p-6 text-center text-text-muted text-xs">Belum ada indikator.</div>
            @endforelse
        </div>
    </div>

    <!-- Modal Form Tambah / Ubah Indikator -->
    <div 
        x-show="modalOpen" 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-text-primary/50 overflow-y-auto"
        x-transition:enter="ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-cloak
    >
        <div 
            @click.away="modalOpen = false" 
            class="bg-surface-raised rounded-lg border border-border-default shadow-overlay w-full max-w-2xl p-5 sm:p-6 space-y-4 my-8"
        >
            <div class="flex items-center justify-between pb-3 border-b border-border-default">
                <h3 class="text-base font-bold text-text-primary" x-text="modalTitle"></h3>
                <button type="button" @click="modalOpen = false" class="p-1.5 rounded-lg hover:bg-surface-muted transition-colors text-text-secondary hover:text-text-primary" aria-label="Tutup modal">
                    <x-ui.icon name="x" size="xs" />
                </button>
            </div>

            <form :action="formAction" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="_human_scale" value="1">
                <template x-if="isEditing">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <input type="hidden" name="period_id" :value="formData.period_id">
                <input type="hidden" name="scope" :value="formData.scope">
                <input type="hidden" name="unit_id" :value="formData.unit_id">
                <input type="hidden" name="qualification_scope" :value="formData.qualification_scope">

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3.5">
                    <!-- Nomor Urut -->
                    <div class="sm:col-span-3">
                        <label class="block text-xs font-semibold text-text-primary mb-1">Nomor # <span class="text-danger">*</span></label>
                        <input 
                            type="number" 
                            name="number" 
                            x-model="formData.number" 
                            required 
                            min="1"
                            class="w-full h-9 rounded-lg border border-border-control bg-surface px-3 text-xs sm:text-sm font-medium text-text-primary tabular-nums focus:border-brand-primary"
                            class="w-full min-h-[40px] rounded-lg border border-border-control bg-surface px-3 text-base sm:text-sm font-medium text-text-primary tabular-nums focus:border-brand-primary"
                        >
                    </div>

                    <!-- Nama Indikator -->
                    <div class="sm:col-span-9">
                        <label class="block text-xs font-semibold text-text-primary mb-1">Nama Indikator <span class="text-danger">*</span></label>
                        <input 
                            type="text" 
                            name="name" 
                            x-model="formData.name" 
                            required 
                            placeholder="Contoh: Realisasi Pendapatan Layanan Medis"
                            class="w-full h-9 rounded-lg border border-border-control bg-surface px-3 text-xs sm:text-sm font-medium text-text-primary focus:border-brand-primary"
                            class="w-full min-h-[40px] rounded-lg border border-border-control bg-surface px-3 text-base sm:text-sm font-medium text-text-primary focus:border-brand-primary"
                        >
                    </div>

                    <!-- Perspektif -->
                    <div class="sm:col-span-6">
                        <label class="block text-xs font-semibold text-text-primary mb-1">Perspektif</label>
                        <input 
                            type="text" 
                            name="perspective" 
                            x-model="formData.perspective" 
                            placeholder="Contoh: Finansial, Pelanggan, Bisnis Internal"
                            class="w-full h-9 rounded-lg border border-border-control bg-surface px-3 text-xs sm:text-sm text-text-primary focus:border-brand-primary"
                            class="w-full min-h-[40px] rounded-lg border border-border-control bg-surface px-3 text-base sm:text-sm text-text-primary focus:border-brand-primary"
                        >
                    </div>

                    <!-- Sumber Data -->
                    <div class="sm:col-span-6">
                        <label class="block text-xs font-semibold text-text-primary mb-1">Sumber Data</label>
                        <input 
                            type="text" 
                            name="source" 
                            x-model="formData.source" 
                            placeholder="Contoh: POS Kasir, Google Maps, Laporan Bulanan"
                            class="w-full h-9 rounded-lg border border-border-control bg-surface px-3 text-xs sm:text-sm text-text-primary focus:border-brand-primary"
                            class="w-full min-h-[40px] rounded-lg border border-border-control bg-surface px-3 text-base sm:text-sm text-text-primary focus:border-brand-primary"
                        >
                    </div>

                    <!-- Satuan Ukur -->
                    <div class="sm:col-span-3">
                        <label class="block text-xs font-semibold text-text-primary mb-1">Satuan Ukur <span class="text-danger">*</span></label>
                        <input 
                            type="text" 
                            name="uom" 
                            x-model="formData.uom" 
                            required 
                            placeholder="%, Juta Rp, Kasus"
                            class="w-full h-9 rounded-lg border border-border-control bg-surface px-3 text-xs sm:text-sm text-text-primary focus:border-brand-primary"
                            class="w-full min-h-[40px] rounded-lg border border-border-control bg-surface px-3 text-base sm:text-sm text-text-primary focus:border-brand-primary"
                        >
                    </div>

                    <!-- Sifat Penilaian -->
                    <div class="sm:col-span-3">
                        <label class="block text-xs font-semibold text-text-primary mb-1">Sifat <span class="text-danger">*</span></label>
                        <select 
                            name="nature" 
                            x-model="formData.nature" 
                            required 
                            class="w-full h-9 rounded-lg border border-border-control bg-surface px-2 text-xs text-text-primary focus:border-brand-primary"
                            class="w-full min-h-[40px] rounded-lg border border-border-control bg-surface px-2 text-base sm:text-xs text-text-primary focus:border-brand-primary"
                        >
                            <option value="cumulative">Kumulatif</option>
                            <option value="per_period">Per Periode</option>
                        </select>
                    </div>

                    <!-- Arah Indikator -->
                    <div class="sm:col-span-3">
                        <label class="block text-xs font-semibold text-text-primary mb-1">Arah <span class="text-danger">*</span></label>
                        <select 
                            name="direction" 
                            x-model="formData.direction" 
                            required 
                            class="w-full h-9 rounded-lg border border-border-control bg-surface px-2 text-xs text-text-primary focus:border-brand-primary"
                            class="w-full min-h-[40px] rounded-lg border border-border-control bg-surface px-2 text-base sm:text-xs text-text-primary focus:border-brand-primary"
                        >
                            <option value="higher">Semakin Tinggi Semakin Baik</option>
                            <option value="lower">Semakin Rendah Semakin Baik</option>
                        </select>
                    </div>

                    <!-- Bobot (Persen 0 - 100%) -->
                    <div class="sm:col-span-3">
                        <label class="block text-xs font-semibold text-text-primary mb-1">Porsi Nilai (%) <span class="text-danger">*</span></label>
                        <div class="relative">
                            <input 
                                type="text" 
                                inputmode="decimal"
                                name="weight" 
                                x-model="formData.weight" 
                                required 
                                placeholder="Misal: 15"
                                class="w-full min-h-[40px] rounded-md border border-border-control bg-surface pl-3 pr-8 text-base sm:text-sm font-mono font-bold text-text-primary tabular-nums focus:border-brand-primary"
                            >
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted">%</span>
                        </div>
                    </div>

                    <!-- Penjelasan & Rumus Indikator -->
                    <div class="sm:col-span-12">
                        <label class="block text-xs font-semibold text-text-primary mb-1">Penjelasan / Formula Perhitungan</label>
                        <textarea 
                            name="explanation" 
                            x-model="formData.explanation" 
                            rows="2" 
                            placeholder="Deskripsikan formula perhitungan, aturan verifikasi, atau standar penilaian..."
                            class="w-full rounded-lg border border-border-control bg-surface p-2.5 text-xs text-text-primary focus:border-brand-primary"
                        ></textarea>
                    </div>
                </div>

                <!-- Target TW I - IV & Mode -->
                <div class="p-3.5 rounded-lg bg-surface/50 border border-border-default space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-1">
                        <h4 class="text-xs font-bold text-brand-primary">Target Triwulan I – IV</h4>
                        <span class="text-xs text-text-secondary">Ketik langsung dalam Rupiah penuh atau persen (0–100%)</span>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        @for($q = 1; $q <= 4; $q++)
                            <div class="space-y-1">
                                <label class="block text-xs font-semibold text-text-primary">TW {{ $q }}</label>
                                <input 
                                    type="text" 
                                    inputmode="decimal"
                                    name="targets[{{ $q }}]" 
                                    x-model="formData.targets[{{ $q }}]" 
                                    :readonly="formData.target_modes[{{ $q }}] !== 'manual'"
                                    :class="formData.target_modes[{{ $q }}] !== 'manual' ? 'bg-surface-muted text-text-secondary cursor-not-allowed' : 'bg-surface text-text-primary'"
                                    placeholder="Nilai target..."
                                    class="w-full min-h-[40px] text-base sm:text-xs font-mono rounded-md border border-border-control px-2.5 tabular-nums focus:border-brand-primary"
                                >
                                <select 
                                    name="target_modes[{{ $q }}]" 
                                    x-model="formData.target_modes[{{ $q }}]"
                                    class="w-full h-6 text-xs rounded-lg border border-border-control bg-surface px-1 text-text-muted"
                                >
                                    <option value="manual">Manual</option>
                                    <option value="derived">Turunan (Asumsi)</option>
                                    <option value="share">Distribusi Klinik</option>
                                    <option value="link">Tautkan Indikator</option>
                                    <option value="link_unit">Tautkan Target Unit</option>
                                </select>
                                <span x-show="formData.target_modes[{{ $q }}] !== 'manual'" x-cloak class="block text-xs text-brand-primary font-medium">
                                    Otomatis dihitung sistem
                                </span>
                            </div>
                        @endfor
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-border-default">
                    <button 
                        type="button" 
                        @click="modalOpen = false" 
                        class="px-4 py-2 text-xs font-medium rounded-md border border-border-default hover:bg-surface-muted text-text-secondary min-h-[40px] transition-colors"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        class="px-5 py-2 text-xs font-semibold rounded-md bg-brand-primary hover:bg-brand-primary-hover text-text-inverse min-h-[40px] transition-colors"
                    >
                        Simpan Indikator
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
