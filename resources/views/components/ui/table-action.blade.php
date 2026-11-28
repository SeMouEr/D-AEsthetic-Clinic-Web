@props([
    'type' => 'edit', // edit, delete, archive, restore, view, whatsapp, complete, confirm, toggle, stock, batch, wastage
    'href' => null,
    'title' => null,
    'label' => null,
    'iconOnly' => false,
    'disabled' => false,
    'typeAttr' => 'button',
])

@php
    $configs = [
        'edit' => [
            'icon' => 'edit',
            'label' => 'Edit',
            'classes' => 'border-border-control bg-transparent text-brand-primary hover:bg-surface-muted',
        ],
        'delete' => [
            'icon' => 'trash',
            'label' => 'Hapus',
            'classes' => 'border-danger/30 bg-danger-subtle text-danger hover:bg-danger-subtle/80',
        ],
        'archive' => [
            'icon' => 'archive',
            'label' => 'Arsip',
            'classes' => 'border-warning/30 bg-warning-subtle text-warning hover:bg-warning-subtle/80',
        ],
        'restore' => [
            'icon' => 'restore',
            'label' => 'Pulihkan',
            'classes' => 'border-success/30 bg-success-subtle text-success hover:bg-success-subtle/80',
        ],
        'view' => [
            'icon' => 'eye',
            'label' => 'Lihat',
            'classes' => 'border-border-control bg-transparent text-brand-primary hover:bg-surface-muted',
        ],
        'whatsapp' => [
            'icon' => 'whatsapp',
            'label' => 'WhatsApp',
            'classes' => 'border-whatsapp/30 bg-success-subtle text-brand-primary hover:bg-success-subtle/80',
        ],
        'complete' => [
            'icon' => 'check',
            'label' => 'Selesai',
            'classes' => 'border-brand-primary bg-brand-primary text-text-inverse hover:bg-brand-primary-hover',
        ],
        'confirm' => [
            'icon' => 'check',
            'label' => 'Konfirmasi',
            'classes' => 'border-success bg-success text-white hover:bg-success/90',
        ],
        'toggle' => [
            'icon' => 'star',
            'label' => 'Featured',
            'classes' => 'border-border-default bg-surface-muted text-text-secondary hover:bg-border-subtle',
        ],
        'stock' => [
            'icon' => 'plus',
            'label' => '+ Stok',
            'classes' => 'border-border-control bg-surface-raised text-brand-primary hover:bg-surface-muted',
        ],
        'batch' => [
            'icon' => 'layers',
            'label' => 'Batch',
            'classes' => 'border-border-control bg-transparent text-brand-primary hover:bg-surface-muted',
        ],
        'wastage' => [
            'icon' => 'alert-triangle',
            'label' => 'Rusak',
            'classes' => 'border-danger/30 bg-danger-subtle text-danger hover:bg-danger-subtle/80',
        ],
        'print' => [
            'icon' => 'printer',
            'label' => 'Cetak',
            'classes' => 'border-border-control bg-surface-raised text-brand-primary hover:bg-surface-muted hover:border-brand-primary',
        ],
    ];

    $cfg = $configs[$type] ?? $configs['view'];
    $finalLabel = $label ?? $cfg['label'];
    $finalTitle = $title ?? $finalLabel;
    $baseClasses = "inline-flex items-center justify-center font-medium rounded-sm border transition-colors duration-fast focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary focus-visible:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer text-xs {$cfg['classes']}";

    // Mobile Fit §14:
    // - Mobile (<640px): touch target >=44x44px, text 14px
    // - Tablet (640-1023px, sm: & md:): touch target >=40px, text 14px
    // - Desktop (>=1024px, lg:): compact admin density (32px, text 12px)
    $sizing = $iconOnly 
        ? 'min-w-[44px] min-h-[44px] sm:min-w-[40px] sm:min-h-[40px] lg:min-w-8 lg:min-h-8 lg:w-8 lg:h-8 p-0' 
        : 'min-h-[44px] sm:min-h-[40px] lg:min-h-0 px-3.5 py-2.5 sm:px-3 sm:py-2 lg:px-2.5 lg:py-1 gap-1.5 text-sm lg:text-xs';
@endphp

@if($href)
    <a
        href="{{ $href }}"
        title="{{ $finalTitle }}"
        aria-label="{{ $finalTitle }}"
        {{ $attributes->merge(['class' => "$baseClasses $sizing"]) }}
    >
        <x-ui.icon :name="$cfg['icon']" size="xs" />
        @if(!$iconOnly)
            <span>{{ $finalLabel }}</span>
        @endif
    </a>
@else
    <button
        type="{{ $typeAttr }}"
        title="{{ $finalTitle }}"
        aria-label="{{ $finalTitle }}"
        @if($disabled) disabled aria-disabled="true" @endif
        {{ $attributes->merge(['class' => "$baseClasses $sizing"]) }}
    >
        <x-ui.icon :name="$cfg['icon']" size="xs" />
        @if(!$iconOnly)
            <span>{{ $finalLabel }}</span>
        @endif
    </button>
@endif
