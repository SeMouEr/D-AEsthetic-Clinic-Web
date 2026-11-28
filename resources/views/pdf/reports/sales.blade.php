@extends('pdf.layouts.document')

@section('pdf-custom-styles')
<style>
    @page {
        margin: 12mm 14mm 14mm 14mm;
    }

    .report-stats-grid {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 12px;
    }

    .report-stat-card {
        background-color: #FCFBF8;
        border: 1px solid #E8E3D7;
        border-radius: 4px;
        padding: 6px 10px;
        vertical-align: top;
    }

    .report-stat-label {
        font-size: 7pt;
        color: #5A6B7C;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: bold;
    }

    .report-stat-value {
        font-size: 10pt;
        font-weight: bold;
        color: #1F3D57;
        margin-top: 2px;
    }

    .report-stat-sub {
        font-size: 6.8pt;
        color: #5A6B7C;
        margin-top: 2px;
    }

    table.sales-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 14px;
        font-size: 7.5pt;
    }

    table.sales-table thead {
        display: table-header-group;
    }

    table.sales-table tr {
        page-break-inside: avoid;
    }

    table.sales-table th {
        background-color: #1F3D57;
        color: #FFFFFF;
        font-weight: bold;
        padding: 5px 6px;
        border: 1px solid #14283A;
        text-align: left;
    }

    table.sales-table td {
        padding: 4.5px 6px;
        border: 1px solid #E8E3D7;
        vertical-align: middle;
    }

    table.sales-table tbody tr:nth-child(even) td {
        background-color: #FCFBF8;
    }

    table.sales-table tfoot tr td {
        background-color: #F8F6F0;
        border-top: 2px solid #1F3D57;
        border-bottom: 2px solid #1F3D57;
        font-weight: bold;
        padding: 6px;
        font-size: 8pt;
        color: #1F3D57;
    }
</style>
@endsection

@section('content')
{{-- Ringkasan Statistik Pendapatan Periode --}}
<table class="report-stats-grid">
    <tr>
        <td class="report-stat-card" style="width: 25%;">
            <div class="report-stat-label">Total Omzet Terbayar</div>
            <div class="report-stat-value font-mono">@rupiah($totalRevenue)</div>
            <div class="report-stat-sub">Semua transaksi lunas</div>
        </td>
        <td style="width: 2%;"></td>
        <td class="report-stat-card" style="width: 23%;">
            <div class="report-stat-label">Pendapatan Treatment</div>
            <div class="report-stat-value font-mono" style="color: #2C5070;">@rupiah($bookingRevenue)</div>
            <div class="report-stat-sub">Layanan klinik & dokter</div>
        </td>
        <td style="width: 2%;"></td>
        <td class="report-stat-card" style="width: 23%;">
            <div class="report-stat-label">Penjualan Produk</div>
            <div class="report-stat-value font-mono" style="color: #2C5070;">@rupiah($productRevenue)</div>
            <div class="report-stat-sub">Skincare & resep klinik</div>
        </td>
        <td style="width: 2%;"></td>
        <td class="report-stat-card" style="width: 23%;">
            <div class="report-stat-label">Total Transaksi</div>
            <div class="report-stat-value font-mono" style="color: #1E4620;">{{ number_format($totalCount, 0, ',', '.') }} Transaksi</div>
            <div class="report-stat-sub">{{ $dateRangeLabel }}</div>
        </td>
    </tr>
</table>

{{-- Tabel Rincian Pembayaran --}}
<table class="sales-table">
    <thead>
        <tr>
            <th style="width: 24px; text-align: center;">No</th>
            <th style="width: 95px;">Kode Transaksi</th>
            <th style="width: 90px;">Waktu Bayar</th>
            <th style="width: 75px;">Kategori</th>
            <th style="width: 140px;">Nama Pelanggan</th>
            <th>Rincian Layanan / Produk</th>
            <th style="width: 85px;">Metode Bayar</th>
            <th style="width: 65px; text-align: center;">Status</th>
            <th style="width: 95px; text-align: right;">Nominal</th>
        </tr>
    </thead>
    <tbody>
        @forelse($payments as $idx => $p)
            <tr>
                <td style="text-align: center; color: #5A6B7C;">{{ $idx + 1 }}</td>
                <td class="font-mono font-semibold" style="color: #1F3D57;">{{ $p['code'] }}</td>
                <td style="font-size: 7pt; color: #5A6B7C;">{{ $p['paid_at'] }}</td>
                <td style="font-size: 7pt;">
                    @if($p['type'] === 'Treatment')
                        <span style="color: #2C5070; font-weight: bold;">Layanan Medis</span>
                    @else
                        <span style="color: #7A5300; font-weight: bold;">Produk Skincare</span>
                    @endif
                </td>
                <td class="font-semibold" style="color: #1F3D57;">{{ $p['customer'] }}</td>
                <td style="font-size: 7pt; color: #2C5070;">{{ $p['item'] }}</td>
                <td class="font-mono" style="font-size: 7pt;">{{ strtoupper($p['method'] ?? '-') }}</td>
                <td style="text-align: center; font-size: 6.8pt;">
                    @if($p['status'] === 'paid')
                        <strong class="text-success">&check; Lunas</strong>
                    @else
                        <strong class="text-warning">&bull; {{ ucfirst($p['status']) }}</strong>
                    @endif
                </td>
                <td style="text-align: right; font-weight: bold; color: #1F3D57;" class="font-mono">
                    @rupiah($p['amount'])
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="9" style="text-align: center; padding: 14px; color: #5A6B7C;">
                    Tidak ada catatan transaksi penjualan lunas pada periode {{ $dateRangeLabel }}.
                </td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <td colspan="8" style="text-align: right; padding: 6px;">TOTAL PENDAPATAN PERIODE INI:</td>
            <td style="text-align: right; font-size: 9pt;" class="font-mono">@rupiah($totalRevenue)</td>
        </tr>
    </tfoot>
</table>

{{-- Blok Tanda Tangan Laporan Resmi --}}
@include('pdf.partials.signature-block', [
    'signLeftTitle' => 'Petugas Keuangan / Kasir',
    'signLeftName' => auth()->user()->name ?? 'Staf Administrasi',
    'signLeftSubtitle' => $pdfClinic['name'] ?? 'D\'Aesthetic Clinic',
    'signRightTitle' => 'Dokter Penanggung Jawab Klinik',
    'signRightName' => $pdfClinic['doctor'] ?? 'dr. Ummi Hani',
    'signRightSubtitle' => $pdfClinic['name'] ?? 'D\'Aesthetic Clinic by dr. Eny',
])
@endsection
