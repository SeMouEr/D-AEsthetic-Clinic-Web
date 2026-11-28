@props(['treatments' => []])

@if(!empty($treatments) && count($treatments) > 0)
<section data-lazy-section id="treatments" class="py-14 sm:py-16 lg:py-20 bg-surface border-b border-border-subtle scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-6 border-b border-border-subtle">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block">Treatment Unggulan</span>
                <h2 class="font-display font-bold text-2xl sm:text-3xl text-brand-primary mt-1">Perawatan Pilihan untuk Kulit Sehat</h2>
                <p class="text-xs sm:text-sm text-text-secondary mt-1 max-w-2xl">Rangkaian perawatan medis terukur yang ditangani langsung oleh tim medis profesional dengan standar klinis higienis.</p>
            </div>
            <div class="shrink-0">
                <x-ui.button variant="secondary" size="sm" href="{{ route('treatments.index') }}" iconRight="arrow-right">
                    Semua Treatment
                </x-ui.button>
            </div>
        </div>

        <div class="mt-8 grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
            @foreach($treatments as $treatment)
                @php
                    $hasPromo = !empty($treatment['promo_price']) && !empty($treatment['price_original']) && $treatment['promo_price'] < $treatment['price_original'];
                    $displayPrice = $hasPromo ? $treatment['promo_price'] : ($treatment['price'] ?? 0);
                    $imageUrl = $treatment['images'][0] ?? $treatment['image'] ?? asset('images/placeholder/treatment.jpg');
                    $durationStr = !empty($treatment['duration']) ? trim(str_replace(['menit', 'mnt'], '', (string)$treatment['duration'])) . ' mnt' : null;
                @endphp

                <article class="group flex flex-col justify-between overflow-hidden rounded-lg border border-border-default bg-surface-raised shadow-none transition-colors hover:border-brand-primary">
                    {{-- Treatment Image (1:1 Ratio, Matching Treatments Catalog) --}}
                    <a href="{{ route('treatments.show', $treatment['slug']) }}" class="block relative aspect-square w-full overflow-hidden bg-surface-raised border-b border-border-subtle" aria-label="Lihat detail {{ $treatment['name'] }}">
                        <img
                            src="{{ $imageUrl }}"
                            alt="{{ $treatment['name'] }}"
                            class="h-full w-full object-cover"
                            loading="lazy"
                            onerror="this.onerror=null;this.src='/images/placeholder/treatment.jpg'" decoding="async" />

                        {{-- Top Floating Overlay (Only Promo Status Pill) --}}
                        @if($hasPromo)
                            <div class="absolute top-2 left-2">
                                <span class="rounded-sm bg-brand-accent px-2 py-0.5 text-xs font-bold text-brand-primary shadow-none">
                                    Promo
                                </span>
                            </div>
                        @endif

                        {{-- Bottom Floating Overlay (Duration & Loyalty Points) --}}
                        <div class="absolute bottom-2 left-2 right-2 flex items-center justify-between text-white text-xs">
                            @if(!empty($durationStr))
                                <span class="flex items-center gap-1 rounded-sm bg-surface-inverse/85 px-2 py-0.5 font-medium">
                                    <x-ui.icon name="clock" size="xs" />
                                    <span>{{ $durationStr }}</span>
                                </span>
                            @else
                                <span></span>
                            @endif

                            @if(($treatment['points'] ?? 0) > 0)
                                <span class="rounded-sm bg-surface-raised text-brand-primary px-1.5 py-0.5 font-mono font-bold shadow-none">
                                    +{{ $treatment['points'] }} Poin
                                </span>
                            @endif
                        </div>
                    </a>

                    {{-- Treatment Body --}}
                    <div class="flex flex-1 flex-col justify-between p-3 sm:p-4 space-y-2.5 sm:space-y-3">
                        <div class="space-y-1">
                            <a href="{{ route('treatments.show', $treatment['slug']) }}" class="block group">
                                <h3 class="text-sm sm:text-base lg:text-lg font-bold text-text-primary leading-snug line-clamp-2 group-hover:text-brand-secondary transition-colors">
                                    {{ $treatment['name'] }}
                                </h3>
                            </a>
                            <div class="mt-1 flex items-baseline gap-1.5 sm:gap-2 flex-wrap">
                                <span class="text-xs sm:text-sm font-bold font-mono text-brand-primary tabular-nums">
                                    Rp {{ number_format($displayPrice, 0, ',', '.') }}
                                </span>
                                @if($hasPromo)
                                    <span class="text-xs font-mono text-text-tertiary line-through tabular-nums">
                                        Rp {{ number_format($treatment['price_original'], 0, ',', '.') }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- Action Buttons --}}
                        <div class="pt-3 border-t border-border-subtle flex items-center gap-2">
                            <a 
                                href="{{ route('treatments.show', $treatment['slug']) }}"
                                class="flex-1 min-h-[44px] flex items-center justify-center rounded-md border border-border-control bg-transparent text-center text-xs sm:text-sm font-medium text-text-primary hover:bg-surface-muted transition-colors touch-manipulation px-2 cursor-pointer"
                            >
                                Detail
                            </a>
                            <a 
                                href="{{ route('booking', ['treatment' => $treatment['slug']]) }}"
                                class="flex-1 min-h-[44px] flex items-center justify-center rounded-md bg-brand-primary text-center text-xs sm:text-sm font-medium text-text-inverse hover:bg-brand-primary-hover transition-colors touch-manipulation px-2 cursor-pointer"
                            >
                                Reservasi
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@else
<section data-lazy-section id="treatments" class="py-14 sm:py-16 lg:py-20 bg-surface border-b border-border-subtle scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="p-8 text-center bg-surface-muted/30 border border-border-default rounded-lg max-w-lg mx-auto space-y-3">
            <x-ui.icon name="sparkles" size="md" class="text-text-secondary mx-auto" />
            <h3 class="text-sm font-semibold text-text-primary">Belum ada treatment yang tersedia.</h3>
            <p class="text-xs text-text-secondary">Silakan cek kembali secara berkala untuk update perawatan medis terbaru kami.</p>
        </div>
    </div>
</section>
@endif
