@extends('pdf.layouts.document')

@section('pdf-custom-styles')
<style>
    @page {
        margin: 12mm 14mm 14mm 14mm;
    }

    table.report-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 14px;
        font-size: 7.5pt;
    }

    table.report-table thead {
        display: table-header-group;
    }

    table.report-table tr {
        page-break-inside: avoid;
    }

    table.report-table th {
        background-color: #1F3D57;
        color: #FFFFFF;
        font-weight: bold;
        padding: 5px 6px;
        border: 1px solid #14283A;
        text-align: left;
    }

    table.report-table td {
        padding: 4.5px 6px;
        border: 1px solid #E8E3D7;
        vertical-align: middle;
    }

    table.report-table tbody tr:nth-child(even) td {
        background-color: #FCFBF8;
    }

    table.report-table tfoot tr td {
        background-color: #F8F6F0;
        border-top: 2px solid #1F3D57;
        border-bottom: 2px solid #1F3D57;
        font-weight: bold;
        padding: 5px 6px;
        font-size: 8pt;
        color: #1F3D57;
    }
</style>
@endsection

@section('content')
<table class="report-table">
    <thead>
        <tr>
            <th style="width: 24px; text-align: center;">No</th>
            <th style="width: 100px;">Kode Transaksi</th>
            <th style="width: 85px;">Waktu Bayar</th>
            <th style="width: 130px;">Nama Pasien</th>
            <th>Produk Skincare</th>
            <th style="width: 45px; text-align: center;">Qty</th>
            <th style="width: 85px; text-align: right;">Harga Satuan</th>
            <th style="width: 80px; text-align: center;">Metode</th>
            <th style="width: 60px; text-align: center;">Status</th>
            <th style="width: 95px; text-align: right;">Total Bayar</th>
        </tr>
    </thead>
    <tbody>
        @forelse($transactions as $idx => $trx)
            <tr>
                <td style="text-align: center; color: #5A6B7C;">{{ $idx + 1 }}</td>
                <td class="font-mono font-semibold" style="color: #1F3D57;">{{ $trx->transaction_code }}</td>
                <td style="color: #5A6B7C;">{{ ($trx->paid_at ?? $trx->created_at)?->format('d/m/Y H:i') ?? '-' }}</td>
                <td class="font-semibold" style="color: #1F3D57;">{{ $trx->customer_name ?? $trx->user?->name ?? 'Tamu Walk-in' }}</td>
                <td style="color: #7A5300; font-weight: bold;">{{ $trx->product_name ?? $trx->item?->name ?? 'Produk' }}</td>
                <td style="text-align: center;" class="font-mono font-bold">{{ $trx->quantity }}</td>
                <td style="text-align: right;" class="font-mono">@rupiah($trx->unit_price)</td>
                <td style="text-align: center;" class="font-mono">{{ strtoupper($trx->payment_method ?? '-') }}</td>
                <td style="text-align: center;">
                    @if($trx->payment_status === 'paid')
                        <span style="color: #1E4620; font-weight: bold;">&check; Lunas</span>
                    @else
                        <span style="color: #900;">{{ ucfirst($trx->payment_status) }}</span>
                    @endif
                </td>
                <td style="text-align: right; font-weight: bold;" class="font-mono">
                    @rupiah($trx->total_price)
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="10" style="text-align: center; padding: 14px; color: #5A6B7C;">
                    Tidak ada catatan transaksi penjualan produk pada periode ini.
                </td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <td colspan="5" style="text-align: right;">TOTAL: {{ count($transactions) }} TRANSAKSI</td>
            <td style="text-align: center;" class="font-mono">{{ $totalQuantity }} pcs</td>
            <td colspan="3" style="text-align: right;">TOTAL OMZET PRODUK:</td>
            <td style="text-align: right;" class="font-mono">@rupiah($totalAmount)</td>
        </tr>
    </tfoot>
</table>

@include('pdf.partials.signature-block', [
    'signLeftTitle' => 'Petugas Kasir & Farmasi',
    'signLeftName' => auth()->user()->name ?? 'Staf Kasir',
    'signLeftSubtitle' => $pdfClinic['name'] ?? 'D\'Aesthetic Clinic',
    'signRightTitle' => 'Dokter Penanggung Jawab Klinik',
    'signRightName' => $pdfClinic['doctor'] ?? 'dr. Ummi Hani',
    'signRightSubtitle' => $pdfClinic['name'] ?? 'D\'Aesthetic Clinic by dr. Eny',
])
@endsection

