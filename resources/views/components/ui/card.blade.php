@props([
    'variant' => 'outlined', // outlined, flat, inverse, selected, interactive, treatment, product, membership, stat
    'title' => null,
    'subtitle' => null,
    'image' => null,
    'category' => null,
    'price' => null,
    'promoPrice' => null,
    'badge' => null,
    'badgeVariant' => 'neutral',
    'points' => null,
    'statValue' => null,
    'statTrend' => null,
    'statIcon' => null,
    'memberName' => null,
    'memberId' => null,
    'memberTier' => 'Silver',
    'href' => null,
    'interactive' => false,
    'padding' => 'md', // none, sm, md, lg
])

@php
    $paddingClasses = [
        'none' => '',
        'sm' => 'p-3 sm:p-4',
        'md' => 'p-4 sm:p-5',
        'lg' => 'p-6',
    ][$padding] ?? 'p-4 sm:p-5';

    $isInteractive = $interactive || $variant === 'interactive' || !empty($href);

    // Anti-AI-slop & Quality Gate: NO shadow, NO hover scale, NO translate-y. Pure border-color and surface transitions.
    $cardStyles = [
        'outlined' => 'bg-surface-raised border border-border-default text-text-primary shadow-none',
        'standard' => 'bg-surface-raised border border-border-default text-text-primary shadow-none',
        'flat' => 'bg-surface-muted border border-transparent text-text-primary shadow-none',
        'inverse' => 'bg-surface-inverse text-text-inverse border border-brand-primary shadow-none',
        'selected' => 'bg-selection/30 border-2 border-border-strong text-text-primary shadow-none',
        'interactive' => 'bg-surface-raised border border-border-default text-text-primary hover:border-border-strong cursor-pointer shadow-none',
    ];

    $containerClass = $cardStyles[$variant] ?? $cardStyles['outlined'];
@endphp

@if($variant === 'treatment')
    {{-- Treatment Card Variant (retained for backward compatibility) --}}
    <article {{ $attributes->merge(['class' => "bg-surface-raised border border-border-default rounded-lg overflow-hidden group flex flex-col h-full hover:border-border-strong transition-colors duration-fast shadow-none"]) }}>
        <div class="relative aspect-[4/3] bg-surface-muted overflow-hidden shrink-0 border-b border-border-subtle">
            @if($image)
                <img src="{{ $image }}" alt="{{ $title }}" class="w-full h-full object-cover" loading="lazy" decoding="async" />
            @else
                <div class="w-full h-full flex items-center justify-center text-text-tertiary">
                    <x-ui.icon name="sparkles" size="xl" />
                </div>
            @endif
            @if($badge)
                <div class="absolute top-3 left-3">
                    <x-ui.badge :variant="$badgeVariant" size="sm">{{ $badge }}</x-ui.badge>
                </div>
            @endif
            @if($points)
                <div class="absolute top-3 right-3 bg-surface-inverse text-text-inverse text-xs font-medium px-2 py-0.5 rounded-sm flex items-center gap-1">
                    <span class="text-accent-subtle font-bold">+{{ $points }}</span> Poin
                </div>
            @endif
        </div>
        <div class="p-4 sm:p-5 flex flex-col flex-1">
            @if($category)
                <span class="text-xs font-medium text-text-secondary uppercase tracking-wider mb-1">{{ $category }}</span>
            @endif
            <h3 class="font-sans text-base font-semibold text-text-primary leading-snug group-hover:text-brand-secondary transition-colors line-clamp-1">
                @if($href)
                    <a href="{{ $href }}" class="focus-visible:outline-none focus-visible:underline">{{ $title }}</a>
                @else
                    {{ $title }}
                @endif
            </h3>
            @if($subtitle)
                <p class="text-xs text-text-secondary mt-1.5 line-clamp-2 leading-relaxed flex-1">{{ $subtitle }}</p>
            @endif
            <div class="mt-4 pt-3 border-t border-border-subtle flex items-end justify-between gap-2">
                <div>
                    @if($promoPrice)
                        <span class="text-xs text-text-tertiary line-through tabular-nums block">Rp {{ number_format($price, 0, ',', '.') }}</span>
                        <span class="text-base font-bold text-text-primary tabular-nums">Rp {{ number_format($promoPrice, 0, ',', '.') }}</span>
                    @elseif($price)
                        <span class="text-base font-semibold text-text-primary tabular-nums">Rp {{ number_format($price, 0, ',', '.') }}</span>
                    @endif
                </div>
                @if($href)
                    <x-ui.button variant="secondary" size="sm" :href="$href">
                        Detail
                    </x-ui.button>
                @endif
            </div>
        </div>
    </article>

