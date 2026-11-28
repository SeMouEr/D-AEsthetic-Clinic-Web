{{-- Footer Dokumen Resmi PDF --}}
<div class="pdf-footer-container">
    <div class="pdf-footer-divider"></div>
    <table class="pdf-footer-table">
        <tr>
            <td class="pdf-footer-contacts">
                <div class="pdf-footer-clinic-line">
                    <strong>{{ $pdfClinic['name'] ?? "D'Aesthetic Clinic" }}</strong>
                    @if(!empty($pdfClinic['address']))
                        <span> &bull; {{ $pdfClinic['address'] }}</span>
                    @endif
                </div>
                <div class="pdf-footer-contact-details">
                    @php
                        $contactItems = [];
                        if (!empty($pdfClinic['phone'])) {
                            $contactItems[] = 'Telp: ' . $pdfClinic['phone'];
                        }
                        if (!empty($pdfClinic['whatsapp'])) {
                            $contactItems[] = 'WA: ' . $pdfClinic['whatsapp'];
                        }
                        if (!empty($pdfClinic['email'])) {
                            $contactItems[] = 'Email: ' . $pdfClinic['email'];
                        }
                    @endphp
                    @if(count($contactItems) > 0)
                        <span>{{ implode(' &bull; ', $contactItems) }}</span>
                    @endif
                </div>
            </td>
            <td class="pdf-footer-meta">
                <div class="pdf-footer-timestamp">
                    Dicetak pada: {{ \Carbon\Carbon::now()->translatedFormat('d F Y, H:i') }} WIB
                </div>
                {{-- Ruang kanan disediakan kosong untuk penomoran canvas "Halaman X dari Y" --}}
            </td>
        </tr>
    </table>
</div>
