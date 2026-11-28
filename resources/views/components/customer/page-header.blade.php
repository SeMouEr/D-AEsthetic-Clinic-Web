@props(['title', 'subtitle' => null])

<div class="mb-6">
    <h1 class="text-2xl sm:text-3xl font-semibold text-text-primary font-sans tracking-tight">{{ $title }}</h1>
    @if($subtitle)
        <p class="text-sm text-text-secondary mt-1">{{ $subtitle }}</p>
    @endif
</div>
