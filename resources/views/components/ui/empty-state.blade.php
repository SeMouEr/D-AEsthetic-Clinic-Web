@props([
    'icon' => 'sparkles',
    'title' => 'Belum Ada Data',
    'description' => null,
    'actionText' => null,
    'actionUrl' => null,
    'actionClick' => null,
    'actionIcon' => 'plus',
    'compact' => false,
])

<div {{ $attributes->merge(['class' => 'text-center ' . ($compact ? 'py-6 px-4' : 'py-12 px-6 sm:py-16')]) }}>
    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-md border border-border-default bg-surface-muted text-text-secondary" aria-hidden="true">
        <x-ui.icon :name="$icon" size="md" />
    </div>

    <h3 class="mt-3.5 font-sans text-sm sm:text-base font-semibold text-text-primary">
        {{ $title }}
    </h3>

    @if($description)
        <p class="mt-1 text-xs sm:text-sm text-text-secondary max-w-sm mx-auto leading-relaxed">
            {{ $description }}
        </p>
    @endif

    {{ $slot ?? '' }}

    @if($actionText)
        <div class="mt-5 flex justify-center">
            @if($actionUrl)
                <x-ui.button variant="primary" size="sm" :href="$actionUrl" :iconLeft="$actionIcon">
                    {{ $actionText }}
                </x-ui.button>
            @elseif($actionClick)
                <x-ui.button variant="primary" size="sm" :iconLeft="$actionIcon" @click="{{ $actionClick }}">
                    {{ $actionText }}
                </x-ui.button>
            @endif
        </div>
    @endif
</div>
