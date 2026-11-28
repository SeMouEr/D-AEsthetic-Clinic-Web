@extends('pages.kpi.print.layout')

@section('document_content')
<!-- Informasi Staf & Posisi Jabatan -->
<div style="background-color: #FCFBF8; border: 1px solid #E8E3D7; border-radius: 4px; padding: 10px 14px; margin-bottom: 14px;">
    <table style="width: 100%; font-size: 8pt;">
        <tr>
            <td style="width: 50%;">
                <table style="width: 100%;">
                    <tr>
                        <td style="width: 110px; color: #5A6B7C;">Nama Karyawan:</td>
                        <td class="font-bold" style="font-size: 9pt; color: #1F3D57;">{{ $employee->name }}</td>
                    </tr>
                    <tr>
                        <td style="color: #5A6B7C;">Jabatan / Posisi:</td>
                        <td class="font-semibold" style="color: #1F3D57;">{{ $myReward->positionTitle ?? ($employee->kpiProfile?->position ?? 'Staf') }}</td>
                    </tr>
                    <tr>
                        <td style="color: #5A6B7C;">Unit Kerja:</td>
                        <td class="font-semibold" style="color: #2C5070;">{{ $employee->kpiProfile?->unit?->name ?? 'Klinik' }} ({{ $employee->kpiProfile?->unit?->code ?? '-' }})</td>
                    </tr>
                </table>
            </td>
            <td style="width: 50%; vertical-align: top;">
                <table style="width: 100%;">
                    <tr>
                        <td style="width: 130px; color: #5A6B7C;">Periode Penilaian:</td>
                        <td class="font-semibold" style="color: #1F3D57;">Tahun {{ $period->year }} — Triwulan {{ $quarter }}</td>
                    </tr>
                    <tr>
                        <td style="color: #5A6B7C;">Kualifikasi:</td>
                        <td class="font-semibold" style="color: #2C5070;">{{ $employee->kpiProfile?->qualification?->label() ?? 'Umum' }}</td>
                    </tr>
                    <tr>
                        <td style="color: #5A6B7C;">Status Hak Reward:</td>
                        <td>
                            @if(!empty($isLocked) && $isLocked)
                                <span class="text-success font-bold">&check; DITETAPKAN RESMI</span>
                            @else
                                <span class="text-warning font-bold">&bull; SIMULASI SEMENTARA</span>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</div>

<!-- Rincian Hak Reward Karyawan -->
<table class="kpi-table" style="margin-bottom: 14px;">
    <thead>
        <tr>
            <th style="width: 40px;">No</th>
            <th style="width: 250px;">Komponen Hak Kinerja Triwulan</th>
            <th style="width: 140px;">Dasar / Acuan Perhitungan</th>
            <th style="width: 120px;">Faktor / Poin Evaluasi</th>
            <th style="width: 150px; background-color: #2C5070; border-color: #14283A;">Nominal Hak Diterima</th>
        </tr>
    </thead>
    <tbody>
        <!-- 1. Tunjangan Kinerja -->
        <tr>
            <td class="text-center font-bold">1</td>
            <td>
                <strong style="color: #1F3D57; font-size: 8pt;">Tunjangan Kinerja Individu</strong><br>
                <span class="text-muted" style="font-size: 6.8pt;">Dibayarkan sesuai predikat capaian kinerja lembar staf (pasti cair walau target klinik belum tercapai).</span>
            </td>
            <td>
                Plafon Jabatan: <br>
                <strong style="color: #1F3D57;">Rp {{ number_format($myReward->allowanceCapIdr, 0, ',', '.') }}</strong>
            </td>
            <td>
                Predikat: <strong class="{{ $myReward->predicate === 'Sangat Baik' ? 'text-success' : ($myReward->predicate === 'Baik' ? 'text-primary' : ($myReward->predicate === 'Cukup' ? 'text-warning' : 'text-danger')) }}">{{ $myReward->predicate }}</strong><br>
                Faktor: <strong>{{ number_format($myReward->predicateFactor * 100, 0) }}%</strong> ({{ $myReward->predicateFactor }})
            </td>
            <td class="text-right font-bold text-success" style="font-size: 9pt; background-color: #E2ECE5;">
                Rp {{ number_format($myReward->allowanceIdr, 0, ',', '.') }}
            </td>
        </tr>

        <!-- 2. Bagian Bonus Tim -->
        <tr>
            <td class="text-center font-bold">2</td>
            <td>
                <strong style="color: #1F3D57; font-size: 8pt;">Bagian Bonus Tim Klinik</strong><br>
                <span class="text-muted" style="font-size: 6.8pt;">Dibagikan proporsional dari pool bonus klinik apabila target pendapatan dan seluruh unit memenuhi syarat minimal.</span>
            </td>
            <td>
                Status Bonus: <strong style="color: #1F3D57;">{{ $calculation->bonusStatus }}</strong><br>
                Pool: Rp {{ number_format($calculation->poolBonusIdr, 0, ',', '.') }}
            </td>
            <td>
                Poin Dasar: {{ number_format($myReward->baseBonusPoints, 1) }}<br>
                Poin Tertimbang: <strong>{{ number_format($myReward->weightedBonusPoints, 2) }} Poin</strong>
            </td>
            <td class="text-right font-bold text-primary" style="font-size: 9pt; background-color: #F4F0E8;">
                Rp {{ number_format($myReward->bonusShareIdr, 0, ',', '.') }}
            </td>
        </tr>
    </tbody>
    <tfoot>
        <tr style="background-color: #F8F6F0; font-weight: bold; border-top: 2px solid #1F3D57;">
            <td colspan="4" class="text-right font-bold" style="padding: 8px; font-size: 8.5pt; color: #1F3D57;">
                TOTAL REWARD & TUNJANGAN DITERIMA (TW {{ $quarter }}):
            </td>
            <td class="text-right font-bold score-col" style="font-size: 11pt; color: #1F3D57; background-color: #F4F0E8; padding: 8px;">
                Rp {{ number_format($myReward->totalRewardIdr, 0, ',', '.') }}
            </td>
        </tr>
    </tfoot>
</table>

@if(!empty($myReward->overrideNote))
    <div style="background-color: #FCE8E8; border: 1px solid #E8E3D7; border-radius: 4px; padding: 6px 10px; margin-bottom: 12px; font-size: 7.5pt; color: #8A2424;">
        <strong>Catatan Khusus Penetapan Owner:</strong> {{ $myReward->overrideNote }}
    </div>
@endif

<!-- 5 Klausul Transparansi Staf -->
<div class="duties-box" style="page-break-inside: avoid; font-size: 6.5pt;">
    <h4 style="font-size: 7pt; margin-bottom: 2px; color: #1F3D57;">Ketentuan Ringkas Pembayaran:</h4>
    <ol style="font-size: 6.5pt; line-height: 1.25; color: #2C5070;">
        <li>Tunjangan kinerja tetap dibayarkan sesuai predikat capaian staf meskipun target omzet klinik belum tercapai.</li>
        <li>Bonus tim hanya cair apabila target pendapatan triwulan tercapai dan seluruh 6 unit kerja mencapai skor minimal (&ge; 1.00).</li>
        <li>Karyawan dengan predikat akhir "Kurang" tidak berhak memperoleh tunjangan kinerja maupun bonus tim.</li>
        <li>Staf Perawat atau Bidan yang mengalami KTD pada tindakan infus medis otomatis memperoleh faktor 0.</li>
        <li>Nominal resmi dibayarkan setelah laporan KPI triwulan ditetapkan dan ditandatangani oleh Owner Klinik.</li>
    </ol>
</div>
@endsection
