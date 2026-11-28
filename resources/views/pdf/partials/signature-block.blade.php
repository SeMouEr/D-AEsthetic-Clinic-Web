{{-- Blok Tanda Tangan Resmi Dokumen PDF --}}
<div class="pdf-signature-container">
    <table class="pdf-signature-table">
        <tr>
            {{-- Pihak Kiri (Disepakati / Penerima / Kepala Unit) --}}
            <td class="pdf-signature-col pdf-signature-left">
                <div class="pdf-signature-date">
                    {{ $signLeftCity ?? 'Batam' }}, {{ $signLeftDate ?? ($signDate ?? \Carbon\Carbon::now()->translatedFormat('d F Y')) }}
                </div>
                <div class="pdf-signature-role">{{ $signLeftTitle ?? 'Pihak Pertama / Pelaksana' }}</div>
                <div class="pdf-signature-space">
                    @if(!empty($signLeftStamp))
                        <div class="pdf-signature-stamp">{{ $signLeftStamp }}</div>
                    @endif
                </div>
                <div class="pdf-signature-name">{{ $signLeftName ?? '__________________________' }}</div>
                @if(!empty($signLeftSubtitle))
                    <div class="pdf-signature-sub">{{ $signLeftSubtitle }}</div>
                @endif
            </td>

            {{-- Kolom Tengah Pembatas --}}
            <td class="pdf-signature-gap"></td>

            {{-- Pihak Kanan (Ditetapkan / Dokter Penanggung Jawab) --}}
            <td class="pdf-signature-col pdf-signature-right">
                <div class="pdf-signature-date">
                    {{ $signRightCity ?? 'Batam' }}, {{ $signRightDate ?? ($signDate ?? \Carbon\Carbon::now()->translatedFormat('d F Y')) }}
                </div>
                <div class="pdf-signature-role">{{ $signRightTitle ?? 'Dokter Penanggung Jawab Klinik' }}</div>
                <div class="pdf-signature-space">
                    @if(!empty($signRightStamp))
                        <div class="pdf-signature-stamp">{{ $signRightStamp }}</div>
                    @endif
                </div>
                <div class="pdf-signature-name">{{ $signRightName ?? ($pdfClinic['doctor'] ?? 'dr. Ummi Hani') }}</div>
                <div class="pdf-signature-sub">{{ $signRightSubtitle ?? ($pdfClinic['name'] ?? "D'Aesthetic Clinic by dr. Eny") }}</div>
            </td>
        </tr>
    </table>
</div>
