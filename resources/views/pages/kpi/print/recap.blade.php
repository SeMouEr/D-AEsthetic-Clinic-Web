@extends('pages.kpi.print.layout')

@section('document_content')
<!-- Tabel 1: Rekapitulasi Capaian Seluruh Unit & Klinik -->
<div style="margin-bottom: 4px; font-weight: bold; font-size: 8pt; color: #1F3D57; text-transform: uppercase;">
    1. Tabel Rekapitulasi Capaian Kinerja Triwulan {{ $quarter }} (Persis Rumus Rekap Excel)
</div>
<table class="kpi-table" style="margin-bottom: 14px;">
    <thead>
        <tr>
            <th style="width: 30px;">No</th>
            <th style="width: 80px;">Kode Lembar</th>
            <th style="width: 220px;">Unit Kerja / Entitas Penilaian</th>
            <th style="width: 140px;">Penanggung Jawab / Nama Staf</th>
            <th style="width: 100px;">Kualifikasi</th>
            <th style="width: 80px;">Skor Capaian</th>
            <th style="width: 100px;">Predikat Mutu</th>
            <th style="width: 90px;">Status Evaluasi</th>
        </tr>
    </thead>
    <tbody>
        <!-- 6 Unit Kerja -->
        @foreach($unitRecap as $idx => $u)
            <tr>
                <td class="text-center font-bold">{{ $idx + 1 }}</td>
                <td class="text-center font-bold">{{ $u['code'] }}</td>
                <td class="font-semibold">{{ $u['name'] }}</td>
                <td>{{ $u['head_title'] }}</td>
                <td class="text-center text-muted">-</td>
                <td class="score-col font-bold" style="font-size: 8pt;">{{ number_format($u['score'], 3, ',', '.') }}</td>
                <td class="text-center font-bold {{ $u['predicate'] === 'Sangat Baik' ? 'text-success' : ($u['predicate'] === 'Baik' ? 'text-primary' : ($u['predicate'] === 'Cukup' ? 'text-warning' : 'text-danger')) }}">
                    {{ $u['predicate'] }}
                </td>
                <td class="text-center" style="font-size: 6.5pt;">
                    <span class="text-success font-semibold">&check; Terverifikasi</span>
                </td>
            </tr>
        @endforeach

        <!-- Baris Khusus: Rata-rata 6 Unit Kerja (AVERAGE U1:U6) -->
        <tr style="background-color: #F8F6F0; font-weight: bold; border-top: 2px solid #1F3D57; border-bottom: 2px solid #1F3D57;">
            <td colspan="5" class="text-right font-bold" style="padding: 5px; color: #1F3D57;">
                RATA-RATA SKOR UNIT KERJA (AVERAGE U1 s.d. U6):
            </td>
            <td class="score-col font-bold" style="font-size: 8.5pt; color: #1F3D57; background-color: #F4F0E8;">
                {{ number_format($unitAverageScore ?? 0, 3, ',', '.') }}
            </td>
            <td class="text-center font-bold" style="background-color: #F4F0E8;">
                <span class="{{ ($unitAveragePredicate ?? '') === 'Sangat Baik' ? 'text-success' : (($unitAveragePredicate ?? '') === 'Baik' ? 'text-primary' : 'text-warning') }}">
                    {{ $unitAveragePredicate ?? 'Cukup' }}
                </span>
            </td>
            <td class="text-center text-muted" style="font-size: 6.5pt; background-color: #F4F0E8;">Acuan Bonus Tim</td>
        </tr>

        <!-- Lembar Klinik -->
        <tr style="background-color: #FEF3D6;">
            <td class="text-center font-bold" style="color: #1F3D57;">&bull;</td>
            <td class="text-center font-bold" style="color: #1F3D57;">KLINIK</td>
            <td class="font-bold" style="color: #1F3D57;">Kinerja Klinik Total (Monitoring 28 KPI)</td>
            <td style="color: #1F3D57;">Dokter Penanggung Jawab</td>
            <td class="text-center text-muted">Klinik</td>
            <td class="score-col font-bold" style="font-size: 8pt; color: #1F3D57;">{{ number_format($clinicScore ?? 0, 3, ',', '.') }}</td>
            <td class="text-center font-bold text-primary">{{ $clinicPredicate ?? 'Cukup' }}</td>
            <td class="text-center text-success font-semibold" style="font-size: 6.5pt;">&check; Terverifikasi</td>
        </tr>

        <!-- Individu Beautician -->
        @if(!empty($beauticianRecap) && count($beauticianRecap) > 0)
            @foreach($beauticianRecap as $bIdx => $b)
                <tr>
                    <td class="text-center font-bold">{{ count($unitRecap) + $bIdx + 1 }}</td>
                    <td class="text-center font-bold text-muted">U2-IND</td>
                    <td class="font-semibold">{{ $b['name'] }}</td>
                    <td>{{ $b['position'] }}</td>
                    <td class="text-center" style="font-size: 6.5pt;">
                        <span class="font-semibold {{ $b['qualification'] === 'perawat_bidan' ? 'text-primary' : 'text-muted' }}">
                            {{ $b['qualification'] === 'perawat_bidan' ? 'Perawat/Bidan' : 'Non-Medis' }}
                        </span>
                    </td>
                    <td class="score-col font-bold" style="font-size: 8pt;">{{ number_format($b['score'], 3, ',', '.') }}</td>
                    <td class="text-center font-bold {{ $b['predicate'] === 'Sangat Baik' ? 'text-success' : ($b['predicate'] === 'Baik' ? 'text-primary' : ($b['predicate'] === 'Cukup' ? 'text-warning' : 'text-danger')) }}">
                        {{ $b['predicate'] }}
                    </td>
                    <td class="text-center" style="font-size: 6.5pt;">
                        <span class="text-success font-semibold">&check; Terverifikasi</span>
                    </td>
                </tr>
            @endforeach
        @endif
    </tbody>
</table>

<!-- Tabel 2: Peringkat Capaian Kinerja Triwulan -->
<div style="margin-bottom: 4px; font-weight: bold; font-size: 8pt; color: #1F3D57; text-transform: uppercase; page-break-inside: avoid;">
    2. Tabel Peringkat Kinerja Triwulan (Diurutkan dari Skor Tertinggi)
</div>
<table class="kpi-table" style="page-break-inside: avoid;">
    <thead>
        <tr>
            <th style="width: 40px;">Peringkat</th>
            <th style="width: 220px;">Entitas Penilaian / Nama Staf</th>
            <th style="width: 140px;">Tipe / Jabatan</th>
            <th style="width: 100px;">Skor Akhir</th>
            <th style="width: 120px;">Predikat Mutu</th>
            <th style="width: 200px;">Catatan Kinerja</th>
        </tr>
    </thead>
    <tbody>
        @forelse($rankings as $rank => $item)
            <tr>
                <td class="text-center font-bold" style="font-size: 8pt;">
                    @if($rank === 0)
                        <span style="color: #7A5300; font-size: 9pt;">&#9733; 1</span>
                    @elseif($rank === 1)
                        <span style="color: #5A6B7C; font-size: 9pt;">&#9733; 2</span>
                    @elseif($rank === 2)
                        <span style="color: #2C5070; font-size: 9pt;">&#9733; 3</span>
                    @else
                        {{ $rank + 1 }}
                    @endif
                </td>
                <td class="font-bold">{{ $item['title'] }}</td>
                <td style="font-size: 6.8pt; color: #5A6B7C;">{{ $item['subtitle'] }}</td>
                <td class="score-col font-bold" style="font-size: 8.5pt; color: #1F3D57;">{{ number_format($item['score'], 3, ',', '.') }}</td>
                <td class="text-center font-bold {{ $item['predicate'] === 'Sangat Baik' ? 'text-success' : ($item['predicate'] === 'Baik' ? 'text-primary' : ($item['predicate'] === 'Cukup' ? 'text-warning' : 'text-danger')) }}">
                    {{ $item['predicate'] }}
                </td>
                <td style="font-size: 6.5pt; color: #5A6B7C;">
                    @if($item['score'] >= 1.0)
                        Mencapai target operasional triwulan (&ge; 1.00)
                    @else
                        Perlu peningkatan intensif pada indikator berbobot tinggi
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="text-center" style="padding: 10px;">Tidak ada data peringkat.</td>
            </tr>
        @endforelse
    </tbody>
</table>
@endsection
