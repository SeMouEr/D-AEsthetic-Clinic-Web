@props(['products' => []])

@if(!empty($products) && count($products) > 0)
<section data-lazy-section id="products" class="py-14 sm:py-16 lg:py-20 bg-surface border-b border-border-subtle scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-6 border-b border-border-subtle">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block">Produk Skincare Medis</span>
                <h2 class="font-display font-bold text-2xl sm:text-3xl text-brand-primary mt-1">Skincare Pilihan Tim Medis</h2>
                <p class="text-xs sm:text-sm text-text-secondary mt-1 max-w-2xl">Formula perawatan harian yang direkomendasikan dokter untuk menjaga kesehatan kulit di rumah.</p>
            </div>
            <div class="shrink-0">
                <x-ui.button variant="secondary" size="sm" href="{{ route('products.index') }}" iconRight="arrow-right">
                    Semua Produk
                </x-ui.button>
            </div>
        </div>

        <div class="mt-8 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5 sm:gap-4">
            @foreach($products as $product)
                @php
                    $waLink = \App\Support\WhatsAppHelper::productOrderUrl($product);
                    $imageUrl = $product['image'] ?? asset('images/placeholder/product.jpg');
                @endphp
                <article class="group bg-surface-raised border border-border-default rounded-lg overflow-hidden flex flex-col justify-between shadow-none transition-colors hover:border-brand-primary">
                    <a href="{{ route('products.show', $product['slug']) }}" class="aspect-square w-full bg-surface-raised overflow-hidden block relative border-b border-border-subtle" aria-label="Lihat detail {{ $product['name'] }}">
                        <img
                            src="{{ $imageUrl }}"
                            alt="{{ $product['name'] }}"
                            class="w-full h-full object-cover"
                            loading="lazy"
                            onerror="this.onerror=null;this.src='/images/placeholder/product.jpg'" decoding="async" />

                        {{-- Top Floating Overlay (Only Promo Status Pill) --}}
                        @if(!empty($product['promo_price']) && !empty($product['price_original']) && $product['promo_price'] < $product['price_original'])
                            <div class="absolute top-2 left-2">
                                <span class="rounded-sm bg-brand-accent px-2 py-0.5 text-xs font-bold text-brand-primary shadow-none">
                                    Promo
                                </span>
                            </div>
                        @endif

                        {{-- Bottom Floating Overlay (Size & Points) --}}
                        <div class="absolute bottom-2 left-2 right-2 flex items-center justify-between text-white text-xs">
                            <span class="flex items-center gap-1 rounded-sm bg-surface-inverse/85 px-2 py-0.5 font-medium">
                                <x-ui.icon name="package" size="xs" />
                                <span>{{ $product['size'] ?? 'Ready' }}</span>
                            </span>

                            @if(($product['points'] ?? 0) > 0)
                                <span class="rounded-sm bg-surface-raised text-brand-primary px-1.5 py-0.5 font-mono font-bold shadow-none">
                                    +{{ $product['points'] }} Poin
                                </span>
                            @endif
                        </div>
                    </a>
                    <div class="p-3 flex flex-col justify-between flex-1 gap-2">
                        <div class="space-y-1">
                            <a href="{{ route('products.show', $product['slug']) }}" class="hover:text-brand-secondary transition-colors block">
                                <h3 class="text-xs sm:text-sm lg:text-base font-bold text-text-primary leading-snug line-clamp-2">
                                    {{ $product['name'] }}
                                </h3>
                            </a>
                            <div class="mt-1 flex items-baseline gap-1.5 flex-wrap">
                                <span class="text-xs sm:text-sm font-bold font-mono text-brand-primary tabular-nums">
                                    Rp {{ number_format($product['price'] ?? 0, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-border-subtle">
                            <a
                                href="{{ $waLink }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="w-full py-2 sm:py-1.5 min-h-[40px] sm:min-h-0 rounded-md bg-surface-muted hover:bg-success-subtle hover:text-success border border-border-control text-xs font-semibold text-text-secondary inline-flex items-center justify-center gap-1.5 transition-colors"
                            >
                                <x-ui.icon name="whatsapp" size="xs" />
                                <span>Pesan via WA</span>
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif
