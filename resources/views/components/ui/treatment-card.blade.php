@props([
    'treatment' => null,
    'title' => '',
    'category' => null,
    'image' => null,
    'duration' => null,
    'price' => 0,
    'promoPrice' => null,
    'isFeatured' => false,
    'actionLabel' => 'Detail',
    'href' => null,
])

@php
    if ($treatment) {
        $title = is_array($treatment) ? ($treatment['name'] ?? $title) : ($treatment->name ?? $title);
        $category = is_array($treatment) ? ($treatment['category'] ?? $treatment['category_name'] ?? $category) : ($treatment->category?->name ?? $treatment->categories?->first()?->name ?? $category);
        $image = is_array($treatment) ? ($treatment['image'] ?? $treatment['images'][0] ?? $image) : ($treatment->image_url ?? ($treatment->image ? asset($treatment->image) : $image));
        $duration = is_array($treatment) ? ($treatment['duration'] ?? $duration) : ($treatment->duration ?? $duration);
        $price = is_array($treatment) ? ($treatment['price'] ?? $price) : ($treatment->price ?? $price);
        $promoPrice = is_array($treatment) ? ($treatment['promo_price'] ?? $promoPrice) : ($treatment->promo_price ?? $promoPrice);
        $isFeatured = is_array($treatment) ? (!empty($treatment['is_featured'])) : (!empty($treatment->is_featured));
        $href = $href ?? (is_array($treatment) && !empty($treatment['slug']) ? route('treatments.show', $treatment['slug']) : ($treatment?->slug ? route('treatments.show', $treatment->slug) : null));
    }
@endphp

<article {{ $attributes->merge(['class' => 'group flex flex-col h-full bg-surface-raised border border-border-default rounded-lg overflow-hidden shadow-none transition-colors duration-fast hover:border-brand-primary']) }}>
    {{-- Media Container (1:1 Square) --}}
    <div class="relative aspect-square bg-surface-muted overflow-hidden shrink-0 border-b border-border-subtle">
        @if($image)
            <img
                src="{{ $image }}"
                alt="{{ $title }}"
                class="w-full h-full object-cover"
                loading="lazy"
                decoding="async"
                onerror="this.onerror=null;this.src='/images/placeholder/treatment.jpg'"
            />
        @else
            <div class="w-full h-full flex items-center justify-center text-text-tertiary">
                <x-ui.icon name="sparkles" size="xl" />
            </div>
        @endif

        {{-- Badges --}}
        <div class="absolute top-2.5 left-2.5 flex flex-wrap gap-1.5">
            @if($isFeatured)
                <x-ui.badge variant="accent" size="sm">Unggulan</x-ui.badge>
            @endif
            @if($promoPrice && $promoPrice < $price)
                <x-ui.badge variant="accent" size="sm">Promo</x-ui.badge>
            @endif
        </div>

        @if($duration)
            <div class="absolute bottom-2 right-2 px-2 py-0.5 rounded-sm bg-surface-inverse text-text-inverse text-xs font-medium tabular-nums shadow-none">
                {{ $duration }} mnt
            </div>
        @endif
    </div>

    {{-- Content --}}
    <div class="p-3.5 sm:p-5 flex flex-col flex-1 justify-between gap-3">
        <div>
            @if($category)
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block mb-1">
                    {{ $category }}
                </span>
            @endif
            <h3 class="font-sans text-xs sm:text-base font-semibold text-text-primary line-clamp-2 leading-snug group-hover:text-brand-secondary transition-colors min-h-[2rem] sm:min-h-[2.5rem]">
                @if($href)
                    <a href="{{ $href }}" class="focus-visible:outline-none focus-visible:underline">{{ $title }}</a>
                @else
                    {{ $title }}
                @endif
            </h3>
        </div>

        <div class="pt-2.5 sm:pt-3 border-t border-border-subtle flex items-end justify-between gap-2">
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
