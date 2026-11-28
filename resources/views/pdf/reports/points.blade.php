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
            <th style="width: 90px;">Waktu Mutasi</th>
            <th style="width: 140px;">Nama Pasien</th>
            <th style="width: 80px; text-align: center;">Arah Mutasi</th>
            <th style="width: 85px; text-align: right;">Jumlah Poin</th>
            <th style="width: 100px;">Sumber / Tipe</th>
            <th>Keterangan Transaksi</th>
            <th style="width: 100px;">Petugas / Sistem</th>
        </tr>
    </thead>
    <tbody>
        @forelse($transactions as $idx => $t)
            <tr>
                <td style="text-align: center; color: #5A6B7C;">{{ $idx + 1 }}</td>
                <td style="color: #5A6B7C;">{{ $t->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                <td class="font-semibold" style="color: #1F3D57;">{{ $t->user?->name ?? 'Pasien' }}</td>
                <td style="text-align: center;">
                    @if($t->direction === 'credit')
                        <span style="color: #1E4620; font-weight: bold;">+ Masuk (Kredit)</span>
                    @else
                        <span style="color: #900; font-weight: bold;">- Keluar (Debit)</span>
                    @endif
                </td>
                <td style="text-align: right;" class="font-mono font-bold">
                    @if($t->direction === 'credit')
                        <span style="color: #1E4620;">+{{ number_format($t->amount) }}</span>
                    @else
                        <span style="color: #900;">-{{ number_format(abs($t->amount)) }}</span>
                    @endif
                </td>
                <td class="font-mono" style="font-size: 7pt; color: #2C5070;">{{ $t->source ?: $t->type }}</td>
                <td style="color: #5A6B7C; font-size: 7pt;">{{ $t->description ?: '-' }}</td>
                <td style="font-size: 7pt; color: #5A6B7C;">{{ $t->created_by ?: 'Sistem' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="8" style="text-align: center; padding: 14px; color: #5A6B7C;">
                    Tidak ada mutasi buku besar poin pada periode ini.
                </td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <td colspan="4" style="text-align: right;">TOTAL MUTASI:</td>
            <td style="text-align: right;" class="font-mono font-bold">
                <span style="color: #1E4620;">+{{ number_format($totalCredit) }}</span> / 
                <span style="color: #900;">-{{ number_format($totalDebit) }}</span>
            </td>
            <td colspan="3"></td>
        </tr>
    </tfoot>
</table>

@include('pdf.partials.signature-block', [
    'signLeftTitle' => 'Petugas Program Loyalitas & Kasir',
    'signLeftName' => auth()->user()->name ?? 'Staf Administrasi',
    'signLeftSubtitle' => $pdfClinic['name'] ?? 'D\'Aesthetic Clinic',
    'signRightTitle' => 'Dokter Penanggung Jawab Klinik',
    'signRightName' => $pdfClinic['doctor'] ?? 'dr. Ummi Hani',
    'signRightSubtitle' => $pdfClinic['name'] ?? 'D\'Aesthetic Clinic by dr. Eny',
])
@endsection

