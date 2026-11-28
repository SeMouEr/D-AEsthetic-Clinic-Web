@extends('pages.kpi.print.layout')

@section('document_content')
<!-- Ringkasan Capaian Monitoring Klinik -->
<div style="margin-bottom: 8px; font-size: 7.5pt; background: #FCFBF8; border: 1px solid #E8E3D7; border-radius: 4px; padding: 6px 10px;">
    <table style="width: 100%;">
        <tr>
            <td style="width: 25%;">
                <span class="text-muted">Total Indikator Dipantau:</span>
                <strong style="color: #1F3D57;">{{ count($monitoringItems) }} Indikator</strong>
            </td>
            <td style="width: 25%;">
                <span class="text-muted">Indikator Agregasi Unit (Hijau):</span>
                <strong class="text-success">{{ collect($monitoringItems)->where('is_auto_aggregated', true)->count() }} Item</strong>
            </td>
            <td style="width: 25%;">
                <span class="text-muted">Indikator Langsung Owner (Kuning):</span>
                <strong class="text-warning">{{ collect($monitoringItems)->where('is_auto_aggregated', false)->count() }} Item</strong>
            </td>
            <td style="width: 25%; text-align: right;">
                <span class="text-muted">Rata-rata Skor Klinik:</span>
                <strong style="font-size: 9pt; color: #1F3D57;">{{ number_format($clinicAverageScore ?? 0, 3, ',', '.') }}</strong>
                ({{ $clinicPredicate ?? 'Cukup' }})
            </td>
        </tr>
    </table>
</div>

