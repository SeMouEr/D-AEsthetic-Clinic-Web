@props([
    'icon' => 'x',
    'label' => '', // Wajib untuk aksesibilitas (aria-label)
    'variant' => 'ghost', // ghost, secondary, danger-ghost
    'size' => 'md', // sm (32px), md (36px), lg (44px)
    'type' => 'button',
    'disabled' => false,
    'href' => null,
])

@php
    $ariaLabel = $label ?: ($attributes->get('title') ?: $icon);
@endphp

<x-ui.button
    :variant="$variant === 'danger-ghost' ? 'danger-soft' : $variant"
    :size="$size"
    :type="$type"
    :disabled="$disabled"
    :href="$href"
    :iconOnly="true"
    :iconLeft="$icon"
    :aria-label="$ariaLabel"
    {{ $attributes->merge(['title' => $ariaLabel]) }}
/>
