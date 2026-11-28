<?php

namespace App\Support;

use Carbon\Carbon;

class PdfFormatter
{
    /**
     * Format nominal rupiah Indonesia (contoh: Rp 1.250.000).
     */
    public static function rupiah(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $num = (float) $value;
        $formatted = number_format(abs($num), 0, ',', '.');

        return $num < 0 ? "-Rp {$formatted}" : "Rp {$formatted}";
    }

    /**
     * Format persentase dengan pemisah desimal koma khas Indonesia (contoh: 98,5%).
     */
    public static function persen(mixed $value, int $decimals = 1): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $num = (float) $value;
        $formatted = number_format($num, $decimals, ',', '.');

        return "{$formatted}%";
    }

    /**
     * Format angka desimal Indonesia dengan tabular-friendly (contoh: 3,14).
     */
    public static function angka(mixed $value, int $decimals = 2): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return number_format((float) $value, $decimals, ',', '.');
    }

    /**
     * Format tanggal resmi Bahasa Indonesia (contoh: 18 Oktober 2026).
     */
    public static function tanggal(mixed $date): string
    {
        if (empty($date)) {
            return '-';
        }

        return Carbon::parse($date)->locale('id')->translatedFormat('d F Y');
    }
}
