<?php

namespace App\Services\Pdf;

class PdfOptions
{
    /**
     * @param  string  $paper  Ukuran kertas: 'a4', 'a5', 'letter', dll.
     * @param  string  $orientation  Orientasi kertas: 'portrait' atau 'landscape'
     * @param  string  $filename  Nama berkas PDF ketika diunduh/distream
     * @param  string  $mode  Mode tampilan: 'stream' (inline tab) atau 'download' (attachment)
     * @param  string|null  $watermark  Teks watermark: null, 'DRAF', 'SIMULASI', dll.
     * @param  bool  $showPageNumbers  Tampilkan teks nomor halaman otomatis di footer canvas
     * @param  string  $defaultFont  Font bawaan render PDF (default DejaVu Sans sesuai V2)
     */
    public function __construct(
        public string $paper = 'a4',
        public string $orientation = 'portrait',
        public string $filename = 'dokumen.pdf',
        public string $mode = 'stream',
        public ?string $watermark = null,
        public bool $showPageNumbers = true,
        public string $defaultFont = 'DejaVu Sans',
    ) {}

    /**
     * Factory helper untuk membuat opsi lembar laporan standar (A4 Potret).
     */
    public static function portrait(string $filename, ?string $watermark = null): self
    {
        return new self(
            paper: 'a4',
            orientation: 'portrait',
            filename: $filename,
            mode: 'stream',
            watermark: $watermark,
        );
    }

    /**
     * Factory helper untuk membuat opsi lembar monitoring/tabel lebar (A4 Lanskap).
     */
    public static function landscape(string $filename, ?string $watermark = null): self
    {
        return new self(
            paper: 'a4',
            orientation: 'landscape',
            filename: $filename,
            mode: 'stream',
            watermark: $watermark,
        );
    }

    /**
     * Factory helper untuk nota kasir POS (A5 Potret).
     */
    public static function receipt(string $filename): self
    {
        return new self(
            paper: 'a5',
            orientation: 'portrait',
            filename: $filename,
            mode: 'stream',
            watermark: null,
            showPageNumbers: false,
        );
    }
}
