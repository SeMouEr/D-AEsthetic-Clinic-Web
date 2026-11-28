@props([
    'src' => '',
    'alt' => '',
    'aspect' => 'aspect-square', // aspect-square, aspect-4/3, aspect-[16/9], aspect-[3/4], or ''
    'rounded' => 'rounded-md',
    'objectFit' => 'object-cover object-center',
    'fallback' => '/images/placeholder/treatment.jpg',
    'eager' => false,
    'imgClass' => '',
])

<div {{ $attributes->merge(['class' => "relative overflow-hidden bg-surface-muted $aspect $rounded"]) }}>
    <img
        src="{{ $src ?: $fallback }}"
        alt="{{ $alt }}"
        loading="{{ $eager ? 'eager' : 'lazy' }}"
        decoding="async"
        @if($eager) fetchpriority="high" @endif
        onerror="this.onerror=null;this.src='{{ $fallback }}'"
        class="h-full w-full {{ $objectFit }} {{ $imgClass }}"
    />
    {{ $slot }}
</div>

