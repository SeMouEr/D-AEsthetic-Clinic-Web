@props([
    'href' => '#',
    'variant' => 'inline', // inline, nav, quiet
    'external' => false,
    'active' => false,
])

@php
    $variants = [
        'inline' => 'text-text-link underline underline-offset-4 hover:text-brand-primary font-normal',
        'nav' => ($active ? 'text-brand-primary font-semibold border-b-2 border-brand-primary' : 'text-text-secondary hover:text-brand-primary font-medium') . ' transition-colors duration-fast pb-0.5',
        'quiet' => 'text-text-secondary hover:text-brand-primary hover:underline underline-offset-2 transition-colors duration-fast font-normal',
    ];

    $variantClass = $variants[$variant] ?? $variants['inline'];
    $focusClass = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary focus-visible:ring-offset-2 focus-visible:ring-offset-surface rounded-sm';
@endphp

<a
    href="{{ $href }}"
    @if($external) target="_blank" rel="noopener noreferrer" @endif
    @if($active) aria-current="page" @endif
    {{ $attributes->merge(['class' => "$variantClass $focusClass inline-flex items-center gap-1.5"]) }}
>
    {{ $slot }}
    @if($external)
        <span class="sr-only">(buka di tab baru)</span>
        <svg class="w-3.5 h-3.5 stroke-current stroke-2 fill-none inline-block ml-0.5" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14L21 3" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    @endif
</a>
