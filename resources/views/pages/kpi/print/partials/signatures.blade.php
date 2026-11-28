<table class="signature-block">
    <tr>
        <td class="text-center" style="width: 50%;">
            <div style="margin-bottom: 2px;">Disepakati Oleh,</div>
            <div class="sig-title font-semibold" style="margin-bottom: 4px;">
                {{ $signLeftTitle ?? 'Kepala / Koordinator Unit' }}
            </div>
            <div class="sig-space"></div>
            <div class="sig-name">{{ $signLeftName ?? '( ................................................. )' }}</div>
            @if(!empty($signLeftSubtitle))
                <div class="sig-title">{{ $signLeftSubtitle }}</div>
            @endif
        </td>
        <td class="text-center" style="width: 50%;">
            <div style="margin-bottom: 2px;">
                {{ $city ?? 'Batam' }}, {{ $signDate ?? \Carbon\Carbon::now()->translatedFormat('d F Y') }}
            </div>
            <div style="margin-bottom: 2px;">Ditetapkan Oleh,</div>
            <div class="sig-title font-semibold" style="margin-bottom: 4px;">
                {{ $signRightTitle ?? 'Dokter Penanggung Jawab Klinik' }}
            </div>
            <div class="sig-space"></div>
            <div class="sig-name">{{ $signRightName ?? 'dr. Ummi Hani' }}</div>
            <div class="sig-title">{{ $signRightSubtitle ?? "D'Aesthetic Clinic by dr. Eny" }}</div>
        </td>
    </tr>
</table>
