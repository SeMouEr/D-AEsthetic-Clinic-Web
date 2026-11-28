@props([
    'active' => false,
    'href' => null,
    'count' => null,
    'label' => null,
])

@php
    $baseClasses = "inline-flex items-center gap-1.5 min-h-[44px] px-3.5 py-2 text-sm sm:min-h-[40px] sm:px-3 sm:py-2 sm:text-sm lg:min-h-8 lg:px-2.5 lg:py-1 lg:text-xs font-medium rounded-md border transition-colors duration-fast select-none cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary";
    $stateClasses = $active
        ? 'bg-brand-primary text-text-inverse border-brand-primary font-semibold'
        : 'bg-surface text-text-primary border-border-default hover:border-border-strong hover:bg-surface-muted';
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => "$baseClasses $stateClasses"]) }}>
        {{ (isset($slot) && $slot->isNotEmpty()) ? $slot : ($label ?? '') }}
        @if($count !== null)
            <span class="text-xs opacity-80 tabular-nums">({{ $count }})</span>
        @endif
    </a>
@else
    <button type="button" {{ $attributes->merge(['class' => "$baseClasses $stateClasses"]) }}>
        {{ (isset($slot) && $slot->isNotEmpty()) ? $slot : ($label ?? '') }}
        @if($count !== null)
            <span class="text-xs opacity-80 tabular-nums">({{ $count }})</span>
        @endif
    </button>
@endif
