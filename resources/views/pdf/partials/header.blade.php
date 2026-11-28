{{-- Header Dokumen Resmi PDF --}}
<table class="pdf-header-table">
    <tr>
        <td class="pdf-header-logo-cell">
            @if(!empty($pdfClinic['logo_path']) && file_exists($pdfClinic['logo_path']))
                <img src="{{ $pdfClinic['logo_path'] }}" alt="Logo" class="pdf-header-logo" />
            @endif
        </td>
        <td class="pdf-header-info-cell">
            <div class="pdf-header-clinic-name">{{ strtoupper($pdfClinic['name'] ?? "D'AESTHETIC CLINIC BY DR. ENY") }}</div>
            <div class="pdf-header-doc-title">{{ strtoupper($documentTitle ?? ($title ?? 'DOKUMEN RESMI KLINIK')) }}</div>
            @if(!empty($subtitle))
                <div class="pdf-header-doc-subtitle">{{ $subtitle }}</div>
            @endif
        </td>
        <td class="pdf-header-meta-cell">
            @if(!empty($documentNumber))
                <div class="pdf-header-meta-item">
                    <span class="meta-label">Nomor:</span>
                    <span class="meta-value font-mono">{{ $documentNumber }}</span>
                </div>
            @endif
            @if(!empty($periodText))
                <div class="pdf-header-meta-item">
                    <span class="meta-label">Periode:</span>
                    <span class="meta-value">{{ $periodText }}</span>
                </div>
            @endif
            @if(!empty($statusBadgeText))
                <div class="pdf-header-badge {{ !empty($statusBadgeClass) ? $statusBadgeClass : '' }}">
                    {{ strtoupper($statusBadgeText) }}
                </div>
            @endif
        </td>
    </tr>
</table>
<div class="pdf-header-divider"></div>
