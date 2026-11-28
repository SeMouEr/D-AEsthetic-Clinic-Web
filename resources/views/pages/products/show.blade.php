@extends('components.layouts.public')

@section('title', $product['name'] . " – " . \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny"))

@section('content')
@php
    $doctorName = \App\Models\Setting::get('doctor_in_charge', 'dr. Ummi Hani');
    $clinicName = $clinicContact['name'] ?? \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");
    $clinicAddress = $clinicContact['address'] ?? \App\Models\Setting::get('clinic_address', 'Ruko Orchard Park, Batam Centre');
    $productImage = !empty($product['image']) ? $product['image'] : asset('images/placeholder/product.jpg');
    $whatsappUrl = \App\Support\WhatsAppHelper::productOrderUrl($product);
    $hasPromo = !empty($product['price_original']) && $product['price_original'] > $product['price'];
    $goldMultiplier = $goldMultiplier ?? \App\Models\Setting::getTierMultiplier('Gold');
    $pointExchangeRate = $pointExchangeRate ?? \App\Models\Setting::getPointExchangeRate();
    $relatedProducts = $relatedProducts ?? collect();
@endphp

<div class="min-h-screen bg-surface pb-24 md:pb-20">
    {{-- Breadcrumb Navigation --}}
    <div class="border-b border-border-default bg-surface-raised py-3.5 shadow-none">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-public.breadcrumb :items="[
                ['label' => 'Katalog Produk', 'url' => route('products.index')],
                ['label' => $product['name']]
            ]" />
        </div>
    </div>

    <main class="mx-auto max-w-7xl px-4 pt-4 sm:px-6 sm:pt-6 lg:px-8 space-y-8">
        {{-- Section 1: Unified Product Showcase (Shopee Style Hero Card) --}}
        <div class="rounded-lg border border-border-default bg-surface-raised p-5 sm:p-7 lg:p-8 shadow-none">
            <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12 lg:gap-10">
                
                {{-- Left: 1:1 Pure Product Photo --}}
                <div class="lg:col-span-5">
                    <div class="overflow-hidden rounded-lg border border-border-default bg-surface-raised shadow-none w-full">
                        <div class="relative aspect-square w-full overflow-hidden bg-surface-raised">
                            <img 
                                src="{{ $productImage }}" 
                                alt="{{ $product['name'] }}" 
                                class="h-full w-full object-cover"
                                onerror="this.onerror=null;this.src='{{ asset('images/placeholder/product.jpg') }}';"
                             loading="eager" fetchpriority="high" decoding="async" />
                        </div>
                    </div>
                </div>

                {{-- Right: Commercial Info & Interactive Purchase Hub --}}
                <div class="lg:col-span-7 space-y-5">
                    {{-- Category, Status & Title --}}
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="rounded-sm border border-border-default bg-surface px-2.5 py-1 text-xs font-semibold text-text-secondary">
                                {{ $product['category'] }}
                            </span>
                            @if($hasPromo)
                                <span class="rounded-sm bg-brand-accent/20 border border-brand-accent px-2.5 py-1 text-xs font-bold text-brand-primary">
                                    Diskon Spesial
                                </span>
                            @endif
                            <span class="inline-flex items-center gap-1 rounded-sm border px-2.5 py-1 text-xs font-semibold {{ $product['stock'] > 0 ? 'bg-success-subtle border-success/30 text-success' : 'bg-danger-subtle border-danger/30 text-danger' }}">
                                <x-ui.icon name="{{ $product['stock'] > 0 ? 'check-circle' : 'x-circle' }}" size="xs" />
                                {{ $product['stock'] > 0 ? 'Stok Tersedia di Klinik' : 'Stok Sementara Habis' }}
                            </span>
                        </div>

                        <h1 class="mt-3 font-display text-2xl sm:text-3xl font-bold leading-tight text-text-primary">
                            {{ $product['name'] }}
                        </h1>
                        
                        <p class="mt-2 text-xs sm:text-sm leading-relaxed text-text-secondary font-sans">
                            {{ $product['description'] ? \Illuminate\Support\Str::limit($product['description'], 160) : 'Formula perawatan kulit dengan bahan aktif pilihan teruji medis.' }}
                        </p>
                    </div>

                    {{-- Shopee-style Highlight Price Banner --}}
                    <div class="rounded-lg border border-border-default bg-surface-muted/60 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-none">
                        <div>
                            <span class="block text-xs font-semibold uppercase tracking-wider text-text-muted">Harga Resmi Klinik</span>
                            <div class="mt-1 flex items-baseline gap-3 flex-wrap">
                                <span class="font-sans text-2xl sm:text-3xl font-bold text-brand-primary tabular-nums tracking-tight">
                                    Rp {{ number_format($product['price'], 0, ',', '.') }}
                                </span>
                                @if($hasPromo)
                                    <span class="font-sans text-sm text-text-muted line-through tabular-nums">
                                        Rp {{ number_format($product['price_original'], 0, ',', '.') }}
                                    </span>
                                    <span class="rounded-sm bg-danger-subtle text-danger text-xs font-bold px-1.5 py-0.5">
                                        Hemat {{ round((($product['price_original'] - $product['price']) / $product['price_original']) * 100) }}%
                                    </span>
                                @endif
                            </div>
                        </div>

                        @if(($product['points'] ?? 0) > 0)
                            @php
                                $goldMul = \App\Models\Setting::getTierMultiplier('Gold');
                                $exchangeRate = \App\Models\Setting::getPointExchangeRate();
                                $maxPts = round($product['points'] * $goldMul);
                            @endphp
                            <div class="sm:text-right shrink-0 space-y-1">
                                <span class="inline-flex items-center gap-1.5 rounded-md border border-brand-accent/40 bg-brand-accent/15 px-3 py-1.5 text-xs font-bold text-brand-primary">
                                    <x-ui.icon name="gift" size="xs" />
                                    +{{ $product['points'] }} Poin @if($goldMul > 1.0) (Hingga {{ $maxPts }} Poin Member Gold) @endif
                                </span>
                                <span class="block text-xs text-text-muted">Potongan tunai Rp {{ number_format($product['points'] * $exchangeRate, 0, ',', '.') }} @if($goldMul > 1.0) s/d Rp {{ number_format($maxPts * $exchangeRate, 0, ',', '.') }} @endif</span>
                            </div>
                        @endif
                    </div>

                    {{-- Shopee-style Attributes Table --}}
                    <div class="space-y-3 border-y border-border-default py-4 text-xs sm:text-sm">
                        <div class="grid grid-cols-12 gap-2 items-center">
                            <span class="col-span-4 sm:col-span-3 text-text-muted font-medium">Ukuran / Netto</span>
                            <div class="col-span-8 sm:col-span-9 flex items-center gap-2">
                                <span class="rounded-md border border-brand-primary/40 bg-surface-raised px-3 py-1 font-semibold text-brand-primary shadow-none">
                                    {{ $product['size'] ?: 'Kemasan standar klinik' }}
                                </span>
                            </div>
                        </div>

                        <div class="grid grid-cols-12 gap-2 items-center">
                            <span class="col-span-4 sm:col-span-3 text-text-muted font-medium">Pengiriman</span>
                            <div class="col-span-8 sm:col-span-9 text-text-secondary">
                                <span class="font-medium text-text-primary">Ambil di Klinik (Batam Centre)</span> atau kirim via kurir / ekspedisi
                            </div>
                        </div>

                        <div class="grid grid-cols-12 gap-2 items-center">
                            <span class="col-span-4 sm:col-span-3 text-text-muted font-medium">Konsultasi</span>
                            <div class="col-span-8 sm:col-span-9 text-text-secondary flex items-center gap-1.5">
                                <x-ui.icon name="check" size="xs" class="text-brand-primary" />
                                <span>Gratis panduan pemilihan produk langsung oleh Tim Medis</span>
                            </div>
                        </div>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="flex flex-col sm:flex-row items-center gap-3 pt-1">
                        <x-ui.button
                            variant="whatsapp"
                            size="lg"
                            href="{{ $whatsappUrl }}"
                            target="_blank"
                            rel="noopener"
                            iconLeft="whatsapp"
                            class="w-full sm:flex-1 justify-center text-sm font-bold py-3 shadow-none"
                        >
                            {{ $product['stock'] > 0 ? 'Pesan Sekarang via WhatsApp' : 'Tanya Ketersediaan Stok' }}
                        </x-ui.button>

                        <x-ui.button
                            variant="secondary"
                            size="lg"
                            href="{{ $whatsappUrl }}&text={{ urlencode('Halo Admin D\'AEsthetic Clinic, saya ingin konsultasi dulu mengenai produk ' . $product['name']) }}"
                            target="_blank"
                            rel="noopener"
                            class="w-full sm:w-auto justify-center text-xs font-semibold py-3 border border-border-default bg-surface-raised hover:bg-surface text-text-primary"
                        >
                            Konsultasi Dulu
                        </x-ui.button>
                    </div>

                    {{-- Shopee Guarantee Style Clinic Trust Strip --}}
                    <div class="grid grid-cols-3 gap-2 pt-3 border-t border-border-default text-xs text-text-muted">
                        <div class="flex items-center gap-1.5">
                            <x-ui.icon name="shield-check" size="xs" class="text-brand-primary shrink-0" />
                            <span>Produk Original Terjamin</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <x-ui.icon name="user-check" size="xs" class="text-brand-primary shrink-0" />
                            <span>Pengawasan Medis</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <x-ui.icon name="truck" size="xs" class="text-brand-primary shrink-0" />
                            <span>Kirim Cepat / Ambil</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Section 2: Detailed Medical Specifications & Benefits (Full Width Card Below) --}}
        <div class="rounded-lg border border-border-default bg-surface-raised p-6 sm:p-8 space-y-8 shadow-none">
            {{-- Medical Description --}}
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-brand-primary">Deskripsi Medis</span>
                <h2 class="mt-1 font-sans text-xl sm:text-2xl font-bold text-text-primary tracking-tight">
                    Tentang {{ $product['name'] }}
                </h2>
                <div class="mt-4 text-sm sm:text-base leading-relaxed text-text-secondary whitespace-pre-line space-y-3 font-sans max-w-4xl">
                    {{ $product['description'] ?: 'Formulasi perawatan kulit klinis dengan bahan aktif teruji untuk menutrisi, melindungi, dan memperbaiki lapisan kulit secara efektif.' }}
                </div>
            </div>

            {{-- Product Benefits --}}
            @if(!empty($product['benefits']) && count($product['benefits']) > 0)
                <div class="border-t border-border-default pt-6">
                    <h3 class="font-sans text-base sm:text-lg font-bold text-text-primary mb-4">
                        Manfaat & Keunggulan Formulasi
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($product['benefits'] as $benefit)
                            <div class="flex items-start gap-3 rounded-lg border border-border-default bg-surface p-4 text-xs sm:text-sm text-text-primary shadow-none">
                                <div class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-sm bg-brand-primary text-white">
                                    <x-ui.icon name="check" size="xs" />
                                </div>
                                <span class="leading-relaxed font-medium">{{ $benefit }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Specifications Table --}}
            <div class="border-t border-border-default pt-6">
                <h3 class="font-sans text-base sm:text-lg font-bold text-text-primary mb-4">
                    Informasi Spesifikasi Produk
                </h3>
                <div class="overflow-hidden rounded-lg border border-border-default bg-surface-raised shadow-none">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <tbody class="divide-y divide-border-default">
                            <tr class="bg-surface/50">
                                <th scope="row" class="w-1/3 py-3.5 px-4 font-semibold text-text-primary">Kategori Produk</th>
                                <td class="py-3.5 px-4 text-text-secondary">{{ $product['category'] }}</td>
                            </tr>
                            <tr class="bg-surface-raised">
                                <th scope="row" class="py-3.5 px-4 font-semibold text-text-primary">Ukuran / Netto Kemasan</th>
                                <td class="py-3.5 px-4 text-text-secondary">{{ $product['size'] ?: 'Sesuai kemasan standar klinik' }}</td>
                            </tr>
                            <tr class="bg-surface/50">
                                <th scope="row" class="py-3.5 px-4 font-semibold text-text-primary">Ketersediaan Stok</th>
                                <td class="py-3.5 px-4 font-semibold {{ $product['stock'] > 0 ? 'text-brand-primary' : 'text-danger' }}">
                                    {{ $product['stock'] > 0 ? 'Stok Tersedia di Klinik' : 'Stok Sementara Habis' }}
                                </td>
                            </tr>
                            @if(($product['points'] ?? 0) > 0)
                                <tr class="bg-surface-raised">
                                    <th scope="row" class="py-3.5 px-4 font-semibold text-text-primary">Poin Loyalty Member</th>
                                    <td class="py-3.5 px-4 font-bold text-brand-primary tabular-nums">+{{ $product['points'] }} Poin</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Clinic Credentials / Guarantees --}}
            <div class="border-t border-border-default pt-6">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs text-text-secondary">
                    <div class="rounded-lg border border-border-default bg-surface p-4 shadow-none">
                        <span class="font-bold text-text-primary block text-sm">Keaslian Terjamin</span>
                        <span class="text-xs text-text-muted mt-1 block">Produk original resmi klinik</span>
                    </div>
                    <div class="rounded-lg border border-border-default bg-surface p-4 shadow-none">
                        <span class="font-bold text-text-primary block text-sm">Pengawasan Medis</span>
                        <span class="text-xs text-text-muted mt-1 block">{{ $doctorName }} & Tim</span>
                    </div>
                    <div class="rounded-lg border border-border-default bg-surface p-4 shadow-none">
                        <span class="font-bold text-text-primary block text-sm">Pengambilan Produk</span>
                        <span class="text-xs text-text-muted mt-1 block">Di klinik Batam Centre / kirim ekspedisi</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Related Products Section (1:1 Ratio, Pure White Cards) --}}
        @if($relatedProducts->isNotEmpty())
            <section class="mt-16 border-t border-border-default pt-12">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-wider text-brand-primary">Rekomendasi Terkait</span>
                        <h2 class="mt-1 font-sans text-lg sm:text-xl font-bold text-text-primary">Produk Skincare Lainnya</h2>
                    </div>
                    <a href="{{ route('products.index') }}" class="text-xs font-semibold text-brand-primary hover:underline font-sans">
                        Lihat Semua Produk &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-2 gap-4 sm:gap-6 md:grid-cols-3 lg:grid-cols-4">
                    @foreach($relatedProducts as $related)
                        @php
                            $relHasPromo = !empty($related['price_original']) && $related['price_original'] > $related['price'];
                            $relOrderUrl = \App\Support\WhatsAppHelper::productOrderUrl($related);
                        @endphp
                        <article class="flex flex-col justify-between overflow-hidden rounded-lg border border-border-default bg-surface-raised shadow-none hover:border-brand-primary transition-all group">
                            <div>
                                <a href="{{ route('products.show', $related['slug']) }}" class="block relative aspect-square w-full overflow-hidden bg-surface-raised p-4 border-b border-border-subtle">
                                    <img 
                                        src="{{ $related['image'] ?: asset('images/placeholder/product.jpg') }}" 
                                        alt="{{ $related['name'] }}" 
                                        class="h-full w-full object-contain transition-transform duration-300"
                                        loading="lazy"
                                        onerror="this.onerror=null;this.src='{{ asset('images/placeholder/product.jpg') }}';" decoding="async" />
                                    <div class="absolute top-2 left-2 flex items-center gap-1 flex-wrap max-w-[85%]">
                                        <span class="rounded-sm bg-brand-primary/85 px-2 py-0.5 text-xs font-semibold text-white uppercase shadow-none">
                                            {{ $related['category'] }}
                                        </span>
                                        @if($relHasPromo)
                                            <span class="rounded-sm bg-brand-accent px-2 py-0.5 text-xs font-bold text-brand-primary shadow-none">
                                                Promo
                                            </span>
                                        @endif
                                    </div>

                                    <div class="absolute bottom-2 left-2 right-2 flex items-center justify-between text-white text-xs">
                                        <span class="flex items-center gap-1 rounded-sm bg-surface-inverse/85 px-2 py-0.5 font-medium">
                                            <x-ui.icon name="package" size="xs" />
                                            <span>{{ $related['size'] ?? ($related['stock'] > 0 ? 'Ready' : 'Habis') }}</span>
                                        </span>
                                        @if(!empty($related['points']) && $related['points'] > 0)
                                            <span 
                                                class="rounded-sm bg-surface-raised text-brand-primary px-1.5 py-0.5 font-mono font-bold shadow-none flex items-center gap-1 ml-auto"
                                                title="Poin reward: {{ $related['points'] }} Poin. Hingga {{ round($related['points'] * $goldMultiplier) }} Poin untuk Member Gold"
                                            >
                                                <span>+{{ $related['points'] }} Poin</span>
                                                @if($goldMultiplier > 1.0)
                                                    <span class="text-xs font-sans font-semibold text-brand-secondary hidden sm:inline">
                                                        (Hingga {{ rtrim(rtrim(number_format((float) $goldMultiplier, 1, '.', ''), '0'), '.') }}x)
                                                    </span>
                                                @endif
                                            </span>
                                        @endif
                                    </div>
                                </a>

                                <div class="p-3.5 sm:p-4 space-y-1">
                                    <a href="{{ route('products.show', $related['slug']) }}" class="block group">
                                        <h3 class="font-sans text-xs sm:text-sm font-bold text-text-primary leading-snug line-clamp-2 group-hover:text-brand-secondary transition-colors">
                                            {{ $related['name'] }}
                                        </h3>
                                    </a>
                                    <p class="line-clamp-2 text-xs text-text-muted leading-relaxed font-sans">
                                        {{ $related['description'] ?? 'Formula perawatan medis teruji klinis rekomendasi klinik.' }}
                                    </p>
                                </div>
                            </div>

                            <div class="p-3.5 sm:p-4 pt-0">
                                <div class="pt-3 border-t border-border-subtle flex flex-col gap-2.5">
                                    <div class="flex items-baseline justify-between gap-2 flex-wrap">
                                        <div class="flex items-baseline gap-2 flex-wrap">
                                            <span class="text-sm font-bold font-mono text-brand-primary tabular-nums">
                                                Rp {{ number_format($related['price'], 0, ',', '.') }}
                                            </span>
                                            @if($relHasPromo)
                                                <span class="text-xs font-mono text-text-tertiary line-through tabular-nums">
                                                    Rp {{ number_format($related['price_original'], 0, ',', '.') }}
                                                </span>
                                            @endif
                                        </div>
                                        @if(!empty($related['points']) && $related['points'] > 0)
                                            <span class="text-xs font-mono text-text-tertiary" title="Dapatkan {{ $related['points'] }} poin (setara potongan Rp {{ number_format($related['points'] * $pointExchangeRate, 0, ',', '.') }})">
                                                <span class="text-status-success font-semibold">+{{ $related['points'] }} Poin</span>
                                            </span>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <a 
                                            href="{{ route('products.show', $related['slug']) }}" 
                                            class="flex-1 min-h-[44px] flex items-center justify-center rounded-md border border-border-control bg-transparent text-center text-xs sm:text-sm font-medium text-text-primary hover:bg-surface-muted transition-colors touch-manipulation px-2 cursor-pointer"
                                        >
                                            Detail
                                        </a>
                                        <a 
                                            href="{{ $relOrderUrl }}" 
                                            target="_blank"
                                            rel="noopener"
                                            class="flex-1 min-h-[44px] flex items-center justify-center gap-1 rounded-md bg-brand-primary text-center text-xs sm:text-sm font-medium text-text-inverse hover:bg-brand-primary-hover transition-colors touch-manipulation px-2 cursor-pointer"
                                        >
                                            <x-ui.icon name="whatsapp" size="xs" />
                                            <span>Pesan via WA</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </main>

    {{-- Mobile Sticky Bottom Bar --}}
    <div class="fixed bottom-0 inset-x-0 z-40 border-t border-border-default bg-surface-raised px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom,0px))] md:hidden shadow-none">
        <div class="mx-auto flex max-w-lg items-center justify-between gap-3">
            <div>
                <span class="block text-xs uppercase font-semibold text-text-muted">Harga Resmi</span>
                <span class="font-mono text-base font-bold text-brand-primary tabular-nums">
                    Rp {{ number_format($product['price'], 0, ',', '.') }}
                </span>
            </div>
            <x-ui.button
                variant="whatsapp"
                size="md"
                href="{{ $whatsappUrl }}"
                target="_blank"
                rel="noopener"
                iconLeft="whatsapp"
                class="min-h-[44px] font-bold text-sm px-4 py-2.5 touch-manipulation cursor-pointer shadow-none"
            >
                Pesan via WhatsApp
            </x-ui.button>
        </div>
    </div>
</div>
@endsection
