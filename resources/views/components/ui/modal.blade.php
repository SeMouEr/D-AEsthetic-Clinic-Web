@props([
    'id' => 'modal-' . Str::random(6),
    'title' => 'Judul Modal',
    'subtitle' => null,
    'size' => 'md', // sm (400px), md (560px), lg (720px)
    'open' => false,
])

@php
    $sizes = [
        'sm' => 'max-w-sm',
        'md' => 'max-w-lg',
        'lg' => 'max-w-2xl',
        'xl' => 'max-w-3xl',
    ];
    $sizeClass = $sizes[$size] ?? $sizes['md'];
@endphp

<div
    id="{{ $id }}"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $id }}-title"
    class="fixed inset-0 z-40 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-brand-primary/40 transition-opacity"
    style="display: {{ $open ? 'flex' : 'none' }}"
    @keydown.escape.window="document.getElementById('{{ $id }}').style.display = 'none'"
    @keydown.tab="
        const f = $el.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex=\'-1\'])');
        if (!f.length) return;
        const first = f[0], last = f[f.length - 1];
        if ($event.shiftKey && document.activeElement === first) { last.focus(); $event.preventDefault(); }
        else if (!$event.shiftKey && document.activeElement === last) { first.focus(); $event.preventDefault(); }
    "
>
    <div class="bg-surface-raised border border-border-default rounded-t-lg sm:rounded-lg shadow-overlay w-full {{ $sizeClass }} max-h-[90dvh] sm:max-h-[85dvh] flex flex-col overflow-hidden animate-slide-up sm:animate-none">
        {{-- Mobile bottom sheet handle --}}
        <div class="w-12 h-1.5 bg-border-strong rounded-full mx-auto mt-2.5 sm:hidden shrink-0"></div>

        <div class="px-5 py-3.5 sm:py-4 border-b border-border-subtle flex items-center justify-between bg-surface-muted/30 shrink-0">
            <div>
                <h2 id="{{ $id }}-title" class="font-sans text-base font-semibold text-text-primary">{{ $title }}</h2>
                @if($subtitle)
                    <p class="text-xs text-text-secondary mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
            <button
                type="button"
                class="min-w-[44px] min-h-[44px] flex items-center justify-center text-text-secondary hover:text-text-primary rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus cursor-pointer"
                onclick="document.getElementById('{{ $id }}').style.display = 'none'"
                aria-label="Tutup modal"
            >
                <x-ui.icon name="x" size="sm" />
            </button>
        </div>

        <div class="p-5 sm:p-6 text-sm text-text-primary space-y-4 overflow-y-auto overscroll-contain flex-1">
            {{ $slot }}
        </div>

        @if(isset($footer))
            <div class="px-5 py-3.5 border-t border-border-subtle bg-surface-muted/30 flex flex-col-reverse sm:flex-row items-stretch sm:items-center sm:justify-end gap-2.5 pb-[max(1rem,env(safe-area-inset-bottom,0px))] sm:pb-3.5 shrink-0">
                {{ $footer }}
            </div>
        @endif
    </div>
</div>
