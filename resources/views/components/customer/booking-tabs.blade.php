@props(['activeTab' => request('tab', 'upcoming'), 'counts' => []])

@php
    $tabItems = [
        ['id' => 'upcoming', 'label' => 'Akan Datang', 'count' => $counts['upcoming'] ?? 0],
        ['id' => 'history', 'label' => 'Riwayat Selesai', 'count' => $counts['history'] ?? 0],
        ['id' => 'cancelled', 'label' => 'Dibatalkan', 'count' => $counts['cancelled'] ?? 0],
        ['id' => 'all', 'label' => 'Semua Jadwal', 'count' => $counts['all'] ?? 0],
    ];
@endphp

<div class="border-b border-border-default -mx-4 px-4 sm:mx-0 sm:px-0">
    <nav 
        role="tablist" 
        aria-label="Filter status booking" 
        class="flex items-center gap-1 sm:gap-2 overflow-x-auto scrollbar-none py-1"
    >
        @foreach($tabItems as $item)
            <button 
                type="button"
                role="tab"
                :aria-selected="tab === '{{ $item['id'] }}'"
                @click="
                    tab = '{{ $item['id'] }}';
                    const url = new URL(window.location);
                    url.searchParams.set('tab', '{{ $item['id'] }}');
                    window.history.replaceState({}, '', url);
                "
                :class="tab === '{{ $item['id'] }}' 
                    ? 'border-brand-primary text-text-primary font-semibold' 
                    : 'border-transparent text-text-secondary hover:text-text-primary hover:border-border-subtle font-medium'"
                class="min-h-[44px] px-3 sm:px-4 py-2.5 border-b-2 transition-colors whitespace-nowrap flex items-center gap-2 text-xs sm:text-sm cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary rounded-t-sm"
            >
                <span>{{ $item['label'] }}</span>
                <span 
                    :class="tab === '{{ $item['id'] }}' 
                        ? 'bg-brand-primary text-text-inverse' 
                        : 'bg-surface-muted text-text-muted'" 
                    class="px-1.5 py-0.5 rounded-sm text-xs font-mono tabular-nums leading-none transition-colors"
                >
                    {{ $item['count'] }}
                </span>
            </button>
        @endforeach
    </nav>
</div>
