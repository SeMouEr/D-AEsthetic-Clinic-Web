@props([
    'value' => 0,
    'original' => null, // original price for promo display
    'size' => 'md', // sm, md, lg, xl
    'align' => 'left', // left, right
])

@php
    $formattedValue = 'Rp ' . number_format((float)$value, 0, ',', '.');
    $formattedOriginal = $original ? 'Rp ' . number_format((float)$original, 0, ',', '.') : null;
    $hasPromo = $original && $original > $value;

    $sizes = [
        'sm' => 'text-xs',
        'md' => 'text-sm sm:text-base',
        'lg' => 'text-base sm:text-lg',
        'xl' => 'text-xl sm:text-2xl',
    ];
    $sizeClass = $sizes[$size] ?? $sizes['md'];
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex flex-col ' . ($align === 'right' ? 'items-end' : 'items-start')]) }}>
    @if($hasPromo)
        <div class="flex items-baseline gap-1.5 flex-wrap">
            <span class="font-bold text-text-primary tabular-nums {{ $sizeClass }}">
                {{ $formattedValue }}
            </span>
            <span class="text-xs text-text-tertiary line-through tabular-nums">
                {{ $formattedOriginal }}
            </span>
        </div>
    @else
        <span class="font-semibold text-text-primary tabular-nums {{ $sizeClass }}">
            {{ $formattedValue }}
        </span>
    @endif
</div>
