@props(['title', 'description', 'eyebrow' => null])
<div class="text-center mb-6">
    @if($eyebrow)
        <p class="text-xs font-semibold text-brand-primary uppercase tracking-wider mb-1">{{ $eyebrow }}</p>
    @endif
    <h1 class="text-2xl font-sans font-bold text-text-primary">{{ $title }}</h1>
    @if($description)
        <p class="mt-2 text-xs sm:text-sm text-text-secondary leading-relaxed font-sans">{{ $description }}</p>
    @endif
</div>
