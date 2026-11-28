<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? "Modul KPI — D'AEsthetic Clinic by dr. Eny" }}</title>
    
    <!-- Favicon / Brand Tab Icon -->
    <link rel="icon" type="image/png" href="{{ $clinicContact['favicon_url'] ?? asset('images/logo/Icon Thumbnail.png') }}?v=2">
    <link rel="shortcut icon" href="{{ $clinicContact['favicon_url'] ?? asset('favicon.ico') }}?v=2">

    @fonts(['body', 'display'])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body 
    x-data="{ 
        isDesktop: window.innerWidth >= 1024,
        sidebarOpen: window.innerWidth >= 1280 
            ? (localStorage.getItem('kpi-sidebar-open') !== '0') 
            : (window.innerWidth >= 1024 ? (localStorage.getItem('kpi-sidebar-open') === '1') : false),
        userRole: '{{ auth()->user()?->role ?? 'karyawan' }}',
        toggleSidebar() {
            this.sidebarOpen = !this.sidebarOpen;
            if (this.isDesktop) {
                localStorage.setItem('kpi-sidebar-open', this.sidebarOpen ? '1' : '0');
            }
        },
        closeSidebar() {
            this.sidebarOpen = false;
            if (this.isDesktop) {
                localStorage.setItem('kpi-sidebar-open', '0');
            }
        },
        openSidebar() {
            this.sidebarOpen = true;
            if (this.isDesktop) {
                localStorage.setItem('kpi-sidebar-open', '1');
            }
        },
        handleResize() {
            const wasDesktop = this.isDesktop;
            this.isDesktop = window.innerWidth >= 1024;
            if (!wasDesktop && this.isDesktop) {
                this.sidebarOpen = localStorage.getItem('kpi-sidebar-open') !== '0';
            } else if (wasDesktop && !this.isDesktop) {
                this.sidebarOpen = false;
            }
        }
    }" 
    @resize.window.debounce.100ms="handleResize()"
    @keydown.escape.window="if (!isDesktop && sidebarOpen) closeSidebar()"
    class="bg-surface text-text-primary min-h-screen lg:h-screen lg:overflow-hidden flex font-sans antialiased selection:bg-selection overflow-x-clip"
>
    <!-- Accessible Skip Link (Guide §11) -->
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    <!-- KPI Sidebar with Collapsible State (232px / 64px / Drawer) -->
    <x-kpi.sidebar />

    <!-- Backdrop for Mobile / Tablet Navigation Drawer -->
    <div 
        x-show="!isDesktop && sidebarOpen" 
        @click="closeSidebar()" 
        class="fixed inset-0 bg-text-primary/40 z-40 lg:hidden"
        x-transition:enter="ease-out duration-180"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-out duration-120"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        x-cloak
    ></div>

    <!-- Main Container (Independent Vertical Scroll on Desktop) -->
    <div id="kpi-main-scroll" class="flex-1 flex flex-col min-w-0 w-full lg:h-full lg:min-h-0 lg:overflow-y-auto lg:overscroll-contain overflow-x-clip">
        <!-- Topbar with Search, Breadcrumb, Profile -->
        <x-admin.topbar />

        <!-- Main Workspace -->
        <main id="main-content" class="flex-1 px-4 sm:px-6 lg:px-8 py-5 sm:py-6 lg:py-8 w-full min-w-0 focus:outline-none" tabindex="-1">
            @if(session('success'))
                <div class="mb-5 rounded-md border border-success/30 bg-success-subtle p-3.5 text-xs sm:text-sm text-success flex items-center gap-2.5">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('warning'))
                <div class="mb-5 rounded-md border border-warning/30 bg-warning-subtle p-3.5 text-xs sm:text-sm text-warning flex items-center gap-2.5">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span>{{ session('warning') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-5 rounded-md border border-danger/30 bg-danger-subtle p-3.5 text-xs sm:text-sm text-danger flex items-center gap-2.5">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @yield('content')
            {{ $slot ?? '' }}
        </main>
    </div>

    {{-- Panduan KPI Drawer --}}
    <x-ui.drawer id="kpi-guide" title="Buku Panduan Modul KPI" side="right">
        <x-kpi.guide-content />
    </x-ui.drawer>

    <x-ui.action-dialog />
</body>
</html>
