@php
/**
 * Treatment history item component.
 * Expects a `$treatment` object with properties: treatment, date, status, pointsEarned.
 * Uses design system typography and badge components.
 */
@endphp
<div class="flex justify-between items-center py-2 border-b border-border-default">
    <div>
        <p class="text-sm font-medium text-text-primary">{{ $treatment->treatment }}</p>
        <p class="text-xs text-text-secondary">{{ $treatment->date }}</p>
    </div>
    <div class="flex items-center space-x-2">
        <x-ui.badge :type="strtolower($treatment->status)" class="uppercase">{{ $treatment->status }}</x-ui.badge>
        <span class="text-sm text-text-primary">+{{ $treatment->pointsEarned }} Poin</span>
    </div>
</div>
