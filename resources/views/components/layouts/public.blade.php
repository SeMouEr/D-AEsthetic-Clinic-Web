<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? ($clinicContact['seo_meta_title'] ?? "D'AEsthetic Clinic by dr. Eny — Clean & Modern Aesthetic Clinic") }}</title>
    <meta name="description" content="{{ $clinicContact['seo_meta_description'] ?? "Website Resmi D'AEsthetic Clinic by dr. Eny. Perawatan estetika medis modern, terpercaya, dan elegan." }}">
    
    <!-- Favicon / Brand Tab Icon -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ $clinicContact['favicon_url'] ?? asset('images/logo/Icon Thumbnail.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ $clinicContact['favicon_url'] ?? asset('favicon-32x32.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ $clinicContact['favicon_url'] ?? asset('favicon-16x16.png') }}?v=2">
    <link rel="shortcut icon" href="{{ $clinicContact['favicon_url'] ?? asset('favicon.ico') }}?v=2">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ $clinicContact['favicon_url'] ?? asset('apple-touch-icon.png') }}?v=2">

    @fonts(['body', 'display'])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
@php
    $isCustomerPortal = request()->routeIs('customer.*', 'account.*');
    $isCustomerBooking = request()->routeIs('booking*') && auth()->check();
@endphp
<body class="bg-surface text-text-primary min-h-screen flex flex-col font-sans selection:bg-selection overflow-x-clip">
    <!-- Accessible Skip Link (Guide §11) -->
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    <!-- Navbar / Topbar Routing: -->
    {{-- Saat pasien terautentikasi melakukan booking, tampilkan Topbar Portal Pasien yang fokus --}}
    @if($isCustomerBooking)
        <x-customer.topbar />
    @elseif(! $isCustomerPortal)
        <x-public.navbar />
    @endif

    <!-- Main Content Body -->
    <main id="main-content" class="flex-1 w-full focus:outline-none" tabindex="-1">
        @yield('content')
    </main>

    <!-- Footer Component: Omitted on Booking flow, Mini Footer in Customer Portal, Full Marketing Footer on Public Website -->
    @if(request()->routeIs('booking*'))
        {{-- Booking wizard is a focused conversion flow: no marketing footer --}}
    @elseif($isCustomerPortal)
        <x-customer.mini-footer />
    @else
        <x-public.footer />
    @endif

    <!-- Auth Modal (Login & Register overlay — available on every public page) -->
    <x-public.auth-modal />

    <!-- Floating Action Buttons (Scroll to Top & WhatsApp - only on public marketing pages, not on booking) -->
    @if(! $isCustomerPortal && ! request()->routeIs('booking*'))
        <x-public.floating-action-buttons />
    @endif

    @stack('modals')
    @stack('scripts')

    <x-ui.action-dialog />

    <script>
        // Ensure bfcache (back/forward navigation) always reflects current auth session
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });
    </script>
</body>
</html>
