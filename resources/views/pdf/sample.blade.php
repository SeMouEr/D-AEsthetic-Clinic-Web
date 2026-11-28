@extends('pdf.layouts.document')

@section('content')
<div class="pdf-content-body">
    <p>Berikut adalah lembar contoh pengujian fondasi dokumen PDF resmi D'Aesthetic Clinic:</p>

    <table class="pdf-table">
        <thead>
            <tr>
                <th style="width: 30px;" class="text-center">No</th>
                <th>Komponen Uji</th>
                <th style="width: 100px;">Karakter / Simbol</th>
                <th style="width: 110px;" class="text-right">Nominal Uji</th>
                <th style="width: 70px;" class="text-center">Capaian</th>
                <th style="width: 90px;" class="text-center">Tanggal</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center font-mono">1</td>
                <td>Simbol Matematika & Logika</td>
                <td class="font-mono">÷ ≤ ≥ → é</td>
                <td class="text-right font-mono">@rupiah(1500000)</td>
                <td class="text-center font-mono">@persen(98.5)</td>
                <td class="text-center">@tanggal('2026-10-18')</td>
            </tr>
            <tr>
                <td class="text-center font-mono">2</td>
                <td>Evaluasi Kinerja Staf & Diskon</td>
                <td class="font-mono">T/R ≤ 120%</td>
                <td class="text-right font-mono">@rupiah(250000)</td>
                <td class="text-center font-mono">@persen(100.0)</td>
                <td class="text-center">@tanggal('2026-10-15')</td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3" class="text-right">TOTAL PENGUJIAN</th>
                <th class="text-right font-mono">@rupiah(1750000)</th>
                <th class="text-center font-mono">@angka(99.25)%</th>
                <th class="text-center">LENGKAP</th>
            </tr>
        </tfoot>
    </table>

    <p class="text-muted" style="font-size: 7.5pt; margin-top: 6px;">
        Catatan: Dokumen ini diterbitkan oleh sistem manajemen klinik dan sah secara elektronik.
    </p>

    {{-- Blok Tanda Tangan --}}
    @include('pdf.partials.signature-block', [
        'signLeftTitle' => 'Petugas Administrasi',
        'signLeftName' => $officerName ?? 'Staff Front Office',
        'signLeftSubtitle' => "D'Aesthetic Clinic",
        'signRightTitle' => 'Dokter Penanggung Jawab Klinik',
        'signRightName' => $doctorName ?? ($pdfClinic['doctor'] ?? 'dr. Ummi Hani'),
        'signRightSubtitle' => $pdfClinic['name'] ?? "D'Aesthetic Clinic by dr. Eny",
        'signRightStamp' => 'TERVERIFIKASI',
    ])
</div>
@endsection
