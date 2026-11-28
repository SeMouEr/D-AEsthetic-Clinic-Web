@extends('layouts.admin')

@section('content')
    <div x-data="seamlessTable({ perPage: 10, defaultSort: 'newest' })" class="space-y-6">
        <x-admin.page-header 
            title="Pembayaran Reservasi (Arsip)" 
            subtitle="Seluruh pelunasan transaksi baru kini diproses melalui Kasir POS &amp; menu Transaksi agar stok dan poin tercatat otomatis."
        >
            <x-slot name="actions">
                <a 
                    href="{{ route('admin.orders') }}" 
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-brand-primary text-white hover:bg-brand-primary/90 transition-colors"
                >
                    <span>Lihat Menu Transaksi &rarr;</span>
                </a>
            </x-slot>
        </x-admin.page-header>

        <x-ui.alert variant="info" dismissible="false">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                <span>Menu pembayaran reservasi telah disatukan ke <strong>Kasir POS</strong> agar pemotongan stok produk (FEFO) dan poin member selalu berjalan otomatis.</span>
                <a href="{{ route('admin.pos') }}" class="font-bold text-brand-primary hover:underline whitespace-nowrap">Buka Kasir POS &rarr;</a>
            </div>
        </x-ui.alert>

        @if(session('success'))
            <div class="p-3 bg-success-subtle border border-success/30 text-success rounded-lg text-xs font-medium">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="p-3 bg-danger-subtle border border-danger/30 text-danger rounded-lg text-xs font-medium">
                {{ session('error') }}
            </div>
        @endif

        {{-- Filter Toolbar (100% Seamless Client-Side — Minimalist 1-Baris) --}}
        <div class="bg-surface-raised border border-border-default rounded-lg p-2.5 sm:p-3">
            <div class="flex flex-col lg:flex-row lg:items-center gap-2">
                {{-- Search Box --}}
                <div class="relative flex-1 min-w-[200px] lg:max-w-xs">
                    <x-ui.icon name="search" size="xs" class="absolute left-3 top-1/2 -translate-y-1/2 text-text-tertiary pointer-events-none" />
                    <input 
                        type="search" 
                        x-model="searchQuery" 
                        placeholder="Cari booking, pasien, treatment..." 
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
                    {{-- 1. Status Filter --}}
                    <div class="relative w-full sm:w-auto shrink-0">
                        <x-ui.icon name="shield-check" size="xs" class="absolute left-2.5 top-1/2 -translate-y-1/2 text-text-tertiary pointer-events-none" />
                        <select 
                            x-model="selectedStatus" 
                            :class="(selectedStatus && selectedStatus !== 'all') ? 'border-brand-primary/60 bg-brand-primary/5 text-brand-primary font-semibold' : 'border-border-control bg-surface text-text-primary font-medium'"
                            class="w-full sm:w-auto min-h-[40px] h-10 pl-8 pr-7 py-2 rounded-md border text-xs focus:border-brand-primary focus:outline-none cursor-pointer appearance-none transition-colors"
                        >
                            <option value="">Status</option>
                            <option value="paid">Lunas</option>
                            <option value="unpaid">Belum lunas</option>
                            <option value="refunded">Refund</option>
                        </select>
                    </div>

                    {{-- 2. Payment Method Filter --}}
                    <div class="relative w-full sm:w-auto shrink-0">
                        <x-ui.icon name="credit-card" size="xs" class="absolute left-2.5 top-1/2 -translate-y-1/2 text-text-tertiary pointer-events-none" />
                        <select 
                            x-model="selectedCategory" 
                            :class="selectedCategory ? 'border-brand-primary/60 bg-brand-primary/5 text-brand-primary font-semibold' : 'border-border-control bg-surface text-text-primary font-medium'"
                            class="w-full sm:w-auto min-h-[40px] h-10 pl-8 pr-8 py-2 rounded-md border text-xs focus:border-brand-primary focus:outline-none cursor-pointer appearance-none transition-colors"
                        >
                            <option value="">Metode</option>
                            <option value="cash">Tunai (Cash)</option>
                            <option value="transfer">Transfer Bank</option>
                            <option value="qris">QRIS</option>
                            <option value="debit card">Kartu Debit</option>
                            <option value="credit card">Kartu Kredit</option>
                        </select>
                    </div>

                    {{-- 3. Sort Filter --}}
                    <div class="relative w-full sm:w-auto shrink-0">
                        <x-ui.icon name="trending-up" size="xs" class="absolute left-2.5 top-1/2 -translate-y-1/2 text-text-tertiary pointer-events-none" />
                        <select 
                            x-model="sortBy" 
                            :class="(sortBy && sortBy !== 'newest') ? 'border-brand-primary/60 bg-brand-primary/5 text-brand-primary font-semibold' : 'border-border-control bg-surface text-text-primary font-medium'"
                            class="w-full sm:w-auto min-h-[40px] h-10 pl-8 pr-7 py-2 rounded-md border text-xs focus:border-brand-primary focus:outline-none cursor-pointer appearance-none transition-colors"
                        >
                            <option value="newest">Waktu (Terbaru)</option>
                            <option value="oldest">Waktu (Terlama)</option>
                            <option value="num_desc">Nominal (Terbesar)</option>
                            <option value="num_asc">Nominal (Terkecil)</option>
                            <option value="name_asc">Nama Pasien (A-Z)</option>
                        </select>
                    </div>

                    {{-- 4. Reset Button --}}
                    <button 
                        type="button"
                        x-show="searchQuery || (selectedStatus && selectedStatus !== 'all') || selectedCategory || (sortBy && sortBy !== 'newest')" 
                        x-cloak
                        @click="resetFilters()"
                        class="min-h-[40px] h-10 px-2.5 inline-flex items-center gap-1 rounded-md border border-border-default bg-surface hover:bg-surface-muted text-xs font-semibold text-text-secondary hover:text-danger hover:border-danger/30 transition-colors cursor-pointer shrink-0"
                        title="Reset semua filter"
                    >
                        <x-ui.icon name="x" size="2xs" />
                        <span>Reset</span>
                    </button>

                    {{-- Total Counter Badge --}}
                    <span class="text-xs text-text-secondary whitespace-nowrap shrink-0 ml-auto hidden sm:inline-flex items-center gap-1.5 px-3 min-h-[40px] h-10 rounded-md bg-surface border border-border-default">
                        Total: <strong class="text-text-primary font-mono font-bold" x-text="totalItems">{{ count($payments) }}</strong>
                    </span>
                </div>
            </div>
        </div>

        <x-admin.data-table title="Buku Pembayaran Treatment" :total="count($payments)" seamless>
            <thead>
                <tr class="border-b border-border-default bg-surface-muted/70 text-xs font-semibold text-text-secondary uppercase tracking-wider">
                    <th class="py-3.5 px-4">Booking Code</th>
                    <th class="py-3.5 px-4">Pasien Customer</th>
                    <th class="py-3.5 px-4">Treatment</th>
                    <th class="py-3.5 px-4">Nominal</th>
                    <th class="py-3.5 px-4">Status Bayar</th>
                    <th class="py-3.5 px-4">Metode</th>
                    <th class="py-3.5 px-4">Waktu Pembayaran</th>
                    <th class="py-3.5 px-4 text-right">Aksi Kasir</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-subtle font-medium">
                @forelse($payments as $p)
                    @php
                        $isPaid = $p->isPaid();
                        $isRefunded = $p->isRefunded();
                        $payStatusKey = $isPaid ? 'paid' : ($isRefunded ? 'refunded' : 'unpaid');
                        $customerName = $p->user?->name ?? $p->guest_name ?? 'Pasien Tamu';
                        $customerPhone = $p->user?->phone ?? $p->guest_phone ?? '-';
                        $treatmentName = $p->treatments_summary ?: ($p->treatment?->name ?? $p->item?->name ?? 'Treatment');
                        $methodRaw = $p->payment_method ?? 'Cash';
                        $netPrice = (float) $p->price;
                    @endphp
                    <tr 
                        data-sort-date="{{ $p->paid_at ? \Carbon\Carbon::parse($p->paid_at)->timestamp : \Carbon\Carbon::parse($p->created_at)->timestamp }}"
                        data-sort-name="{{ $customerName }}"
                        data-sort-num="{{ $netPrice }}"
                        data-sort-status="{{ $payStatusKey }}"
                        data-filter-status="{{ $payStatusKey }}"
                        data-filter-category="{{ strtolower($methodRaw) }}"
                        class="hover:bg-surface-muted/50 transition-colors"
                    >
                        <td class="py-3.5 px-4 font-mono font-bold text-text-primary">
                            <a href="{{ route('admin.bookings.show', $p->id) }}" class="hover:text-text-primary underline decoration-dotted">
                                {{ $p->booking_code }}
                            </a>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="font-semibold text-text-primary block">{{ $customerName }}</span>
                            <span class="text-xs text-text-secondary font-mono">{{ $customerPhone }}</span>
                        </td>
                        <td class="py-3.5 px-4 text-text-primary">
                            {{ $treatmentName }}
                        </td>
                        <td class="py-3.5 px-4 font-mono">
                            <span class="font-bold text-text-primary block">Rp {{ number_format($netPrice, 0, ',', '.') }}</span>
                            @if($p->hasPointDiscount())
                                <span class="text-xs text-warning bg-warning-subtle px-1.5 py-0.5 rounded border border-warning/30 inline-block mt-0.5 font-sans font-medium" title="Potongan {{ number_format($p->points_used) }} Poin">
                                    Potongan -Rp {{ number_format($p->point_discount_amount, 0, ',', '.') }} ({{ $p->points_used }} Poin)
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            <x-admin.status-badge :status="$isPaid ? 'Paid' : ($isRefunded ? 'Refunded' : 'Unpaid')" />
                        </td>
                        <td class="py-3.5 px-4 text-text-secondary text-xs">
                            {{ $p->payment_method ?? 'Cash (Klinik)' }}
                        </td>
                        <td class="py-3.5 px-4 text-text-secondary text-xs font-mono">
                            {{ $p->paid_at ? \Carbon\Carbon::parse($p->paid_at)->format('d M Y H:i') : '-' }}
                        </td>
                        <td class="py-3.5 px-4 text-right">
                            @if($p->hasActiveOrder() && $p->order)
                                <a 
                                    href="{{ route('admin.orders.show', $p->order->id) }}" 
                                    class="inline-flex items-center gap-1 text-xs font-semibold text-brand-primary bg-brand-primary/10 hover:bg-brand-primary hover:text-white px-2.5 py-1.5 rounded-md transition-colors"
                                >
                                    <span>Faktur POS</span>
                                </a>
                            @elseif(! $isPaid)
                                <a 
                                    href="{{ route('admin.pos', ['booking_id' => $p->id]) }}" 
                                    class="inline-flex items-center gap-1 text-xs font-semibold bg-brand-primary text-white hover:bg-brand-primary/90 px-3 py-1.5 rounded-md transition-colors"
                                >
                                    <span>Bayar di Kasir POS</span>
                                </a>
                            @else
                                <span class="inline-flex items-center gap-1 text-xs text-success font-semibold bg-success-subtle px-2.5 py-1 rounded-lg border border-success/30">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    <span>Lunas</span>
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <x-ui.empty-state 
                                icon="credit-card"
                                title="Tidak Ada Data Pembayaran"
                                description="Tidak ada data transaksi pembayaran yang sesuai dengan kriteria."
                            />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin.data-table>
    </div>
@endsection
