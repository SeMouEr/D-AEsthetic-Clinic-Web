@props([
    'slides' => null,
    'promotions' => [],
])

@php
    $clinicName = (string) \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");
    $defaultSlides = [
        [
            'badge' => 'Klinik Estetika Medis • Batam Centre',
            'title' => 'Healthy Skin,',
            'subtitle' => 'Confident You.',
            'description' => 'Perawatan kulit medis terstandarisasi yang dirancang khusus oleh dokter sesuai kebutuhan unik kulit Anda, memadukan keahlian klinis, teknologi higienis, dan suasana yang tenang.',
            'image_url' => asset('images/hero/slide-1.jpg'),
            'cta_text' => 'Reservasi Jadwal',
            'cta_link' => route('booking'),
            'secondary_cta_text' => 'Jelajahi Treatment',
            'secondary_cta_link' => route('treatments.index'),
            'promo_badge' => 'Konsultasi Bersama Dokter',
        ],
        [
            'badge' => 'Teknologi Perawatan Teruji & Steril',
            'title' => 'Kulit Lebih Sehat,',
            'subtitle' => 'Terawat Alami.',
            'description' => 'Perawatan kulit terukur dengan standar medis oleh dokter untuk merawat elastisitas alami, menjaga kesegaran wajah, dengan waktu pemulihan yang nyaman.',
            'image_url' => asset('images/hero/slide-2.jpg'),
            'cta_text' => 'Reservasi Jadwal',
            'cta_link' => route('booking'),
            'secondary_cta_text' => 'Lihat Promo & Penawaran',
            'secondary_cta_link' => route('events.index'),
            'promo_badge' => 'Promo Perawatan Pilihan',
        ],
        [
            'badge' => 'Pendekatan Personal & Aman',
            'title' => 'Perawatan Personal,',
            'subtitle' => 'Hasil Nyata Terpercaya.',
            'description' => 'Rangkaian tindakan medis yang disesuaikan secara teliti oleh dokter untuk menjaga kesehatan optimal dan kesegaran alami kulit Anda.',
            'image_url' => asset('images/hero/slide-3.jpg'),
            'cta_text' => 'Reservasi Jadwal',
            'cta_link' => route('booking'),
            'secondary_cta_text' => 'Konsultasi via WhatsApp',
            'secondary_cta_link' => \App\Support\WhatsAppHelper::generalInquiryUrl(),
            'promo_badge' => 'Program Poin Pasien',
        ],
    ];

    $slidesList = ($slides && count($slides) > 0) ? $slides : $defaultSlides;
    $totalCount = count($slidesList);
    $resolveAuthPanel = static function (?string $link): ?string {
        if (! $link) {
            return null;
        }

        $path = parse_url($link, PHP_URL_PATH) ?: '';
        $query = [];
        parse_str((string) parse_url($link, PHP_URL_QUERY), $query);
        $fragment = parse_url($link, PHP_URL_FRAGMENT);
        $panel = $query['modal'] ?? $fragment;

        if (in_array($panel, ['login', 'register'], true)) {
            return $panel;
        }

        return match ($path) {
            '/login' => 'login',
            '/register' => 'register',
            default => null,
        };
    };
@endphp

