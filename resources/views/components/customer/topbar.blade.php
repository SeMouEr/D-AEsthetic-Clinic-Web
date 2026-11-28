@props([
    'title' => null,
])

@php
    $currentUser = auth()->user();
    $unreadCustomerNotifications = $currentUser?->notifications()->whereNull('read_at')->count() ?? 0;
    $patientName = $currentUser?->name ?? 'Pasien';
    $firstInitial = strtoupper(mb_substr($patientName, 0, 1));
    $avatarUrl = $currentUser?->avatar_url ? (str_starts_with($currentUser->avatar_url, 'http') ? $currentUser->avatar_url : asset('storage/' . $currentUser->avatar_url)) : null;
    $tier = $currentUser?->tier ?? 'Member';

    $portalNavLinks = [
        ['label' => 'Beranda', 'route' => 'customer.home', 'match' => ['customer.home'], 'icon' => 'home'],
        ['label' => 'Booking', 'route' => 'customer.bookings', 'match' => ['customer.bookings*', 'customer.booking.*'], 'icon' => 'calendar-days'],
        ['label' => 'Jelajah', 'route' => 'customer.catalog', 'match' => ['customer.catalog*', 'customer.events*'], 'icon' => 'sparkles'],
        ['label' => 'Poin', 'route' => 'customer.points', 'match' => ['customer.points*', 'customer.membership*', 'customer.member*'], 'icon' => 'trophy'],
        ['label' => 'Profil', 'route' => 'customer.profile', 'match' => ['customer.profile*', 'account.security*'], 'icon' => 'user'],
    ];
@endphp

