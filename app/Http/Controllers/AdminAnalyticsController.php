<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminAnalyticsController extends Controller
{
    public function __construct(
        protected AnalyticsService $analyticsService
    ) {}

    /**
     * Display Owner-exclusive business analytics based on live operational database data.
     */
    public function index(Request $request): View
    {
        $period = (string) $request->query('period', '30d');
        $customStart = $request->query('start_date');
        $customEnd = $request->query('end_date');
        $serviceType = (string) $request->query('service_type', 'all');
        $patientType = (string) $request->query('patient_type', 'all');

        $filters = [
            'service_type' => $serviceType,
            'patient_type' => $patientType,
        ];

        $dateRanges = $this->analyticsService->resolveDateRanges($period, $customStart, $customEnd);
        $currentStart = $dateRanges['current']['start'];
        $currentEnd = $dateRanges['current']['end'];
        $priorStart = $dateRanges['prior']['start'];
        $priorEnd = $dateRanges['prior']['end'];

        $kpis = $this->analyticsService->getExecutiveKpis($currentStart, $currentEnd, $priorStart, $priorEnd, $filters);
        $operational = $this->analyticsService->getBookingOperationalInsights($currentStart, $currentEnd, $filters);
        $schedules = $this->analyticsService->getSchedulePatterns($currentStart, $currentEnd, $filters);
        $productsAndTreatments = $this->analyticsService->getProductAndTreatmentInsights($currentStart, $currentEnd, $filters);
        $memberInsights = $this->analyticsService->getMemberAndReferralInsights($currentStart, $currentEnd);
        $loyaltyInsights = $this->analyticsService->getLoyaltyInsights($currentStart, $currentEnd);
        $trendTimeline = $this->analyticsService->getTrendTimeline($currentStart, $currentEnd, $filters, $priorStart, $priorEnd);

        $totalRevenue = (float) ($kpis['revenue']['current'] ?? 0);

        return view('pages.admin.analytics.index', compact(
            'dateRanges',
            'period',
            'filters',
            'kpis',
            'totalRevenue',
            'operational',
            'schedules',
            'productsAndTreatments',
            'memberInsights',
            'loyaltyInsights',
            'trendTimeline'
        ));
    }
}
