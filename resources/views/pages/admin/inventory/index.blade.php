@extends('layouts.admin')

@section('content')
<div x-data="inventoryManager({ 
    type: @js($currentType), 
    status: @js($currentStatus), 
    category: @js($currentCategory ?? ''), 
    sort: @js($currentSort ?? 'newest'),
    search: @js($search ?? ''), 
    exportUrl: @js(route('admin.inventory.export')) 
})" class="space-y-6">

    {{-- Page Header (Clean 3-button layout matching Treatments) --}}
    <x-admin.page-header 
        title="Laporan Total Stok Barang & Inventaris" 
        subtitle="Pantau jumlah stok, masa kedaluwarsa, dan urutan pemakaian barang secara otomatis."
    >
        <x-slot name="actions">
            {{-- Kelola Kategori Button --}}
            <x-ui.button 
                type="button" 
                @click="openCategoryModal = true"
                variant="secondary"
                size="sm"
                title="Kelola kategori inventaris klinik"
                class="shrink-0 whitespace-nowrap"
            >
                <svg class="w-3.5 h-3.5 mr-1 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                <span>Kategori ({{ $categories->count() }})</span>
            </x-ui.button>

            {{-- Stok Masuk Button --}}
            <x-ui.button 
                type="button" 
                @click="openStockModal()"
                variant="secondary"
                size="sm"
                title="Catat penerimaan stok masuk baru"
                class="shrink-0 whitespace-nowrap"
            >
                <svg class="w-3.5 h-3.5 mr-1 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                <span class="text-success font-semibold">Stok Masuk</span>
            </x-ui.button>

            {{-- Tambah Barang Baru Button --}}
            <x-ui.button 
                type="button" 
                @click="openItemModal = true"
                variant="primary"
                size="sm"
                iconLeft="plus"
                title="Daftarkan barang atau BHP baru ke inventaris klinik"
                class="shrink-0 whitespace-nowrap"
            >
                <span>Tambah Barang Baru</span>
            </x-ui.button>
        </x-slot>
    </x-admin.page-header>

    {{-- Flash Notifications --}}
    @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-transition class="flex items-start gap-3 rounded-lg border border-success/30 bg-success-subtle px-4 py-3 text-xs text-success shadow-none">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-success-subtle text-success">
                <x-ui.icon name="check" size="xs" class="text-success" />
            </span>
            <div class="flex-1">
                <p class="font-bold text-success">Berhasil</p>
                <p class="mt-0.5 leading-relaxed">{{ session('success') }}</p>
            </div>
            <button type="button" @click="show = false" class="p-1 rounded-lg text-success hover:bg-success-subtle/80 cursor-pointer" aria-label="Tutup notifikasi">
                <x-ui.icon name="x" size="xs" />
            </button>
        </div>
    @endif

    @if(session('error') || session('warning'))
        <div x-data="{ show: true }" x-show="show" x-transition class="flex items-start gap-3 rounded-lg border border-danger/30 bg-danger-subtle px-4 py-3 text-xs text-danger shadow-none">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-danger-subtle text-danger">
                <x-ui.icon name="alert-triangle" size="xs" class="text-danger" />
            </span>
            <div class="flex-1">
                <p class="font-bold text-danger">Perhatian</p>
                <p class="mt-0.5 leading-relaxed">{{ session('error') ?: session('warning') }}</p>
            </div>
            <button type="button" @click="show = false" class="p-1 rounded-lg text-danger hover:bg-danger-subtle/80 cursor-pointer" aria-label="Tutup notifikasi">
                <x-ui.icon name="x" size="xs" />
            </button>
        </div>
    @endif

    @if($errors->any())
        <div x-data="{ show: true }" x-show="show" x-transition class="rounded-lg border border-danger/30 bg-danger-subtle px-4 py-3 text-xs text-danger shadow-none">
            <div class="flex items-start gap-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-danger-subtle text-danger">
                    <x-ui.icon name="alert-triangle" size="xs" class="text-danger" />
                </span>
                <div class="flex-1">
                    <p class="font-bold text-danger">Gagal Memproses Data</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-4">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                <button type="button" @click="show = false" class="p-1 rounded-lg text-danger hover:bg-danger-subtle/80 cursor-pointer" aria-label="Tutup notifikasi">
                    <x-ui.icon name="x" size="xs" />
                </button>
            </div>
        </div>
    @endif

    {{-- Top Stats Cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3.5">
        <div class="bg-surface-raised border border-border-default rounded-lg p-4 shadow-none">
            <span class="text-xs font-semibold text-text-secondary uppercase tracking-wider block">Total Macam Barang</span>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-bold font-sans text-text-primary" x-text="formatNumber(stats.totalItems)">{{ number_format($stats['total_items']) }}</span>
                <span class="text-xs text-text-secondary font-medium">Jenis Barang</span>
            </div>
        </div>
        <div class="bg-surface-raised border border-border-default rounded-lg p-4 shadow-none">
            <span class="text-xs font-semibold text-success uppercase tracking-wider block">Total Fisik Unit</span>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-bold font-sans text-success" x-text="formatNumber(stats.totalStock)">{{ number_format($stats['total_stock']) }}</span>
                <span class="text-xs text-success font-medium">Unit Tersimpan</span>
            </div>
        </div>
        <div class="bg-surface-raised border border-border-default rounded-lg p-4 shadow-none">
            <span class="text-xs font-semibold text-warning uppercase tracking-wider block">Mendekati ED (&le;90 Hari)</span>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-bold font-sans" :class="stats.expiringSoon > 0 ? 'text-warning' : 'text-text-primary'" x-text="formatNumber(stats.expiringSoon)">{{ $stats['expiring_soon'] }}</span>
                <span class="text-xs text-warning font-medium">Perlu Segera Pakai</span>
            </div>
        </div>
        <div class="bg-surface-raised border border-border-default rounded-lg p-4 shadow-none">
            <span class="text-xs font-semibold text-danger uppercase tracking-wider block">Kedaluwarsa (Lewat ED)</span>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-bold font-sans" :class="stats.expired > 0 ? 'text-danger' : 'text-text-primary'" x-text="formatNumber(stats.expired)">{{ $stats['expired'] }}</span>
                <span class="text-xs text-danger font-medium">Jangan Dipakai</span>
            </div>
        </div>
        <div class="bg-surface-raised border border-border-default rounded-lg p-4 shadow-none col-span-2 sm:col-span-1">
            <span class="text-xs font-semibold text-danger uppercase tracking-wider block">Stok Menipis</span>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-bold font-sans" :class="stats.lowStock > 0 ? 'text-danger' : 'text-text-primary'" x-text="formatNumber(stats.lowStock)">{{ $stats['low_stock'] }}</span>
                <span class="text-xs text-danger font-medium">&le; Batas Minimum</span>
            </div>
        </div>
    </div>

    {{-- Filter & Search Toolbar (Matching Treatments & Products) --}}
    <div class="bg-surface-raised rounded-lg border border-border-default p-4 shadow-none flex flex-col xl:flex-row xl:items-center justify-between gap-4">
        <form action="{{ route('admin.inventory') }}" method="GET" @submit.prevent="applyFilters()" class="flex flex-1 flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-2.5 sm:gap-3">
            <input type="hidden" name="type" :value="currentType">

            {{-- Search Bar --}}
            <div class="relative flex-1 min-w-0 sm:min-w-[190px] xl:max-w-sm">
                <input 
                    type="search" 
                    name="search" 
                    value="{{ $search }}" 
                    x-model="searchQuery"
                    @input="applyFilters()"
                    placeholder="Cari nama barang atau kategori..." 
                    class="w-full min-h-[40px] pl-9 pr-3 py-2 rounded-lg border border-border-default bg-surface-muted/50 text-text-primary placeholder-text-muted focus:bg-surface-raised focus:outline-none focus:ring-2 focus:ring-focus/20 text-base sm:text-xs"
                />
                <svg class="w-4 h-4 text-text-secondary absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
            </div>

            {{-- Category Filter Dropdown --}}
            <div class="w-full sm:w-auto shrink-0">
                <select 
                    name="category_id" 
                    x-model="currentCategory"
                    @change="applyFilters()"
                    aria-label="Filter kategori inventaris"
                    class="w-full sm:w-auto min-h-[40px] rounded-lg border border-border-default bg-surface-raised py-2 pl-3 pr-8 text-base sm:text-xs font-semibold text-text-primary shadow-none hover:border-border-default hover:bg-surface-muted/80 transition-all cursor-pointer focus:outline-none focus:ring-2 focus:ring-focus/20 min-w-[155px]"
                >
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ ($currentCategory ?? '') == $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Sort Dropdown --}}
            <div class="w-full sm:w-auto shrink-0">
                <select 
                    name="sort" 
                    x-model="currentSort"
                    @change="applyFilters()"
                    aria-label="Urutkan barang inventaris"
                    class="w-full sm:w-auto min-h-[40px] rounded-lg border border-border-default bg-surface-raised py-2 pl-3 pr-8 text-base sm:text-xs font-semibold text-text-primary shadow-none hover:border-border-default hover:bg-surface-muted/80 transition-all cursor-pointer focus:outline-none focus:ring-2 focus:ring-focus/20 min-w-[160px]"
                >
                    @foreach($sortOptions as $sortValue => $sortLabel)
                        <option value="{{ $sortValue }}" {{ ($currentSort ?? 'newest') === $sortValue ? 'selected' : '' }}>
                            {{ $sortLabel }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Reset Button --}}
            <button
                type="button"
                x-cloak
                x-show="hasActiveFilters()"
                @click="resetFilters()"
                class="min-h-[40px] px-3 py-2 text-xs font-semibold text-danger hover:text-danger flex items-center justify-center gap-1 cursor-pointer transition-colors"
                title="Reset Semua Filter"
            >
                <span>Reset</span>
            </button>
        </form>

        {{-- Classification Segmented Tabs (Matching Treatments status tabs) --}}
        <div class="flex items-center gap-1 bg-surface-muted/70 p-1 rounded-lg self-start xl:self-auto text-xs font-semibold max-w-full overflow-x-auto">
            <button 
                type="button"
                @click="setType('all')"
                class="px-3 py-1.5 rounded-lg transition-colors cursor-pointer whitespace-nowrap"
                :class="tabClass('all')"
            >
                Semua ({{ count($rows) }})
            </button>
            <button 
                type="button"
                @click="setType('retail')"
                class="px-3 py-1.5 rounded-lg transition-colors cursor-pointer whitespace-nowrap"
                :class="tabClass('retail')"
            >
                Produk Skincare
            </button>
            <button 
                type="button"
                @click="setType('treatment_material')"
                class="px-3 py-1.5 rounded-lg transition-colors cursor-pointer whitespace-nowrap"
                :class="tabClass('treatment_material')"
            >
                Bahan Medis
            </button>
            <button 
                type="button"
                @click="setType('operational')"
                class="px-3 py-1.5 rounded-lg transition-colors cursor-pointer whitespace-nowrap"
                :class="tabClass('operational')"
            >
                Alat BHP
            </button>
        </div>
    </div>

    {{-- Panduan Urutan Pengambilan Stok Otomatis --}}
    <div class="rounded-lg border border-border-default bg-surface-raised p-4 text-xs text-text-secondary flex items-start gap-3 shadow-none">
        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-surface-muted text-brand-primary border border-border-default">
            <x-ui.icon name="info" size="xs" />
        </div>
        <div class="flex-1 leading-relaxed">
            <span class="font-bold text-text-primary">Urutan Pengambilan Stok Otomatis:</span>
            Saat transaksi kasir atau tindakan dokter/perawat diselesaikan, sistem otomatis mendahulukan stok dengan <strong class="text-text-primary font-semibold">tanggal kedaluwarsa (ED) paling dekat</strong> (atau stok yang masuk lebih dulu bila tanpa ED). Saat mengambil fisik barang dari rak, ikuti petunjuk tanggal pada kolom <strong class="text-text-primary font-semibold">Prioritas Ambil</strong> di bawah.
        </div>
    </div>

    {{-- Table Card Container (Matching Treatments & Products table cards) --}}
    <div class="bg-surface-raised rounded-lg border border-border-default shadow-none overflow-hidden">
        {{-- Card Header with Dynamic Counters & Action Buttons --}}
        <div class="p-4 sm:p-5 border-b border-border-default flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-sans font-semibold text-text-primary">Daftar Barang Inventaris & Laporan Stok</h3>
                <p class="text-xs text-text-secondary mt-0.5">
                    Menampilkan <strong class="text-text-primary font-semibold" x-text="visibleRowCount">{{ count($rows) }}</strong> dari <strong class="text-text-primary font-semibold">{{ count($rows) }}</strong> data barang
                </p>
            </div>

            <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap self-start md:self-auto">
                {{-- Export Excel Button (.xlsx) --}}
                <a 
                    href="{{ route('admin.inventory.export', ['type' => $currentType, 'status' => $currentStatus, 'category_id' => $currentCategory, 'sort' => $currentSort, 'search' => $search, 'format' => 'xlsx']) }}"
                    id="inventory-export-link"
                    class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg text-xs font-semibold bg-surface-raised border border-border-default text-text-primary hover:bg-surface-muted shadow-none transition-all whitespace-nowrap shrink-0"
                    title="Unduh laporan persis seperti template Excel resmi (.xlsx)"
                >
                    <svg class="w-3.5 h-3.5 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Export Excel (.xlsx)</span>
                </a>

                {{-- Import Excel / CSV Button --}}
                <button 
                    type="button" 
                    @click="openImportModal = true"
                    class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg text-xs font-semibold bg-surface-raised border border-border-default text-text-primary hover:bg-surface-muted shadow-none transition-all cursor-pointer whitespace-nowrap shrink-0"
                    title="Impor data stok dari file Excel (.xlsx, .xls) atau CSV"
                >
                    <svg class="w-3.5 h-3.5 text-text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                    <span>Import Excel</span>
                </button>

                <div class="h-4 w-px bg-surface-muted hidden sm:block"></div>

                {{-- Filter Status Dropdown --}}
                <div class="flex items-center gap-1.5">
                    <label class="text-xs font-semibold text-text-secondary whitespace-nowrap">Status:</label>
                    <select 
                        name="status" 
                        x-model="currentStatus"
                        @change="applyFilters()"
                        class="px-2.5 py-1.5 rounded-lg border border-border-default bg-surface-muted/50 text-text-primary text-xs focus:bg-surface-raised focus:outline-none focus:ring-2 focus:ring-focus/20 font-medium cursor-pointer"
                    >
                        <option value="all">Semua Status</option>
                        <option value="normal">Stok Normal</option>
                        <option value="expiring_soon">Mendekati ED (&le; 90 Hari)</option>
                        <option value="expired">Kedaluwarsa (Lewat ED)</option>
                        <option value="low_stock">Stok Menipis</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-surface-muted/70 border-b border-border-default text-xs font-semibold text-text-secondary uppercase tracking-wider">
                        <th class="py-3.5 px-3 w-12 text-center">No</th>
                        <th class="py-3.5 px-4 min-w-[200px]">Nama Produk / Barang</th>
                        <th class="py-3.5 px-3 text-center">Satuan</th>
                        <th class="py-3.5 px-3 text-right">Harga</th>
                        <th class="py-3.5 px-3 text-center bg-info-subtle">Stok Awal</th>
                        <th class="py-3.5 px-3 text-center bg-success-subtle text-success">Masuk</th>
                        <th class="py-3.5 px-3 text-center bg-warning-subtle text-warning">Keluar</th>
                        <th class="py-3.5 px-3 text-center bg-danger-subtle text-danger">Rusak</th>
                        <th class="py-3.5 px-3 text-center bg-info-subtle font-black text-text-primary">Stok Akhir</th>
                        <th class="py-3.5 px-4 min-w-[130px] text-center">Masa Kedaluwarsa (ED)</th>
                        <th class="py-3.5 px-4 min-w-[220px]">Prioritas Ambil / Keterangan</th>
                        <th class="py-3.5 px-4 text-center sticky right-0 bg-surface-muted/95 border-l border-border-subtle shadow-none whitespace-nowrap min-w-[250px]">Aksi</th>
                    </tr>
                </thead>
                <tbody data-inventory-tbody class="divide-y divide-border-subtle">
                    @foreach($rows as $index => $row)
                        <tr
                            x-cloak
                            data-inventory-row
                            data-inventory-id="{{ $row['id'] }}"
                            data-inventory-name="{{ $row['name'] }}"
                            data-inventory-created="{{ $row['created_at_ts'] }}"
                            data-inventory-price="{{ $row['price'] }}"
                            data-inventory-ed="{{ $row['earliest_ed_ts'] ?? '' }}"
                            data-inventory-type="{{ $row['inventory_type'] }}"
                            data-inventory-category="{{ $row['category_id'] }}"
                            data-inventory-search="{{ mb_strtolower($row['name'].' '.($row['category_name'] ?? '')) }}"
                            data-inventory-stock="{{ $row['stok_akhir'] }}"
                            data-inventory-expired="{{ $row['is_expired'] ? 'true' : 'false' }}"
                            data-inventory-expiring-soon="{{ $row['is_expiring_soon'] ? 'true' : 'false' }}"
                            data-inventory-low-stock="{{ $row['is_low_stock'] ? 'true' : 'false' }}"
                            class="hover:bg-surface-muted/60 transition-colors {{ $row['is_expired'] ? 'bg-danger-subtle' : ($row['is_expiring_soon'] ? 'bg-warning-subtle' : '') }}"
                        >
                            {{-- No --}}
                            <td class="py-3.5 px-3 text-center text-text-secondary font-medium">
                                <span data-inventory-row-number>{{ $index + 1 }}</span>
                            </td>

                            {{-- Nama Produk / Barang --}}
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-text-primary text-xs flex items-center gap-1.5 flex-wrap">
                                    <span>{{ $row['name'] }}</span>
                                    @if($row['is_expired'])
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-bold bg-danger-subtle text-danger">KADALUARSA</span>
                                    @elseif($row['is_expiring_soon'])
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-bold bg-warning-subtle text-warning">EXP &le; 90D</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1.5 mt-1 flex-wrap">
                                    <span class="inline-flex items-center px-1.5 py-0.2 rounded text-xs font-semibold 
                                        {{ $row['inventory_type'] === 'retail' ? 'bg-surface-muted text-text-primary border border-border-subtle/60' : 
                                          ($row['inventory_type'] === 'treatment_material' ? 'bg-info-subtle text-brand-primary border border-info-solid/40' : 
                                          'bg-surface-muted text-text-primary border border-border-default') }}">
                                        {{ $row['inventory_type_label'] }}
                                    </span>
                                    @if(!empty($row['category_name']))
                                        <span class="inline-flex items-center px-1.5 py-0.2 rounded text-xs font-medium bg-surface-muted text-text-secondary border border-border-default">
                                            {{ $row['category_name'] }}
                                        </span>
                                    @endif
                                    @if($row['active_batches_count'] > 1)
                                        <span class="text-xs text-brand-primary font-bold bg-info-subtle px-1.5 py-0.2 rounded border border-info-solid/40">
                                            {{ $row['active_batches_count'] }} Kloter Stok
                                        </span>
                                    @endif
                                </div>
                            </td>

                            {{-- Satuan --}}
                            <td class="py-3.5 px-3 text-center text-text-secondary font-semibold">
                                <span class="px-2 py-0.5 bg-surface-muted rounded-md text-xs text-text-primary border border-border-default">
                                    {{ $row['unit'] }}
                                </span>
                            </td>

                            {{-- Harga --}}
                            <td class="py-3.5 px-3 text-right text-text-primary font-medium">
                                @if($row['inventory_type'] === 'operational' || $row['price'] <= 0)
                                    <span class="text-text-secondary italic text-xs">-</span>
                                @else
                                    <span class="font-bold text-text-primary">Rp {{ number_format($row['price'], 0, ',', '.') }}</span>
                                @endif
                            </td>

                            {{-- Stok Awal --}}
                            <td class="py-3.5 px-3 text-center text-text-secondary font-medium bg-info-subtle">
                                {{ number_format($row['stok_awal']) }}
                            </td>

                            {{-- Masuk --}}
                            <td class="py-3.5 px-3 text-center font-bold text-success bg-success-subtle">
                                {{ $row['masuk'] > 0 ? '+' . number_format($row['masuk']) : '0' }}
                            </td>

                            {{-- Keluar --}}
                            <td class="py-3.5 px-3 text-center font-bold text-warning bg-warning-subtle">
                                {{ $row['keluar'] > 0 ? '-' . number_format($row['keluar']) : '0' }}
                            </td>

                            {{-- Rusak / Exp --}}
                            <td class="py-3.5 px-3 text-center font-bold text-danger bg-danger-subtle">
                                {{ $row['rusak'] > 0 ? '-' . number_format($row['rusak']) : '0' }}
                            </td>

                            {{-- Stok Akhir --}}
                            <td class="py-3.5 px-3 text-center bg-info-subtle">
                                <span class="inline-flex items-center justify-center font-black text-sm px-2.5 py-0.5 rounded-lg {{ $row['is_low_stock'] ? 'bg-danger-subtle text-danger border border-danger/30' : 'bg-brand-primary text-white' }}">
                                    {{ number_format($row['stok_akhir']) }}
                                </span>
                            </td>

                            {{-- Expired Date --}}
                            <td class="py-3.5 px-4 text-center">
                                @if($row['is_expired'])
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md font-bold text-danger bg-danger-subtle border border-danger/30 text-xs">
                                        <x-ui.icon name="alert-triangle" size="xs" class="text-danger shrink-0" />
                                        <span>{{ $row['expired_date_display'] }}</span>
                                    </span>
                                @elseif($row['is_expiring_soon'])
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md font-bold text-warning bg-warning-subtle border border-warning/30 text-xs">
                                        <x-ui.icon name="clock" size="xs" class="text-warning shrink-0" />
                                        <span>{{ $row['expired_date_display'] }}</span>
                                    </span>
                                @else
                                    <span class="text-text-secondary font-medium text-xs">
                                        {{ $row['expired_date_display'] }}
                                    </span>
                                @endif
                            </td>

                            {{-- Prioritas Ambil / Keterangan --}}
                            <td class="py-3.5 px-4">
                                @if($row['fefo_recommendation'])
                                    @php
                                        $hasExpiry = $row['fefo_recommendation']['expired_date'] !== 'Tidak ada ED' && $row['fefo_recommendation']['expired_date'] !== '-';
                                    @endphp
                                    <div
                                        data-batch-code="{{ $row['fefo_recommendation']['batch_code'] }}"
                                        class="p-2.5 rounded-lg bg-info-subtle border border-info-solid/40 text-xs text-brand-primary"
                                    >
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-bold text-brand-primary flex items-center gap-1">
                                                <x-ui.icon name="{{ $hasExpiry ? 'clock' : 'package' }}" size="xs" class="text-brand-primary shrink-0" />
                                                <span>{{ $hasExpiry ? 'ED ' . $row['fefo_recommendation']['expired_date'] : 'Tanpa Tanggal ED' }}</span>
                                            </span>
                                            <span class="font-bold text-brand-primary bg-surface-raised px-1.5 py-0.2 rounded border border-info-solid/40 text-xs whitespace-nowrap">
                                                Sisa: {{ $row['fefo_recommendation']['stock'] }} {{ $row['unit'] }}
                                            </span>
                                        </div>
                                        <div class="mt-0.5 text-brand-primary/90 text-[11px]">
                                            @if($row['active_batches_count'] > 1)
                                                {{ $hasExpiry ? 'Ambil stok ED ini lebih dulu' : 'Ambil stok masuk terlama lebih dulu' }}
                                            @else
                                                Stok aktif siap digunakan
                                            @endif
                                        </div>
                                    </div>
                                @elseif($row['keterangan'])
                                    <span class="text-text-secondary text-xs leading-relaxed block">{{ $row['keterangan'] }}</span>
                                @elseif($row['stok_akhir'] <= 0)
                                    <span class="text-text-muted italic text-xs">Stok kosong — klik + Stok</span>
                                @else
                                    <span class="text-text-secondary italic text-xs">-</span>
                                @endif
                            </td>

                            {{-- Aksi (Pinned to right, styled identically to Treatments & Products) --}}
                            <td class="py-3.5 px-4 text-center sticky right-0 bg-surface-raised/95 border-l border-border-subtle shadow-none whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5 justify-center">
                                    {{-- Quick Restock --}}
                                    <x-ui.table-action 
                                        type="stock" 
                                        label="Stok"
                                        title="Tambah Stok Masuk (+)" 
                                        @click="openStockModal({{ $row['id'] }})"
                                    />

                                    {{-- View Stock Lots --}}
                                    <x-ui.table-action 
                                        type="batch" 
                                        label="Kloter"
                                        title="Lihat rincian kloter masuk & tanggal kedaluwarsa" 
                                        @click="viewBatches({{ $row['id'] }})"
                                    />

                                    {{-- Record Wastage --}}
                                    <x-ui.table-action 
                                        type="wastage" 
                                        label="Rusak"
                                        title="Catat Barang Rusak / Kadaluarsa" 
                                        @click="openWastageModal({{ $row['id'] }})"
                                    />

                                    {{-- Safe Delete Item --}}
                                    <x-ui.table-action 
                                        type="delete" 
                                        label="Hapus"
                                        title="Hapus Data Barang (Hanya jika stok 0)" 
                                        @click="confirmDeleteItem({{ $row['id'] }}, '{{ addslashes($row['name']) }}', {{ $row['stok_akhir'] }})"
                                    />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    <tr x-cloak hidden data-inventory-empty-row>
                        <td colspan="12" class="py-12 text-center text-text-secondary">
                            <div class="max-w-xs mx-auto">
                                <div class="h-12 w-12 rounded-lg bg-surface-muted text-text-secondary flex items-center justify-center mx-auto mb-3">
                                    <x-ui.icon name="package" size="md" />
                                </div>
                                <p class="text-xs font-semibold text-text-primary">Tidak ada data stok ditemukan</p>
                                <p class="text-xs text-text-secondary mt-1">Coba sesuaikan kata kunci pencarian atau reset filter klasifikasi Anda.</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- MODAL 1: STOK MASUK (RESTOCK BATCH)                                       --}}
    {{-- ========================================================================= --}}
    <div 
        x-show="showStockModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog" 
        aria-modal="true"
    >
        <div class="fixed inset-0 bg-brand-primary/60 transition-opacity" @click="showStockModal = false"></div>
        <div class="flex min-h-screen items-end sm:items-center justify-center p-0 sm:p-4">
            <div class="relative w-full max-w-lg max-h-[90dvh] flex flex-col rounded-t-lg sm:rounded-lg bg-surface-raised shadow-overlay border border-border-default overflow-hidden text-text-primary">
                {{-- Modal Header (Sticky) --}}
                <div class="px-5 py-4 border-b border-border-default flex items-center justify-between shrink-0 bg-surface-raised">
                    <div>
                        <h3 class="font-sans font-bold text-text-primary text-base">Penerimaan Stok Masuk</h3>
                        <p class="text-xs text-text-secondary mt-0.5">Tambahkan jumlah stok masuk beserta tanggal kedaluwarsanya (dicatat otomatis sebagai kloter baru).</p>
                    </div>
                    <button type="button" @click="showStockModal = false" class="h-8 w-8 flex items-center justify-center rounded-md text-text-secondary hover:text-text-primary hover:bg-surface-muted transition-colors cursor-pointer" title="Tutup">
                        <x-ui.icon name="x" size="xs" />
                    </button>
                </div>

                {{-- Form with Scrollable Body & Sticky Footer --}}
                <form action="{{ route('admin.inventory.stock') }}" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    @csrf

                    <div class="p-5 overflow-y-auto space-y-4 flex-1 [scrollbar-width:thin]">
                        {{-- Pilih Item --}}
                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1.5">Pilih Barang / Produk <span class="text-danger">*</span></label>
                            <select 
                                name="item_id" 
                                x-model="stockForm.item_id" 
                                @change="onStockItemChange()"
                                required 
                                class="w-full min-h-[40px] rounded-md border border-border-control bg-surface py-2 px-3 text-xs font-medium text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary/20 focus:outline-none transition-colors cursor-pointer"
                            >
                                <option value="">-- Pilih Barang --</option>
                                @foreach($items as $itm)
                                    <option value="{{ $itm->id }}" data-unit="{{ $itm->unit }}" data-type="{{ $itm->inventory_type }}">
                                        [{{ $itm->inventory_type_label }}] {{ $itm->name }} (Sisa: {{ $itm->stock }} {{ $itm->unit }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Jumlah Masuk & Satuan --}}
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-text-primary mb-1.5">Jumlah Masuk <span class="text-danger">*</span></label>
                                <input 
                                    type="number" 
                                    name="quantity" 
                                    min="1" 
                                    required 
                                    placeholder="Contoh: 10" 
                                    class="w-full min-h-[40px] rounded-md border border-border-control bg-surface py-2 px-3 text-xs text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary/20 focus:outline-none tabular-nums transition-colors"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-text-primary mb-1.5">Satuan</label>
                                <div class="w-full min-h-[40px] px-3 py-2 rounded-md border border-border-default bg-surface-muted/50 text-xs font-medium text-text-secondary flex items-center font-mono">
                                    <span x-text="selectedStockItemUnit || 'Pcs'"></span>
                                </div>
                            </div>
                        </div>

                        {{-- Tanggal Kedaluwarsa --}}
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-xs font-semibold text-text-primary">Tanggal Kedaluwarsa (ED)</label>
                                <span 
                                    class="text-[11px] font-medium px-1.5 py-0.2 rounded"
                                    :class="selectedStockItemType === 'operational' ? 'bg-surface-muted text-brand-primary border border-border-default font-semibold' : 'text-text-secondary'"
                                    x-text="selectedStockItemType === 'operational' ? 'Opsional / Tanpa ED' : 'Disarankan diisi'"
                                ></span>
                            </div>
                            <x-ui.date-picker 
                                name="expired_date" 
                                :label="null"
                                placeholder="Pilih tanggal ED (kosongkan jika tidak ada)" 
                            />
                            <p class="text-[11px] text-text-secondary mt-1.5 leading-relaxed" x-show="selectedStockItemType === 'operational'">
                                Kosongkan jika barang operasional (masker, tisu, sarung tangan) tidak memiliki tanggal kedaluwarsa.
                            </p>
                        </div>

                        {{-- Catatan / No Faktur --}}
                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1.5">Catatan / Supplier / No. Faktur</label>
                            <input 
                                type="text" 
                                name="notes" 
                                placeholder="Contoh: Dari Distributor Resmi - Faktur #INV/2026/10" 
                                class="w-full min-h-[40px] rounded-md border border-border-control bg-surface py-2 px-3 text-xs text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary/20 focus:outline-none transition-colors"
                            />
                        </div>
                    </div>

                    {{-- Sticky Modal Footer --}}
                    <div class="px-5 py-3.5 border-t border-border-default bg-surface-muted/30 flex items-center justify-end gap-2.5 shrink-0">
                        <button 
                            type="button" 
                            @click="showStockModal = false" 
                            class="min-h-[40px] px-4 py-2 rounded-md text-xs font-semibold border border-border-control bg-transparent text-text-primary hover:bg-surface-muted transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button 
                            type="submit" 
                            class="min-h-[40px] px-4 py-2 rounded-md text-xs font-semibold bg-brand-primary hover:bg-brand-primary-hover text-text-inverse shadow-none transition-colors cursor-pointer"
                        >
                            Simpan Stok Masuk
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- MODAL 2: CATAT RUSAK / KADALUARSA (WASTAGE)                               --}}
    {{-- ========================================================================= --}}
    <div 
        x-show="showWastageModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog" 
        aria-modal="true"
    >
        <div class="fixed inset-0 bg-brand-primary/60 transition-opacity" @click="showWastageModal = false"></div>
        <div class="flex min-h-screen items-end sm:items-center justify-center p-0 sm:p-4">
            <div class="relative w-full max-w-lg max-h-[90dvh] flex flex-col rounded-t-lg sm:rounded-lg bg-surface-raised shadow-overlay border border-border-default overflow-hidden text-text-primary">
                {{-- Modal Header (Sticky) --}}
                <div class="px-5 py-4 border-b border-border-default flex items-center justify-between shrink-0 bg-surface-raised">
                    <div>
                        <h3 class="font-sans font-bold text-text-primary text-base">Pencatatan Barang Rusak / Kedaluwarsa</h3>
                        <p class="text-xs text-text-secondary mt-0.5">Keluarkan barang yang rusak, pecah saat tindakan, atau melewati masa ED.</p>
                    </div>
                    <button type="button" @click="showWastageModal = false" class="h-8 w-8 flex items-center justify-center rounded-md text-text-secondary hover:text-text-primary hover:bg-surface-muted transition-colors cursor-pointer" title="Tutup">
                        <x-ui.icon name="x" size="xs" />
                    </button>
                </div>

                {{-- Form with Scrollable Body & Sticky Footer --}}
                <form action="{{ route('admin.inventory.wastage') }}" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    @csrf

                    <div class="p-5 overflow-y-auto space-y-4 flex-1 [scrollbar-width:thin]">
                        {{-- Pilih Item --}}
                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1.5">Pilih Barang <span class="text-danger">*</span></label>
                            <select 
                                id="wastage-item-select"
                                name="item_id" 
                                x-model="wastageForm.item_id" 
                                @change="onWastageItemChange()"
                                required 
                                class="w-full min-h-[40px] rounded-md border border-border-control bg-surface py-2 px-3 text-xs font-medium text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary/20 focus:outline-none transition-colors cursor-pointer"
                            >
                                <option value="">-- Pilih Barang --</option>
                                @foreach($items as $itm)
                                    <option value="{{ $itm->id }}" data-name="{{ $itm->name }}" data-unit="{{ $itm->unit }}" data-stock="{{ $itm->stock }}">
                                        [{{ $itm->inventory_type_label }}] {{ $itm->name }} (Sisa: {{ $itm->stock }} {{ $itm->unit }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Ringkasan Sisa Stok Barang Terpilih --}}
                        <div x-show="selectedWastageItemName" class="p-3.5 rounded-md bg-surface-muted/50 border border-border-default flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2">
                                <x-ui.icon name="package" size="xs" class="text-text-secondary shrink-0" />
                                <span class="text-text-secondary">Barang:</span>
                                <span class="font-semibold text-text-primary" x-text="selectedWastageItemName"></span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="text-text-secondary">Sisa Stok Fisik:</span>
                                <span class="font-bold font-mono tabular-nums text-text-primary bg-surface-raised px-2.5 py-1 rounded border border-border-default" x-text="selectedWastageItemStock + ' ' + selectedWastageItemUnit"></span>
                            </div>
                        </div>

                        {{-- Kategori Pengurangan & Sumber Batch --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-text-primary mb-1.5">Kategori Pengurangan <span class="text-danger">*</span></label>
                                <select 
                                    name="type" 
                                    x-model="wastageForm.type"
                                    required 
                                    class="w-full min-h-[40px] rounded-md border border-border-control bg-surface py-2 px-3 text-xs font-medium text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary/20 focus:outline-none transition-colors cursor-pointer"
                                >
                                    <option value="damaged">Barang Rusak / Cacat Fisik</option>
                                    <option value="expired_waste">Barang Kedaluwarsa (Lewat ED)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-text-primary mb-1.5">Pilih Kloter Stok</label>
                                <select 
                                    name="item_batch_id" 
                                    x-model="wastageForm.item_batch_id"
                                    class="w-full min-h-[40px] rounded-md border border-border-control bg-surface py-2 px-3 text-xs font-medium text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary/20 focus:outline-none transition-colors cursor-pointer"
                                >
                                    <option value="">Otomatis (ED Terdekat / Masuk Duluan)</option>
                                    <template x-for="(b, idx) in wastageItemBatches" :key="b.id">
                                        <option :value="b.id" x-text="'Kloter #' + (idx + 1) + ' — ' + ((b.expired_date && b.expired_date !== 'Tidak ada ED') ? 'ED ' + b.expired_date : 'Tanpa ED') + ' (Sisa: ' + b.stock + ')'"></option>
                                    </template>
                                </select>
                            </div>
                        </div>

                        {{-- Jumlah & Satuan --}}
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-text-primary mb-1.5">Jumlah Pengurangan <span class="text-danger">*</span></label>
                                <input 
                                    type="number" 
                                    name="quantity" 
                                    min="1" 
                                    :max="selectedWastageItemStock || 9999"
                                    required 
                                    placeholder="Contoh: 1" 
                                    class="w-full min-h-[40px] rounded-md border border-border-control bg-surface py-2 px-3 text-xs text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary/20 focus:outline-none tabular-nums transition-colors"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-text-primary mb-1.5">Satuan</label>
                                <div class="w-full min-h-[40px] px-3 py-2 rounded-md border border-border-default bg-surface-muted/50 text-xs font-medium text-text-secondary flex items-center font-mono">
                                    <span x-text="selectedWastageItemUnit || 'Pcs'"></span>
                                </div>
                            </div>
                        </div>

                        {{-- Alasan / Keterangan --}}
                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1.5">Alasan / Keterangan Kerusakan <span class="text-danger">*</span></label>
                            <textarea 
                                name="reason" 
                                rows="2" 
                                required 
                                placeholder="Contoh: Ampul pecah saat dibuka oleh perawat / Segel rusak saat pengiriman" 
                                class="w-full rounded-md border border-border-control bg-surface py-2 px-3 text-xs text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary/20 focus:outline-none transition-colors"
                            ></textarea>
                        </div>

                        {{-- Info Alur Transparan --}}
                        <div class="p-3.5 rounded-md border border-border-default bg-surface-muted/40 text-text-secondary text-xs flex items-start gap-2.5 leading-relaxed">
                            <x-ui.icon name="info" size="xs" class="text-brand-secondary shrink-0 mt-0.5" />
                            <div>
                                <span class="font-semibold text-text-primary">Alur Inventaris:</span> Pengurangan ini memotong stok fisik secara langsung dan dicatat ke mutasi <strong>RUSAK/KADALUARSA</strong> pada rekapitulasi inventaris (terpisah dari pemakaian tindakan & penjualan kasir).
                            </div>
                        </div>
                    </div>

                    {{-- Sticky Modal Footer --}}
                    <div class="px-5 py-3.5 border-t border-border-default bg-surface-muted/30 flex items-center justify-end gap-2.5 shrink-0">
                        <button 
                            type="button" 
                            @click="showWastageModal = false" 
                            class="min-h-[40px] px-4 py-2 rounded-md text-xs font-semibold border border-border-control bg-transparent text-text-primary hover:bg-surface-muted transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button 
                            type="submit" 
                            class="min-h-[40px] px-4 py-2 rounded-md text-xs font-semibold bg-danger hover:bg-danger/90 text-white shadow-none transition-colors cursor-pointer"
                        >
                            Keluarkan dari Stok
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- MODAL 3: TAMBAH BARANG BARU (RETAIL / MEDIS / OPERASIONAL)                --}}
    {{-- ========================================================================= --}}
    <div 
        x-show="openItemModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog" 
        aria-modal="true"
    >
        <div class="fixed inset-0 bg-brand-primary/60 transition-opacity" @click="openItemModal = false"></div>
        <div class="flex min-h-screen items-end sm:items-center justify-center p-0 sm:p-4">
            <div class="relative w-full max-w-2xl max-h-[90dvh] flex flex-col rounded-t-lg sm:rounded-lg bg-surface-raised shadow-overlay border border-border-default overflow-hidden text-text-primary">
                {{-- Modal Header (Sticky) --}}
                <div class="px-5 py-4 border-b border-border-default flex items-center justify-between shrink-0 bg-surface-raised">
                    <div>
                        <h3 class="font-sans font-bold text-text-primary text-base">Tambah Barang Inventaris Baru</h3>
                        <p class="text-xs text-text-secondary mt-0.5">Daftarkan produk skincare, bahan tindakan dokter, atau alat operasional klinik.</p>
                    </div>
                    <button type="button" @click="openItemModal = false" class="h-8 w-8 flex items-center justify-center rounded-md text-text-secondary hover:text-text-primary hover:bg-surface-muted transition-colors cursor-pointer" title="Tutup">
                        <x-ui.icon name="x" size="xs" />
                    </button>
                </div>

                {{-- Form with Scrollable Body & Sticky Footer --}}
                <form action="{{ route('admin.inventory.items') }}" method="POST" enctype="multipart/form-data" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    @csrf

                    <div class="p-5 overflow-y-auto space-y-4 flex-1 [scrollbar-width:thin]">
                        {{-- Nama Barang --}}
                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1.5">Nama Barang / Produk / Alat BHP <span class="text-danger">*</span></label>
                            <input 
                                type="text" 
                                name="name" 
                                value="{{ old('name') }}"
                                required 
                                :placeholder="newItemType === 'operational' ? 'Contoh: Masker Medis 3-Ply / Sarung Tangan Nitrile S / Tisu Wajah' : (newItemType === 'treatment_material' ? 'Contoh: Hyaron Pre-filled Syringe / NCTF 135 HA Vial' : 'Contoh: Facial Wash Gentle / Sunscreen Glow SPF 50')" 
                                class="w-full min-h-[40px] rounded-md border border-border-control bg-surface py-2 px-3 text-xs text-text-primary placeholder:text-text-muted focus:border-brand-primary focus:ring-1 focus:ring-brand-primary/20 focus:outline-none transition-colors"
                            />
                        </div>

                        {{-- Tipe Klasifikasi & Kategori --}}
                        <div class="space-y-2.5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-text-primary mb-1.5">Klasifikasi Barang <span class="text-danger">*</span></label>
                                    <select 
                                        name="inventory_type" 
                                        x-model="newItemType" 
                                        @change="onNewItemTypeChange()"
                                        required 
                                        class="w-full min-h-[40px] rounded-md border border-border-control bg-surface py-2 px-3 text-xs font-semibold text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary/20 focus:outline-none transition-colors cursor-pointer"
                                    >
                                        <option value="retail">Produk Skincare (Retail)</option>
                                        <option value="treatment_material">Bahan Tindakan Medis</option>
                                        <option value="operational">Alat Operasional / BHP</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-text-primary mb-1.5" x-text="newItemType === 'retail' ? 'Kategori Produk / Inventaris' : 'Kategori Inventaris'"></label>
                                    <select 
                                        name="category_id" 
                                        class="w-full min-h-[40px] rounded-md border border-border-control bg-surface py-2 px-3 text-xs font-medium text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary/20 focus:outline-none transition-colors cursor-pointer"
                                    >
                                        <option value="">-- Tanpa Kategori --</option>
                                        @foreach($categories as $cat)
                                            <option value="{{ $cat->id }}" @selected(old('category_id') == $cat->id)>{{ $cat->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            {{-- Contextual Classification Helper Banner --}}
                            <div class="rounded-md border border-border-default bg-surface-muted/40 px-3.5 py-2.5 text-xs text-text-secondary flex items-start gap-2.5 leading-relaxed">
                                <x-ui.icon name="info" size="xs" class="text-brand-primary shrink-0 mt-0.5" />
                                <div>
                                    <template x-if="newItemType === 'retail'">
                                        <span><strong class="text-text-primary font-semibold">Produk Skincare (Retail):</strong> Terhubung langsung dengan Katalog Produk &amp; Kasir POS. Wajib menyertakan harga normal dan stok awal minimal 1 unit (foto opsional).</span>
                                    </template>
                                    <template x-if="newItemType === 'treatment_material'">
                                        <span><strong class="text-text-primary font-semibold">Bahan Tindakan Medis:</strong> Serum, ampul, atau bahan dokter untuk tindakan klinis. Wajib mengisi stok awal minimal 1 unit; stok dengan ED terdekat otomatis dipakai lebih dulu.</span>
                                    </template>
                                    <template x-if="newItemType === 'operational'">
                                        <span><strong class="text-text-primary font-semibold">Alat Operasional / BHP:</strong> Barang seperti masker, sarung tangan, tisu, kapas, atau spuit (tanpa harga jual pasien). Wajib mengisi stok awal minimal 1 unit; <strong>tanggal ED opsional</strong>.</span>
                                    </template>
                                </div>
                            </div>
                        </div>

                        {{-- Satuan & Harga Normal (khusus Retail) --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-start">
                            <div class="relative" :class="newItemType !== 'retail' ? 'sm:col-span-2' : ''" @click.outside="unitDropdownOpen = false">
                                <label class="block text-xs font-semibold text-text-primary mb-1.5">Satuan Barang <span class="text-danger">*</span></label>
                                <div class="relative">
                                    <input 
                                        type="text" 
                                        name="unit" 
                                        x-model="newItemUnit"
                                        @focus="unitDropdownOpen = true"
                                        @keydown.escape.stop="unitDropdownOpen = false"
                                        autocomplete="off"
                                        required 
                                        placeholder="Pilih atau ketik satuan..." 
                                        class="w-full min-h-[40px] rounded-md border border-border-control bg-surface py-2 pl-3 pr-9 text-xs font-medium text-text-primary placeholder:text-text-muted focus:border-brand-primary focus:ring-1 focus:ring-brand-primary/20 focus:outline-none transition-colors"
                                    />
                                    <button 
                                        type="button"
                                        @click="unitDropdownOpen = !unitDropdownOpen"
                                        tabindex="-1"
                                        class="absolute inset-y-0 right-0 px-2.5 flex items-center text-text-muted hover:text-text-primary cursor-pointer"
                                        title="Pilih daftar satuan"
                                    >
                                        <span class="transition-transform duration-150" :class="unitDropdownOpen ? 'rotate-180' : ''">
                                            <x-ui.icon name="chevron-down" size="2xs" />
                                        </span>
                                    </button>

                                    {{-- Custom Styled Dropdown --}}
                                    <div 
                                        x-show="unitDropdownOpen"
                                        x-cloak
                                        x-transition:enter="transition ease-out duration-100"
                                        x-transition:enter-start="opacity-0 translate-y-0.5"
                                        x-transition:enter-end="opacity-100 translate-y-0"
                                        class="absolute left-0 right-0 mt-1 z-50 rounded-md bg-surface-raised border border-border-default shadow-overlay max-h-48 overflow-y-auto py-1 [scrollbar-width:thin]"
                                    >
                                        <div class="px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-text-muted border-b border-border-subtle">
                                            Pilih Satuan Klinis
                                        </div>
                                        <template x-for="opt in allUnitOptions" :key="opt.value">
                                            <button
                                                type="button"
                                                @click="newItemUnit = opt.value; unitDropdownOpen = false"
                                                class="w-full px-3 py-1.5 text-left text-xs flex items-center justify-between hover:bg-surface-muted transition-colors cursor-pointer"
                                                :class="newItemUnit === opt.value ? 'bg-surface-muted font-bold text-brand-primary' : 'text-text-primary'"
                                            >
                                                <span x-text="opt.value"></span>
                                                <span class="text-[11px] text-text-secondary" x-text="opt.desc"></span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            {{-- Harga Normal (Wajib untuk Retail) --}}
                            <div x-show="newItemType === 'retail'" x-transition>
                                <label class="block text-xs font-semibold text-text-primary mb-1.5">Harga Normal / Jual Pasien (Rp) <span class="text-danger">*</span></label>
                                <input 
                                    type="text" 
                                    inputmode="numeric"
                                    data-currency-input
                                    name="normal_price" 
                                    value="{{ old('normal_price') }}"
                                    :required="newItemType === 'retail'"
                                    :disabled="newItemType !== 'retail'"
                                    placeholder="Contoh: 150.000" 
                                    class="w-full min-h-[40px] rounded-md border border-border-control bg-surface py-2 px-3 text-xs text-text-primary placeholder:text-text-muted focus:border-brand-primary focus:ring-1 focus:ring-brand-primary/20 focus:outline-none tabular-nums font-mono transition-colors"
                                />
                            </div>
                        </div>

                        {{-- Stok Awal Wajib >= 1, Tanggal Kedaluwarsa (Opsional) & Batas Minimum --}}
                        <div class="p-3.5 rounded-md border border-border-default bg-surface/60 space-y-3.5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-start">
                                <div>
                                    <label class="block text-xs font-semibold text-text-primary mb-1.5">Stok Awal Fisik <span class="text-danger">*</span></label>
                                    <input 
                                        type="number" 
                                        name="initial_stock" 
                                        min="1" 
                                        required
                                        value="{{ old('initial_stock', '') }}"
                                        placeholder="Minimal 1 (Contoh: 10)" 
                                        class="w-full min-h-[40px] rounded-md border border-border-control bg-surface py-2 px-3 text-xs text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary/20 focus:outline-none tabular-nums font-mono transition-colors"
                                    />
                                    <p class="text-[11px] text-text-secondary mt-1">Wajib diisi minimal 1 agar kloter stok FEFO langsung tercatat.</p>
                                </div>
                                <div>
                                    <div class="flex items-center justify-between mb-1.5">
                                        <label class="block text-xs font-semibold text-text-primary">Tanggal Kedaluwarsa (ED)</label>
                                        <span 
                                            class="text-[11px] font-medium px-1.5 py-0.2 rounded"
                                            :class="newItemType === 'operational' ? 'bg-surface-muted text-brand-primary border border-border-default font-semibold' : 'text-text-secondary'"
                                            x-text="newItemType === 'operational' ? 'Opsional / Tanpa ED' : 'Opsional'"
                                        ></span>
                                    </div>
                                    <x-ui.date-picker 
                                        name="expired_date" 
                                        :label="null"
                                        align="right"
                                        placeholder="Kosongkan jika tanpa ED" 
                                    />
                                </div>
                            </div>

                            {{-- Min Stock Alert --}}
                            <div class="pt-2 border-t border-border-subtle flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div class="flex-1">
                                    <label class="block text-xs font-semibold text-text-primary">Peringatan Stok Menipis (Batas Minimum)</label>
                                    <p class="text-[11px] text-text-secondary mt-0.5">Notifikasi aktif saat sisa stok mencapai atau di bawah angka ini.</p>
                                </div>
                                <div class="w-full sm:w-32 shrink-0">
                                    <input 
                                        type="number" 
                                        name="min_stock_alert" 
                                        min="1" 
                                        value="{{ old('min_stock_alert', 5) }}" 
                                        class="w-full min-h-[40px] rounded-md border border-border-control bg-surface py-2 px-3 text-xs font-semibold text-text-primary text-center focus:border-brand-primary focus:ring-1 focus:ring-brand-primary/20 focus:outline-none tabular-nums font-mono transition-colors"
                                    />
                                </div>
                            </div>
                        </div>

                        {{-- Detail Katalog Produk Skincare (Hanya tampil saat klasifikasi Produk Skincare Retail) --}}
                        <div x-show="newItemType === 'retail'" x-cloak x-transition class="p-3.5 rounded-md border border-border-default bg-surface-muted/30 space-y-3.5">
                            <div class="flex items-center justify-between border-b border-border-subtle pb-2">
                                <div>
                                    <h4 class="text-xs font-bold text-text-primary">Detail Katalog Produk Skincare</h4>
                                    <p class="text-[11px] text-text-secondary">Menyelaraskan tampilan halaman Produk Skincare, Kasir POS, dan toko publik.</p>
                                </div>
                                <span class="text-[11px] font-semibold text-brand-primary bg-surface px-2 py-0.5 rounded border border-border-default">Katalog &amp; POS</span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-text-primary mb-1.5">Ukuran / Isi Kemasan</label>
                                    <input 
                                        type="text" 
                                        name="size" 
                                        value="{{ old('size') }}"
                                        :disabled="newItemType !== 'retail'"
                                        placeholder="Contoh: 100 ml atau 30 gr" 
                                        class="w-full min-h-[40px] rounded-md border border-border-control bg-surface py-2 px-3 text-xs text-text-primary placeholder:text-text-muted focus:border-brand-primary focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-text-primary mb-1.5">Harga Promo (Rp, Opsional)</label>
                                    <input 
                                        type="text" 
                                        inputmode="numeric"
                                        data-currency-input
                                        name="promo_price" 
                                        value="{{ old('promo_price') }}"
                                        :disabled="newItemType !== 'retail'"
                                        placeholder="Contoh: 125.000" 
                                        class="w-full min-h-[40px] rounded-md border border-border-control bg-surface py-2 px-3 text-xs text-text-primary placeholder:text-text-muted focus:border-brand-primary focus:outline-none tabular-nums font-mono"
                                    />
                                </div>
                                <div>
                                    <x-ui.date-picker 
                                        name="promo_start" 
                                        label="Periode Promo Mulai" 
                                        placeholder="Pilih tgl mulai" 
                                    />
                                </div>
                                <div>
                                    <x-ui.date-picker 
                                        name="promo_end" 
                                        label="Periode Promo Selesai" 
                                        align="right"
                                        placeholder="Pilih tgl selesai" 
                                    />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-text-primary mb-1.5">Status Publikasi</label>
                                    <select 
                                        name="status" 
                                        :disabled="newItemType !== 'retail'"
                                        class="w-full min-h-[40px] rounded-md border border-border-control bg-surface py-2 px-3 text-xs font-medium text-text-primary focus:border-brand-primary focus:outline-none cursor-pointer"
                                    >
                                        <option value="active">Aktif (Tayang di Katalog &amp; POS)</option>
                                        <option value="draft">Draft (Simpan Internal)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-text-primary mb-1.5">Poin Reward Member</label>
                                    <div class="w-full min-h-[40px] px-3 py-2 rounded-md border border-border-default bg-surface-muted flex items-center text-[11px] text-text-secondary">
                                        Dihitung otomatis dari harga &amp; Aturan Poin
                                    </div>
                                </div>
                            </div>

                            {{-- Foto Produk (Opsional) --}}
                            <div class="rounded-md border border-border-subtle bg-surface p-3 space-y-2">
                                <div class="flex items-center justify-between">
                                    <label class="block text-xs font-semibold text-text-primary">Foto Produk (Opsional)</label>
                                    <span class="text-[11px] text-text-secondary">Kosongkan untuk memakai gambar bawaan</span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <div class="h-16 w-16 shrink-0 rounded-md border border-dashed border-border-control bg-surface-muted/40 flex items-center justify-center overflow-hidden">
                                        <template x-if="retailPhotoPreviewUrl">
                                            <img :src="retailPhotoPreviewUrl" alt="Preview" class="h-full w-full object-cover" decoding="async">
                                        </template>
                                        <template x-if="!retailPhotoPreviewUrl">
                                            <x-ui.icon name="image" size="sm" class="text-text-muted" />
                                        </template>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <input 
                                            type="file" 
                                            name="image_file" 
                                            x-ref="retailImageFile"
                                            :disabled="newItemType !== 'retail'"
                                            accept="image/png,image/jpeg,image/jpg,image/webp" 
                                            @change="handleRetailFileSelect($event)"
                                            class="block w-full text-xs text-text-secondary file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border file:border-border-control file:text-xs file:font-semibold file:bg-surface-muted file:text-text-primary hover:file:bg-surface cursor-pointer"
                                        />
                                        <div class="flex items-center justify-between mt-1">
                                            <span class="text-[11px] text-text-secondary truncate" x-text="retailPhotoName || 'PNG, JPG, WebP (Maks. 20MB)'"></span>
                                            <button type="button" x-show="retailPhotoPreviewUrl" @click="clearRetailPhoto()" class="text-[11px] font-semibold text-danger hover:underline cursor-pointer">Hapus foto</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-text-primary mb-1.5">Deskripsi Produk</label>
                                <textarea 
                                    name="description" 
                                    rows="2" 
                                    :disabled="newItemType !== 'retail'"
                                    placeholder="Formula pembersih dengan pH seimbang..." 
                                    class="w-full rounded-md border border-border-control bg-surface py-2 px-3 text-xs text-text-primary focus:border-brand-primary focus:outline-none"
                                >{{ old('description') }}</textarea>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-text-primary mb-1.5">Manfaat / Keunggulan (1 baris per poin)</label>
                                <textarea 
                                    name="benefits" 
                                    rows="2" 
                                    :disabled="newItemType !== 'retail'"
                                    placeholder="Menjaga kelembapan skin barrier&#10;Bebas SLS dan alkohol" 
                                    class="w-full rounded-md border border-border-control bg-surface py-2 px-3 text-xs text-text-primary focus:border-brand-primary focus:outline-none"
                                >{{ old('benefits') }}</textarea>
                            </div>

                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-text-primary cursor-pointer min-h-[36px]">
                                <input 
                                    type="checkbox" 
                                    name="is_featured" 
                                    value="1" 
                                    :disabled="newItemType !== 'retail'"
                                    @checked(old('is_featured'))
                                    class="rounded border-border-control text-brand-primary focus:ring-brand-primary w-4 h-4" 
                                />
                                <span>Tampilkan sebagai produk unggulan di homepage</span>
                            </label>
                        </div>
                    </div>

                    {{-- Sticky Modal Footer --}}
                    <div class="px-5 py-3.5 border-t border-border-default bg-surface-muted/30 flex items-center justify-end gap-2.5 shrink-0">
                        <button 
                            type="button" 
                            @click="openItemModal = false" 
                            class="min-h-[40px] px-4 py-2 rounded-md text-xs font-semibold border border-border-control bg-transparent text-text-primary hover:bg-surface-muted transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button 
                            type="submit" 
                            class="min-h-[40px] px-4 py-2 rounded-md text-xs font-semibold bg-brand-primary hover:bg-brand-primary-hover text-text-inverse shadow-none transition-colors cursor-pointer"
                        >
                            Daftarkan Barang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- MODAL 4: DETAIL RINCIAN BATCH & REKOMENDASI FEFO                          --}}
    {{-- ========================================================================= --}}
    <div 
        x-show="showBatchesModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog" 
        aria-modal="true"
    >
        <div class="fixed inset-0 bg-brand-primary/60 transition-opacity" @click="showBatchesModal = false"></div>
        <div class="flex min-h-screen items-end sm:items-center justify-center p-0 sm:p-4">
            <div class="relative w-full max-w-2xl max-h-[90dvh] flex flex-col rounded-t-lg sm:rounded-lg bg-surface-raised shadow-overlay border border-border-default overflow-hidden text-text-primary">
                {{-- Modal Header (Sticky) --}}
                <div class="px-5 py-4 border-b border-border-default flex items-center justify-between shrink-0 bg-surface-raised">
                    <div>
                        <h3 class="font-sans font-bold text-text-primary text-base flex items-center gap-2">
                            <span x-text="activeBatchItem ? activeBatchItem.name : 'Rincian Kloter Stok'"></span>
                        </h3>
                        <p class="text-xs text-text-secondary mt-0.5">Daftar stok yang tersedia beserta urutan pemakaian otomatis berdasarkan tanggal kedaluwarsa terdekat.</p>
                    </div>
                    <button type="button" @click="showBatchesModal = false" class="h-8 w-8 flex items-center justify-center rounded-md text-text-secondary hover:text-text-primary hover:bg-surface-muted transition-colors cursor-pointer" title="Tutup">
                        <x-ui.icon name="x" size="xs" />
                    </button>
                </div>

                {{-- Scrollable Modal Content --}}
                <div class="p-5 overflow-y-auto space-y-4 flex-1 [scrollbar-width:thin]">
                    <template x-if="loadingBatches">
                        <div class="py-12 text-center text-text-secondary">
                            <svg class="w-8 h-8 animate-spin mx-auto text-text-secondary mb-2" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                            <p class="text-xs">Memuat rincian stok dari gudang...</p>
                        </div>
                    </template>

                    <template x-if="!loadingBatches && activeItemBatches.length === 0">
                        <div class="py-8 text-center text-text-secondary">
                            <x-ui.icon name="package" size="lg" class="mx-auto text-text-muted mb-2" />
                            <p class="text-xs font-semibold text-text-primary">Belum ada stok masuk</p>
                            <p class="text-xs text-text-secondary mt-0.5">Catat stok masuk untuk mulai memantau tanggal kedaluwarsa barang ini.</p>
                        </div>
                    </template>

                    <template x-if="!loadingBatches && activeItemBatches.length > 0">
                        <div class="space-y-3">
                            <div class="overflow-x-auto rounded-lg border border-border-default">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-surface-muted text-text-secondary font-bold uppercase text-xs">
                                        <tr>
                                            <th class="py-2.5 px-3">Kloter Masuk</th>
                                            <th class="py-2.5 px-3">Tanggal Kedaluwarsa</th>
                                            <th class="py-2.5 px-3 text-center">Sisa Stok</th>
                                            <th class="py-2.5 px-3 text-center">Status</th>
                                            <th class="py-2.5 px-3">Urutan Pakai</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-border-subtle">
                                        <template x-for="(b, idx) in activeItemBatches" :key="b.id">
                                            <tr :class="b.fefo_rank === 1 ? 'bg-surface-muted/40 font-semibold' : ''">
                                                <td class="py-2.5 px-3">
                                                    <div class="font-bold text-text-primary" x-text="'Kloter #' + (idx + 1)"></div>
                                                    <div class="text-[11px] text-text-secondary mt-0.5" x-show="b.created_at_display" x-text="'Masuk ' + b.created_at_display"></div>
                                                </td>
                                                <td class="py-2.5 px-3 font-mono" x-text="(b.formatted_expired_date && b.formatted_expired_date !== 'Tidak ada ED') ? b.formatted_expired_date : 'Tanpa Tanggal ED'"></td>
                                                <td class="py-2.5 px-3 text-center font-bold font-mono tabular-nums" x-text="b.stock + ' ' + (activeBatchItem?.unit || 'Pcs')"></td>
                                                <td class="py-2.5 px-3 text-center">
                                                    <span 
                                                        class="px-2 py-0.5 rounded text-xs font-semibold"
                                                        :class="{
                                                            'bg-success-subtle text-success border border-success/30': b.status === 'active',
                                                            'bg-danger-subtle text-danger border border-danger/30': b.status === 'expired',
                                                            'bg-surface-muted text-text-secondary border border-border-default': b.status === 'depleted'
                                                        }"
                                                        x-text="b.status_label === 'Expired' ? 'Kedaluwarsa' : b.status_label"
                                                    ></span>
                                                </td>
                                                <td class="py-2.5 px-3">
                                                    <template x-if="b.fefo_rank === 1">
                                                        <span class="inline-flex items-center gap-1 text-xs font-semibold text-brand-primary bg-surface-muted px-2 py-0.5 rounded border border-border-default">
                                                            <x-ui.icon name="check" size="2xs" />
                                                            <span>Dipakai Duluan</span>
                                                        </span>
                                                    </template>
                                                    <template x-if="b.fefo_rank && b.fefo_rank > 1">
                                                        <span class="text-xs text-text-secondary" x-text="'Urutan ke-' + b.fefo_rank"></span>
                                                    </template>
                                                    <template x-if="b.status === 'depleted'">
                                                        <span class="text-xs text-text-muted italic">Stok Habis</span>
                                                    </template>
                                                    <template x-if="b.status === 'expired'">
                                                        <div class="flex items-center gap-1.5">
                                                            <span class="text-xs text-danger font-semibold">Lewat ED</span>
                                                            <button 
                                                                type="button" 
                                                                @click="showBatchesModal = false; openWastageModal(activeBatchItem.id, b.id, 'expired_waste')"
                                                                class="px-2 py-0.5 rounded text-xs font-semibold bg-danger text-white hover:bg-danger/90 cursor-pointer transition-colors"
                                                            >
                                                                Catat Buang
                                                            </button>
                                                        </div>
                                                    </template>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Sticky Modal Footer --}}
                <div class="px-5 py-3.5 border-t border-border-default bg-surface-muted/30 flex items-center justify-end gap-2.5 shrink-0">
                    <button 
                        type="button" 
                        @click="showBatchesModal = false" 
                        class="min-h-[40px] px-4 py-2 rounded-md text-xs font-semibold bg-brand-primary hover:bg-brand-primary-hover text-text-inverse cursor-pointer transition-colors"
                    >
                        Tutup Rincian
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- MODAL 5: IMPORT EXCEL / CSV                                               --}}
    {{-- ========================================================================= --}}
    <div 
        x-show="openImportModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog" 
        aria-modal="true"
    >
        <div class="fixed inset-0 bg-brand-primary/60 transition-opacity" @click="openImportModal = false"></div>
        <div class="flex min-h-screen items-end sm:items-center justify-center p-0 sm:p-4">
            <div class="relative w-full max-w-lg max-h-[90dvh] flex flex-col rounded-t-lg sm:rounded-lg bg-surface-raised shadow-overlay border border-border-default overflow-hidden text-text-primary">
                {{-- Modal Header (Sticky) --}}
                <div class="px-5 py-4 border-b border-border-default flex items-center justify-between shrink-0 bg-surface-raised">
                    <div>
                        <h3 class="font-sans font-bold text-text-primary text-base">Import Data Inventaris (Excel / CSV)</h3>
                        <p class="text-xs text-text-secondary mt-0.5">Unggah file Excel (.xlsx, .xls) atau .csv untuk tambah barang &amp; kloter stok massal.</p>
                    </div>
                    <button type="button" @click="openImportModal = false" class="h-10 w-10 flex items-center justify-center rounded-md text-text-secondary hover:text-text-primary hover:bg-surface-muted transition-colors cursor-pointer" title="Tutup">
                        <x-ui.icon name="x" size="xs" />
                    </button>
                </div>

                {{-- Form with Scrollable Body & Sticky Footer --}}
                <form action="{{ route('admin.inventory.import') }}" method="POST" enctype="multipart/form-data" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    @csrf

                    <div class="p-5 overflow-y-auto space-y-4 flex-1 [scrollbar-width:thin]">
                        <div class="flex items-center justify-between gap-3 rounded-lg border border-border-default bg-surface-muted/40 px-3.5 py-2.5">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-text-primary">Belum punya format Excel-nya?</p>
                                <p class="text-xs text-text-secondary">Unduh template resmi agar kolom dan panduan pengisian sesuai sistem.</p>
                            </div>
                            <a
                                href="{{ route('admin.inventory.import-template') }}"
                                id="inventory-download-template-link"
                                class="inline-flex items-center gap-1.5 min-h-[40px] px-3 py-1.5 rounded-md border border-border-default bg-surface-raised text-xs font-semibold text-brand-primary hover:bg-surface-muted transition-colors shrink-0 whitespace-nowrap"
                                title="Unduh template import inventaris format Excel (.xlsx)"
                            >
                                <x-ui.icon name="download" size="xs" />
                                <span>Unduh Template (.xlsx)</span>
                            </a>
                        </div>

                        <label class="block rounded-lg border border-dashed border-border-default bg-surface p-5 text-center cursor-pointer hover:border-brand-primary/60 hover:bg-surface-muted/30 transition-colors">
                            <x-ui.icon name="file-text" size="lg" class="mx-auto text-text-secondary mb-2" />
                            <span class="block text-xs font-semibold text-brand-primary hover:underline">
                                Pilih file Excel (.xlsx, .xls) atau .csv dari komputer
                            </span>
                            <input
                                type="file"
                                name="csv_file"
                                accept=".xlsx,.xls,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv,text/plain"
                                required
                                class="hidden"
                                @change="selectedFileName = $event.target.files[0]?.name || ''"
                            />
                            <p class="text-xs text-text-secondary mt-1.5 font-mono break-all" x-text="selectedFileName || 'Mendukung .xlsx, .xls, dan .csv (Maksimal 5 MB)'"></p>
                        </label>

                        @error('csv_file')
                            <p class="text-xs font-semibold text-danger">{{ $message }}</p>
                        @enderror

                        <div class="p-3.5 bg-surface-muted/40 rounded-md text-xs text-text-secondary space-y-1.5 border border-border-default">
                            <p class="font-bold text-text-primary">Format Kolom &amp; Aturan Impor:</p>
                            <p class="font-mono text-xs text-text-secondary bg-surface p-2 rounded border border-border-default overflow-x-auto whitespace-nowrap">
                                No, Nama Produk / Barang, Klasifikasi Barang, Kategori, Satuan, Harga Satuan, Stok Masuk, Expired Date, Keterangan
                            </p>
                            <ul class="list-disc pl-4 space-y-1 text-xs text-text-secondary leading-relaxed">
                                <li>Mendukung langsung file dari tombol <strong>Unduh Template (.xlsx)</strong>, hasil <strong>Export Excel (.xlsx)</strong>, maupun <strong>CSV</strong> (pemisah koma <code>,</code> atau titik koma <code>;</code>).</li>
                                <li>Tanggal kedaluwarsa (ED) opsional dan menerima format Excel, <code>YYYY-MM-DD</code>, maupun <code>DD/MM/YYYY</code> (isi <code>-</code> atau kosongkan jika tanpa ED).</li>
                                <li>Barang lama mempertahankan klasifikasinya kecuali kolom <em>Klasifikasi Barang</em> diisi eksplisit.</li>
                            </ul>
                        </div>
                    </div>

                    {{-- Sticky Modal Footer --}}
                    <div class="px-5 py-3.5 border-t border-border-default bg-surface-muted/30 flex items-center justify-end gap-2.5 shrink-0">
                        <button 
                            type="button" 
                            @click="openImportModal = false" 
                            class="min-h-[40px] px-4 py-2 rounded-md text-xs font-semibold border border-border-control bg-transparent text-text-primary hover:bg-surface-muted transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button 
                            type="submit" 
                            class="min-h-[40px] px-4 py-2 rounded-md text-xs font-semibold bg-brand-primary hover:bg-brand-primary-hover text-text-inverse shadow-none transition-colors cursor-pointer"
                        >
                            Mulai Impor Data
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- MODAL 6: HAPUS BARANG (DELETE ITEM WITH STOCK PROTECTION)                  --}}
    {{-- ========================================================================= --}}
    <div 
        x-show="showDeleteModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog" 
        aria-modal="true"
    >
        <div class="fixed inset-0 bg-brand-primary/60 transition-opacity" @click="showDeleteModal = false"></div>
        <div class="flex min-h-screen items-end sm:items-center justify-center p-0 sm:p-4">
            <div class="relative w-full max-w-md max-h-[90dvh] flex flex-col rounded-t-lg sm:rounded-lg bg-surface-raised shadow-overlay border border-border-default overflow-hidden text-text-primary">
                {{-- Modal Header (Sticky) --}}
                <div class="px-5 py-4 border-b border-border-default flex items-center justify-between shrink-0 bg-surface-raised">
                    <h3 class="font-sans font-bold text-text-primary text-base">Hapus Barang Inventaris</h3>
                    <button type="button" @click="showDeleteModal = false" class="h-8 w-8 flex items-center justify-center rounded-md text-text-secondary hover:text-text-primary hover:bg-surface-muted transition-colors cursor-pointer" title="Tutup">
                        <x-ui.icon name="x" size="xs" />
                    </button>
                </div>

                {{-- Modal Body & Actions --}}
                <div class="p-5 overflow-y-auto space-y-4 flex-1 [scrollbar-width:thin]">
                    {{-- Case 1: Stok Masih Ada --}}
                    <template x-if="deleteItemData.stock > 0">
                        <div class="space-y-4">
                            <div class="rounded-md bg-surface-muted/50 border border-border-default p-4 text-xs text-text-secondary flex items-start gap-3">
                                <x-ui.icon name="alert-triangle" size="xs" class="text-danger shrink-0 mt-0.5" />
                                <div>
                                    <p class="font-bold text-text-primary">Tidak Dapat Dihapus</p>
                                    <p class="mt-1 leading-relaxed">
                                        Barang <strong class="text-text-primary" x-text="deleteItemData.name"></strong> masih memiliki sisa stok fisik sebesar <strong class="text-text-primary" x-text="deleteItemData.stock"></strong> unit.
                                    </p>
                                    <p class="mt-1 text-text-secondary">
                                        Demi akuntabilitas pembukuan inventaris klinik, harap nol-kan stok barang ini melalui tombol <strong>Rusak</strong> sebelum dapat menghapus data master barang.
                                    </p>
                                </div>
                            </div>

                            <div class="flex justify-end pt-2">
                                <button 
                                    type="button" 
                                    @click="showDeleteModal = false" 
                                    class="min-h-[40px] px-4 py-2 rounded-md text-xs font-semibold bg-brand-primary text-text-inverse hover:bg-brand-primary-hover cursor-pointer transition-colors"
                                >
                                    Mengerti
                                </button>
                            </div>
                        </div>
                    </template>

                    {{-- Case 2: Stok 0 (Aman Dihapus) --}}
                    <template x-if="deleteItemData.stock === 0">
                        <form :action="'{{ url('admin/inventory/items') }}/' + deleteItemData.id" method="POST" class="space-y-4">
                            @csrf
                            @method('DELETE')

                            <div class="rounded-md bg-danger-subtle/50 border border-danger/30 p-4 text-xs text-text-primary flex items-start gap-3">
                                <x-ui.icon name="alert-triangle" size="xs" class="text-danger shrink-0 mt-0.5" />
                                <div>
                                    <p class="font-bold text-danger">Konfirmasi Penghapusan</p>
                                    <p class="mt-1 leading-relaxed">
                                        Apakah Anda yakin ingin menghapus barang <strong x-text="deleteItemData.name"></strong> dari inventaris?
                                    </p>
                                    <p class="mt-1 text-text-secondary text-xs">
                                        Tindakan ini permanen dan akan menghapus data barang serta riwayat keluar-masuk yang sudah kosong.
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center justify-end gap-2.5 pt-2">
                                <button 
                                    type="button" 
                                    @click="showDeleteModal = false" 
                                    class="min-h-[40px] px-4 py-2 rounded-md text-xs font-semibold border border-border-control bg-transparent text-text-primary hover:bg-surface-muted transition-colors cursor-pointer"
                                >
                                    Batal
                                </button>
                                <button 
                                    type="submit" 
                                    class="min-h-[40px] px-4 py-2 rounded-md text-xs font-semibold bg-danger hover:bg-danger/90 text-white shadow-none transition-colors cursor-pointer"
                                >
                                    Hapus Permanen
                                </button>
                            </div>
                        </form>
                    </template>
                </div>
            </div>
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- MODAL 7: KELOLA KATEGORI INVENTARIS                                        --}}
    {{-- ========================================================================= --}}
    <div 
        x-show="openCategoryModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog" 
        aria-modal="true"
    >
        <div class="fixed inset-0 bg-brand-primary/60 transition-opacity" @click="openCategoryModal = false"></div>
        <div class="flex min-h-screen items-end sm:items-center justify-center p-0 sm:p-4">
            <div class="relative w-full max-w-lg max-h-[90dvh] flex flex-col rounded-t-lg sm:rounded-lg bg-surface-raised shadow-overlay border border-border-default overflow-hidden text-text-primary">
                {{-- Modal Header (Sticky) --}}
                <div class="px-5 py-4 border-b border-border-default flex items-center justify-between shrink-0 bg-surface-raised">
                    <div>
                        <h3 class="font-sans font-bold text-text-primary text-base">Kelola Kategori Inventaris</h3>
                        <p class="text-xs text-text-secondary mt-0.5">Tambah atau perbarui kelompok kategori barang klinik.</p>
                    </div>
                    <button 
                        type="button" 
                        @click="openCategoryModal = false" 
                        class="h-8 w-8 flex items-center justify-center rounded-md text-text-secondary hover:text-text-primary hover:bg-surface-muted transition-colors cursor-pointer"
                        title="Tutup dialog"
                    >
                        <x-ui.icon name="x" size="xs" />
                    </button>
                </div>

                {{-- Scrollable Body --}}
                <div class="p-5 overflow-y-auto space-y-4 flex-1 [scrollbar-width:thin]">
                    {{-- Form Tambah Kategori Baru --}}
                    <form action="{{ route('admin.categories.store') }}" method="POST" class="p-4 bg-surface rounded-md border border-border-default space-y-3">
                        @csrf
                        <input type="hidden" name="type" value="inventory">

                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1.5">Tambah Kategori Baru</label>
                            <div class="flex gap-2">
                                <input 
                                    type="text" 
                                    name="name" 
                                    required 
                                    placeholder="Contoh: Alat Suntik & Spuit / APD & Masker" 
                                    class="flex-1 min-h-[40px] rounded-md border border-border-control bg-surface py-2 px-3 text-xs text-text-primary placeholder:text-text-muted focus:border-brand-primary focus:ring-1 focus:ring-brand-primary/20 focus:outline-none transition-colors"
                                />
                                <button 
                                    type="submit" 
                                    class="min-h-[40px] px-4 py-2 rounded-md text-xs font-semibold bg-brand-primary hover:bg-brand-primary-hover text-text-inverse whitespace-nowrap cursor-pointer transition-colors"
                                >
                                    + Simpan
                                </button>
                            </div>
                        </div>
                    </form>

                    {{-- Daftar Kategori yang Ada --}}
                    <div>
                        <label class="block text-xs font-semibold text-text-primary mb-2">Daftar Kategori Saat Ini</label>
                        <div class="max-h-60 overflow-y-auto rounded-md border border-border-default divide-y divide-border-subtle bg-surface">
                            @forelse($categories as $cat)
                                <div class="p-3 flex items-center justify-between hover:bg-surface-muted/60 transition-colors">
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-text-primary text-xs">{{ $cat->name }}</span>
                                        <span class="text-xs text-text-secondary px-2 py-0.5 rounded bg-surface-muted border border-border-default uppercase font-medium">
                                            {{ $cat->type }}
                                        </span>
                                    </div>
                                    <form action="{{ route('admin.categories.destroy', $cat->id) }}" method="POST" onsubmit="return confirm('Hapus kategori {{ $cat->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-danger hover:text-danger/80 text-xs p-1.5 rounded-md hover:bg-danger-subtle cursor-pointer transition-colors" title="Hapus kategori">
                                            <x-ui.icon name="trash" size="xs" />
                                        </button>
                                    </form>
                                </div>
                            @empty
                                <div class="p-4 text-center text-xs text-text-secondary">
                                    Belum ada kategori tersimpan.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Sticky Modal Footer --}}
                <div class="px-5 py-3.5 border-t border-border-default bg-surface-muted/30 flex items-center justify-end gap-2.5 shrink-0">
                    <button 
                        type="button" 
                        @click="openCategoryModal = false" 
                        class="min-h-[40px] px-4 py-2 rounded-md text-xs font-semibold bg-brand-primary text-text-inverse hover:bg-brand-primary-hover cursor-pointer transition-colors"
                    >
                        Selesai
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
    function inventoryManager(filters) {
        return {
            currentType: filters.type,
            currentStatus: filters.status,
            currentCategory: filters.category || '',
            currentSort: filters.sort || 'newest',
            searchQuery: filters.search,
            exportUrl: filters.exportUrl,
            stats: {
                totalItems: 0,
                totalStock: 0,
                expiringSoon: 0,
                expired: 0,
                lowStock: 0
            },
            visibleRowCount: 0,
            showStockModal: false,
            showWastageModal: false,
            openItemModal: false,
            showBatchesModal: false,
            openImportModal: @js($errors->has('csv_file')),
            openCategoryModal: false,
            showDeleteModal: false,
            deleteItemData: { id: null, name: '', stock: 0 },
            selectedFileName: '',
            newItemType: '{{ old('inventory_type', 'retail') }}',
            newItemUnit: '{{ old('unit', 'Pcs') }}',
            unitDropdownOpen: false,
            retailPhotoPreviewUrl: '',
            retailPhotoName: '',

            allUnitOptions: [
                { value: 'Pcs', desc: 'Kemasan satuan / biji' },
                { value: 'Botol', desc: 'Toner, serum, cairan' },
                { value: 'Tube', desc: 'Krim, salep, gel' },
                { value: 'Pot', desc: 'Krim malam / pagi' },
                { value: 'Ampul', desc: 'Injeksi / bahan medis' },
                { value: 'Syringe', desc: 'Pre-filled / spuit' },
                { value: 'Vial', desc: 'Botol kaca medis' },
                { value: 'Kotak', desc: 'Box masker / sarung tangan' },
                { value: 'Pack', desc: 'Kapas / tisu / kasa' },
                { value: 'Roll', desc: 'Plester / perban / kertas' },
                { value: 'Pouch', desc: 'Refill / masker bubuk' },
                { value: 'Pasang', desc: 'Sarung tangan / sandal' },
                { value: 'Lembar', desc: 'Sheet mask / underpad' },
            ],

            stockForm: {
                item_id: ''
            },
            selectedStockItemUnit: 'Pcs',
            selectedStockItemType: 'retail',

            wastageForm: {
                item_id: '',
                item_batch_id: '',
                type: 'damaged'
            },
            selectedWastageItemName: '',
            selectedWastageItemUnit: 'Pcs',
            selectedWastageItemStock: 0,
            wastageItemBatches: [],

            loadingBatches: false,
            activeBatchItem: null,
            activeItemBatches: [],

            init() {
                this.applyFilters(false);
            },

            formatNumber(value) {
                return new Intl.NumberFormat('id-ID').format(value);
            },

            hasActiveFilters() {
                return this.currentType !== 'all' || this.currentStatus !== 'all' || this.currentCategory !== '' || this.currentSort !== 'newest' || this.searchQuery.trim() !== '';
            },

            tabClass(type) {
                return this.currentType === type
                    ? 'bg-surface-raised text-text-primary shadow-none font-bold'
                    : 'text-text-secondary hover:text-text-primary';
            },

            setType(type) {
                this.currentType = type;
                this.applyFilters();
            },

            resetFilters() {
                this.currentType = 'all';
                this.currentStatus = 'all';
                this.currentCategory = '';
                this.currentSort = 'newest';
                this.searchQuery = '';
                this.applyFilters();
            },

            compareInventoryRows(a, b, sortMode) {
                const idA = Number(a.dataset.inventoryId || 0);
                const idB = Number(b.dataset.inventoryId || 0);
                const nameA = a.dataset.inventoryName || '';
                const nameB = b.dataset.inventoryName || '';
                const cmpNameAsc = () => nameA.localeCompare(nameB, 'id', { numeric: true, sensitivity: 'base' }) || (idA - idB);

                switch (sortMode) {
                    case 'oldest': {
                        const cA = Number(a.dataset.inventoryCreated || 0);
                        const cB = Number(b.dataset.inventoryCreated || 0);
                        return cA !== cB ? cA - cB : idA - idB;
                    }
                    case 'name_asc':
                        return cmpNameAsc();
                    case 'name_desc':
                        return nameB.localeCompare(nameA, 'id', { numeric: true, sensitivity: 'base' }) || (idA - idB);
                    case 'stock_asc': {
                        const sA = Number(a.dataset.inventoryStock || 0);
                        const sB = Number(b.dataset.inventoryStock || 0);
                        return sA !== sB ? sA - sB : cmpNameAsc();
                    }
                    case 'stock_desc': {
                        const sA = Number(a.dataset.inventoryStock || 0);
                        const sB = Number(b.dataset.inventoryStock || 0);
                        return sA !== sB ? sB - sA : cmpNameAsc();
                    }
                    case 'ed_nearest': {
                        const eA = a.dataset.inventoryEd !== '' ? Number(a.dataset.inventoryEd) : Number.MAX_SAFE_INTEGER;
                        const eB = b.dataset.inventoryEd !== '' ? Number(b.dataset.inventoryEd) : Number.MAX_SAFE_INTEGER;
                        return eA !== eB ? eA - eB : cmpNameAsc();
                    }
                    case 'price_asc': {
                        const pA = Number(a.dataset.inventoryPrice || 0);
                        const pB = Number(b.dataset.inventoryPrice || 0);
                        return pA !== pB ? pA - pB : cmpNameAsc();
                    }
                    case 'price_desc': {
                        const pA = Number(a.dataset.inventoryPrice || 0);
                        const pB = Number(b.dataset.inventoryPrice || 0);
                        return pA !== pB ? pB - pA : cmpNameAsc();
                    }
                    case 'newest':
                    default: {
                        const cA = Number(a.dataset.inventoryCreated || 0);
                        const cB = Number(b.dataset.inventoryCreated || 0);
                        return cA !== cB ? cB - cA : idB - idA;
                    }
                }
            },

            matchesInventoryRow(row) {
                const matchesType = this.currentType === 'all' || row.dataset.inventoryType === this.currentType;
                const matchesCategory = !this.currentCategory || row.dataset.inventoryCategory === this.currentCategory;
                const matchesSearch = row.dataset.inventorySearch.includes(this.searchQuery.trim().toLowerCase());

                return matchesType && matchesCategory && matchesSearch;
            },

            applyFilters(updateHistory = true) {
                let totalItems = 0;
                let totalStock = 0;
                let expiringSoon = 0;
                let expired = 0;
                let lowStock = 0;
                let visibleRowCount = 0;

                const tbody = document.querySelector('[data-inventory-tbody]');
                const emptyRow = document.querySelector('[data-inventory-empty-row]');
                const rows = Array.from(document.querySelectorAll('[data-inventory-row]'));
                rows.sort((a, b) => this.compareInventoryRows(a, b, this.currentSort));

                rows.forEach((row) => {
                    if (tbody) {
                        tbody.insertBefore(row, emptyRow || null);
                    }
                    const matchesTypeAndSearch = this.matchesInventoryRow(row);
                    const isExpired = row.dataset.inventoryExpired === 'true';
                    const isExpiringSoon = row.dataset.inventoryExpiringSoon === 'true';
                    const isLowStock = row.dataset.inventoryLowStock === 'true';

                    if (matchesTypeAndSearch) {
                        totalItems++;
                        totalStock += Number(row.dataset.inventoryStock);
                        if (isExpired) {
                            expired++;
                        } else if (isExpiringSoon) {
                            expiringSoon++;
                        }
                        if (isLowStock) {
                            lowStock++;
                        }
                    }

                    const matchesStatus = this.currentStatus === 'all'
                        || (this.currentStatus === 'normal' && !isExpired && !isExpiringSoon && !isLowStock)
                        || (this.currentStatus === 'expiring_soon' && isExpiringSoon && !isExpired)
                        || (this.currentStatus === 'expired' && isExpired)
                        || (this.currentStatus === 'low_stock' && isLowStock);
                    const isVisible = matchesTypeAndSearch && matchesStatus;

                    row.hidden = !isVisible;
                    if (isVisible) {
                        visibleRowCount++;
                        row.querySelector('[data-inventory-row-number]').textContent = this.formatNumber(visibleRowCount);
                    }
                });

                this.visibleRowCount = visibleRowCount;
                this.stats = { totalItems, totalStock, expiringSoon, expired, lowStock };
                if (emptyRow) {
                    emptyRow.hidden = visibleRowCount > 0;
                }

                if (updateHistory) {
                    const url = new URL(window.location.href);
                    url.search = '';
                    url.searchParams.set('type', this.currentType);
                    url.searchParams.set('status', this.currentStatus);
                    url.searchParams.set('sort', this.currentSort);
                    if (this.currentCategory) {
                        url.searchParams.set('category_id', this.currentCategory);
                    }
                    if (this.searchQuery.trim() !== '') {
                        url.searchParams.set('search', this.searchQuery.trim());
                    }
                    window.history.replaceState({}, '', url);

                    const exportUrl = new URL(this.exportUrl, window.location.origin);
                    exportUrl.search = '';
                    exportUrl.searchParams.set('type', this.currentType);
                    exportUrl.searchParams.set('status', this.currentStatus);
                    exportUrl.searchParams.set('sort', this.currentSort);
                    exportUrl.searchParams.set('format', 'xlsx');
                    if (this.currentCategory) {
                        exportUrl.searchParams.set('category_id', this.currentCategory);
                    }
                    if (this.searchQuery.trim() !== '') {
                        exportUrl.searchParams.set('search', this.searchQuery.trim());
                    } else {
                        exportUrl.searchParams.delete('search');
                    }
                    document.querySelector('#inventory-export-link').href = exportUrl.toString();
                }
            },

            onNewItemTypeChange() {
                if (this.newItemType === 'treatment_material' && (this.newItemUnit === 'Pcs' || this.newItemUnit === 'Kotak')) {
                    this.newItemUnit = 'Ampul';
                } else if (this.newItemType === 'operational' && (this.newItemUnit === 'Pcs' || this.newItemUnit === 'Ampul')) {
                    this.newItemUnit = 'Kotak';
                } else if (this.newItemType === 'retail' && (this.newItemUnit === 'Ampul' || this.newItemUnit === 'Kotak')) {
                    this.newItemUnit = 'Pcs';
                }
            },

            handleRetailFileSelect(event) {
                const file = event.target.files?.[0];
                if (!file) {
                    this.clearRetailPhoto();
                    return;
                }
                this.retailPhotoName = file.name;
                this.retailPhotoPreviewUrl = URL.createObjectURL(file);
            },

            clearRetailPhoto() {
                this.retailPhotoPreviewUrl = '';
                this.retailPhotoName = '';
                if (this.$refs.retailImageFile) {
                    this.$refs.retailImageFile.value = '';
                }
            },

            openStockModal(itemId = null) {
                this.stockForm.item_id = itemId ? String(itemId) : '';
                this.onStockItemChange();
                this.showStockModal = true;
            },

            onStockItemChange() {
                const select = document.querySelector('select[name="item_id"]');
                if (select) {
                    const opt = select.options[select.selectedIndex];
                    this.selectedStockItemUnit = opt?.getAttribute('data-unit') || 'Pcs';
                    this.selectedStockItemType = opt?.getAttribute('data-type') || 'retail';
                }
            },

            async onWastageItemChange(preserveBatchId = null) {
                const targetBatchId = preserveBatchId ? String(preserveBatchId) : '';
                const select = document.getElementById('wastage-item-select');
                if (select && select.selectedIndex > 0) {
                    const opt = select.options[select.selectedIndex];
                    this.selectedWastageItemName = opt.getAttribute('data-name') || '';
                    this.selectedWastageItemUnit = opt.getAttribute('data-unit') || 'Pcs';
                    this.selectedWastageItemStock = Number(opt.getAttribute('data-stock') || 0);
                } else {
                    this.selectedWastageItemName = '';
                    this.selectedWastageItemUnit = 'Pcs';
                    this.selectedWastageItemStock = 0;
                }

                this.wastageItemBatches = [];
                this.wastageForm.item_batch_id = '';
                if (this.wastageForm.item_id) {
                    try {
                        const res = await fetch(`{{ url('admin/inventory/items') }}/${this.wastageForm.item_id}/batches`, {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        const data = await res.json();
                        if (data.success && data.batches) {
                            this.wastageItemBatches = data.batches.filter(b => b.stock > 0 || b.is_expired);
                            if (targetBatchId) {
                                this.$nextTick(() => {
                                    this.wastageForm.item_batch_id = targetBatchId;
                                });
                            }
                        }
                    } catch (e) {
                        console.error('Gagal memuat batch item:', e);
                    }
                }
            },

            openWastageModal(itemId = null, batchId = null, type = 'damaged') {
                const targetBatchId = batchId ? String(batchId) : '';
                this.wastageForm.item_id = itemId ? String(itemId) : '';
                this.wastageForm.item_batch_id = targetBatchId;
                this.wastageForm.type = type;
                this.showWastageModal = true;
                this.$nextTick(() => {
                    this.onWastageItemChange(targetBatchId);
                });
            },

            confirmDeleteItem(id, name, stock) {
                this.deleteItemData = { id, name, stock: Number(stock) };
                this.showDeleteModal = true;
            },

            async viewBatches(itemId) {
                this.loadingBatches = true;
                this.showBatchesModal = true;
                this.activeBatchItem = null;
                this.activeItemBatches = [];

                try {
                    const response = await fetch(`{{ url('admin/inventory/items') }}/${itemId}/batches`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    const data = await response.json();
                    if (data.success) {
                        this.activeBatchItem = data.item;
                        this.activeItemBatches = data.batches;
                    }
                } catch (e) {
                    console.error('Gagal memuat batch item:', e);
                } finally {
                    this.loadingBatches = false;
                }
            }
        };
    }
</script>
@endsection
