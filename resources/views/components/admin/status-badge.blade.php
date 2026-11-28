@props(['status' => 'Pending'])

@php
    $key = strtolower(trim((string) $status));

    $variants = [
        // Green: success / active / paid / completed / approved / available
        'active' => 'bg-success-subtle text-success border-success/30 font-semibold',
        'completed' => 'bg-success-subtle text-success border-success/30 font-semibold',
        'paid' => 'bg-success-subtle text-success border-success/30 font-semibold',
        'approved' => 'bg-success-subtle text-success border-success/30 font-semibold',
        'available' => 'bg-success-subtle text-success border-success/30 font-semibold',
        'success' => 'bg-success-subtle text-success border-success/30 font-semibold',

        // Blue: confirmed / information / scheduled
        'confirmed' => 'bg-info-subtle text-brand-primary border-info-solid/40 font-semibold',
        'scheduled' => 'bg-info-subtle text-brand-primary border-info-solid/40 font-semibold',
        'info' => 'bg-info-subtle text-brand-primary border-info-solid/40 font-semibold',

        // Yellow/Amber: pending / unpaid / waiting / warning
        'pending' => 'bg-warning-subtle text-warning border-warning/30 font-semibold',
        'unpaid' => 'bg-danger-subtle text-danger border-danger/30 font-semibold',
        'waiting' => 'bg-warning-subtle text-warning border-warning/30 font-semibold',
        'warning' => 'bg-warning-subtle text-warning border-warning/30 font-semibold',

        // Red: cancelled / rejected / expired / danger
        'cancelled' => 'bg-danger-subtle text-danger border-danger/30 font-semibold',
        'rejected' => 'bg-danger-subtle text-danger border-danger/30 font-semibold',
        'expired' => 'bg-danger-subtle text-danger border-danger/30 font-semibold',
        'failed' => 'bg-danger-subtle text-danger border-danger/30 font-semibold',
        'danger' => 'bg-danger-subtle text-danger border-danger/30 font-semibold',

        // Gray: inactive / archived / draft / used
        'archived' => 'bg-surface-muted text-text-secondary border-border-default font-medium',
        'inactive' => 'bg-surface-muted text-text-secondary border-border-default font-medium',
        'draft' => 'bg-surface-muted text-text-secondary border-border-default font-medium',
        'used' => 'bg-surface-muted text-text-secondary border-border-default font-medium',
    ];

    $badgeClass = $variants[$key] ?? 'bg-surface-muted text-text-secondary border-border-default';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-semibold tracking-wide border tabular-nums $badgeClass"]) }}>
    {{ $status }}
</span>
