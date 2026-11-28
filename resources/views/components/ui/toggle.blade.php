@props([
    'label' => null,
    'id' => null,
    'name' => null,
    'checked' => false,
    'disabled' => false,
    'helper' => null,
])

@php
    $id = $id ?? $name ?? 'toggle-' . Str::random(6);
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'flex items-center justify-between gap-4 min-h-[44px] py-1.5']) }}>
    @if($label || $slot->isNotEmpty())
        <div>
            <label for="{{ $id }}" class="text-sm font-medium text-text-primary cursor-pointer select-none">
                {{ $label ?? $slot }}
            </label>
            @if($helper)
                <p class="text-xs text-text-secondary font-normal mt-0.5">{{ $helper }}</p>
            @endif
        </div>
    @endif

    <label for="{{ $id }}" class="relative inline-flex items-center cursor-pointer shrink-0">
        <input
            type="checkbox"
            id="{{ $id }}"
            name="{{ $name }}"
            value="1"
            class="sr-only peer"
            @if($name ? old($name, $checked) : $checked) checked @endif
            @if($disabled) disabled aria-disabled="true" @endif
            {{ $attributes->except('class') }}
        />
        <div class="w-10 h-5 bg-border-default peer-focus-visible:outline-none peer-focus-visible:ring-2 peer-focus-visible:ring-focus rounded-full peer peer-checked:after:translate-x-5 peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-surface-raised after:border-border-subtle after:border after:rounded-full after:h-4 after:w-4 after:transition-transform after:duration-fast peer-checked:bg-brand-primary peer-disabled:opacity-50"></div>
    </label>
</div>
