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
            <th style="width: 90px;">ID Member</th>
            <th style="width: 140px;">Nama Pasien</th>
            <th style="width: 90px;">No. WhatsApp</th>
            <th>Email</th>
            <th style="width: 75px; text-align: center;">Tier</th>
            <th style="width: 70px; text-align: right;">Poin Aktif</th>
            <th style="width: 75px; text-align: right;">Lifetime Poin</th>
            <th style="width: 80px; text-align: center;">Tgl Terdaftar</th>
            <th style="width: 60px; text-align: center;">Status</th>
        </tr>
    </thead>
    <tbody>
        @forelse($customers as $idx => $c)
            <tr>
                <td style="text-align: center; color: #5A6B7C;">{{ $idx + 1 }}</td>
                <td class="font-mono font-semibold" style="color: #1F3D57;">{{ $c->member_id ?: '-' }}</td>
                <td class="font-semibold" style="color: #1F3D57;">{{ $c->name }}</td>
                <td class="font-mono" style="color: #5A6B7C;">{{ $c->phone ?: '-' }}</td>
                <td style="color: #5A6B7C;">{{ $c->email ?: '-' }}</td>
                <td style="text-align: center; font-weight: bold; color: #2C5070;">
                    {{ $c->membershipTier?->name ?? 'Bronze' }}
                </td>
                <td style="text-align: right;" class="font-mono font-bold">{{ number_format($c->available_points ?? 0) }}</td>
                <td style="text-align: right; color: #5A6B7C;" class="font-mono">{{ number_format($c->lifetime_points ?? 0) }}</td>
                <td style="text-align: center;" class="font-mono">{{ $c->created_at?->format('d/m/Y') ?? '-' }}</td>
                <td style="text-align: center;">
                    @if($c->status === 'active')
                        <span style="color: #1E4620; font-weight: bold;">&check; Aktif</span>
                    @else
                        <span style="color: #900;">Nonaktif</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="10" style="text-align: center; padding: 14px; color: #5A6B7C;">
                    Tidak ada data pendaftaran member pasien pada periode ini.
                </td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <td colspan="6" style="text-align: right;">TOTAL: {{ count($customers) }} PASIEN TERDAFTAR</td>
            <td style="text-align: right;" class="font-mono font-bold">{{ number_format($totalAvailablePoints) }} Poin</td>
            <td style="text-align: right;" class="font-mono">{{ number_format($totalLifetimePoints) }} Poin</td>
            <td colspan="2"></td>
        </tr>
    </tfoot>
</table>

@include('pdf.partials.signature-block', [
    'signLeftTitle' => 'Petugas Customer Service & CRM',
    'signLeftName' => auth()->user()->name ?? 'Staf Administrasi',
    'signLeftSubtitle' => $pdfClinic['name'] ?? 'D\'Aesthetic Clinic',
    'signRightTitle' => 'Dokter Penanggung Jawab Klinik',
    'signRightName' => $pdfClinic['doctor'] ?? 'dr. Ummi Hani',
    'signRightSubtitle' => $pdfClinic['name'] ?? 'D\'Aesthetic Clinic by dr. Eny',
])
@endsection

