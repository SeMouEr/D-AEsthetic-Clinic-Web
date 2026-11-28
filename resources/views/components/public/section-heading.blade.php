@props([
    'eyebrow' => null,
    'title' => 'Judul Seksi',
    'subtitle' => null,
    'align' => 'center', // center, left
    'dark' => false,
    'variant' => null,
])

@php
    $alignClasses = $align === 'left' ? 'text-left items-start' : 'text-center items-center mx-auto max-w-2xl';
    $subtitleAlign = $align === 'left' ? 'text-left' : 'text-center mx-auto';
    $titleColor = $dark ? 'text-white' : 'text-text-primary';
    $subtitleColor = $dark ? 'text-text-inverse/70' : 'text-text-secondary';

    if ($variant === 'peach') {
        $eyebrowClasses = $dark 
            ? 'text-accent-subtle bg-brand-accent/15 border-border-default/30' 
            : 'text-brand-primary bg-accent-subtle border-border-default/90';
    } elseif ($variant === 'brand-blue') {
        $eyebrowClasses = $dark 
            ? 'bg-info-subtle bg-brand-primary/15 bg-brand-primary/30' 
            : 'text-brand-primary bg-surface-muted border-border-subtle/90';
    } else {
        // Harmonious signature taupe pill for both light and dark sections
        $eyebrowClasses = $dark 
            ? 'text-text-muted bg-surface-muted/15 border-border-default/30' 
            : 'text-text-secondary bg-surface-muted/90 border-border-default/90';
    }
@endphp

<div {{ $attributes->merge(['class' => "flex flex-col space-y-2 mb-10 $alignClasses"]) }}>
    @if($eyebrow)
        <span class="text-xs font-semibold uppercase tracking-widest px-3 py-1 rounded-sm border inline-block w-fit {{ $eyebrowClasses }}">
            {{ $eyebrow }}
        </span>
    @endif
    <h2 class="font-display text-3xl sm:text-4xl font-bold leading-tight {{ $titleColor }}">
        {{ $title }}
    </h2>
    @if($subtitle)
        <p class="text-xs sm:text-sm leading-relaxed max-w-xl {{ $subtitleColor }} {{ $subtitleAlign }}">
            {{ $subtitle }}
        </p>
    @endif
</div>
