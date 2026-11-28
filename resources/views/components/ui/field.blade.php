@props([
    'label' => null,
    'id' => null,
    'required' => false,
    'helper' => null,
    'error' => null,
])

<div {{ $attributes->merge(['class' => 'w-full space-y-1.5']) }}>
    @if($label)
        <div class="flex items-center justify-between">
            <label @if($id) for="{{ $id }}" @endif class="block text-sm font-medium text-text-primary">
                {{ $label }}
                @if($required)
                    <span class="text-danger font-normal text-xs ml-1">(wajib)</span>
                @endif
            </label>
        </div>
    @endif

    <div>
        {{ $slot }}
    </div>

    @if($error)
        <p @if($id) id="{{ $id }}-error" @endif class="text-xs font-medium text-danger flex items-center gap-1.5 mt-1" role="alert">
            <x-ui.icon name="alert-circle" size="xs" />
            <span>{{ $error }}</span>
        </p>
    @elseif($helper)
        <p @if($id) id="{{ $id }}-helper" @endif class="text-xs text-text-secondary mt-1">
            {{ $helper }}
        </p>
    @endif
</div>
