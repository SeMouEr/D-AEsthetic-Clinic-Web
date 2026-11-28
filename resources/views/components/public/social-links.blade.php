@props([
    'variant' => 'footer', // 'footer' | 'cards' | 'badges'
    'size' => 'xs',        // 'xs' | 'sm' | 'md'
    'class' => '',
])

@php
    $links = $clinicLinks ?? ($clinicContact['social_links'] ?? []);
    $clinicName = $clinicContact['name'] ?? "D'AEsthetic Clinic";

    $platformDefinitions = [
        'instagram' => ['label' => 'Instagram', 'icon' => 'instagram'],
        'tiktok'    => ['label' => 'TikTok', 'icon' => 'tiktok'],
        'facebook'  => ['label' => 'Facebook', 'icon' => 'facebook'],
        'youtube'   => ['label' => 'YouTube', 'icon' => 'youtube'],
    ];

    $availablePlatforms = collect($platformDefinitions)->filter(function ($platform, $key) use ($links) {
        return !empty($links[$key] ?? null);
    });
@endphp

@if($availablePlatforms->isNotEmpty())
    @if($variant === 'footer')
        <div class="flex items-center gap-2 {{ $class }}" aria-label="Media sosial {{ $clinicName }}">
            @foreach($availablePlatforms as $key => $platform)
                <a
                    href="{{ $links[$key] }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    title="{{ $platform['label'] }}"
                    aria-label="{{ $platform['label'] }} {{ $clinicName }}"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-md border border-border-on-dark bg-surface-inverse text-on-dark-secondary transition hover:border-accent hover:bg-surface-raised/10 hover:text-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent"
                >
                    <x-ui.icon :name="$platform['icon']" :size="$size" />
                </a>
            @endforeach
        </div>
    @elseif($variant === 'cards')
        <div class="grid grid-cols-3 gap-2 {{ $class }}" aria-label="Media sosial {{ $clinicName }}">
            @foreach($availablePlatforms as $key => $platform)
                <a
                    href="{{ $links[$key] }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="{{ $platform['label'] }} {{ $clinicName }}"
                    class="p-2 rounded-md bg-surface-muted hover:bg-surface-muted/80 border border-border-control flex flex-col items-center text-center gap-1 transition-colors"
                >
                    <x-ui.icon :name="$platform['icon']" :size="$size" class="text-brand-primary" />
                    <span class="text-xs font-medium text-text-secondary">{{ $platform['label'] }}</span>
                </a>
            @endforeach
        </div>
    @elseif($variant === 'badges')
        <div class="flex flex-wrap gap-2 text-xs {{ $class }}" aria-label="Kanal sosial resmi {{ $clinicName }}">
            @foreach($availablePlatforms as $key => $platform)
                <a
                    href="{{ $links[$key] }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="{{ $platform['label'] }} {{ $clinicName }}"
                    class="inline-flex items-center gap-1.5 rounded-md border border-border-default bg-surface-muted px-3 py-1.5 font-medium text-text-primary hover:bg-surface transition"
                >
                    <x-ui.icon :name="$platform['icon']" :size="$size" />
                    <span>{{ $platform['label'] }}</span>
                </a>
            @endforeach
        </div>
    @endif
@endif
