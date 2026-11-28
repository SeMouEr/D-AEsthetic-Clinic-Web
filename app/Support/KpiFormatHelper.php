<?php

namespace App\Support;

class KpiFormatHelper
{
    /**
     * Format number into Indonesian Rupiah currency string.
     * Example: 1531530000 -> "Rp 1.531.530.000"
     */
    public static function idr(float|int|string|null $amount, bool $withPrefix = true): string
    {
        if ($amount === null || $amount === '') {
            return '—';
        }

        $num = (float) $amount;
        $formatted = number_format($num, 0, ',', '.');

        return $withPrefix ? 'Rp '.$formatted : $formatted;
    }

    /**
     * Format large amounts into human-friendly compact strings (Ribu, Juta, Miliar).
     * Example:
     * 1531530000 -> "Rp 1,53 Miliar"
     * 330000000  -> "Rp 330 Juta"
     * 400000     -> "Rp 400 Ribu"
     */
    public static function compact(float|int|string|null $amount, bool $withPrefix = true): string
    {
        if ($amount === null || $amount === '') {
            return '—';
        }

        $num = (float) $amount;
        $sign = $num < 0 ? '-' : '';
        $abs = abs($num);

        if ($abs >= 1_000_000_000) {
            $formatted = number_format($abs / 1_000_000_000, 2, ',', '.').' Miliar';
        } elseif ($abs >= 1_000_000) {
            $formatted = number_format($abs / 1_000_000, fmod(round($abs), 1_000_000) === 0.0 ? 0 : 1, ',', '.').' Juta';
        } elseif ($abs >= 1_000) {
            $formatted = number_format($abs / 1_000, fmod(round($abs), 1_000) === 0.0 ? 0 : 1, ',', '.').' Ribu';
        } else {
            $formatted = number_format($abs, 0, ',', '.');
        }

        $prefix = $withPrefix ? 'Rp ' : '';

        return $sign.$prefix.$formatted;
    }

    /**
     * Convert value in Million (Juta Rp) to compact currency or full format.
     * Example:
     * 1531.53 -> "Rp 1,53 Miliar"
     * 330.0   -> "Rp 330 Juta"
     * 83.0    -> "Rp 83 Juta"
     */
    public static function fromMillion(float|int|string|null $millionValue, bool $withPrefix = true): string
    {
        if ($millionValue === null || $millionValue === '') {
            return '—';
        }

        $amountIdr = (float) $millionValue * 1_000_000;

        return self::compact($amountIdr, $withPrefix);
    }

    /**
     * Returns a concise Indonesian terbilang string for input helper badges.
     * Example:
     * 28000000   -> "28 Juta Rupiah"
     * 1300000000 -> "1,3 Miliar Rupiah"
     */
    public static function terbilangRingkas(float|int|string|null $amount): string
    {
        if ($amount === null || $amount === '' || (float) $amount === 0.0) {
            return 'Nol Rupiah';
        }

        $num = (float) $amount;
        $abs = abs($num);

        if ($abs >= 1_000_000_000) {
            return number_format($abs / 1_000_000_000, 2, ',', '.').' Miliar Rupiah';
        }

        if ($abs >= 1_000_000) {
            return number_format($abs / 1_000_000, 1, ',', '.').' Juta Rupiah';
        }

        if ($abs >= 1_000) {
            return number_format($abs / 1_000, 0, ',', '.').' Ribu Rupiah';
        }

        return number_format($abs, 0, ',', '.').' Rupiah';
    }

    /**
     * Format a count or integer with Indonesian thousand dots, without decimal trailing zeros.
     * Example:
     * 6000.0000 -> "6.000"
     * 1500.0000 -> "1.500"
     * 330.0000  -> "330"
     */
    public static function formatCount(float|int|string|null $val): string
    {
        if ($val === null || $val === '') {
            return '0';
        }

        $num = (float) $val;

        return number_format($num, 0, ',', '.');
    }

    /**
     * Clean trailing zeros from decimal values for input values or labels.
     * Example:
     * 1300.0000 -> "1300"
     * 0.1500    -> "0.15"
     * 1.0000    -> "1"
     */
    public static function cleanDecimal(float|int|string|null $val, int $maxDecimals = 4): string
    {
        if ($val === null || $val === '') {
            return '0';
        }

        $num = (float) $val;
        $formatted = number_format($num, $maxDecimals, '.', '');

        return rtrim(rtrim($formatted, '0'), '.');
    }

