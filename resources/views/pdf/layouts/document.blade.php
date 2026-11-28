<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $title ?? ($documentTitle ?? "Dokumen Resmi — D'Aesthetic Clinic") }}</title>
    <style>
        /* Standar Page & Reset */
        @page {
            margin: 18mm 14mm 18mm 14mm;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 8.5pt;
            color: #1F3D57;
            background-color: #FFFFFF;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }

        /* Tipografi & Pembatas */
        h1, h2, h3, h4, h5 {
            color: #1F3D57;
            margin-top: 0;
            margin-bottom: 4px;
        }

        .font-bold { font-weight: bold; }
        .font-normal { font-weight: normal; }
        .font-mono { font-family: 'DejaVu Sans Mono', monospace; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .text-muted { color: #5A6B7C; }
        .text-primary { color: #1F3D57; }
        .text-accent { color: #F7AD8E; }

        /* Tabel Standar Cetak */
        table.pdf-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            margin-bottom: 12px;
        }

        table.pdf-table thead {
            display: table-header-group;
        }

        table.pdf-table tfoot {
            display: table-footer-group;
        }

        table.pdf-table tr {
            page-break-inside: avoid;
        }

        table.pdf-table th {
            background-color: #F8F6F0;
            color: #1F3D57;
            font-size: 8pt;
            font-weight: bold;
            border: 1px solid #D9D3C7;
            padding: 5px 6px;
            text-align: left;
        }

        table.pdf-table td {
            border: 1px solid #E8E3D7;
            padding: 4.5px 6px;
            font-size: 8pt;
            vertical-align: middle;
        }

        table.pdf-table tbody tr:nth-child(even) {
            background-color: #FCFBF8;
        }

        /* Header Dokumen */
        .pdf-header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }

        .pdf-header-logo-cell {
            width: 54px;
            vertical-align: middle;
        }

        .pdf-header-logo {
            max-height: 48px;
            max-width: 48px;
        }

        .pdf-header-info-cell {
            vertical-align: middle;
            padding-left: 6px;
        }

        .pdf-header-clinic-name {
            font-size: 8pt;
            font-weight: bold;
            color: #2C5070;
            letter-spacing: 0.5px;
        }

        .pdf-header-doc-title {
            font-size: 13pt;
            font-weight: bold;
            color: #1F3D57;
            letter-spacing: 0.5px;
        }

        .pdf-header-doc-subtitle {
            font-size: 8pt;
            color: #5A6B7C;
        }

        .pdf-header-meta-cell {
            width: 170px;
            text-align: right;
            vertical-align: middle;
            font-size: 7.5pt;
        }

        .pdf-header-meta-item {
            margin-bottom: 2px;
        }

        .meta-label {
            color: #5A6B7C;
        }

        .meta-value {
            font-weight: bold;
            color: #1F3D57;
        }

        .pdf-header-badge {
            display: inline-block;
            background-color: #E8E3D7;
            color: #1F3D57;
            font-size: 7pt;
            font-weight: bold;
            padding: 2px 6px;
            border-radius: 3px;
            margin-top: 3px;
        }

        .pdf-header-badge.badge-success {
            background-color: #E2ECE5;
            color: #1E4620;
        }

        .pdf-header-badge.badge-warning {
            background-color: #FEF3D6;
            color: #7A5300;
        }

        .pdf-header-divider {
            height: 1.5px;
            background-color: #1F3D57;
            margin-bottom: 10px;
        }

        /* Footer Dokumen */
        .pdf-footer-container {
            position: fixed;
            bottom: -10mm;
            left: 0;
            right: 0;
            height: 12mm;
        }

        .pdf-footer-divider {
            height: 1px;
            background-color: #E8E3D7;
            margin-bottom: 4px;
        }

        .pdf-footer-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7pt;
            color: #5A6B7C;
        }

        .pdf-footer-contacts {
            text-align: left;
            vertical-align: top;
            width: 70%;
        }

        .pdf-footer-clinic-line strong {
            color: #1F3D57;
        }

        .pdf-footer-meta {
            text-align: right;
            vertical-align: top;
            width: 30%;
        }

        /* Watermark */
        .pdf-watermark-wrapper {
            position: fixed;
            top: 40%;
            left: 5%;
            right: 5%;
            text-align: center;
            opacity: 0.08;
            transform: rotate(-30deg);
            z-index: -1000;
        }

        .pdf-watermark-text {
            font-size: 58pt;
            font-weight: bold;
            color: #1F3D57;
            letter-spacing: 10px;
        }

        /* Blok Tanda Tangan */
        .pdf-signature-container {
            page-break-inside: avoid;
            margin-top: 18px;
            width: 100%;
        }

        .pdf-signature-table {
            width: 100%;
            border-collapse: collapse;
        }

        .pdf-signature-col {
            width: 45%;
            text-align: center;
            vertical-align: top;
        }

        .pdf-signature-gap {
            width: 10%;
        }

        .pdf-signature-date {
            font-size: 8pt;
            color: #5A6B7C;
            margin-bottom: 2px;
        }

        .pdf-signature-role {
            font-size: 8pt;
            font-weight: bold;
            color: #1F3D57;
            margin-bottom: 6px;
        }

        .pdf-signature-space {
            height: 52px;
            position: relative;
        }

        .pdf-signature-stamp {
            position: absolute;
            top: 6px;
            left: 50%;
            transform: translateX(-50%);
            border: 1.5px solid #2C5070;
            color: #2C5070;
            font-size: 7pt;
            font-weight: bold;
            padding: 3px 8px;
            border-radius: 4px;
            letter-spacing: 0.5px;
            opacity: 0.75;
        }

        .pdf-signature-name {
            font-size: 8.5pt;
            font-weight: bold;
            color: #1F3D57;
            border-top: 1px dotted #D9D3C7;
            padding-top: 4px;
            display: inline-block;
            min-width: 180px;
        }

        .pdf-signature-sub {
            font-size: 7.5pt;
            color: #5A6B7C;
            margin-top: 1px;
        }

        @yield('pdf-custom-styles')
    </style>
</head>
<body>
    {{-- Watermark Latar --}}
    @include('pdf.partials.watermark')

    {{-- Header Dokumen --}}
    @include('pdf.partials.header')

    {{-- Konten Utama --}}
    <main class="pdf-document-content">
        @yield('content')
    </main>

    {{-- Footer Dokumen --}}
    @include('pdf.partials.footer')
</body>
</html>
