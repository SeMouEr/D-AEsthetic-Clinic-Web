@php
/**
 * Profile Section component – generic wrapper for editable profile fields.
 * Expects a `$title` string and optional `$slot` content.
 * Uses existing design system spacing and typography.
 */
@endphp
<div class="border border-border-default rounded-lg p-4 bg-surface-raised shadow-none mb-4">
    <h3 class="text-lg font-medium text-text-primary mb-2">{{ $title }}</h3>
    {{ $slot }}
</div>
