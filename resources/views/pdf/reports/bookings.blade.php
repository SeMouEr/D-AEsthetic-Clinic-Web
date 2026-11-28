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
        font-size: 7pt;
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
        padding: 4px 6px;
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
        font-size: 7.5pt;
        color: #1F3D57;
    }
</style>
@endsection

@section('content')
<table class="report-table">
    <thead>
        <tr>
            <th style="width: 22px; text-align: center;">No</th>
            <th style="width: 90px;">Kode Booking</th>
            <th style="width: 75px;">Tgl Reservasi</th>
            <th style="width: 120px;">Nama Pasien</th>
            <th style="width: 80px;">No. WhatsApp</th>
            <th>Treatment / Layanan</th>
            <th style="width: 95px;">Dokter/Beautician</th>
            <th style="width: 65px; text-align: center;">Jadwal</th>
            <th style="width: 50px; text-align: center;">Jam</th>
            <th style="width: 65px; text-align: center;">Status</th>
            <th style="width: 65px; text-align: center;">Bayar</th>
            <th style="width: 80px; text-align: right;">Tarif</th>
        </tr>
    </thead>
    <tbody>
        @forelse($bookings as $idx => $apt)
            <tr>
                <td style="text-align: center; color: #5A6B7C;">{{ $idx + 1 }}</td>
                <td class="font-mono font-semibold" style="color: #1F3D57;">{{ $apt->booking_code }}</td>
                <td style="color: #5A6B7C;">{{ $apt->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                <td class="font-semibold" style="color: #1F3D57;">{{ $apt->customer_name }}</td>
                <td class="font-mono" style="color: #5A6B7C;">{{ $apt->customer_phone ?: '-' }}</td>
                <td style="color: #2C5070;">{{ $apt->treatments_summary ?: ($apt->item?->name ?? 'Treatment') }}</td>
                <td>{{ $apt->teamMember?->name ?? '-' }}</td>
                <td style="text-align: center;" class="font-mono">{{ $apt->booking_date?->format('d/m/Y') ?? '-' }}</td>
                <td style="text-align: center;" class="font-mono">{{ $apt->booking_time ?: '-' }}</td>
                <td style="text-align: center;">
                    @if($apt->status === 'completed')
                        <strong style="color: #1E4620;">&check; Selesai</strong>
                    @elseif($apt->status === 'confirmed')
                        <strong style="color: #2C5070;">Terkonfirmasi</strong>
                    @elseif($apt->status === 'cancelled' || $apt->status === 'rejected')
                        <strong style="color: #900;">Batal</strong>
                    @else
                        <strong style="color: #7A5300;">{{ ucfirst($apt->status) }}</strong>
                    @endif
                </td>
                <td style="text-align: center;">
                    @if($apt->isPaid())
                        <span style="color: #1E4620; font-weight: bold;">Lunas</span>
                    @elseif($apt->isRefunded())
                        <span style="color: #7A5300; font-weight: bold;">Refund</span>
                    @else
                        <span style="color: #900;">Belum</span>
                    @endif
                </td>
                <td style="text-align: right; font-weight: bold;" class="font-mono">
                    @rupiah($apt->price)
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="12" style="text-align: center; padding: 14px; color: #5A6B7C;">
                    Tidak ada catatan reservasi booking pada periode ini.
                </td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <td colspan="10" style="text-align: right;">TOTAL: {{ count($bookings) }} RESERVASI</td>
            <td style="text-align: right;">TOTAL TARIF:</td>
            <td style="text-align: right;" class="font-mono">@rupiah($totalPrice)</td>
        </tr>
    </tfoot>
</table>

@include('pdf.partials.signature-block', [
    'signLeftTitle' => 'Petugas Front Office / Reservasi',
    'signLeftName' => auth()->user()->name ?? 'Staf Administrasi',
    'signLeftSubtitle' => $pdfClinic['name'] ?? 'D\'Aesthetic Clinic',
    'signRightTitle' => 'Dokter Penanggung Jawab Klinik',
    'signRightName' => $pdfClinic['doctor'] ?? 'dr. Ummi Hani',
    'signRightSubtitle' => $pdfClinic['name'] ?? 'D\'Aesthetic Clinic by dr. Eny',
])
@endsection

