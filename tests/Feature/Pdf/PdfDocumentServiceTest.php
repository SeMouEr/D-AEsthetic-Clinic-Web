<?php

namespace Tests\Feature\Pdf;

use App\Models\Setting;
use App\Services\Pdf\PdfDocumentService;
use App\Services\Pdf\PdfOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class PdfDocumentServiceTest extends TestCase
{
    use RefreshDatabase;

    private PdfDocumentService $pdfService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pdfService = app(PdfDocumentService::class);

        // Seed basic operational settings
        Setting::set('clinic_name', "D'AEsthetic Clinic by dr. Eny");
        Setting::set('doctor_in_charge', 'dr. Ummi Hani');
        Setting::set('clinic_address', 'Ruko Orchard Park, Blok I-9, Batam Centre');
        Setting::set('clinic_phone', '082322999336');
        Setting::set('clinic_whatsapp', '082322999336');
        Setting::set('clinic_email', 'daestheticclinicbydreny@gmail.com');
    }

    /**
     * 1. Output stream menghasilkan Content-Type application/pdf dan Content-Disposition inline.
     */
    public function test_pdf_service_renders_stream_mode_correctly(): void
    {
        $options = new PdfOptions(
            paper: 'a4',
            orientation: 'portrait',
            filename: 'test-dokumen-stream.pdf',
            mode: 'stream'
        );

        $request = Request::create('/test-pdf');
        $response = $this->pdfService->render('pdf.sample', [
            'title' => 'Uji Dokumen Stream',
            'documentTitle' => 'LEMBAR PENGUJIAN STREAM',
        ], $options, $request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('inline', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('test-dokumen-stream.pdf', (string) $response->headers->get('Content-Disposition'));
    }

    /**
     * 2. Output download menghasilkan Content-Disposition attachment.
     */
    public function test_pdf_service_renders_download_mode_correctly(): void
    {
        $options = new PdfOptions(
            paper: 'a4',
            orientation: 'portrait',
            filename: 'test-dokumen-download.pdf',
            mode: 'download'
        );

        $request = Request::create('/test-pdf');
        $response = $this->pdfService->render('pdf.sample', [], $options, $request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('test-dokumen-download.pdf', (string) $response->headers->get('Content-Disposition'));
    }

    /**
     * 3. Parameter query ?download=1 memaksa mode download meskipun opsi disetel stream.
     */
    public function test_query_download_parameter_forces_attachment_mode(): void
    {
        $options = new PdfOptions(
            filename: 'test-force-download.pdf',
            mode: 'stream'
        );

        $request = Request::create('/test-pdf?download=1');
        $response = $this->pdfService->render('pdf.sample', [], $options, $request);

        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
    }

    /**
     * 4. Parameter query ?format=html mengembalikan respon HTML untuk pratinjau dan inspeksi konten.
     */
    public function test_query_format_html_returns_rendered_html_view(): void
    {
        $options = new PdfOptions(
            watermark: 'DRAF'
        );

        $request = Request::create('/test-pdf?format=html');
        $response = $this->pdfService->render('pdf.sample', [
            'documentTitle' => 'LEMBAR PENGUJIAN HTML',
        ], $options, $request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('text/html', (string) $response->headers->get('Content-Type'));

        $content = $response->getContent();

        // Verifikasi watermark muncul di HTML
        $this->assertStringContainsString('DRAF', $content);

        // Verifikasi data institusi dari settings muncul
        $this->assertStringContainsString('D&#039;AESTHETIC CLINIC BY DR. ENY', $content);
        $this->assertStringContainsString('Ruko Orchard Park, Blok I-9, Batam Centre', $content);
        $this->assertStringContainsString('082322999336', $content);

        // Verifikasi karakter matematika dan simbol khusus tampil benar (÷ ≤ ≥ → é)
        $this->assertStringContainsString('÷ ≤ ≥ → é', $content);

        // Verifikasi Blade directives pemformatan bekerja (Rp, %, tanggal)
        $this->assertStringContainsString('Rp 1.500.000', $content);
        $this->assertStringContainsString('98,5%', $content);
        $this->assertStringContainsString('18 Oktober 2026', $content);
    }

    /**
     * 5. Kontak yang kosong di database disembunyikan secara bersih di footer dokumen.
     */
    public function test_empty_contacts_are_hidden_in_pdf_footer(): void
    {
        Setting::set('clinic_phone', '');
        Setting::set('clinic_whatsapp', '');
        Setting::set('clinic_email', '');

        $request = Request::create('/test-pdf?format=html');
        $response = $this->pdfService->render('pdf.sample', [], new PdfOptions, $request);

        $content = $response->getContent();

        $this->assertStringNotContainsString('Telp:', $content);
        $this->assertStringNotContainsString('WA:', $content);
        $this->assertStringNotContainsString('Email:', $content);
    }
}
