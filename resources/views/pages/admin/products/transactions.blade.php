@extends('layouts.admin')

@section('content')
<div class="space-y-6">

    {{-- Notice Penyatuan Sistem Transaksi Kasir POS --}}
    <x-ui.alert variant="info" dismissible="false">
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <div>
                <p class="font-bold text-xs">Sistem Kasir Telah Disatukan ke Terminal Kasir POS</p>
                <p class="text-xs text-text-secondary mt-0.5">Seluruh transaksi penjualan produk skincare, treatment, multi-item, potongan poin loyalty, dan pemotongan stok otomatis berdasarkan tanggal kedaluwarsa terdekat kini diproses terpusat melalui Terminal Kasir POS.</p>
            </div>
            <a 
                href="{{ route('admin.pos', ['type' => 'product']) }}" 
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-primary text-white hover:bg-brand-primary/90 transition-colors shadow-none"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                </svg>
                <span>Buka Kasir POS &rarr;</span>
            </a>
        </div>
    </x-ui.alert>

    {{-- Page Header --}}
    <x-admin.page-header 
        title="Riwayat Transaksi Produk (Arsip)" 
        subtitle="Daftar arsip riwayat penjualan produk skincare. Untuk transaksi kasir baru gunakan Terminal Kasir POS."
    >
        <x-slot name="actions">
            <div class="flex items-center gap-2.5">
                <a 
                    href="{{ route('admin.products.index') }}" 
                    class="px-3.5 py-2 rounded-lg text-xs font-semibold bg-surface-raised border border-border-default hover:bg-surface-muted text-text-primary shadow-none transition-colors"
                >
                    &larr; Katalog Produk
                </a>
                <a 
                    href="{{ route('admin.pos', ['type' => 'product']) }}" 
                    class="px-3.5 py-2 rounded-lg text-xs font-semibold bg-success hover:bg-success/90 text-white shadow-none transition-colors flex items-center gap-1.5 cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    <span>Input Kasir POS</span>
                </a>
            </div>
        </x-slot>
    </x-admin.page-header>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="bg-surface-raised border border-border-default rounded-lg p-4 shadow-none">
            <span class="text-xs font-semibold text-success uppercase tracking-wider block">Penjualan Hari Ini</span>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-xl font-bold text-text-primary">Rp {{ number_format($stats['total_sales_today'], 0, ',', '.') }}</span>
            </div>
        </div>
        <div class="bg-surface-raised border border-border-default rounded-lg p-4 shadow-none">
            <span class="text-xs font-semibold text-text-secondary uppercase tracking-wider block">Transaksi Hari Ini</span>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-bold text-text-primary">{{ $stats['total_orders_today'] }}</span>
                <span class="text-xs text-text-secondary font-medium">Order</span>
            </div>
        </div>
        <div class="bg-surface-raised border border-border-default rounded-lg p-4 shadow-none">
            <span class="text-xs font-semibold text-warning uppercase tracking-wider block">Poin Diberikan</span>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-bold text-warning">+{{ number_format($stats['total_points_awarded']) }}</span>
                <span class="text-xs text-warning font-medium">Poin</span>
            </div>
        </div>
        <div class="bg-surface-raised border border-border-default rounded-lg p-4 shadow-none">
            <span class="text-xs font-semibold text-text-secondary uppercase tracking-wider block">Total Transaksi</span>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-bold text-text-primary">{{ $stats['total_all_time'] }}</span>
                <span class="text-xs text-text-secondary font-medium">Riwayat</span>
            </div>
        </div>
    </div>

    {{-- Table Filters --}}
    <div class="bg-surface-raised border border-border-default rounded-lg p-4 shadow-none flex items-center justify-between">
        <form action="{{ route('admin.products.transactions') }}" method="GET" class="flex-1 max-w-md">
            <div class="relative">
                <svg class="w-4 h-4 absolute left-3 top-3 text-text-secondary pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
                <input 
                    type="search" 
                    name="search" 
                    value="{{ $search }}" 
                    placeholder="Cari nomor transaksi, nama member, atau produk..." 
                    class="w-full rounded-lg border border-border-default bg-surface-muted/50 py-2 pl-9 pr-4 text-xs text-text-primary placeholder:text-text-secondary focus:border-border-default focus:outline-none"
                />
            </div>
        </form>
        @if($search)
            <a href="{{ route('admin.products.transactions') }}" class="text-xs text-danger hover:underline">Reset</a>
        @endif
    </div>

    {{-- Transactions Table --}}
    <x-admin.data-table title="Riwayat Penjualan Produk" :total="count($transactions)" standalone seamless defaultSort="newest">
        <x-slot name="headerActions">
            <div class="flex items-center gap-1.5">
                <label class="text-xs font-semibold text-text-secondary whitespace-nowrap">Urutkan:</label>
                <select x-model="sortBy" class="px-2.5 py-1.5 rounded-lg border border-border-default bg-surface-muted/50 text-text-primary text-xs focus:bg-surface-raised focus:outline-none focus:ring-2 focus:ring-focus/20 font-medium cursor-pointer">
                    <option value="newest">Waktu (Terbaru)</option>
                    <option value="oldest">Waktu (Terlama)</option>
                    <option value="num_desc">Total Bayar (Terbesar)</option>
                    <option value="num_asc">Total Bayar (Terkecil)</option>
                    <option value="name_asc">Pembeli (A - Z)</option>
                </select>
            </div>
        </x-slot>
        <thead>
            <tr class="border-b border-border-default bg-surface-muted/70 text-xs font-semibold text-text-secondary uppercase tracking-wider">
                <th class="py-3.5 px-4">No. Transaksi</th>
                <th class="py-3.5 px-4">Waktu</th>
                <th class="py-3.5 px-4">Pembeli / Member</th>
                <th class="py-3.5 px-4">Produk</th>
                <th class="py-3.5 px-4">Qty</th>
                <th class="py-3.5 px-4">Total Bayar</th>
                <th class="py-3.5 px-4">Poin</th>
                <th class="py-3.5 px-4">Metode</th>
                <th class="py-3.5 px-4">Kasir</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border-subtle font-medium text-xs">
            @forelse($transactions as $t)
                <tr 
                    data-sort-date="{{ $t->created_at?->timestamp }}"
                    data-sort-name="{{ $t->user?->name ?? 'Pelanggan Umum' }}"
                    data-sort-num="{{ (float) $t->total_price }}"
                    class="hover:bg-surface-muted/50 transition-colors"
                >
                    <td class="py-3.5 px-4 font-mono font-bold text-text-primary">
                        {{ $t->transaction_code }}
                    </td>
                    <td class="py-3.5 px-4 text-text-secondary whitespace-nowrap">
                        {{ $t->created_at->format('d M Y, H:i') }}
                    </td>
                    <td class="py-3.5 px-4">
                        @if($t->user)
                            <div class="font-bold text-text-primary">{{ $t->user->name }}</div>
                            <span class="inline-block px-1.5 py-0.5 rounded text-xs font-semibold bg-success-subtle text-success">
                                {{ $t->user->member_id ?: 'Member' }}
                            </span>
                        @else
                            <span class="text-text-secondary italic">Pelanggan Umum (Walk-in)</span>
                        @endif
                    </td>
                    <td class="py-3.5 px-4 font-bold text-text-primary">
                        {{ $t->product?->name ?? 'Produk Dihapus' }}
                    </td>
                    <td class="py-3.5 px-4 text-text-primary font-bold">
                        {{ $t->quantity }} pcs
                    </td>
                    <td class="py-3.5 px-4 font-bold text-success">
                        Rp {{ number_format($t->total_price, 0, ',', '.') }}
                    </td>
                    <td class="py-3.5 px-4 font-bold {{ $t->points_awarded > 0 ? 'text-warning' : 'text-text-secondary' }}">
                        +{{ $t->points_awarded }} Poin
                    </td>
                    <td class="py-3.5 px-4">
                        <span class="px-2 py-0.5 rounded-sm text-xs font-semibold bg-surface-muted text-text-primary border border-border-default">
                            {{ $t->payment_method }}
                        </span>
                    </td>
                    <td class="py-3.5 px-4 text-text-secondary">
                        {{ $t->admin?->name ?? 'Sistem' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center py-10 text-text-secondary text-xs">
                        Belum ada riwayat transaksi penjualan produk.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </x-admin.data-table>
</div>
@endsection
