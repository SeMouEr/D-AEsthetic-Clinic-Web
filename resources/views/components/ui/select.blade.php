@props([
    'label' => null,
    'id' => null,
    'name' => null,
    'required' => false,
    'disabled' => false,
    'error' => null,
    'helper' => null,
    'placeholder' => 'Pilih salah satu...',
    'options' => [], // array of ['value' => 'x', 'label' => 'y'] or simple key-value
    'selected' => null,
    'size' => 'md', // sm (32), md (36), lg (44)
])

@php
    $id = $id ?? $name ?? 'select-' . Str::random(6);

    $borderClasses = $error
        ? 'border-border-danger focus:border-border-danger focus:ring-2 focus:ring-status-danger/20'
        : 'border-border-control focus:border-border-strong focus:ring-2 focus:ring-focus';

    $sizeClasses = [
        'sm' => 'min-h-[44px] sm:min-h-[40px] sm:h-10 lg:min-h-8 lg:h-8 py-2 sm:py-2 lg:py-1.5 pl-3 pr-8 text-base sm:text-sm lg:text-xs rounded-sm',
        'md' => 'min-h-[44px] sm:min-h-[40px] sm:h-10 lg:min-h-9 lg:h-9 py-2 pl-3.5 pr-9 text-base sm:text-sm rounded-md',
        'lg' => 'min-h-[44px] h-11 py-2.5 pl-4 pr-10 text-base rounded-md',
    ][$size] ?? 'min-h-[44px] sm:min-h-[40px] sm:h-10 lg:min-h-9 lg:h-9 py-2 pl-3.5 pr-9 text-base sm:text-sm rounded-md';
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'w-full']) }}>
    @if($label)
        <label for="{{ $id }}" class="block text-sm font-medium text-text-primary mb-1.5">
            {{ $label }}
            @if($required)
                <span class="text-status-danger font-normal text-xs ml-0.5">(wajib)</span>
            @endif
        </label>
    @endif

    <div class="relative flex items-center">
        <select
            id="{{ $id }}"
            name="{{ $name }}"
            @if($required) required @endif
            @if($disabled) disabled aria-disabled="true" @endif
            @if($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif($helper) aria-describedby="{{ $id }}-helper" @endif
            {{ $attributes->except('class')->merge([
                'class' => "w-full appearance-none bg-surface-raised text-text-primary border transition-colors duration-fast focus:outline-none disabled:bg-surface-muted disabled:text-text-tertiary disabled:cursor-not-allowed $sizeClasses $borderClasses"
            ]) }}
        >
            @php
                $selectedVal = $name ? old($name, $selected) : $selected;
            @endphp
            @if($placeholder)
                <option value="" disabled {{ $selectedVal === null ? 'selected' : '' }}>{{ $placeholder }}</option>
            @endif

            @if(count($options) > 0)
                @foreach($options as $val => $lbl)
                    @php
                        $optValue = is_array($lbl) ? ($lbl['value'] ?? $val) : $val;
                        $optLabel = is_array($lbl) ? ($lbl['label'] ?? $lbl) : $lbl;
                        $isSelected = $selectedVal == $optValue;
                    @endphp
                    <option value="{{ $optValue }}" {{ $isSelected ? 'selected' : '' }}>{{ $optLabel }}</option>
                @endforeach
            @else
                {{ $slot }}
            @endif
        </select>
    </div>

    @if($error)
        <p id="{{ $id }}-error" class="mt-1.5 text-xs text-status-danger flex items-center gap-1 font-medium" role="alert">
            <x-ui.icon name="alert-circle" size="xs" />
            <span>{{ $error }}</span>
        </p>
    @elseif($helper)
        <p id="{{ $id }}-helper" class="mt-1.5 text-xs text-text-secondary">{{ $helper }}</p>
    @endif
</div>
