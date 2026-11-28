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

    table.pdf-subtable {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 14px;
        font-size: 7.5pt;
    }

    table.pdf-subtable thead {
        display: table-header-group;
    }

    table.pdf-subtable tr {
        page-break-inside: avoid;
    }

    table.pdf-subtable th {
        background-color: #1F3D57;
        color: #FFFFFF;
        font-weight: bold;
        padding: 5px 6px;
        border: 1px solid #14283A;
        text-align: left;
    }

    table.pdf-subtable td {
        padding: 4.5px 6px;
        border: 1px solid #E8E3D7;
        vertical-align: middle;
    }

    table.pdf-subtable tbody tr:nth-child(even) td {
        background-color: #FCFBF8;
    }

    .section-title {
        font-size: 9pt;
        font-weight: bold;
        color: #1F3D57;
        margin-top: 10px;
        margin-bottom: 4px;
        border-bottom: 1px solid #E8E3D7;
        padding-bottom: 2px;
    }
</style>
@endsection

@section('content')
{{-- Ringkasan Statistik Eksekutif --}}
<table class="report-stats-grid">
    <tr>
        <td class="report-stat-card" style="width: 25%;">
            <div class="report-stat-label">Total Omzet Terbayar</div>
            <div class="report-stat-value font-mono">@rupiah($totalRevenue)</div>
            <div class="report-stat-sub">Semua transaksi lunas</div>
        </td>
        <td style="width: 2%;"></td>
        <td class="report-stat-card" style="width: 23%;">
            <div class="report-stat-label">Reservasi Pasien</div>
            <div class="report-stat-value font-mono" style="color: #2C5070;">{{ number_format($totalBookings) }} Booking</div>
            <div class="report-stat-sub">{{ number_format($completedBookings) }} selesai dikerjakan</div>
        </td>
        <td style="width: 2%;"></td>
        <td class="report-stat-card" style="width: 23%;">
            <div class="report-stat-label">Pertumbuhan Member</div>
            <div class="report-stat-value font-mono" style="color: #2C5070;">+{{ number_format($newCustomers) }} Pasien</div>
            <div class="report-stat-sub">Pendaftaran pada periode ini</div>
        </td>
        <td style="width: 2%;"></td>
        <td class="report-stat-card" style="width: 23%;">
            <div class="report-stat-label">Diskon Tukar Poin</div>
            <div class="report-stat-value font-mono" style="color: #7A5300;">@rupiah($pointsDiscountTotal)</div>
            <div class="report-stat-sub">Dari {{ number_format($pointsRedeemed) }} poin ditukar</div>
        </td>
    </tr>
</table>

{{-- Rincian 1: Komposisi Omzet & Pendapatan --}}
<div class="section-title">1. Ringkasan Finansial & Pembayaran</div>
<table class="pdf-subtable">
    <thead>
        <tr>
            <th style="width: 30%;">Kategori Pendapatan</th>
            <th style="width: 20%; text-align: center;">Jumlah Transaksi</th>
            <th style="width: 25%; text-align: right;">Total Nominal Terbayar</th>
            <th style="width: 25%; text-align: right;">Kontribusi Omzet</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="font-semibold">Layanan Medis & Treatment Estetika</td>
            <td style="text-align: center;">{{ number_format($bookingPaidCount) }} transaksi</td>
            <td style="text-align: right;" class="font-mono">@rupiah($bookingRevenue)</td>
            <td style="text-align: right;" class="font-mono">{{ $totalRevenue > 0 ? number_format(($bookingRevenue / $totalRevenue) * 100, 1) : 0 }}%</td>
        </tr>
        <tr>
            <td class="font-semibold">Penjualan Produk Skincare & Resep</td>
            <td style="text-align: center;">{{ number_format($productPaidCount) }} transaksi</td>
            <td style="text-align: right;" class="font-mono">@rupiah($productRevenue)</td>
            <td style="text-align: right;" class="font-mono">{{ $totalRevenue > 0 ? number_format(($productRevenue / $totalRevenue) * 100, 1) : 0 }}%</td>
        </tr>
        <tr style="background-color: #F8F6F0; font-weight: bold;">
            <td>TOTAL PENDAPATAN OPERASIONAL</td>
            <td style="text-align: center;">{{ number_format($bookingPaidCount + $productPaidCount) }} transaksi</td>
            <td style="text-align: right; color: #1F3D57;" class="font-mono">@rupiah($totalRevenue)</td>
            <td style="text-align: right;" class="font-mono">100.0%</td>
        </tr>
    </tbody>