<section 
    id="home" 
    x-data="{
        activeSlide: 0,
        outgoingSlide: null,
        direction: 'next',
        total: {{ $totalCount }},
        timer: null,
        isTransitioning: false,
        touchStartX: 0,
        touchEndX: 0,
        init() {
            this.startTimer();
        },
        goToSlide(targetIndex, dir) {
            if (this.isTransitioning || targetIndex === this.activeSlide || this.total <= 1) return;
            this.isTransitioning = true;
            this.outgoingSlide = this.activeSlide;
            this.direction = dir || (targetIndex > this.activeSlide ? 'next' : 'prev');
            this.activeSlide = targetIndex;
            this.resetTimer();
            setTimeout(() => {
                this.outgoingSlide = null;
                this.isTransitioning = false;
            }, 650);
        },
        next() {
            if (this.isTransitioning || this.total <= 1) return;
            const nextIndex = (this.activeSlide + 1) % this.total;
            this.goToSlide(nextIndex, 'next');
        },
        prev() {
            if (this.isTransitioning || this.total <= 1) return;
            const prevIndex = (this.activeSlide - 1 + this.total) % this.total;
            this.goToSlide(prevIndex, 'prev');
        },
        goTo(i) {
            if (i === this.activeSlide) return;
            const dir = i > this.activeSlide ? 'next' : 'prev';
            this.goToSlide(i, dir);
        },
        startTimer() {
            if (this.total <= 1) return;
            if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }
            this.timer = setInterval(() => {
                if (!this.isTransitioning) {
                    this.next();
                }
            }, 6000);
        },
        resetTimer() {
            if (this.timer) {
                clearInterval(this.timer);
                this.startTimer();
            }
        },
        handleTouchStart(e) {
            this.touchStartX = e.changedTouches[0].clientX;
            this.touchStartY = e.changedTouches[0].clientY;
        },
        handleTouchEnd(e) {
            this.touchEndX = e.changedTouches[0].clientX;
            this.touchEndY = e.changedTouches[0].clientY;
            const diffX = this.touchStartX - this.touchEndX;
            const diffY = this.touchStartY - this.touchEndY;
            const threshold = 40;
            if (Math.abs(diffX) > threshold && Math.abs(diffX) > Math.abs(diffY)) {
                if (diffX > 0) {
                    this.next();
                } else {
                    this.prev();
                }
            }
        }
    }"
    @touchstart.passive="handleTouchStart($event)"
    @touchend.passive="handleTouchEnd($event)"
    class="public-hero relative w-full min-h-[580px] sm:min-h-[640px] lg:min-h-[700px] flex items-center overflow-hidden bg-surface-inverse select-none scroll-mt-20 touch-pan-y"
