@php
// Sidebar component for Customer Dashboard (desktop)
$unreadCustomerNotifications = auth()->user()?->notifications()->whereNull('read_at')->count() ?? 0;
@endphp
<aside class="w-full bg-surface-raised rounded-md border border-border-subtle p-3">
    <nav aria-label="Navigasi portal pasien desktop" class="flex flex-col space-y-1 text-xs">
        <a href="{{ route('customer.home') }}" class="flex items-center space-x-2.5 px-3 py-2.5 rounded-sm transition-colors {{ request()->routeIs('customer.home') ? 'font-semibold text-brand-primary bg-surface border-l-2 border-brand-primary' : 'text-text-secondary hover:text-text-primary hover:bg-surface-muted' }}" aria-current="{{ request()->routeIs('customer.home') ? 'page' : 'false' }}">
            <x-ui.icon name="home" size="sm" />
            <span>Beranda</span>
        </a>
        <a href="{{ route('customer.bookings') }}" class="flex items-center space-x-2.5 px-3 py-2.5 rounded-sm transition-colors {{ request()->routeIs('customer.bookings*', 'customer.booking.*') ? 'font-semibold text-brand-primary bg-surface border-l-2 border-brand-primary' : 'text-text-secondary hover:text-text-primary hover:bg-surface-muted' }}" aria-current="{{ request()->routeIs('customer.bookings*', 'customer.booking.*') ? 'page' : 'false' }}">
            <x-ui.icon name="calendar-days" size="sm" />
            <span>Booking</span>
        </a>
        <a href="{{ route('customer.catalog') }}" class="flex items-center space-x-2.5 px-3 py-2.5 rounded-sm transition-colors {{ request()->routeIs('customer.events*', 'customer.catalog*') ? 'font-semibold text-brand-primary bg-surface border-l-2 border-brand-primary' : 'text-text-secondary hover:text-text-primary hover:bg-surface-muted' }}" aria-current="{{ request()->routeIs('customer.events*', 'customer.catalog*') ? 'page' : 'false' }}">
            <x-ui.icon name="sparkles" size="sm" />
            <span>Jelajah</span>
        </a>
        <a href="{{ route('customer.points') }}" class="flex items-center space-x-2.5 px-3 py-2.5 rounded-sm transition-colors {{ request()->routeIs('customer.rewards*', 'customer.points*', 'customer.membership*', 'customer.member*') ? 'font-semibold text-brand-primary bg-surface border-l-2 border-brand-primary' : 'text-text-secondary hover:text-text-primary hover:bg-surface-muted' }}" aria-current="{{ request()->routeIs('customer.rewards*', 'customer.points*', 'customer.membership*', 'customer.member*') ? 'page' : 'false' }}">
            <x-ui.icon name="trophy" size="sm" />
            <span>Poin Loyalitas</span>
        </a>
        <a href="{{ route('customer.profile') }}" class="flex items-center space-x-2.5 px-3 py-2.5 rounded-sm transition-colors {{ request()->routeIs('customer.profile*', 'account.security*') ? 'font-semibold text-brand-primary bg-surface border-l-2 border-brand-primary' : 'text-text-secondary hover:text-text-primary hover:bg-surface-muted' }}" aria-current="{{ request()->routeIs('customer.profile*') ? 'page' : 'false' }}">
            <x-ui.icon name="user" size="sm" />
            <span>Profil</span>
        </a>
        <hr class="my-2 border-border-subtle" />
        <a href="{{ route('customer.notifications') }}" class="flex items-center space-x-2.5 px-3 py-2.5 rounded-sm transition-colors {{ request()->routeIs('customer.notifications*') ? 'font-semibold text-brand-primary bg-surface border-l-2 border-brand-primary' : 'text-text-secondary hover:text-text-primary hover:bg-surface-muted' }}" aria-current="{{ request()->routeIs('customer.notifications*') ? 'page' : 'false' }}">
            <x-ui.icon name="bell" size="sm" />
            <span>Notifikasi</span>
            @if ($unreadCustomerNotifications > 0)
                <span class="ml-auto inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 text-xs font-bold text-brand-primary bg-accent rounded-sm" title="{{ $unreadCustomerNotifications }} notifikasi baru">
                    {{ $unreadCustomerNotifications > 99 ? '99+' : $unreadCustomerNotifications }}
                </span>
            @endif
        </a>
        <a href="{{ route('home') }}" target="_blank" rel="noopener" class="flex items-center space-x-2.5 px-3 py-2.5 rounded-sm text-text-secondary hover:text-text-primary hover:bg-surface-muted transition-colors">
            <x-ui.icon name="external-link" size="sm" />
            <span>Web Utama</span>
        </a>
    </nav>
</aside>
