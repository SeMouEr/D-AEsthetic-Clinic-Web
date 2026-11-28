<?php

namespace App\Services\Pdf;

use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PdfDocumentService
{
    /**
     * Render sebuah tampilan Blade menjadi dokumen PDF standar atau pratinjau HTML.
     *
     * @param  string  $view  Nama template Blade (misal: 'pdf.kpi.sheet')
     * @param  array<string, mixed>  $data  Data kontekstual dokumen
     * @param  PdfOptions|null  $options  Opsi konfigurasi dokumen (kertas, orientasi, watermark, dll.)
     * @param  Request|null  $request  Permintaan HTTP aktif (untuk deteksi format=html atau ?download=1)
     */
    public function render(
        string $view,
        array $data = [],
        ?PdfOptions $options = null,
        ?Request $request = null
    ): Response {
        $options = $options ?? new PdfOptions;
        $request = $request ?? request();

        // 1. Dukungan format=html untuk pratinjau cepat di peramban dan pengujian unit
        if ($request->query('format') === 'html') {
            $viewData = array_merge($this->resolveClinicData($options), $data);

            return response()->view($view, $viewData)->header('Content-Type', 'text/html; charset=UTF-8');
        }

        // 2. Tentukan mode keluaran (paksa download bila ada parameter ?download=1)
        $mode = $request->query('download') === '1' ? 'download' : $options->mode;

        // 3. Susun data lengkap view termasuk data institusi dari settings
        $viewData = array_merge($this->resolveClinicData($options), $data);

        // 4. Inisialisasi dan konfigurasi DomPDF
        /** @var \Barryvdh\DomPDF\PDF $pdf */
        $pdf = Pdf::loadView($view, $viewData)
            ->setPaper($options->paper, $options->orientation)
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', false)
            ->setOption('defaultFont', $options->defaultFont);

        // 5. Render dokumen ke kanvas internal DomPDF
        $pdf->render();

        // 6. Tambahkan penomoran halaman otomatis pada kanvas (bila diaktifkan)
        if ($options->showPageNumbers) {
            $this->injectPageNumbers($pdf, $options);
        }

        // 7. Kembalikan respon biner PDF (stream / download)
        $filename = $options->filename;
        if (! str_ends_with(strtolower($filename), '.pdf')) {
            $filename .= '.pdf';
        }

        if ($mode === 'download') {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename, ['Attachment' => false]);
    }

    /**
     * Resolusi data identitas dan kontak klinik dari tabel settings (BR-11).
     *
     * @return array<string, mixed>
     */
    protected function resolveClinicData(PdfOptions $options): array
    {
        $clinicName = (string) Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");
        $doctorInCharge = (string) Setting::get('doctor_in_charge', 'dr. Ummi Hani');
        $address = (string) Setting::get('clinic_address', 'Ruko Orchard Park, Blok I-9, Batam Centre, Batam');
        $phone = (string) Setting::get('clinic_phone', '082322999336');
        $whatsapp = (string) Setting::get('clinic_whatsapp', '082322999336');
        $email = (string) Setting::get('clinic_email', 'daestheticclinicbydreny@gmail.com');

        // Path logo lokal untuk disisipkan langsung ke PDF (menghindari request HTTP remote)
        $localLogoPath = null;
        if (extension_loaded('gd')) {
            $logoSetting = (string) Setting::get('clinic_logo', "images/logo/Logo D'AEsthetic Clinic - Icon Only.png");
            $localLogoPath = public_path(ltrim($logoSetting, '/'));
            if (! file_exists($localLogoPath)) {
                $fallbackLogo = public_path("images/logo/Logo D'AEsthetic Clinic - Icon Only.png");
                $localLogoPath = file_exists($fallbackLogo) ? $fallbackLogo : null;
            }
        }

        return [
            'pdfClinic' => [
                'name' => $clinicName,
                'doctor' => $doctorInCharge,
                'address' => $address,
                'phone' => $phone,
                'whatsapp' => $whatsapp,
                'email' => $email,
                'logo_path' => $localLogoPath,
            ],
            'pdfWatermark' => $options->watermark,
        ];
    }

    /**
     * Sisipkan nomor halaman otomatis "Halaman X dari Y" ke footer kanvas PDF.
     */
    protected function injectPageNumbers(\Barryvdh\DomPDF\PDF $pdf, PdfOptions $options): void
    {
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $fontMetrics = $dompdf->getFontMetrics();

        $font = $fontMetrics->getFont($options->defaultFont, 'normal');
        $size = 8;

        $pageWidth = $canvas->get_width();
        $pageHeight = $canvas->get_height();

        $text = 'Halaman {PAGE_NUM} dari {PAGE_COUNT}';
        $textWidth = $fontMetrics->getTextWidth('Halaman 99 dari 99', $font, $size);

        // Letakkan di sudut kanan bawah (margin kanan 36pt, margin bawah 24pt)
        $x = $pageWidth - $textWidth - 36;
        $y = $pageHeight - 24;

        // Warna teks netral abu-abu klinik (#4A607A / [0.29, 0.38, 0.48])
        $canvas->page_text($x, $y, $text, $font, $size, [0.29, 0.38, 0.48]);
    }
}
