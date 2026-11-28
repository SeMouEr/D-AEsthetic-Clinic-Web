<?php

namespace App\Services\Kpi;

use App\Enums\Kpi\Nature;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiPeriod;
use App\Support\KpiFormatHelper;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KpiClinicDataSuggestionService
{
    /**
     * Build 1-click operational data suggestions for a list of KPI indicators
     * sourced from real POS (orders/order_items), Booking, Patient (users), and Testimonial records.
     *
     * @param  Collection<int, KpiIndicator>  $indicators
     * @return array<int, array{human_value: string, display: string, source_note: string}>
     */
    public function forIndicators(KpiPeriod $period, int $quarter, Collection $indicators): array
    {
        if ($indicators->isEmpty()) {
            return [];
        }

        $metrics = $this->collectOperationalMetrics((int) $period->year, $quarter);
        if (empty($metrics)) {
            return [];
        }

        $suggestions = [];
        foreach ($indicators as $indicator) {
            $matched = $this->matchIndicator($indicator, $metrics);
            if ($matched !== null) {
                $suggestions[$indicator->id] = $matched;
            }
        }

        return $suggestions;
    }

    /**
     * Query clinic operational tables safely for cumulative (Jan..end of Q) and per-quarter ranges.
     *
     * @return array<string, mixed>
     */
    protected function collectOperationalMetrics(int $year, int $quarter): array
    {
        $quarter = max(1, min(4, $quarter));
        $startMonth = (($quarter - 1) * 3) + 1;
        $endMonth = $quarter * 3;

        $yearStart = Carbon::create($year, 1, 1)->startOfDay();
        $quarterStart = Carbon::create($year, $startMonth, 1)->startOfDay();
        $quarterEnd = Carbon::create($year, $endMonth, 1)->endOfMonth()->endOfDay();

        $metrics = [];

        try {
            // 1. Transaksi Kasir POS (Orders & OrderItems)
            if (Schema::hasTable('orders')) {
                $paidCumQuery = DB::table('orders')
                    ->whereRaw('LOWER(payment_status) = ?', ['paid'])
                    ->whereBetween('paid_at', [$yearStart, $quarterEnd]);

                $paidCumCount = (int) (clone $paidCumQuery)->count();
                $paidCumTotal = (float) ((clone $paidCumQuery)->sum('total_amount') ?? 0);

                $paidQQuery = DB::table('orders')
                    ->whereRaw('LOWER(payment_status) = ?', ['paid'])
                    ->whereBetween('paid_at', [$quarterStart, $quarterEnd]);

                $paidQCount = (int) (clone $paidQQuery)->count();
                $paidQTotal = (float) ((clone $paidQQuery)->sum('total_amount') ?? 0);

                if ($paidCumCount > 0) {
                    $metrics['paid_orders_cum_count'] = $paidCumCount;
                    $metrics['paid_orders_cum_total_idr'] = $paidCumTotal;
                }

                if ($paidQCount > 0) {
                    $metrics['paid_orders_q_count'] = $paidQCount;
                    $metrics['paid_orders_q_total_idr'] = $paidQTotal;
                    $metrics['aov_q_idr'] = round($paidQTotal / $paidQCount);

                    if (Schema::hasTable('order_items')) {
                        $productSubtotal = (float) (DB::table('order_items')
                            ->join('orders', 'orders.id', '=', 'order_items.order_id')
                            ->whereRaw('LOWER(orders.payment_status) = ?', ['paid'])
                            ->whereBetween('orders.paid_at', [$quarterStart, $quarterEnd])
                            ->where('order_items.item_type', 'product')
                            ->sum('order_items.subtotal') ?? 0);

                        if ($paidQTotal > 0) {
                            $metrics['skincare_share_q_pct'] = round(($productSubtotal / $paidQTotal) * 100, 2);
                            $metrics['skincare_sales_q_idr'] = $productSubtotal;
                        }
                    }

                    // Repeat customer ratio among member orders in quarter
                    $memberOrderUsers = DB::table('orders')
                        ->whereRaw('LOWER(payment_status) = ?', ['paid'])
                        ->whereBetween('paid_at', [$quarterStart, $quarterEnd])
                        ->whereNotNull('user_id')
                        ->distinct()
                        ->pluck('user_id');

                    if ($memberOrderUsers->count() > 0) {
                        $returningCount = DB::table('orders')
                            ->whereRaw('LOWER(payment_status) = ?', ['paid'])
                            ->whereIn('user_id', $memberOrderUsers->all())
                            ->where('paid_at', '<', $quarterStart)
                            ->distinct('user_id')
                            ->count('user_id');

                        $metrics['repeat_rate_q_pct'] = round(($returningCount / $memberOrderUsers->count()) * 100, 2);
                        $metrics['repeat_member_sample'] = $memberOrderUsers->count();
                    }
                }
            }

            // 2. Jadwal Booking & Kunjungan
            if (Schema::hasTable('bookings')) {
                $completedBookingsCum = (int) DB::table('bookings')
                    ->where('status', 'completed')
                    ->whereBetween('booking_date', [$yearStart->toDateString(), $quarterEnd->toDateString()])
                    ->count();

                $completedBookingsQ = (int) DB::table('bookings')
                    ->where('status', 'completed')
                    ->whereBetween('booking_date', [$quarterStart->toDateString(), $quarterEnd->toDateString()])
                    ->count();

                $totalBookingsQ = (int) DB::table('bookings')
                    ->whereBetween('booking_date', [$quarterStart->toDateString(), $quarterEnd->toDateString()])
                    ->count();

                $noShowOrCancelledQ = (int) DB::table('bookings')
                    ->whereIn('status', ['cancelled', 'no_show'])
                    ->whereBetween('booking_date', [$quarterStart->toDateString(), $quarterEnd->toDateString()])
                    ->count();

                if ($completedBookingsCum > 0) {
                    $metrics['completed_bookings_cum'] = $completedBookingsCum;
                }
                if ($completedBookingsQ > 0) {
                    $metrics['completed_bookings_q'] = $completedBookingsQ;
                }
                if ($totalBookingsQ > 0) {
                    $metrics['no_show_rate_q_pct'] = round(($noShowOrCancelledQ / $totalBookingsQ) * 100, 2);
                    $metrics['total_bookings_q'] = $totalBookingsQ;
                }
            }

            // 3. Pasien Baru Terdaftar
            if (Schema::hasTable('users')) {
                $newPatientsCum = (int) DB::table('users')
                    ->where('role', 'customer')
                    ->whereBetween('created_at', [$yearStart, $quarterEnd])
                    ->count();

                $newPatientsQ = (int) DB::table('users')
                    ->where('role', 'customer')
                    ->whereBetween('created_at', [$quarterStart, $quarterEnd])
                    ->count();

                if ($newPatientsCum > 0) {
                    $metrics['new_patients_cum'] = $newPatientsCum;
                }
                if ($newPatientsQ > 0) {
                    $metrics['new_patients_q'] = $newPatientsQ;
                }
            }

            // 4. Ulasan / Testimoni Pasien
            if (Schema::hasTable('testimonials')) {
                $reviewsCum = (int) DB::table('testimonials')
                    ->whereBetween('created_at', [$yearStart, $quarterEnd])
                    ->count();

                $reviewsQ = (int) DB::table('testimonials')
                    ->whereBetween('created_at', [$quarterStart, $quarterEnd])
                    ->count();

                if ($reviewsCum > 0) {
                    $metrics['reviews_cum'] = $reviewsCum;
                }
                if ($reviewsQ > 0) {
                    $metrics['reviews_q'] = $reviewsQ;
                }

                if (Schema::hasColumn('testimonials', 'rating')) {
                    $avgRating = DB::table('testimonials')
                        ->whereBetween('created_at', [$quarterStart, $quarterEnd])
                        ->avg('rating');

                    if ($avgRating !== null) {
                        $metrics['avg_rating_q'] = round((float) $avgRating, 2);
                    }
                }
            }
        } catch (\Throwable) {
            return [];
        }

        return $metrics;
    }

    /**
     * Match an indicator to any available operational metric.
     *
     * @param  array<string, mixed>  $metrics
     * @return array{human_value: string, display: string, source_note: string}|null
     */
    protected function matchIndicator(KpiIndicator $indicator, array $metrics): ?array
    {
        $name = strtolower($indicator->name);
        $uom = $indicator->uom;
        $isCumulative = $indicator->nature === Nature::CUMULATIVE;

        // Rata-rata nilai transaksi per kunjungan (Ribu Rp)
        if (KpiFormatHelper::isThousandRupiahUom($uom) && (str_contains($name, 'rata-rata') || str_contains($name, 'transaksi'))) {
            if (isset($metrics['aov_q_idr'], $metrics['paid_orders_q_count'])) {
                $idr = (float) $metrics['aov_q_idr'];

                return [
                    'human_value' => number_format($idr, 0, ',', '.'),
                    'display' => KpiFormatHelper::idr($idr),
                    'source_note' => "Dari {$metrics['paid_orders_q_count']} transaksi POS lunas di triwulan ini",
                ];
            }
        }

        // Porsi pendapatan produk skincare (%)
        if (KpiFormatHelper::isPercentUom($uom) && str_contains($name, 'skincare') && (str_contains($name, 'porsi') || str_contains($name, 'pendapatan'))) {
            if (isset($metrics['skincare_share_q_pct'], $metrics['paid_orders_q_count'])) {
                $pct = (float) $metrics['skincare_share_q_pct'];
                $clean = rtrim(rtrim(number_format($pct, 2, ',', ''), '0'), ',');

                return [
                    'human_value' => $clean,
                    'display' => $clean.'%',
                    'source_note' => 'Dihitung dari penjualan produk POS dibanding total transaksi lunas',
                ];
            }
        }

        // Tingkat batal / no-show booking (%)
        if (KpiFormatHelper::isPercentUom($uom) && (str_contains($name, 'no-show') || str_contains($name, 'batal'))) {
            if (isset($metrics['no_show_rate_q_pct'], $metrics['total_bookings_q'])) {
                $pct = (float) $metrics['no_show_rate_q_pct'];
                $clean = rtrim(rtrim(number_format($pct, 2, ',', ''), '0'), ',');

                return [
                    'human_value' => $clean,
                    'display' => $clean.'%',
                    'source_note' => "Dari {$metrics['total_bookings_q']} jadwal booking pada triwulan ini",
                ];
            }
        }

        // Tingkat retensi / kunjungan ulang pasien lama (%)
        if (KpiFormatHelper::isPercentUom($uom) && (str_contains($name, 'retensi') || str_contains($name, 'kembali') || str_contains($name, 'repeat'))) {
            if (isset($metrics['repeat_rate_q_pct'], $metrics['repeat_member_sample'])) {
                $pct = (float) $metrics['repeat_rate_q_pct'];
                $clean = rtrim(rtrim(number_format($pct, 2, ',', ''), '0'), ',');

                return [
                    'human_value' => $clean,
                    'display' => $clean.'%',
                    'source_note' => "Dari {$metrics['repeat_member_sample']} member bertransaksi di POS",
                ];
            }
        }

        // Jumlah pasien baru (Pasien)
        if (str_contains($name, 'pasien baru') && ! KpiFormatHelper::isPercentUom($uom) && ! KpiFormatHelper::isRupiahUom($uom)) {
            $val = $isCumulative ? ($metrics['new_patients_cum'] ?? null) : ($metrics['new_patients_q'] ?? null);
            if ($val !== null) {
                return [
                    'human_value' => (string) $val,
                    'display' => number_format($val, 0, ',', '.').' Pasien',
                    'source_note' => 'Terhitung dari registrasi akun pasien di sistem',
                ];
            }
        }

        // Jumlah kunjungan pasien (Kunjungan)
        if (str_contains($name, 'kunjungan') && ! KpiFormatHelper::isPercentUom($uom) && ! KpiFormatHelper::isRupiahUom($uom)) {
            $val = $isCumulative
                ? ($metrics['paid_orders_cum_count'] ?? $metrics['completed_bookings_cum'] ?? null)
                : ($metrics['paid_orders_q_count'] ?? $metrics['completed_bookings_q'] ?? null);
            if ($val !== null) {
                return [
                    'human_value' => (string) $val,
                    'display' => number_format($val, 0, ',', '.').' Kunjungan',
                    'source_note' => 'Terhitung dari kunjungan/transaksi selesai di sistem',
                ];
            }
        }

        // Ulasan baru / rating kepuasan
        if ((str_contains($name, 'ulasan') || str_contains($name, 'review')) && ! KpiFormatHelper::isPercentUom($uom)) {
            $val = $isCumulative ? ($metrics['reviews_cum'] ?? null) : ($metrics['reviews_q'] ?? null);
            if ($val !== null) {
                return [
                    'human_value' => (string) $val,
                    'display' => number_format($val, 0, ',', '.').' Ulasan',
                    'source_note' => 'Terhitung dari ulasan pasien yang masuk di sistem',
                ];
            }
        }

        if ((str_contains($name, 'kepuasan') || str_contains($name, 'rating')) && str_contains(strtolower((string) $uom), 'skor')) {
            if (isset($metrics['avg_rating_q'])) {
                $clean = rtrim(rtrim(number_format((float) $metrics['avg_rating_q'], 2, ',', ''), '0'), ',');

                return [
                    'human_value' => $clean,
                    'display' => $clean.' / 5',
                    'source_note' => 'Rata-rata rating testimoni pasien pada triwulan ini',
                ];
            }
        }

        return null;
    }
}
