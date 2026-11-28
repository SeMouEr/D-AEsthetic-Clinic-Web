@php
    $navigationItems = [
        ['label' => 'Beranda', 'route' => 'customer.home', 'match' => ['customer.home'], 'icon' => 'home'],
        ['label' => 'Booking', 'route' => 'customer.bookings', 'match' => ['customer.bookings*', 'customer.booking.*'], 'icon' => 'calendar-days'],
        ['label' => 'Jelajah', 'route' => 'customer.catalog', 'match' => ['customer.catalog*', 'customer.events*'], 'icon' => 'sparkles'],
        ['label' => 'Poin', 'route' => 'customer.points', 'match' => ['customer.rewards*', 'customer.points*', 'customer.membership*', 'customer.member*'], 'icon' => 'trophy'],
        ['label' => 'Profil', 'route' => 'customer.profile', 'match' => ['customer.profile*', 'account.security*'], 'icon' => 'user'],
    ];
    $unreadCustomerNotifications = auth()->user()?->notifications()->whereNull('read_at')->count() ?? 0;
@endphp

<nav
    aria-label="Navigasi pasien"
    class="relative flex flex-col border-t border-border-subtle bg-surface-raised px-1 pb-[calc(0.5rem+env(safe-area-inset-bottom,0px))]"
>
    <div class="grid grid-cols-5 gap-0.5">
        @foreach ($navigationItems as $item)
            @php($isActive = request()->routeIs(...$item['match']))
            <a
                href="{{ route($item['route']) }}"
                class="relative flex min-h-[4rem] min-w-0 touch-manipulation cursor-pointer flex-col items-center justify-center gap-1 px-1 pt-2 pb-1.5 text-xs transition-colors {{ $isActive ? 'font-semibold text-brand-primary' : 'text-text-secondary hover:text-text-primary' }}"
                aria-current="{{ $isActive ? 'page' : 'false' }}"
            >
                @if ($isActive)
                    <span class="absolute top-0 inset-x-3 h-0.5 bg-brand-primary rounded-full" aria-hidden="true"></span>
                @endif
                <span class="relative">
                    <x-ui.icon name="{{ $item['icon'] }}" size="md" />
                </span>
                <span class="truncate text-xs leading-none">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </div>
</nav>
