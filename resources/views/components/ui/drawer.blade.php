@props(['id' => 'drawer', 'title' => '', 'side' => 'right'])

@php
$sideClasses = $side === 'left' ? 'left-0' : 'right-0';
$enterFrom = $side === 'left' ? '-translate-x-full' : 'translate-x-full';
@endphp

<div
    x-data="{ open: false }"
    x-on:open-drawer.window="if ($event.detail?.id === '{{ $id }}' || $event.detail === '{{ $id }}') open = true"
    x-on:close-drawer.window="if (!$event.detail || $event.detail?.id === '{{ $id }}' || $event.detail === '{{ $id }}') open = false"
    x-show="open"
    x-cloak
    role="dialog"
    aria-modal="true"
    @keydown.escape.window="open = false"
    @keydown.tab="
        const f = $el.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex=\'-1\'])');
        if (!f.length) return;
        const first = f[0], last = f[f.length - 1];
        if ($event.shiftKey && document.activeElement === first) { last.focus(); $event.preventDefault(); }
        else if (!$event.shiftKey && document.activeElement === last) { first.focus(); $event.preventDefault(); }
    "
    class="fixed inset-0 z-40 flex"
>
    {{-- Backdrop (Navy 40%) --}}
    <div class="fixed inset-0 bg-brand-primary/40 transition-opacity" x-on:click="open = false"></div>

    {{-- Panel --}}
    <div
        class="{{ $side === 'left' ? 'mr-auto' : 'ml-auto' }} relative bg-surface-raised h-full w-full max-w-md shadow-overlay border-{{ $side === 'left' ? 'r' : 'l' }} border-border-default flex flex-col z-10"
        x-on:click.stop
        x-transition:enter="transition ease-out duration-base transform"
        x-transition:enter-start="{{ $enterFrom }}"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-fast transform"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="{{ $enterFrom }}"
    >
        {{-- Header --}}
        <div class="flex items-center justify-between px-5 py-3.5 sm:py-4 border-b border-border-subtle bg-surface-muted/30">
            @if($title)
                <h2 class="text-base font-semibold text-text-primary">{{ $title }}</h2>
            @endif
            <button
                type="button"
                x-on:click="open = false"
                class="ml-auto min-w-[44px] min-h-[44px] flex items-center justify-center rounded-md text-text-secondary hover:text-text-primary hover:bg-surface-muted transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary cursor-pointer"
                aria-label="Tutup panel"
            >
                <x-ui.icon name="x" size="sm" />
            </button>
        </div>

        {{-- Content --}}
        <div class="flex-1 overflow-y-auto px-5 py-4 text-sm text-text-primary">
            {{ $slot }}
        </div>

        {{-- Footer --}}
        @isset($footer)
            <div class="px-5 py-3.5 border-t border-border-subtle bg-surface-muted/30 pb-[max(0.875rem,env(safe-area-inset-bottom,0px))]">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
