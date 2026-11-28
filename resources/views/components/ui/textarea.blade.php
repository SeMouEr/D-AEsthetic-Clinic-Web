@props([
    'label' => null,
    'id' => null,
    'name' => null,
    'value' => '',
    'placeholder' => '',
    'rows' => 3,
    'required' => false,
    'disabled' => false,
    'error' => null,
    'helper' => null,
])

@php
    $id = $id ?? $name ?? 'textarea-' . Str::random(6);
    $borderClasses = $error
        ? 'border-danger focus:border-danger focus:ring-2 focus:ring-danger/20'
        : 'border-border-control focus:border-border-strong focus:ring-2 focus:ring-focus';
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'w-full']) }}>
    @if($label)
        <label for="{{ $id }}" class="block text-sm font-medium text-text-primary mb-1.5">
            {{ $label }}
            @if($required)
                <span class="text-danger font-normal text-xs ml-0.5">(wajib)</span>
            @endif
        </label>
    @endif

    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        placeholder="{{ $placeholder }}"
        @if($required) required @endif
        @if($disabled) disabled aria-disabled="true" @endif
        @if($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif($helper) aria-describedby="{{ $id }}-helper" @endif
        {{ $attributes->except('class')->merge([
            'class' => "w-full bg-surface-raised text-text-primary placeholder:text-text-tertiary border rounded-md p-3 text-base sm:text-sm transition-colors duration-fast focus:outline-none disabled:bg-surface-muted disabled:text-text-tertiary disabled:cursor-not-allowed resize-y $borderClasses"
        ]) }}
    >{{ $name ? old($name, $value) : $value }}</textarea>

    @if($error)
        <p id="{{ $id }}-error" class="mt-1.5 text-xs text-danger flex items-center gap-1 font-medium" role="alert">
            <x-ui.icon name="alert-circle" size="xs" />
            <span>{{ $error }}</span>
        </p>
    @elseif($helper)
        <p id="{{ $id }}-helper" class="mt-1.5 text-xs text-text-secondary">{{ $helper }}</p>
    @endif
</div>
