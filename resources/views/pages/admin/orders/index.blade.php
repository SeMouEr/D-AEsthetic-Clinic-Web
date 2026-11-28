@extends('layouts.admin')

@section('title', 'Transaksi — D\'Aesthetic Clinic')

@section('content')
<div class="space-y-6">
    {{-- Top Page Header --}}
    <x-admin.page-header 
        title="Transaksi" 
        description="Daftar seluruh transaksi kasir klinik, baik booking maupun walk-in member dan non-member."
    >
        <x-slot name="actions">
            <x-ui.button href="{{ route('admin.pos') }}" variant="primary" size="sm" iconLeft="shopping-bag">
                <span>Transaksi Baru (Kasir POS)</span>
            </x-ui.button>
        </x-slot>
    </x-admin.page-header>

    {{-- KPI Strip (C2 Spec: 4 Kolom Terpadu) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 bg-surface-raised border border-border-default rounded-lg overflow-hidden divide-y sm:divide-y-0 sm:divide-x divide-border-default">
        <div class="p-4 sm:p-5">
            <span class="text-xs font-semibold text-text-secondary uppercase tracking-wider block">Omzet Hari Ini</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl sm:text-2xl font-bold font-sans tabular-nums text-text-primary">
                    Rp {{ number_format($stats['omzet_today'], 0, ',', '.') }}
                </span>
            </div>
            <span class="text-xs text-text-tertiary mt-1 block">Total penerimaan lunas</span>
        </div>

        <div class="p-4 sm:p-5">
            <span class="text-xs font-semibold text-text-secondary uppercase tracking-wider block">Transaksi Hari Ini</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl sm:text-2xl font-bold font-sans tabular-nums text-text-primary">
                    {{ $stats['orders_today'] }}
                </span>
                <span class="text-xs text-text-secondary">transaksi</span>
            </div>
            <span class="text-xs text-text-tertiary mt-1 block">Total keseluruhan: {{ number_format($stats['total_all_time']) }}</span>
        </div>

        <div class="p-4 sm:p-5">
            <span class="text-xs font-semibold text-text-secondary uppercase tracking-wider block">Poin Diberikan</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl sm:text-2xl font-bold font-sans tabular-nums text-text-primary">
                    +{{ number_format($stats['points_awarded_today']) }}
                </span>
                <span class="text-xs text-text-secondary">Poin</span>
            </div>
            <span class="text-xs text-text-tertiary mt-1 block">Poin reward belanja pelanggan</span>
        </div>

        <div class="p-4 sm:p-5">
            <span class="text-xs font-semibold text-text-secondary uppercase tracking-wider block">Poin Digunakan</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl sm:text-2xl font-bold font-sans tabular-nums text-text-primary">
                    {{ number_format($stats['points_used_today']) }}
                </span>
                <span class="text-xs text-text-secondary">Poin ditukar</span>
            </div>
            <span class="text-xs text-text-tertiary mt-1 block">Potongan belanja hari ini</span>
        </div>
    </div>

    <div 
        x-data="seamlessTable({ 
            perPage: 15, 
            defaultSort: 'newest',
            defaultStatus: '{{ $status }}',
            defaultDate: '{{ $date ?: 'all' }}',
            defaultDateFrom: '{{ $dateFrom ?? '' }}',
            defaultDateTo: '{{ $dateTo ?? '' }}',
            defaultMethod: '{{ $method }}',
            defaultCustomerType: '{{ $customerType }}',
            defaultSource: '{{ $source }}',
            defaultSearch: '{{ $search }}'
        })"
        class="space-y-4"
    >
        {{-- Filter Toolbar (100% Seamless Client-Side — Mendukung Preset Multi-Hari & Rentang Tanggal) --}}
        <div class="bg-surface-raised border border-border-default rounded-lg p-2.5 sm:p-3 space-y-2.5">
            <div class="flex flex-col lg:flex-row lg:items-center gap-2">
                {{-- Search Box --}}
                <div class="relative flex-1 min-w-[200px] lg:max-w-xs">
                    <x-ui.icon name="search" size="xs" class="absolute left-3 top-1/2 -translate-y-1/2 text-text-tertiary pointer-events-none" />
                    <input 
                        type="search" 
                        x-model="searchQuery" 
                        placeholder="Cari kode TRX, pelanggan, item, HP..." 
                        class="w-full min-h-[40px] h-10 py-2 rounded-md border border-border-control bg-surface pl-8 pr-7 text-xs text-text-primary placeholder:text-text-tertiary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary focus:outline-none"
                    />
                    <button 
                        type="button" 
                        x-show="searchQuery" 
                        x-cloak
                        @click="searchQuery = ''" 
                        class="absolute right-2 top-1/2 -translate-y-1/2 text-text-muted hover:text-text-primary p-1 cursor-pointer"
                        title="Hapus pencarian"
                    >
                        <x-ui.icon name="x" size="2xs" />
                    </button>
                </div>

                {{-- Filter Group (Inline Horizontal on Desktop) --}}
                <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap lg:flex-nowrap">
                    {{-- 1. Date Preset Filter --}}
                    <div class="relative w-full sm:w-auto shrink-0">
                        <x-ui.icon name="calendar" size="xs" class="absolute left-2.5 top-1/2 -translate-y-1/2 text-text-tertiary pointer-events-none" />
                        <select 
                            x-model="selectedDate" 
                            :class="(selectedDate && selectedDate !== 'all') ? 'border-brand-primary/60 bg-brand-primary/5 text-brand-primary font-semibold' : 'border-border-control bg-surface text-text-primary font-medium'"
                            class="w-full sm:w-auto min-h-[40px] h-10 pl-8 pr-8 py-2 rounded-md border text-xs focus:border-brand-primary focus:outline-none cursor-pointer appearance-none transition-colors"
                        >
                            <option value="all">Semua Waktu</option>
                            <option value="today">Hari Ini</option>
                            <option value="yesterday">Kemarin</option>
                            <option value="7d">7 Hari Terakhir</option>
                            <option value="30d">30 Hari Terakhir</option>
                            <option value="month">Bulan Ini</option>
                            <option value="range">Rentang Tanggal</option>
                        </select>
                    </div>

                    {{-- 2. Customer Type Filter --}}
                    <div class="relative w-full sm:w-auto shrink-0">
                        <x-ui.icon name="users" size="xs" class="absolute left-2.5 top-1/2 -translate-y-1/2 text-text-tertiary pointer-events-none" />
                        <select 
                            x-model="selectedCustomerType" 
                            :class="selectedCustomerType ? 'border-brand-primary/60 bg-brand-primary/5 text-brand-primary font-semibold' : 'border-border-control bg-surface text-text-primary font-medium'"
                            class="w-full sm:w-auto min-h-[40px] h-10 pl-8 pr-8 py-2 rounded-md border text-xs focus:border-brand-primary focus:outline-none cursor-pointer appearance-none transition-colors"
                        >
                            <option value="">Pelanggan</option>
                            <option value="member">Member</option>
                            <option value="guest">Tamu</option>
                        </select>
                    </div>

                    {{-- 3. Source Filter --}}
                    <div class="relative w-full sm:w-auto shrink-0">
                        <x-ui.icon name="tag" size="xs" class="absolute left-2.5 top-1/2 -translate-y-1/2 text-text-tertiary pointer-events-none" />
                        <select 
                            x-model="selectedSource" 
                            :class="selectedSource ? 'border-brand-primary/60 bg-brand-primary/5 text-brand-primary font-semibold' : 'border-border-control bg-surface text-text-primary font-medium'"
                            class="w-full sm:w-auto min-h-[40px] h-10 pl-8 pr-8 py-2 rounded-md border text-xs focus:border-brand-primary focus:outline-none cursor-pointer appearance-none transition-colors"
                        >
                            <option value="">Sumber</option>
                            <option value="walk_in">Walk-in</option>
                            <option value="booking">Booking</option>
                        </select>
                    </div>

                    {{-- 4. Status Filter --}}
                    <div class="relative w-full sm:w-auto shrink-0">
                        <x-ui.icon name="shield-check" size="xs" class="absolute left-2.5 top-1/2 -translate-y-1/2 text-text-tertiary pointer-events-none" />
                        <select 
                            x-model="selectedStatus" 
                            :class="(selectedStatus && selectedStatus !== 'all') ? 'border-brand-primary/60 bg-brand-primary/5 text-brand-primary font-semibold' : 'border-border-control bg-surface text-text-primary font-medium'"
                            class="w-full sm:w-auto min-h-[40px] h-10 pl-8 pr-8 py-2 rounded-md border text-xs focus:border-brand-primary focus:outline-none cursor-pointer appearance-none transition-colors"
                        >
                            <option value="">Status</option>
                            <option value="paid">Lunas</option>
                            <option value="unpaid">Belum lunas</option>
                            <option value="refunded">Refund</option>
                        </select>
                    </div>

                    {{-- 5. Payment Method Filter (Matches exact stored database values) --}}
                    <div class="relative w-full sm:w-auto shrink-0">
                        <x-ui.icon name="credit-card" size="xs" class="absolute left-2.5 top-1/2 -translate-y-1/2 text-text-tertiary pointer-events-none" />
                        <select 
                            x-model="selectedMethod" 
                            :class="selectedMethod ? 'border-brand-primary/60 bg-brand-primary/5 text-brand-primary font-semibold' : 'border-border-control bg-surface text-text-primary font-medium'"
                            class="w-full sm:w-auto min-h-[40px] h-10 pl-8 pr-8 py-2 rounded-md border text-xs focus:border-brand-primary focus:outline-none cursor-pointer appearance-none transition-colors"
                        >
                            <option value="">Metode</option>
                            <option value="Cash">Tunai (Cash)</option>
                            <option value="Transfer">Transfer Bank</option>
                            <option value="QRIS">QRIS</option>
                            <option value="Debit Card">Kartu Debit</option>
                            <option value="Credit Card">Kartu Kredit</option>
                            <option value="Kasir Klinik (Tunai/QRIS)">Kasir Klinik</option>
                        </select>
                    </div>

                    {{-- 6. Reset Button --}}
                    <button 
                        type="button"
                        x-show="searchQuery || (selectedDate && selectedDate !== 'all') || dateFrom || dateTo || selectedCustomerType || selectedSource || (selectedStatus && selectedStatus !== 'all') || selectedMethod" 
                        x-cloak
                        @click="resetFilters()"
                        class="min-h-[40px] h-10 px-2.5 inline-flex items-center gap-1 rounded-md border border-border-default bg-surface hover:bg-surface-muted text-xs font-semibold text-text-secondary hover:text-danger hover:border-danger/30 transition-colors cursor-pointer shrink-0"
                        title="Reset semua filter"
                    >
                        <x-ui.icon name="x" size="2xs" />
                        <span>Reset</span>
                    </button>
                </div>
            </div>

            {{-- Custom Date Range Inputs when 'Rentang Tanggal' selected --}}
            <div x-show="selectedDate === 'range'" x-cloak class="flex flex-wrap items-center gap-2 pt-2 border-t border-border-subtle">
                <span class="text-xs font-medium text-text-secondary">Dari:</span>
                <div class="w-40">
                    <x-ui.date-picker name="order_date_from" model="dateFrom" placeholder="Tanggal awal" />
                </div>
                <span class="text-xs font-medium text-text-secondary">Sampai:</span>
                <div class="w-40">
                    <x-ui.date-picker name="order_date_to" model="dateTo" placeholder="Tanggal akhir" />
                </div>
            </div>
        </div>

        {{-- Transactions Table (C3 Compact Table) --}}
        <div class="bg-surface-raised border border-border-default rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-text-primary block md:table">
                    <thead class="hidden md:table-header-group">
                        <tr class="border-b border-border-default bg-surface-muted/50 text-xs font-semibold text-text-secondary">
                            <th scope="col" class="py-2.5 px-4">Nomor transaksi</th>
                            <th scope="col" class="py-2.5 px-4">Waktu &amp; kasir</th>
                            <th scope="col" class="py-2.5 px-4">Pelanggan</th>
                            <th scope="col" class="py-2.5 px-4">Item transaksi</th>
                            <th scope="col" class="py-2.5 px-4 text-right">Total bayar</th>
                            <th scope="col" class="py-2.5 px-4 text-center">Reward poin</th>
                            <th scope="col" class="py-2.5 px-4 text-center">Status</th>
                            <th scope="col" class="py-2.5 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-subtle block md:table-row-group">
                        @forelse($orders as $order)
                            @php
                                $orderDateIso = $order->paid_at ? \Carbon\Carbon::parse($order->paid_at)->format('Y-m-d') : \Carbon\Carbon::parse($order->created_at)->format('Y-m-d');
                                $orderSearchIndex = implode(' ', array_filter([
                                    $order->order_code,
                                    $order->booking?->booking_code,
                                    $order->transaction_reference,
                                    $order->customer_name,
                                    $order->customer_phone,
                                    $order->cashier?->name,
                                    $order->payment_method,
                                    $order->items->pluck('item_name_snapshot')->join(' '),
                                ]));
                            @endphp
                            <tr 
                                data-sort-name="{{ $order->customer_name ?? $order->user?->name ?? 'Tamu' }}"
                                data-sort-date="{{ $order->paid_at ? \Carbon\Carbon::parse($order->paid_at)->timestamp : \Carbon\Carbon::parse($order->created_at)->timestamp }}"
                                data-sort-num="{{ (float) $order->total_amount }}"
                                data-filter-status="{{ strtolower($order->payment_status ?? '') }}"
                                data-filter-method="{{ $order->payment_method ?? '' }}"
                                data-filter-customer-type="{{ $order->customer_type ?? '' }}"
                                data-filter-source="{{ $order->source ?? '' }}"
                                data-filter-date="{{ $orderDateIso }}"
                                data-filter-date-iso="{{ $orderDateIso }}"
                                data-search-index="{{ $orderSearchIndex }}"
                                class="block md:table-row p-3.5 sm:p-4 md:p-0 hover:bg-surface-muted/40 transition-colors border-b border-border-default md:border-b-0 space-y-1.5 md:space-y-0"
                            >
                            {{-- Nomor transaksi & tipe --}}
                            <td class="block md:table-cell py-0.5 md:py-3 px-0 md:px-4">
                                <div class="flex items-center justify-between md:block">
                                    <a href="{{ route('admin.orders.show', $order->id) }}" class="font-mono font-bold text-brand-primary hover:underline tabular-nums text-sm md:text-xs">
                                        {{ $order->order_code }}
                                    </a>
                                    <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                                        @if($order->source === 'booking' && $order->booking)
                                            <a href="{{ route('admin.bookings.show', $order->booking->id) }}" class="inline-flex items-center px-1.5 py-0.5 rounded-sm text-xs font-semibold bg-selection text-brand-primary border border-info-solid/30 hover:underline" title="Lihat detail booking">
                                                Booking
                                            </a>
                                        @else
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-sm text-xs font-semibold {{ $order->source === 'booking' ? 'bg-selection text-brand-primary border border-info-solid/30' : 'bg-surface-muted border border-border-default text-text-secondary' }}">
                                                {{ $order->source === 'booking' ? 'Booking' : 'Walk-in' }}
                                            </span>
                                        @endif
                                        <span class="text-xs text-text-tertiary">{{ $order->payment_method }}</span>
                                    </div>
                                </div>
                            </td>

                            {{-- Waktu & kasir --}}
                            <td class="block md:table-cell py-0.5 md:py-3 px-0 md:px-4 whitespace-nowrap">
                                <span class="font-semibold text-text-primary block text-xs">
                                    {{ $order->paid_at ? $order->paid_at->format('d M Y, H:i') : $order->created_at->format('d M Y, H:i') }}
                                </span>
                                <span class="text-xs text-text-secondary block mt-0.5">
                                    Kasir: {{ $order->cashier?->name ?? 'Admin' }}
                                </span>
                            </td>

                            {{-- Pelanggan --}}
                            <td class="block md:table-cell py-0.5 md:py-3 px-0 md:px-4">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="font-semibold text-text-primary text-sm md:text-xs">{{ $order->customer_name }}</span>
                                    @if($order->isMember())
                                        <x-ui.badge variant="accent" size="sm">
                                            {{ $order->user?->membershipTier?->name ?? 'Member' }}
                                        </x-ui.badge>
                                    @else
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-sm text-xs font-medium bg-surface-muted border border-border-default text-text-secondary">
                                            Tamu
                                        </span>
                                    @endif
                                </div>
                                <span class="text-xs text-text-tertiary block mt-0.5">{{ $order->customer_phone ?: '-' }}</span>
                            </td>

                            {{-- Item transaksi --}}
                            <td class="block md:table-cell py-0.5 md:py-3 px-0 md:px-4 max-w-xs">
                                <div class="space-y-1">
                                    @foreach($order->items->take(2) as $line)
                                        <div class="text-xs text-text-primary flex items-center gap-1.5 truncate">
                                            <span class="font-mono text-text-tertiary text-xs">{{ $line->quantity }}x</span>
                                            <span class="truncate">{{ $line->item_name_snapshot }}</span>
                                        </div>
                                    @endforeach
                                    @if($order->items->count() > 2)
                                        <span class="text-xs text-text-tertiary italic block">+{{ $order->items->count() - 2 }} item lainnya</span>
                                    @endif
                                </div>
                            </td>

                            {{-- Total bayar (Angka tabular rata kanan F8) --}}
                            <td class="inline-block md:table-cell py-0.5 md:py-3 px-0 md:px-4 text-left md:text-right whitespace-nowrap mr-3 md:mr-0">
                                <span class="font-mono font-bold text-text-primary block tabular-nums text-xs">
                                    Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                                </span>
                                @if($order->points_used > 0)
                                    <span class="text-xs text-text-secondary font-medium block mt-0.5 tabular-nums">
                                        -{{ number_format($order->points_used) }} Poin (Rp {{ number_format($order->point_discount_amount, 0, ',', '.') }})
                                    </span>
                                @endif
                            </td>

                            {{-- Reward poin --}}
                            <td class="inline-block md:table-cell py-0.5 md:py-3 px-0 md:px-4 text-left md:text-center whitespace-nowrap mr-3 md:mr-0">
                                @if($order->points_earned > 0)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-bold font-sans tabular-nums bg-selection text-brand-primary border border-info-solid/30">
                                        +{{ number_format($order->points_earned) }} Poin
                                    </span>
                                @else
                                    <span class="text-text-tertiary font-mono text-xs">-</span>
                                @endif
                            </td>

                            {{-- Status --}}
                            <td class="inline-block md:table-cell py-0.5 md:py-3 px-0 md:px-4 text-left md:text-center whitespace-nowrap">
                                @if($order->isPaid())
                                    <x-ui.badge variant="success" size="sm">Lunas</x-ui.badge>
                                @elseif($order->isRefunded())
                                    <x-ui.badge variant="danger" size="sm">Refund</x-ui.badge>
                                @else
                                    <x-ui.badge variant="warning" size="sm">{{ ucfirst((string) $order->payment_status) }}</x-ui.badge>
                                @endif
                            </td>

                            {{-- Aksi --}}
                            <td class="block md:table-cell py-1.5 md:py-3.5 px-0 md:px-4 text-left md:text-center whitespace-nowrap pt-2 md:pt-3.5 border-t border-border/40 md:border-t-0">
                                <x-ui.table-action 
                                    type="view" 
                                    href="{{ route('admin.orders.show', $order->id) }}" 
                                    label="Detail" 
                                    title="Lihat rincian transaksi"
                                />
                            </td>
                        </tr>
                    @empty
                        <tr class="block md:table-row">
                            <td colspan="8" class="block md:table-cell py-12 text-center">
                                <x-ui.empty-state 
                                    icon="file-text" 
                                    title="Tidak ada transaksi ditemukan" 
                                    description="Belum ada riwayat transaksi kasir yang cocok dengan kriteria filter." 
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-admin.seamless-pagination :perPage="15" />
    </div>
    </div>
</div>
@endsection
