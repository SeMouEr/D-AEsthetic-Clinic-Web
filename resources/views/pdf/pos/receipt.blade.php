@extends('pdf.layouts.document')

@section('pdf-custom-styles')
<style>
    /* Format Khusus Nota Kasir POS (A5 Potret) */
    @page {
        margin: 8mm 10mm 8mm 10mm;
    }

    .receipt-info-box {
        background-color: #FCFBF8;
        border: 1px solid #E8E3D7;
        border-radius: 4px;
        padding: 6px 10px;
        margin-bottom: 8px;
        font-size: 7.8pt;
        page-break-inside: avoid;
    }

    .receipt-info-table {
        width: 100%;
        border-collapse: collapse;
    }

    .receipt-info-table td {
        padding: 1.5px 0;
        vertical-align: top;
    }

    .receipt-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 4px;
        margin-bottom: 8px;
        page-break-inside: auto;
    }

    .receipt-table tr {
        page-break-inside: avoid;
    }

    .receipt-table th {
        background-color: #1F3D57;
        color: #FFFFFF;
        font-size: 7.8pt;
        font-weight: bold;
        border: 1px solid #14283A;
        padding: 5px 7px;
        text-align: left;
    }

    .receipt-table td {
        border: 1px solid #E8E3D7;
        padding: 4px 7px;
        font-size: 7.8pt;
        vertical-align: middle;
    }

    .receipt-table tbody tr:nth-child(even) td {
        background-color: #FCFBF8;
    }

    .receipt-totals-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 3px;
        margin-bottom: 8px;
        page-break-inside: avoid;
    }

    .receipt-totals-table tr {
        page-break-inside: avoid;
    }

    .receipt-totals-table td {
        padding: 2.5px 5px;
        font-size: 7.8pt;
    }

    .receipt-total-row {
        border-top: 1.5px solid #1F3D57;
        border-bottom: 1.5px solid #1F3D57;
        background-color: #F8F6F0;
        font-weight: bold;
        font-size: 9pt;
        color: #1F3D57;
    }

    .receipt-footer-note-box {
        border: 1px dashed #D9D3C7;
        background-color: #FCFBF8;
        border-radius: 4px;
        padding: 6px 10px;
        text-align: center;
        margin-top: 8px;
        font-size: 7pt;
        color: #5A6B7C;
        line-height: 1.3;
        page-break-inside: avoid;
    }
</style>
@endsection

@section('content')
{{-- Metadata Informasi Transaksi --}}
<div class="receipt-info-box">
    <table class="receipt-info-table">
        <tr>
            <td style="width: 50%;">
                <table style="width: 100%;">
                    <tr>
                        <td style="width: 90px; color: #5A6B7C;">No. Faktur:</td>
                        <td class="font-bold font-mono" style="color: #1F3D57;">#{{ $order->order_code }}</td>
                    </tr>
                    <tr>
                        <td style="color: #5A6B7C;">Waktu Transaksi:</td>
                        <td class="font-semibold">{{ \Carbon\Carbon::parse($order->paid_at ?? $order->created_at)->translatedFormat('d F Y, H:i') }} WIB</td>
                    </tr>
                    <tr>
                        <td style="color: #5A6B7C;">Kasir Bertugas:</td>
                        <td>{{ $order->cashier?->name ?? 'Kasir Utama' }}</td>
                    </tr>
                </table>
            </td>
            <td style="width: 50%;">
                <table style="width: 100%;">
                    <tr>
                        <td style="width: 90px; color: #5A6B7C;">Pelanggan:</td>
                        <td class="font-bold" style="color: #1F3D57;">{{ $order->customer_name }}</td>
                    </tr>
                    <tr>
                        <td style="color: #5A6B7C;">Tipe Pasien:</td>
                        <td>
                            @if($order->customer_type === 'member')
                                <span class="font-semibold text-primary">Member (ID: {{ $order->user?->member_id ?? '-' }})</span>
                                @if($order->user?->membershipTier)
                                    • <span class="text-accent font-semibold">{{ $order->user->membershipTier->name }}</span>
                                @endif
                            @else
                                <span class="text-muted">Pelanggan Umum (Walk-in)</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="color: #5A6B7C;">Status Faktur:</td>
                        <td>
                            @if($order->isPaid())
                                <strong class="text-success">&check; LUNAS</strong>
                            @elseif($order->isRefunded())
                                <strong class="text-danger">&times; DIBATALKAN / REFUND</strong>
                            @else
                                <strong class="text-warning">&bull; {{ strtoupper((string) $order->payment_status) }}</strong>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</div>

