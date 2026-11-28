@props(['items' => null])

@php
    $clinicName = (string) \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");
    $defaultGallery = [
        ['src' => asset('storage/gallery/6S5aUYzqCCpMYdJZ8JHumWrnZ3DyWTJkkXoRUyiv.webp'), 'alt' => 'Ruang perawatan utama', 'label' => 'Ruang Perawatan Utama', 'category' => 'Fasilitas Klinik', 'body' => 'Ruang perawatan privat dan berstandar higienis medis tinggi untuk memastikan setiap sesi perawatan berlangsung tenang.'],
        ['src' => asset('storage/gallery/Wcbzg5dNyieT6qDGZXRn9iCV24J4oK24HtvFCgSf.webp'), 'alt' => 'Ruang konsultasi dokter', 'label' => 'Ruang Konsultasi Medis', 'category' => 'Fasilitas Klinik', 'body' => "Ruang konsultasi privat untuk diagnosis mendalam dan penentuan rencana perawatan komprehensif bersama tim dokter {$clinicName}."],
        ['src' => asset('storage/gallery/X5h5e46771NZGGFGJ11qEgGVRd4sSIeUWf4qBDkT.webp'), 'alt' => 'Lobby klinik', 'label' => 'Lobi & Meja Admin', 'category' => 'Fasilitas Klinik', 'body' => 'Area penyambutan bernuansa hangat dengan pelayanan ramah admin klinik untuk kenyamanan kunjungan Anda.'],
        ['src' => asset('storage/gallery/XIC4FRNhVNXosgO7PayGLVq7fTCbAba8xjDtryKn.webp'), 'alt' => 'Peralatan treatment steril', 'label' => 'Peralatan Medis Modern', 'category' => 'Fasilitas Klinik', 'body' => 'Didukung teknologi dermatologi teruji dan protokol sterilisasi ketat untuk keamanan dan hasil optimal.'],
        ['src' => asset('storage/gallery/hzl1bjPoxeIWdsBGQOeXxxwLGh2v7b4t8xiVdTvW.webp'), 'alt' => 'Ruang perawatan estetika', 'label' => 'Ruang Tindakan Estetika', 'category' => 'Fasilitas Klinik', 'body' => 'Fasilitas perawatan estetika yang bersih, rapi, dan memprioritaskan kenyamanan pasien.'],
    ];
    $gallery = (!empty($items) && count($items) > 0) ? $items : $defaultGallery;
@endphp

