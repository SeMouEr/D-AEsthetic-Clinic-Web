@props(['class' => ''])

@php
    $rewardsTabs = [
        [
            'label' => 'Poin Loyalitas',
            'route' => 'customer.points',
            'match' => ['customer.points', 'customer.rewards*'],
            'icon' => 'trophy',
        ],
        [
            'label' => 'Tier & Membership',
            'route' => 'customer.membership',
            'match' => ['customer.membership', 'customer.member*'],
            'icon' => 'sparkles',
        ],
    ];
@endphp

<nav aria-label="Navigasi Program Rewards" class="w-full {{ $class }}">
    <div class="flex items-center gap-1.5 p-1 rounded-lg bg-surface-muted border border-border-default overflow-x-auto scrollbar-none shadow-none">
        @foreach($rewardsTabs as $tab)
            @php($isActive = request()->routeIs(...$tab['match']))
            <a
                href="{{ route($tab['route']) }}"
                class="flex items-center gap-2 px-3.5 py-2 min-h-[44px] rounded-md text-xs sm:text-sm font-semibold whitespace-nowrap transition-colors touch-manipulation cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus {{ $isActive ? 'bg-surface text-text-primary shadow-none border border-border-default font-bold' : 'text-text-secondary hover:text-text-primary hover:bg-surface/60' }}"
                aria-current="{{ $isActive ? 'page' : 'false' }}"
            >
                <x-ui.icon name="{{ $tab['icon'] }}" size="xs" class="{{ $isActive ? 'text-text-primary' : 'text-text-muted' }}" />
                <span>{{ $tab['label'] }}</span>
                @if(isset($tab['badge']) && $tab['badge'] > 0)
                    <span class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1 rounded-full text-xs font-bold {{ $isActive ? 'bg-brand-primary text-white' : 'bg-surface-muted text-text-secondary' }}">
                        {{ $tab['badge'] }}
                    </span>
                @endif
            </a>
        @endforeach
    </div>
</nav>