@elseif($variant === 'product')
    {{-- Product Card Variant (retained for backward compatibility) --}}
    <article {{ $attributes->merge(['class' => "bg-surface-raised border border-border-default rounded-lg overflow-hidden group flex flex-col h-full hover:border-border-strong transition-colors duration-fast shadow-none"]) }}>
        <div class="relative aspect-square bg-surface-muted overflow-hidden shrink-0 border-b border-border-subtle">
            @if($image)
                <img src="{{ $image }}" alt="{{ $title }}" class="w-full h-full object-cover" loading="lazy" decoding="async" />
            @else
                <div class="w-full h-full flex items-center justify-center text-text-tertiary">
                    <x-ui.icon name="shopping-bag" size="xl" />
                </div>
            @endif
            @if($points)
                <div class="absolute top-3 left-3 bg-brand-accent text-brand-primary text-xs font-bold px-2 py-0.5 rounded-sm">
                    +{{ $points }} Poin
                </div>
            @endif
        </div>
        <div class="p-4 flex flex-col flex-1">
            @if($category)
                <span class="text-xs font-semibold uppercase tracking-wider text-text-tertiary mb-0.5">{{ $category }}</span>
            @endif
            <h4 class="font-sans font-semibold text-sm text-text-primary group-hover:text-brand-secondary transition-colors line-clamp-1">
                @if($href)
                    <a href="{{ $href }}" class="focus-visible:outline-none focus-visible:underline">{{ $title }}</a>
                @else
                    {{ $title }}
                @endif
            </h4>
            <div class="mt-3 flex items-center justify-between gap-2 pt-2 border-t border-border-subtle">
                <span class="text-sm font-bold text-text-primary tabular-nums">Rp {{ number_format($price ?? 0, 0, ',', '.') }}</span>
                @if($href)
                    <x-ui.button variant="secondary" size="sm" :href="$href">
                        Lihat
                    </x-ui.button>
                @endif
            </div>
        </div>
    </article>

@elseif($variant === 'membership')
    {{-- Membership Card Variant (clean Navy surface, Ivory text, no gradient/shine/chip) --}}
    <div {{ $attributes->merge(['class' => "relative bg-surface-inverse text-text-inverse rounded-lg p-5 sm:p-6 border border-brand-primary overflow-hidden shadow-none"]) }}>
        <div class="flex items-start justify-between gap-3">
            <div>
                <span class="text-xs uppercase tracking-wider text-text-inverse/80 block">{{ $clinicContact['name'] ?? "D'AEsthetic Clinic" }}</span>
                <h3 class="font-display text-2xl font-bold tracking-wide mt-1 text-text-inverse">{{ $memberTier }} Member</h3>
            </div>
            <x-ui.badge variant="accent" size="sm">{{ strtoupper($memberTier) }}</x-ui.badge>
        </div>

        <div class="mt-6 flex items-end justify-between gap-4 border-t border-border-default/20 pt-4">
            <div>
                <span class="text-xs uppercase tracking-wider text-text-inverse/70 block mb-0.5">Nama Pasien</span>
                <p class="font-sans text-sm font-semibold text-text-inverse">{{ $memberName ?? 'Customer' }}</p>
                <p class="text-xs font-mono text-text-inverse/80 mt-0.5">{{ $memberId ?? 'DAE-M-000000' }}</p>
            </div>
            <div class="text-right">
                <span class="text-xs uppercase tracking-wider text-text-inverse/70 block mb-0.5">Poin Aktif</span>
                <span class="text-2xl font-bold font-mono tabular-nums text-brand-accent">{{ number_format($points ?? 0, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>

@elseif($variant === 'stat')
    {{-- Stat Card Variant --}}
    <div {{ $attributes->merge(['class' => "bg-surface-raised border border-border-default rounded-lg p-4 sm:p-5 flex items-center justify-between shadow-none"]) }}>
        <div>
            <span class="text-xs font-medium text-text-secondary block mb-1">{{ $title }}</span>
            <div class="flex items-baseline gap-2">
                <span class="text-2xl font-bold tabular-nums text-text-primary">{{ $statValue }}</span>
                @if($statTrend)
                    <span class="text-xs font-medium text-status-success flex items-center">
                        <x-ui.icon name="trending-up" size="xs" class="mr-0.5" />
                        {{ $statTrend }}
                    </span>
                @endif
            </div>
        </div>
        @if($statIcon)
            <div class="w-10 h-10 rounded-md bg-surface-muted text-text-secondary flex items-center justify-center shrink-0 border border-border-subtle">
                <x-ui.icon :name="$statIcon" size="md" />
            </div>
        @endif
    </div>

@else
    {{-- Generic / Standard Card --}}
    <div {{ $attributes->merge(['class' => "rounded-lg overflow-hidden $containerClass"]) }}>
        @if($title || $subtitle)
            <div class="px-4 py-3 sm:px-5 sm:py-3.5 border-b border-border-subtle bg-surface-muted">
                @if($title)
                    <h3 class="font-sans font-semibold text-sm sm:text-base text-text-primary">{{ $title }}</h3>
                @endif
                @if($subtitle)
                    <p class="text-xs text-text-secondary mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
        @endif
        <div class="{{ $paddingClasses }}">
            {{ $slot }}
        </div>
        @if(isset($footer))
            <div class="px-4 py-3 sm:px-5 sm:py-3 border-t border-border-subtle bg-surface-muted">
                {{ $footer }}
            </div>
        @endif
    </div>
@endif
