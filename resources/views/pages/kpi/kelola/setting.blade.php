@extends('layouts.kpi', ['title' => 'Pengaturan Umum KPI — Modul KPI'])

@section('content')
<div class="space-y-6">
    <x-kpi.owner-workflow-tabs group="pengaturan" />

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-border-default/60">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-semibold tracking-wide bg-brand-primary/10 text-brand-primary border border-brand-primary/20">
                    PENGATURAN AKHIR
                </span>
                <span class="text-xs text-text-muted">/</span>
                <span class="text-xs font-medium text-text-secondary">Aturan Nilai &amp; Dokumen</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-sans font-bold text-text-primary tracking-tight">
                Aturan Penilaian Predikat &amp; Identitas Dokumen KPI
            </h1>
            <p class="text-xs sm:text-sm text-text-secondary mt-0.5">
                Atur batas persentase nilai predikat dalam skala persen (0–200%) serta nama pejabat penandatangan laporan PDF.
            </p>
        </div>
    </div>

    <!-- Setting Form -->
    <div class="max-w-4xl bg-surface-raised rounded-lg border border-border-default p-4 sm:p-6">
        <form method="POST" action="{{ route('kpi.kelola.setting.update') }}" class="space-y-6">
            @csrf
            @method('PUT')
            <input type="hidden" name="_human_scale" value="1">

            <!-- Grup 1: Ambang Batas & Rumus Penilaian -->
            <div class="space-y-4">
                <div class="pb-2 border-b border-border-default/50">
                    <h3 class="text-sm font-bold text-brand-primary uppercase tracking-wider">
                        A. Batas Persentase Penilaian &amp; Syarat Bonus
                    </h3>
                    <p class="text-xs text-text-secondary mt-0.5">
                        Masukkan langsung dalam angka persen (contoh: ketik 120 untuk 120%, ketik 85 untuk 85%).
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Cap Capaian Maksimal -->
                    <div>
                        <label for="cap_max" class="block text-xs font-semibold text-text-primary mb-1">
                            Batas Maksimal Nilai per Indikator (%) <span class="text-danger">*</span>
                        </label>
                        <div class="relative">
                            <input 
                                type="text" 
                                inputmode="decimal"
                                id="cap_max"
                                name="cap_max_achievement" 
                                value="{{ \App\Support\KpiFormatHelper::toHumanInputDisplay($settings['cap_max_achievement'], '%') }}" 
                                required 
                                class="w-full min-h-[44px] rounded-md border border-border-default bg-surface-raised pl-3 pr-12 text-base sm:text-sm font-mono font-bold text-text-primary tabular-nums focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                            >
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted">%</span>
                        </div>
                        <p class="text-xs text-text-muted mt-1">Default 120%: jika capaian melampaui target jauh, nilai maksimal dihitung 120%.</p>
                    </div>

                    <!-- Skor Minimal Unit untuk Bonus Tim -->
                    <div>
                        <label for="min_score" class="block text-xs font-semibold text-text-primary mb-1">
                            Skor Minimal Unit agar Bonus Tim Cair Penuh (%) <span class="text-danger">*</span>
                        </label>
                        <div class="relative">
                            <input 
                                type="text" 
                                inputmode="decimal"
                                id="min_score"
                                name="min_unit_score_for_bonus" 
                                value="{{ \App\Support\KpiFormatHelper::toHumanInputDisplay($settings['min_unit_score_for_bonus'], '%') }}" 
                                required 
                                class="w-full min-h-[44px] rounded-md border border-border-default bg-surface-raised pl-3 pr-12 text-base sm:text-sm font-mono font-bold text-text-primary tabular-nums focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                            >
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted">%</span>
                        </div>
                        <p class="text-xs text-text-muted mt-1">Default 100%: seluruh 6 unit harus mencapai minimal skor ini agar bonus cair 100%.</p>
                    </div>

                    <!-- Ambang Batas Hampir Tercapai -->
                    <div>
                        <label for="th_almost" class="block text-xs font-semibold text-text-primary mb-1">
                            Batas Minimal Predikat "Baik" (%) <span class="text-danger">*</span>
                        </label>
                        <div class="relative">
                            <input 
                                type="text" 
                                inputmode="decimal"
                                id="th_almost"
                                name="threshold_almost_achieved" 
                                value="{{ \App\Support\KpiFormatHelper::toHumanInputDisplay($settings['threshold_almost_achieved'], '%') }}" 
                                required 
                                class="w-full min-h-[44px] rounded-md border border-border-default bg-surface-raised pl-3 pr-12 text-base sm:text-sm font-mono font-bold text-text-primary tabular-nums focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                            >
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted">%</span>
                        </div>
                        <p class="text-xs text-text-muted mt-1">Default 85%: skor 85% s/d 99,9% mendapat predikat "Baik".</p>
                    </div>

                    <!-- Ambang Batas Perlu Perhatian -->
                    <div>
                        <label for="th_needs" class="block text-xs font-semibold text-text-primary mb-1">
                            Batas Minimal Predikat "Cukup" (%) <span class="text-danger">*</span>
                        </label>
                        <div class="relative">
                            <input 
                                type="text" 
                                inputmode="decimal"
                                id="th_needs"
                                name="threshold_needs_attention" 
                                value="{{ \App\Support\KpiFormatHelper::toHumanInputDisplay($settings['threshold_needs_attention'], '%') }}" 
                                required 
                                class="w-full min-h-[44px] rounded-md border border-border-default bg-surface-raised pl-3 pr-12 text-base sm:text-sm font-mono font-bold text-text-primary tabular-nums focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                            >
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted">%</span>
                        </div>
                        <p class="text-xs text-text-muted mt-1">Default 70%: di bawah batas ini masuk kategori "Kurang".</p>
                    </div>
                </div>
            </div>

            <!-- Grup 2: Identitas Dokumen & Penandatangan Resmi -->
            <div class="space-y-4 pt-4 border-t border-border-default/60">
                <div class="pb-2 border-b border-border-default/50">
                    <h3 class="text-sm font-bold text-brand-primary uppercase tracking-wider">
                        B. Identitas Klinik & Penandatangan Lembar KPI
                    </h3>
                    <p class="text-xs text-text-secondary mt-0.5">
                        Digunakan pada kop surat, formulir lembar KPI, dan dokumen ekspor PDF.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Penandatangan Owner -->
                    <div>
                        <label for="owner_name" class="block text-xs font-semibold text-text-primary mb-1">
                            Nama Penandatangan Owner / Direktur <span class="text-danger">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="owner_name"
                            name="owner_real_name" 
                            value="{{ old('owner_real_name', $settings['owner_real_name']) }}" 
                            required 
                            placeholder="dr. Ummi Hani"
                            class="w-full h-9 rounded-lg border border-border-default bg-surface-raised px-3 text-xs sm:text-sm font-medium text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                            class="w-full min-h-[44px] rounded-lg border border-border-default bg-surface-raised px-3 text-base sm:text-sm font-medium text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                        >
                        <p class="text-xs text-text-muted mt-1">Tertulis pada kolom "Ditetapkan Oleh" di lembar penetapan.</p>
                    </div>

                    <!-- Kota Penerbitan -->
                    <div>
                        <label for="city_val" class="block text-xs font-semibold text-text-primary mb-1">
                            Kota Penerbitan Dokumen <span class="text-danger">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="city_val"
                            name="city" 
                            value="{{ old('city', $settings['city']) }}" 
                            required 
                            placeholder="Batam"
                            class="w-full h-9 rounded-lg border border-border-default bg-surface-raised px-3 text-xs sm:text-sm font-medium text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                            class="w-full min-h-[44px] rounded-lg border border-border-default bg-surface-raised px-3 text-base sm:text-sm font-medium text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                        >
                        <p class="text-xs text-text-muted mt-1">Dicantumkan pada titimangsa dokumen (mis. "Batam, 15 Oktober 2026").</p>
                    </div>

                    <!-- Merek Klinik -->
                    <div class="sm:col-span-2">
                        <label for="brand_val" class="block text-xs font-semibold text-text-primary mb-1">
                            Nama Merek / Header Lembar KPI <span class="text-danger">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="brand_val"
                            name="brand_name" 
                            value="{{ old('brand_name', $settings['brand_name']) }}" 
                            required 
                            placeholder="D'Aesthetic Clinic by dr. Eny"
                            class="w-full h-9 rounded-lg border border-border-default bg-surface-raised px-3 text-xs sm:text-sm font-medium text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                            class="w-full min-h-[44px] rounded-lg border border-border-default bg-surface-raised px-3 text-base sm:text-sm font-medium text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                        >
                        <p class="text-xs text-text-muted mt-1">Header lembar KPI tetap mencantumkan merek resmi klinik.</p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-3 border-t border-border-default/60">
                <button 
                    type="submit" 
                    class="inline-flex items-center gap-2 px-6 py-2.5 rounded-md bg-brand-primary hover:bg-brand-primary/90 text-white text-xs sm:text-sm font-semibold transition-colors min-h-[44px]"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Simpan Pengaturan KPI</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
