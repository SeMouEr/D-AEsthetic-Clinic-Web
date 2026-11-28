@extends('components.layouts.public')

@section('title', "Galeri Fasilitas & Dokumentasi Medis – " . \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny"))

@section('content')
@php
    $clinicName = \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");
    $doctorName = \App\Models\Setting::get('clinic_doctor', 'dr. Eny');
    $generalWaUrl = \App\Support\WhatsAppHelper::generalInquiryUrl();
    $placeholderImg = asset('images/placeholder/gallery.jpg');
@endphp

<div x-data="{
    activeCategory: 'Semua',
    items: @js($galleryItems),
    categories: @js($categories),
    placeholderUrl: '{{ $placeholderImg }}',
    lightbox: {
        open: false,
        index: 0,
        url: '',
        title: '',
        category: '',
        body: ''
    },
    get filteredItems() {
        if (this.activeCategory === 'Semua') return this.items;
        return this.items.filter(i => i.category === this.activeCategory);
    },
    getDisplayImageUrl(url) {
        if (!url) return this.placeholderUrl;
        if (url.startsWith('http://') || url.startsWith('https://') || url.startsWith('data:')) {
            return url;
        }
        if (url.startsWith('/storage/')) {
            return url;
        }
        if (url.startsWith('storage/')) {
            return '/' + url;
        }
        return '/storage/' + url.replace(/^\/+/, '');
    },
    openLightbox(item) {
        const idx = this.filteredItems.findIndex(i => (i.id && i.id === item.id) || i.title === item.title);
        this.lightbox = {
            open: true,
            index: idx >= 0 ? idx : 0,
            url: this.getDisplayImageUrl(item.image_url),
            title: item.title,
            category: item.category || 'Dokumentasi',
            body: item.body || ''
        };
        document.body.classList.add('overflow-hidden');
    },
    closeLightbox() {
        this.lightbox.open = false;
        document.body.classList.remove('overflow-hidden');
    },
    nextLightbox() {
        if (!this.filteredItems.length) return;
        const nextIdx = (this.lightbox.index + 1) % this.filteredItems.length;
        const nextItem = this.filteredItems[nextIdx];
        this.lightbox.index = nextIdx;
        this.lightbox.url = this.getDisplayImageUrl(nextItem.image_url);
        this.lightbox.title = nextItem.title;
        this.lightbox.category = nextItem.category || 'Dokumentasi';
        this.lightbox.body = nextItem.body || '';
    },
    prevLightbox() {
        if (!this.filteredItems.length) return;
        const prevIdx = (this.lightbox.index - 1 + this.filteredItems.length) % this.filteredItems.length;
        const prevItem = this.filteredItems[prevIdx];
        this.lightbox.index = prevIdx;
        this.lightbox.url = this.getDisplayImageUrl(prevItem.image_url);
        this.lightbox.title = prevItem.title;
        this.lightbox.category = prevItem.category || 'Dokumentasi';
        this.lightbox.body = prevItem.body || '';
    }
}" 
@keydown.escape.window="closeLightbox()"
@keydown.arrow-right.window="lightbox.open && nextLightbox()"
@keydown.arrow-left.window="lightbox.open && prevLightbox()"
class="min-h-screen bg-surface pb-20">

    {{-- Page Header (Editorial) --}}
    <section class="border-b border-border-subtle bg-surface-raised py-10 sm:py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-public.breadcrumb :items="[['label' => 'Galeri Dokumentasi']]" />
            <div class="mt-4 max-w-3xl space-y-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block">Dokumentasi Medis & Fasilitas</span>
                <h1 class="font-display text-3xl sm:text-4xl lg:text-5xl font-bold text-brand-primary tracking-tight">
                    Galeri Hasil & Fasilitas Klinik
                </h1>
                <p class="text-xs sm:text-sm text-text-secondary leading-relaxed max-w-2xl font-sans">
                    Dokumentasi suasana ruang perawatan privat, higienis, serta peralatan medis terstandarisasi di {{ $clinicName }}.
                </p>
            </div>
        </div>
    </section>

    {{-- Category Filters Toolbar --}}
    <section class="sticky top-16 sm:top-20 z-30 border-b border-border-default bg-surface-raised/95 py-3 shadow-none">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 flex items-center justify-start gap-2 overflow-x-auto scrollbar-none touch-pan-x">
            <template x-for="cat in categories" :key="cat">
                <button 
                    type="button" 
                    @click="activeCategory = cat"
                    :class="activeCategory === cat ? 'bg-brand-primary text-white font-semibold border-brand-primary' : 'bg-surface text-text-secondary border-border-default hover:bg-surface-muted'"
                    class="whitespace-nowrap rounded-md px-4 py-2 min-h-[44px] sm:min-h-[38px] border flex items-center justify-center text-sm sm:text-xs font-medium transition-colors cursor-pointer touch-manipulation"
                    x-text="cat"
                ></button>
            </template>
        </div>
    </section>

    {{-- Gallery Grid (Harmonized 4:3 Landscape to Match Admin Cropper & Homepage Showcase) --}}
    <main class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 pt-8 sm:pt-12">
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-6">
            <template x-for="item in filteredItems" :key="item.id || item.title">
                <article 
                    role="button"
                    tabindex="0"
                    @click="openLightbox(item)" 
                    @keydown.enter="openLightbox(item)"
                    class="group flex flex-col justify-between overflow-hidden rounded-lg border border-border-default bg-surface-raised cursor-pointer focus:outline-none focus:ring-2 focus:ring-focus hover:border-brand-primary/50 transition-colors shadow-none"
                >
                    {{-- 4:3 Pure Aspect Container (Matches 800x600 px Cropper and Dual Before-After Comparison) --}}
                    <div class="relative aspect-4/3 w-full bg-surface-muted overflow-hidden">
                        <img 
                            :src="getDisplayImageUrl(item.image_url)" 
                            :alt="item.title" 
                            class="w-full h-full object-cover"
                            loading="lazy"
                            :onerror="`this.onerror=null;this.src='${placeholderUrl}';`" decoding="async" />
                        <div class="absolute top-2.5 left-2.5">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-sm text-xs font-semibold bg-brand-primary/90 text-white tracking-wide shadow-none" x-text="item.category"></span>
                        </div>
                    </div>
                    <div class="p-3.5 sm:p-4 space-y-1">
                        <h3 class="font-sans text-xs sm:text-sm font-semibold text-text-primary line-clamp-1 group-hover:text-brand-secondary transition-colors" x-text="item.title"></h3>
                        <p class="text-xs text-text-muted line-clamp-2 leading-relaxed font-sans" x-text="item.body || 'Dokumentasi resmi klinik.'"></p>
                    </div>
                </article>
            </template>
        </div>

        {{-- Empty State --}}
        <div x-show="filteredItems.length === 0" class="text-center py-16 bg-surface-raised rounded-lg border border-border-default mt-6" style="display: none;">
            <x-ui.icon name="image" size="xl" class="mx-auto text-text-muted mb-3" />
            <h3 class="text-base font-bold text-text-primary font-sans">Galeri Sedang Diperbarui</h3>
            <p class="text-xs text-text-muted mt-1 max-w-sm mx-auto font-sans">Belum ada foto untuk kategori ini. Anda dapat melihat pilihan layanan kami di katalog treatment.</p>
            <div class="mt-4">
                <x-ui.button variant="secondary" size="sm" href="{{ route('treatments.index') }}">
                    Lihat Treatment &rarr;
                </x-ui.button>
            </div>
        </div>

        {{-- Consultation Box --}}
        <section class="mt-14 rounded-lg bg-surface-raised border border-border-default p-6 sm:p-8 flex flex-col md:flex-row items-center justify-between gap-6">
            <div class="space-y-1.5 text-center md:text-left">
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary">Konsultasi Eksklusif</span>
                <h3 class="font-sans text-lg sm:text-xl font-bold text-text-primary">Ingin Konsultasi Langsung dengan Dokter?</h3>
                <p class="text-xs sm:text-sm text-text-secondary max-w-xl font-sans">
                    Jadwalkan sesi konsultasi bersama {{ $doctorName }} untuk mendapatkan diagnosis kulit yang akurat dan perencanaan perawatan yang terarah.
                </p>
            </div>
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 shrink-0 w-full md:w-auto">
                <x-ui.button 
                    variant="accent" 
                    size="md" 
                    href="{{ route('booking') }}" 
                    class="w-full sm:w-auto min-h-[44px] font-bold text-text-primary bg-brand-accent hover:bg-brand-accent px-5 py-2.5 text-sm touch-manipulation cursor-pointer"
                >
                    Reservasi Jadwal
                </x-ui.button>
                <x-ui.button 
                    variant="whatsapp" 
                    size="md" 
                    href="{{ $generalWaUrl }}" 
                    target="_blank" 
                    rel="noopener" 
                    iconLeft="whatsapp" 
                    class="w-full sm:w-auto min-h-[44px] font-semibold px-4 py-2.5 text-sm touch-manipulation cursor-pointer"
                >
                    Tanya via WA
                </x-ui.button>
            </div>
        </section>
    </main>

    {{-- Accessible Lightbox Modal (Harmonized with Deep Navy Aesthetic & Slide Controls) --}}
    <div 
        x-show="lightbox.open" 
        x-cloak 
        x-transition.opacity.duration.200ms
        class="fixed inset-0 z-[70] flex items-center justify-center bg-surface-inverse/95 p-3 sm:p-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="lightbox-title"
        @click.self="closeLightbox()"
    >
        {{-- Close Button (Top Right) --}}
        <button 
            type="button" 
            @click="closeLightbox()" 
            class="absolute top-4 right-4 z-20 inline-flex h-11 w-11 items-center justify-center rounded-full border border-white/20 bg-surface-raised/10 text-white transition hover:bg-surface-raised/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-accent cursor-pointer touch-manipulation"
            aria-label="Tutup pratinjau foto"
        >
            <x-ui.icon name="x" size="sm" />
        </button>

        {{-- Previous Button --}}
        <template x-if="filteredItems.length > 1">
            <button 
                type="button" 
                @click="prevLightbox()" 
                class="absolute left-3 sm:left-6 z-20 inline-flex h-11 w-11 items-center justify-center rounded-lg border border-border-on-dark/70 bg-surface-inverse/85 text-on-dark hover:text-accent hover:border-accent shadow-overlay transition-colors duration-fast hover:bg-surface-inverse focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent cursor-pointer touch-manipulation"
                aria-label="Foto sebelumnya"
            >
                <x-ui.icon name="chevron-left" size="sm" />
            </button>
        </template>

        {{-- Main Lightbox Container --}}
        <div class="relative max-w-4xl w-full max-h-[92dvh] flex flex-col items-center justify-center text-center p-2 sm:p-4 select-none" @click.stop>
            {{-- Top Info Chip: Category & Counter --}}
            <div class="flex items-center gap-2 mb-3">
                <span class="inline-flex items-center px-2.5 py-1 rounded-sm text-xs font-semibold bg-surface-inverse border border-border-on-dark text-on-dark" x-text="lightbox.category"></span>
                <template x-if="filteredItems.length > 1">
                    <span class="font-mono text-xs font-semibold text-on-dark-secondary bg-surface-inverse px-2.5 py-1 rounded-sm border border-border-on-dark">
                        <span x-text="String(lightbox.index + 1).padStart(2, '0')"></span> / <span x-text="String(filteredItems.length).padStart(2, '0')"></span>
                    </span>
                </template>
            </div>

            {{-- Crisp, Pure Proportional Image (4:3 / Natural Aspect without Gray Box Bars) --}}
            <div class="relative w-full flex items-center justify-center overflow-hidden rounded-lg border border-border-on-dark/40 bg-surface-inverse shadow-overlay">
                <img 
                    :src="lightbox.url" 
                    :alt="lightbox.title" 
                    class="max-h-[62vh] sm:max-h-[68vh] w-auto max-w-full object-contain" decoding="async" />
            </div>

            {{-- Bottom Caption & Actions Bar --}}
            <div class="mt-4 max-w-2xl w-full text-center space-y-2 text-white">
                <h3 id="lightbox-title" class="font-display text-lg sm:text-xl font-bold tracking-tight" x-text="lightbox.title"></h3>
                <p class="text-xs sm:text-sm text-white/75 leading-relaxed font-sans" x-text="lightbox.body || 'Dokumentasi fasilitas & layanan resmi klinik.'"></p>

                <div class="pt-2 flex items-center justify-center gap-3">
                    <button 
                        type="button" 
                        @click="closeLightbox()"
                        class="min-h-[40px] px-4 py-2 text-xs font-semibold rounded-md border border-border-on-dark bg-surface-inverse text-on-dark hover:bg-surface-inverse/80 transition cursor-pointer touch-manipulation"
                    >
                        Tutup
                    </button>
                    <a 
                        href="{{ route('booking') }}"
                        class="min-h-[40px] px-5 py-2 text-xs font-bold rounded-md bg-accent text-brand-primary border border-accent hover:bg-accent/90 transition cursor-pointer inline-flex items-center gap-1.5 touch-manipulation"
                    >
                        <span>Reservasi Jadwal</span>
                        <x-ui.icon name="arrow-right" size="xs" />
                    </a>
                </div>
            </div>
        </div>

        {{-- Next Button --}}
        <template x-if="filteredItems.length > 1">
            <button 
                type="button" 
                @click="nextLightbox()" 
                class="absolute right-3 sm:right-6 z-20 inline-flex h-11 w-11 items-center justify-center rounded-lg border border-border-on-dark/70 bg-surface-inverse/85 text-on-dark hover:text-accent hover:border-accent shadow-overlay transition-colors duration-fast hover:bg-surface-inverse focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent cursor-pointer touch-manipulation"
                aria-label="Foto berikutnya"
            >
                <x-ui.icon name="chevron-right" size="sm" />
            </button>
        </template>
    </div>
</div>
@endsection
