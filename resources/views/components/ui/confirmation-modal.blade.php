@props([
    'id' => 'confirm-modal',
    'title' => 'Konfirmasi Tindakan',
    'confirmText' => 'Ya, Lanjutkan',
    'cancelText' => 'Batal',
    'variant' => 'danger'
])

<div
    x-data="{ open: false }"
    x-on:open-confirm-modal.window="if ($event.detail.id === '{{ $id }}') open = true"
    x-show="open"
    x-cloak
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $id }}-title"
    @keydown.escape.window="open = false"
    @keydown.tab="
        const f = $el.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex=\'-1\'])');
        if (!f.length) return;
        const first = f[0], last = f[f.length - 1];
        if ($event.shiftKey && document.activeElement === first) { last.focus(); $event.preventDefault(); }
        else if (!$event.shiftKey && document.activeElement === last) { first.focus(); $event.preventDefault(); }
    "
    class="fixed inset-0 z-40 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-brand-primary/40"
    style="display: none;"
>
    {{-- Dialog Container --}}
    <div
        class="relative bg-surface-raised border border-border-default rounded-t-lg sm:rounded-lg shadow-overlay max-w-md w-full max-h-[90dvh] overflow-y-auto p-5 sm:p-6 pb-[max(1.25rem,env(safe-area-inset-bottom,0px))] sm:pb-6 animate-slide-up sm:animate-none"
        x-on:click.outside="open = false"
    >
        {{-- Mobile drag handle --}}
        <div class="w-12 h-1.5 bg-border-strong rounded-full mx-auto -mt-2 mb-4 sm:hidden"></div>

        <h2 id="{{ $id }}-title" class="text-base font-semibold text-text-primary mb-2">{{ $title }}</h2>

        <div class="text-sm text-text-secondary mb-6 leading-relaxed">
            @isset($body)
                {{ $body }}
            @else
                {{ $slot }}
            @endisset
        </div>

        <div class="flex flex-col-reverse sm:flex-row gap-2.5 sm:justify-end">
            <x-ui.button
                variant="secondary"
                size="md"
                class="w-full sm:w-auto"
                @click="open = false"
            >
                {{ $cancelText }}
            </x-ui.button>
            <x-ui.button
                :variant="$variant === 'danger' ? 'danger' : 'primary'"
                size="md"
                class="w-full sm:w-auto"
                @click="open = false; $dispatch('confirm-action', { id: '{{ $id }}' })"
            >
                {{ $confirmText }}
            </x-ui.button>
        </div>
    </div>
</div>
