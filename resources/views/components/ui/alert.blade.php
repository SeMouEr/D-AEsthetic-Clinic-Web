@props([
    'type' => 'info', // success, warning, danger, info
    'title' => null,
    'dismissible' => true,
])

@php
    $styles = [
        'info' => [
            'container' => 'bg-selection text-brand-primary border-info-solid/30',
            'icon' => 'info',
            'iconColor' => 'text-brand-secondary',
        ],
        'success' => [
            'container' => 'bg-success-subtle text-success border-success/30',
            'icon' => 'shield-check',
            'iconColor' => 'text-success',
        ],
        'warning' => [
            'container' => 'bg-warning-subtle text-warning border-warning/40',
            'icon' => 'alert-triangle',
            'iconColor' => 'text-warning',
        ],
        'danger' => [
            'container' => 'bg-danger-subtle text-danger border-danger/30',
            'icon' => 'alert-circle',
            'iconColor' => 'text-danger',
        ],
    ];

    $style = $styles[$type] ?? $styles['info'];
@endphp

<div
    x-data="{ show: true }"
    x-show="show"
    role="alert"
    {{ $attributes->merge(['class' => "p-3.5 sm:p-4 border rounded-md flex items-start gap-3 {$style['container']}"]) }}
>
    <div class="shrink-0 mt-0.5 {{ $style['iconColor'] }}" aria-hidden="true">
        <x-ui.icon :name="$style['icon']" size="sm" />
    </div>
    <div class="flex-1 text-xs sm:text-sm leading-relaxed">
        @if($title)
            <h5 class="font-semibold text-xs sm:text-sm mb-0.5">{{ $title }}</h5>
        @endif
        <div>{{ $slot }}</div>
    </div>
    @if($dismissible)
        <button
            type="button"
            @click="show = false"
            class="shrink-0 text-current opacity-60 hover:opacity-100 transition-opacity p-0.5 rounded-sm focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-current"
            aria-label="Tutup pemberitahuan"
        >
            <x-ui.icon name="x" size="xs" />
        </button>
    @endif
</div>