<!-- Tabel 28 Indikator Monitoring Klinik -->
<table class="kpi-table">
    <thead>
        <tr>
            <th rowspan="2" style="width: 20px;">No</th>
            <th rowspan="2" style="width: 170px;">Indikator Kinerja Klinik (Dokter Penanggung Jawab)</th>
            <th rowspan="2" style="width: 70px;">Asal & Tipe Data</th>
            <th rowspan="2" style="width: 40px;">Satuan</th>
            <th rowspan="2" style="width: 50px;">Sifat</th>
            <th colspan="4" style="width: 140px;">Target Triwulanan</th>
            <th rowspan="2" style="width: 35px;">Arah</th>
            <th rowspan="2" style="width: 35px;">Bobot</th>
            <th colspan="4" style="width: 150px; background-color: #2C5070; border-color: #1F3D57;">Capaian Triwulan {{ $quarter }}</th>
        </tr>
        <tr>
            <th style="width: 35px; font-size: 6.5pt;">TW I</th>
            <th style="width: 35px; font-size: 6.5pt;">TW II</th>
            <th style="width: 35px; font-size: 6.5pt;">TW III</th>
            <th style="width: 35px; font-size: 6.5pt;">TW IV</th>
            <th style="width: 38px; background-color: #2C5070; border-color: #1F3D57; font-size: 6.5pt;">Realisasi</th>
            <th style="width: 38px; background-color: #2C5070; border-color: #1F3D57; font-size: 6.5pt;">Capaian</th>
            <th style="width: 38px; background-color: #2C5070; border-color: #1F3D57; font-size: 6.5pt;">Skor</th>
            <th style="width: 36px; background-color: #2C5070; border-color: #1F3D57; font-size: 6.5pt;">Status</th>
        </tr>
    </thead>
    <tbody>
        @php
            $sumBobot = 0;
            $sumSkor = 0;
        @endphp
        @forelse($monitoringItems as $item)
            @php
                $ind = $item['indicator'];
                $t1 = $item['targets'][1] ?? null;
                $t2 = $item['targets'][2] ?? null;
                $t3 = $item['targets'][3] ?? null;
                $t4 = $item['targets'][4] ?? null;

                $realVal = $item['realization'];
                $ach = $item['achievement'];
                $score = $item['score'];
                $isAuto = $item['is_auto_aggregated'];
                $statusStr = $item['status'] ?? 'terverifikasi';

                $sumBobot += (float) $ind->weight;
                $sumSkor += (float) $score;
                $dirSym = ($ind->direction->value === 'higher') ? '&ge;' : '&le;';
            @endphp
            <tr>
                <td class="text-center font-bold">{{ $ind->number }}</td>
                <td class="font-semibold">{{ $ind->name }}</td>
                <td style="font-size: 6.5pt;">
                    @if($isAuto)
                        <span class="text-success font-semibold">&bull; Agregasi Unit</span>
                    @else
                        <span class="text-warning font-semibold">&bull; Input Owner</span>
                    @endif
                </td>
                <td class="text-center" style="font-size: 6.5pt;">{{ $ind->uom }}</td>
                <td class="text-center" style="font-size: 6.5pt;">{{ $ind->nature?->label() ?? 'Per Periode' }}</td>

                <td class="text-right" style="font-size: 6.5pt;">{{ $t1 !== null ? \App\Support\KpiFormatHelper::formatIndicatorValue($t1, $ind->uom) : '-' }}</td>
                <td class="text-right" style="font-size: 6.5pt;">{{ $t2 !== null ? \App\Support\KpiFormatHelper::formatIndicatorValue($t2, $ind->uom) : '-' }}</td>
                <td class="text-right" style="font-size: 6.5pt;">{{ $t3 !== null ? \App\Support\KpiFormatHelper::formatIndicatorValue($t3, $ind->uom) : '-' }}</td>
                <td class="text-right" style="font-size: 6.5pt;">{{ $t4 !== null ? \App\Support\KpiFormatHelper::formatIndicatorValue($t4, $ind->uom) : '-' }}</td>

                <td class="text-center font-bold" style="font-size: 7.5pt;">{!! $dirSym !!}</td>
                <td class="text-center font-bold">{{ number_format($ind->weight * 100, 0) }}%</td>

                <td class="text-right font-semibold" style="font-size: 6.8pt; background-color: #F4F0E8;">
                    {{ $realVal !== null ? \App\Support\KpiFormatHelper::formatIndicatorValue($realVal, $ind->uom) : '-' }}
                </td>
                <td class="text-right" style="font-size: 6.8pt; background-color: #F4F0E8;">
                    {{ $ach !== null ? number_format($ach, 1, ',', '.') . '%' : '-' }}
                </td>
                <td class="score-col" style="background-color: #F4F0E8;">
                    {{ number_format($score, 3, ',', '.') }}
                </td>
                <td class="text-center" style="font-size: 6.5pt; background-color: #F4F0E8;">
                    @if($statusStr === 'terverifikasi')
                        <span class="text-success font-bold">&check; Valid</span>
                    @elseif($statusStr === 'diajukan')
                        <span class="text-warning font-semibold">&bull; Draf</span>
                    @else
                        <span class="text-muted">-</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="16" class="text-center" style="padding: 10px;">Tidak ada data indikator monitoring klinik.</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr style="background-color: #F8F6F0; font-weight: bold; border-top: 2px solid #1F3D57;">
            <td colspan="10" class="text-right font-bold" style="padding: 5px; color: #1F3D57;">TOTAL BOBOT & RATA-RATA SKOR KLINIK:</td>
            <td class="text-center font-bold" style="color: #1F3D57;">{{ number_format($sumBobot * 100, 0) }}%</td>
            <td colspan="2" class="text-right font-bold" style="font-size: 7.5pt;">
                Predikat: <span class="text-primary font-bold">{{ $clinicPredicate ?? 'Cukup' }}</span>
            </td>
            <td class="text-right font-bold score-col" style="font-size: 8.5pt; color: #1F3D57;">
                {{ number_format($clinicAverageScore ?? 0, 3, ',', '.') }}
            </td>
        </tr>
    </tfoot>
</table>
@endsection
