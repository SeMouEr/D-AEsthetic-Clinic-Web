@props(['booking'])

@php
    $hasMultiItems = $booking->relationLoaded('items') ? $booking->items->count() > 1 : $booking->items()->count() > 1;
    $itemsList = $hasMultiItems ? ($booking->relationLoaded('items') ? $booking->items : $booking->items()->get()) : collect();
    $treatmentName = $hasMultiItems 
        ? $itemsList->pluck('item_name_snapshot')->join(', ')
        : (is_object($booking->treatment) ? ($booking->treatment->name ?? 'Treatment Medis') : ($booking->treatment ?? 'Treatment Medis'));
    $priceFormatted = is_numeric($booking->price) ? 'Rp ' . number_format($booking->price, 0, ',', '.') : ($booking->price ?? '-');
@endphp

<div class="bg-surface-raised rounded-lg border border-border-default overflow-hidden shadow-none p-6 sm:p-7">
    <h3 class="text-base font-sans font-semibold text-text-primary mb-4 pb-3 border-b border-border-default">
        Informasi Booking Perawatan
    </h3>

    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-y-4 gap-x-6 text-xs">
        <div>
            <dt class="text-text-muted font-medium">Kode Booking</dt>
            <dd class="mt-1 font-mono font-bold text-text-primary text-sm bg-surface-raised px-2.5 py-0.5 rounded-sm inline-block select-all border border-border-control shadow-none">
                {{ $booking->code }}
            </dd>
        </div>

        <div>
            <dt class="text-text-muted font-medium">Layanan &amp; Produk Booking</dt>
            <dd class="mt-1 font-semibold text-text-primary text-sm">
                @if($hasMultiItems)
                    <div class="space-y-1">
                        @foreach($itemsList as $it)
                            <div class="flex items-center justify-between text-xs py-0.5">
                                <span class="flex items-center gap-1.5">
                                    @if($it->isProduct())
                                        <span class="px-1.5 py-0.5 rounded-sm text-xs bg-brand-primary/10 text-brand-primary font-bold border border-brand-primary/20">Produk</span>
                                    @endif
                                    <span>{{ $it->item_name_snapshot }}</span>
                                    @if($it->quantity > 1)
                                        <span class="text-text-muted font-bold text-xs">x{{ $it->quantity }}</span>
                                    @endif
                                </span>
                                <span class="text-text-muted font-normal">
                                    @if($it->isTreatment())
                                        ({{ $it->duration_minutes }} mnt)
                                    @else
                                        (Homecare)
                                    @endif
                                </span>
                            </div>
                        @endforeach
                    </div>
                @else
                    {{ $treatmentName }}
                @endif
            </dd>
        </div>

        <div>
            <dt class="text-text-muted font-medium">Tanggal Perawatan</dt>
            <dd class="mt-1 font-medium text-text-primary flex items-center gap-1.5">
                <svg class="w-4 h-4 text-text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                </svg>
                <span>{{ $booking->date }}</span>
            </dd>
        </div>

        <div>
            <dt class="text-text-muted font-medium">Jam Kedatangan</dt>
            <dd class="mt-1 font-medium text-text-primary flex items-center gap-1.5">
                <svg class="w-4 h-4 text-text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>{{ $booking->time }} WIB <span class="text-text-muted font-normal">(Total Durasi: {{ $booking->duration_minutes ?? $booking->duration ?? '60' }} menit)</span></span>
            </dd>
        </div>

        <div>
            <dt class="text-text-muted font-medium">Biaya Perawatan</dt>
            <dd class="mt-1 font-bold text-text-primary text-sm">
                {{ $priceFormatted }}
            </dd>
        </div>

        <div>
            <dt class="text-text-muted font-medium">Status Pembayaran</dt>
            <dd class="mt-1">
                <x-customer.payment-status :status="$booking->paymentStatus ?? 'Unpaid'" :method="$booking->paymentMethod ?? null" size="md" />
            </dd>
        </div>

        <div>
            <dt class="text-text-muted font-medium">Metode Pembayaran</dt>
            <dd class="mt-1 font-medium text-text-secondary">
                {{ $booking->paymentMethod ?? 'Bayar di Kasir Klinik (Cash / QRIS)' }}
            </dd>
        </div>
    </dl>

    <!-- Customer Note -->
    <div class="mt-6 pt-5 border-t border-border-default">
        <h4 class="text-xs font-semibold text-text-primary mb-1.5">Catatan Keluhan / Kondisi Kulit:</h4>
        <div class="p-3.5 bg-surface-raised rounded-md border border-border-control text-xs text-text-secondary italic">
            "{{ $booking->customerNote ?? 'Tidak ada catatan tambahan.' }}"
        </div>
    </div>

    @if($booking->order)
        <!-- Multi-Item POS Receipt Section -->
        <div class="mt-6 pt-6 border-t border-border-default">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h4 class="text-xs font-bold text-text-primary uppercase tracking-wider flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        Rincian Transaksi Kasir Klinik
                    </h4>
                    <p class="text-xs text-text-muted">Invoice: <span class="font-mono font-semibold text-text-primary">{{ $booking->order->order_code }}</span></p>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    @if($booking->order->isPaid())
                        <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-bold bg-success-subtle text-success border border-success/20">
                            Lunas di Kasir
                        </span>
                    @elseif($booking->order->isRefunded())
                        <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-bold bg-warning-subtle text-warning border border-warning/30">
                            Sudah Direfund
                        </span>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-bold bg-surface-muted text-text-secondary border border-border-default">
                            {{ ucfirst((string) $booking->order->payment_status) }}
                        </span>
                    @endif
                    <a 
                        href="{{ route('customer.orders.receipt.pdf', $booking->order->id) }}" 
                        target="_blank"
                        title="Buka pratinjau dan cetak nota pembayaran resmi (PDF A5)"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-sm bg-brand-primary hover:bg-brand-primary/90 text-white text-xs font-semibold transition-colors duration-fast shadow-none"
                    >
                        <x-ui.icon name="printer" size="xs" />
                        <span>Lihat / Cetak Nota PDF</span>
                    </a>
                </div>
            </div>

            <div class="rounded-md border border-border-default overflow-hidden divide-y divide-border-default text-xs mb-3">
                @foreach($booking->order->items as $item)
                    <div class="p-3 flex items-center justify-between bg-surface-raised hover:bg-surface-muted/30 transition-colors">
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-2">
                                <span class="font-semibold text-text-primary">{{ $item->item_name_snapshot }}</span>
                                <span class="px-1.5 py-0.5 rounded-sm text-xs font-bold uppercase {{ $item->item_type === 'treatment' ? 'bg-surface-muted text-text-primary border border-border-subtle' : 'bg-brand-primary/10 text-brand-primary border border-brand-primary/20' }}">
                                    {{ $item->item_type }}
                                </span>
                            </div>
                            <div class="text-xs text-text-muted">
                                {{ $item->quantity }}x @ Rp {{ number_format($item->unit_price, 0, ',', '.') }}
                                @if($item->assignedStaff)
                                    • Ditangani: <span class="text-text-secondary font-medium">{{ $item->assignedStaff->name }}</span>
                                @endif
                            </div>
                        </div>
                        <span class="font-semibold text-text-primary font-mono">
                            Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                        </span>
                    </div>
                @endforeach
            </div>

            <!-- Totals & Points from POS -->
            <div class="bg-surface-raised border border-border-default rounded-md p-3.5 space-y-1.5 text-xs text-text-secondary">
                <div class="flex justify-between">
                    <span>Subtotal</span>
                    <span class="font-medium text-text-primary font-mono">Rp {{ number_format($booking->order->subtotal, 0, ',', '.') }}</span>
                </div>
                @if($booking->order->point_discount_amount > 0)
                    <div class="flex justify-between text-brand-primary font-medium">
                        <span>Potongan Poin ({{ number_format($booking->order->points_used, 0, ',', '.') }} Poin)</span>
                        <span class="font-mono">-Rp {{ number_format($booking->order->point_discount_amount, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="flex justify-between font-bold text-text-primary pt-1.5 border-t border-border-default">
                    <span>Total Pembayaran Akhir</span>
                    <span class="text-text-primary text-sm font-mono">Rp {{ number_format($booking->order->total_amount, 0, ',', '.') }}</span>
                </div>
                @if($booking->order->points_earned > 0)
                    <div class="flex justify-between text-success font-semibold pt-1 border-t border-dashed border-border-default text-xs">
                        <span>Poin Reward Diperoleh</span>
                        <span class="font-mono">+{{ number_format($booking->order->points_earned, 0, ',', '.') }} Poin</span>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