{{-- Tabel Rincian Item (Treatment & Produk) --}}
<table class="receipt-table">
    <thead>
        <tr>
            <th style="width: 28px; text-align: center;">No</th>
            <th>Item Layanan / Produk Skincare</th>
            <th style="width: 45px; text-align: center;">Qty</th>
            <th style="width: 90px; text-align: right;">Harga Satuan</th>
            <th style="width: 95px; text-align: right;">Subtotal</th>
        </tr>
    </thead>
    <tbody>
        @forelse($order->items as $idx => $item)
            <tr>
                <td style="text-align: center; color: #5A6B7C;">{{ $idx + 1 }}</td>
                <td>
                    <strong style="color: #1F3D57;">{{ $item->item_name_snapshot }}</strong>
                    @if($item->assignedStaff)
                        <div style="font-size: 7pt; color: #5A6B7C;">
                            Dokter/Terapis: {{ $item->assignedStaff->name }}
                        </div>
                    @endif
                </td>
                <td style="text-align: center; font-semibold;">{{ $item->quantity }}</td>
                <td style="text-align: right;" class="font-mono">@rupiah($item->unit_price)</td>
                <td style="text-align: right; font-weight: bold; color: #1F3D57;" class="font-mono">@rupiah($item->subtotal)</td>
            </tr>
        @empty
            <tr>
                <td colspan="5" style="text-align: center; padding: 10px; color: #5A6B7C;">Tidak ada item tercatat pada transaksi ini.</td>
            </tr>
        @endforelse
    </tbody>
</table>

{{-- Rincian Perhitungan Pembayaran --}}
<table class="receipt-totals-table">
    <tr>
        <td style="width: 60%;"></td>
        <td style="width: 22%; text-align: right; color: #5A6B7C;">Subtotal Belanja:</td>
        <td style="width: 18%; text-align: right;" class="font-mono font-semibold">@rupiah($order->subtotal)</td>
    </tr>
    @if((float) $order->discount_amount > 0)
        <tr>
            <td></td>
            <td style="text-align: right; color: #8A2424;">Potongan Diskon Promo:</td>
            <td style="text-align: right; color: #8A2424;" class="font-mono font-semibold">- @rupiah($order->discount_amount)</td>
        </tr>
    @endif
    @if((float) $order->point_discount_amount > 0)
        <tr>
            <td></td>
            <td style="text-align: right; color: #7A5300;">
                Potongan Poin Loyalty ({{ $order->points_used }} Poin):
            </td>
            <td style="text-align: right; color: #7A5300;" class="font-mono font-semibold">- @rupiah($order->point_discount_amount)</td>
        </tr>
    @endif
    <tr class="receipt-total-row">
        <td style="padding: 6px;">
            Metode Pembayaran: <span class="font-mono" style="color: #1F3D57;">{{ strtoupper($order->payment_method ?? 'TUNAI') }}</span>
            @if($order->transaction_reference)
                <br><span style="font-size: 7pt; color: #5A6B7C;">Ref/RRN: {{ $order->transaction_reference }}</span>
            @endif
        </td>
        <td style="text-align: right; padding: 6px;">TOTAL BAYAR:</td>
        <td style="text-align: right; padding: 6px;" class="font-mono">@rupiah($order->total_amount)</td>
    </tr>
    @if($order->customer_type === 'member' && (int) $order->points_earned > 0)
        <tr>
            <td colspan="3" style="text-align: right; color: #1E4620; font-size: 7.5pt; padding-top: 4px;">
                &check; Reward Diperoleh: <strong>+{{ $order->points_earned }} Poin Loyalitas</strong> telah ditambahkan ke akun member.
            </td>
        </tr>
    @endif
</table>

{{-- Catatan Struk Klinik dari Settings --}}
<div class="receipt-footer-note-box">
    <strong>{{ $receiptFooterNote ?? ($pdfClinic['receipt_note'] ?? 'Terima kasih atas kunjungan dan kepercayaan Anda pada D\'Aesthetic Clinic by dr. Eny.') }}</strong>
    <div style="margin-top: 3px; font-size: 7pt; color: #5A6B7C;">
        Simpan faktur ini sebagai bukti pembayaran yang sah. Konsultasi & reservasi lanjutan dapat menghubungi kontak klinik resmi di bawah.
    </div>
</div>
@endsection
