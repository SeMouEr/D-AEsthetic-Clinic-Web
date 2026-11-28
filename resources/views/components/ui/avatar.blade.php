@props([
    'src' => null,
    'name' => 'User',
    'size' => 'md', // sm (24px), md (32px), lg (40px), xl (56px)
])

@php
    $sizes = [
        'sm' => 'w-6 h-6 text-xs',
        'md' => 'w-8 h-8 text-xs',
        'lg' => 'w-10 h-10 text-sm',
        'xl' => 'w-14 h-14 text-base font-semibold',
    ];

    $initials = collect(explode(' ', trim($name)))
        ->filter()
        ->map(fn($part) => strtoupper(substr($part, 0, 1)))
        ->take(2)
        ->join('');

    $sizeClass = $sizes[$size] ?? $sizes['md'];
@endphp

<div class="relative inline-block shrink-0">
    @if($src)
        <img src="{{ $src }}" alt="{{ $name }}" class="rounded-full object-cover border border-border-subtle {{ $sizeClass }}" loading="lazy" decoding="async" />
    @else
        <div class="rounded-full bg-surface-muted text-brand-primary font-medium border border-border-default flex items-center justify-center select-none {{ $sizeClass }}">
            {{ $initials ?: 'U' }}
        </div>
    @endif
</div>
