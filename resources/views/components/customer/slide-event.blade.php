@props([
    'slides' => collect(),
    'autoplay' => true,
    'interval' => 5000,
    'class' => '',
])

@php
    $slidesCollection = collect($slides)->values();
    $slideCount = $slidesCollection->count();
@endphp

@if($slideCount > 0)
<div 
    x-data="{
        currentSlide: 0,
        total: {{ $slideCount }},
        autoplay: {{ $autoplay ? 'true' : 'false' }},
        intervalTime: {{ $interval }},
        timer: null,
        isPaused: false,
        touchStartX: 0,
        touchEndX: 0,
        touchStartY: 0,
        touchEndY: 0,
        init() {
            if (this.autoplay && this.total > 1) {
                this.startTimer();
            }
        },
        startTimer() {
            if (this.total <= 1) return;
            this.stopTimer();
            this.timer = setInterval(() => {
                if (!this.isPaused) {
                    this.next();
                }
            }, this.intervalTime);
        },
        stopTimer() {
            if (this.timer) {
                clearInterval(this.timer);
                this.timer = null;
            }
        },
        resetTimer() {
            this.stopTimer();
            if (this.autoplay && this.total > 1) {
                this.startTimer();
            }
        },
        next() {
            if (this.total <= 1) return;
            this.currentSlide = (this.currentSlide + 1) % this.total;
            this.resetTimer();
        },
        prev() {
            if (this.total <= 1) return;
            this.currentSlide = (this.currentSlide - 1 + this.total) % this.total;
            this.resetTimer();
        },
        goTo(index) {
            if (this.total <= 1 || index === this.currentSlide) return;
            this.currentSlide = index;
            this.resetTimer();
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
            const threshold = 35;
            if (Math.abs(diffX) > threshold && Math.abs(diffX) > Math.abs(diffY)) {
                if (diffX > 0) {
                    this.next();
                } else {
                    this.prev();
                }
            }
        }
    }"
    @mouseenter="isPaused = true"
    @mouseleave="isPaused = false"
    @touchstart.passive="handleTouchStart($event)"
    @touchend.passive="handleTouchEnd($event)"
    class="relative overflow-hidden rounded-lg sm:rounded-lg border border-border-default/90 bg-brand-primary shadow-none transition-all select-none aspect-[16/9] w-full {{ $class }}"
    role="region"
    aria-label="Slide Event Showcase"
>
    <!-- Slides (Pure Image Event Banners) -->
    <div class="relative w-full h-full">
        @foreach($slidesCollection as $index => $slide)
            <a 
                href="{{ $slide['url'] ?? $slide['secondary_url'] ?? route('customer.events') }}"
                x-show="currentSlide === {{ $index }}"
                x-transition:enter="transition-all ease-out duration-500"
                x-transition:enter-start="opacity-0 translate-x-8"
                x-transition:enter-end="opacity-100 translate-x-0"
                x-transition:leave="transition-all ease-in duration-300 absolute inset-0"
                x-transition:leave-start="opacity-100 translate-x-0"
                x-transition:leave-end="opacity-0 -translate-x-8"
                class="absolute inset-0 block w-full h-full overflow-hidden cursor-pointer group"
                style="{{ $index === 0 ? '' : 'display: none;' }}"
                title="{{ $slide['title'] ?? 'Lihat Event' }}"
            >
                <img 
                    src="{{ $slide['image'] ?? asset('images/placeholder/promo.jpg') }}" 
                    alt="{{ $slide['title'] ?? 'Event Banner' }}" 
                    class="h-full w-full object-cover object-center"
                    onerror="this.onerror=null;this.src='{{ asset('images/placeholder/promo.jpg') }}'"
                    loading="{{ $index === 0 ? 'eager' : 'lazy' }}"
                 decoding="async">
            </a>
        @endforeach
    </div>

    <!-- Navigation Arrows (Desktop) -->
    @if($slideCount > 1)
        <button 
            type="button" 
            @click.stop="prev()" 
            class="hidden sm:flex absolute left-3 top-1/2 -translate-y-1/2 z-20 h-9 w-9 items-center justify-center rounded-full bg-text-primary/40 text-white transition-all hover:bg-brand-primary/90 border border-white/20 cursor-pointer shadow-none"
            aria-label="Previous slide"
        >
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
            </svg>
        </button>

        <button 
            type="button" 
            @click.stop="next()" 
            class="hidden sm:flex absolute right-3 top-1/2 -translate-y-1/2 z-20 h-9 w-9 items-center justify-center rounded-full bg-text-primary/40 text-white transition-all hover:bg-brand-primary/90 border border-white/20 cursor-pointer shadow-none"
            aria-label="Next slide"
        >
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
            </svg>
        </button>

        <!-- Navigation Dots / Indicators -->
        <div class="absolute bottom-2.5 sm:bottom-4 right-3 sm:right-5 z-20 flex items-center gap-1.5 sm:gap-2 bg-text-primary/40 px-2.5 py-1 rounded-full border border-white/15">
            @foreach($slidesCollection as $index => $slide)
                <button 
                    type="button"
                    @click.stop="goTo({{ $index }})" 
                    class="h-1.5 sm:h-2 rounded-full transition-all duration-300 cursor-pointer"
                    :class="currentSlide === {{ $index }} ? 'w-5 sm:w-6 bg-brand-accent' : 'w-1.5 sm:w-2 bg-surface-raised/40 hover:bg-surface-raised/70'"
                    aria-label="Go to slide {{ $index + 1 }}"
                ></button>
            @endforeach
        </div>
    @endif
</div>
@endif
