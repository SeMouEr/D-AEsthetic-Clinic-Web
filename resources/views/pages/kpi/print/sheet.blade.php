@extends('pages.kpi.print.layout')

@section('document_content')
<!-- Tabel Indikator KPI Lembar Unit / Individu -->
<table class="kpi-table">
    <thead>
        <tr>
            <th rowspan="2" style="width: 20px;">No</th>
            <th rowspan="2" style="width: 140px;">Indikator Kinerja</th>
            <th rowspan="2" style="width: 45px;">Mendukung KPI</th>
            <th rowspan="2" style="width: 45px;">Sumber</th>
            <th rowspan="2" style="width: 35px;">Satuan</th>
            <th rowspan="2" style="width: 45px;">Sifat</th>
            <th colspan="4" style="width: 130px;">Target Triwulanan</th>
            <th rowspan="2" style="width: 32px;">Arah</th>
            <th rowspan="2" style="width: 35px;">Bobot</th>
            <th rowspan="2" style="width: 130px;">Penjelasan & Tolok Ukur</th>
            <th colspan="4" style="width: 145px; background-color: #2C5070; border-color: #1F3D57;">Evaluasi Triwulan {{ $quarter }}</th>
        </tr>
        <tr>
            <!-- Sub target TW 1-4 -->
            <th style="width: 32px; font-size: 6.5pt;">TW I</th>
            <th style="width: 32px; font-size: 6.5pt;">TW II</th>
            <th style="width: 32px; font-size: 6.5pt;">TW III</th>
            <th style="width: 32px; font-size: 6.5pt;">TW IV</th>
            <!-- Sub evaluasi TW dinilai -->
            <th style="width: 35px; background-color: #2C5070; border-color: #1F3D57; font-size: 6.5pt;">Realisasi</th>
            <th style="width: 35px; background-color: #2C5070; border-color: #1F3D57; font-size: 6.5pt;">Capaian</th>
            <th style="width: 35px; background-color: #2C5070; border-color: #1F3D57; font-size: 6.5pt;">Skor</th>
            <th style="width: 40px; background-color: #2C5070; border-color: #1F3D57; font-size: 6.5pt;">Status</th>
        </tr>
    </thead>
    <tbody>
        @php
            $totalBobot = 0;
            $totalSkor = 0;
        @endphp
        @forelse($indicators as $ind)
            @php
                $t1 = $ind->targets->firstWhere('quarter', 1)?->value;
                $t2 = $ind->targets->firstWhere('quarter', 2)?->value;
                $t3 = $ind->targets->firstWhere('quarter', 3)?->value;
                $t4 = $ind->targets->firstWhere('quarter', 4)?->value;

                $targetQ = $ind->targets->firstWhere('quarter', $quarter)?->value;
                $indReals = $realizations->get($ind->id, collect());
                $realQObj = $indReals->firstWhere('quarter', $quarter);
                $realQ = $realQObj?->value;
                $statusReal = $realQObj?->status?->value ?? 'belum_isi';

                $evalItem = collect($sheetScore?->indicators ?? [])->firstWhere('number', $ind->number);
                $ach = $evalItem ? $evalItem->achievement : null;
                $score = $evalItem ? $evalItem->score : 0;
                $directionSymbol = ($ind->direction->value === 'higher') ? '&ge;' : '&le;';

                $totalBobot += (float) $ind->weight;
                $totalSkor += (float) $score;
            @endphp
            <tr>
                <td class="text-center font-bold">{{ $ind->number }}</td>
                <td class="font-semibold">{{ $ind->name }}</td>
                <td class="text-center text-muted" style="font-size: 6.5pt;">
                    {{ is_array($ind->supports_clinic_numbers) ? implode(', ', $ind->supports_clinic_numbers) : ($ind->supports_clinic_numbers ?: '-') }}
                </td>
                <td class="text-center" style="font-size: 6.5pt;">{{ $ind->source }}</td>
                <td class="text-center" style="font-size: 6.5pt;">{{ $ind->uom }}</td>
                <td class="text-center" style="font-size: 6.5pt;">{{ $ind->nature?->label() ?? 'Per Periode' }}</td>
                
                <!-- Target TW 1-4 -->
                <td class="text-right" style="font-size: 6.5pt;">{{ $t1 !== null ? \App\Support\KpiFormatHelper::formatIndicatorValue($t1, $ind->uom) : '-' }}</td>
                <td class="text-right" style="font-size: 6.5pt;">{{ $t2 !== null ? \App\Support\KpiFormatHelper::formatIndicatorValue($t2, $ind->uom) : '-' }}</td>
                <td class="text-right" style="font-size: 6.5pt;">{{ $t3 !== null ? \App\Support\KpiFormatHelper::formatIndicatorValue($t3, $ind->uom) : '-' }}</td>
                <td class="text-right" style="font-size: 6.5pt;">{{ $t4 !== null ? \App\Support\KpiFormatHelper::formatIndicatorValue($t4, $ind->uom) : '-' }}</td>

                <td class="text-center font-bold" style="font-size: 7.5pt;">{!! $directionSymbol !!}</td>
                <td class="text-center font-bold">{{ number_format($ind->weight * 100, 0) }}%</td>
                <td style="font-size: 6.5pt; color: #5A6B7C;">{{ $ind->explanation ?: '-' }}</td>

                <!-- Evaluasi TW Dinilai -->
                <td class="text-right font-semibold" style="font-size: 6.8pt; background-color: #F4F0E8;">
                    {{ $realQ !== null ? \App\Support\KpiFormatHelper::formatIndicatorValue($realQ, $ind->uom) : '-' }}
                </td>
                <td class="text-right" style="font-size: 6.8pt; background-color: #F4F0E8;">
                    {{ $ach !== null ? number_format($ach, 1, ',', '.') . '%' : '-' }}
                </td>
                <td class="score-col" style="background-color: #F4F0E8;">
                    {{ number_format($score, 3, ',', '.') }}
                </td>
                <td class="text-center" style="font-size: 6.5pt; background-color: #F4F0E8;">
                    @if($statusReal === 'terverifikasi')
                        <span class="text-success font-bold">&check; Valid</span>
                    @elseif($statusReal === 'diajukan')
                        <span class="text-warning font-semibold">&bull; Diajukan</span>
                    @elseif($statusReal === 'ditolak')
                        <span class="text-danger font-bold">&times; Ditolak</span>
                    @else
                        <span class="text-muted">Draft</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="17" class="text-center" style="padding: 12px;">Tidak ada indikator kinerja terdaftar untuk lembar ini.</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr style="background-color: #F8F6F0; font-weight: bold; border-top: 2px solid #1F3D57;">
            <td colspan="11" class="text-right font-bold" style="padding: 5px; color: #1F3D57;">TOTAL BOBOT & SKOR AKHIR LEMBAR:</td>
            <td class="text-center font-bold" style="font-size: 7.5pt; color: #1F3D57;">{{ number_format($totalBobot * 100, 0) }}%</td>
            <td></td>
            <td colspan="2" class="text-right font-bold" style="font-size: 7.5pt;">
                Predikat Mutu:
                <span class="{{ ($sheetScore?->predicate ?? '') === 'Sangat Baik' ? 'text-success' : (($sheetScore?->predicate ?? '') === 'Baik' ? 'text-primary' : (($sheetScore?->predicate ?? '') === 'Cukup' ? 'text-warning' : 'text-danger')) }}">
                    {{ $sheetScore?->predicate ?? 'Kurang' }}
                </span>
            </td>
            <td class="text-right font-bold score-col" style="font-size: 8.5pt; color: #1F3D57;">
                {{ number_format($sheetScore?->finalScore ?? $totalSkor, 3, ',', '.') }}
            </td>
            <td></td>
        </tr>
    </tfoot>
</table>

<!-- Tugas & Tanggung Jawab Unit Sesuai Format Excel -->
@if(!empty($duties) && is_array($duties))
    <div class="duties-box">
        <h4>Tugas & Tanggung Jawab Utama {{ $unit?->name ?? 'Unit Kerja' }}:</h4>
        <ol>
            @foreach($duties as $duty)
                <li>{{ $duty }}</li>
            @endforeach
        </ol>
    </div>
@endif
@endsection
