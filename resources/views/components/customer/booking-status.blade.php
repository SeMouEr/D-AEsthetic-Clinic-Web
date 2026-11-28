@props(['status' => 'Pending', 'size' => 'sm'])

@php
    $key = strtolower(trim((string) $status));

    $configs = [
        'pending' => [
            'bg' => 'bg-warning-subtle text-warning border-warning/30',
            'dot' => 'bg-warning',
            'label' => 'Menunggu Konfirmasi',
            'icon' => 'clock',
        ],
        'confirmed' => [
            'bg' => 'bg-surface-muted text-brand-primary border-border-subtle',
            'dot' => 'bg-brand-primary',
            'label' => 'Terkonfirmasi',
            'icon' => 'check-circle',
        ],
        'completed' => [
            'bg' => 'bg-success-subtle text-success border-success/30',
            'dot' => 'bg-success',
            'label' => 'Selesai',
            'icon' => 'check',
        ],
        'cancelled' => [
            'bg' => 'bg-danger-subtle text-danger border-danger/30',
            'dot' => 'bg-danger',
            'label' => 'Dibatalkan',
            'icon' => 'x-circle',
        ],
        'rejected' => [
            'bg' => 'bg-danger-subtle text-danger border-danger/30',
            'dot' => 'bg-danger',
            'label' => 'Ditolak',
            'icon' => 'x-circle',
        ],
    ];

    $cfg = $configs[$key] ?? $configs['pending'];
    $pad = $size === 'sm' ? 'px-2.5 py-0.5 text-xs' : 'px-3 py-1 text-xs font-semibold';
@endphp

<span class="inline-flex items-center gap-1.5 rounded-full border font-semibold tracking-wide {{ $cfg['bg'] }} {{ $pad }}">
    <span class="w-1.5 h-1.5 rounded-full {{ $cfg['dot'] }}"></span>
    <span>{{ $cfg['label'] }}</span>
</span>
