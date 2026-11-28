@props([
    'tabs' => [], // array of ['id' => 'x', 'label' => 'y', 'badge' => null, 'href' => null]
    'active' => null,
])

<div {{ $attributes->merge(['class' => 'border-b border-border-default overflow-x-auto scrollbar-none']) }}>
    <nav class="-mb-px flex space-x-4 sm:space-x-8 px-1 sm:px-0" role="tablist" aria-label="Tabs">
        @if(count($tabs) > 0)
            @foreach($tabs as $tab)
                @php
                    $tabId = $tab['id'] ?? $tab['value'] ?? $loop->index;
                    $tabLabel = $tab['label'] ?? $tab['name'] ?? $tab;
                    $tabHref = $tab['href'] ?? null;
                    $isActive = $active !== null ? ($active == $tabId) : $loop->first;
                @endphp
                @if($tabHref)
                    <a
                        href="{{ $tabHref }}"
                        role="tab"
                        aria-selected="{{ $isActive ? 'true' : 'false' }}"
                        class="whitespace-nowrap min-h-[44px] inline-flex items-center py-2 px-2 sm:px-1 border-b-2 text-sm font-medium transition-colors duration-fast focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary {{ $isActive ? 'border-brand-primary text-brand-primary font-semibold' : 'border-transparent text-text-secondary hover:text-brand-primary hover:border-border-default' }}"
                    >
                        {{ $tabLabel }}
                        @if(!empty($tab['badge']))
                            <span class="ml-2 px-1.5 py-0.5 text-xs rounded-sm bg-surface-muted text-text-primary border border-border-subtle">{{ $tab['badge'] }}</span>
                        @endif
                    </a>
                @else
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $isActive ? 'true' : 'false' }}"
                        @click="$dispatch('tab-changed', '{{ $tabId }}')"
                        class="whitespace-nowrap min-h-[44px] inline-flex items-center py-2 px-2 sm:px-1 border-b-2 text-sm font-medium transition-colors duration-fast focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary {{ $isActive ? 'border-brand-primary text-brand-primary font-semibold' : 'border-transparent text-text-secondary hover:text-brand-primary hover:border-border-default' }}"
                    >
                        {{ $tabLabel }}
                        @if(!empty($tab['badge']))
                            <span class="ml-2 px-1.5 py-0.5 text-xs rounded-sm bg-surface-muted text-text-primary border border-border-subtle">{{ $tab['badge'] }}</span>
                        @endif
                    </button>
                @endif
            @endforeach
        @else
            {{ $slot }}
        @endif
    </nav>
</div>
