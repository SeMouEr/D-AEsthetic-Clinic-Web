@extends('pages.kpi.print.layout')

@section('document_content')
<!-- Ringkasan Status Omzet & Pool Bonus Tim -->
<div style="margin-bottom: 8px; font-size: 7.2pt; background: #FCFBF8; border: 1px solid #E8E3D7; border-radius: 4px; padding: 6px 10px;">
    <table style="width: 100%;">
        <tr>
            <td style="width: 25%;">
                <span class="text-muted">Target Omzet TW:</span><br>
                <strong style="font-size: 8.5pt; color: #1F3D57;">Rp {{ number_format($revenueTargetQ * 1000000, 0, ',', '.') }}</strong>
            </td>
            <td style="width: 25%;">
                <span class="text-muted">Realisasi Omzet TW:</span><br>
                <strong style="font-size: 8.5pt; color: #1E4620;">Rp {{ number_format($revenueRealizationQ * 1000000, 0, ',', '.') }}</strong>
            </td>
            <td style="width: 25%;">
                <span class="text-muted">Status Pencairan Bonus:</span><br>
                <strong style="font-size: 8.5pt;" class="{{ $calculation->bonusStatus === 'Cair penuh' ? 'text-success' : ($calculation->bonusStatus === 'Cair sebagian' ? 'text-warning' : 'text-danger') }}">
                    {{ $calculation->bonusStatus }}
                </strong>
            </td>
            <td style="width: 25%; text-align: right;">
                <span class="text-muted">Nilai Pool Bonus Tim:</span><br>
                <strong style="font-size: 10pt; color: #1F3D57;">Rp {{ number_format($calculation->poolBonusIdr, 0, ',', '.') }}</strong>
            </td>
        </tr>
    </table>
</div>

<!-- Tabel Alokasi Per Karyawan (Owner Tidak Masuk) -->
<table class="kpi-table">
    <thead>
        <tr>
            <th style="width: 22px;">No</th>
            <th style="width: 130px;">Jabatan</th>
            <th style="width: 110px;">Nama Karyawan</th>
            <th style="width: 32px;">Unit</th>
            <th style="width: 38px;">Skor</th>
            <th style="width: 65px;">Predikat</th>
            <th style="width: 38px;">Faktor</th>
            <th style="width: 68px;">Plafon (Rp)</th>
            <th style="width: 68px; background-color: #1E4620; border-color: #14283A;">Tunjangan</th>
            <th style="width: 35px;">Poin</th>
            <th style="width: 42px;">Poin Tert.</th>
            <th style="width: 72px; background-color: #2C5070; border-color: #14283A;">Bagian Bonus</th>
            <th style="width: 80px; background-color: #14283A; border-color: #14283A;">Total Reward</th>
        </tr>
    </thead>
    <tbody>
        @php
            $sumAllowance = 0;
            $sumBonus = 0;
            $sumTotalReward = 0;
        @endphp
        @forelse($calculation->employeeRewards as $idx => $emp)
            @php
                $sumAllowance += $emp->allowanceIdr;
                $sumBonus += $emp->bonusShareIdr;
                $sumTotalReward += $emp->totalRewardIdr;
            @endphp
            <tr>
                <td class="text-center font-bold">{{ $idx + 1 }}</td>
                <td class="font-semibold">{{ $emp->positionTitle }}</td>
                <td class="font-bold">{{ $emp->name }}</td>
                <td class="text-center font-semibold text-muted">{{ $emp->unitCode }}</td>
                <td class="text-right font-semibold">{{ number_format($emp->score, 2, ',', '.') }}</td>
                <td class="text-center font-bold {{ $emp->predicate === 'Sangat Baik' ? 'text-success' : ($emp->predicate === 'Baik' ? 'text-primary' : ($emp->predicate === 'Cukup' ? 'text-warning' : 'text-danger')) }}">
                    {{ $emp->predicate }}
                </td>
                <td class="text-center font-bold">{{ number_format($emp->predicateFactor * 100, 0) }}%</td>
                <td class="text-right" style="font-size: 6.8pt;">{{ number_format($emp->allowanceCapIdr, 0, ',', '.') }}</td>
                <td class="text-right font-bold text-success" style="font-size: 7.2pt; background-color: #E2ECE5;">
                    {{ number_format($emp->allowanceIdr, 0, ',', '.') }}
                </td>
                <td class="text-center">{{ number_format($emp->baseBonusPoints, 1) }}</td>
                <td class="text-center font-bold">{{ number_format($emp->weightedBonusPoints, 2) }}</td>
                <td class="text-right font-bold text-primary" style="font-size: 7.2pt; background-color: #F4F0E8;">
                    {{ number_format($emp->bonusShareIdr, 0, ',', '.') }}
                </td>
                <td class="text-right font-bold" style="font-size: 7.8pt; color: #1F3D57; background-color: #FCFBF8;">
                    {{ number_format($emp->totalRewardIdr, 0, ',', '.') }}
                </td>
            </tr>
            @if(!empty($emp->overrideNote))
                <tr style="background-color: #FCE8E8;">
                    <td></td>
                    <td colspan="12" style="font-size: 6.5pt; color: #8A2424; padding: 2px 6px;">
                        <strong>Catatan Override Owner:</strong> {{ $emp->overrideNote }}
                    </td>
                </tr>
            @endif
        @empty
            <tr>
                <td colspan="13" class="text-center" style="padding: 10px;">Tidak ada data karyawan pada tabel reward.</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr style="background-color: #F8F6F0; font-weight: bold; border-top: 2px solid #1F3D57;">
            <td colspan="8" class="text-right font-bold" style="padding: 5px; color: #1F3D57;">TOTAL ALOKASI REWARD TIM:</td>
            <td class="text-right font-bold text-success" style="font-size: 7.8pt;">
                Rp {{ number_format($sumAllowance, 0, ',', '.') }}
            </td>
            <td colspan="2" class="text-center font-bold" style="font-size: 7pt; color: #1F3D57;">
                {{ number_format($calculation->totalWeightedPoints, 2) }} Poin
            </td>
            <td class="text-right font-bold text-primary" style="font-size: 7.8pt;">
                Rp {{ number_format($sumBonus, 0, ',', '.') }}
            </td>
            <td class="text-right font-bold" style="font-size: 8.5pt; color: #1F3D57;">
                Rp {{ number_format($sumTotalReward, 0, ',', '.') }}
            </td>
        </tr>
        <tr>
            <td colspan="13" class="text-right text-muted" style="font-size: 6.5pt; padding: 3px 6px; background-color: #FFFFFF;">
                * Zero-leak reconciliation: Total bagian bonus terbagi (Rp {{ number_format($sumBonus, 0, ',', '.') }}) = Pool Bonus (Rp {{ number_format($calculation->poolBonusIdr, 0, ',', '.') }}). Persentase reward terhadap omzet TW: <strong>{{ number_format($totalRewardPercentageOfRevenue ?? 0, 2) }}%</strong>.
            </td>
        </tr>
    </tfoot>
