@props([
    'variant' => 'plain', // plain, band, inverse, bordered
    'title' => null,
    'description' => null,
    'eyebrow' => null,
    'size' => 'md', // sm (24px), md (32px), lg (64px)
])

@php
    $variants = [
        'plain' => 'bg-surface text-text-primary',
        'band' => 'bg-surface-muted text-text-primary border-y border-border-subtle',
        'inverse' => 'bg-surface-inverse text-text-inverse',
        'bordered' => 'bg-surface text-text-primary border-t border-border-default',
    ];

    $spacings = [
        'sm' => 'py-6',
        'md' => 'py-8 sm:py-10',
        'lg' => 'py-12 sm:py-16',
    ];

    $variantClass = $variants[$variant] ?? $variants['plain'];
    $spacingClass = $spacings[$size] ?? $spacings['md'];
@endphp

<section {{ $attributes->merge(['class' => "$variantClass $spacingClass"]) }}>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if($eyebrow || $title || $description || isset($actions))
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6 sm:mb-8">
                <div>
                    @if($eyebrow)
                        <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block mb-1">{{ $eyebrow }}</span>
                    @endif
                    @if($title)
                        <h2 class="font-sans text-xl sm:text-2xl font-semibold text-current tracking-tight">{{ $title }}</h2>
                    @endif
                    @if($description)
                        <p class="text-xs sm:text-sm text-text-secondary mt-1 max-w-2xl leading-relaxed">{{ $description }}</p>
                    @endif
                </div>
                @isset($actions)
                    <div class="flex items-center gap-2.5 shrink-0">
                        {{ $actions }}
                    </div>
                @endisset
            </div>
        @endif

        {{ $slot }}
    </div>
</section>
