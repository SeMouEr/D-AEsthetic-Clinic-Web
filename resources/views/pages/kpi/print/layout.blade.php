<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $title ?? 'Dokumen KPI' }} — {{ $brandName ?? ($pdfClinic['name'] ?? "D'Aesthetic Clinic by dr. Eny") }}</title>
    <style>
        @page {
            margin: 12mm 14mm 14mm 14mm;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 8pt;
            color: #1F3D57;
            line-height: 1.35;
            margin: 0;
            padding: 0;
            background-color: #FFFFFF;
        }

        /* Utility */
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .font-bold { font-weight: bold; }
        .font-semibold { font-weight: 600; }
        .uppercase { text-transform: uppercase; }
        .text-muted { color: #5A6B7C; }
        .text-primary { color: #1F3D57; }
        .text-secondary { color: #2C5070; }
        .text-success { color: #1E4620; }
        .text-danger { color: #8A2424; }
        .text-warning { color: #7A5300; }
        .bg-light { background-color: #FCFBF8; }
        .bg-primary-soft { background-color: #F4F0E8; }
        .nowrap { white-space: nowrap; }

        /* Header Document */
        .doc-header {
            width: 100%;
            border-bottom: 2px solid #1F3D57;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .doc-header table {
            width: 100%;
            border-collapse: collapse;
        }
        .brand-title {
            font-size: 13pt;
            font-weight: bold;
            color: #1F3D57;
            letter-spacing: 0.5px;
            margin: 0;
        }
        .doc-title {
            font-size: 10.5pt;
            font-weight: bold;
            color: #1F3D57;
            margin-top: 2px;
            margin-bottom: 0;
        }
        .doc-meta {
            font-size: 7.5pt;
            color: #5A6B7C;
            margin-top: 2px;
        }

        /* Stempel Status Penetapan */
        .stamp-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 8pt;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .stamp-final {
            border: 1.5px solid #1E4620;
            color: #1E4620;
            background-color: #E2ECE5;
        }
        .stamp-draft {
            border: 1.5px dashed #7A5300;
            color: #7A5300;
            background-color: #FEF3D6;
        }

        /* Main Data Table */
        table.kpi-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 7pt;
        }
        table.kpi-table thead {
            display: table-header-group;
        }
        table.kpi-table tr {
            page-break-inside: avoid;
        }
        table.kpi-table th {
            background-color: #1F3D57;
            color: #FFFFFF;
            font-weight: bold;
            padding: 5px 4px;
            border: 1px solid #14283A;
            text-align: center;
            vertical-align: middle;
        }
        table.kpi-table td {
            padding: 4px 4px;
            border: 1px solid #E8E3D7;
            vertical-align: middle;
        }
        table.kpi-table tr:nth-child(even) td {
            background-color: #FCFBF8;
        }
        table.kpi-table td.score-col {
            font-weight: bold;
            text-align: right;
            font-size: 7.5pt;
            color: #1F3D57;
        }

        /* Duties Box */
        .duties-box {
            border: 1px solid #E8E3D7;
            background-color: #FCFBF8;
            border-radius: 4px;
            padding: 6px 10px;
            margin-bottom: 12px;
            page-break-inside: avoid;
        }
        .duties-box h4 {
            margin: 0 0 4px 0;
            font-size: 7.5pt;
            color: #1F3D57;
            text-transform: uppercase;
        }
        .duties-box ol, .duties-box ul {
            margin: 0;
            padding-left: 14px;
            font-size: 6.8pt;
            color: #2C5070;
            line-height: 1.3;
        }

        /* Signatures Block */
        .signature-block {
            width: 100%;
            margin-top: 14px;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .signature-block td {
            vertical-align: top;
            width: 50%;
            font-size: 7.5pt;
        }
        .sig-space {
            height: 48px;
        }
        .sig-name {
            font-weight: bold;
            text-decoration: underline;
            color: #1F3D57;
        }
        .sig-title {
            color: #5A6B7C;
            font-size: 7pt;
        }

        /* Footer page note */
        .footer-note {
            position: fixed;
            bottom: -5mm;
            left: 0;
            right: 0;
            font-size: 6.5pt;
            color: #5A6B7C;
            border-top: 1px solid #E8E3D7;
            padding-top: 3px;
        }
        .footer-note table {
            width: 100%;
        }

        /* Print specific overrides */
        @media print {
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    {{-- Watermark Latar (SIMULASI / DRAF) --}}
    @include('pdf.partials.watermark')

    <!-- Header Standar Dokumen KPI -->
    <div class="doc-header">
        <table>
            <tr>
                @if(!empty($pdfClinic['logo_path']) && file_exists($pdfClinic['logo_path']))
                    <td style="width: 48px; vertical-align: middle; padding-right: 8px;">
                        <img src="{{ $pdfClinic['logo_path'] }}" alt="Logo" style="max-height: 44px; max-width: 44px;" />
                    </td>
                @endif
                <td style="vertical-align: middle;">
                    <div class="brand-title">{{ strtoupper($brandName ?? ($pdfClinic['name'] ?? "D'AESTHETIC CLINIC BY DR. ENY")) }}</div>
                    <div class="doc-title">{{ $documentTitle ?? 'KEY PERFORMANCE INDICATORS' }}</div>
                    <div class="doc-meta">
                        {{ $subtitle ?? 'Lembar Penilaian Kinerja Triwulan' }} •
                        Tahun: <strong>{{ $period->year ?? now()->year }}</strong> •
                        Triwulan: <strong>TW {{ $quarter ?? 1 }}</strong>
                        @if(!empty($extraMeta))
                            • {{ $extraMeta }}
                        @endif
                    </div>
                </td>
                <td style="width: 200px; text-align: right; vertical-align: middle;">
                    @if(!empty($isLocked) && $isLocked)
                        <div class="stamp-badge stamp-final">
                            &check; DITETAPKAN RESMI
                            @if(!empty($period->locked_at))
                                <br><span style="font-size: 6.5pt; font-weight: normal;">{{ \Carbon\Carbon::parse($period->locked_at)->translatedFormat('d M Y') }}</span>
                            @endif
                        </div>
                    @else
                        <div class="stamp-badge stamp-draft">
                            &bull; SIMULASI SEMENTARA
                            <br><span style="font-size: 6.5pt; font-weight: normal;">Draf Dinilai: TW {{ $quarter ?? 1 }}</span>
                        </div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <!-- Content Section -->
    <div class="doc-content">
        @yield('document_content')
    </div>

    <!-- Tanda Tangan Resmi -->
    @include('pages.kpi.print.partials.signatures')

    <!-- Footer Dokumen -->
    <div class="footer-note">
        <table>
            <tr>
                <td class="text-left" style="width: 65%;">
                    <strong>{{ $brandName ?? ($pdfClinic['name'] ?? "D'Aesthetic Clinic by dr. Eny") }}</strong>
                    @if(!empty($pdfClinic['address']))
                        • {{ $pdfClinic['address'] }}
                    @endif
                    @if(!empty($pdfClinic['phone']))
                        • Telp: {{ $pdfClinic['phone'] }}
                    @endif
                    @if(!empty($pdfClinic['email']))
                        • Email: {{ $pdfClinic['email'] }}
                    @endif
                </td>
                <td class="text-right" style="width: 35%;">
                    Waktu Cetak: {{ \Carbon\Carbon::now()->translatedFormat('d F Y H:i') }} WIB
                </td>
            </tr>
        </table>
    </div>

    @if(request()->query('format') === 'html')
        <div class="no-print" style="position: fixed; top: 12px; right: 14px; background: #1F3D57; color: #FFFFFF; padding: 7px 15px; border-radius: 4px; border: 1px solid #14283A; cursor: pointer; font-size: 11px; font-weight: bold; z-index: 9999; box-shadow: 0 2px 5px rgba(0,0,0,0.2);" onclick="window.print()">
            Cetak Dokumen (Ctrl + P)
        </div>
    @endif
</body>
</html>