</table>

<!-- 7 Ketentuan Resmi Sesuai Dokumen Rencana Bagian 2.3 -->
<div class="duties-box" style="page-break-inside: avoid; font-size: 6.5pt; margin-top: 6px;">
    <h4 style="font-size: 7pt; margin-bottom: 2px; color: #1F3D57;">Ketentuan Resmi Pembayaran Reward & Tunjangan Kinerja:</h4>
    <ol style="font-size: 6.5pt; line-height: 1.25; color: #2C5070;">
        <li>Penilaian dan pembayaran reward dilakukan per triwulan setelah laporan KPI triwulan bersangkutan ditetapkan dan ditandatangani oleh Owner Klinik (dr. Ummi Hani).</li>
        <li>Tunjangan kinerja tetap dibayarkan sesuai predikat masing-masing staf, meskipun target omzet klinik belum tercapai.</li>
        <li>Bonus tim hanya cair apabila target pendapatan triwulan tercapai dan seluruh 6 unit kerja mencapai skor minimal (&ge; 1.00). Status: <em>Cair Penuh</em>, <em>Cair Sebagian</em>, atau <em>Tidak Cair</em>.</li>
        <li>Karyawan dengan predikat akhir "Kurang" tidak berhak memperoleh tunjangan kinerja maupun bagian bonus tim.</li>
        <li>Staf Perawat atau Bidan yang mengalami KTD pada tindakan infus medis di triwulan dinilai otomatis memperoleh faktor 0.</li>
        <li>Staf atau unit dengan pelanggaran SOP berat atau KTD serius dapat dibatalkan hak bonus timnya setelah ditinjau langsung oleh Owner (override manual).</li>
        <li>Besaran plafon, poin bonus, persentase bonus, dan faktor predikat ditetapkan secara resmi oleh Owner Klinik.</li>
    </ol>
</div>
@endsection
