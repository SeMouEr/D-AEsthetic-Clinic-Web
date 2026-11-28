@extends('components.layouts.public')

@section('title', "Katalog Produk Skincare Medis – " . \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny"))

@section('content')
@php
    $doctorName = \App\Models\Setting::get('doctor_in_charge', 'dr. Ummi Hani');
    $clinicName = $clinicContact['name'] ?? \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");
    $whatsappNumber = \App\Support\WhatsAppHelper::clinicWhatsApp();
    $templateOrder = \App\Models\Setting::get('wa_template_order_product', \App\Support\WhatsAppHelper::defaultTemplates()['wa_template_order_product']);
@endphp

<div x-data="{
    activeCategory: 'Semua',
    searchQuery: '',
    sortBy: 'default',
    products: @js($products),
    whatsappBase: '{{ $whatsappNumber }}',
    whatsappBaseUrl: 'https://wa.me/{{ $whatsappNumber }}',
    clinicName: '{{ addslashes($clinicName) }}',
    templateOrder: '{{ addslashes($templateOrder) }}',
    getCategories(item) {
        if (!item || !item.category) return [];
        if (Array.isArray(item.category)) return item.category;
        return String(item.category).split(',').map(c => c.trim()).filter(c => c.length > 0);
    },
    getDisplayCategory(item) {
        const cats = this.getCategories(item);
        if (cats.length === 0) return { main: 'Skincare', moreCount: 0 };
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
    get filteredProducts() {
        return this.products.filter(item => {
            const cats = this.getCategories(item);
            const matchesCategory = this.activeCategory === 'Semua' || cats.includes(this.activeCategory) || item.category === this.activeCategory;
            const matchesSearch = !this.searchQuery || 
                (item.name && item.name.toLowerCase().includes(this.searchQuery.toLowerCase())) || 
                (item.description && item.description.toLowerCase().includes(this.searchQuery.toLowerCase())) ||
                (item.category && item.category.toLowerCase().includes(this.searchQuery.toLowerCase()));
            return matchesCategory && matchesSearch;
        }).sort((a, b) => {
            if (this.sortBy === 'price-low') return a.price - b.price;
            if (this.sortBy === 'price-high') return b.price - a.price;
            return 0;
        });
    },
    getOrderUrl(item) {
        const sizeText = item.size ? ' (' + item.size + ')' : '';
        const priceFmt = 'Rp ' + new Intl.NumberFormat('id-ID').format(item.price);
        let text = this.templateOrder
            .replace(/\{nama_klinik\}/g, this.clinicName)
            .replace(/\{nama_produk\}/g, item.name)
            .replace(/\{ukuran_produk\}/g, sizeText)
            .replace(/\{harga_produk\}/g, priceFmt);
        return this.whatsappBaseUrl + '?text=' + encodeURIComponent(text);
    }
}" class="min-h-screen bg-surface pb-20">

    {{-- Page Header (Editorial) --}}
    <section class="border-b border-border-subtle bg-surface-raised py-10 sm:py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-public.breadcrumb :items="[['label' => 'Produk Skincare']]" />
            <div class="mt-4 max-w-3xl space-y-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block">Formulasi Dermatologis & Teruji Klinis</span>
                <h1 class="font-display text-3xl sm:text-4xl lg:text-5xl font-bold text-brand-primary tracking-tight">
                    Skincare Pilihan Medis
                </h1>
                <p class="text-xs sm:text-sm text-text-secondary leading-relaxed max-w-2xl font-sans">
                    Rangkaian produk perawatan kulit dengan formula aktif teruji klinis, direkomendasikan langsung oleh {{ $doctorName }} untuk menjaga kesehatan dan nutrisi kulit Anda.
                </p>
            </div>
        </div>
    </section>

    {{-- Filter & Search Toolbar (Sticky) --}}
    <section class="sticky top-16 sm:top-20 z-30 border-b border-border-default bg-surface-raised/95 py-3 shadow-none">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                {{-- Search Bar --}}
                <div class="relative flex-1 max-w-md">
                    <x-ui.icon name="search" size="xs" class="absolute left-3.5 top-3.5 sm:top-2.5 text-text-tertiary pointer-events-none" />
                    <input 
                        type="search" 
                        x-model="searchQuery"
                        placeholder="Cari produk skincare..." 
                        class="w-full rounded-md border border-border-control bg-surface py-2.5 sm:py-2 pl-9 pr-4 min-h-[44px] sm:min-h-0 text-base sm:text-xs text-text-primary placeholder:text-text-tertiary focus:border-border-strong focus:outline-none focus:ring-1 focus:ring-focus transition-colors"
                    />
                </div>

                {{-- Category & Sort Dropdowns --}}
                <div class="flex items-center gap-2">
                    {{-- Category Dropdown Filter --}}
                    <select 
                        x-model="activeCategory"
                        class="flex-1 sm:flex-initial rounded-md border border-border-control bg-surface py-2.5 sm:py-2 pl-3 pr-8 min-h-[44px] sm:min-h-0 text-base sm:text-xs font-medium text-text-primary focus:border-border-strong focus:outline-none cursor-pointer"
                    >
                        <option value="Semua">Semua Kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category }}">{{ $category }}</option>
                        @endforeach
                    </select>

                    {{-- Sort Dropdown --}}
                    <select 
                        x-model="sortBy"
                        class="flex-1 sm:flex-initial rounded-md border border-border-control bg-surface py-2.5 sm:py-2 pl-3 pr-8 min-h-[44px] sm:min-h-0 text-base sm:text-xs font-medium text-text-primary focus:border-border-strong focus:outline-none cursor-pointer"
                    >
                        <option value="default">Urutkan: Rekomendasi</option>
                        <option value="price-low">Harga: Terendah</option>
                        <option value="price-high">Harga: Tertinggi</option>
                    </select>
                </div>
            </div>
        </div>
    </section>

    {{-- Product Catalog Grid --}}
    <main class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 pt-8 sm:pt-10">
        {{-- Results Counter --}}
        <div class="flex items-center justify-between text-xs text-text-secondary mb-6">
            <p>Menampilkan <span class="font-bold text-text-primary tabular-nums" x-text="filteredProducts.length"></span> produk perawatan</p>
            <span class="inline-flex items-center gap-1.5 text-text-primary font-medium">
                <x-ui.icon name="check" size="xs" class="text-text-primary" />
                Produk Asli & Bergaransi Klinik
            </span>
        </div>

        {{-- Products Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-5">
            <template x-for="item in filteredProducts" :key="item.slug">
                <article class="group flex flex-col justify-between overflow-hidden rounded-lg border border-border-default bg-surface-raised shadow-none transition-all hover:border-brand-primary">
                    {{-- Thumbnail Header (1:1 Ratio, Product Packshot) --}}
                    <a :href="'{{ url('/products') }}/' + item.slug" class="relative block aspect-square w-full overflow-hidden bg-surface-raised border-b border-border-subtle" :aria-label="'Lihat detail ' + item.name">
                        <img 
                            :src="item.image || '{{ asset('images/placeholder/product.jpg') }}'" 
                            :alt="item.name" 
                            class="h-full w-full object-cover"
                            loading="lazy"
                            onerror="this.onerror=null;this.src='{{ asset('images/placeholder/product.jpg') }}';" decoding="async" />
                        
                        {{-- Top Floating Overlay (Category Pill with +N more & Promo) --}}
                        <div class="absolute top-2 left-2 flex items-center gap-1 flex-wrap max-w-[85%]">
                            <span 
                                class="rounded-sm bg-brand-primary/85 px-2 py-0.5 text-xs font-semibold text-white truncate shadow-none max-w-[130px] sm:max-w-[160px]"
                                x-text="getDisplayCategory(item).main"
                            ></span>

                            {{-- Custom Designed Popover Tooltip for +N More --}}
                            <div 
                                x-show="getDisplayCategory(item).moreCount > 0"
                                class="relative group/more inline-flex items-center"
                                @click.prevent.stop
                            >
                                <span 
                                    class="inline-flex items-center rounded-sm bg-brand-primary/80 hover:bg-brand-primary px-1.5 py-0.5 text-xs font-semibold text-white shadow-none cursor-pointer transition-colors"
                                    x-text="'+' + getDisplayCategory(item).moreCount"
                                ></span>

                                {{-- Popover Card with Medical Identity Design --}}
                                <div class="pointer-events-none absolute left-0 top-full mt-1.5 z-30 hidden group-hover/more:flex flex-col gap-1.5 rounded-md bg-surface-inverse/95 p-2.5 text-white shadow-overlay border border-border-on-dark min-w-[150px] max-w-[210px] text-left">
                                    <div class="flex items-center justify-between border-b border-white/15 pb-1">
                                        <span class="text-xs font-bold text-accent uppercase tracking-wider">Kategori Skincare</span>
                                        <span class="text-xs text-white/60 font-mono tabular-nums" x-text="getCategories(item).length + ' Kategori'"></span>
                                    </div>
                                    <div class="flex flex-col gap-1 pt-0.5">
                                        <template x-for="cat in getCategories(item)" :key="cat">
                                            <div class="flex items-center gap-1.5 text-xs">
                                                <span class="h-1.5 w-1.5 shrink-0 rounded-full" :class="cat === getDisplayCategory(item).main ? 'bg-accent ring-2 ring-accent/30' : 'bg-white/40'"></span>
                                                <span class="truncate" :class="cat === getDisplayCategory(item).main ? 'font-semibold text-white' : 'font-normal text-white/80'" x-text="cat"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <span 
                                x-show="item.price_original && item.price_original > item.price" 
                                class="rounded-sm bg-brand-accent px-2 py-0.5 text-xs font-bold text-brand-primary shadow-none"
                            >
                                Promo
                            </span>
                        </div>

                        {{-- Bottom Floating Overlay (Size/Stock & Loyalty Points) --}}
                        <div class="absolute bottom-2 left-2 right-2 flex items-center justify-between text-white text-xs">
                            <span class="flex items-center gap-1 rounded-sm bg-surface-inverse/85 px-2 py-0.5 font-medium">
                                <x-ui.icon name="package" size="xs" />
                                <span x-text="item.size || (item.stock > 0 ? 'Ready' : 'Habis')"></span>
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
                            <a :href="'{{ url('/products') }}/' + item.slug" class="block group">
                                <h3 class="text-sm font-bold text-text-primary leading-snug line-clamp-2 group-hover:text-brand-secondary transition-colors" x-text="item.name"></h3>
                            </a>
                            <p class="text-xs text-text-secondary leading-relaxed line-clamp-2" x-text="item.description || 'Formula perawatan medis teruji klinis rekomendasi klinik.'"></p>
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
                                    :href="'{{ url('/products') }}/' + item.slug" 
                                    class="flex-1 min-h-[44px] flex items-center justify-center rounded-md border border-border-control bg-transparent text-center text-sm font-medium text-text-primary hover:bg-surface-muted transition-colors touch-manipulation cursor-pointer"
                                >
                                    Detail
                                </a>
                                <a 
                                    :href="getOrderUrl(item)"
                                    target="_blank"
                                    rel="noopener"
                                    class="flex-1 min-h-[44px] flex items-center justify-center gap-1 rounded-md bg-brand-primary text-center text-sm font-medium text-text-inverse hover:bg-brand-primary-hover transition-colors touch-manipulation cursor-pointer"
                                >
                                    <x-ui.icon name="whatsapp" size="xs" />
                                    <span>Pesan via WA</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </article>
            </template>
        </div>

        {{-- Empty State (D-GRID) --}}
        <div x-show="filteredProducts.length === 0" class="text-center py-16 bg-surface-raised rounded-lg border border-border-default mt-6" style="display: none;">
            <x-ui.icon name="package" size="xl" class="mx-auto text-text-muted mb-3" />
            <h3 class="text-base font-bold text-text-primary font-sans">Produk Tidak Ditemukan</h3>
            <p class="text-xs text-text-muted mt-1 max-w-sm mx-auto font-sans">Tidak ada produk yang cocok dengan kata kunci pencarian atau kategori yang Anda pilih.</p>
            <button 
                type="button" 
                @click="activeCategory = 'Semua'; searchQuery = ''" 
                class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 rounded-md text-xs font-semibold bg-brand-primary text-white hover:bg-brand-primary transition"
            >
                Reset Filter
            </button>
        </div>

        {{-- Consultation Editorial Banner --}}
        <section class="mt-14 rounded-lg bg-surface-raised border border-border-default p-6 sm:p-8 flex flex-col md:flex-row items-center justify-between gap-6">
            <div class="space-y-1.5 text-center md:text-left">
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary">Panduan Skincare Personal</span>
                <h3 class="font-sans text-lg sm:text-xl font-bold text-text-primary">Butuh Rekomendasi Skincare dari Dokter?</h3>
                <p class="text-xs sm:text-sm text-text-secondary max-w-xl font-sans">
                    Konsultasikan masalah kulit Anda dengan {{ $doctorName }} dan tim medis untuk mendapatkan rangkaian produk yang tepat sasaran.
                </p>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <x-ui.button 
                    variant="whatsapp" 
                    size="md" 
                    href="{{ \App\Support\WhatsAppHelper::generalInquiryUrl() }}" 
                    target="_blank" 
                    rel="noopener"
                    iconLeft="whatsapp"
                    class="font-semibold text-xs sm:text-sm py-2.5 px-5"
                >
                    Konsultasi via WhatsApp
                </x-ui.button>
            </div>
        </section>
    </main>
</div>
@endsection
