@props([
    'label' => null,
    'id' => null,
    'name' => null,
    'type' => 'text',
    'value' => '',
    'placeholder' => '',
    'required' => false,
    'disabled' => false,
    'readonly' => false,
    'error' => null,
    'helper' => null,
    'iconLeft' => null,
    'iconRight' => null,
    'prefix' => null,
    'suffix' => null,
    'size' => 'md', // sm (32px), md (36px), lg (44px)
])

@php
    $id = $id ?? $name ?? 'input-' . Str::random(6);

    // COMPONENT_SYSTEM_SPEC D2 & Semantic Tokens
    $borderClasses = 'border-border-control focus:border-border-strong focus:ring-2 focus:ring-focus';
    if ($error) {
        $borderClasses = 'border-border-danger focus:border-border-danger focus:ring-2 focus:ring-status-danger/20';
    }

    // Mobile Fit (§14): Font size >= 16px on mobile (text-base) prevents iOS auto-zoom; min-h-[44px] touch target
    // Tablet (sm: & md:): min-h-[40px] touch target, text-sm
    // Desktop (lg:): compact density for admin (32px sm, 36px md)
    $sizeClasses = [
        'sm' => 'min-h-[44px] sm:min-h-[40px] sm:h-10 lg:min-h-8 lg:h-8 py-2.5 sm:py-2 lg:py-1.5 text-base sm:text-sm lg:text-xs rounded-md sm:rounded-sm',
        'md' => 'min-h-[44px] sm:min-h-[40px] sm:h-10 lg:min-h-9 lg:h-9 py-2.5 sm:py-2 text-base sm:text-sm rounded-md',
        'lg' => 'min-h-[44px] h-11 py-2.5 text-base rounded-md',
    ][$size] ?? 'min-h-[44px] sm:min-h-[40px] sm:h-10 lg:min-h-9 lg:h-9 py-2.5 sm:py-2 text-base sm:text-sm rounded-md';

    $paddingLeft = $iconLeft || $prefix ? ($size === 'sm' ? 'pl-8' : 'pl-10') : ($size === 'sm' ? 'pl-2.5' : 'pl-3.5');
    $paddingRight = $iconRight || $suffix ? ($size === 'sm' ? 'pr-8' : 'pr-10') : ($size === 'sm' ? 'pr-2.5' : 'pr-3.5');
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'w-full']) }}>
    @if($label)
        <label for="{{ $id }}" class="block text-xs sm:text-sm font-medium text-text-primary mb-1.5">
            {{ $label }}
            @if($required)
                <span class="text-status-danger font-normal text-xs ml-0.5">(wajib)</span>
            @endif
        </label>
    @endif

    <div class="relative flex items-center">
        @if($iconLeft)
            <div class="absolute left-3 inset-y-0 flex items-center pointer-events-none text-text-secondary" aria-hidden="true">
                <x-ui.icon :name="$iconLeft" :size="$size === 'sm' ? 'sm' : 'md'" />
            </div>
        @elseif($prefix)
            <div class="absolute left-3 inset-y-0 flex items-center pointer-events-none text-xs font-medium text-text-secondary" aria-hidden="true">
                {{ $prefix }}
            </div>
        @endif

        <input
            type="{{ $type }}"
            id="{{ $id }}"
            name="{{ $name }}"
            value="{{ $name ? old($name, $value) : $value }}"
            placeholder="{{ $placeholder }}"
            @if($required) required @endif
            @if($disabled) disabled aria-disabled="true" @endif
            @if($readonly) readonly @endif
            @if($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif($helper) aria-describedby="{{ $id }}-helper" @endif
            {{ $attributes->except('class')->merge([
                'class' => "w-full bg-surface-raised text-text-primary placeholder:text-text-tertiary border transition-colors duration-fast focus:outline-none disabled:bg-surface-muted disabled:text-text-tertiary disabled:cursor-not-allowed $sizeClasses $borderClasses $paddingLeft $paddingRight"
            ]) }}
        />

        @if($iconRight)
            <div class="absolute right-3 inset-y-0 flex items-center pointer-events-none text-text-secondary" aria-hidden="true">
                <x-ui.icon :name="$iconRight" :size="$size === 'sm' ? 'sm' : 'md'" />
            </div>
        @elseif($suffix)
            <div class="absolute right-3 inset-y-0 flex items-center pointer-events-none text-xs font-medium text-text-secondary" aria-hidden="true">
                {{ $suffix }}
            </div>
        @endif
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
