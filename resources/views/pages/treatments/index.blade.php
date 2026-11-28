@extends('components.layouts.public')

@section('title', "Katalog Treatment – " . ($clinicContact['name'] ?? "D'AEsthetic Clinic by dr. Eny"))

@php
    $clinicName = $clinicContact['name'] ?? (string) \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");
    $waConsultUrl = \App\Support\WhatsAppHelper::generalInquiryUrl();
@endphp

@section('content')
<div x-data="{
    activeCategory: 'Semua',
    searchQuery: '',
    sortBy: 'default',
    treatments: @js($treatments),
    getCategories(item) {
        if (!item) return [];
        if (Array.isArray(item.categories) && item.categories.length > 0) return item.categories;
        if (Array.isArray(item.category)) return item.category;
        if (typeof item.category === 'string') {
            return item.category.split(',').map(c => c.trim()).filter(c => c.length > 0);
        }
        return [];
    },
    getDisplayCategory(item) {
        const cats = this.getCategories(item);
        if (cats.length === 0) return { main: 'Treatment', moreCount: 0 };
        if (this.activeCategory !== 'Semua' && cats.includes(this.activeCategory)) {
            return {
                main: this.activeCategory,
                moreCount: cats.length - 1
            };
        }
        return {
            main: cats[0],
            moreCount: cats.length - 1
        };
    },
    get filteredTreatments() {
        return this.treatments.filter(item => {
            const cats = this.getCategories(item);
            const matchesCategory = this.activeCategory === 'Semua' || 
                cats.includes(this.activeCategory) || 
                item.category === this.activeCategory;
            const matchesSearch = !this.searchQuery || 
                item.name.toLowerCase().includes(this.searchQuery.toLowerCase()) || 
                (item.short_description && item.short_description.toLowerCase().includes(this.searchQuery.toLowerCase())) ||
                (item.category && item.category.toLowerCase().includes(this.searchQuery.toLowerCase()));
            return matchesCategory && matchesSearch;
        }).sort((a, b) => {
            if (this.sortBy === 'price-low') return a.price - b.price;
            if (this.sortBy === 'price-high') return b.price - a.price;
            if (this.sortBy === 'duration') return parseInt(a.duration || 0) - parseInt(b.duration || 0);
            return 0;
        });
    }
}" class="min-h-screen bg-surface pb-20">

    {{-- Page Header (Editorial) --}}
    <section class="border-b border-border-subtle bg-surface-raised py-10 sm:py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-public.breadcrumb :items="[['label' => 'Katalog Treatment']]" />
            <div class="mt-4 max-w-3xl space-y-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block">Layanan Medis & Estetika</span>
                <h1 class="font-display text-3xl sm:text-4xl lg:text-5xl font-bold text-brand-primary tracking-tight">
                    Katalog Perawatan Medis & Estetika
                </h1>
                <p class="text-xs sm:text-sm text-text-secondary leading-relaxed max-w-2xl">
                    Setiap tindakan dirancang spesifik sesuai evaluasi dokter dengan standar sterilisasi dan keamanan klinis optimal.
                </p>
            </div>
        </div>
    </section>

    {{-- Filter Toolbar (Sticky) --}}
    <section class="sticky top-16 sm:top-20 z-30 border-b border-border-default bg-surface-raised/95 py-3">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                {{-- Search Bar --}}
                <div class="relative flex-1 max-w-md">
                    <x-ui.icon name="search" size="xs" class="absolute left-3.5 top-3.5 sm:top-2.5 text-text-tertiary pointer-events-none" />
                    <input 
                        type="search" 
                        x-model="searchQuery"
                        placeholder="Cari perawatan medis..." 
                        class="w-full rounded-md border border-border-control bg-surface py-2.5 sm:py-2 pl-9 pr-3 min-h-[44px] sm:min-h-0 text-base sm:text-xs text-text-primary placeholder:text-text-tertiary focus:border-border-strong focus:outline-none focus:ring-1 focus:ring-focus transition-colors"
                    />
                </div>

                {{-- Category Filter & Sorting --}}
                <div class="flex items-center gap-2">
                    <select 
                        x-model="activeCategory"
                        class="flex-1 sm:flex-initial rounded-md border border-border-control bg-surface py-2.5 sm:py-2 pl-3 pr-8 min-h-[44px] sm:min-h-0 text-base sm:text-xs font-medium text-text-primary focus:border-border-strong focus:outline-none cursor-pointer"
                    >
                        <option value="Semua">Semua Kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category }}">{{ $category }}</option>
                        @endforeach
                    </select>

                    <select 
                        x-model="sortBy"
                        class="flex-1 sm:flex-initial rounded-md border border-border-control bg-surface py-2.5 sm:py-2 pl-3 pr-8 min-h-[44px] sm:min-h-0 text-base sm:text-xs font-medium text-text-primary focus:border-border-strong focus:outline-none cursor-pointer"
                    >
                        <option value="default">Urutkan Rekomendasi</option>
                        <option value="price-low">Harga: Rendah ke Tinggi</option>
                        <option value="price-high">Harga: Tinggi ke Rendah</option>
                        <option value="duration">Durasi Tercepat</option>
                    </select>
                </div>
            </div>
        </div>
    </section>

    {{-- Treatment Grid --}}
    <main class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 mt-8">
        <div class="flex items-center justify-between mb-4">
            <p class="text-xs text-text-secondary">
                Menampilkan <span class="font-bold text-text-primary" x-text="filteredTreatments.length"></span> pilihan perawatan
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-5">
            <template x-for="item in filteredTreatments" :key="item.slug">
                <article class="group flex flex-col justify-between overflow-hidden rounded-lg border border-border-default bg-surface-raised shadow-none transition-all hover:border-brand-primary">
                    {{-- Thumbnail Header (1:1 Ratio) --}}
                    <a :href="'/treatments/' + item.slug" class="relative block aspect-square w-full overflow-hidden bg-surface-raised border-b border-border-subtle" :aria-label="'Lihat detail ' + item.name">
                        <img 
                            :src="(item.images && item.images.length > 0) ? item.images[0] : (item.image || '/images/placeholder/treatment.jpg')" 
                            :alt="item.name" 
                            class="h-full w-full object-cover"
                            loading="lazy"
                            decoding="async"
                        />
                        
                        <div class="absolute top-2 left-2 flex items-center gap-1 flex-wrap max-w-[85%]">
                            <span 
                                class="rounded-sm bg-brand-primary/85 px-2 py-0.5 text-xs font-semibold text-white truncate shadow-none max-w-[130px] sm:max-w-[160px]"
                                x-text="getDisplayCategory(item).main"
                            ></span>
                            <span 
                                x-show="getDisplayCategory(item).moreCount > 0"
                                class="rounded-sm bg-brand-primary/70 px-1.5 py-0.5 text-xs font-semibold text-white shadow-none"
                                x-text="'+' + getDisplayCategory(item).moreCount"
                                :title="getCategories(item).join(', ')"
                            ></span>
                            <span x-show="item.promo_price && item.price_original && item.promo_price < item.price_original" class="rounded-sm bg-brand-accent px-2 py-0.5 text-xs font-bold text-brand-primary shadow-none">
                                Promo
                            </span>
                        </div>

                        <div class="absolute bottom-2 left-2 right-2 flex items-center justify-between text-white text-xs">
                            <span class="flex items-center gap-1 rounded-sm bg-surface-inverse/85 px-2 py-0.5 font-medium">
                                <x-ui.icon name="clock" size="xs" />
                                <span x-text="item.duration"></span>
                            </span>
                            <span 
                                x-show="item.points > 0" 
                                class="rounded-sm bg-surface-raised text-brand-primary px-1.5 py-0.5 font-mono font-bold shadow-none flex items-center gap-1"
                                :title="'Poin reward: ' + item.points + ' Poin. Hingga ' + Math.round(item.points * {{ $goldMultiplier }}) + ' Poin untuk Member Gold (1 Poin = Rp {{ number_format($pointExchangeRate ?? 1000, 0, ',', '.') }})'"
                            >
                                <span x-text="'+' + item.points + ' Poin'"></span>
                                @if($goldMultiplier > 1.0)
                                    <span class="text-xs font-sans font-semibold text-brand-secondary hidden sm:inline">
                                        (Hingga {{ rtrim(rtrim(number_format((float) $goldMultiplier, 1, '.', ''), '0'), '.') }}x)
                                    </span>
                                @endif
                            </span>
                        </div>
                    </a>

                    {{-- Body Content --}}
                    <div class="flex flex-1 flex-col justify-between p-4 space-y-3">
                        <div class="space-y-1">
                            <a :href="'/treatments/' + item.slug" class="block group">
                                <h3 class="text-sm font-bold text-text-primary leading-snug line-clamp-2 group-hover:text-brand-secondary transition-colors" x-text="item.name"></h3>
                            </a>
                            <p class="text-xs text-text-secondary leading-relaxed line-clamp-2" x-text="item.short_description || item.description || 'Perawatan medis teruji klinis rekomendasi dr. Eny.'"></p>
                        </div>

                        {{-- Pricing & Action --}}
                        <div class="pt-3 border-t border-border-subtle flex flex-col gap-2.5">
                            <div class="flex items-baseline justify-between gap-2 flex-wrap">
                                <div class="flex items-baseline gap-2 flex-wrap">
                                    <span class="text-sm font-bold font-mono text-brand-primary tabular-nums" x-text="'Rp ' + Number(item.price).toLocaleString('id-ID')"></span>
                                    <span x-show="item.price_original && item.price_original > item.price" class="text-xs font-mono text-text-tertiary line-through tabular-nums" x-text="'Rp ' + Number(item.price_original).toLocaleString('id-ID')"></span>
                                </div>
                                <span x-show="item.points > 0" class="text-xs font-mono text-text-tertiary" :title="'Dapatkan ' + item.points + ' poin (setara potongan Rp ' + (item.points * {{ $pointExchangeRate ?? 1000 }}).toLocaleString('id-ID') + ')'">
                                    <span class="text-status-success font-semibold" x-text="'+' + item.points + ' Poin'"></span>
                                </span>
                            </div>

                            <div class="flex items-center gap-2">
                                <a 
                                    :href="'/treatments/' + item.slug" 
                                    class="flex-1 min-h-[44px] flex items-center justify-center rounded-md border border-border-control bg-transparent text-center text-sm font-medium text-text-primary hover:bg-surface-muted transition-colors touch-manipulation"
                                >
                                    Detail
                                </a>
                                <a 
                                    :href="'/booking?treatment=' + item.slug" 
                                    class="flex-1 min-h-[44px] flex items-center justify-center rounded-md bg-brand-primary text-center text-sm font-medium text-text-inverse hover:bg-brand-primary-hover transition-colors touch-manipulation"
                                >
                                    Reservasi
                                </a>
                            </div>
                        </div>
                    </div>
                </article>
            </template>
        </div>

        {{-- Empty State (D-GRID) --}}
        <div x-show="filteredTreatments.length === 0" x-cloak class="mt-12 text-center py-12 rounded-lg border border-border-default bg-surface-raised p-8 space-y-3">
            <x-ui.icon name="search" size="md" class="mx-auto text-text-tertiary" />
            <h3 class="text-sm sm:text-base font-semibold text-text-primary">Tidak ada perawatan yang cocok</h3>
            <p class="text-xs text-text-secondary max-w-sm mx-auto">
                Coba ubah kata kunci pencarian atau pilih kategori perawatan lain pada filter di atas.
            </p>
            <x-ui.button 
                variant="secondary" 
                size="sm"
                @click="activeCategory = 'Semua'; searchQuery = '';" 
            >
                Reset Filter
            </x-ui.button>
        </div>
    </main>

    {{-- Closing CTA (Editorial Box) --}}
    <section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 mt-16">
        <div class="rounded-lg bg-surface-inverse p-8 sm:p-10 text-on-dark flex flex-col md:flex-row md:items-center justify-between gap-6 border border-border-on-dark" data-surface="dark">
            <div class="max-w-xl space-y-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-accent block">Konsultasi Medis</span>
                <h2 class="font-sans text-xl sm:text-2xl font-bold leading-tight text-on-dark">Butuh Rekomendasi Tindakan yang Tepat?</h2>
                <p class="text-xs sm:text-sm text-on-dark-secondary leading-relaxed">
                    Diskusikan kondisi kulit Anda dengan tim medis untuk mendapatkan panduan perawatan yang terarah dan aman.
                </p>
            </div>
            <div class="shrink-0 flex flex-wrap gap-2.5">
                <x-ui.button variant="accent" size="md" href="{{ route('booking') }}">
                    Reservasi Jadwal
                </x-ui.button>
                <x-ui.button variant="secondary-inverse" size="md" :href="$waConsultUrl" target="_blank" rel="noopener noreferrer" iconLeft="whatsapp">
                    Tanya via WhatsApp
                </x-ui.button>
            </div>
        </div>
    </section>
</div>
@endsection
