@props([
    'variant' => 'primary', // primary, accent, secondary, outline, ghost, danger, link + compatibility aliases
    'size' => 'md', // sm (32px), md (36px), lg (44px), xl (48px)
    'type' => 'button',
    'disabled' => false,
    'loading' => false,
    'iconLeft' => null,
    'iconRight' => null,
    'iconOnly' => false,
    'href' => null,
])

@php
    $customClass = $attributes->get('class', '');
    $hasHidden = preg_match('/(^|\s)hidden(\s|$)/', $customClass);
    $displayClass = $hasHidden ? '' : 'inline-flex';

    // Strict Anti-AI-slop & Quality Gate: No hover translateY, no active scale, no container drop-shadows
    // Mobile Fit (§14): touch target >=44x44px on mobile, text wrap safe, leading-snug
    $baseClasses = "group $displayClass items-center justify-center font-medium transition-colors duration-fast ease-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus focus-visible:ring-offset-2 focus-visible:ring-offset-surface disabled:opacity-50 disabled:cursor-not-allowed select-none cursor-pointer max-w-full text-center leading-snug whitespace-normal break-words shadow-none";

    // Semantic variants strictly matching UI_REDESIGN_MASTER_GUIDE §13 & COMPONENT_SYSTEM_SPEC A1
    // Rule: Text on Peach is ALWAYS Deep Navy (text-brand-primary)
    $variants = [
        // Core official contract variants
        'primary' => 'bg-brand-primary text-text-inverse border border-border-default hover:bg-brand-primary-hover active:bg-brand-primary',
        'accent' => 'bg-accent text-brand-primary border border-border-default hover:bg-accent-hover active:bg-accent/90',
        'secondary' => 'bg-surface-raised text-text-primary border border-border-default hover:bg-surface-muted active:bg-surface-muted/90',
        'outline' => 'bg-surface-raised text-text-primary border border-border-default hover:bg-surface-muted active:bg-surface-muted/90',
        'ghost' => 'bg-transparent text-text-primary border border-transparent hover:bg-surface-muted active:bg-surface-muted/90',
        'danger' => 'bg-surface-danger text-danger border border-border-danger hover:bg-status-danger/15 active:bg-status-danger/25',
        'link' => 'bg-transparent text-brand-primary hover:underline underline-offset-4 border-0 p-0 h-auto font-normal focus-visible:ring-0',

        // Compatibility & specific aliases
        'danger-solid' => 'bg-status-danger text-text-inverse border border-transparent hover:bg-status-danger/90 active:bg-status-danger/95',
        'danger-soft' => 'bg-surface-danger text-danger border border-border-danger hover:bg-status-danger/15 active:bg-status-danger/25',
        'warning' => 'bg-status-warning text-text-inverse border border-transparent hover:bg-status-warning/90',
        'success' => 'bg-status-success text-text-inverse border border-transparent hover:bg-status-success/90',
        'whatsapp' => 'bg-whatsapp text-white border border-transparent hover:bg-whatsapp-hover focus-visible:ring-success',

        // Inverse/dark surface variants (Deep Navy surface, Guide §17.2 Poin 3)
        'primary-on-dark' => 'bg-surface text-brand-primary border border-border-default hover:bg-surface-muted active:bg-surface-muted/90 focus-visible:ring-accent',
        'accent-on-dark' => 'bg-accent text-brand-primary border border-border-default hover:bg-accent-hover active:bg-accent/90 focus-visible:ring-accent',
        'secondary-inverse' => 'bg-transparent text-text-on-dark border border-border-on-dark hover:bg-surface-raised/10 active:bg-surface-raised/15 focus-visible:ring-accent',
        'outline-inverse' => 'bg-transparent text-text-on-dark border border-border-on-dark hover:bg-surface-raised/10 active:bg-surface-raised/15 focus-visible:ring-accent',
        'ghost-inverse' => 'bg-transparent text-text-on-dark border border-transparent hover:bg-surface-raised/10 active:bg-surface-raised/15 focus-visible:ring-accent',
    ];

    // Sizes following COMPONENT_SYSTEM_SPEC A1 & Mobile Fit §14:
    // Mobile (<640px): touch target >=44x44px
    // Tablet (640-1023px, sm:): touch target >=40px
    // Desktop (>=1024px, lg:): compact density for operational UI
    $sizes = [
        'sm' => $iconOnly 
            ? 'min-w-[44px] min-h-[44px] sm:min-w-[40px] sm:min-h-[40px] lg:min-w-8 lg:min-h-8 lg:w-8 lg:h-8 p-0 text-sm lg:text-xs rounded-md' 
            : 'px-3.5 sm:px-3.5 lg:px-3 min-h-[44px] sm:min-h-[40px] lg:min-h-8 py-2.5 sm:py-2 lg:py-0 h-auto lg:h-8 text-sm lg:text-xs gap-1.5 rounded-md',
        'md' => $iconOnly 
            ? 'min-w-[44px] min-h-[44px] sm:min-w-[40px] sm:min-h-[40px] lg:min-w-9 lg:min-h-9 lg:w-9 lg:h-9 p-0 text-sm rounded-md' 
            : 'px-4 sm:px-4 lg:px-4 min-h-[44px] sm:min-h-[40px] lg:min-h-9 py-2.5 sm:py-2 lg:py-0 h-auto lg:h-9 text-sm gap-2 rounded-md',
        'lg' => $iconOnly 
            ? 'min-w-[44px] min-h-[44px] sm:min-w-11 sm:min-h-11 w-11 h-11 p-0 text-base rounded-md' 
            : 'px-5 min-h-[48px] sm:min-h-[44px] h-auto sm:h-11 text-sm sm:text-base gap-2.5 rounded-md',
        'xl' => $iconOnly 
            ? 'min-w-[48px] min-h-[48px] sm:min-w-12 sm:min-h-12 w-12 h-12 p-0 text-lg rounded-md' 
            : 'px-6 min-h-[52px] sm:min-h-[48px] h-auto sm:h-12 text-base gap-3 rounded-md font-semibold',
    ];

    $variantClass = $variants[$variant] ?? $variants['primary'];
    $sizeClass = $sizes[$size] ?? $sizes['md'];

    $hasHref = filled($href) || $attributes->has('x-bind:href') || $attributes->has(':href');
    $tag = $hasHref ? 'a' : 'button';
@endphp

<{{ $tag }}
    @if($hasHref) 
        @if(filled($href)) href="{{ $href }}" @endif
        role="button"
        @if($disabled || $loading) aria-disabled="true" tabindex="-1" @endif
    @else 
        type="{{ $type }}" 
        @if($disabled || $loading) disabled aria-disabled="true" @endif
    @endif
    {{ $attributes->merge(['class' => "$baseClasses $variantClass $sizeClass"]) }}
>
    @if($loading)
        <svg class="animate-spin -ml-0.5 mr-2 h-4 w-4 stroke-current fill-none" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
    @elseif($iconLeft)
        <span class="inline-flex shrink-0">
            <x-ui.icon :name="$iconLeft" :size="$size === 'sm' ? 'sm' : ($size === 'xl' ? 'lg' : ($size === 'lg' ? 'md' : 'sm'))" />
        </span>
    @endif

    {{ $slot }}

    @if(!$loading && $iconRight)
        <span class="inline-flex shrink-0">
            <x-ui.icon :name="$iconRight" :size="$size === 'sm' ? 'sm' : ($size === 'xl' ? 'lg' : ($size === 'lg' ? 'md' : 'sm'))" />
        </span>
    @endif
</{{ $tag }}>