    /**
     * Format a percentage cleanly without trailing zeros.
     * Example:
     * 0.1500 -> "15%"
     * 0.1000 -> "10%"
     * 0.0250 -> "2,5%"
     */
    public static function cleanPercent(float|int|string|null $val): string
    {
        if ($val === null || $val === '') {
            return '0%';
        }

        $pct = (float) $val * 100;
        $formatted = number_format($pct, 2, ',', '.');
        $clean = rtrim(rtrim($formatted, '0'), ',');

        return $clean.'%';
    }

    /**
     * Format any KPI target or realization value according to its unit of measurement (uom).
     */
    public static function formatIndicatorValue(
        float|int|string|null $val,
        ?string $uom = null,
        bool $withPercentSuffix = true
    ): string {
        if ($val === null || $val === '') {
            return '—';
        }

        $num = (float) $val;
        $uomStr = (string) ($uom ?? '');

        if (str_contains($uomStr, '%')) {
            $pct = self::cleanPercent($num);

            return $withPercentSuffix ? $pct : rtrim($pct, '%');
        }

        if (str_contains(strtolower($uomStr), 'skor')) {
            return number_format($num, 1, ',', '.');
        }

        $formatted = number_format($num, 2, ',', '.');

        return rtrim(rtrim($formatted, '0'), ',');
    }

    /**
     * Check whether a unit of measurement represents Million Rupiah ("Juta Rp").
     */
    public static function isMillionRupiahUom(?string $uom): bool
    {
        if ($uom === null || $uom === '') {
            return false;
        }

        $lower = strtolower(trim($uom));

        return str_contains($lower, 'juta');
    }

    /**
     * Check whether a unit of measurement represents Thousand Rupiah ("Ribu Rp").
     */
    public static function isThousandRupiahUom(?string $uom): bool
    {
        if ($uom === null || $uom === '') {
            return false;
        }

        $lower = strtolower(trim($uom));

        return str_contains($lower, 'ribu');
    }

    /**
     * Check whether a unit of measurement represents any Rupiah scale.
     */
    public static function isRupiahUom(?string $uom): bool
    {
        return self::isMillionRupiahUom($uom) || self::isThousandRupiahUom($uom);
    }

    /**
     * Check whether a unit of measurement represents a percentage ("%").
     */
    public static function isPercentUom(?string $uom): bool
    {
        return $uom !== null && str_contains($uom, '%');
    }

    /**
     * Parse human-formatted Indonesian or standard number string into float.
     * Supports "83.000.000", "17,81", "90", "Rp 420.000", "65%".
     */
    public static function parseHumanNumber(mixed $val, ?string $uom = null): ?float
    {
        if ($val === null) {
            return null;
        }

        if (is_int($val) || is_float($val)) {
            return (float) $val;
        }

        $str = trim((string) $val);
        if ($str === '') {
            return null;
        }

        $str = str_ireplace(['rp', '%', ' '], '', $str);
        if ($str === '' || $str === '-') {
            return null;
        }

        $hasDot = str_contains($str, '.');
        $hasComma = str_contains($str, ',');

        if ($hasDot && $hasComma) {
            // Indonesian "1.531.530,50" -> "1531530.50"
            $str = str_replace('.', '', $str);
            $str = str_replace(',', '.', $str);
        } elseif ($hasComma) {
            // Indonesian decimal "17,81" -> "17.81"
            $str = str_replace(',', '.', $str);
        } elseif ($hasDot) {
            $dotCount = substr_count($str, '.');
            $lowerUom = strtolower((string) $uom);
            $isDecimalLikelyUom = self::isPercentUom($uom)
                || str_contains($lowerUom, 'skor')
                || str_contains($lowerUom, '/hari')
                || str_contains($lowerUom, 'jam')
                || str_contains($lowerUom, 'menit');

            if ($dotCount > 1) {
                $str = str_replace('.', '', $str);
            } elseif (! $isDecimalLikelyUom && preg_match('/^-?\d{1,3}\.\d{3}$/', $str) === 1) {
                $str = str_replace('.', '', $str);
            }
        }

        if (! is_numeric($str)) {
            return null;
        }

        return (float) $str;
    }

    /**
     * Convert human-scale input (e.g. Rp 83.000.000, Rp 420.000, 90%) to internal KPI scale (83, 420, 0.90).
     */
    public static function toInternalIndicatorValue(mixed $humanVal, ?string $uom = null): ?float
    {
        $parsed = self::parseHumanNumber($humanVal, $uom);
        if ($parsed === null) {
            return null;
        }

        if (self::isMillionRupiahUom($uom)) {
            return round($parsed / 1_000_000, 6);
        }

        if (self::isThousandRupiahUom($uom)) {
            return round($parsed / 1_000, 6);
        }

        if (self::isPercentUom($uom)) {
            return round($parsed / 100, 6);
        }

        return round($parsed, 4);
    }

