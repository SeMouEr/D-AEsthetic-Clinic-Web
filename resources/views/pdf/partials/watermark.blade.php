{{-- Watermark Dokumen PDF --}}
@if(!empty($pdfWatermark))
    <div class="pdf-watermark-wrapper">
        <div class="pdf-watermark-text">
            {{ strtoupper($pdfWatermark) }}
        </div>
    </div>
@endif
