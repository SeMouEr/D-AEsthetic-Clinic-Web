@extends('layouts.admin')

@section('title', 'Detail Transaksi ' . $order->order_code . ' — ' . ($clinicContact['name'] ?? "D'AEsthetic Clinic"))

@section('content')
<div x-data="{ showRefundModal: false, refundReason: '' }" class="max-w-3xl mx-auto space-y-6">
    {{-- Action Bar (Hidden on print) --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
        <div>
            <a href="{{ route('admin.orders') }}" class="inline-flex items-center text-xs font-medium text-text-secondary hover:text-text-primary gap-1.5 mb-2 transition-colors duration-fast">
                <x-ui.icon name="arrow-left" size="xs" />
                <span>Kembali ke Transaksi</span>
            </a>
            <div class="flex items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-bold font-sans text-text-primary tracking-tight">
                    Faktur Kasir <span class="font-mono text-brand-primary">#{{ $order->order_code }}</span>
                </h1>
                @if($order->isPaid())
                    <x-ui.badge variant="success" size="sm">Lunas</x-ui.badge>
                @elseif($order->isRefunded())
                    <x-ui.badge variant="danger" size="sm">Refunded</x-ui.badge>
                @else
                    <x-ui.badge variant="warning" size="sm">{{ ucfirst((string) $order->payment_status) }}</x-ui.badge>
                @endif
            </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            {{-- Print Button (BLR-10) --}}
            <x-ui.button type="button" onclick="window.print()" variant="secondary" size="sm" iconLeft="printer">
                <span>Cetak Struk</span>
            </x-ui.button>

            {{-- Official PDF Receipt Preview/Print (PDF-A1) --}}
            <a 
                href="{{ route('admin.orders.receipt.pdf', $order->id) }}" 
                target="_blank"
                title="Buka pratinjau dan cetak nota pembayaran resmi (PDF A5)"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-sm bg-brand-primary hover:bg-brand-primary/90 text-white text-xs font-semibold transition-colors duration-fast shadow-none"
            >
                <x-ui.icon name="printer" size="xs" />
                <span>Lihat / Cetak Nota PDF</span>
            </a>

            {{-- WhatsApp Share Button --}}
            @if($order->customer_phone)
                @php
                    $clinicNameText = $clinicContact['name'] ?? "D'AEsthetic Clinic";
                    $waText = urlencode("Halo {$order->customer_name}, terima kasih telah berkunjung ke {$clinicNameText}. Faktur transaksi Anda #{$order->order_code} telah lunas sebesar Rp " . number_format($order->total_amount, 0, ',', '.') . " (" . $order->items->pluck('item_name_snapshot')->join(', ') . "). " . ($order->points_earned > 0 ? "Anda memperoleh reward +{$order->points_earned} Poin!" : ""));
                    $waUrl = "https://wa.me/" . preg_replace('/[^0-9]/', '', (string)$order->customer_phone) . "?text={$waText}";
                @endphp
                <a 
                    href="{{ $waUrl }}" 
                    target="_blank" 
                    rel="noopener"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-sm bg-success hover:bg-success/90 text-white text-xs font-semibold transition-colors duration-fast shadow-none"
                >
                    <x-ui.icon name="whatsapp" size="xs" />
                    <span>Kirim WA</span>
                </a>
            @endif

            {{-- Refund Button --}}
            @if($order->isPaid())
                <x-ui.button 
                    type="button" 
                    @click="showRefundModal = true"
                    variant="danger" 
                    size="sm"
                >
                    <span>Batalkan / Refund</span>
                </x-ui.button>
            @endif
        </div>
    </div>

    {{-- Printable Invoice Paper (C-06 Dokumen bergaris 720px) --}}
    <div class="bg-surface-raised rounded-lg border border-border-default p-6 sm:p-8 space-y-6 print:border-none print:shadow-none print:p-0 print:bg-surface-raised text-text-primary print:text-black">
        {{-- Clinic Header --}}
        <div class="flex items-start justify-between border-b border-border-default pb-5">
            <div>
                <h2 class="text-xl font-bold font-sans text-text-primary">{{ $clinicContact['brand_name'] ?? \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic") }}</h2>
                <p class="text-xs text-text-secondary mt-0.5">{{ $clinicContact['tagline'] ?? \App\Models\Setting::get('clinic_tagline', 'by dr. Eny') }}</p>
                <p class="text-xs text-text-tertiary mt-1">{{ \App\Models\Setting::get('clinic_address', $clinicContact['address'] ?? 'Konsultasi Medis, Treatment Estetika & Skincare') }}</p>
            </div>
            <div class="text-right">
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block">Struk Pembayaran</span>
                <span class="font-mono text-base font-bold text-text-primary block mt-0.5">{{ $order->order_code }}</span>
                <span class="text-xs text-text-secondary block mt-0.5 font-mono tabular-nums">{{ $order->paid_at?->format('d M Y, H:i') ?? $order->created_at?->format('d M Y, H:i') ?? now()->format('d M Y, H:i') }} WIB</span>
            </div>
        </div>

        {{-- Meta Details: Customer & Cashier (BR-06) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
            <div class="p-3.5 rounded-md bg-surface-muted/30 border border-border-default">
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block">Data Pelanggan</span>
                <div class="mt-1 flex items-center gap-2">
                    <strong class="text-sm font-semibold text-text-primary">{{ $order->customer_name }}</strong>
                    @if($order->isMember())
                        <x-ui.badge variant="accent" size="sm">
                            {{ $order->user?->membershipTier?->name ?? 'Member' }}
                        </x-ui.badge>
                    @else
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-sm text-xs font-medium bg-surface border border-border-default text-text-secondary">
                            Tamu
                        </span>
                    @endif
                </div>
                <p class="text-xs text-text-secondary mt-0.5">{{ $order->customer_phone ?: 'Tidak ada nomor telepon' }}</p>
            </div>

            <div class="p-3.5 rounded-md bg-surface-muted/30 border border-border-default sm:text-right">
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block">Petugas Kasir &amp; Sumber</span>
                <strong class="text-sm font-semibold text-text-primary block mt-1">{{ $order->cashier?->name ?? 'Admin Klinik' }}</strong>
                <span class="text-xs text-text-secondary block mt-0.5">
                    Sumber: {{ $order->source === 'booking' ? 'Booking Klinik' : 'Walk-in Langsung' }}
                    @if($order->booking)
                        (<a href="{{ route('admin.bookings.show', $order->booking->id) }}" class="font-mono font-semibold text-brand-primary hover:underline">#{{ $order->booking->booking_code }}</a>)
                    @endif
                </span>
            </div>
        </div>

        {{-- Table of Items --}}
        <div class="border border-border-default rounded-md overflow-hidden">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="bg-surface-muted/50 text-xs font-semibold text-text-secondary border-b border-border-default">
                        <th scope="col" class="py-2.5 px-4">Item &amp; layanan</th>
                        <th scope="col" class="py-2.5 px-3 text-center">Tipe</th>
                        <th scope="col" class="py-2.5 px-3 text-right">Harga</th>
                        <th scope="col" class="py-2.5 px-3 text-center">Qty</th>
                        <th scope="col" class="py-2.5 px-4 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle text-text-primary">
                    @foreach($order->items as $line)
                        <tr>
                            <td class="py-3 px-4 font-medium text-text-primary">
                                {{ $line->item_name_snapshot }}
                            </td>
                            <td class="py-3 px-3 text-center">
                                <span class="px-1.5 py-0.5 rounded-sm text-xs font-semibold {{ $line->isTreatment() ? 'bg-selection text-brand-primary border border-info-solid/30' : 'bg-surface-muted border border-border-default text-text-secondary' }}">
                                    {{ $line->item_type }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-right font-mono tabular-nums">
                                Rp {{ number_format($line->unit_price, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-3 text-center font-mono tabular-nums">
                                {{ $line->quantity }}
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-semibold tabular-nums text-text-primary">
                                Rp {{ number_format($line->subtotal, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Financial Breakdown --}}
        <div class="border-t border-border-default pt-4 flex flex-col sm:flex-row justify-between gap-6 text-xs">
            {{-- Loyalty summary (BR-05) --}}
            <div class="sm:max-w-xs space-y-2">
                @if($order->isMember())
                    <div class="p-3 rounded-md bg-surface-muted/30 border border-border-default space-y-1.5">
                        <span class="font-semibold text-text-primary text-xs block">Akun Member Loyalitas</span>
                        @if($order->points_used > 0)
                            <div class="flex justify-between text-text-secondary text-xs">
                                <span>Poin ditukarkan:</span>
                                <strong class="font-sans tabular-nums text-text-primary">-{{ number_format($order->points_used) }} Poin</strong>
                            </div>
                        @endif
                        @if($order->points_earned > 0)
                            <div class="flex justify-between text-text-secondary text-xs">
                                <span>Reward poin transaksi:</span>
                                <strong class="font-sans tabular-nums text-brand-primary">+{{ number_format($order->points_earned) }} Poin</strong>
                            </div>
                        @endif
                        <div class="flex justify-between text-text-primary text-xs pt-1 border-t border-border-subtle">
                            <span>Sisa saldo poin member:</span>
                            <strong class="font-sans tabular-nums font-bold">{{ number_format($order->user?->available_points ?? 0) }} Poin</strong>
                        </div>
                    </div>
                @endif
                <div class="space-y-1 text-xs text-text-secondary">
                    <p>
                        Metode pembayaran: <strong class="text-text-primary font-semibold">{{ $order->payment_method }}</strong>
                    </p>
                    @if($order->transaction_reference)
                        <p class="text-xs text-text-tertiary">
                            Ref / RRN / Otorisasi: <span class="font-mono tabular-nums font-semibold text-text-primary">{{ $order->transaction_reference }}</span>
                        </p>
                    @endif
                    @if($order->notes)
                        <p class="text-xs text-text-tertiary">
                            Catatan Kasir: <span class="text-text-secondary">{{ $order->notes }}</span>
                        </p>
                    @endif
                </div>
            </div>

            {{-- Numbers (F8 Tabular) --}}
            <div class="w-full sm:w-64 space-y-2">
                <div class="flex justify-between text-text-secondary">
                    <span>Subtotal</span>
                    <strong class="font-mono tabular-nums text-text-primary">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</strong>
                </div>

                @if($order->discount_amount > 0)
                    <div class="flex justify-between text-text-secondary">
                        <span>Diskon tambahan</span>
                        <strong class="font-mono tabular-nums text-danger">-Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</strong>
                    </div>
                @endif

                @if($order->point_discount_amount > 0)
                    <div class="flex justify-between text-text-secondary">
                        <span>Potongan poin ({{ number_format($order->points_used) }} Poin)</span>
                        <strong class="font-mono tabular-nums text-danger">-Rp {{ number_format($order->point_discount_amount, 0, ',', '.') }}</strong>
                    </div>
                @endif

                <div class="flex justify-between items-baseline pt-2 border-t border-border-default text-sm">
                    <span class="font-bold text-text-primary">Total pembayaran</span>
                    <strong class="text-lg font-bold font-sans text-text-primary tabular-nums">
                        Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                    </strong>
                </div>
            </div>
        </div>

        {{-- Receipt Footer Note --}}
        <div class="border-t border-dashed border-border-default pt-4 text-center text-xs text-text-secondary space-y-1">
            <p>{{ \App\Models\Setting::get('receipt_footer_note', 'Terima kasih atas kepercayaan Anda merawat kesehatan & kecantikan kulit bersama kami.') }}</p>
            <p>{{ $clinicContact['name'] ?? "D'AEsthetic Clinic by dr. Eny" }} • Layanan Pelanggan WhatsApp: {{ $clinicContact['whatsapp'] ?? '082322999336' }}</p>
        </div>
    </div>

    {{-- Refund Confirmation Modal --}}
    <div x-show="showRefundModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 print:hidden">
        <div @click.away="showRefundModal = false" class="bg-surface-raised rounded-lg border border-border-default shadow-overlay max-w-md w-full p-6 space-y-4">
            <div class="flex items-center gap-3 text-danger">
                <div class="p-2 rounded-md bg-danger-subtle border border-danger/30">
                    <x-ui.icon name="alert-triangle" size="sm" class="text-danger" />
                </div>
                <div>
                    <h3 class="font-bold text-text-primary text-sm">Batalkan &amp; Refund Transaksi</h3>
                    <p class="text-xs text-text-secondary">Tindakan ini akan mengembalikan stok produk &amp; poin member.</p>
                </div>
            </div>

            <form action="{{ route('admin.orders.refund', $order->id) }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-text-primary mb-1">
                        Alasan pembatalan / refund <span class="text-danger">*</span>
                    </label>
                    <textarea 
                        name="reason" 
                        x-model="refundReason" 
                        required 
                        rows="3" 
                        placeholder="Contoh: Pasien membatalkan treatment karena kondisi medis darurat..." 
                        class="w-full px-3 py-2 rounded-md border border-border-control bg-surface text-xs text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary focus:outline-none resize-none"
                    ></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-border-subtle">
                    <x-ui.button 
                        type="button" 
                        @click="showRefundModal = false" 
                        variant="secondary"
                        size="sm"
                    >
                        Batal
                    </x-ui.button>
                    <x-ui.button 
                        type="submit" 
                        ::disabled="!refundReason.trim()" 
                        variant="danger"
                        size="sm"
                    >
                        Konfirmasi Refund
                    </x-ui.button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