</table>

{{-- Rincian 2: Ringkasan Aktivitas Booking & Kunjungan --}}
<div class="section-title">2. Kinerja Reservasi & Kunjungan Pasien</div>
<table class="pdf-subtable">
    <thead>
        <tr>
            <th>Status Booking</th>
            <th style="width: 20%; text-align: center;">Jumlah Booking</th>
            <th style="width: 45%;">Keterangan Operasional</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="font-semibold" style="color: #1E4620;">&check; Selesai (Completed)</td>
            <td style="text-align: center;" class="font-mono font-bold">{{ number_format($completedBookings) }}</td>
            <td style="color: #5A6B7C;">Pasien telah selesai menerima tindakan medis/perawatan.</td>
        </tr>
        <tr>
            <td class="font-semibold" style="color: #2C5070;">&bull; Terkonfirmasi (Confirmed)</td>
            <td style="text-align: center;" class="font-mono font-bold">{{ number_format($confirmedBookings) }}</td>
            <td style="color: #5A6B7C;">Jadwal telah dikonfirmasi dan menunggu kedatangan pasien.</td>
        </tr>
        <tr>
            <td class="font-semibold" style="color: #7A5300;">? Menunggu (Pending)</td>
            <td style="text-align: center;" class="font-mono font-bold">{{ number_format($pendingBookings) }}</td>
            <td style="color: #5A6B7C;">Permohonan booking baru dari portal online menunggu verifikasi staf.</td>
        </tr>
        <tr>
            <td class="font-semibold" style="color: #900;">&times; Dibatalkan / Ditolak</td>
            <td style="text-align: center;" class="font-mono font-bold">{{ number_format($cancelledBookings) }}</td>
            <td style="color: #5A6B7C;">Reservasi yang dibatalkan oleh pasien atau ditolak oleh staf.</td>
        </tr>
    </tbody>
</table>

{{-- Rincian 3: Program Loyalitas & Membership --}}
<div class="section-title">3. Ringkasan Poin Loyalitas & Retensi Pasien</div>
<table class="pdf-subtable">
    <thead>
        <tr>
            <th>Indikator Loyalitas</th>
            <th style="width: 25%; text-align: right;">Jumlah Poin</th>
            <th style="width: 35%; text-align: right;">Estimasi Nilai Keuangan</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="font-semibold">Poin Baru Diterbitkan (Reward Treatment & Transaksi)</td>
            <td style="text-align: right; color: #1E4620;" class="font-mono font-bold">+{{ number_format($pointsIssued) }} Poin</td>
            <td style="text-align: right;" class="font-mono">Nilai Potensi: @rupiah($pointsIssued * $exchangeRate)</td>
        </tr>
        <tr>
            <td class="font-semibold">Poin Ditukarkan Pasien (Redemption Kasir)</td>
            <td style="text-align: right; color: #7A5300;" class="font-mono font-bold">-{{ number_format($pointsRedeemed) }} Poin</td>
            <td style="text-align: right; color: #7A5300;" class="font-mono font-bold">Diskon Terealisasi: @rupiah($pointsDiscountTotal)</td>
        </tr>
    </tbody>
</table>

{{-- Blok Tanda Tangan Resmi --}}
@include('pdf.partials.signature-block', [
    'signLeftTitle' => 'Manajer Operasional & Keuangan',
    'signLeftName' => auth()->user()->name ?? 'Staf Administrasi',
    'signLeftSubtitle' => $pdfClinic['name'] ?? 'D\'Aesthetic Clinic',
    'signRightTitle' => 'Dokter Penanggung Jawab Klinik',
    'signRightName' => $pdfClinic['doctor'] ?? 'dr. Ummi Hani',
    'signRightSubtitle' => $pdfClinic['name'] ?? 'D\'Aesthetic Clinic by dr. Eny',
])
@endsection

