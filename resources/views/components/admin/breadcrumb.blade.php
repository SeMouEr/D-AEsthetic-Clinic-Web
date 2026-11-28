@props([
    'items' => [],
])

@php
    $isKpiRoute = request()->routeIs('kpi.*');
    $rootUrl = $isKpiRoute ? route('kpi.dashboard') : route('admin.dashboard');
    $rootLabel = $isKpiRoute ? 'Beranda KPI' : 'Dashboard';

    if (empty($items)) {
        $routeName = request()->route() ? request()->route()->getName() : '';
        $defaultItems = [];

        if ($routeName && !in_array($routeName, ['admin.dashboard', 'kpi.dashboard'], true)) {
            $routeMap = [
                'admin.pos' => 'Kasir POS',
                'admin.bookings' => 'Reservasi Booking',
                'admin.bookings.show' => 'Detail Booking',
                'admin.orders' => 'Transaksi',
                'admin.orders.show' => 'Detail Transaksi',
                'admin.payments' => 'Pembayaran Booking',
                'admin.treatments.index' => 'Layanan Treatment',
                'admin.products.index' => 'Produk Skincare',
                'admin.inventory' => 'Stok & Inventaris',
                'admin.events.index' => 'Promo & Pengumuman',
                'admin.memberships' => 'Data Member',
                'admin.memberships.show' => 'Detail Member',
                'admin.customers.show' => 'Detail Member',
                'admin.points' => 'Riwayat Poin',
                'admin.hero-slides.index' => 'Banner Beranda',
                'admin.team-members.index' => 'Tim & Dokter',
                'admin.gallery.index' => 'Galeri',
                'admin.testimonials.index' => 'Ulasan Pasien',
                'admin.faq.index' => 'FAQ',
                'admin.reports' => 'Laporan',
                'admin.analytics' => 'Analitik Bisnis',
                'admin.notifications' => 'Notifikasi',
                'admin.audit.logs' => 'Catatan Aktivitas',
                'admin.users' => 'Akun Staf',
                'admin.settings' => 'Pengaturan Umum',
                'admin.settings.whatsapp' => 'Template WhatsApp',
                'admin.settings.loyalty' => 'Aturan Poin & Member',
                'kpi.sheet' => 'Isi KPI Triwulan',
                'kpi.revenue' => 'Pendapatan Bulanan',
                'kpi.reward' => 'Tunjangan & Slip',
                'kpi.panduan' => 'Panduan Lengkap KPI',
                'kpi.password' => 'Akun & Password',
            ];

            $label = $routeMap[$routeName] ?? ucwords(str_replace(['admin.', 'kpi.', 'customers', '.', '-', '_'], ['', '', 'members', ' ', ' ', ' '], $routeName));
            $defaultItems[] = ['label' => $label, 'url' => null];
        }
        $items = $defaultItems;
    } elseif ($isKpiRoute && isset($items[0]['url']) && $items[0]['url'] === route('kpi.dashboard')) {
        array_shift($items);
    }
@endphp

<nav aria-label="Breadcrumb" class="flex items-center text-xs text-text-secondary">
    <ol class="flex items-center flex-wrap gap-1.5 leading-none">
        <li>
            <a 
                href="{{ $rootUrl }}" 
                class="inline-flex items-center gap-1 text-text-secondary hover:text-brand-primary transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-brand-primary rounded-sm"
                title="{{ $rootLabel }}"
            >
                <x-ui.icon name="home" size="2xs" />
                <span>{{ $rootLabel }}</span>
            </a>
        </li>

        @foreach($items as $item)
            <li class="flex items-center gap-1.5">
                <span class="text-border-control text-xs" aria-hidden="true">/</span>
                @if(!empty($item['url']) && !$loop->last)
                    <a 
                        href="{{ $item['url'] }}" 
                        class="text-text-secondary hover:text-brand-primary transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-brand-primary rounded-sm"
                    >
                        {{ $item['label'] }}
                    </a>
                @else
                    <span class="font-medium text-text-primary" aria-current="page">
                        {{ $item['label'] }}
                    </span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