>
    <!-- Slides: Full-Bleed Background + Content Unified with Left/Right Directional Slide Animations -->
    @foreach($slidesList as $index => $slide)
        @php
            $imageUrl = is_object($slide) ? $slide->image_url : ($slide['image_url'] ?? asset('images/hero/slide-1.jpg'));
            $slideTitle = is_object($slide) ? $slide->title : ($slide['title'] ?? 'D\'AEsthetic Clinic');
            $badge = is_object($slide) ? $slide->badge : ($slide['badge'] ?? 'Modern Medical Beauty Clinic');
            $title = is_object($slide) ? $slide->title : ($slide['title'] ?? 'Healthy Skin,');
            $subtitle = is_object($slide) ? $slide->subtitle : ($slide['subtitle'] ?? 'Confident You.');
            $description = is_object($slide) ? $slide->description : ($slide['description'] ?? '');
            $ctaText = is_object($slide) ? ($slide->cta_text ?: 'Reservasi Jadwal') : ($slide['cta_text'] ?? 'Reservasi Jadwal');
            $ctaLink = is_object($slide) ? ($slide->cta_link ?: route('booking')) : ($slide['cta_link'] ?? route('booking'));
            $secondaryText = is_object($slide) ? $slide->secondary_cta_text : ($slide['secondary_cta_text'] ?? null);
            $secondaryLink = is_object($slide) ? $slide->secondary_cta_link : ($slide['secondary_cta_link'] ?? null);
            $promoBadge = is_object($slide) ? $slide->promo_badge : ($slide['promo_badge'] ?? null);
            $ctaAuthPanel = $resolveAuthPanel($ctaLink);
            $secondaryAuthPanel = $resolveAuthPanel($secondaryLink);
        @endphp

        <div 
            x-show="activeSlide === {{ $index }} || outgoingSlide === {{ $index }}"
            :class="{
                'translate-x-0 z-10': activeSlide === {{ $index }} && outgoingSlide === null,
                'hero-slide-in-right z-20': activeSlide === {{ $index }} && outgoingSlide !== null && direction === 'next',
                'hero-slide-in-left z-20': activeSlide === {{ $index }} && outgoingSlide !== null && direction === 'prev',
                'hero-slide-out-left z-10': outgoingSlide === {{ $index }} && direction === 'next',
                'hero-slide-out-right z-10': outgoingSlide === {{ $index }} && direction === 'prev'
            }"
            style="{{ $index === 0 ? '' : 'display: none;' }}"
            class="absolute inset-0 w-full h-full flex items-center will-change-transform"
            x-cloak
        >
            <!-- Background Image with Seamless Luxury Atmospheric Lighting (No harsh circular orbs) -->
            <div class="absolute inset-0 w-full h-full pointer-events-none overflow-hidden">
                <img 
                    src="{{ $imageUrl }}" 
                    alt="{{ $slideTitle }}" 
                    class="w-full h-full object-cover object-center" 
                    loading="{{ $index === 0 ? 'eager' : 'lazy' }}"
                    decoding="async"
                    @if($index === 0) fetchpriority="high" @endif
                    onerror="this.onerror=null;this.src='{{ asset('images/placeholder/hero-slide.jpg') }}';"
                />

                <!-- Atmospheric Scrim (Deep Navy Scrim: High-contrast text backdrop on left, elegant subtle tone on right) -->
                <div class="absolute inset-0 bg-gradient-to-r from-surface-inverse via-surface-inverse/85 to-surface-inverse/45 sm:from-surface-inverse sm:from-20% sm:via-surface-inverse/80 sm:via-48% sm:to-surface-inverse/25 pointer-events-none"></div>
            </div>

            <!-- Foreground Content Container -->
            <div class="relative z-20 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-5 sm:pt-8 lg:pt-10 pb-14 sm:pb-16 lg:pb-16" data-surface="dark">
                <div class="max-w-2xl lg:max-w-3xl space-y-3.5 sm:space-y-4 lg:space-y-5 text-left">
                    
                    {{-- Top Badge & Promo Chip (Guide §17.2 Poin 4: Solid Background) --}}
                    <div class="flex flex-wrap items-center gap-2">
                        @if($badge)
                            <span class="inline-flex items-center gap-1.5 px-3 sm:px-4 py-1 sm:py-1.5 rounded-md text-xs font-semibold bg-surface-inverse text-on-dark border border-border-on-dark shadow-none">
                                <x-ui.icon name="sparkles" size="xs" class="text-accent" />
                                <span>{{ $badge }}</span>
                            </span>
                        @endif

                        @if($promoBadge)
                            <span class="inline-flex items-center gap-1.5 px-3 sm:px-3.5 py-1 sm:py-1.5 rounded-md text-xs font-bold bg-surface-inverse text-accent border border-border-on-dark shadow-none">
                                <x-ui.icon name="tag" size="xs" />
                                <span>{{ $promoBadge }}</span>
                            </span>
                        @endif
                    </div>

                    {{-- Main Headline --}}
                    <h1 class="font-display text-3xl sm:text-5xl lg:text-7xl font-bold text-on-dark tracking-tight leading-[1.12] sm:leading-[1.08] drop-shadow-overlay">
                        {{ $title }} <br />
                        @if($subtitle)
                            <span class="italic font-normal text-accent">
                                {{ $subtitle }}
                            </span>
                        @endif
                    </h1>

                    {{-- Description (Guide §17.1: High Contrast on Dark, No Typo) --}}
                    @if($description)
                        <p class="text-xs sm:text-base lg:text-lg text-on-dark-secondary leading-relaxed max-w-xl sm:max-w-2xl font-normal drop-shadow-none line-clamp-3 sm:line-clamp-none">
                            {{ $description }}
                        </p>
                    @endif

                    {{-- Call-to-Action Buttons --}}
                    <div class="pt-1 sm:pt-2 flex flex-col min-[480px]:flex-row items-start min-[480px]:items-center gap-2.5 sm:gap-4">
                        @if($ctaText)
                            <a 
                                href="{{ $ctaAuthPanel ? '#' : $ctaLink }}"
                                @if($ctaAuthPanel)
                                    @click.prevent="$dispatch('open-auth-modal', { panel: '{{ $ctaAuthPanel }}' })"
                                @endif
                                class="inline-flex min-h-11 w-auto items-center justify-center gap-2 rounded-md bg-accent px-4 py-2 text-xs sm:min-h-[44px] sm:px-7 sm:py-3.5 sm:text-sm font-bold text-brand-primary transition-colors duration-fast hover:bg-accent-hover cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent touch-manipulation text-center"
                            >
                                <span>{{ $ctaText }}</span>
                                <x-ui.icon name="arrow-right" size="sm" />
                            </a>
                        @endif

                        @if($secondaryText)
                            <a 
                                href="{{ $secondaryAuthPanel ? '#' : $secondaryLink }}"
                                @if($secondaryAuthPanel)
                                    @click.prevent="$dispatch('open-auth-modal', { panel: '{{ $secondaryAuthPanel }}' })"
                                @endif
                                class="inline-flex min-h-11 w-auto items-center justify-center gap-2 rounded-md border border-border-on-dark bg-surface-inverse px-4 py-2 text-xs sm:min-h-[44px] sm:px-7 sm:py-3.5 sm:text-sm font-semibold text-on-dark transition-colors duration-fast hover:bg-surface-raised/15 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent touch-manipulation text-center"
                            >
                                <span>{{ $secondaryText }}</span>
                            </a>
                        @endif
                    </div>

                    {{-- Trust Points Badges below CTA (Guide §17.2 Poin 4: Solid Background & Accessible Contrast) --}}
                    @php
                        $trustBadges = is_object($slide)
                            ? ($slide->trust_badges ?: [])
                            : ($slide['trust_badges'] ?? []);

                        if (empty($trustBadges)) {
                            $trustBadges = [
                                ['text' => 'Dokter Berpengalaman'],
                                ['text' => 'Formula Teruji Klinis'],
                                ['text' => 'Ruang Steril & Nyaman'],
                            ];
                        }

                        $badgeIcons = ['shield-check', 'sparkles', 'award', 'heart', 'check'];
                    @endphp
                    @if(count($trustBadges) > 0)
                        <div class="pt-2.5 sm:pt-3 mt-2.5 sm:mt-3.5 border-t border-border-on-dark/40 flex flex-wrap items-center gap-2">
                            @foreach($trustBadges as $tb)
                                <div class="inline-flex items-center gap-1.5 rounded-md bg-surface-inverse border border-border-on-dark px-3 py-1 text-xs font-medium text-on-dark-secondary">
                                    <span class="text-accent font-bold">•</span>
                                    <span>{{ $tb['text'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endforeach

    <!-- Left & Right Arrow Navigation Controls (Guide §17.2 Poin 4: Solid Background) -->
    <div class="hidden xl:flex absolute inset-y-0 inset-x-6 lg:inset-x-8 items-center justify-between pointer-events-none z-30">
        <button 
            type="button" 
            @click.prevent="prev()" 
            class="pointer-events-auto h-11 w-11 rounded-md bg-surface-inverse hover:bg-surface-raised text-on-dark hover:text-brand-primary border border-border-on-dark flex items-center justify-center transition-colors duration-fast cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent shadow-overlay"
            aria-label="Slide Sebelumnya"
        >
            <x-ui.icon name="chevron-left" size="sm" />
        </button>

        <button 
            type="button" 
            @click.prevent="next()" 
            class="pointer-events-auto h-11 w-11 rounded-md bg-surface-inverse hover:bg-surface-raised text-on-dark hover:text-brand-primary border border-border-on-dark flex items-center justify-center transition-colors duration-fast cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent shadow-overlay"
            aria-label="Slide Selanjutnya"
        >
            <x-ui.icon name="chevron-right" size="sm" />
        </button>
    </div>

    <!-- Bottom Slider Indicators & Slide Counter -->
    <div class="absolute bottom-4 sm:bottom-5 inset-x-0 z-30 flex items-center justify-between max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pointer-events-none">
        <!-- Pagination Dots -->
        <div class="flex items-center gap-3 pointer-events-auto">
            <div class="flex items-center gap-1">
                @for($i = 0; $i < $totalCount; $i++)
                    <button 
                        type="button"
                        @click="goTo({{ $i }})"
                        class="h-8 w-8 flex items-center justify-center cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent rounded-full transition group"
                        aria-label="Ke Slide {{ $i + 1 }}"
                    >
                        <span 
                            :class="activeSlide === {{ $i }} 
                                ? 'w-3 h-3 bg-accent ring-2 ring-accent/40 shadow-none' 
                                : 'w-2.5 h-2.5 bg-border-on-dark/70 group-hover:bg-on-dark-secondary'"
                            class="block rounded-full transition-all duration-fast"
                        ></span>
                    </button>
                @endfor
            </div>
        </div>

        <!-- Slide Number Counter -->
        <div class="flex items-center gap-2 pointer-events-auto">
            <div class="rounded-md bg-surface-inverse px-3 py-1.5 text-xs font-mono font-bold text-on-dark border border-border-on-dark tabular-nums">
                <span class="text-accent" x-text="String(activeSlide + 1).padStart(2, '0')"></span>
                <span class="text-on-dark-tertiary mx-0.5">/</span>
                <span class="text-on-dark-secondary">{{ str_pad($totalCount, 2, '0', STR_PAD_LEFT) }}</span>
            </div>
        </div>
    </div>
</section>
