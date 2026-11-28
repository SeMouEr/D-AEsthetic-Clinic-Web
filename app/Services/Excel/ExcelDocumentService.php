<?php

namespace App\Services\Excel;

use App\Models\Setting;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelDocumentService
{
    public const COLOR_PRIMARY = 'FF1F3D57';    // Deep Navy

    public const COLOR_SECONDARY = 'FF2C5070';  // Secondary Blue

    public const COLOR_ACCENT = 'FFF7AD8E';     // Soft Peach

    public const COLOR_BORDER = 'FFD9D3C7';     // Taupe Soft Border

    public const COLOR_ZEBRA = 'FFFCFBF8';      // Light Cream Row

    public const COLOR_TOTAL_BG = 'FFF4F0E8';   // Soft Tan Total Row

    public const COLOR_MUTED = 'FF5A6B7C';      // Muted Slate Text

    public const FORMAT_CURRENCY = '"Rp "#,##0';

    public const FORMAT_INTEGER = '#,##0';

    public const FORMAT_PERCENT = '0.0%';

    public const FORMAT_DATE = 'YYYY-MM-DD';

    public const FORMAT_DATETIME = 'DD/MM/YYYY HH:MM';

    /**
     * Create a new styled Spreadsheet instance.
     */
    public function createSpreadsheet(string $title, string $sheetTitle = 'Laporan'): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator(Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny"))
            ->setLastModifiedBy(auth()->user()?->name ?? 'Admin')
            ->setTitle($title)
            ->setSubject($title)
            ->setDescription("Laporan resmi klinik D'AEsthetic Clinic by dr. Eny");

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($sheetTitle, 0, 31));
        $sheet->setShowGridLines(true);

        return $spreadsheet;
    }

    /**
     * Write an official, branded clinic header at the top of the sheet.
     *
     * @return int Next available row index for table header
     */
    public function addClinicHeader(
        Worksheet $sheet,
        string $reportTitle,
        ?string $periodText = null,
        int $columnCount = 8,
        ?string $subtitle = null
    ): int {
        $lastColLetter = Coordinate::stringFromColumnIndex(max(1, $columnCount));

        $clinicName = (string) Setting::get('clinic_name', "D'AESTHETIC CLINIC BY DR. ENY");
        $clinicTagline = (string) Setting::get('clinic_tagline', 'Clinic by dr. Eny • Batam Centre');
        $clinicAddress = (string) Setting::get('clinic_address', 'Ruko Orchard Park, Blok I-9, Batam Centre');
        $clinicPhone = (string) Setting::get('clinic_phone', '082322999336');

        // Row 1: Brand Title
        $sheet->setCellValue('A1', strtoupper($clinicName));
        $sheet->mergeCells("A1:{$lastColLetter}1");
        $sheet->getStyle('A1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 14,
                'color' => ['argb' => self::COLOR_PRIMARY],
                'name' => 'Arial',
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(22);

        // Row 2: Tagline & Kontak
        $contactInfo = "{$clinicTagline} | {$clinicAddress} | Telp/WA: {$clinicPhone}";
        $sheet->setCellValue('A2', $contactInfo);
        $sheet->mergeCells("A2:{$lastColLetter}2");
        $sheet->getStyle('A2')->applyFromArray([
            'font' => [
                'size' => 8.5,
                'color' => ['argb' => self::COLOR_MUTED],
                'name' => 'Arial',
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(15);

        // Row 3: Report Name
        $sheet->setCellValue('A3', strtoupper($reportTitle));
        $sheet->mergeCells("A3:{$lastColLetter}3");
        $sheet->getStyle('A3')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 11,
                'color' => ['argb' => self::COLOR_SECONDARY],
                'name' => 'Arial',
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(3)->setRowHeight(18);

        // Row 4: Period & Generation Timestamp
        $nowText = Carbon::now()->translatedFormat('d F Y, H:i').' WIB';
        $metaText = 'Periode: '.($periodText ?: 'Semua Data').'  |  Waktu Unduh: '.$nowText.'  |  Dicetak Oleh: '.(auth()->user()?->name ?? 'Admin');
        if ($subtitle) {
            $metaText = "{$subtitle}  |  {$metaText}";
        }
        $sheet->setCellValue('A4', $metaText);
        $sheet->mergeCells("A4:{$lastColLetter}4");
        $sheet->getStyle('A4')->applyFromArray([
            'font' => [
                'italic' => true,
                'size' => 8,
                'color' => ['argb' => self::COLOR_MUTED],
                'name' => 'Arial',
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(15);

        // Row 5: Thin Border Line Separator
        $sheet->getStyle("A4:{$lastColLetter}4")->applyFromArray([
            'borders' => [
                'bottom' => [
                    'borderStyle' => Border::BORDER_MEDIUM,
                    'color' => ['argb' => self::COLOR_PRIMARY],
                ],
            ],
        ]);
        $sheet->getRowDimension(5)->setRowHeight(6);

        // Data table begins at row 6
        return 6;
    }

    /**
     * Style table header row (Navy background, bold white text, centered vertical).
     */
    public function styleHeaderRow(Worksheet $sheet, int $row, int $columnCount): void
    {
        $lastCol = Coordinate::stringFromColumnIndex($columnCount);
        $range = "A{$row}:{$lastCol}{$row}";

        $sheet->getStyle($range)->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['argb' => 'FFFFFFFF'],
                'size' => 9.5,
                'name' => 'Arial',
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => self::COLOR_PRIMARY],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FF14283A'],
                ],
            ],
        ]);

        $sheet->getRowDimension($row)->setRowHeight(26);
    }

    /**
     * Style alternating data rows and apply column-specific number formats.
     *
     * @param  array<int, string>  $formats  Column index (1-based) => format pattern
     * @param  array<int, string>  $alignments  Column index (1-based) => alignment constant
     */
    public function styleDataRows(
        Worksheet $sheet,
        int $startRow,
        int $endRow,
        int $columnCount,
        array $formats = [],
        array $alignments = []
    ): void {
        if ($endRow < $startRow) {
            return;
        }

        $lastCol = Coordinate::stringFromColumnIndex($columnCount);

        // Apply general border & font
        $sheet->getStyle("A{$startRow}:{$lastCol}{$endRow}")->applyFromArray([
            'font' => [
                'size' => 8.5,
                'name' => 'Arial',
                'color' => ['argb' => 'FF1F2937'],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => self::COLOR_BORDER],
                ],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        // Zebra striping for even rows
        for ($r = $startRow; $r <= $endRow; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(19);

            if ($r % 2 === 0) {
                $sheet->getStyle("A{$r}:{$lastCol}{$r}")->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['argb' => self::COLOR_ZEBRA],
                    ],
                ]);
            }
        }

        // Apply column formats
        foreach ($formats as $colIdx => $format) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx);
            $sheet->getStyle("{$colLetter}{$startRow}:{$colLetter}{$endRow}")
                ->getNumberFormat()
                ->setFormatCode($format);
        }

        // Apply column alignments
        foreach ($alignments as $colIdx => $align) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx);
            $sheet->getStyle("{$colLetter}{$startRow}:{$colLetter}{$endRow}")
                ->getAlignment()
                ->setHorizontal($align);
        }
    }

    /**
     * Add a styled Total/Summary row at the bottom with formulas.
     *
     * @param  array<int, string>  $sumColumns  Column indices that calculate SUM(col_start:col_end)
     * @param  array<int, string>  $formats  Column index => format code for total cells
     */
    public function addTotalRow(
        Worksheet $sheet,
        int $row,
        int $labelColStart,
        int $labelColEnd,
        string $label,
        array $sumColumns,
        int $dataStartRow,
        int $dataEndRow,
        int $columnCount,
        array $formats = []
    ): void {
        $lastCol = Coordinate::stringFromColumnIndex($columnCount);

        // Merge label columns
        $startLabel = Coordinate::stringFromColumnIndex($labelColStart);
        $endLabel = Coordinate::stringFromColumnIndex($labelColEnd);
        $sheet->mergeCells("{$startLabel}{$row}:{$endLabel}{$row}");
        $sheet->setCellValue("{$startLabel}{$row}", $label);

        // Put SUM formulas
        if ($dataEndRow >= $dataStartRow) {
            foreach ($sumColumns as $colIdx) {
                $colLetter = Coordinate::stringFromColumnIndex($colIdx);
                $sheet->setCellValue("{$colLetter}{$row}", "=SUM({$colLetter}{$dataStartRow}:{$colLetter}{$dataEndRow})");
            }
        }

        // Apply total styling
        $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 9,
                'color' => ['argb' => self::COLOR_PRIMARY],
                'name' => 'Arial',
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => self::COLOR_TOTAL_BG],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'top' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => self::COLOR_PRIMARY],
                ],
                'bottom' => [
                    'borderStyle' => Border::BORDER_DOUBLE,
                    'color' => ['argb' => self::COLOR_PRIMARY],
                ],
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => self::COLOR_BORDER],
                ],
            ],
        ]);

        $sheet->getStyle("{$startLabel}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        // Format total values
        foreach ($formats as $colIdx => $format) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx);
            $sheet->getStyle("{$colLetter}{$row}")->getNumberFormat()->setFormatCode($format);
            $sheet->getStyle("{$colLetter}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }

        $sheet->getRowDimension($row)->setRowHeight(22);
    }

    /**
     * Auto-fit column widths with safety padding.
     */
    public function autoFitColumns(Worksheet $sheet, int $columnCount, array $minWidths = []): void
    {
        for ($col = 1; $col <= $columnCount; $col++) {
            $colLetter = Coordinate::stringFromColumnIndex($col);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $sheet->calculateColumnWidths();

        // Apply min widths and extra padding
        for ($col = 1; $col <= $columnCount; $col++) {
            $colLetter = Coordinate::stringFromColumnIndex($col);
            $dim = $sheet->getColumnDimension($colLetter);
            $dim->setAutoSize(false);
            $current = $dim->getWidth();
            $min = $minWidths[$col] ?? 12;
            $dim->setWidth(max($current + 3, $min));
        }
    }

    /**
     * Stream an Excel spreadsheet directly to the browser.
     */
    public function downloadResponse(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        if (! str_ends_with(strtolower($filename), '.xlsx')) {
            $filename .= '.xlsx';
        }

        return response()->streamDownload(
            function () use ($spreadsheet): void {
                $writer = new Xlsx($spreadsheet);
                $writer->save('php://output');
                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);
            },
            $filename,
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                'Cache-Control' => 'max-age=0, must-revalidate',
                'Pragma' => 'public',
            ]
        );
    }
}
