@props([
    'label' => null,
    'id' => null,
    'name' => null,
    'value' => '1',
    'checked' => false,
    'disabled' => false,
    'helper' => null,
])

@php
    $id = $id ?? $name ?? 'checkbox-' . Str::random(6);
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'flex items-center sm:items-start min-h-[44px] sm:min-h-0 py-1 sm:py-0.5 gap-2.5 cursor-pointer']) }}>
    <div class="flex items-center justify-center shrink-0 w-6 h-6 sm:w-5 sm:h-5">
        <input
            type="checkbox"
            id="{{ $id }}"
            name="{{ $name }}"
            value="{{ $value }}"
            @if($name ? old($name, $checked) : $checked) checked @endif
            @if($disabled) disabled aria-disabled="true" @endif
            {{ $attributes->except('class')->merge([
                'class' => 'w-4 h-4 text-brand-primary bg-surface-raised border-border-control rounded-sm focus:ring-2 focus:ring-focus focus:ring-offset-0 disabled:opacity-50 cursor-pointer transition-colors duration-fast'
            ]) }}
        />
    </div>
    @if($label || $slot->isNotEmpty())
        <div class="text-sm leading-snug">
            <label for="{{ $id }}" class="font-medium text-text-primary cursor-pointer select-none">
                {{ $label ?? $slot }}
            </label>
            @if($helper)
                <p class="text-xs text-text-secondary font-normal mt-0.5">{{ $helper }}</p>
            @endif
        </div>
    @endif
</div>
