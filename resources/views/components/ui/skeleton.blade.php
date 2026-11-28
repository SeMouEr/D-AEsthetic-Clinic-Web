@props([
    'variant' => 'text', // text, title, avatar, card, image, button, stat, table-row
    'lines' => 1,
])

@php
    $variants = [
        'text' => 'h-3.5 w-full rounded-sm',
        'title' => 'h-5 w-3/4 rounded-sm',
        'avatar' => 'w-10 h-10 rounded-full',
        'card' => 'h-40 w-full rounded-lg border border-border-subtle',
        'image' => 'aspect-square w-full rounded-md border border-border-subtle',
        'button' => 'h-9 w-24 rounded-md',
        'stat' => 'h-24 w-full rounded-lg border border-border-subtle',
        'table-row' => 'h-12 w-full rounded-sm',
    ];

    $class = $variants[$variant] ?? $variants['text'];
@endphp

@if($variant === 'text' && $lines > 1)
    <div class="space-y-2 w-full" role="status" aria-label="Memuat konten" aria-busy="true">
        @for($i = 0; $i < $lines; $i++)
            <div {{ $attributes->merge(['class' => "lazy-skeleton rounded-sm h-3.5 " . ($i === $lines - 1 ? 'w-4/5' : 'w-full')]) }}></div>
        @endfor
    </div>
@else
    <div {{ $attributes->merge(['class' => "lazy-skeleton $class"]) }} role="status" aria-label="Memuat konten" aria-busy="true"></div>
@endif