<section data-lazy-section id="gallery" class="py-14 sm:py-16 lg:py-20 bg-surface-raised border-b border-border-subtle scroll-mt-20" 
    x-data="{ 
        active: 0, 
        total: {{ count($gallery) }}, 
        galleryData: @js($gallery),
        lightboxOpen: false,
        lightboxIndex: 0,
        timer: null, 
        touchStartX: 0,
        touchEndX: 0,
        next() { 
            if (this.total <= 1) return;
            this.active = (this.active + 1) % this.total; 
            this.scrollToThumb();
            this.play(); 
        }, 
        prev() { 
            if (this.total <= 1) return;
            this.active = (this.active - 1 + this.total) % this.total; 
            this.scrollToThumb();
            this.play(); 
        }, 
        select(i) { 
            this.active = i; 
            this.scrollToThumb();
            this.play(); 
        }, 
        openLightbox(i) {
            this.lightboxIndex = i;
            this.lightboxOpen = true;
            this.pause();
            document.body.classList.add('overflow-hidden');
        },
        closeLightbox() {
            this.lightboxOpen = false;
            document.body.classList.remove('overflow-hidden');
            this.play();
        },
        lightboxNext() {
            this.lightboxIndex = (this.lightboxIndex + 1) % this.total;
        },
        lightboxPrev() {
            this.lightboxIndex = (this.lightboxIndex - 1 + this.total) % this.total;
        },
        get lightboxItem() {
            return this.galleryData[this.lightboxIndex] || {};
        },
        scrollToThumb() {
            this.$nextTick(() => {
                const container = this.$refs.thumbContainer;
                const el = container?.children[this.active];
                if (el && container) {
                    const offset = el.offsetLeft - (container.clientWidth / 2) + (el.clientWidth / 2);
                    container.scrollTo({ left: offset, behavior: 'smooth' });
                }
            });
        },
        handleTouchStart(e) {
            this.touchStartX = e.changedTouches[0].screenX;
        },
        handleTouchEnd(e) {
            this.touchEndX = e.changedTouches[0].screenX;
            if (this.touchStartX - this.touchEndX > 45) this.next();
            if (this.touchEndX - this.touchStartX > 45) this.prev();
        },
        play() { 
            if (this.total <= 1) return;
            if (window.matchMedia('(max-width: 1023px)').matches) return;
            this.pause(); 
            this.timer = setInterval(() => { 
                this.next(); 
            }, 4500); 
        }, 
        pause() { 
            if (this.timer) { 
                clearInterval(this.timer); 
                this.timer = null; 
            } 
        } 
    }" 
    x-init="play()" 
    @mouseenter="pause()" 
    @mouseleave="play()"
    @keydown.escape.window="lightboxOpen && closeLightbox()"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {{-- Section Heading --}}
        <div class="text-center max-w-3xl mx-auto mb-10 sm:mb-12">
            <div class="inline-flex items-center gap-2 rounded-sm border border-border-default bg-accent-subtle/80 px-3.5 py-1 text-xs font-semibold text-brand-primary mb-3 shadow-none">
                <x-ui.icon name="sparkles" size="xs" class="text-brand-accent" />
                <span>Dokumentasi Nyata & Ruang Medis</span>
            </div>
            <h2 class="font-display text-3xl sm:text-4xl lg:text-5xl font-bold text-text-primary tracking-tight">
                Galeri & Hasil Perawatan Kami
            </h2>
            <p class="mt-3 text-sm sm:text-base text-text-secondary leading-relaxed">
                Eksplorasi bukti nyata transformasi kulit pasien kami serta fasilitas ruang perawatan berstandar medis steril di D'AEsthetic Clinic.
            </p>
        </div>

        {{-- Split Showcase Card --}}
        <div class="max-w-6xl mx-auto rounded-lg bg-surface-raised border border-border-default shadow-none overflow-hidden">
            <div class="grid grid-cols-1 lg:grid-cols-12 items-stretch min-h-[460px]">
                
                {{-- LEFT: Smooth Sliding Track Carousel --}}
                <div 
                    class="lg:col-span-7 relative aspect-[4/3] sm:aspect-[16/10] lg:aspect-auto lg:min-h-[500px] bg-surface-inverse overflow-hidden"
                    @touchstart="handleTouchStart($event)"
                    @touchend="handleTouchEnd($event)"
                >
                    {{-- Sliding Flex Track --}}
                    <div 
                        class="flex h-full w-full transition-transform duration-700 ease-[cubic-bezier(0.25,1,0.5,1)] will-change-transform" 
                        :style="`transform: translate3d(-${active * 100}%, 0, 0)`"
                    >
                        @foreach ($gallery as $index => $item)
                            <div class="relative w-full h-full shrink-0 flex items-center justify-center overflow-hidden">
                                {{-- Soft Ambient Glow --}}
                                <img 
                                    src="{{ $item['src'] }}" 
                                    alt="" 
                                    aria-hidden="true" 
                                    class="absolute inset-0 h-full w-full object-cover filter blur-2xl opacity-35 scale-110 pointer-events-none select-none"
                                 loading="lazy" decoding="async">
                                <div class="absolute inset-0 bg-surface-inverse pointer-events-none"></div>

                                {{-- Main Photo: Crisp, Proportional, and Seamless --}}
                                <img 
                                    src="{{ $item['src'] }}" 
                                    alt="{{ $item['alt'] }}" 
                                    class="relative z-10 w-full h-full object-cover sm:object-contain cursor-zoom-in" 
                                    @click="openLightbox({{ $index }})"
                                    loading="{{ $index === 0 ? 'eager' : 'lazy' }}" 
                                    onerror="this.onerror=null;this.src='{{ asset('images/placeholder/gallery.jpg') }}';"
                                 decoding="async">

                                {{-- Floating Category Badge --}}
                                <div class="absolute top-4 left-4 z-20">
                                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-sm text-xs font-semibold bg-surface-raised text-brand-primary shadow-none border border-border-default">
                                        <span class="h-1.5 w-1.5 rounded-full bg-accent"></span>
                                        {{ $item['category'] ?? 'Dokumentasi' }}
                                    </span>
                                </div>

                                {{-- Subtle Bottom Gradient for Mobile readability --}}
                                <div class="absolute inset-x-0 bottom-0 h-24 bg-surface-inverse lg:hidden pointer-events-none z-10"></div>
                                <div class="absolute bottom-4 left-4 right-4 z-20 lg:hidden text-on-dark pointer-events-none">
                                    <p class="font-display font-bold text-base sm:text-lg drop-shadow-none">{{ $item['label'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Navigation Arrows overlaid cleanly on photo (Harmonized with Deep Navy theme) --}}
                    @if(count($gallery) > 1)
                        <div class="absolute inset-x-3 sm:inset-x-4 top-1/2 z-30 flex -translate-y-1/2 items-center justify-between pointer-events-none">
                            <button 
                                type="button" 
                                @click="prev()" 
                                class="pointer-events-auto h-10 w-10 sm:h-11 sm:w-11 rounded-lg bg-surface-inverse/85 hover:bg-surface-inverse text-on-dark hover:text-accent border border-border-on-dark/70 hover:border-accent flex items-center justify-center transition-colors duration-fast cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent shadow-overlay" 
                                aria-label="Foto sebelumnya"
                            >
                                <x-ui.icon name="chevron-left" size="sm" />
                            </button>
                            <button 
                                type="button" 
                                @click="next()" 
                                class="pointer-events-auto h-10 w-10 sm:h-11 sm:w-11 rounded-lg bg-surface-inverse/85 hover:bg-surface-inverse text-on-dark hover:text-accent border border-border-on-dark/70 hover:border-accent flex items-center justify-center transition-colors duration-fast cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent shadow-overlay" 
                                aria-label="Foto berikutnya"
                            >
                                <x-ui.icon name="chevron-right" size="sm" />
                            </button>
                        </div>
                    @endif
                </div>

                {{-- RIGHT: Clean Information, Natural Thumbnails & Actions --}}
                <div 
                    data-surface="dark"
                    class="lg:col-span-5 flex flex-col justify-between p-5 sm:p-8 lg:p-10 bg-surface-inverse border-t lg:border-t-0 lg:border-l border-border-on-dark/40 space-y-5 sm:space-y-6"
                >
                    {{-- Top Content --}}
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-sm text-xs font-semibold bg-surface-inverse border border-border-on-dark text-on-dark shadow-none">
                                <span class="w-1.5 h-1.5 rounded-full bg-accent animate-pulse"></span>
                                <span>Dokumentasi Resmi</span>
                            </span>
                            <span class="font-mono text-xs font-bold tracking-wide text-on-dark-secondary bg-surface-inverse px-3 py-1.5 rounded-sm border border-border-on-dark">
                                <span x-text="String(active + 1).padStart(2, '0')"></span> / {{ str_pad(count($gallery), 2, '0', STR_PAD_LEFT) }}
                            </span>
                        </div>

                        {{-- Dynamic Title & Description for Active Item with Smooth Slide --}}
                        <div class="relative min-h-[132px] sm:min-h-[100px]">
                            @foreach ($gallery as $index => $item)
                                <div 
                                    x-show="active === {{ $index }}" 
                                    x-transition:enter="transition-all ease-out duration-500"
                                    x-transition:enter-start="opacity-0 translate-x-4"
                                    x-transition:enter-end="opacity-100 translate-x-0"
                                    x-transition:leave="transition-all ease-in duration-250 absolute inset-0"
                                    x-transition:leave-start="opacity-100 translate-x-0"
                                    x-transition:leave-end="opacity-0 -translate-x-4"
                                    class="space-y-2.5" 
                                    @if($index !== 0) x-cloak @endif
                                >
                                    <h3 class="font-display text-2xl sm:text-4xl font-bold text-on-dark leading-tight tracking-tight">
                                        {{ $item['label'] }}
                                    </h3>
                                    <p class="text-sm text-on-dark-secondary leading-relaxed">
                                        {{ $item['body'] ?: 'Hasil tindakan medis dan fasilitas perawatan kulit terstandar higienis tinggi bersama dokter profesional ' . $clinicName . '.' }}
                                    </p>
                                </div>
                            @endforeach
                        </div>

                        {{-- Clinic Trust Badges with Natural Rounded-lg --}}
                        <div class="pt-4 border-t border-border-on-dark/30 grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                            <div class="flex items-center gap-2.5 p-2.5 rounded-lg bg-surface-inverse border border-border-on-dark shadow-none">
                                <x-ui.icon name="check" size="xs" class="text-accent shrink-0" />
                                <span class="font-medium text-on-dark">Standar Medis & Higienis</span>
                            </div>
                            <div class="flex items-center gap-2.5 p-2.5 rounded-lg bg-surface-inverse border border-border-on-dark shadow-none">
                                <x-ui.icon name="check" size="xs" class="text-accent shrink-0" />
                                <span class="font-medium text-on-dark">Ditangani Dokter Bersertifikat Resmi</span>
                            </div>
                        </div>
                    </div>

                    {{-- Bottom Controls: Natural Rectangular Thumbnails & Action Buttons --}}
                    <div class="space-y-4 sm:space-y-5 pt-4 sm:pt-5 border-t border-border-on-dark/30">
                        {{-- Thumbnails Row: Clean Rectangular 4:3 Previews --}}
                        @if(count($gallery) > 1)
                            <div>
                                <span class="text-xs font-semibold tracking-wide text-on-dark-secondary block mb-3">JELAJAHI GALERI</span>
                                <div x-ref="thumbContainer" class="flex gap-2.5 overflow-x-auto pb-1 scrollbar-none scroll-smooth" aria-label="Pilih foto galeri">
                                    @foreach ($gallery as $index => $item)
                                        <button 
                                            type="button" 
                                            @click="select({{ $index }})" 
                                            :aria-current="active === {{ $index }} ? 'true' : 'false'" 
                                            class="relative w-[72px] h-12 sm:w-20 sm:h-14 shrink-0 rounded-lg overflow-hidden border-2 transition-colors duration-fast focus:outline-none cursor-pointer bg-surface-inverse focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2" 
                                            :class="active === {{ $index }} ? 'border-accent shadow-none opacity-100 ring-2 ring-accent/40' : 'border-border-on-dark/60 opacity-60 shadow-none hover:opacity-100 hover:border-border-on-dark'" 
                                            title="{{ $item['label'] }}"
                                        >
                                            <img 
                                                src="{{ $item['src'] }}" 
                                                alt="" 
                                                class="h-full w-full object-cover" 
                                                loading="lazy" 
                                                onerror="this.onerror=null;this.src='{{ asset('images/placeholder/gallery.jpg') }}';"
                                             decoding="async">
                                            <span class="absolute inset-x-0 bottom-0 h-1 bg-accent transition-opacity" :class="active === {{ $index }} ? 'opacity-100' : 'opacity-0'"></span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Action Buttons --}}
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 sm:gap-3">
                            <x-ui.button variant="accent" size="md" href="{{ route('booking') }}" class="flex-1 justify-center rounded-lg">
                                Reservasi Jadwal
                            </x-ui.button>
                            <x-ui.button variant="secondary-inverse" size="md" href="{{ route('gallery.index') }}" iconRight="arrow-right" class="flex-1 justify-center rounded-lg">
                                Buka Semua Galeri
                            </x-ui.button>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- Fullscreen photo preview --}}
    <div
        x-show="lightboxOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-[70] flex items-center justify-center bg-surface-inverse/95 p-4 sm:p-8"
        role="dialog"
        aria-modal="true"
        aria-label="Pratinjau foto galeri"
        @click.self="closeLightbox()"
    >
        <button
            type="button"
            @click="closeLightbox()"
            class="absolute right-4 top-4 inline-flex h-11 w-11 items-center justify-center rounded-full border border-white/20 bg-surface-raised/10 text-white transition hover:bg-surface-raised/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-accent"
            aria-label="Tutup pratinjau foto"
        >
            <x-ui.icon name="x" size="sm" />
        </button>

        <button
            type="button"
            @click="lightboxPrev()"
            class="absolute left-3 sm:left-6 inline-flex h-11 w-11 items-center justify-center rounded-lg border border-border-on-dark/70 bg-surface-inverse/85 text-on-dark hover:text-accent hover:border-accent shadow-overlay transition-colors duration-fast hover:bg-surface-inverse focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent"
            aria-label="Foto sebelumnya"
        >
            <x-ui.icon name="chevron-left" size="sm" />
        </button>

        <div class="flex max-h-full max-w-5xl flex-col items-center gap-3 text-center" @click.stop>
            <img
                :src="lightboxItem.src"
                :alt="lightboxItem.alt || lightboxItem.label || 'Foto galeri'"
                class="max-h-[75vh] w-auto max-w-full rounded-lg object-contain shadow-overlay"
             decoding="async">
            <div class="max-w-xl text-white">
                <p class="font-display text-lg font-bold sm:text-xl" x-text="lightboxItem.label || ''"></p>
                <p class="mt-1 text-xs leading-relaxed text-white/70 sm:text-sm" x-text="lightboxItem.body || ''"></p>
            </div>
        </div>

        <button
            type="button"
            @click="lightboxNext()"
            class="absolute right-3 sm:right-6 inline-flex h-11 w-11 items-center justify-center rounded-lg border border-border-on-dark/70 bg-surface-inverse/85 text-on-dark hover:text-accent hover:border-accent shadow-overlay transition-colors duration-fast hover:bg-surface-inverse focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent"
            aria-label="Foto berikutnya"
        >
            <x-ui.icon name="chevron-right" size="sm" />
        </button>
    </div>
</section>