    /**
     * Convert internal KPI value into human-friendly editable input string.
     * - Juta Rp: 83 -> "83.000.000"
     * - Ribu Rp: 400 -> "400.000"
     * - %: 0.9 -> "90", 0.1781 -> "17,81"
     * - Count/Score: 1500 -> "1500", 4.7 -> "4,7"
     */
    public static function toHumanInputDisplay(float|int|string|null $internalVal, ?string $uom = null): string
    {
        if ($internalVal === null || $internalVal === '') {
            return '';
        }

        $num = (float) $internalVal;

        if (self::isMillionRupiahUom($uom)) {
            return number_format(round($num * 1_000_000), 0, ',', '.');
        }

        if (self::isThousandRupiahUom($uom)) {
            return number_format(round($num * 1_000), 0, ',', '.');
        }

        if (self::isPercentUom($uom)) {
            $pct = round($num * 100, 2);
            $formatted = number_format($pct, 2, ',', '');

            return rtrim(rtrim($formatted, '0'), ',');
        }

        if (fmod(abs($num), 1.0) === 0.0) {
            return (string) (int) round($num);
        }

        $formatted = number_format($num, 2, ',', '');

        return rtrim(rtrim($formatted, '0'), ',');
    }

    /**
     * Format internal KPI value into a complete human-friendly display label with unit.
     * Examples:
     * - (83, 'Juta Rp') -> "Rp 83.000.000"
     * - (400, 'Ribu Rp') -> "Rp 400.000"
     * - (0.9, '%') -> "90%"
     * - (1500, 'Kunjungan') -> "1.500 Kunjungan"
     */
    public static function formatHumanValue(
        float|int|string|null $internalVal,
        ?string $uom = null,
        bool $includeUnit = true
    ): string {
        if ($internalVal === null || $internalVal === '') {
            return '—';
        }

        $num = (float) $internalVal;

        if (self::isMillionRupiahUom($uom)) {
            return self::idr(round($num * 1_000_000));
        }

        if (self::isThousandRupiahUom($uom)) {
            return self::idr(round($num * 1_000));
        }

        if (self::isPercentUom($uom)) {
            return self::cleanPercent($num);
        }

        $formatted = fmod(abs($num), 1.0) === 0.0
            ? number_format($num, 0, ',', '.')
            : rtrim(rtrim(number_format($num, 2, ',', '.'), '0'), ',');

        if (! $includeUnit || $uom === null || trim($uom) === '') {
            return $formatted;
        }

        return $formatted.' '.$uom;
    }

    /**
     * Plain-language explanation of indicator nature for laypeople.
     */
    public static function humanNatureLabel(string $natureValue, int $quarter): string
    {
        if ($natureValue === 'cumulative') {
            return $quarter === 1
                ? 'Total capaian selama TW 1 (Jan–Mar)'
                : "Akumulasi awal tahun s/d akhir TW {$quarter}";
        }

        return "Khusus capaian di TW {$quarter} saja";
    }

    /**
     * Plain-language explanation of indicator direction for laypeople.
     */
    public static function humanDirectionLabel(string $directionValue, float|int|null $target = null): string
    {
        if ($directionValue === 'lower') {
            if ($target !== null && (float) $target === 0.0) {
                return 'Harus 0 (semakin sedikit semakin baik)';
            }

            return 'Batas maksimal (semakin rendah semakin baik)';
        }

        return 'Target minimal (semakin tinggi semakin baik)';
    }

