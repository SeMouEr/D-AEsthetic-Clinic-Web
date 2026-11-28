{{-- Panduan Penggunaan Modul KPI — Sistem Panduan Kontekstual 3 Tab --}}
{{-- Dirancang khusus untuk memfasilitasi pemahaman dr. Ummi Hani & seluruh staf --}}

<div x-data="{ activeTab: 'contextual' }" class="space-y-4">

    {{-- Pintasan ke Halaman Panduan Lengkap & Latihan Praktik --}}
    <a
        href="{{ route('kpi.panduan') }}"
        class="flex items-center justify-between gap-2 px-3.5 py-2.5 min-h-[44px] rounded-md border border-brand-primary/30 bg-brand-primary/5 hover:bg-brand-primary/10 text-xs font-bold text-brand-primary transition-colors"
    >
        <span>Buka Halaman Panduan Lengkap &amp; Latihan Praktik</span>
        <span aria-hidden="true">→</span>
    </a>

    {{-- Bilah Navigasi 3 Tab --}}
    <div class="flex items-center gap-1 p-1 rounded-lg bg-surface-muted border border-border-subtle shrink-0">
        <button
            type="button"
            @click="activeTab = 'contextual'"
            class="flex-1 py-1.5 px-2 rounded-md text-xs font-semibold transition-all cursor-pointer text-center inline-flex items-center justify-center gap-1.5"
            :class="activeTab === 'contextual' ? 'bg-surface-raised text-brand-primary shadow-none' : 'text-text-secondary hover:text-text-primary'"
            id="tab-btn-contextual"
        >
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            <span>Halaman Ini</span>
        </button>

        <button
            type="button"
            @click="activeTab = 'all'"
            class="flex-1 py-1.5 px-2 rounded-md text-xs font-semibold transition-all cursor-pointer text-center inline-flex items-center justify-center gap-1.5"
            :class="activeTab === 'all' ? 'bg-surface-raised text-brand-primary shadow-none' : 'text-text-secondary hover:text-text-primary'"
            id="tab-btn-all"
        >
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
            </svg>
            <span>Semua Halaman</span>
        </button>

        <button
            type="button"
            @click="activeTab = 'fundamentals'"
            class="flex-1 py-1.5 px-2 rounded-md text-xs font-semibold transition-all cursor-pointer text-center inline-flex items-center justify-center gap-1.5"
            :class="activeTab === 'fundamentals' ? 'bg-surface-raised text-brand-primary shadow-none' : 'text-text-secondary hover:text-text-primary'"
            id="tab-btn-fundamentals"
        >
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
            </svg>
            <span>Konsep Dasar</span>
        </button>
    </div>

    {{-- Konten Tab 1: Panduan Halaman Ini (Kontekstual Otomatis) --}}
    <div x-show="activeTab === 'contextual'" x-cloak>
        @include('components.kpi.guide.tab-contextual')
    </div>

    {{-- Konten Tab 2: Peta Alur & Seluruh Halaman (Dapat dipilih) --}}
    <div x-show="activeTab === 'all'" x-cloak>
        @include('components.kpi.guide.tab-all-pages')
    </div>

    {{-- Konten Tab 3: Konsep Dasar, Rumus & FAQ Pemula --}}
    <div x-show="activeTab === 'fundamentals'" x-cloak>
        @include('components.kpi.guide.tab-fundamentals')
    </div>

</div>
