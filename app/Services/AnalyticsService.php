<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\MembershipTier;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PointTransaction;
use App\Models\Product;
use App\Models\ProductTransaction;
use App\Models\Treatment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class AnalyticsService
{
    /**
     * Resolve current date range and previous equivalent comparison period.
     *
     * @return array{
     *     current: array{start: Carbon, end: Carbon, label: string},
     *     prior: array{start: Carbon, end: Carbon, label: string},
     *     period: string
     * }
     */
    public function resolveDateRanges(string $period = '30d', ?string $customStart = null, ?string $customEnd = null): array
    {
        $now = Carbon::now();

        switch ($period) {
            case 'today':
                $currentStart = $now->copy()->startOfDay();
                $currentEnd = $now->copy()->endOfDay();
                $currentLabel = 'Hari Ini ('.$now->translatedFormat('d M Y').')';

                $priorStart = $now->copy()->subDay()->startOfDay();
                $priorEnd = $now->copy()->subDay()->endOfDay();
                $priorLabel = 'Kemarin ('.$priorStart->translatedFormat('d M Y').')';
                break;

            case '7d':
                $currentStart = $now->copy()->subDays(6)->startOfDay();
                $currentEnd = $now->copy()->endOfDay();
                $currentLabel = '7 Hari Terakhir ('.$currentStart->translatedFormat('d M').' - '.$currentEnd->translatedFormat('d M Y').')';

                $priorEnd = $currentStart->copy()->subDay()->endOfDay();
                $priorStart = $priorEnd->copy()->subDays(6)->startOfDay();
                $priorLabel = '7 Hari Sebelumnya ('.$priorStart->translatedFormat('d M').' - '.$priorEnd->translatedFormat('d M Y').')';
                break;

            case 'month':
                $currentStart = $now->copy()->startOfMonth();
                $currentEnd = $now->copy()->endOfMonth();
                $currentLabel = 'Bulan Ini ('.$now->translatedFormat('F Y').')';

                $priorStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
                $priorEnd = $now->copy()->subMonthNoOverflow()->endOfMonth();
                $priorLabel = 'Bulan Lalu ('.$priorStart->translatedFormat('F Y').')';
                break;

            case 'last_month':
                $lastMonth = $now->copy()->subMonthNoOverflow();
                $currentStart = $lastMonth->copy()->startOfMonth();
                $currentEnd = $lastMonth->copy()->endOfMonth();
                $currentLabel = 'Bulan Lalu ('.$lastMonth->translatedFormat('F Y').')';

                $priorMonth = $lastMonth->copy()->subMonthNoOverflow();
                $priorStart = $priorMonth->copy()->startOfMonth();
                $priorEnd = $priorMonth->copy()->endOfMonth();
                $priorLabel = '2 Bulan Lalu ('.$priorStart->translatedFormat('F Y').')';
                break;

            case 'year':
                $currentStart = $now->copy()->startOfYear();
                $currentEnd = $now->copy()->endOfYear();
                $currentLabel = 'Tahun Ini ('.$now->format('Y').')';

                $priorStart = $now->copy()->subYear()->startOfYear();
                $priorEnd = $now->copy()->subYear()->endOfYear();
                $priorLabel = 'Tahun Lalu ('.$priorStart->format('Y').')';
                break;

            case 'custom':
                $currentStart = $customStart ? Carbon::parse($customStart)->startOfDay() : $now->copy()->subDays(29)->startOfDay();
                $currentEnd = $customEnd ? Carbon::parse($customEnd)->endOfDay() : $now->copy()->endOfDay();
                if ($currentStart->gt($currentEnd)) {
                    $tmp = $currentStart;
                    $currentStart = $currentEnd->copy()->startOfDay();
                    $currentEnd = $tmp->endOfDay();
                }
                $currentLabel = 'Kustom ('.$currentStart->translatedFormat('d M Y').' - '.$currentEnd->translatedFormat('d M Y').')';

                $diffInDays = max(1, $currentStart->diffInDays($currentEnd) + 1);
                $priorEnd = $currentStart->copy()->subDay()->endOfDay();
                $priorStart = $priorEnd->copy()->subDays($diffInDays - 1)->startOfDay();
                $priorLabel = 'Periode Sebelumnya ('.$priorStart->translatedFormat('d M Y').' - '.$priorEnd->translatedFormat('d M Y').')';
                break;

            case '30d':
            default:
                $period = '30d';
                $currentStart = $now->copy()->subDays(29)->startOfDay();
                $currentEnd = $now->copy()->endOfDay();
                $currentLabel = '30 Hari Terakhir ('.$currentStart->translatedFormat('d M').' - '.$currentEnd->translatedFormat('d M Y').')';

                $priorEnd = $currentStart->copy()->subDay()->endOfDay();
                $priorStart = $priorEnd->copy()->subDays(29)->startOfDay();
                $priorLabel = '30 Hari Sebelumnya ('.$priorStart->translatedFormat('d M').' - '.$priorEnd->translatedFormat('d M Y').')';
                break;
        }

        return [
            'current' => [
                'start' => $currentStart,
                'end' => $currentEnd,
                'label' => $currentLabel,
            ],
            'prior' => [
                'start' => $priorStart,
                'end' => $priorEnd,
                'label' => $priorLabel,
            ],
            'period' => $period,
        ];
    }

    /**
     * Compute delta percentage and trend safely.
     *
     * @return array{
     *     delta: float|int,
     *     pct: float|null,
     *     trend: 'up'|'down'|'neutral',
     *     label: string
     * }
     */
    public function computeGrowth(float|int $current, float|int $previous): array
    {
        $change = $current - $previous;

        if ($previous == 0) {
            return [
                'delta' => $change,
                'pct' => null,
                'trend' => $current > 0 ? 'up' : 'neutral',
                'label' => $current > 0 ? 'Baru' : '0%',
            ];
        }

        $pct = round(($change / abs($previous)) * 100, 1);

        return [
            'delta' => $change,
            'pct' => $pct,
            'trend' => $pct > 0 ? 'up' : ($pct < 0 ? 'down' : 'neutral'),
            'label' => ($pct > 0 ? '+' : '').$pct.'%',
        ];
    }

    /**
     * Get Executive KPI cards with period-over-period comparison.
     */
    public function getExecutiveKpis(Carbon $start, Carbon $end, Carbon $priorStart, Carbon $priorEnd, array $filters = []): array
    {
        // 1. Revenue & Revenue Split
        $curRevenue = $this->calculateRevenue($start, $end, $filters);
        $priorRevenue = $this->calculateRevenue($priorStart, $priorEnd, $filters);
        $revenueGrowth = $this->computeGrowth($curRevenue['total'], $priorRevenue['total']);

        $curTotalRev = (float) $curRevenue['total'];
        $treatmentPct = $curTotalRev > 0 ? round(($curRevenue['treatment'] / $curTotalRev) * 100, 1) : 0.0;
        $productPct = $curTotalRev > 0 ? round(($curRevenue['product'] / $curTotalRev) * 100, 1) : 0.0;

        // 1b. Average Ticket Value (ATV)
        $curTrxCount = $this->countPaidTransactions($start, $end, $filters);
        $priorTrxCount = $this->countPaidTransactions($priorStart, $priorEnd, $filters);
        $curAtv = $curTrxCount > 0 ? round($curTotalRev / $curTrxCount) : 0.0;
        $priorAtv = $priorTrxCount > 0 ? round($priorRevenue['total'] / $priorTrxCount) : 0.0;
        $atvGrowth = $this->computeGrowth($curAtv, $priorAtv);

        // 2. Bookings
        $curBookings = $this->calculateBookingMetrics($start, $end, $filters);
        $priorBookings = $this->calculateBookingMetrics($priorStart, $priorEnd, $filters);
        $bookingGrowth = $this->computeGrowth($curBookings['completed'], $priorBookings['completed']);

        // 3. New Patients
        $curNewPatients = User::where('role', 'customer')
            ->whereBetween('created_at', [$start, $end])
            ->count();
        $priorNewPatients = User::where('role', 'customer')
            ->whereBetween('created_at', [$priorStart, $priorEnd])
            ->count();
        $patientGrowth = $this->computeGrowth($curNewPatients, $priorNewPatients);

        // 4. Points Flow
        $curPoints = $this->calculatePointsFlow($start, $end);
        $priorPoints = $this->calculatePointsFlow($priorStart, $priorEnd);
        $pointsEarnedGrowth = $this->computeGrowth($curPoints['earned'], $priorPoints['earned']);

        // 5. Point Redemptions
        $curRedemptions = PointTransaction::where('direction', 'debit')
            ->whereBetween('created_at', [$start, $end])
            ->count();
        $priorRedemptions = PointTransaction::where('direction', 'debit')
            ->whereBetween('created_at', [$priorStart, $priorEnd])
            ->count();
        $redemptionGrowth = $this->computeGrowth($curRedemptions, $priorRedemptions);

        return [
            'revenue' => [
                'current' => $curRevenue['total'],
                'previous' => $priorRevenue['total'],
                'treatment' => $curRevenue['treatment'],
                'treatment_pct' => $treatmentPct,
                'product' => $curRevenue['product'],
                'product_pct' => $productPct,
                'growth' => $revenueGrowth,
            ],
            'atv' => [
                'current' => $curAtv,
                'previous' => $priorAtv,
                'transactions' => $curTrxCount,
                'growth' => $atvGrowth,
            ],
            'bookings' => [
                'current_completed' => $curBookings['completed'],
                'previous_completed' => $priorBookings['completed'],
                'current_total' => $curBookings['total'],
                'completion_rate' => $curBookings['completion_rate'],
                'growth' => $bookingGrowth,
            ],
            'patients' => [
                'current' => $curNewPatients,
                'previous' => $priorNewPatients,
                'growth' => $patientGrowth,
            ],
            'points' => [
                'earned' => $curPoints['earned'],
                'redeemed' => $curPoints['redeemed'],
                'growth' => $pointsEarnedGrowth,
            ],
            'redemptions' => [
                'used' => $curRedemptions,
                'previous' => $priorRedemptions,
                'growth' => $redemptionGrowth,
            ],
        ];
    }

    /**
     * Count total realized transactions (paid bookings + paid orders).
     */
    public function countPaidTransactions(Carbon $start, Carbon $end, array $filters = []): int
    {
        $serviceType = $filters['service_type'] ?? 'all';
        $patientType = $filters['patient_type'] ?? 'all';
        $totalCount = 0;

        $applyDateAndPatient = function (Builder $query) use ($start, $end, $patientType): void {
            $query->where('payment_status', 'paid')
                ->where(function (Builder $q) use ($start, $end): void {
                    $q->whereBetween('paid_at', [$start, $end])
                        ->orWhere(function (Builder $q2) use ($start, $end): void {
                            $q2->whereNull('paid_at')
                                ->whereBetween('created_at', [$start, $end]);
                        });
                });

            if ($patientType === 'member') {
                $query->whereNotNull('user_id');
            } elseif ($patientType === 'guest') {
                $query->whereNull('user_id');
            }
        };

        $orderQuery = Order::query()->with('items');
        $applyDateAndPatient($orderQuery);
        $paidOrders = $orderQuery->get();

        foreach ($paidOrders as $order) {
            if ($serviceType === 'all') {
                $totalCount++;
            } elseif ($serviceType === 'treatment' && ($order->items->contains(fn (OrderItem $i): bool => $i->isTreatment()) || $order->revenueBreakdown()['treatment'] > 0)) {
                $totalCount++;
            } elseif ($serviceType === 'product' && $order->items->contains(fn (OrderItem $i): bool => $i->isProduct())) {
                $totalCount++;
            }
        }

        if ($serviceType === 'all' || $serviceType === 'treatment') {
            $bookingQuery = Booking::query()
                ->whereNotIn('status', ['cancelled', 'rejected'])
                ->whereDoesntHave('orders', fn (Builder $q) => $q->whereRaw('LOWER(payment_status) = ?', ['paid']));
            $applyDateAndPatient($bookingQuery);
            $totalCount += $bookingQuery->count();
        }

        if ($serviceType === 'all' || $serviceType === 'product') {
            $legacyQuery = ProductTransaction::query();
            $applyDateAndPatient($legacyQuery);
            $totalCount += $legacyQuery->count();
        }

        return $totalCount;
    }

    /**
     * Calculate realized revenue from POS orders, standalone bookings, and legacy product transactions.
     *
     * @return array{total: float, treatment: float, product: float}
     */
    public function calculateRevenue(Carbon $start, Carbon $end, array $filters = []): array
    {
        $serviceType = $filters['service_type'] ?? 'all';
        $patientType = $filters['patient_type'] ?? 'all';

        $applyDateAndPatient = function (Builder $query) use ($start, $end, $patientType): void {
            $query->where('payment_status', 'paid')
                ->where(function (Builder $q) use ($start, $end): void {
                    $q->whereBetween('paid_at', [$start, $end])
                        ->orWhere(function (Builder $q2) use ($start, $end): void {
                            $q2->whereNull('paid_at')
                                ->whereBetween('created_at', [$start, $end]);
                        });
                });

            if ($patientType === 'member') {
                $query->whereNotNull('user_id');
            } elseif ($patientType === 'guest') {
                $query->whereNull('user_id');
            }
        };

        $treatmentRevenue = 0.0;
        $productRevenue = 0.0;

        $orderQuery = Order::query()->with('items');
        $applyDateAndPatient($orderQuery);
        foreach ($orderQuery->get() as $order) {
            $breakdown = $order->revenueBreakdown();
            if ($serviceType === 'all' || $serviceType === 'treatment') {
                $treatmentRevenue += $breakdown['treatment'];
            }
            if ($serviceType === 'all' || $serviceType === 'product') {
                $productRevenue += $breakdown['product'];
            }
        }

        if ($serviceType === 'all' || $serviceType === 'treatment') {
            $bookingQuery = Booking::query()
                ->whereNotIn('status', ['cancelled', 'rejected'])
                ->whereDoesntHave('orders', fn (Builder $q) => $q->whereRaw('LOWER(payment_status) = ?', ['paid']));
            $applyDateAndPatient($bookingQuery);
            $treatmentRevenue += (float) $bookingQuery->sum('price');
        }

        if ($serviceType === 'all' || $serviceType === 'product') {
            $legacyQuery = ProductTransaction::query();
            $applyDateAndPatient($legacyQuery);
            $productRevenue += (float) $legacyQuery->sum('total_price');
        }

        return [
            'total' => $treatmentRevenue + $productRevenue,
            'treatment' => $treatmentRevenue,
            'product' => $productRevenue,
        ];
    }

    /**
     * Calculate booking counts and status breakdowns.
     */
    public function calculateBookingMetrics(Carbon $start, Carbon $end, array $filters = []): array
    {
        $query = Booking::whereBetween('created_at', [$start, $end]);

        if (! empty($filters['patient_type']) && $filters['patient_type'] !== 'all') {
            if ($filters['patient_type'] === 'member') {
                $query->whereNotNull('user_id');
            } elseif ($filters['patient_type'] === 'guest') {
                $query->whereNull('user_id');
            }
        }

        $total = $query->count();
        $completed = (clone $query)->where('status', 'completed')->count();
        $confirmed = (clone $query)->where('status', 'confirmed')->count();
        $pending = (clone $query)->where('status', 'pending')->count();
        $cancelled = (clone $query)->where('status', 'cancelled')->count();
        $rejected = (clone $query)->where('status', 'rejected')->count();

        $completionRate = $total > 0 ? round(($completed / $total) * 100, 1) : 0.0;
        $cancellationRate = $total > 0 ? round(($cancelled / $total) * 100, 1) : 0.0;

        return [
            'total' => $total,
            'completed' => $completed,
            'confirmed' => $confirmed,
            'pending' => $pending,
            'cancelled' => $cancelled,
            'rejected' => $rejected,
            'completion_rate' => $completionRate,
            'cancellation_rate' => $cancellationRate,
        ];
    }

    /**
     * Calculate points flow (earned vs redeemed).
     */
    public function calculatePointsFlow(Carbon $start, Carbon $end): array
    {
        $earned = (int) PointTransaction::where('direction', 'credit')
            ->whereBetween('created_at', [$start, $end])
            ->sum('amount');

        $redeemed = (int) PointTransaction::where('direction', 'debit')
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('COALESCE(SUM(ABS(amount)), 0) as abs_total')
            ->value('abs_total');

        return [
            'earned' => $earned,
            'redeemed' => $redeemed,
        ];
    }

    /**
     * Detailed Booking & Operational Insights.
     */
    public function getBookingOperationalInsights(Carbon $start, Carbon $end, array $filters = []): array
    {
        $metrics = $this->calculateBookingMetrics($start, $end, $filters);

        // Cancellation breakdown reasons
        $cancellationReasons = Booking::whereBetween('created_at', [$start, $end])
            ->where('status', 'cancelled')
            ->whereNotNull('cancellation_reason')
            ->where('cancellation_reason', '!=', '')
            ->selectRaw('cancellation_reason, COUNT(*) as count')
            ->groupBy('cancellation_reason')
            ->orderByDesc('count')
            ->take(4)
            ->get();

        // Reschedule stats
        $rescheduleCount = Booking::whereBetween('created_at', [$start, $end])
            ->where(function (Builder $q) {
                $q->whereNotNull('reschedule_status')
                    ->orWhereNotNull('reschedule_requested_date');
            })
            ->count();

        $rescheduleApproved = Booking::whereBetween('created_at', [$start, $end])
            ->where('reschedule_status', 'approved')
            ->count();

        // Upcoming Pipeline: future bookings (booking_date > today)
        $today = Carbon::today()->toDateString();
        $upcomingPipeline = Booking::where('booking_date', '>', $today)
            ->whereIn('status', ['confirmed', 'pending'])
            ->count();

        // Bookings without assigned team member
        $unassignedStaffCount = Booking::whereBetween('created_at', [$start, $end])
            ->whereNull('team_member_id')
            ->count();

        return [
            'metrics' => $metrics,
            'cancellation_reasons' => $cancellationReasons,
            'reschedule_count' => $rescheduleCount,
            'reschedule_approved' => $rescheduleApproved,
            'upcoming_pipeline' => $upcomingPipeline,
            'unassigned_staff_count' => $unassignedStaffCount,
        ];
    }

    /**
     * Schedule Patterns (Peak Days & Hours).
     */
    public function getSchedulePatterns(Carbon $start, Carbon $end, array $filters = []): array
    {
        $bookings = Booking::whereBetween('booking_date', [$start->toDateString(), $end->toDateString()])
            ->where('status', 'completed')
            ->get(['id', 'booking_date', 'booking_time', 'duration_minutes']);

        // Days of week distribution (Senin - Minggu)
        $daysMap = [
            1 => ['label' => 'Senin', 'count' => 0],
            2 => ['label' => 'Selasa', 'count' => 0],
            3 => ['label' => 'Rabu', 'count' => 0],
            4 => ['label' => 'Kamis', 'count' => 0],
            5 => ['label' => 'Jumat', 'count' => 0],
            6 => ['label' => 'Sabtu', 'count' => 0],
            7 => ['label' => 'Minggu', 'count' => 0],
        ];

        // Hours distribution
        $timeSlots = [
            '09:00 - 11:00' => 0,
            '11:00 - 13:00' => 0,
            '13:00 - 15:00' => 0,
            '15:00 - 17:00' => 0,
            '17:00 - 19:00' => 0,
            '> 19:00' => 0,
        ];

        // Keep the day and time dimensions connected so the dashboard can
        // show the actual busy combinations, not only two independent totals.
        $heatmap = [];
        foreach ($daysMap as $dayNumber => $day) {
            $heatmap[$dayNumber] = [
                'label' => $day['label'],
                'cells' => array_fill_keys(array_keys($timeSlots), 0),
                'total' => 0,
            ];
        }

        $totalDuration = 0;
        $totalWithDuration = 0;

        foreach ($bookings as $bookingRow) {
            if ($bookingRow->booking_date) {
                $dayOfWeek = $bookingRow->booking_date->dayOfWeekIso; // 1 (Mon) to 7 (Sun)
                if (isset($daysMap[$dayOfWeek])) {
                    $daysMap[$dayOfWeek]['count']++;
                }
            }

            if ($bookingRow->booking_time) {
                $hour = (int) substr((string) $bookingRow->booking_time, 0, 2);
                $slot = null;
                if ($hour >= 9 && $hour < 11) {
                    $slot = '09:00 - 11:00';
                } elseif ($hour >= 11 && $hour < 13) {
                    $slot = '11:00 - 13:00';
                } elseif ($hour >= 13 && $hour < 15) {
                    $slot = '13:00 - 15:00';
                } elseif ($hour >= 15 && $hour < 17) {
                    $slot = '15:00 - 17:00';
                } elseif ($hour >= 17 && $hour < 19) {
                    $slot = '17:00 - 19:00';
                } elseif ($hour >= 19) {
                    $slot = '> 19:00';
                }

                if ($slot !== null) {
                    $timeSlots[$slot]++;

                    if ($bookingRow->booking_date) {
                        $dayOfWeek = $bookingRow->booking_date->dayOfWeekIso;
                        if (isset($heatmap[$dayOfWeek])) {
                            $heatmap[$dayOfWeek]['cells'][$slot]++;
                            $heatmap[$dayOfWeek]['total']++;
                        }
                    }
                }
            }

            if ($bookingRow->duration_minutes && $bookingRow->duration_minutes > 0) {
                $totalDuration += $bookingRow->duration_minutes;
                $totalWithDuration++;
            }
        }

        $avgDuration = $totalWithDuration > 0 ? round($totalDuration / $totalWithDuration) : 45;

        // Find max values for percentage visual bars
        $maxDayCount = max(1, ...array_column($daysMap, 'count'));
        foreach ($daysMap as &$day) {
            $day['percentage'] = (int) round(($day['count'] / $maxDayCount) * 100);
        }
        unset($day);

        $maxHourCount = max(1, ...array_values($timeSlots));
        $hoursFormatted = [];
        foreach ($timeSlots as $slot => $count) {
            $hoursFormatted[] = [
                'slot' => $slot,
                'count' => $count,
                'percentage' => (int) round(($count / $maxHourCount) * 100),
            ];
        }

        $maxDayVal = max(0, ...array_column($daysMap, 'count'));
        $peakDays = $maxDayVal > 0
            ? array_values(array_map(
                static fn (array $day): string => $day['label'],
                array_filter($daysMap, static fn (array $day): bool => $day['count'] === $maxDayVal)
            ))
            : [];

        $maxHourVal = max(0, ...array_values($timeSlots));
        $peakHours = $maxHourVal > 0
            ? array_values(array_keys(array_filter($timeSlots, static fn (int $count): bool => $count === $maxHourVal)))
            : [];

        $maxHeatmapVal = 0;
        foreach ($heatmap as $day) {
            $maxHeatmapVal = max($maxHeatmapVal, ...array_values($day['cells']));
        }

        $peakCombinations = [];
        if ($maxHeatmapVal > 0) {
            foreach ($heatmap as $day) {
                foreach ($day['cells'] as $slot => $count) {
                    if ($count === $maxHeatmapVal) {
                        $peakCombinations[] = [
                            'label' => $day['label'].' • '.$slot,
                            'count' => $count,
                        ];
                    }
                }
            }
        }

        $peakDay = $peakDays[0] ?? null;
        $peakHour = $peakHours[0] ?? null;

        return [
            'days' => array_values($daysMap),
            'hours' => $hoursFormatted,
            'heatmap' => array_values($heatmap),
            'heatmap_max' => $maxHeatmapVal,
            'avg_duration' => $avgDuration,
            'total_completed_analyzed' => $bookings->count(),
            'peak_day' => $peakDay,
            'peak_days' => $peakDays,
            'peak_day_count' => $maxDayVal,
            'peak_hour' => $peakHour,
            'peak_hours' => $peakHours,
            'peak_hour_count' => $maxHourVal,
            'peak_combinations' => $peakCombinations,
            'peak_combination_count' => $maxHeatmapVal,
        ];
    }

    /**
     * Top Treatments and Products Analysis.
     */
    public function getProductAndTreatmentInsights(Carbon $start, Carbon $end, array $filters = []): array
    {
        // 1. Top 5 Treatments
        $topTreatments = Treatment::with('category')
            ->withCount(['bookings as completed_count' => function ($q) use ($start, $end): void {
                $q->where('status', 'completed')
                    ->whereBetween('booking_date', [$start->toDateString(), $end->toDateString()]);
            }])
            ->withSum(['bookings as total_revenue' => function ($q) use ($start, $end): void {
                $q->where('status', 'completed')
                    ->whereBetween('booking_date', [$start->toDateString(), $end->toDateString()]);
            }], 'price')
            ->orderByDesc('completed_count')
            ->take(5)
            ->get();

        // 2. Top 5 Products sold (Prioritize POS Orders, fallback to legacy)
        $topOrderItems = OrderItem::where('item_type', 'product')
            ->whereHas('order', function (Builder $q) use ($start, $end) {
                $q->where('payment_status', 'paid')
                    ->where(function (Builder $query) use ($start, $end) {
                        $query->whereBetween('paid_at', [$start, $end])
                            ->orWhere(function (Builder $q2) use ($start, $end) {
                                $q2->whereNull('paid_at')
                                    ->whereBetween('created_at', [$start, $end]);
                            });
                    });
            })
            ->selectRaw('item_id, SUM(quantity) as total_qty, SUM(subtotal) as total_sales')
            ->groupBy('item_id')
            ->orderByDesc('total_qty')
            ->take(5)
            ->get();

        $topProducts = [];
        if ($topOrderItems->isNotEmpty()) {
            foreach ($topOrderItems as $item) {
                $product = Product::find($item->item_id);
                if ($product) {
                    $topProducts[] = [
                        'name' => $product->name,
                        'price' => $product->price,
                        'total_qty' => (int) $item->total_qty,
                        'total_sales' => (float) $item->total_sales,
                        'stock' => $product->stock ?? 0,
                    ];
                }
            }
        } else {
            // Fallback to legacy product_transactions
            $topProductTransactions = ProductTransaction::where('payment_status', 'paid')
                ->where(function (Builder $query) use ($start, $end) {
                    $query->whereBetween('paid_at', [$start, $end])
                        ->orWhere(function (Builder $q2) use ($start, $end) {
                            $q2->whereNull('paid_at')
                                ->whereBetween('created_at', [$start, $end]);
                        });
                })
                ->selectRaw('item_id, SUM(quantity) as total_qty, SUM(total_price) as total_sales')
                ->groupBy('item_id')
                ->orderByDesc('total_qty')
                ->take(5)
                ->get();

            foreach ($topProductTransactions as $pt) {
                $product = Product::find($pt->item_id);
                if ($product) {
                    $topProducts[] = [
                        'name' => $product->name,
                        'price' => $product->price,
                        'total_qty' => (int) $pt->total_qty,
                        'total_sales' => (float) $pt->total_sales,
                        'stock' => $product->stock ?? 0,
                    ];
                }
            }
        }

        // 3. Low stock alert (snapshot today: products with stock <= 5)
        $lowStockProducts = Product::active()
            ->where('stock', '<=', 5)
            ->orderBy('stock')
            ->take(5)
            ->get(['id', 'name', 'stock', 'normal_price']);

        return [
            'top_treatments' => $topTreatments,
            'top_products' => $topProducts,
            'low_stock_products' => $lowStockProducts,
        ];
    }

    /**
     * Member Behavior, Retention, and Referral Performance.
     */
    public function getMemberAndReferralInsights(Carbon $start, Carbon $end): array
    {
        $totalCustomers = User::where('role', 'customer')->count();

        // Repeat Patients (Members with >= 2 completed bookings)
        $repeatPatientsCount = User::where('role', 'customer')
            ->has('bookings', '>=', 2)
            ->count();

        $repeatRate = $totalCustomers > 0 ? round(($repeatPatientsCount / $totalCustomers) * 100, 1) : 0.0;

        // Member vs Guest booking split in current period
        $memberBookings = Booking::whereBetween('created_at', [$start, $end])
            ->whereNotNull('user_id')
            ->count();

        $guestBookings = Booking::whereBetween('created_at', [$start, $end])
            ->whereNull('user_id')
            ->count();

        $totalPeriodBookings = $memberBookings + $guestBookings;
        $memberBookingPct = $totalPeriodBookings > 0 ? round(($memberBookings / $totalPeriodBookings) * 100) : 0;
        $guestBookingPct = $totalPeriodBookings > 0 ? (100 - $memberBookingPct) : 0;

        // Referral Performance
        $totalReferredMembers = User::where('role', 'customer')
            ->whereNotNull('referred_by_id')
            ->whereBetween('created_at', [$start, $end])
            ->count();

        $completedReferrals = User::where('role', 'customer')
            ->where('referral_status', 'completed')
            ->whereBetween('referral_reward_awarded_at', [$start, $end])
            ->count();

        $referralPointsAwarded = (int) PointTransaction::where('type', 'referral')
            ->whereBetween('created_at', [$start, $end])
            ->sum('amount');

        return [
            'total_customers' => $totalCustomers,
            'repeat_patients_count' => $repeatPatientsCount,
            'repeat_rate' => $repeatRate,
            'member_bookings' => $memberBookings,
            'guest_bookings' => $guestBookings,
            'member_booking_pct' => $memberBookingPct,
            'guest_booking_pct' => $guestBookingPct,
            'total_referred_members' => $totalReferredMembers,
            'completed_referrals' => $completedReferrals,
            'referral_points_awarded' => $referralPointsAwarded,
        ];
    }

    /**
     * Loyalty Points and Direct Redemption Performance.
     */
    public function getLoyaltyInsights(Carbon $start, Carbon $end): array
    {
        // 1. Current Membership Tier Distribution (Live Snapshot)
        $totalCustomers = max(1, User::where('role', 'customer')->count());
        $tiers = MembershipTier::orderBy('min_lifetime_points', 'asc')->get();
        $tierDistribution = [];

        foreach ($tiers as $tier) {
            $count = User::where('role', 'customer')
                ->where('membership_tier_id', $tier->id)
                ->count();

            $percentage = round(($count / $totalCustomers) * 100);

            $tierDistribution[] = [
                'name' => $tier->name,
                'min_points' => $tier->min_lifetime_points,
                'badge_color' => $tier->badge_color ?? 'amber',
                'count' => $count,
                'percentage' => $percentage,
            ];
        }

        // 2. Point redemptions usage and lifecycle
        $redemptionsUsed = PointTransaction::where('direction', 'debit')
            ->whereBetween('created_at', [$start, $end])
            ->count();

        $pointsInCirculation = (int) User::where('role', 'customer')->sum('available_points');

        // 3. Points burn rate
        $pointsEarned = (int) PointTransaction::where('direction', 'credit')
            ->whereBetween('created_at', [$start, $end])
            ->sum('amount');

        $pointsRedeemed = (int) PointTransaction::where('direction', 'debit')
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('COALESCE(SUM(ABS(amount)), 0) as abs_total')
            ->value('abs_total');

        $redemptionVelocity = $pointsEarned > 0 ? round(($pointsRedeemed / $pointsEarned) * 100, 1) : 0.0;

        return [
            'tier_distribution' => $tierDistribution,
            'points_in_circulation' => $pointsInCirculation,
            'redemptions_used' => $redemptionsUsed,
            'points_earned' => $pointsEarned,
            'points_redeemed' => $pointsRedeemed,
            'redemption_velocity' => $redemptionVelocity,
        ];
    }

    /**
     * Generate visual timeline bars and series based on period duration.
     *
     * @return array<int, array{label: string, revenue: float, prior_revenue: float, bookings: int, prior_bookings: int, height: string}>
     */
    public function getTrendTimeline(
        Carbon $start,
        Carbon $end,
        array $filters = [],
        ?Carbon $priorStart = null,
        ?Carbon $priorEnd = null
    ): array {
        $daysDiff = $start->diffInDays($end) + 1;
        if (! $priorStart || ! $priorEnd) {
            $priorEnd = $start->copy()->subDay()->endOfDay();
            $priorStart = $priorEnd->copy()->subDays($daysDiff - 1)->startOfDay();
        }

        $points = [];
        $maxVal = 1;

        if ($daysDiff <= 7) {
            // Daily breakdown for <= 7 days
            $curr = $start->copy();
            while ($curr->lte($end)) {
                $dayStart = $curr->copy()->startOfDay();
                $dayEnd = $curr->copy()->endOfDay();

                $dayOffset = $start->diffInDays($curr);
                $pDayStart = $priorStart->copy()->addDays($dayOffset)->startOfDay();
                $pDayEnd = $pDayStart->copy()->endOfDay();

                $rev = $this->calculateRevenue($dayStart, $dayEnd, $filters)['total'];
                $priorRev = $this->calculateRevenue($pDayStart, $pDayEnd, $filters)['total'];

                $apts = Booking::where('status', 'completed')
                    ->whereBetween('booking_date', [$dayStart->toDateString(), $dayEnd->toDateString()])
                    ->count();
                $priorApts = Booking::where('status', 'completed')
                    ->whereBetween('booking_date', [$pDayStart->toDateString(), $pDayEnd->toDateString()])
                    ->count();

                if ($rev > $maxVal) {
                    $maxVal = $rev;
                }

                $points[] = [
                    'label' => $curr->translatedFormat('D, d M'),
                    'revenue' => $rev,
                    'prior_revenue' => $priorRev,
                    'bookings' => $apts,
                    'prior_bookings' => $priorApts,
                ];

                $curr->addDay();
            }
        } elseif ($daysDiff <= 45) {
            // Split into 4-6 weekly or semi-weekly buckets
            $bucketDays = (int) ceil($daysDiff / 5);
            $curr = $start->copy();

            while ($curr->lte($end)) {
                $bucketStart = $curr->copy()->startOfDay();
                $bucketEnd = $curr->copy()->addDays($bucketDays - 1)->endOfDay();
                if ($bucketEnd->gt($end)) {
                    $bucketEnd = $end->copy()->endOfDay();
                }

                $bucketOffset = $start->diffInDays($bucketStart);
                $pBucketStart = $priorStart->copy()->addDays($bucketOffset)->startOfDay();
                $pBucketEnd = $pBucketStart->copy()->addDays($bucketDays - 1)->endOfDay();

                $rev = $this->calculateRevenue($bucketStart, $bucketEnd, $filters)['total'];
                $priorRev = $this->calculateRevenue($pBucketStart, $pBucketEnd, $filters)['total'];

                $apts = Booking::where('status', 'completed')
                    ->whereBetween('booking_date', [$bucketStart->toDateString(), $bucketEnd->toDateString()])
                    ->count();
                $priorApts = Booking::where('status', 'completed')
                    ->whereBetween('booking_date', [$pBucketStart->toDateString(), $pBucketEnd->toDateString()])
                    ->count();

                if ($rev > $maxVal) {
                    $maxVal = $rev;
                }

                $points[] = [
                    'label' => $bucketStart->translatedFormat('d M').' - '.$bucketEnd->translatedFormat('d M'),
                    'revenue' => $rev,
                    'prior_revenue' => $priorRev,
                    'bookings' => $apts,
                    'prior_bookings' => $priorApts,
                ];

                $curr->addDays($bucketDays);
            }
        } else {
            // Monthly intervals
            $curr = $start->copy()->startOfMonth();
            while ($curr->lte($end)) {
                $monthStart = $curr->copy()->startOfMonth();
                $monthEnd = $curr->copy()->endOfMonth();
                if ($monthStart->lt($start)) {
                    $monthStart = $start->copy()->startOfDay();
                }
                if ($monthEnd->gt($end)) {
                    $monthEnd = $end->copy()->endOfDay();
                }

                $pMonthStart = $monthStart->copy()->subYear();
                $pMonthEnd = $monthEnd->copy()->subYear();

                $rev = $this->calculateRevenue($monthStart, $monthEnd, $filters)['total'];
                $priorRev = $this->calculateRevenue($pMonthStart, $pMonthEnd, $filters)['total'];

                $apts = Booking::where('status', 'completed')
                    ->whereBetween('booking_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                    ->count();
                $priorApts = Booking::where('status', 'completed')
                    ->whereBetween('booking_date', [$pMonthStart->toDateString(), $pMonthEnd->toDateString()])
                    ->count();

                if ($rev > $maxVal) {
                    $maxVal = $rev;
                }

                $points[] = [
                    'label' => $curr->translatedFormat('M Y'),
                    'revenue' => $rev,
                    'prior_revenue' => $priorRev,
                    'bookings' => $apts,
                    'prior_bookings' => $priorApts,
                ];

                $curr->addMonthNoOverflow()->startOfMonth();
            }
        }

        foreach ($points as &$p) {
            $pct = max(12, (int) round(($p['revenue'] / max(1, $maxVal)) * 95));
            $p['height'] = "{$pct}%";
        }
        unset($p);

        return $points;
    }
}