    /**
     * Metadata for optional "Bantu Hitung Otomatis" mini-calculator on ratio/average indicators.
     *
     * @return array{num_label: string, den_label: string, mode: string, hint: string}|null
     */
    public static function ratioHelperMeta(string $indicatorName, ?string $uom = null): ?array
    {
        $lowerName = strtolower($indicatorName);
        $lowerUom = strtolower((string) $uom);

        if (self::isPercentUom($uom)) {
            if (str_contains($lowerName, 'pertumbuhan') || str_contains($lowerName, 'kenaikan')) {
                return [
                    'num_label' => 'Capaian periode ini',
                    'den_label' => 'Capaian periode lalu',
                    'mode' => 'growth_percent',
                    'hint' => 'Dihitung otomatis: ((Periode Ini - Periode Lalu) / Periode Lalu) × 100%',
                ];
            }

            if (str_contains($lowerName, 'retensi') || str_contains($lowerName, 'repeat') || str_contains($lowerName, 'kembali')) {
                return [
                    'num_label' => 'Pasien lama yang datang kembali',
                    'den_label' => 'Total pasien yang datang',
                    'mode' => 'percent',
                    'hint' => 'Masukkan jumlah pasien kembali dan total pasien, persentase dihitung otomatis.',
                ];
            }

            if (str_contains($lowerName, 'konversi') && str_contains($lowerName, 'konsultasi')) {
                return [
                    'num_label' => 'Konsultasi yang lanjut tindakan',
                    'den_label' => 'Total konsultasi dokter',
                    'mode' => 'percent',
                    'hint' => 'Masukkan jumlah pasien lanjut tindakan dibanding total konsultasi.',
                ];
            }

            if (str_contains($lowerName, 'konversi')) {
                return [
                    'num_label' => 'Chat / prospek yang jadi booking',
                    'den_label' => 'Total chat / prospek masuk',
                    'mode' => 'percent',
                    'hint' => 'Masukkan jumlah booking jadi dibanding total prospek masuk.',
                ];
            }

            if (str_contains($lowerName, 'no-show') || str_contains($lowerName, 'batal')) {
                return [
                    'num_label' => 'Booking batal / tidak hadir',
                    'den_label' => 'Total jadwal booking',
                    'mode' => 'percent',
                    'hint' => 'Masukkan jumlah pasien tidak hadir dibanding total jadwal booking.',
                ];
            }

            if (str_contains($lowerName, 'skincare') || str_contains($lowerName, 'produk')) {
                return [
                    'num_label' => 'Penjualan produk skincare (Rp)',
                    'den_label' => 'Total seluruh pendapatan klinik (Rp)',
                    'mode' => 'percent',
                    'hint' => 'Masukkan nominal penjualan skincare dan total omzet klinik.',
                ];
            }

            if (str_contains($lowerName, 'margin')) {
                return [
                    'num_label' => 'Laba kotor (Omzet dikurangi HPP)',
                    'den_label' => 'Total omzet bersih',
                    'mode' => 'percent',
                    'hint' => 'Masukkan nilai laba kotor dan total omzet bersih.',
                ];
            }

            if (str_contains($lowerName, 'biaya') || str_contains($lowerName, 'opex') || str_contains($lowerName, 'beban')) {
                return [
                    'num_label' => 'Total biaya operasional (Rp)',
                    'den_label' => 'Total pendapatan klinik (Rp)',
                    'mode' => 'percent',
                    'hint' => 'Masukkan total pengeluaran operasional dibanding total pendapatan.',
                ];
            }

            return [
                'num_label' => 'Jumlah yang tercapai / sesuai standar',
                'den_label' => 'Total keseluruhan yang diperiksa',
                'mode' => 'percent',
                'hint' => 'Masukkan angka pembilang dan pembagi, persentase akan terisi otomatis.',
            ];
        }

        if (str_contains($lowerUom, '/hari')) {
            return [
                'num_label' => 'Total tindakan selama triwulan',
                'den_label' => 'Jumlah hari kerja aktif',
                'mode' => 'divide',
                'hint' => 'Rata-rata per hari dihitung otomatis dari total tindakan dibagi hari kerja.',
            ];
        }

        if (self::isThousandRupiahUom($uom) && (str_contains($lowerName, 'rata-rata') || str_contains($lowerName, 'transaksi'))) {
            return [
                'num_label' => 'Total omzet transaksi (Rp)',
                'den_label' => 'Jumlah nota / kunjungan lunas',
                'mode' => 'divide_idr',
                'hint' => 'Rata-rata belanja per kunjungan dihitung otomatis dalam Rupiah.',
            ];
        }

        return null;
    }

    /**
     * Normalize optional evidence link pasted by laypeople (e.g. prepend https:// if scheme omitted).
     * Non-HTTP schemes such as javascript: are left untouched so URL validation rejects them.
     */
    public static function normalizeEvidenceUrl(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $trimmed) === 1) {
            return $trimmed;
        }

        if (preg_match('/^[a-z][a-z0-9+\-.]*:/i', $trimmed) === 1) {
            return $trimmed;
        }

        return 'https://'.$trimmed;
    }

    /**
     * Return URL only if it is a valid http:// or https:// external link safe for rendering in href.
     */
    public static function safeExternalUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '' || filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        return $trimmed;
    }
}
