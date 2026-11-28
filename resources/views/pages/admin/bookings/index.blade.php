@extends('layouts.admin')

@section('content')
    @php
        $hasModalErrors = $errors->hasAny(['customer', 'phone', 'user_id', 'treatments', 'date', 'time']);
        $initCustomerMode = (string) old('customer_type', 'auto');
        $initUserId = old('user_id', '');
        $initCustomerName = (string) old('customer', '');
        $initCustomerPhone = (string) old('phone', '');
    @endphp
    <div
        x-data="bookingCreateForm({
            showAddModal: @js($hasModalErrors),
            members: @js($members ?? []),
            initialCustomerMode: @js($initCustomerMode),
            initialUserId: @js($initUserId),
            initialCustomerName: @js($initCustomerName),
            initialCustomerPhone: @js($initCustomerPhone),
            treatments: @js($treatments->map(fn ($treatment) => [
                'id' => $treatment->id,
                'name' => $treatment->name,
                'price' => (float) $treatment->effective_price,
                'duration' => (int) ($treatment->duration_minutes ?: 60),
                'category' => $treatment->category_name,
                'image' => $treatment->image,
                'placeholder_image' => asset('images/placeholder/treatment.jpg'),
            ])->values()),
            products: @js(($products ?? collect())->map(fn ($product) => [
                'id' => $product->id,
                'name' => $product->name,
                'price' => (float) $product->effective_price,
                'duration' => 0,
                'stock' => (int) ($product->stock ?? 0),
                'category' => $product->category_name,
                'image' => $product->image,
                'placeholder_image' => asset('images/placeholder/product.jpg'),
            ])->values())
        })"
        class="space-y-6 max-w-7xl mx-auto"
    >
        {{-- 1. Header Operasional Booking --}}
        <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-border-subtle pb-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold font-sans text-text-primary tracking-tight">
                    Antrean &amp; Jadwal Booking Pasien
                </h1>
                <p class="text-xs sm:text-sm text-text-secondary mt-0.5">
                    Kelola seluruh reservasi jadwal konsultasi dan tindakan medis klinik secara live.
                </p>
            </div>
            <div>
                    <x-ui.button
                    variant="primary"
                    size="sm"
                    type="button"
                    @click="showAddModal = true; resetModal()"
                    iconLeft="plus"
                >
                    Tambah Booking Manual
                </x-ui.button>
            </div>
        </header>

        {{-- 2. Strip KPI Terpadu (C2 Spec: 1 Panel Bergaris dengan Pemisah Hairline) --}}
        <section aria-label="Ringkasan Antrean Booking">
            <div class="bg-surface-raised border border-border-default rounded-lg grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-border-default overflow-hidden">
                <div class="p-4 sm:p-5 flex flex-col justify-between">
                    <span class="text-xs font-medium text-text-secondary">Jadwal Hari Ini</span>
                    <div class="my-1">
                        <p data-admin-booking-metric="today" class="text-2xl sm:text-3xl font-bold font-sans tabular-nums text-text-primary tracking-tight">
                            {{ $countToday }}
                        </p>
                    </div>
                    <span class="text-xs text-text-tertiary">Pasien berkunjung hari ini</span>
                </div>

                <div class="p-4 sm:p-5 flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-text-secondary">Pending Review</span>
                        @if($countPending > 0)
                            <span class="w-2 h-2 rounded-full bg-warning" title="Perlu konfirmasi"></span>
                        @endif
                    </div>
                    <div class="my-1">
                        <p data-admin-booking-metric="pending" class="text-2xl sm:text-3xl font-bold font-sans tabular-nums text-text-primary tracking-tight">
                            {{ $countPending }}
                        </p>
                    </div>
                    <span class="text-xs text-text-tertiary">Perlu konfirmasi admin</span>
                </div>

                <div class="p-4 sm:p-5 flex flex-col justify-between">
                    <span class="text-xs font-medium text-text-secondary">Terkonfirmasi</span>
                    <div class="my-1">
                        <p data-admin-booking-metric="confirmed" class="text-2xl sm:text-3xl font-bold font-sans tabular-nums text-text-primary tracking-tight">
                            {{ $countConfirmed }}
                        </p>
                    </div>
                    <span class="text-xs text-text-tertiary">Siap dilayani terapis/dokter</span>
                </div>

                <div class="p-4 sm:p-5 flex flex-col justify-between">
                    <span class="text-xs font-medium text-text-secondary">Selesai (Completed)</span>
                    <div class="my-1">
                        <p data-admin-booking-metric="completed" class="text-2xl sm:text-3xl font-bold font-sans tabular-nums text-text-primary tracking-tight">
                            {{ $countCompleted }}
                        </p>
                    </div>
                    <span class="text-xs text-text-tertiary">Total seluruh tindakan tuntas</span>
                </div>
            </div>
        </section>

        {{-- Unified Container: Seamless Table with instant Filters and Sort By --}}
        <div 
            x-data="seamlessTable({ 
                perPage: 10, 
                defaultSort: '{{ request('sort', 'treatment_latest') }}',
                defaultSearch: '{{ addslashes(request('search', '')) }}',
                defaultStatus: '{{ request('status', 'all') }}',
                defaultCategory: '{{ request('treatment', '') }}',
                defaultPayment: '{{ request('payment', '') }}',
                defaultDate: '{{ request('date', 'all') }}',
                defaultDateFrom: '{{ request('date_from', '') }}',
                defaultDateTo: '{{ request('date_to', '') }}'
            })"
            class="space-y-4"
        >
            {{-- 3. Toolbar Pencarian & Filter (Instant Client-Side, Multi-Hari & Rentang Tanggal) --}}
            <div class="bg-surface-raised rounded-lg border border-border-default p-3.5 sm:p-4 space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 text-xs">
                    {{-- Input Pencarian --}}
                    <div class="lg:col-span-2 relative">
                        <x-ui.icon name="search" size="xs" class="text-text-tertiary absolute left-3 top-3" />
                        <input 
                            type="text" 
                            name="search"
                            x-model="searchQuery"
                            placeholder="Cari kode TRX, nama customer, HP, atau item..." 
                            class="w-full pl-9 pr-3 py-2 rounded-md border border-border-control bg-surface text-text-primary placeholder:text-text-tertiary focus:outline-none focus:ring-1 focus:ring-brand-primary text-base sm:text-xs min-h-[40px]"
                        />
                    </div>

                    {{-- Filter Tanggal --}}
                    <div>
                        <select x-model="selectedDate" class="w-full px-3 py-2 rounded-md border border-border-control bg-surface text-text-primary text-base sm:text-xs focus:outline-none focus:ring-1 focus:ring-brand-primary min-h-[40px] cursor-pointer">
                            <option value="all">Semua Tanggal</option>
                            <option value="today">Hari Ini</option>
                            <option value="yesterday">Kemarin</option>
                            <option value="tomorrow">Besok</option>
                            <option value="7d">7 Hari Terakhir</option>
                            <option value="30d">30 Hari Terakhir</option>
                            <option value="month">Bulan Ini</option>
                            <option value="week">Minggu Ini</option>
                            <option value="range">Rentang Tanggal</option>
                        </select>
                    </div>

                    {{-- Filter Treatment --}}
                    <div>
                        <select x-model="selectedCategory" class="w-full px-3 py-2 rounded-md border border-border-control bg-surface text-text-primary text-base sm:text-xs focus:outline-none focus:ring-1 focus:ring-brand-primary min-h-[40px] cursor-pointer">
                            <option value="">Semua Treatment</option>
                            @foreach($treatments as $tr)
                                <option value="{{ $tr->id }}">{{ $tr->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Status --}}
                    <div>
                        <select x-model="selectedStatus" class="w-full px-3 py-2 rounded-md border border-border-control bg-surface text-text-primary text-base sm:text-xs focus:outline-none focus:ring-1 focus:ring-brand-primary min-h-[40px] cursor-pointer">
                            <option value="all">Semua Status</option>
                            <option value="pending">Pending</option>
                            <option value="confirmed">Confirmed</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                            <option value="rejected">Rejected</option>
                            <option value="cancellation_pending">Pengajuan Batal (Pending)</option>
                            <option value="reschedule_pending">Pengajuan Reschedule (Pending)</option>
                        </select>
                    </div>
                </div>

                {{-- Custom Date Range Inputs when 'Rentang Tanggal' selected --}}
                <div x-show="selectedDate === 'range'" x-cloak class="flex flex-wrap items-center gap-2 pt-2 border-t border-border-subtle">
                    <span class="text-xs font-medium text-text-secondary">Dari:</span>
                    <div class="w-40">
                        <x-ui.date-picker name="apt_date_from" model="dateFrom" placeholder="Tanggal awal" />
                    </div>
                    <span class="text-xs font-medium text-text-secondary">Sampai:</span>
                    <div class="w-40">
                        <x-ui.date-picker name="apt_date_to" model="dateTo" placeholder="Tanggal akhir" />
                    </div>
                </div>

                {{-- Filter Tag Pembayaran & Aksi --}}
                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-border-subtle text-xs">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="text-text-secondary font-medium mr-1 text-xs">Status Pembayaran:</span>
                        <button 
                            type="button"
                            @click="selectedPayment = ''"
                            class="min-h-[36px] px-3 py-1.5 rounded-md text-xs font-medium transition-colors duration-fast flex items-center justify-center touch-manipulation cursor-pointer"
                            :class="!selectedPayment ? 'bg-brand-primary text-text-inverse font-semibold' : 'bg-surface-muted text-text-secondary hover:text-text-primary'"
                        >
                            Semua
                        </button>
                        <button 
                            type="button"
                            @click="selectedPayment = 'paid'"
                            class="min-h-[36px] px-3 py-1.5 rounded-md text-xs font-medium transition-colors duration-fast flex items-center justify-center touch-manipulation cursor-pointer"
                            :class="selectedPayment === 'paid' ? 'bg-success text-white font-semibold' : 'bg-success-subtle text-success hover:bg-success-subtle/80'"
                        >
                            Lunas (Paid)
                        </button>
                        <button 
                            type="button"
                            @click="selectedPayment = 'unpaid'"
                            class="min-h-[36px] px-3 py-1.5 rounded-md text-xs font-medium transition-colors duration-fast flex items-center justify-center touch-manipulation cursor-pointer"
                            :class="selectedPayment === 'unpaid' ? 'bg-danger text-white font-semibold' : 'bg-danger-subtle text-danger hover:bg-danger-subtle/80'"
                        >
                            Belum Lunas (Unpaid)
                        </button>
                        <button 
                            type="button"
                            @click="selectedPayment = 'refunded'"
                            class="min-h-[36px] px-3 py-1.5 rounded-md text-xs font-medium transition-colors duration-fast flex items-center justify-center touch-manipulation cursor-pointer"
                            :class="selectedPayment === 'refunded' ? 'bg-warning text-text-primary font-semibold' : 'bg-warning-subtle text-warning hover:bg-warning-subtle/80'"
                        >
                            Refunded
                        </button>
                    </div>

                    <div class="flex items-center gap-2">
                        <button 
                            type="button"
                            x-show="searchQuery || (selectedStatus && selectedStatus !== 'all') || selectedCategory || selectedPayment || (selectedDate && selectedDate !== 'all') || dateFrom || dateTo"
                            @click="resetFilters()"
                            class="min-h-[36px] px-3.5 py-1.5 bg-surface-muted text-text-secondary border border-border-default rounded-md text-xs font-medium hover:text-text-primary hover:bg-surface-muted/80 transition-colors duration-fast flex items-center gap-1.5 justify-center touch-manipulation cursor-pointer"
                        >
                            <x-ui.icon name="rotate-ccw" size="xs" />
                            Reset Filter
                        </button>
                    </div>
                </div>
            </div>

            {{-- 4. Tabel Padat Booking (C3 Compact Table) --}}
            <div class="bg-surface-raised rounded-lg border border-border-default overflow-hidden">
                <div class="p-3.5 sm:p-4 border-b border-border-default flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-surface-muted/30">
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-text-primary">Daftar Reservasi Pasien</h3>
                        <p class="text-xs text-text-secondary mt-0.5">
                            Menampilkan <strong class="text-text-primary font-semibold" x-text="startItem"></strong> - <strong class="text-text-primary font-semibold" x-text="endItem"></strong> dari <strong class="text-text-primary font-semibold" x-text="totalItems">{{ count($bookings) }}</strong> data
                        </p>
                    </div>

                    <div class="flex items-center gap-1.5 self-start sm:self-auto">
                        <label class="text-xs font-medium text-text-secondary whitespace-nowrap">Urutkan:</label>
                        <select x-model="sortBy" class="px-2.5 py-1 rounded-sm border border-border-control bg-surface text-text-primary text-xs focus:ring-1 focus:ring-brand-primary font-medium cursor-pointer">
                            <option value="booking_newest">Waktu Booking (Terbaru)</option>
                            <option value="booking_oldest">Waktu Booking (Terlama)</option>
                            <option value="treatment_earliest">Jadwal Treatment (Paling Awal)</option>
                            <option value="treatment_latest">Jadwal Treatment (Paling Akhir)</option>
                            <option value="name_asc">Nama Pasien (A - Z)</option>
                            <option value="name_desc">Nama Pasien (Z - A)</option>
                            <option value="status_asc">Status</option>
                        </select>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse block md:table">
                        <thead class="hidden md:table-header-group">
                            <tr class="bg-surface-muted/50 border-b border-border-default text-xs font-semibold text-text-secondary">
                                <th scope="col" class="py-2.5 px-4">Waktu booking</th>
                                <th scope="col" class="py-2.5 px-3">Kode booking</th>
                                <th scope="col" class="py-2.5 px-4">Pasien</th>
                                <th scope="col" class="py-2.5 px-4">Treatment</th>
                                <th scope="col" class="py-2.5 px-4">Jadwal kunjungan</th>
                                <th scope="col" class="py-2.5 px-3">Pembayaran</th>
                                <th scope="col" class="py-2.5 px-3">Status</th>
                                <th scope="col" class="py-2.5 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle text-xs block md:table-row-group">
                            @forelse($bookings as $apt)
                                @php
                                    $rawDate = is_string($apt->booking_date) ? explode(' ', $apt->booking_date)[0] : ($apt->booking_date?->format('Y-m-d') ?? '');
                                    try {
                                        $aptSortTimestamp = \Carbon\Carbon::parse(trim($rawDate . ' ' . ($apt->booking_time ?? '00:00')))->timestamp;
                                    } catch (\Throwable $e) {
                                        $aptSortTimestamp = 0;
                                    }

                                    $aptDateCarbon = null;
                                    try {
                                        $aptDateCarbon = \Carbon\Carbon::parse($rawDate);
                                    } catch (\Throwable $e) {}

                                    $isToday = $aptDateCarbon ? $aptDateCarbon->isToday() : false;
                                    $isTomorrow = $aptDateCarbon ? $aptDateCarbon->isTomorrow() : false;
                                    $isThisWeek = $aptDateCarbon ? ($aptDateCarbon->between(now()->startOfWeek(), now()->endOfWeek())) : false;

                                    $dateTokens = array_filter([
                                        $rawDate,
                                        $isToday ? 'today' : null,
                                        $isTomorrow ? 'tomorrow' : null,
                                        $isThisWeek ? 'week' : null,
                                    ]);
                                    $dateFilterString = implode(' ', $dateTokens);

                                    $rawPayStatus = strtolower(trim((string) ($apt->getRawOriginal('payment_status') ?? $apt->payment_status ?? 'unpaid')));
                                    $paymentFilterVal = $rawPayStatus ?: 'unpaid';

                                    $catTokens = collect([$apt->item_id, Str::slug($apt->treatment?->name ?? '')])
                                        ->merge($apt->items->pluck('item_id'))
                                        ->merge($apt->items->map(fn ($it) => Str::slug($it->item_name_snapshot ?? '')))
                                        ->filter()
                                        ->unique()
                                        ->implode(',');

                                    $aptSearchIndex = implode(' ', array_filter([
                                        $apt->booking_code,
                                        $apt->transaction_code,
                                        $apt->order?->order_code,
                                        $apt->customer_name,
                                        $apt->customer_phone,
                                        $apt->treatments_summary,
                                    ]));

                                    $statusKey = strtolower(trim((string)$apt->status));
                                    $statusFilterVal = $statusKey;
                                    if ($apt->hasPendingCancellation()) {
                                        $statusFilterVal .= ' cancellation_pending';
                                    }
                                    if ($apt->hasPendingReschedule()) {
                                        $statusFilterVal .= ' reschedule_pending';
                                    }

                                    $statusVariant = match($statusKey) {
                                        'completed' => 'success',
                                        'confirmed' => 'info',
                                        'cancelled', 'rejected' => 'danger',
                                        default => 'warning',
                                    };
                                @endphp
                                <tr 
                                    data-sort-date="{{ $aptSortTimestamp }}"
                                    data-sort-booking="{{ $apt->created_at?->timestamp ?? 0 }}"
                                    data-sort-treatment="{{ $aptSortTimestamp }}"
                                    data-sort-name="{{ $apt->customer_name }}"
                                    data-sort-status="{{ $apt->status }}"
                                    data-filter-category="{{ $apt->item_id }}"
                                    data-filter-categories="{{ $catTokens }}"
                                    data-filter-status="{{ $statusFilterVal }}"
                                    data-filter-payment="{{ $paymentFilterVal }}"
                                    data-filter-date="{{ $dateFilterString }}"
                                    data-filter-date-iso="{{ $rawDate }}"
                                    data-search-index="{{ $aptSearchIndex }}"
                                    class="block md:table-row p-3.5 sm:p-4 md:p-0 hover:bg-surface-muted/60 transition-colors duration-fast border-b border-border-default md:border-b-0 space-y-1.5 md:space-y-0"
                                >
                                <td class="block md:table-cell py-0.5 md:py-3 px-0 md:px-4 whitespace-nowrap">
                                    <div class="flex items-center justify-between md:block">
                                        <p class="text-xs text-text-primary">{{ $apt->created_at?->translatedFormat('d M Y') ?? '-' }}</p>
                                        <p class="font-mono text-xs text-text-tertiary tabular-nums">{{ $apt->created_at?->format('H:i') ?? '-' }} WIB</p>
                                    </div>
                                </td>
                                <td class="block md:table-cell py-0.5 md:py-3 px-0 md:px-3 font-mono font-bold text-text-primary tabular-nums whitespace-nowrap">
                                    <a href="{{ route('admin.bookings.show', $apt->id) }}" class="text-text-link hover:underline text-sm md:text-xs">
                                        {{ $apt->booking_code }}
                                    </a>
                                </td>
                                <td class="block md:table-cell py-0.5 md:py-3 px-0 md:px-4">
                                    <p class="font-semibold text-text-primary text-sm md:text-xs">{{ $apt->customer_name }}</p>
                                    <span class="text-xs text-text-secondary">{{ $apt->customer_phone }} &bull; <span class="font-medium text-brand-primary">{{ $apt->customer_type }}</span></span>
                                </td>
                                <td class="block md:table-cell py-0.5 md:py-3 px-0 md:px-4">
                                    <p class="font-medium text-text-primary">{{ $apt->treatments_summary }}</p>
                                    <span class="text-xs text-text-tertiary font-sans tabular-nums">{{ $apt->amount }}</span>
                                </td>
                                <td class="block md:table-cell py-0.5 md:py-3 px-0 md:px-4 whitespace-nowrap">
                                    <p class="font-semibold text-text-primary">{{ $apt->formatted_date }}</p>
                                    <p class="font-mono text-xs text-text-secondary tabular-nums">{{ $apt->booking_time }} WIB</p>
                                </td>
                                <td class="inline-block md:table-cell py-0.5 md:py-3 px-0 md:px-3 mr-2 md:mr-0 whitespace-nowrap">
                                    @if($rawPayStatus === 'paid')
                                        <x-ui.badge variant="success" size="sm">Paid</x-ui.badge>
                                    @elseif($rawPayStatus === 'refunded')
                                        <x-ui.badge variant="warning" size="sm">Refunded</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="danger" size="sm">Unpaid</x-ui.badge>
                                    @endif
                                </td>
                                <td class="inline-block md:table-cell py-0.5 md:py-3 px-0 md:px-3 whitespace-nowrap">
                                    <div class="flex items-center md:flex-col md:items-start gap-1">
                                        <x-ui.badge :variant="$statusVariant" size="sm">
                                            {{ ucfirst((string)$apt->status) }}
                                        </x-ui.badge>
                                        @if($apt->hasPendingCancellation())
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-sm text-xs font-semibold bg-danger-subtle text-danger border border-danger/30" title="Pasien mengajukan pembatalan">
                                                <span class="w-1.5 h-1.5 rounded-full bg-danger"></span>
                                                Batal Req
                                            </span>
                                        @elseif($apt->hasPendingReschedule())
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-sm text-xs font-semibold bg-warning-subtle text-warning border border-warning/30" title="Pasien mengajukan perubahan jadwal">
                                                <span class="w-1.5 h-1.5 rounded-full bg-warning"></span>
                                                Reschedule Req
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="block md:table-cell py-1.5 md:py-3.5 px-0 md:px-4 text-left md:text-right whitespace-nowrap pt-2 md:pt-3.5 border-t border-border/40 md:border-t-0">
                                    <div class="flex items-center md:justify-end gap-1.5 text-xs flex-wrap">
                                        {{-- Quick Confirm for Pending --}}
                                        @if($apt->status === 'pending')
                                            <form method="POST" action="{{ route('admin.bookings.confirm', $apt->id) }}" class="inline">
                                                @csrf
                                                <x-ui.table-action 
                                                    type="confirm" 
                                                    typeAttr="submit" 
                                                    title="Konfirmasi Booking" 
                                                    label="Confirm"
                                                />
                                            </form>
                                        @endif

                                        {{-- Quick Complete for Confirmed --}}
                                        @if($apt->status === 'confirmed')
                                            <form method="POST" action="{{ route('admin.bookings.complete', $apt->id) }}" class="inline" data-confirm="Tandai booking ini sebagai Selesai (Completed)? Poin reward akan otomatis ditambahkan ke customer." data-confirm-title="Selesaikan Treatment?" data-confirm-btn="Selesaikan" data-confirm-variant="success" data-confirm-icon="shield-check">
                                                @csrf
                                                <x-ui.table-action 
                                                    type="complete" 
                                                    typeAttr="submit" 
                                                    title="Selesaikan Treatment" 
                                                    label="Complete"
                                                />
                                            </form>
                                        @endif

                                        {{-- Quick Print Receipt for Completed --}}
                                        @if($apt->status === 'completed')
                                            <x-ui.table-action 
                                                type="print" 
                                                href="{{ route('admin.bookings.receipt.pdf', $apt->id) }}" 
                                                target="_blank" 
                                                title="Cetak Nota Pembayaran (PDF)" 
                                                label="Cetak"
                                            />
                                        @endif

                                        <x-ui.table-action 
                                            type="view" 
                                            href="{{ route('admin.bookings.show', $apt->id) }}" 
                                            label="Detail" 
                                            title="Lihat detail booking"
                                        />

                                        @if($apt->customer_phone)
                                            <x-ui.table-action 
                                                type="whatsapp" 
                                                href="{{ $apt->whatsapp_customer_url }}" 
                                                target="_blank" 
                                                iconOnly 
                                                title="Chat WhatsApp Pasien"
                                            />
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="block md:table-row">
                                <td colspan="8" class="block md:table-cell py-6">
                                    <x-ui.empty-state 
                                        icon="calendar" 
                                        title="Tidak ada data booking ditemukan" 
                                        description="Coba sesuaikan filter status, tanggal, atau cari pasien lain." 
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            {{-- Seamless Client-side Pagination --}}
            <x-admin.seamless-pagination />
        </div>
    </div>

        {{-- 5. Modal Tambah Booking Manual (Clean Semantic Design) --}}
        <div 
            x-show="showAddModal" 
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 overflow-y-auto bg-black/50 flex items-end sm:items-center justify-center p-0 sm:p-4"
            style="display: none;"
        >
            <div
                @click.away="showAddModal = false"
                class="bg-surface-raised rounded-t-lg sm:rounded-lg border border-border-default shadow-overlay max-w-4xl w-full flex flex-col max-h-[92dvh] sm:max-h-[90dvh] overflow-hidden"
            >
                <form method="POST" action="{{ route('admin.bookings.store') }}" @submit="submit($event)" novalidate class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    @csrf
                    
                    {{-- Header Modal (Fixed Top) --}}
                    <div class="flex items-center justify-between px-5 sm:px-6 py-3.5 border-b border-border-default shrink-0 bg-surface">
                        <div>
                            <h3 class="text-base font-bold text-text-primary">Tambah Booking Baru</h3>
                            <p class="text-xs text-text-secondary mt-0.5">Input reservasi pasien klinik secara langsung (Walk-In / Telepon).</p>
                        </div>
                        <button 
                            type="button" 
                            @click="showAddModal = false; resetModal()" 
                            class="text-text-tertiary hover:text-text-primary cursor-pointer w-8 h-8 rounded-md flex items-center justify-center hover:bg-surface-muted transition-colors text-xl leading-none touch-manipulation"
                            aria-label="Tutup modal"
                        >
                            &times;
                        </button>
                    </div>

                    {{-- Form Body (Scrollable with Plenty of Breathing Room) --}}
                    <div class="px-5 sm:px-6 py-5 overflow-y-auto overscroll-contain flex-1 space-y-5 text-xs">
                        @if($errors->hasAny(['customer', 'phone', 'user_id', 'treatments', 'date', 'time']))
                            <div class="p-3 rounded-md bg-danger-subtle border border-danger/30 text-xs text-danger space-y-1">
                                <p class="font-bold">Gagal menyimpan booking:</p>
                                <ul class="list-disc pl-4 space-y-0.5">
                                    @foreach($errors->all() as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        {{-- Bagian 1: Data Pasien & Jadwal Kunjungan --}}
                        <div class="space-y-3.5">
                            <input type="hidden" name="customer_type" :value="customerMode">
                            <input type="hidden" name="user_id" :value="selectedUserId">

                            <div class="pb-2 border-b border-border-subtle flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <h4 class="text-xs font-semibold uppercase tracking-wider text-text-secondary">1. Data Pasien &amp; Jadwal Reservasi</h4>
                                <div class="inline-flex rounded-md bg-surface-muted p-0.5 border border-border-default self-start sm:self-auto">
                                    <button
                                        type="button"
                                        @click="setCustomerMode('member')"
                                        class="px-2.5 py-1 rounded-sm text-xs font-semibold transition-colors cursor-pointer min-h-[32px] touch-manipulation"
                                        :class="customerMode !== 'guest' ? 'bg-brand-primary text-text-inverse' : 'text-text-secondary hover:text-text-primary'"
                                    >
                                        Cari / Pilih Member
                                    </button>
                                    <button
                                        type="button"
                                        @click="setCustomerMode('guest')"
                                        class="px-2.5 py-1 rounded-sm text-xs font-semibold transition-colors cursor-pointer min-h-[32px] touch-manipulation"
                                        :class="customerMode === 'guest' ? 'bg-brand-primary text-text-inverse' : 'text-text-secondary hover:text-text-primary'"
                                    >
                                        Belum Member (Tamu)
                                    </button>
                                </div>
                            </div>

                            {{-- Pemilih Member Terdaftar (Atau Mode Non-Member) --}}
                            <div x-show="customerMode !== 'guest' && !selectedMember" class="p-3 rounded-md bg-surface-muted/50 border border-border-default space-y-2 relative" @click.outside="isMemberDropdownOpen = false">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <label for="booking-member-search-input" class="text-xs font-semibold text-text-primary">
                                        Cari Member Terdaftar
                                        <span class="font-normal text-text-secondary">(kosongkan &amp; isi langsung di bawah bila belum member)</span>
                                    </label>
                                    <span class="text-xs font-mono text-text-tertiary" x-text="members.length + ' member terdaftar'"></span>
                                </div>

                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-text-secondary">
                                        <x-ui.icon name="search" size="xs" />
                                    </div>
                                    <input
                                        id="booking-member-search-input"
                                        type="text"
                                        x-model="memberSearchQuery"
                                        @focus="isMemberDropdownOpen = true"
                                        @click="isMemberDropdownOpen = true"
                                        @keydown="handleMemberSearchKeydown($event)"
                                        placeholder="Ketik nama member, nomor WhatsApp (08xx), atau ID member..."
                                        :class="formErrorTarget === 'member' ? 'border-danger ring-1 ring-danger/30 bg-danger-subtle/10' : 'border-border-control bg-surface'"
                                        class="w-full pl-9 pr-8 py-2 rounded-md border text-base sm:text-xs font-medium text-text-primary focus:outline-none focus:border-brand-primary focus:ring-1 focus:ring-brand-primary min-h-[40px] placeholder:text-text-tertiary transition-colors"
                                        autocomplete="off"
                                    />
                                    <button
                                        type="button"
                                        x-show="memberSearchQuery"
                                        @click="memberSearchQuery = ''; isMemberDropdownOpen = true"
                                        class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-text-tertiary hover:text-text-primary cursor-pointer"
                                        aria-label="Hapus pencarian member"
                                    >
                                        <x-ui.icon name="x" size="xs" />
                                    </button>
                                </div>

                                {{-- Dropdown Hasil Pencarian Member --}}
                                <div
                                    x-show="isMemberDropdownOpen"
                                    x-cloak
                                    class="absolute z-50 left-3 right-3 mt-1 max-h-52 overflow-y-auto rounded-md border border-border-default bg-surface-raised shadow-overlay divide-y divide-border-subtle"
                                >
                                    <div class="px-3 py-1.5 bg-surface-muted/80 text-xs font-medium text-text-secondary flex items-center justify-between sticky top-0 z-10 border-b border-border-subtle">
                                        <span x-text="filteredMembers.length + ' member ditemukan'"></span>
                                        <span class="text-text-tertiary">Klik atau Enter untuk pilih</span>
                                    </div>

                                    <template x-for="m in filteredMembers" :key="m.id">
                                        <button
                                            type="button"
                                            @click="selectMember(m)"
                                            class="w-full text-left px-3 py-2.5 hover:bg-surface-muted transition-colors flex items-center justify-between gap-2.5 cursor-pointer"
                                        >
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <strong class="text-xs font-bold text-text-primary truncate" x-text="m.name"></strong>
                                                    <x-ui.badge variant="accent" size="sm">
                                                        <span x-text="m.tier"></span>
                                                    </x-ui.badge>
                                                </div>
                                                <div class="flex items-center gap-2 text-xs text-text-secondary mt-0.5">
                                                    <span class="font-mono text-text-primary" x-text="m.phone"></span>
                                                    <span>&bull;</span>
                                                    <span class="font-mono text-text-tertiary" x-text="m.member_id"></span>
                                                </div>
                                            </div>
                                            <div class="text-right shrink-0">
                                                <span class="text-xs text-text-tertiary block leading-none">Saldo</span>
                                                <span class="text-xs font-bold font-mono text-brand-primary tabular-nums" x-text="m.available_points.toLocaleString('id-ID') + ' pts'"></span>
                                            </div>
                                        </button>
                                    </template>

                                    <template x-if="filteredMembers.length === 0">
                                        <div class="p-3.5 text-center space-y-2">
                                            <p class="text-xs text-text-secondary">
                                                Member tidak ditemukan untuk "<strong class="text-text-primary" x-text="memberSearchQuery"></strong>"
                                            </p>
                                            <button
                                                type="button"
                                                @click="useGuestFromSearch()"
                                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-md text-xs font-semibold bg-surface-muted hover:bg-surface border border-border-default text-brand-primary cursor-pointer transition-colors"
                                            >
                                                <span>Daftarkan sebagai Pasien Non-Member &rarr;</span>
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            {{-- Kartu Profil Member Terpilih --}}
                            <template x-if="selectedMember">
                                <div class="rounded-md border border-brand-primary/35 bg-surface p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-9 h-9 rounded-md bg-brand-primary/10 text-brand-primary flex items-center justify-center font-bold text-xs shrink-0">
                                            <span x-text="(selectedMember.name || 'M').substring(0, 2).toUpperCase()"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <strong class="text-xs font-bold text-text-primary truncate" x-text="selectedMember.name"></strong>
                                                <x-ui.badge variant="accent" size="sm">
                                                    <span x-text="selectedMember.tier"></span>
                                                </x-ui.badge>
                                                <span class="text-xs font-mono text-brand-primary font-semibold" x-text="selectedMember.available_points.toLocaleString('id-ID') + ' Poin'"></span>
                                            </div>
                                            <p class="text-xs text-text-secondary font-mono mt-0.5">
                                                <span x-text="selectedMember.phone"></span> &bull; <span class="text-text-tertiary" x-text="selectedMember.member_id"></span>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <button
                                            type="button"
                                            @click="clearSelectedMember()"
                                            class="px-2.5 py-1.5 rounded-md text-xs font-semibold text-text-secondary hover:text-text-primary bg-surface-muted hover:bg-surface border border-border-control transition-colors cursor-pointer min-h-[34px]"
                                        >
                                            Ganti Member
                                        </button>
                                        <button
                                            type="button"
                                            @click="setCustomerMode('guest')"
                                            class="px-2.5 py-1.5 rounded-md text-xs font-semibold text-text-secondary hover:text-danger hover:bg-danger-subtle border border-border-control transition-colors cursor-pointer min-h-[34px]"
                                        >
                                            Ubah ke Non-Member
                                        </button>
                                    </div>
                                </div>
                            </template>

                            {{-- Mode Pasien Non-Member Aktif --}}
                            <div x-show="customerMode === 'guest' && !selectedMember" x-cloak class="px-3 py-2 rounded-md bg-surface-muted/60 border border-border-default flex flex-wrap items-center justify-between gap-2 text-xs">
                                <span class="text-text-secondary">
                                    Mode <strong class="text-text-primary">Belum Member (Tamu)</strong> aktif. Lengkapi nama lengkap &amp; nomor WhatsApp pasien di bawah.
                                </span>
                                <button
                                    type="button"
                                    @click="setCustomerMode('member')"
                                    class="font-semibold text-brand-primary hover:underline cursor-pointer"
                                >
                                    Cari dari Member Terdaftar
                                </button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                                {{-- Nama Pasien --}}
                                <div class="sm:col-span-2 lg:col-span-2">
                                    <div class="flex items-center justify-between mb-1">
                                        <label class="block font-semibold text-text-primary text-xs">
                                            Nama Lengkap Pasien <span class="text-danger">*</span>
                                        </label>
                                        <span x-show="selectedMember" x-cloak class="text-xs font-medium text-brand-primary">Akun Member</span>
                                    </div>
                                    <input 
                                        type="text" 
                                        name="customer" 
                                        x-model="customerName"
                                        :readonly="Boolean(selectedMember)"
                                        required 
                                        @input="clearFieldError('customer')"
                                        :class="[
                                            formErrorTarget === 'customer' ? 'border-danger ring-1 ring-danger/30 bg-danger-subtle/10' : 'border-border-control',
                                            selectedMember ? 'bg-surface-muted text-text-secondary' : 'bg-surface text-text-primary'
                                        ]"
                                        placeholder="Contoh: Ibu Rina Sasmita" 
                                        class="w-full px-3 py-2 rounded-md border text-base sm:text-xs min-h-[40px] focus:outline-none focus:border-brand-primary focus:ring-1 focus:ring-brand-primary transition-colors" 
                                    />
                                </div>

                                {{-- WhatsApp --}}
                                <div class="sm:col-span-1 lg:col-span-1">
                                    <label class="block font-semibold text-text-primary mb-1 text-xs">
                                        Nomor WhatsApp <span x-show="!selectedMember" class="text-danger">*</span>
                                    </label>
                                    <input 
                                        type="text" 
                                        name="phone" 
                                        x-model="customerPhone"
                                        :readonly="Boolean(selectedMember && selectedMemberHasPhone)"
                                        :required="!selectedMember"
                                        @input="clearFieldError('phone')"
                                        :class="[
                                            formErrorTarget === 'phone' ? 'border-danger ring-1 ring-danger/30 bg-danger-subtle/10' : 'border-border-control',
                                            (selectedMember && selectedMemberHasPhone) ? 'bg-surface-muted text-text-secondary' : 'bg-surface text-text-primary'
                                        ]"
                                        placeholder="0812xxxx" 
                                        class="w-full px-3 py-2 rounded-md border font-mono text-base sm:text-xs min-h-[40px] focus:outline-none focus:border-brand-primary focus:ring-1 focus:ring-brand-primary transition-colors" 
                                    />
                                </div>

                                {{-- Status Pembayaran --}}
                                <div class="sm:col-span-1 lg:col-span-1">
                                    <label class="block font-semibold text-text-primary mb-1 text-xs">
                                        Status Pembayaran
                                    </label>
                                    <select 
                                        name="payment" 
                                        class="w-full px-3 py-2 rounded-md border border-border-control bg-surface text-text-primary text-base sm:text-xs min-h-[40px] focus:outline-none focus:border-brand-primary focus:ring-1 focus:ring-brand-primary transition-colors"
                                    >
                                        <option value="unpaid">Belum Lunas (Unpaid)</option>
                                        <option value="paid">Lunas di Kasir (Paid)</option>
                                    </select>
                                </div>

                                {{-- Saran otomatis jika nomor WA cocok dengan Member terdaftar --}}
                                <div x-show="phoneMatchedMember" x-cloak class="sm:col-span-2 lg:col-span-4 px-3 py-2 rounded-md bg-brand-primary/5 border border-brand-primary/25 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <span class="text-text-secondary">
                                        Nomor WhatsApp ini terdaftar sebagai Member:
                                        <strong class="text-text-primary" x-text="phoneMatchedMember?.name"></strong>
                                        (<span class="font-semibold text-brand-primary" x-text="phoneMatchedMember?.tier"></span>).
                                    </span>
                                    <button
                                        type="button"
                                        @click="selectMember(phoneMatchedMember)"
                                        class="px-2.5 py-1 rounded-md bg-brand-primary text-text-inverse font-semibold text-xs hover:bg-brand-primary-hover transition-colors cursor-pointer"
                                    >
                                        Hubungkan ke Akun Member
                                    </button>
                                </div>

                                {{-- Tanggal Booking --}}
                                <div class="sm:col-span-1 lg:col-span-2">
                                    <x-ui.date-picker 
                                        name="date" 
                                        label="Tanggal Booking" 
                                        required 
                                        value="{{ old('date', date('Y-m-d')) }}" 
                                    />
                                </div>

                                {{-- Jam Kedatangan --}}
                                <div class="sm:col-span-1 lg:col-span-2">
                                    <x-ui.time-picker 
                                        name="time" 
                                        label="Jam Kedatangan" 
                                        required 
                                        value="{{ old('time', '11:30') }}" 
                                        align="right"
                                    />
                                </div>
                            </div>

                            {{-- Catatan Pasien --}}
                            <div>
                                <label class="block font-semibold text-text-primary mb-1 text-xs">
                                    Catatan Keluhan / Kondisi Kulit <span class="text-text-tertiary font-normal">(Opsional)</span>
                                </label>
                                <input 
                                    type="text" 
                                    name="notes" 
                                    placeholder="Catatan kondisi kulit, keluhan khusus, atau riwayat alergi..." 
                                    class="w-full px-3 py-2 rounded-md border border-border-control bg-surface text-text-primary text-base sm:text-xs min-h-[40px] focus:outline-none focus:border-brand-primary focus:ring-1 focus:ring-brand-primary transition-colors"
                                />
                            </div>
                        </div>

                        {{-- Bagian 2: Pemilihan Treatment & Produk --}}
                        <div class="space-y-3.5 pt-2">
                            <div class="flex items-center justify-between pb-1 border-b border-border-subtle">
                                <h4 class="text-xs font-semibold uppercase tracking-wider text-text-secondary">2. Pilihan Layanan &amp; Produk</h4>
                                <span class="text-xs text-text-tertiary font-mono" x-text="activeTab === 'treatment' ? (filteredTreatments.length + ' treatment') : (filteredProducts.length + ' produk')"></span>
                            </div>

                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                                {{-- Kolom Kiri: Katalog Tabbed (7 cols) --}}
                                <div class="lg:col-span-7 space-y-2.5">
                                    {{-- Segmented Tab Switcher (Opsi 1) --}}
                                    <div id="walkin-catalog-tabs" class="flex items-center gap-1 p-1 bg-surface-muted rounded-md border border-border-control">
                                        <button 
                                            type="button" 
                                            @click="activeTab = 'treatment'" 
                                            :class="activeTab === 'treatment' ? 'bg-surface text-brand-primary font-bold border border-border-default shadow-none' : 'text-text-secondary hover:text-text-primary'"
                                            class="flex-1 py-1.5 px-3 rounded text-xs transition-colors cursor-pointer text-center flex items-center justify-center gap-1.5"
                                        >
                                            <span>Layanan Treatment</span>
                                            <span class="text-xs font-mono px-1.5 py-0.5 rounded bg-brand-primary/10 text-brand-primary" x-text="filteredTreatments.length"></span>
                                        </button>
                                        <button 
                                            type="button" 
                                            @click="activeTab = 'product'" 
                                            :class="activeTab === 'product' ? 'bg-surface text-brand-primary font-bold border border-border-default shadow-none' : 'text-text-secondary hover:text-text-primary'"
                                            class="flex-1 py-1.5 px-3 rounded text-xs transition-colors cursor-pointer text-center flex items-center justify-center gap-1.5"
                                        >
                                            <span>+ Produk Skincare</span>
                                            <span class="text-xs font-mono px-1.5 py-0.5 rounded bg-surface-muted text-text-tertiary" x-text="filteredProducts.length"></span>
                                        </button>
                                    </div>

                                    {{-- Search Bar --}}
                                    <div class="relative">
                                        <x-ui.icon name="search" size="xs" class="text-text-tertiary absolute left-3 top-3" />
                                        <input
                                            type="search"
                                            x-model="searchQuery"
                                            :placeholder="activeTab === 'treatment' ? 'Cari nama layanan atau kategori treatment...' : 'Cari nama produk skincare, serum, atau krim...'"
                                            class="w-full pl-9 pr-8 py-2 rounded-md border border-border-control bg-surface text-text-primary text-base sm:text-xs min-h-[40px] focus:outline-none focus:border-brand-primary focus:ring-1 focus:ring-brand-primary transition-colors"
                                        />
                                        <button 
                                            type="button" 
                                            x-show="searchQuery" 
                                            @click="searchQuery = ''" 
                                            class="absolute right-2.5 top-2.5 text-text-tertiary hover:text-text-primary w-5 h-5 flex items-center justify-center text-sm"
                                            aria-label="Bersihkan pencarian"
                                        >
                                            &times;
                                        </button>
                                    </div>

                                    {{-- List Container --}}
                                    <div class="border border-border-default rounded-md bg-surface overflow-hidden">
                                        {{-- Treatment List View --}}
                                        <div x-show="activeTab === 'treatment'" class="max-h-56 overflow-y-auto divide-y divide-border-subtle overscroll-contain">
                                            <template x-for="treatment in filteredTreatments" :key="treatment.id">
                                                <div class="p-2.5 sm:p-3 hover:bg-surface-muted/50 transition-colors flex items-center justify-between gap-3 group">
                                                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                                        <img 
                                                            :src="treatment.image" 
                                                            :alt="treatment.name" 
                                                            x-on:error.once="$el.src = treatment.placeholder_image" 
                                                            class="w-11 h-11 rounded-md object-cover bg-surface-muted shrink-0 border border-border-subtle"
                                                            loading="lazy" decoding="async" />
                                                        <div class="min-w-0 flex-1">
                                                            <span class="block font-semibold text-text-primary text-xs sm:text-sm truncate group-hover:text-brand-primary transition-colors" x-text="treatment.name"></span>
                                                            <span class="block text-xs text-text-secondary mt-0.5" x-text="(treatment.category || 'Treatment') + ' • ' + treatment.duration + ' menit'"></span>
                                                        </div>
                                                    </div>
                                                    <div class="shrink-0 flex items-center gap-3 text-right">
                                                        <span class="font-mono font-bold text-text-primary text-xs sm:text-sm tabular-nums" x-text="formatRupiah(treatment.price)"></span>
                                                        <button
                                                            type="button"
                                                            @click="addTreatment(treatment)"
                                                            class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded border border-border-control bg-surface hover:bg-brand-primary hover:text-text-inverse hover:border-brand-primary text-brand-primary transition-colors cursor-pointer touch-manipulation select-none"
                                                        >
                                                            <x-ui.icon name="plus" size="xs" />
                                                            <span>Tambah</span>
                                                        </button>
                                                    </div>
                                                </div>
                                            </template>
                                            <div x-show="filteredTreatments.length === 0" class="py-10 text-center text-xs text-text-secondary">
                                                Tidak ada treatment yang cocok dengan pencarian.
                                            </div>
                                        </div>

                                        {{-- Product List View --}}
                                        <div x-show="activeTab === 'product'" class="max-h-56 overflow-y-auto divide-y divide-border-subtle overscroll-contain" style="display: none;">
                                            <template x-for="product in filteredProducts" :key="product.id">
                                                <div class="p-2.5 sm:p-3 hover:bg-surface-muted/50 transition-colors flex items-center justify-between gap-3 group">
                                                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                                        <img 
                                                            :src="product.image" 
                                                            :alt="product.name" 
                                                            x-on:error.once="$el.src = product.placeholder_image" 
                                                            class="w-11 h-11 rounded-md object-cover bg-surface-muted shrink-0 border border-border-subtle"
                                                            loading="lazy" decoding="async" />
                                                        <div class="min-w-0 flex-1">
                                                            <span class="block font-semibold text-text-primary text-xs sm:text-sm truncate group-hover:text-brand-primary transition-colors" x-text="product.name"></span>
                                                            <span class="block text-xs text-text-secondary mt-0.5" x-text="(product.category || 'Skincare') + ' • Stok: ' + product.stock"></span>
                                                        </div>
                                                    </div>
                                                    <div class="shrink-0 flex items-center gap-3 text-right">
                                                        <span class="font-mono font-bold text-text-primary text-xs sm:text-sm tabular-nums" x-text="formatRupiah(product.price)"></span>
                                                        <button
                                                            type="button"
                                                            @click="addProduct(product)"
                                                            class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded border border-border-control bg-surface hover:bg-brand-primary hover:text-text-inverse hover:border-brand-primary text-brand-primary transition-colors cursor-pointer touch-manipulation select-none"
                                                        >
                                                            <x-ui.icon name="plus" size="xs" />
                                                            <span>Tambah</span>
                                                        </button>
                                                    </div>
                                                </div>
                                            </template>
                                            <div x-show="filteredProducts.length === 0" class="py-10 text-center text-xs text-text-secondary">
                                                Tidak ada produk yang cocok dengan pencarian.
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Kolom Kanan: Keranjang Layanan (5 cols) --}}
                                <div class="lg:col-span-5 border border-border-default rounded-md bg-surface overflow-hidden flex flex-col justify-between">
                                    {{-- Cart Header --}}
                                    <div class="px-3.5 py-2.5 border-b border-border-subtle bg-surface-muted/40 flex items-center justify-between">
                                        <div class="flex items-center gap-2">
                                            <span class="font-semibold text-text-primary text-xs">Keranjang Layanan</span>
                                            <span x-show="cart.length" class="text-xs font-mono px-1.5 py-0.5 rounded bg-brand-primary/10 text-brand-primary font-semibold" x-text="cart.length + ' item'"></span>
                                        </div>
                                        <button 
                                            type="button" 
                                            x-show="cart.length" 
                                            @click="resetCart()" 
                                            class="text-xs text-danger hover:underline cursor-pointer"
                                        >
                                            Kosongkan
                                        </button>
                                    </div>

                                    {{-- Cart Items List --}}
                                    <div class="p-2.5 max-h-48 overflow-y-auto divide-y divide-border-subtle overscroll-contain flex-1">
                                        <template x-for="(line, index) in cart" :key="(line.type || 'treatment') + '-' + line.id">
                                            <div class="py-2 first:pt-0 last:pb-0 space-y-1.5">
                                                <div class="flex items-start gap-2.5">
                                                    <img 
                                                        :src="line.image" 
                                                        :alt="line.name" 
                                                        x-on:error.once="$el.src = line.placeholder_image" 
                                                        class="w-9 h-9 rounded object-cover bg-surface-muted shrink-0 border border-border-subtle mt-0.5"
                                                        loading="lazy" decoding="async" />
                                                    <div class="min-w-0 flex-1">
                                                        <div class="flex items-center gap-1.5">
                                                            <span 
                                                                class="text-xs px-1 py-0.2 rounded font-medium"
                                                                :class="line.type === 'product' ? 'bg-warning-subtle text-warning' : 'bg-brand-primary/10 text-brand-primary'"
                                                                x-text="line.type === 'product' ? 'Produk' : 'Treatment'"
                                                            ></span>
                                                            <p class="font-semibold text-text-primary text-xs truncate" x-text="line.name"></p>
                                                        </div>
                                                        <p class="text-xs text-text-secondary mt-0.5" x-text="formatRupiah(line.price) + (line.type === 'product' ? '' : (' • ' + line.duration + ' menit'))"></p>
                                                    </div>
                                                    <button 
                                                        type="button" 
                                                        @click="removeTreatment(index)" 
                                                        class="text-text-tertiary hover:text-danger w-6 h-6 flex items-center justify-center rounded transition-colors" 
                                                        aria-label="Hapus item"
                                                        title="Hapus item"
                                                    >
                                                        <x-ui.icon name="trash" size="xs" />
                                                    </button>
                                                </div>
                                                <div class="flex items-center justify-between">
                                                    {{-- Quantity Stepper --}}
                                                    <div class="inline-flex items-center rounded border border-border-control bg-surface overflow-hidden">
                                                        <button 
                                                            type="button" 
                                                            @click="decreaseQuantity(index)" 
                                                            class="w-6 h-6 flex items-center justify-center text-text-secondary hover:text-brand-primary hover:bg-surface-muted transition-colors font-bold text-xs"
                                                            aria-label="Kurangi kuantitas"
                                                        >
                                                            &minus;
                                                        </button>
                                                        <span class="w-7 text-center text-xs font-mono font-bold text-text-primary tabular-nums select-none" x-text="line.quantity"></span>
                                                        <button 
                                                            type="button" 
                                                            @click="increaseQuantity(index)" 
                                                            class="w-6 h-6 flex items-center justify-center text-text-secondary hover:text-brand-primary hover:bg-surface-muted transition-colors font-bold text-xs"
                                                            aria-label="Tambah kuantitas"
                                                        >
                                                            +
                                                        </button>
                                                    </div>
                                                    {{-- Line Subtotal --}}
                                                    <span class="font-mono font-bold text-xs text-text-primary tabular-nums" x-text="formatRupiah(line.price * line.quantity)"></span>
                                                </div>
                                                {{-- Hidden Inputs for Form Submission --}}
                                                <template x-if="(line.type || 'treatment') === 'treatment'">
                                                    <input type="hidden" :name="'treatments[' + line.id + ']'" :value="line.quantity">
                                                </template>
                                                <template x-if="line.type === 'product'">
                                                    <input type="hidden" :name="'products[' + line.id + ']'" :value="line.quantity">
                                                </template>
                                            </div>
                                        </template>

                                        {{-- Empty Cart State --}}
                                        <div x-show="cart.length === 0" class="py-8 px-4 text-center flex flex-col items-center justify-center">
                                            <div class="w-9 h-9 rounded-full bg-surface-muted flex items-center justify-center text-text-tertiary mb-2">
                                                <x-ui.icon name="shopping-bag" size="sm" />
                                            </div>
                                            <p class="text-xs font-medium text-text-primary">Keranjang Masih Kosong</p>
                                            <p class="text-xs text-text-secondary mt-0.5">Pilih treatment atau produk di sebelah kiri untuk ditambahkan.</p>
                                        </div>
                                    </div>

                                    {{-- Cart Totals Strip --}}
                                    <div class="border-t border-border-default bg-surface-muted/40 p-3 space-y-1.5 text-xs shrink-0">
                                        <div class="flex justify-between items-center text-text-secondary">
                                            <span>Estimasi Durasi Tindakan</span>
                                            <span class="font-mono font-semibold text-text-primary" x-text="totalDuration + ' menit'"></span>
                                        </div>
                                        <div class="flex justify-between items-center text-text-primary font-semibold pt-1 border-t border-border-subtle">
                                            <span>Total Tagihan Booking</span>
                                            <span class="font-mono text-sm font-bold text-brand-primary tabular-nums" x-text="formatRupiah(totalPrice)"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Footer Modal (Sticky at Bottom) --}}
                    <div class="px-5 sm:px-6 py-3.5 border-t border-border-default bg-surface shrink-0 space-y-2.5">
                        {{-- Notifikasi Validasi Tepat di Dekat Tombol Simpan --}}
                        <div 
                            x-show="formError" 
                            x-cloak
                            role="alert"
                            aria-live="assertive"
                            class="p-2.5 sm:p-3 rounded-md bg-danger-subtle border border-danger/30 text-xs font-medium text-danger flex items-center justify-between gap-2.5"
                        >
                            <div class="flex items-center gap-2 min-w-0">
                                <x-ui.icon name="alert-circle" size="xs" class="shrink-0 text-danger" />
                                <span class="font-semibold leading-snug" x-text="formError"></span>
                                <template x-if="formErrorTarget">
                                    <button 
                                        type="button" 
                                        @click="focusErrorTarget()" 
                                        class="shrink-0 px-2 py-0.5 rounded-sm bg-surface border border-danger/30 text-danger hover:bg-danger hover:text-white text-xs font-semibold transition-colors cursor-pointer"
                                    >
                                        <span x-text="formErrorTarget === 'treatment' ? 'Pilih Treatment' : (formErrorTarget === 'member' ? 'Pilih Member' : 'Lengkapi di Atas')"></span> &uarr;
                                    </button>
                                </template>
                            </div>
                            <button 
                                type="button" 
                                @click="formError = ''; formErrorTarget = null" 
                                class="text-danger/70 hover:text-danger text-base leading-none cursor-pointer px-1.5" 
                                aria-label="Tutup pesan error"
                            >&times;</button>
                        </div>

                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                        {{-- Ringkasan Kiri (Desktop) --}}
                        <div class="hidden sm:flex items-center gap-2 text-xs">
                            <span class="text-text-secondary">Ringkasan:</span>
                            <span class="font-mono font-semibold text-text-primary" x-text="treatmentCountInCart + ' Treatment' + (productCountInCart > 0 ? (' + ' + productCountInCart + ' Produk') : '') + ' (' + totalDuration + ' mnt)'"></span>
                            <span class="text-border-control">•</span>
                            <span class="font-mono font-bold text-brand-primary text-sm tabular-nums" x-text="formatRupiah(totalPrice)"></span>
                        </div>

                        {{-- Ringkasan Mobile --}}
                        <div class="flex sm:hidden items-center justify-between text-xs pb-1 border-b border-border-subtle">
                            <span class="text-text-secondary" x-text="cart.length + ' item • ' + totalDuration + ' mnt'"></span>
                            <span class="font-mono font-bold text-brand-primary text-sm tabular-nums" x-text="formatRupiah(totalPrice)"></span>
                        </div>

                        {{-- Action Buttons --}}
                        <div class="flex items-center gap-2 justify-end">
                            <button 
                                type="button" 
                                @click="showAddModal = false; resetModal()" 
                                class="w-full sm:w-auto min-h-[38px] px-4 py-2 rounded-md text-xs font-medium text-text-secondary hover:text-text-primary hover:bg-surface-muted border border-border-control transition-colors cursor-pointer touch-manipulation"
                            >
                                Batal
                            </button>
                            <button 
                                type="submit" 
                                class="w-full sm:w-auto min-h-[38px] px-5 py-2 rounded-md text-xs font-semibold bg-brand-primary hover:bg-brand-primary-hover text-text-inverse transition-colors cursor-pointer touch-manipulation flex items-center justify-center gap-1.5 shadow-none"
                            >
                                <x-ui.icon name="check" size="xs" />
                                <span>Simpan Jadwal Booking</span>
                            </button>
                        </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
