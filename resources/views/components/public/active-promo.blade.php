@props(['promotions' => []])

@if(!empty($promotions) && count($promotions) > 0)
<section data-lazy-section id="promos" class="py-14 sm:py-16 lg:py-20 bg-surface border-b border-border-subtle scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-6 border-b border-border-subtle">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block">Penawaran Spesial</span>
                <h2 class="font-display font-bold text-2xl sm:text-3xl text-brand-primary mt-1">Promo & Pengumuman Terkini</h2>
                <p class="text-xs sm:text-sm text-text-secondary mt-1 max-w-2xl">Penawaran terbatas dan informasi kegiatan klinik resmi untuk perawatan pilihan Anda.</p>
            </div>
            <div class="shrink-0">
                <x-ui.button variant="secondary" size="sm" href="{{ route('events.index') }}" iconRight="arrow-right">
                    Semua Promo & Info
                </x-ui.button>
            </div>
        </div>

        <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($promotions as $promo)
            <article class="bg-surface-raised border border-border-default rounded-lg overflow-hidden flex flex-col justify-between transition-colors hover:border-brand-primary">
                {{-- Promo Image --}}
                @if(!empty($promo['image']))
                <a href="{{ !empty($promo['url']) ? $promo['url'] : route('events.index') }}" class="relative aspect-[16/9] w-full overflow-hidden bg-surface-muted block">
                    <img
                        src="{{ $promo['image'] }}"
                        alt="{{ $promo['title'] ?? '' }}"
                        class="w-full h-full object-cover"
                        loading="lazy"
                        onerror="this.onerror=null;this.src='/images/placeholder/promo.jpg'" decoding="async" />
                    <div class="absolute top-2.5 left-2.5">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-bold bg-accent text-brand-primary">
                            {{ $promo['badge'] ?? 'Promo' }}
                        </span>
                    </div>
                </a>
                @endif

                {{-- Promo Content --}}
                <div class="p-4 sm:p-5 flex flex-col justify-between flex-1 gap-4">
                    <div class="space-y-1.5">
                        <h3 class="text-base font-semibold text-text-primary leading-snug">
                            <a href="{{ !empty($promo['url']) ? $promo['url'] : route('events.index') }}" class="hover:text-brand-secondary transition-colors">
                                {{ $promo['title'] ?? 'Promo & Penawaran Spesial' }}
                            </a>
                        </h3>
                        <p class="text-xs text-text-secondary leading-relaxed line-clamp-2">
                            {{ $promo['description'] ?? '' }}
                        </p>
                    </div>

                    <div class="pt-3 border-t border-border-subtle flex items-center justify-between gap-3 text-xs">
                        @if(!empty($promo['valid_until']))
                            <span class="text-text-tertiary">
                                Berlaku s/d {{ $promo['valid_until'] }}
                            </span>
                        @else
                            <span></span>
                        @endif

                        <x-ui.button 
                            variant="secondary" 
                            size="sm" 
                            href="{{ !empty($promo['url']) ? $promo['url'] : route('events.index') }}">
                            Lihat Detail
                        </x-ui.button>
                    </div>
                </div>
            </article>
            @endforeach
        </div>
    </div>
</section>
@endif
