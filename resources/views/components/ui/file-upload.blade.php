@props([
    'label' => null,
    'id' => null,
    'name' => null,
    'accept' => 'image/*',
    'helper' => 'JPG, PNG, WebP (maks. 20 MB)',
    'required' => false,
])

@php
    $id = $id ?? $name ?? 'file-' . Str::random(6);
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'w-full']) }}>
    @if($label)
        <label class="block text-xs sm:text-sm font-medium text-text-primary mb-1.5">
            {{ $label }}
            @if($required) <span class="text-danger ml-0.5">(wajib)</span> @endif
        </label>
    @endif

    <div class="relative flex flex-col items-center justify-center p-5 sm:p-6 border border-dashed border-border-control rounded-md bg-surface-muted/40 hover:bg-surface-muted hover:border-border-strong transition-colors duration-fast cursor-pointer text-center">
        <input 
            type="file" 
            id="{{ $id }}" 
            name="{{ $name }}" 
            accept="{{ $accept }}"
            class="absolute inset-0 opacity-0 w-full h-full cursor-pointer z-10" 
            {{ $attributes->except('class') }}
        />
        <div class="w-10 h-10 rounded-md bg-surface-muted text-text-secondary flex items-center justify-center mb-2 border border-border-subtle" aria-hidden="true">
            <x-ui.icon name="upload" size="md" />
        </div>
        <p class="text-xs sm:text-sm font-medium text-text-primary">
            Tarik & lepas file ke sini, atau <span class="text-text-link underline">pilih file</span>
        </p>
        @if($helper)
            <p class="text-xs text-text-secondary mt-1">{{ $helper }}</p>
        @endif
    </div>
</div>
