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
            <th style="width: 95px;">Waktu Penukaran</th>
            <th style="width: 150px;">Nama Pasien</th>
            <th style="width: 85px; text-align: right;">Poin Ditukar</th>
            <th style="width: 110px; text-align: right;">Nilai Potongan Tunai</th>
            <th style="width: 120px;">No. Referensi / Invoice</th>
            <th>Keterangan Transaksi</th>
        </tr>
    </thead>
    <tbody>
        @forelse($redemptions as $idx => $r)
            @php
                $points = abs((int) $r->amount);
                $discount = $points * $exchangeRate;
            @endphp
            <tr>
                <td style="text-align: center; color: #5A6B7C;">{{ $idx + 1 }}</td>
                <td style="color: #5A6B7C;">{{ $r->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                <td class="font-semibold" style="color: #1F3D57;">{{ $r->user?->name ?? 'Pasien' }}</td>
                <td style="text-align: right; color: #7A5300;" class="font-mono font-bold">-{{ number_format($points) }} Poin</td>
                <td style="text-align: right; font-weight: bold; color: #1F3D57;" class="font-mono">@rupiah($discount)</td>
                <td class="font-mono" style="font-size: 7pt; color: #2C5070;">{{ $r->reference_id ?: ($r->source ?: '-') }}</td>
                <td style="color: #5A6B7C; font-size: 7pt;">{{ $r->description ?: 'Penukaran poin potongan transaksi kasir/booking' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="7" style="text-align: center; padding: 14px; color: #5A6B7C;">
                    Tidak ada transaksi penukaran poin ke potongan tunai pada periode ini.
                </td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <td colspan="3" style="text-align: right;">TOTAL: {{ count($redemptions) }} TRANSAKSI PENUKARAN</td>
            <td style="text-align: right; color: #7A5300;" class="font-mono font-bold">-{{ number_format($totalRedeemedPoints) }} Poin</td>
            <td style="text-align: right; font-size: 9pt;" class="font-mono">@rupiah($totalDiscountAmount)</td>
            <td colspan="2"></td>
        </tr>
    </tfoot>
</table>

@include('pdf.partials.signature-block', [
    'signLeftTitle' => 'Petugas Kasir & Front Office',
    'signLeftName' => auth()->user()->name ?? 'Staf Administrasi',
    'signLeftSubtitle' => $pdfClinic['name'] ?? 'D\'Aesthetic Clinic',
    'signRightTitle' => 'Dokter Penanggung Jawab Klinik',
    'signRightName' => $pdfClinic['doctor'] ?? 'dr. Ummi Hani',
    'signRightSubtitle' => $pdfClinic['name'] ?? 'D\'Aesthetic Clinic by dr. Eny',
])
@endsection