<header class="sticky top-0 z-40 bg-surface-raised border-b border-border-default transition-colors">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3 sm:gap-4">
        {{-- Kiri: Brand Logo Klinik & Badge Portal Pasien --}}
        <div class="flex items-center gap-2.5 sm:gap-4 min-w-0">
            <a 
                href="{{ route('customer.home') }}" 
                class="flex items-center gap-2.5 group shrink-0 rounded-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                aria-label="Beranda Portal Pasien D'AEsthetic Clinic"
            >
                <img 
                    src="{{ $clinicContact['logo_url'] ?? asset("images/logo/Logo D'AEsthetic Clinic - Icon Only.png") }}" 
                    alt="Logo D'AEsthetic Clinic" 
                    class="h-9 w-9 sm:h-10 sm:w-10 shrink-0 object-contain"
                 loading="eager" fetchpriority="high" decoding="async">
                <div class="flex flex-col whitespace-nowrap">
                    <span class="font-sans font-bold text-base sm:text-lg text-brand-primary tracking-tight leading-none group-hover:text-brand-secondary transition-colors">
                        {{ $clinicContact['brand_name'] ?? "D'AEsthetic Clinic" }}
                    </span>
                    <span class="text-xs sm:text-xs font-medium tracking-wider text-text-tertiary leading-tight mt-0.5">
                        {{ $clinicContact['tagline'] ?? 'by dr. Eny' }}
                    </span>
                </div>
            </a>

            @if(request()->routeIs('booking*'))
                <a 
                    href="{{ route('customer.home') }}" 
                    class="inline-flex items-center gap-1 sm:gap-1.5 px-2.5 py-1 text-xs font-semibold text-brand-primary hover:text-brand-secondary bg-surface hover:bg-surface-muted rounded-md border border-border-default transition-colors shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                    title="Kembali ke Beranda Portal Pasien"
                >
                    <x-ui.icon name="arrow-left" size="2xs" />
                    <span class="hidden sm:inline">Kembali ke Portal</span>
                    <span class="sm:hidden">Portal</span>
                </a>
            @endif
        </div>

        {{-- Tengah: Top Navigation 5 Item pada Layar Desktop & Tablet (>=768px, Guide §9.2) --}}
        @if(!request()->routeIs('booking*'))
            <nav aria-label="Navigasi utama portal pasien" class="hidden md:flex items-center gap-1 lg:gap-1.5">
                @foreach ($portalNavLinks as $item)
                    @php($isActive = request()->routeIs(...$item['match']))
                    <a
                        href="{{ route($item['route']) }}"
                        class="px-2.5 lg:px-3 py-1.5 rounded-md text-xs font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary {{ $isActive ? 'text-brand-primary font-semibold bg-surface border border-border-default' : 'text-text-secondary hover:text-text-primary hover:bg-surface-muted' }}"
                        aria-current="{{ $isActive ? 'page' : 'false' }}"
                    >
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
        @endif

        {{-- Kanan: Aksi Cepat, Lonceng Notifikasi, Identitas Pasien, Logout --}}
        <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
            {{-- Shortcut Website Utama (Hanya Desktop & Tablet Lebar) --}}
            <a 
                href="{{ route('home') }}" 
                target="_blank" 
                rel="noopener noreferrer" 
                class="hidden lg:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-sm text-xs font-medium text-text-secondary hover:text-text-primary hover:bg-surface-muted border border-border-subtle transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                title="Buka Website Utama di tab baru"
            >
                <x-ui.icon name="external-link" size="xs" />
                <span>Web Utama</span>
            </a>

            {{-- Lonceng Notifikasi Pasien --}}
            <a 
                href="{{ route('customer.notifications') }}" 
                class="inline-flex items-center justify-center min-w-[40px] min-h-[40px] w-10 h-10 rounded-md text-text-secondary hover:text-brand-primary hover:bg-surface-muted transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary {{ request()->routeIs('customer.notifications*') ? 'bg-surface-muted text-brand-primary' : '' }}"
                title="Notifikasi Pasien"
                aria-label="Notifikasi Pasien{{ $unreadCustomerNotifications > 0 ? ', ' . $unreadCustomerNotifications . ' belum dibaca' : '' }}"
            >
                <span class="relative inline-flex items-center justify-center">
                    <x-ui.icon name="bell" size="md" class="text-text-secondary group-hover:text-brand-primary" />
                    @if($unreadCustomerNotifications > 0)
                        <span 
                            class="absolute -top-1.5 -right-2 flex h-4 min-w-4 items-center justify-center rounded-full bg-accent px-1 text-[9px] font-bold text-brand-primary ring-2 ring-surface-raised tabular-nums shadow-none" 
                            aria-hidden="true"
                        >
                            {{ $unreadCustomerNotifications > 99 ? '99+' : $unreadCustomerNotifications }}
                        </span>
                    @endif
                </span>
            </a>

            {{-- Pemisah Visual --}}
            <div class="hidden sm:block h-5 w-px bg-border-subtle" aria-hidden="true"></div>

            {{-- Identitas & Profil Pasien --}}
            <a 
                href="{{ route('customer.profile') }}" 
                class="flex items-center gap-2 pl-1 pr-2 py-1 rounded-sm hover:bg-surface-muted border border-transparent hover:border-border-subtle transition-colors group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary {{ request()->routeIs('customer.profile*') ? 'bg-surface-muted border-border-subtle' : '' }}"
                title="Buka Profil Saya"
            >
                @if($avatarUrl)
                    <img 
                        src="{{ $avatarUrl }}" 
                        alt="{{ $patientName }}" 
                        class="h-8 w-8 rounded-full object-cover border border-border-default shrink-0"
                     loading="lazy" decoding="async">
                @else
                    <div class="h-8 w-8 rounded-full bg-brand-primary text-text-inverse flex items-center justify-center text-xs font-semibold shrink-0">
                        {{ $firstInitial }}
                    </div>
                @endif
                <div class="hidden sm:flex flex-col min-w-0 text-left">
                    <span class="text-xs font-semibold text-brand-primary truncate max-w-[110px] leading-tight">
                        {{ $patientName }}
                    </span>
                    <span class="text-xs font-medium text-text-tertiary leading-tight">
                        {{ $tier }}
                    </span>
                </div>
            </a>

            {{-- Logout Form --}}
            <form method="POST" action="{{ route('logout') }}" class="inline">
                @csrf
                <button
                    type="submit"
                    class="min-w-[40px] min-h-[40px] w-10 h-10 inline-flex items-center justify-center text-text-secondary hover:text-text-primary hover:bg-surface-muted rounded-md transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary"
                    title="Keluar dari akun (Logout)"
                    aria-label="Logout"
                >
                    <x-ui.icon name="log-out" size="sm" />
                </button>
            </form>
        </div>
    </div>
</header>
