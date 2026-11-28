@props([
    'title' => '',
    'period' => null,
    'description' => null,
    'image' => null,
    'badge' => null,
    'href' => null,
    'variant' => 'standard', // standard, announcement
])

@if($variant === 'announcement')
    <article {{ $attributes->merge(['class' => 'p-4 sm:p-5 bg-surface-raised border border-border-default rounded-lg shadow-none flex flex-col justify-between transition-colors duration-fast hover:border-brand-primary']) }}>
        <div>
            <div class="flex items-center justify-between gap-2 mb-2">
                @if($badge)
                    <x-ui.badge variant="accent" size="sm">{{ $badge }}</x-ui.badge>
                @endif
                @if($period)
                    <span class="text-xs text-text-secondary font-mono tabular-nums">{{ $period }}</span>
                @endif
            </div>
            <h4 class="font-sans text-base font-semibold text-text-primary mb-1">
                @if($href)
                    <a href="{{ $href }}" class="focus-visible:outline-none focus-visible:underline">{{ $title }}</a>
                @else
                    {{ $title }}
                @endif
            </h4>
            @if($description)
                <p class="text-xs text-text-secondary leading-relaxed line-clamp-3">{{ $description }}</p>
            @endif
        </div>

        @if($href)
            <div class="mt-4 pt-3 border-t border-border-subtle flex justify-end">
                <a href="{{ $href }}" class="text-xs font-medium text-text-link hover:underline inline-flex items-center gap-1">
                    Baca pengumuman &rarr;
                </a>
            </div>
        @endif
    </article>
@else
    {{-- Standard Promo Card with 16:9 Banner --}}
    <article {{ $attributes->merge(['class' => 'group flex flex-col h-full bg-surface-raised border border-border-default rounded-lg shadow-none overflow-hidden transition-colors duration-fast hover:border-brand-primary']) }}>
        @if($image)
            <div class="relative aspect-[16/9] bg-surface-muted overflow-hidden shrink-0 border-b border-border-subtle">
                <img
                    src="{{ $image }}"
                    alt="{{ $title }}"
                    class="w-full h-full object-cover object-center"
                    loading="lazy"
                    decoding="async"
                    onerror="this.onerror=null;this.src='/images/placeholder/promo.jpg'"
                />
                @if($badge)
                    <div class="absolute top-2.5 left-2.5">
                        <x-ui.badge variant="accent" size="sm">{{ $badge }}</x-ui.badge>
                    </div>
                @endif
            </div>
        @endif

        <div class="p-4 sm:p-5 flex flex-col flex-1 justify-between">
            <div>
                @if($period)
                    <div class="flex items-center gap-1 text-xs text-text-secondary font-mono mb-1.5">
                        <x-ui.icon name="calendar" size="xs" />
                        <span>{{ $period }}</span>
                    </div>
                @endif
                <h3 class="font-sans text-sm sm:text-base font-semibold text-text-primary line-clamp-2 leading-snug group-hover:text-brand-secondary transition-colors">
                    @if($href)
                        <a href="{{ $href }}" class="focus-visible:outline-none focus-visible:underline">{{ $title }}</a>
                    @else
                        {{ $title }}
                    @endif
                </h3>
                @if($description)
                    <p class="text-xs text-text-secondary mt-1.5 line-clamp-2 leading-relaxed">{{ $description }}</p>
                @endif
            </div>

            @if($href)
                <div class="mt-4 pt-3 border-t border-border-subtle flex justify-end">
                    <x-ui.button variant="secondary" size="sm" :href="$href">
                        Lihat Promo &rarr;
                    </x-ui.button>
                </div>
            @endif
        </div>
    </article>
@endif
