@extends('layouts.kpi', ['title' => 'Master Unit & Tugas — Modul KPI'])

@section('content')
<div class="space-y-6" x-data="{ activeUnitId: {{ $units->first()?->id ?? 'null' }} }">
    <x-kpi.owner-workflow-tabs group="pengaturan" />

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-border-default/60">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-semibold tracking-wide bg-brand-primary/10 text-brand-primary border border-brand-primary/20">
                    PENGELOLAAN MASTER
                </span>
                <span class="text-xs text-text-muted">/</span>
                <span class="text-xs font-medium text-text-secondary">Master Unit</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-sans font-bold text-text-primary tracking-tight">
                Master Unit Kerja & Tugas Tanggung Jawab
            </h1>
            <p class="text-xs sm:text-sm text-text-secondary mt-0.5">
                Kelola nama unit operasional, jabatan penanggung jawab, serta butir tugas & tanggung jawab resmi.
            </p>
        </div>
    </div>

    <!-- Main Content: Unit Selector on Left/Top + Editor on Right -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Unit Selection Pills / Cards (Col 4) -->
        <div class="lg:col-span-4 space-y-2.5">
            <h3 class="text-xs font-bold uppercase tracking-wider text-text-muted px-1">Daftar Unit Operasional</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-2">
                @foreach($units as $unit)
                    <button 
                        type="button" 
                        @click="activeUnitId = {{ $unit->id }}"
                        :class="activeUnitId === {{ $unit->id }} ? 'bg-surface-raised border-brand-primary ring-1 ring-brand-primary' : 'bg-surface border-border-default hover:bg-surface-muted/40'"
                        class="w-full text-left p-3.5 rounded-md border transition-all flex items-start justify-between gap-3"
                    >
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-sm bg-brand-primary/10 text-brand-primary font-mono font-bold text-xs">
                                    {{ $unit->code }}
                                </span>
                                <h4 class="text-sm font-bold text-text-primary truncate">{{ $unit->name }}</h4>
                            </div>
                            <p class="text-xs text-text-secondary mt-1 truncate">
                                Kepala: <span class="font-medium text-text-primary">{{ $unit->head_title }}</span>
                            </p>
                            <div class="flex items-center gap-2 text-xs text-text-muted mt-2 tabular-nums">
                                <span>{{ $unit->indicators_count }} Indikator</span>
                                <span>•</span>
                                <span>{{ count($unit->duties ?? []) }} Butir Tugas</span>
                                @if($unit->has_individuals)
                                    <span>•</span>
                                    <span class="text-brand-primary font-semibold">Ada Individu</span>
                                @endif
                            </div>
                        </div>

                        <svg class="w-4 h-4 text-text-muted shrink-0 mt-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                @endforeach
            </div>
        </div>

        <!-- Unit Details & Duties Editor Form (Col 8) -->
        <div class="lg:col-span-8 bg-surface-raised rounded-lg border border-border-default p-4 sm:p-6">
            @foreach($units as $unit)
                <div 
                    x-show="activeUnitId === {{ $unit->id }}"
                    x-data="{ 
                        duties: {{ json_encode($unit->duties ?? []) }},
                        addDuty() {
                            this.duties.push('');
                        },
                        removeDuty(index) {
                            this.duties.splice(index, 1);
                        }
                    }"
                    class="space-y-5"
                >
                    <div class="flex items-center justify-between pb-3 border-b border-border-default/60">
                        <div class="flex items-center gap-2.5">
                            <span class="px-2.5 py-1 rounded-sm bg-brand-primary/15 text-brand-primary font-mono font-bold text-sm">
                                {{ $unit->code }}
                            </span>
                            <div>
                                <h3 class="text-base font-bold text-text-primary">{{ $unit->name }}</h3>
                                <p class="text-xs text-text-secondary">Ubah penamaan dan tugas resmi untuk lembar penilaian KPI.</p>
                            </div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('kpi.kelola.unit.update', $unit) }}" class="space-y-5">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="name_{{ $unit->id }}" class="block text-xs font-semibold text-text-primary mb-1">
                                    Nama Unit <span class="text-danger">*</span>
                                </label>
                                <input 
                                    type="text" 
                                    id="name_{{ $unit->id }}"
                                    name="name" 
                                    value="{{ old('name', $unit->name) }}" 
                                    required 
                                    class="w-full h-9 rounded-lg border border-border-default bg-surface-raised px-3 text-xs sm:text-sm font-medium text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                                    class="w-full min-h-[40px] rounded-lg border border-border-default bg-surface-raised px-3 text-base sm:text-sm font-medium text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                                >
                            </div>

                            <div>
                                <label for="head_{{ $unit->id }}" class="block text-xs font-semibold text-text-primary mb-1">
                                    Jabatan Kepala / Penanggung Jawab <span class="text-danger">*</span>
                                </label>
                                <input 
                                    type="text" 
                                    id="head_{{ $unit->id }}"
                                    name="head_title" 
                                    value="{{ old('head_title', $unit->head_title) }}" 
                                    required 
                                    placeholder="Contoh: Koordinator Front Office"
                                    class="w-full h-9 rounded-lg border border-border-default bg-surface-raised px-3 text-xs sm:text-sm font-medium text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                                    class="w-full min-h-[40px] rounded-lg border border-border-default bg-surface-raised px-3 text-base sm:text-sm font-medium text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                                >
                            </div>
                        </div>

                        <!-- Editor Butir Tugas & Tanggung Jawab -->
                        <div class="space-y-3 pt-2">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-brand-primary">
                                        Tugas & Tanggung Jawab Unit (Muncul di Lembar & Cetak PDF)
                                    </h4>
                                    <p class="text-xs text-text-muted mt-0.5">
                                        Daftar butir tanggung jawab resmi unit kerja dalam mencapai target klinik.
                                    </p>
                                </div>
                                <button 
                                    type="button" 
                                    @click="addDuty()"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium rounded-md border border-brand-primary/40 text-brand-primary hover:bg-brand-primary/10 transition-colors"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                    </svg>
                                    <span>Tambah Butir</span>
                                </button>
                            </div>

                            <div class="space-y-2">
                                <template x-for="(duty, index) in duties" :key="index">
                                    <div class="flex items-center gap-2">
                                        <span class="w-6 text-center text-xs font-mono font-bold text-text-muted" x-text="index + 1 + '.'"></span>
                                        <input 
                                            type="text" 
                                            name="duties[]" 
                                            x-model="duties[index]" 
                                            placeholder="Tulis butir tugas unit..."
                                            class="flex-1 h-9 rounded-lg border border-border-default bg-surface-raised px-3 text-xs text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                                            class="flex-1 min-h-[40px] rounded-lg border border-border-default bg-surface-raised px-3 text-base sm:text-xs text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                                        >
                                        <button 
                                            type="button" 
                                            @click="removeDuty(index)" 
                                            class="p-2 text-text-muted hover:text-danger rounded-md hover:bg-danger/10 transition-colors"
                                            title="Hapus butir"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </template>

                                <div x-show="duties.length === 0" class="p-4 text-center rounded-md border border-dashed border-border-default text-text-muted text-xs">
                                    Belum ada butir tugas. Klik "Tambah Butir" untuk menambahkan.
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end pt-3 border-t border-border-default/50">
                            <button 
                                type="submit" 
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-md bg-brand-primary hover:bg-brand-primary/90 text-white text-xs sm:text-sm font-semibold transition-colors min-h-[44px]"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                <span>Simpan Data Unit {{ $unit->code }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
