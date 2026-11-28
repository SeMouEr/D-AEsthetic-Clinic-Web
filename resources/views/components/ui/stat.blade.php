@props([
    'label' => '',
    'value' => '',
    'description' => null,
    'trend' => null, // e.g. '+12%'
    'trendType' => 'positive', // positive, negative, neutral
    'href' => null,
])

<div {{ $attributes->merge(['class' => 'bg-surface-raised border border-border-default rounded-lg p-4 sm:p-5 flex flex-col justify-between']) }}>
    <div>
        <span class="text-xs font-medium text-text-secondary block mb-1.5">{{ $label }}</span>
        <div class="flex items-baseline gap-2">
            <span class="text-2xl sm:text-3xl font-bold font-sans tabular-nums text-text-primary tracking-tight">{{ $value }}</span>
            @if($trend)
                <span class="text-xs font-medium flex items-center gap-0.5 {{ $trendType === 'positive' ? 'text-success' : ($trendType === 'negative' ? 'text-danger' : 'text-text-secondary') }}">
                    @if($trendType === 'positive')
                        <x-ui.icon name="trending-up" size="xs" />
                    @elseif($trendType === 'negative')
                        <x-ui.icon name="trending-down" size="xs" />
                    @endif
                    <span>{{ $trend }}</span>
                </span>
            @endif
        </div>
    </div>

    @if($description || $href)
        <div class="mt-3 pt-2.5 border-t border-border-subtle flex items-center justify-between text-xs text-text-secondary">
            @if($description)
                <span>{{ $description }}</span>
            @endif
            @if($href)
                <a href="{{ $href }}" class="text-text-link hover:underline font-medium ml-auto">
                    Lihat detail &rarr;
                </a>
            @endif
        </div>
    @endif
</div>
