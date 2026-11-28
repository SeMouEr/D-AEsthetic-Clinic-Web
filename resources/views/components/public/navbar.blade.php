@props([
    'active' => null,
])

@php
    $currentRoute = request()->route() ? request()->route()->getName() : '';
    $isHome = $active === 'home' || request()->routeIs('home');
    $isTreatments = $active === 'treatments' || request()->routeIs('treatments.*');
    $isProducts = $active === 'products' || request()->routeIs('products.*');
    $isEvents = $active === 'events' || request()->routeIs('events.*');
    $isGallery = $active === 'gallery' || request()->routeIs('gallery.*');
    $isFaq = $active === 'faq' || request()->routeIs('faq.*');
    $isMembership = $active === 'membership' || request()->routeIs('membership.*');
    $isAbout = $active === 'about' || request()->routeIs('about.*');
    $isCustomerPortal = request()->routeIs('customer.*', 'account.*');
@endphp

<header x-data="{ menuOpen: false }" @keydown.escape.window="menuOpen = false" @resize.window="if (window.innerWidth >= 1280) menuOpen = false" class="public-header sticky top-0 z-40 bg-surface-raised border-b border-border-subtle transition-colors">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 sm:h-20 flex items-center justify-between gap-4">
        <!-- Brand Logo (Always clearly visible on Mobile & Desktop) -->
        <a href="{{ route('home') }}" class="flex items-center gap-2.5 group shrink-0" @click="menuOpen = false">
            <img src="{{ $clinicContact['logo_url'] ?? asset("images/logo/Logo D'AEsthetic Clinic - Icon Only.png") }}" alt="{{ $clinicContact['full_name'] ?? $clinicContact['name'] ?? "D'AEsthetic Clinic" }}" class="h-9 w-9 sm:h-11 sm:w-11 shrink-0 object-contain" loading="eager" fetchpriority="high" decoding="async">
            <div class="flex flex-col whitespace-nowrap">
                <span class="font-display font-bold text-base sm:text-lg text-brand-primary tracking-tight leading-none group-hover:text-brand-secondary transition-colors">{{ $clinicContact['brand_name'] ?? $clinicContact['name'] ?? "D'AEsthetic Clinic" }}</span>
                <span class="text-xs sm:text-xs font-medium tracking-wider text-text-tertiary leading-tight mt-0.5">{{ $clinicContact['tagline'] ?? 'by dr. Eny' }}</span>
            </div>
        </a>

        <!-- Desktop Navigation Links (Hidden on Mobile) -->
        <nav aria-label="Navigasi utama" class="hidden xl:flex items-center gap-5 whitespace-nowrap text-sm font-medium text-text-secondary">
            <a href="{{ route('home') }}" class="py-1 transition-colors hover:text-brand-primary {{ $isHome ? 'text-brand-primary font-semibold border-b-2 border-brand-primary' : '' }}">Beranda</a>
            <a href="{{ route('treatments.index') }}" class="py-1 transition-colors hover:text-brand-primary {{ $isTreatments ? 'text-brand-primary font-semibold border-b-2 border-brand-primary' : '' }}">Treatment</a>
            <a href="{{ route('products.index') }}" class="py-1 transition-colors hover:text-brand-primary {{ $isProducts ? 'text-brand-primary font-semibold border-b-2 border-brand-primary' : '' }}">Produk</a>
            <a href="{{ route('events.index') }}" class="py-1 transition-colors hover:text-brand-primary {{ $isEvents ? 'text-brand-primary font-semibold border-b-2 border-brand-primary' : '' }}">Promo & Pengumuman</a>
            <a href="{{ route('gallery.index') }}" class="py-1 transition-colors hover:text-brand-primary {{ $isGallery ? 'text-brand-primary font-semibold border-b-2 border-brand-primary' : '' }}">Galeri</a>
            <a href="{{ route('faq.index') }}" class="py-1 transition-colors hover:text-brand-primary {{ $isFaq ? 'text-brand-primary font-semibold border-b-2 border-brand-primary' : '' }}">FAQ</a>
            <a href="{{ route('membership.index') }}" class="py-1 transition-colors hover:text-brand-primary {{ $isMembership ? 'text-brand-primary font-semibold border-b-2 border-brand-primary' : '' }}">Membership</a>
            <a href="{{ route('about.index') }}" class="py-1 transition-colors hover:text-brand-primary {{ $isAbout ? 'text-brand-primary font-semibold border-b-2 border-brand-primary' : '' }}">Tentang</a>
        </nav>

        <!-- Right Side: Desktop CTAs (Hidden on Mobile) & Mobile Menu Button -->
        <div class="flex shrink-0 items-center gap-2 sm:gap-3">
            <div class="hidden min-[1440px]:block">
                <x-ui.button variant="primary" size="sm" iconRight="arrow-right" href="{{ route('booking') }}">
                    Reservasi Jadwal
                </x-ui.button>
            </div>
            @auth
                @php
                    $navUser = auth()->user();
                    $dashboardUrl = in_array($navUser->role, ['admin', 'owner'], true) 
                        ? route('admin.dashboard') 
                        : route('customer.home');
                    $dashboardLabel = in_array($navUser->role, ['admin', 'owner'], true) 
                        ? ($navUser->isOwner() ? 'Dashboard Owner' : 'Dashboard Admin') 
                        : 'Portal Pasien';
                @endphp
                <div class="hidden xl:flex items-center gap-2">
                    <x-ui.button variant="secondary" size="sm" iconLeft="user" href="{{ $dashboardUrl }}">
                        {{ $dashboardLabel }}
                    </x-ui.button>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <x-ui.button variant="secondary" size="sm" type="submit" iconLeft="log-out" title="Keluar / Logout">
                            Keluar
                        </x-ui.button>
                    </form>
                </div>
            @else
                <div class="hidden xl:block">
                    <x-ui.button
                        variant="secondary"
                        size="sm"
                        type="button"
                        iconLeft="user"
                        @click="$dispatch('open-auth-modal', { panel: 'login' })"
                    >
                        Masuk
                    </x-ui.button>
                </div>
            @endauth

            @if($isCustomerPortal)
                @php
                    $unreadCustomerNotifications = auth()->user()?->notifications()->whereNull('read_at')->count() ?? 0;
                @endphp
                <a
                    href="{{ route('customer.notifications') }}"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-md border border-border-default bg-surface text-text-primary transition hover:bg-surface-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                    title="Notifikasi"
                    aria-label="Notifikasi{{ $unreadCustomerNotifications > 0 ? ', '.$unreadCustomerNotifications.' belum dibaca' : '' }}"
                >
                    <span class="relative inline-flex items-center justify-center">
                        <x-ui.icon name="bell" size="md" />
                        @if($unreadCustomerNotifications > 0)
                            <span class="absolute -top-1.5 -right-2 flex h-4 min-w-4 items-center justify-center rounded-full bg-accent px-1 text-[9px] font-bold text-brand-primary ring-2 ring-surface-raised tabular-nums shadow-none">{{ $unreadCustomerNotifications > 99 ? '99+' : $unreadCustomerNotifications }}</span>
                        @endif
                    </span>
                </a>
            @else
                <!-- Hamburger Button (Mobile only on Public Pages) -->
                <button 
                    type="button" 
                    class="inline-flex h-10 w-10 items-center justify-center rounded-md border border-border-default bg-surface text-text-primary transition hover:bg-surface-muted hover:border-border-strong focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary xl:hidden cursor-pointer" 
                    @click="menuOpen = !menuOpen" 
                    :aria-expanded="menuOpen.toString()" 
                    aria-controls="mobile-navigation" 
                    :aria-label="menuOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi'"
                >
                    <svg x-show="!menuOpen" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" /></svg>
                    <svg x-cloak x-show="menuOpen" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" /></svg>
                </button>
            @endif
        </div>
    </div>
    @unless($isCustomerPortal)
        <div id="mobile-navigation" x-cloak x-show="menuOpen" x-transition:enter="transition ease-out duration-180" x-transition:enter-start="-translate-y-2 opacity-0" x-transition:enter-end="translate-y-0 opacity-100" x-transition:leave="transition ease-out duration-120" x-transition:leave-start="translate-y-0 opacity-100" x-transition:leave-end="-translate-y-2 opacity-0" class="absolute inset-x-0 top-full max-h-[calc(100dvh-4rem)] overflow-y-auto overscroll-contain border-t border-border-subtle bg-surface-raised shadow-overlay sm:max-h-[calc(100dvh-5rem)] xl:hidden">
            <nav aria-label="Navigasi seluler" class="max-w-7xl mx-auto grid gap-1 px-4 py-4 text-sm font-semibold text-text-primary">
                <a href="{{ route('home') }}" @click="menuOpen = false" class="rounded-md px-3 py-2.5 transition hover:bg-surface-muted hover:text-text-primary {{ $isHome ? 'bg-surface-muted text-brand-primary font-bold border-l-2 border-accent' : '' }}">Beranda</a>
                <a href="{{ route('treatments.index') }}" @click="menuOpen = false" class="rounded-md px-3 py-2.5 transition hover:bg-surface-muted hover:text-text-primary {{ $isTreatments ? 'bg-surface-muted text-brand-primary font-bold border-l-2 border-accent' : '' }}">Treatment</a>
                <a href="{{ route('products.index') }}" @click="menuOpen = false" class="rounded-md px-3 py-2.5 transition hover:bg-surface-muted hover:text-text-primary {{ $isProducts ? 'bg-surface-muted text-brand-primary font-bold border-l-2 border-accent' : '' }}">Produk Skincare</a>
                <a href="{{ route('events.index') }}" @click="menuOpen = false" class="rounded-md px-3 py-2.5 transition hover:bg-surface-muted hover:text-text-primary {{ $isEvents ? 'bg-surface-muted text-brand-primary font-bold border-l-2 border-brand-primary' : '' }}">Promo & Pengumuman</a>
                <a href="{{ route('gallery.index') }}" @click="menuOpen = false" class="rounded-md px-3 py-2.5 transition hover:bg-surface-muted hover:text-text-primary {{ $isGallery ? 'bg-surface-muted text-brand-primary font-bold border-l-2 border-accent' : '' }}">Galeri</a>
                <a href="{{ route('faq.index') }}" @click="menuOpen = false" class="rounded-md px-3 py-2.5 transition hover:bg-surface-muted hover:text-text-primary {{ $isFaq ? 'bg-surface-muted text-brand-primary font-bold border-l-2 border-accent' : '' }}">FAQ (Tanya Jawab)</a>
                <a href="{{ route('membership.index') }}" @click="menuOpen = false" class="rounded-md px-3 py-2.5 transition hover:bg-surface-muted hover:text-text-primary {{ $isMembership ? 'bg-surface-muted text-brand-primary font-bold border-l-2 border-accent' : '' }}">Membership</a>
                <a href="{{ route('about.index') }}" @click="menuOpen = false" class="rounded-md px-3 py-2.5 transition hover:bg-surface-muted hover:text-text-primary {{ $isAbout ? 'bg-surface-muted text-brand-primary font-bold border-l-2 border-accent' : '' }}">Tentang</a>
                <div class="mt-3 pt-3 border-t border-border-subtle flex flex-col gap-2">
                    <x-ui.button variant="primary" size="md" iconRight="arrow-right" href="{{ route('booking') }}" class="w-full justify-center">
                        Reservasi Jadwal
                    </x-ui.button>
                    <div class="grid grid-cols-1 min-[375px]:grid-cols-2 gap-2">
                        @auth
                            @php
                                $navUser = auth()->user();
                                $dashboardUrl = in_array($navUser->role, ['admin', 'owner'], true) 
                                    ? route('admin.dashboard') 
                                    : route('customer.home');
                                $dashboardLabel = in_array($navUser->role, ['admin', 'owner'], true) 
                                    ? ($navUser->isOwner() ? 'Dashboard Owner' : 'Dashboard Admin') 
                                    : 'Portal Pasien';
                            @endphp
                            <x-ui.button variant="secondary" size="md" iconLeft="user" href="{{ $dashboardUrl }}" class="w-full justify-center">
                                {{ $dashboardLabel }}
                            </x-ui.button>
                            <form method="POST" action="{{ route('logout') }}" class="w-full">
                                @csrf
                                <x-ui.button variant="secondary" size="md" type="submit" iconLeft="log-out" class="w-full justify-center">
                                    Keluar
                                </x-ui.button>
                            </form>
                        @else
                            <x-ui.button
                                variant="secondary"
                                size="md"
                                type="button"
                                iconLeft="user"
                                @click="menuOpen = false; $dispatch('open-auth-modal', { panel: 'login' })"
                                class="w-full col-span-full justify-center"
                            >
                                Masuk / Daftar
                            </x-ui.button>
                        @endauth
                    </div>
                </div>
            </nav>
        </div>
    @endunless
</header>
