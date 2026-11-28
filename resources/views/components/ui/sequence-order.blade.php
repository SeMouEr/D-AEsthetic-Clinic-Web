@props([
    'order' => 1,
    'upUrl' => '#',
    'downUrl' => '#',
    'isFirst' => false,
    'isLast' => false,
    'layout' => 'horizontal', // 'horizontal' or 'vertical'
    'name' => null,
])

<div {{ $attributes->merge(['class' => 'inline-flex ' . ($layout === 'vertical' ? 'flex-col items-center gap-1.5' : 'items-center gap-2')]) }}>
    <span 
        class="inline-flex items-center justify-center min-w-[30px] h-7 px-1.5 rounded-md bg-surface-muted border border-border-default font-mono text-xs font-bold text-text-primary tabular-nums shrink-0 select-none shadow-none" 
        title="Urutan tampil ke-{{ $order }}{{ $name ? ' (' . $name . ')' : '' }}"
    >
        #{{ $order }}
    </span>

    <div class="inline-flex {{ $layout === 'vertical' ? 'flex-col' : 'items-center' }} rounded-md border border-border-default bg-surface-raised overflow-hidden shadow-none {{ $layout === 'vertical' ? 'divide-y' : 'divide-x' }} divide-border-default shrink-0">
        <form method="POST" action="{{ $upUrl }}" class="inline m-0 p-0">
            @csrf
            @method('PATCH')
            <button 
                type="submit" 
                @disabled($isFirst)
                class="flex h-7 w-7 items-center justify-center text-text-primary hover:bg-surface-muted hover:text-brand-primary-hover active:bg-surface-muted transition-colors cursor-pointer disabled:opacity-25 disabled:cursor-not-allowed disabled:hover:bg-transparent"
                title="{{ $isFirst ? 'Sudah berada di posisi teratas' : 'Pindah satu tingkat ke atas (sebelumnya)' }}"
                aria-label="Naikkan urutan {{ $name ?? '' }}"
            >
                <x-ui.icon name="chevron-up" size="xs" />
            </button>
        </form>

        <form method="POST" action="{{ $downUrl }}" class="inline m-0 p-0">
            @csrf
            @method('PATCH')
            <button 
                type="submit" 
                @disabled($isLast)
                class="flex h-7 w-7 items-center justify-center text-text-primary hover:bg-surface-muted hover:text-brand-primary-hover active:bg-surface-muted transition-colors cursor-pointer disabled:opacity-25 disabled:cursor-not-allowed disabled:hover:bg-transparent"
                title="{{ $isLast ? 'Sudah berada di posisi terbawah' : 'Pindah satu tingkat ke bawah (berikutnya)' }}"
                aria-label="Turunkan urutan {{ $name ?? '' }}"
            >
                <x-ui.icon name="chevron-down" size="xs" />
            </button>
        </form>
    </div>
</div>
