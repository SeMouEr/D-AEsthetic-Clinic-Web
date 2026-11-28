@props(['currentRoute' => 'admin.dashboard'])

@php
    $pendingAdminBookings = \App\Models\Booking::query()->where('status', 'pending')->count();
    $newAdminNotifications = auth()->user()
        ? auth()->user()->notifications()->whereNull('read_at')->count()
        : 0;
@endphp

<aside 
    id="admin-sidebar"
    data-surface="dark"
    class="fixed inset-y-0 left-0 z-50 bg-surface-inverse text-on-dark h-screen flex flex-col border-r border-border-on-dark/20 select-none transition-all duration-180 ease-out lg:static lg:sticky lg:top-0 lg:z-20 lg:shrink-0"
    :class="{
        'w-[min(86vw,320px)] translate-x-0': isDesktop ? sidebarOpen : sidebarOpen,
        '-translate-x-full lg:translate-x-0': !sidebarOpen,
        'lg:w-[232px]': isDesktop && sidebarOpen,
        'lg:w-16': isDesktop && !sidebarOpen
    }"
>
    <!-- Brand Header (COMPONENT_SYSTEM_SPEC B6) -->
    <div class="h-16 px-3.5 border-b border-border-default/20 flex items-center justify-between shrink-0 overflow-hidden bg-surface-inverse">
        <div class="flex items-center gap-2.5 min-w-0" :class="{ 'justify-center w-full': isDesktop && !sidebarOpen }">
            <img 
                src="{{ $clinicContact['logo_url'] ?? asset("images/logo/Logo D'AEsthetic Clinic - Icon Only.png") }}" 
                alt="{{ $clinicContact['name'] ?? "D'AEsthetic Clinic" }}" 
                class="w-8 h-8 object-contain shrink-0"
             loading="eager" fetchpriority="high" decoding="async">
            <div x-show="!isDesktop || sidebarOpen" x-cloak class="min-w-0 whitespace-nowrap">
                <h3 class="font-sans font-bold text-sm text-text-inverse leading-tight truncate" title="{{ $clinicContact['brand_name'] ?? $clinicContact['name'] ?? "D'AEsthetic Clinic" }}">
                    {{ $clinicContact['brand_name'] ?? $clinicContact['name'] ?? "D'AEsthetic Clinic" }}
                </h3>
                <span class="text-xs font-semibold text-text-inverse/85 block">Konsol Operasional</span>
            </div>
        </div>

        <!-- Close button on Mobile (X - Touch target >=44x44px) -->
        <button 
            type="button" 
            x-show="!isDesktop && sidebarOpen"
            @click="closeSidebar()" 
            class="lg:hidden min-w-[44px] min-h-[44px] flex items-center justify-center text-text-inverse/70 hover:text-text-inverse hover:bg-surface-raised/10 rounded-md transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
            aria-label="Tutup Menu"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>
    </div>

    <!-- Navigation Groups -->
    <nav 
        id="admin-sidebar-nav" 
        @click="if (!isDesktop && $event.target.closest('a')) closeSidebar()"
        class="flex-1 min-h-0 px-2.5 py-3 space-y-4 overflow-y-auto overscroll-contain text-xs font-medium text-text-inverse/80 scrollbar-thin"
    >
        <!-- Group: OVERVIEW -->
        <div>
            <div 
                x-show="!isDesktop || sidebarOpen" 
                class="px-2.5 py-1 text-xs text-brand-accent/90 font-bold"
            >
                Ringkasan
            </div>
            <div class="space-y-0.5 mt-0.5">
                @php $isActive = request()->routeIs('admin.dashboard'); @endphp
                <a 
                    href="{{ route('admin.dashboard') }}" 
                    title="Dashboard"
                    @if($isActive) aria-current="page" data-sidebar-active="true" @endif
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                    :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                >
                    <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>
                    </svg>
                    <span x-show="!isDesktop || sidebarOpen" class="truncate">Dashboard</span>
                </a>
            </div>
        </div>

        <!-- Group: OPERATIONS -->
        <div>
            <div 
                x-show="!isDesktop || sidebarOpen" 
                class="px-2.5 py-1 text-xs text-brand-accent/90 font-bold"
            >
                Operasional
            </div>
            <div class="space-y-0.5 mt-0.5">
                @php $isActive = request()->routeIs('admin.pos*'); @endphp
                <a 
                    href="{{ route('admin.pos') }}" 
                    title="Kasir POS"
                    @if($isActive) aria-current="page" data-sidebar-active="true" @endif
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                    :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                >
                    <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                    </svg>
                    <span x-show="!isDesktop || sidebarOpen" class="truncate">Kasir POS</span>
                </a>

                @php $isActive = request()->routeIs('admin.bookings*'); @endphp
                <a 
                    href="{{ route('admin.bookings') }}" 
                    title="Booking"
                    @if($isActive) aria-current="page" data-sidebar-active="true" @endif
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                    :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                >
                    <div class="relative shrink-0 flex items-center justify-center">
                        <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        @if($pendingAdminBookings > 0)
                            <span 
                                x-show="isDesktop && !sidebarOpen" 
                                x-cloak
                                class="absolute -top-1.5 -right-2 min-w-[16px] h-4 px-1 rounded-full bg-brand-accent text-brand-primary text-[10px] font-extrabold flex items-center justify-center ring-1 ring-surface-inverse shadow-none tabular-nums leading-none pointer-events-none select-none"
                                title="{{ $pendingAdminBookings }} booking pending"
                            >
                                {{ $pendingAdminBookings > 99 ? '99+' : $pendingAdminBookings }}
                            </span>
                        @endif
                    </div>
                    <span x-show="!isDesktop || sidebarOpen" class="truncate">Booking</span>
                    @if($pendingAdminBookings > 0)
                        <span 
                            x-show="!isDesktop || sidebarOpen" 
                            data-admin-pending-bookings 
                            class="ml-auto rounded-sm bg-brand-accent px-1.5 py-0.5 text-xs font-bold text-brand-primary shadow-none tabular-nums" 
                            title="{{ $pendingAdminBookings }} booking pending"
                        >
                            {{ $pendingAdminBookings > 99 ? '99+' : $pendingAdminBookings }}
                        </span>
                    @endif
                </a>

                @php $isActive = request()->routeIs('admin.orders*'); @endphp
                <a 
                    href="{{ route('admin.orders') }}" 
                    title="Transaksi"
                    @if($isActive) aria-current="page" data-sidebar-active="true" @endif
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                    :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                >
                    <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                    </svg>
                    <span x-show="!isDesktop || sidebarOpen" class="truncate">Transaksi</span>
                </a>
            </div>
        </div>

        <!-- Group: SERVICES & CATALOG -->
        <div>
            <div 
                x-show="!isDesktop || sidebarOpen" 
                class="px-2.5 py-1 text-xs text-brand-accent/90 font-bold"
            >
                Katalog &amp; Layanan
            </div>
            <div class="space-y-0.5 mt-0.5">
                @php $isActive = request()->routeIs('admin.treatments*'); @endphp
                <a 
                    href="{{ route('admin.treatments.index') }}" 
                    title="Layanan Treatment"
                    @if($isActive) aria-current="page" data-sidebar-active="true" @endif
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                    :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                >
                    <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"></path>
                    </svg>
                    <span x-show="!isDesktop || sidebarOpen" class="truncate">Layanan Treatment</span>
                </a>

                @php $isActive = request()->routeIs('admin.products*'); @endphp
                <a 
                    href="{{ route('admin.products.index') }}" 
                    title="Produk Skincare"
                    @if($isActive) aria-current="page" data-sidebar-active="true" @endif
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                    :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                >
                    <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                    </svg>
                    <span x-show="!isDesktop || sidebarOpen" class="truncate">Produk Skincare</span>
                </a>

                @php $isActive = request()->routeIs('admin.inventory*'); @endphp
                <a 
                    href="{{ route('admin.inventory') }}" 
                    title="Stok & Inventaris"
                    @if($isActive) aria-current="page" data-sidebar-active="true" @endif
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                    :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                >
                    <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                    </svg>
                    <span x-show="!isDesktop || sidebarOpen" class="truncate">Stok &amp; Inventaris</span>
                </a>

                @php $isActive = request()->routeIs('admin.events*'); @endphp
                <a
                    href="{{ route('admin.events.index') }}"
                    title="Promo & Pengumuman"
                    @if($isActive) aria-current="page" data-sidebar-active="true" @endif
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                    :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                >
                    <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                    </svg>
                    <span x-show="!isDesktop || sidebarOpen" class="truncate">Promo &amp; Pengumuman</span>
                </a>
            </div>
        </div>

        <!-- Group: MEMBERSHIP -->
        <div>
            <div 
                x-show="!isDesktop || sidebarOpen" 
                class="px-2.5 py-1 text-xs text-brand-accent/90 font-bold"
            >
                Loyalitas
            </div>
            <div class="space-y-0.5 mt-0.5">
                @php $isActive = request()->routeIs('admin.memberships*', 'admin.customers.show'); @endphp
                <a 
                    href="{{ route('admin.memberships') }}" 
                    title="Members"
                    @if($isActive) aria-current="page" data-sidebar-active="true" data-sidebar-active=true @endif
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                    :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                >
                    <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"></path>
                    </svg>
                    <span x-show="!isDesktop || sidebarOpen" class="truncate">Data Member</span>
                </a>

                @php $isActive = request()->routeIs('admin.points*'); @endphp
                <a 
                    href="{{ route('admin.points') }}" 
                    title="Riwayat Poin"
                    @if($isActive) aria-current="page" data-sidebar-active="true" @endif
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                    :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                >
                    <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span x-show="!isDesktop || sidebarOpen" class="truncate">Riwayat Poin</span>
                </a>
            </div>
        </div>

        <!-- Group: CONTENT CMS -->
        <div>
            <div 
                x-show="!isDesktop || sidebarOpen" 
                class="px-2.5 py-1 text-xs text-brand-accent/90 font-bold"
            >
                Konten Website
            </div>
            <div class="space-y-0.5 mt-0.5">
                @php $isActive = request()->routeIs('admin.hero-slides*'); @endphp
                <a 
                    href="{{ route('admin.hero-slides.index') }}" 
                    title="Banner Beranda"
                    @if($isActive) aria-current="page" data-sidebar-active="true" @endif
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                    :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                >
                    <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                    <span x-show="!isDesktop || sidebarOpen" class="truncate">Banner Beranda</span>
                </a>

                @php $isActive = request()->routeIs('admin.team-members*'); @endphp
                <a 
                    href="{{ route('admin.team-members.index') }}" 
                    title="Tim & Dokter"
                    @if($isActive) aria-current="page" data-sidebar-active="true" @endif
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                    :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                >
                    <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm9-1a3 3 0 1 0 0-6m-1 17v-2a4 4 0 0 0-3-3.87" />
                    </svg>
                    <span x-show="!isDesktop || sidebarOpen" class="truncate">Tim &amp; Dokter</span>
                </a>

                @php $isActive = request()->routeIs('admin.gallery*'); @endphp
                <a 
                    href="{{ route('admin.gallery.index') }}" 
                    title="Galeri"
                    @if($isActive) aria-current="page" data-sidebar-active="true" @endif
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                    :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                >
                    <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                    <span x-show="!isDesktop || sidebarOpen" class="truncate">Galeri</span>
                </a>

                @php $isActive = request()->routeIs('admin.testimonials*'); @endphp
                <a 
                    href="{{ route('admin.testimonials.index') }}" 
                    title="Ulasan Pasien"
                    @if($isActive) aria-current="page" data-sidebar-active="true" @endif
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                    :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                >
                    <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path>
                    </svg>
                    <span x-show="!isDesktop || sidebarOpen" class="truncate">Ulasan Pasien</span>
                </a>

                @php $isActive = request()->routeIs('admin.faq*'); @endphp
                <a 
                    href="{{ route('admin.faq.index') }}" 
                    title="FAQ"
                    @if($isActive) aria-current="page" data-sidebar-active="true" @endif
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                    :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                >
                    <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span x-show="!isDesktop || sidebarOpen" class="truncate">FAQ</span>
                </a>
            </div>
        </div>

        <!-- Group: REPORTS & SYSTEM -->
        <div>
            <div 
                x-show="!isDesktop || sidebarOpen" 
                class="px-2.5 py-1 text-xs text-brand-accent/90 font-bold"
            >
                {{ auth()->check() && auth()->user()->isOwner() ? 'Laporan & sistem (Khusus Owner)' : 'Laporan & sistem' }}
            </div>
            <div class="space-y-0.5 mt-0.5">
                @php $isActive = request()->routeIs('admin.reports*'); @endphp
                <a 
                    href="{{ route('admin.reports') }}" 
                    title="Laporan"
                    @if($isActive) aria-current="page" data-sidebar-active="true" @endif
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                    :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                >
                    <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <span x-show="!isDesktop || sidebarOpen" class="truncate">Laporan</span>
                </a>

                <!-- Owner Only: Analytics -->
                @if(auth()->check() && auth()->user()->isOwner())
                    @php $isActive = request()->routeIs('admin.analytics*'); @endphp
                    <a 
                        href="{{ route('admin.analytics') }}" 
                        title="Analitik Bisnis"
                        @if($isActive) aria-current="page" data-sidebar-active="true" @endif
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                        :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                    >
                        <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 8v8m-4-5v5m-4-2v2m-2 4h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        <span x-show="!isDesktop || sidebarOpen" class="truncate">Analitik Bisnis</span>
                        
                    </a>
                @endif

                @php $isActive = request()->routeIs('admin.notifications*'); @endphp
                <a 
                    href="{{ route('admin.notifications') }}" 
                    title="Notifikasi"
                    @if($isActive) aria-current="page" data-sidebar-active="true" @endif
                    class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                    :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                >
                    <div class="relative shrink-0 flex items-center justify-center">
                        <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                        </svg>
                        @if($newAdminNotifications > 0)
                            <span 
                                x-show="isDesktop && !sidebarOpen" 
                                x-cloak
                                data-admin-notification-badge
                                class="absolute -top-1.5 -right-2 min-w-[16px] h-4 px-1 rounded-full bg-brand-accent text-brand-primary text-[10px] font-extrabold flex items-center justify-center ring-1 ring-surface-inverse shadow-none tabular-nums leading-none pointer-events-none select-none"
                                title="{{ $newAdminNotifications }} notifikasi belum dibaca"
                            >
                                {{ $newAdminNotifications > 99 ? '99+' : $newAdminNotifications }}
                            </span>
                        @endif
                    </div>
                    <span x-show="!isDesktop || sidebarOpen" class="truncate">Notifikasi</span>
                    @if($newAdminNotifications > 0)
                        <span 
                            x-show="!isDesktop || sidebarOpen" 
                            data-admin-notification-badge
                            class="ml-auto rounded-sm bg-brand-accent px-1.5 py-0.5 text-xs font-bold text-brand-primary shadow-none tabular-nums" 
                            title="{{ $newAdminNotifications }} notifikasi belum dibaca"
                        >
                            {{ $newAdminNotifications > 99 ? '99+' : $newAdminNotifications }}
                        </span>
                    @endif
                </a>

                <!-- Owner Only: Audit Log, Users, Settings -->
                @if(auth()->check() && auth()->user()->isOwner())
                    @php $isActive = request()->routeIs('admin.audit.logs*'); @endphp
                    <a 
                        href="{{ route('admin.audit.logs') }}" 
                        title="Catatan Aktivitas"
                        @if($isActive) aria-current="page" data-sidebar-active="true" @endif
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                        :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                    >
                        <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <span x-show="!isDesktop || sidebarOpen" class="truncate">Catatan Aktivitas</span>
                        
                    </a>

                    @php $isActive = request()->routeIs('admin.users*'); @endphp
                    <a 
                        href="{{ route('admin.users') }}" 
                        title="Akun Staf"
                        @if($isActive) aria-current="page" data-sidebar-active="true" @endif
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                        :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                    >
                        <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                        </svg>
                        <span x-show="!isDesktop || sidebarOpen" class="truncate">Akun Staf</span>
                        
                    </a>

                    @php $isActive = request()->routeIs('admin.settings'); @endphp
                    <a 
                        href="{{ route('admin.settings') }}" 
                        title="Pengaturan Klinik"
                        @if($isActive) aria-current="page" data-sidebar-active="true" @endif
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                        :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                    >
                        <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                        <span x-show="!isDesktop || sidebarOpen" class="truncate">Pengaturan Klinik</span>
                        
                    </a>

                    @php $isActive = request()->routeIs('admin.settings.whatsapp*'); @endphp
                    <a 
                        href="{{ route('admin.settings.whatsapp') }}" 
                        title="Template WhatsApp"
                        @if($isActive) aria-current="page" data-sidebar-active="true" @endif
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                        :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                    >
                        <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path>
                        </svg>
                        <span x-show="!isDesktop || sidebarOpen" class="truncate">Template WhatsApp</span>
                        
                    </a>

                    @php $isActive = request()->routeIs('admin.settings.loyalty*'); @endphp
                    <a 
                        href="{{ route('admin.settings.loyalty') }}" 
                        title="Aturan Poin"
                        @if($isActive) aria-current="page" data-sidebar-active="true" @endif
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                        :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                    >
                        <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span x-show="!isDesktop || sidebarOpen" class="truncate">Aturan Poin</span>
                        
                    </a>

                    @php $isActive = request()->is('kpi*'); @endphp
                    <a 
                        href="{{ route('kpi.dashboard') }}" 
                        title="Modul KPI Klinik"
                        class="flex items-center gap-2.5 px-2.5 py-2 rounded-md transition-colors border-l-[3px] {{ $isActive ? 'bg-surface-raised/20 text-text-inverse font-bold border-brand-accent shadow-none' : 'border-transparent text-text-inverse/90 hover:bg-surface-raised/10 hover:text-text-inverse font-medium' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                        :class="{ 'justify-center px-0': isDesktop && !sidebarOpen }"
                    >
                        <svg class="w-5 h-5 {{ $isActive ? 'text-brand-accent' : 'text-text-inverse/80' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                        <span x-show="!isDesktop || sidebarOpen" class="truncate">Modul KPI (Owner)</span>
                    </a>
                @endif
            </div>
        </div>
    </nav>

    <!-- Bottom Admin Profile with Logout Button -->
    <div class="p-3 border-t border-border-default/20 flex items-center justify-between gap-2 shrink-0 overflow-hidden bg-surface-inverse">
        <a 
            href="{{ route('admin.profile') }}" 
            class="flex items-center gap-2.5 min-w-0 group cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus rounded-md p-1"
            :class="{ 'justify-center w-full': isDesktop && !sidebarOpen }"
            title="Pengaturan Profil Saya"
        >
            @if(auth()->user()?->avatar)
                <img 
                    src="{{ auth()->user()->avatar }}" 
                    alt="{{ auth()->user()->name }}" 
                    class="w-7 h-7 rounded-full object-cover border border-border-default shrink-0" loading="lazy" decoding="async"
                />
            @else
                <div class="w-7 h-7 rounded-full {{ auth()->user()?->isOwner() ? 'bg-brand-accent text-brand-primary font-bold' : 'bg-surface-raised text-brand-primary font-semibold' }} flex items-center justify-center text-xs shrink-0">
                    <span>{{ strtoupper(substr(auth()->user()?->name ?? 'A', 0, 1)) }}</span>
                </div>
            @endif
            <div x-show="!isDesktop || sidebarOpen" class="text-xs min-w-0 truncate">
                <p class="font-semibold text-text-inverse truncate group-hover:text-brand-accent transition-colors">{{ auth()->user()?->name ?? 'Staf Admin' }}</p>
                <p class="text-xs text-brand-accent/90 font-medium capitalize">
                    {{ auth()->user()?->isOwner() ? 'Akses Owner' : 'Staf Admin' }}
                </p>
            </div>
        </a>

        <div x-show="!isDesktop || sidebarOpen" class="flex items-center gap-1 shrink-0">
            <a 
                href="{{ route('home') }}" 
                title="Lihat Website Publik" 
                class="p-1.5 text-text-inverse/70 hover:text-text-inverse hover:bg-surface-raised/10 rounded-md transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                </svg>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="inline">
                @csrf
                <button 
                    type="submit" 
                    title="Keluar / Logout" 
                    class="p-1.5 text-text-inverse/70 hover:text-status-danger hover:bg-surface-raised/10 rounded-md transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                >
                    <x-ui.icon name="log-out" size="xs" />
                </button>
            </form>
        </div>
    </div>
</aside>

<!-- Sidebar Scroll Persistence Script -->
<script>
    (function() {
        try {
            const nav = document.getElementById('admin-sidebar-nav');
            if (!nav) return;

            const savedScroll = sessionStorage.getItem('admin_sidebar_scroll');
            if (savedScroll !== null) {
                nav.scrollTop = parseInt(savedScroll, 10);
            } else {
                const activeItem = nav.querySelector('[data-sidebar-active="true"]') || nav.querySelector('[aria-current="page"]');
                if (activeItem) {
                    activeItem.scrollIntoView({ block: 'nearest', inline: 'nearest' });
                }
            }

            requestAnimationFrame(function() {
                if (nav && savedScroll !== null) {
                    nav.scrollTop = parseInt(savedScroll, 10);
                }
            });

            nav.addEventListener('scroll', function() {
                sessionStorage.setItem('admin_sidebar_scroll', nav.scrollTop);
            }, { passive: true });

            nav.addEventListener('click', function(e) {
                const link = e.target.closest('a');
                if (link) {
                    sessionStorage.setItem('admin_sidebar_scroll', nav.scrollTop);
                }
            });
        } catch (e) {
            console.warn('Sidebar scroll persistence error:', e);
        }
    })();
</script>
