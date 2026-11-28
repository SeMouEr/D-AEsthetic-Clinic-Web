@props([
    'product' => null,
    'title' => '',
    'category' => null,
    'image' => null,
    'price' => 0,
    'promoPrice' => null,
    'stock' => null,
    'stockStatus' => 'Tersedia', // Tersedia, Terbatas, Habis
    'actionLabel' => 'Detail',
    'href' => null,
])

@php
    if ($product) {
        $title = is_array($product) ? ($product['name'] ?? $title) : ($product->name ?? $title);
        $category = is_array($product) ? ($product['category'] ?? $product['category_name'] ?? $category) : ($product->category?->name ?? $category);
        $image = is_array($product) ? ($product['image'] ?? $image) : ($product->image_url ?? ($product->image ? asset($product->image) : $image));
        $price = is_array($product) ? ($product['price'] ?? $price) : ($product->price ?? $price);
        $promoPrice = is_array($product) ? ($product['promo_price'] ?? $promoPrice) : ($product->promo_price ?? $promoPrice);
        $stock = is_array($product) ? ($product['stock'] ?? $stock) : ($product->stock ?? $stock);
        if ($stock !== null) {
            $stockStatus = $stock <= 0 ? 'Habis' : ($stock <= 5 ? 'Terbatas' : 'Tersedia');
        }
        $href = $href ?? (is_array($product) && !empty($product['slug']) ? route('products.show', $product['slug']) : ($product?->slug ? route('products.show', $product->slug) : null));
    }

    $stockBadgeVariant = match($stockStatus) {
        'Habis' => 'danger',
        'Terbatas' => 'warning',
        default => 'success',
    };
@endphp

<article {{ $attributes->merge(['class' => 'group flex flex-col h-full bg-surface-raised border border-border-default rounded-lg overflow-hidden shadow-none transition-colors duration-fast hover:border-brand-primary']) }}>
    {{-- Product Image 1:1 (Full packshot displayed as uploaded) --}}
    <div class="relative aspect-square bg-surface-muted overflow-hidden shrink-0 border-b border-border-subtle flex items-center justify-center">
        @if($image)
            <img
                src="{{ $image }}"
                alt="{{ $title }}"
                class="w-full h-full object-cover"
                loading="lazy"
                decoding="async"
                onerror="this.onerror=null;this.src='/images/placeholder/product.jpg'"
            />
        @else
            <div class="w-full h-full flex items-center justify-center text-text-tertiary">
                <x-ui.icon name="shopping-bag" size="xl" />
            </div>
        @endif

        @if($promoPrice && $promoPrice < $price)
            <div class="absolute top-2.5 left-2.5">
                <x-ui.badge variant="accent" size="sm">Promo</x-ui.badge>
            </div>
        @endif

        <div class="absolute bottom-2 right-2">
            <x-ui.badge :variant="$stockBadgeVariant" size="sm">{{ $stockStatus }}</x-ui.badge>
        </div>
    </div>

    {{-- Content --}}
    <div class="p-4 sm:p-5 flex flex-col flex-1 justify-between">
        <div>
            @if($category)
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block mb-1">
                    {{ $category }}
                </span>
            @endif
            <h4 class="font-sans text-xs sm:text-sm font-semibold text-text-primary line-clamp-2 leading-snug group-hover:text-brand-secondary transition-colors min-h-[2rem]">
                @if($href)
                    <a href="{{ $href }}" class="focus-visible:outline-none focus-visible:underline">{{ $title }}</a>
                @else
                    {{ $title }}
                @endif
            </h4>
        </div>

        <div class="mt-4 pt-3 border-t border-border-subtle flex items-end justify-between gap-2">
            <div>
                <x-ui.price :value="$promoPrice ?: $price" :original="$promoPrice ? $price : null" size="sm" />
            </div>

            @if($href)
                <x-ui.button variant="secondary" size="sm" :href="$href" class="min-h-[40px] sm:min-h-0">
                    {{ $actionLabel }}
                </x-ui.button>
            @endif
        </div>
    </div>
</article>
