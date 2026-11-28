<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? ("Operational Admin Console — " . ($clinicContact['name'] ?? "D'AEsthetic Clinic by dr. Eny")) }}</title>
    
    <!-- Favicon / Brand Tab Icon -->
    <link rel="icon" type="image/png" href="{{ $clinicContact['favicon_url'] ?? asset('images/logo/Icon Thumbnail.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ $clinicContact['favicon_url'] ?? asset('favicon-32x32.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ $clinicContact['favicon_url'] ?? asset('favicon-16x16.png') }}?v=2">
    <link rel="shortcut icon" href="{{ $clinicContact['favicon_url'] ?? asset('favicon.ico') }}?v=2">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ $clinicContact['favicon_url'] ?? asset('apple-touch-icon.png') }}?v=2">

    @fonts(['body', 'display'])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @media print {
            /* Sembunyikan seluruh navigasi, sidebar, topbar, modal dan tombol admin saat cetak struk */
            aside,
            header,
            nav,
            .skip-link,
            [role="navigation"],
            [class*="sidebar"],
            [class*="topbar"],
            .print\:hidden,
            .print-hidden,
            .no-print {
                display: none !important;
            }

            body {
                background: #ffffff !important;
                color: #1F3D57 !important;
                margin: 0 !important;
                padding: 0 !important;
                display: block !important;
                min-height: auto !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            #main-content {
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
                width: 100% !important;
                display: block !important;
            }

            .print\:border-none {
                border: none !important;
            }

            .print\:shadow-none {
                box-shadow: none !important;
            }

            .print\:p-0 {
                padding: 0 !important;
            }

            .print\:bg-surface-raised {
                background-color: #ffffff !important;
            }

            @page {
                margin: 1cm;
                size: auto;
            }
        }
    </style>
</head>
<body 
    x-data="{ 
        isDesktop: window.innerWidth >= 1024,
        sidebarOpen: window.innerWidth >= 1280 
            ? (localStorage.getItem('admin-sidebar-open') !== '0') 
            : (window.innerWidth >= 1024 ? (localStorage.getItem('admin-sidebar-open') === '1') : false),
        userRole: '{{ auth()->user()?->role ?? 'admin' }}',
        toggleSidebar() {
            this.sidebarOpen = !this.sidebarOpen;
            if (this.isDesktop) {
                localStorage.setItem('admin-sidebar-open', this.sidebarOpen ? '1' : '0');
            }
        },
        closeSidebar() {
            this.sidebarOpen = false;
            if (this.isDesktop) {
                localStorage.setItem('admin-sidebar-open', '0');
            }
        },
        openSidebar() {
            this.sidebarOpen = true;
            if (this.isDesktop) {
                localStorage.setItem('admin-sidebar-open', '1');
            }
        },
        handleResize() {
            const wasDesktop = this.isDesktop;
            this.isDesktop = window.innerWidth >= 1024;
            if (!wasDesktop && this.isDesktop) {
                this.sidebarOpen = localStorage.getItem('admin-sidebar-open') !== '0';
            } else if (wasDesktop && !this.isDesktop) {
                this.sidebarOpen = false;
            }
        }
    }" 
    @resize.window.debounce.100ms="handleResize()"
    @keydown.escape.window="if (!isDesktop && sidebarOpen) closeSidebar()"
    class="bg-surface text-text-primary min-h-screen flex font-sans antialiased selection:bg-selection overflow-x-clip"
>
    <!-- Accessible Skip Link (Guide §11) -->
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    <!-- Admin Sidebar with Collapsible State (232px / 64px / Drawer) -->
    <x-admin.sidebar />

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

    <!-- Main Container -->
    <div class="flex-1 flex flex-col min-w-0 w-full overflow-x-clip">
        <!-- Topbar with Search, Breadcrumb, Notifications, Profile -->
        <x-admin.topbar />

        <!-- Main Workspace -->
        <main id="main-content" class="flex-1 px-4 sm:px-6 lg:px-8 py-5 sm:py-6 lg:py-8 w-full min-w-0 focus:outline-none" tabindex="-1">
            @yield('content')
            {{ $slot ?? '' }}
        </main>
    </div>

    <x-ui.action-dialog />
</body>
</html>
