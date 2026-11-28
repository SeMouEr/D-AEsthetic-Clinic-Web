@props([
    'variant' => 'neutral', // neutral, primary, secondary, success, warning, danger, info, accent, tier (bronze, silver, gold) + aliases
    'size' => 'md', // sm, md, lg
    'icon' => null,
    'dot' => false,
])

@php
    // Strict Anti-AI-slop & COMPONENT_SYSTEM_SPEC C1: Radius sm (4px), NOT pill rounded-full!
    $variants = [
        'neutral' => 'bg-surface-muted text-text-secondary border-border-default font-medium',
        'primary' => 'bg-brand-primary text-text-inverse border-brand-primary font-semibold',
        'secondary' => 'bg-surface-muted text-text-secondary border-border-subtle font-medium',
        'success' => 'bg-success-subtle text-success border-success/30 font-semibold',
        'warning' => 'bg-warning-subtle text-warning border-warning/30 font-semibold',
        'danger' => 'bg-danger-subtle text-danger border-danger/30 font-semibold',
        'info' => 'bg-info-subtle text-brand-primary border-info-solid/40 font-semibold',
        'accent' => 'bg-accent-subtle text-brand-primary border-accent/40 font-semibold',
        'peach' => 'bg-accent-subtle text-brand-primary border-accent/40 font-semibold',

        // Membership Tiers (Semantic Tier Tokens)
        'bronze' => 'bg-warning-subtle text-tier-bronze border-tier-bronze/40 font-semibold',
        'silver' => 'bg-surface-muted text-text-secondary border-tier-silver/50 font-semibold',
        'gold' => 'bg-accent-subtle text-brand-primary border-tier-gold/50 font-semibold',

        // Direct status name aliases (100% unified with <x-admin.status-badge>)
        'completed' => 'bg-success-subtle text-success border-success/30 font-semibold',
        'paid' => 'bg-success-subtle text-success border-success/30 font-semibold',
        'active' => 'bg-success-subtle text-success border-success/30 font-semibold',
        'approved' => 'bg-success-subtle text-success border-success/30 font-semibold',
        'available' => 'bg-success-subtle text-success border-success/30 font-semibold',
        'pending' => 'bg-warning-subtle text-warning border-warning/30 font-semibold',
        'waiting' => 'bg-warning-subtle text-warning border-warning/30 font-semibold',
        'unpaid' => 'bg-danger-subtle text-danger border-danger/30 font-semibold',
        'confirmed' => 'bg-info-subtle text-brand-primary border-info-solid/40 font-semibold',
        'scheduled' => 'bg-info-subtle text-brand-primary border-info-solid/40 font-semibold',
        'in_progress' => 'bg-info-subtle text-brand-primary border-info-solid/40 font-semibold',
        'cancelled' => 'bg-danger-subtle text-danger border-danger/30 font-semibold',
        'rejected' => 'bg-danger-subtle text-danger border-danger/30 font-semibold',
        'expired' => 'bg-danger-subtle text-danger border-danger/30 font-semibold',
        'failed' => 'bg-danger-subtle text-danger border-danger/30 font-semibold',
        'archived' => 'bg-surface-muted text-text-secondary border-border-default font-medium',
        'inactive' => 'bg-surface-muted text-text-secondary border-border-default font-medium',
        'draft' => 'bg-surface-muted text-text-secondary border-border-default font-medium',
        'used' => 'bg-surface-muted text-text-secondary border-border-default font-medium',
    ];

    $sizes = [
        'sm' => 'px-1.5 py-0.5 text-xs gap-1',
        'md' => 'px-2 py-0.5 text-xs gap-1.5',
        'lg' => 'px-2.5 py-1 text-xs sm:text-sm gap-2',
    ];

    $key = strtolower(trim((string) $variant));
    $variantClass = $variants[$key] ?? $variants['neutral'];
    $sizeClass = $sizes[$size] ?? $sizes['md'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center font-medium rounded-sm border tabular-nums $variantClass $sizeClass"]) }}>
    @if($dot)
        <span class="w-1.5 h-1.5 rounded-full bg-current shrink-0 opacity-80" aria-hidden="true"></span>
    @elseif($icon)
        <x-ui.icon :name="$icon" :size="$size === 'lg' ? 'sm' : 'xs'" />
    @endif
    <span>{{ $slot }}</span>
</span>
