@props([
    'type' => 'success', // success, warning, danger, info
    'title' => 'Notifikasi',
    'message' => 'Tindakan berhasil diproses.',
    'autoDismiss' => 5000,
])

@php
    $iconMap = [
        'success' => ['icon' => 'check', 'bg' => 'text-success bg-success-subtle'],
        'warning' => ['icon' => 'alert-triangle', 'bg' => 'text-warning bg-warning-subtle'],
        'danger' => ['icon' => 'alert-circle', 'bg' => 'text-danger bg-danger-subtle'],
        'info' => ['icon' => 'info', 'bg' => 'text-brand-secondary bg-selection'],
    ];

    $cfg = $iconMap[$type] ?? $iconMap['success'];
@endphp

<div
    x-data="{ show: true }"
    x-show="show"
    x-init="@if($autoDismiss) setTimeout(() => show = false, {{ $autoDismiss }}) @endif"
    role="status"
    {{ $attributes->merge(['class' => 'bg-surface-inverse text-text-inverse border border-brand-primary rounded-lg p-3 sm:p-3.5 shadow-overlay flex items-center gap-3 w-full max-w-sm sm:w-80 transition-opacity']) }}
>
    <div class="w-7 h-7 rounded-sm {{ $cfg['bg'] }} flex items-center justify-center shrink-0" aria-hidden="true">
        <x-ui.icon :name="$cfg['icon']" size="xs" />
    </div>
    <div class="flex-1 min-w-0">
        <p class="text-xs sm:text-sm font-semibold text-text-inverse">{{ $title }}</p>
        <p class="text-xs text-white/80 line-clamp-2 mt-0.5 leading-snug">{{ $message }}</p>
    </div>
    <button
        type="button"
        @click="show = false"
        class="text-white/60 hover:text-white min-w-[40px] min-h-[40px] flex items-center justify-center rounded-md shrink-0 focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-white cursor-pointer"
        aria-label="Tutup notifikasi"
    >
        <x-ui.icon name="x" size="xs" />
    </button>
</div>
