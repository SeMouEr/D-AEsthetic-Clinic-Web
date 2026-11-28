<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PointTransaction;
use App\Models\ProductTransaction;
use App\Models\Setting;
use App\Models\User;
use App\Services\Excel\ExcelDocumentService;
use App\Services\Pdf\PdfDocumentService;
use App\Services\Pdf\PdfOptions;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
    private const PERIODS = ['today', '7_days', 'month', 'last_month', 'year', 'custom'];

    public function __construct(
        protected PdfDocumentService $pdfService,
        protected ?ExcelDocumentService $excelService = null
    ) {
        $this->excelService ??= app(ExcelDocumentService::class);
    }

    /**
     * Display operational report dashboard.
     */
    public function index(Request $request): View
    {
        $filters = $this->validateFilters($request);
        $dateRange = $this->resolveDateRange($filters);

        $startDate = $dateRange['start'];
        $endDate = $dateRange['end'];

        $totalBookings = Booking::whereBetween('created_at', [$startDate, $endDate])->count();
        $completedBookings = Booking::where('status', 'completed')
            ->whereBetween('booking_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->count();

        $revSummary = $this->computeRevenueSummary($startDate, $endDate);

        $pointsRedeemed = (int) PointTransaction::where('direction', 'debit')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('COALESCE(SUM(ABS(amount)), 0) as abs_total')
            ->value('abs_total');

        $stats = [
            'total_bookings' => $totalBookings,
            'completed_bookings' => $completedBookings,
            'total_revenue' => $revSummary['total_revenue'],
            'new_customers' => User::where('role', 'customer')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->count(),
            'points_issued' => (int) PointTransaction::where('direction', 'credit')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->sum('amount'),
            'points_redeemed' => $pointsRedeemed,
            'points_discount_total' => $pointsRedeemed * Setting::getPointExchangeRate(),
            'period_label' => $dateRange['label'],
        ];

        $reports = [
            'bookings' => [
                'name' => 'Reservasi Booking',
                'description' => 'Booking, pasien, treatment, jadwal kunjungan, penanggung jawab, status, dan pembayaran.',
                'date_basis' => 'Waktu booking dibuat',
            ],
            'payments' => [
                'name' => 'Pembayaran Treatment & Produk',
                'description' => 'Satu rekap transaksi lunas treatment dan produk, termasuk nominal, metode, serta waktu pembayaran.',
                'date_basis' => 'Waktu pembayaran; memakai waktu transaksi jika waktu pembayaran kosong',
            ],
            'products' => [
                'name' => 'Penjualan Produk',
                'description' => 'Kode transaksi, produk, jumlah, harga satuan, total, customer, dan status pembayaran.',
                'date_basis' => 'Waktu pembayaran; memakai waktu transaksi jika waktu pembayaran kosong',
            ],
            'customers' => [
                'name' => 'Pendaftaran Member',
                'description' => 'Kontak member, tier keanggotaan saat ini, saldo poin, tanggal bergabung, dan status akun.',
                'date_basis' => 'Waktu akun dibuat; tier dan saldo adalah kondisi saat ini',
            ],
            'points' => [
                'name' => 'Mutasi Poin',
                'description' => 'Buku besar kredit/debit poin, customer, jenis mutasi, keterangan, dan petugas.',
                'date_basis' => 'Waktu mutasi dicatat',
            ],
            'point_redemptions' => [
                'name' => 'Penukaran Poin (Potongan Tunai)',
                'description' => 'Rekapitulasi penukaran poin langsung ke potongan uang pada transaksi booking dan kasir.',
                'date_basis' => 'Waktu penukaran poin dicatat',
            ],
        ];

        return view('pages.admin.reports.index', [
            'stats' => $stats,
            'period' => $filters['period'],
            'startDate' => $startDate,
            'endDate' => $endDate,
            'reports' => $reports,
        ]);
    }

    /**
     * Export a filtered report as an Excel (.xlsx) or CSV file.
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validateFilters($request, true);
        $dateRange = $this->resolveDateRange($filters);
        $type = $filters['type'];
        $format = strtolower((string) $request->query('format', 'csv'));

        if ($type === 'all' || $type === 'comprehensive') {
            $format = 'xlsx';
        }

        if ($format === 'xlsx' || $format === 'excel') {
            $spreadsheet = $this->buildExcelReport($type, $dateRange);
            $filename = sprintf(
                'laporan_%s_%s_%s',
                $type === 'all' || $type === 'comprehensive' ? 'rekap_menyeluruh_klinik' : $type,
                $dateRange['start']->format('Y-m-d'),
                $dateRange['end']->format('Y-m-d'),
            );

            return $this->excelService->downloadResponse($spreadsheet, $filename);
        }

        $filename = sprintf(
            'laporan_%s_%s_%s.csv',
            $type,
            $dateRange['start']->format('Y-m-d'),
            $dateRange['end']->format('Y-m-d'),
        );

        return response()->streamDownload(
            function () use ($type, $dateRange): void {
                $handle = fopen('php://output', 'w');
                fwrite($handle, "\xEF\xBB\xBF");

                try {
                    match ($type) {
                        'bookings' => $this->writeBookingsCsv($handle, $dateRange['start'], $dateRange['end']),
                        'payments' => $this->writePaymentsCsv($handle, $dateRange['start'], $dateRange['end']),
                        'products' => $this->writeProductsCsv($handle, $dateRange['start'], $dateRange['end']),
                        'customers' => $this->writeCustomersCsv($handle, $dateRange['start'], $dateRange['end']),
                        'points' => $this->writePointsCsv($handle, $dateRange['start'], $dateRange['end']),
                        'point_redemptions' => $this->writePointRedemptionsCsv($handle, $dateRange['start'], $dateRange['end']),
                    };
                } finally {
                    fclose($handle);
                }
            },
            $filename,
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    /**
     * Download sales & revenue report as official PDF document.
     */
    public function downloadSalesPdf(Request $request): Response
    {
        $filters = $this->validateFilters($request, false);
        $dateRange = $this->resolveDateRange($filters);
        $startDate = $dateRange['start'];
        $endDate = $dateRange['end'];

        $revSummary = $this->computeRevenueSummary($startDate, $endDate);
        $paymentsList = $this->getPaymentReportRows($startDate, $endDate, true)->values()->all();

        $bookingRevenue = $revSummary['treatment_revenue'];
        $productRevenue = $revSummary['product_revenue'];
        $totalRevenue = $revSummary['total_revenue'];
        $totalCount = count($paymentsList);

        $options = new PdfOptions(
            paper: 'a4',
            orientation: 'landscape',
            filename: sprintf('laporan-penjualan-%s-%s.pdf', $startDate->format('Y-m-d'), $endDate->format('Y-m-d')),
            mode: 'stream',
            watermark: null,
            showPageNumbers: true,
        );

        $data = [
            'title' => 'Laporan Penjualan & Pendapatan',
            'documentTitle' => 'LAPORAN PENJUALAN & PENDAPATAN',
            'subtitle' => 'Rekapitulasi Pembayaran Treatment Medis dan Produk Skincare',
            'periodText' => $dateRange['label'],
            'totalRevenue' => $totalRevenue,
            'bookingRevenue' => $bookingRevenue,
            'productRevenue' => $productRevenue,
            'totalCount' => $totalCount,
            'dateRangeLabel' => $dateRange['label'],
            'payments' => $paymentsList,
        ];

        return $this->pdfService->render('pdf.reports.sales', $data, $options, $request);
    }

    /**
     * Download operational report as official PDF document.
     */
    public function downloadPdf(Request $request): Response
    {
        $type = (string) $request->query('type', 'comprehensive');

        return match ($type) {
            'bookings' => $this->downloadBookingsPdf($request),
            'payments' => $this->downloadSalesPdf($request),
            'products' => $this->downloadProductsPdf($request),
            'customers' => $this->downloadCustomersPdf($request),
            'points' => $this->downloadPointsPdf($request),
            'point_redemptions' => $this->downloadPointRedemptionsPdf($request),
            default => $this->downloadComprehensivePdf($request),
        };
    }

    protected function downloadComprehensivePdf(Request $request): Response
    {
        $filters = $this->validateFilters($request, false);
        $dateRange = $this->resolveDateRange($filters);
        $startDate = $dateRange['start'];
        $endDate = $dateRange['end'];

        $totalBookings = Booking::whereBetween('created_at', [$startDate, $endDate])->count();
        $completedBookings = Booking::where('status', 'completed')
            ->whereBetween('booking_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->count();
        $confirmedBookings = Booking::where('status', 'confirmed')
            ->whereBetween('booking_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->count();
        $pendingBookings = Booking::where('status', 'pending')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();
        $cancelledBookings = Booking::whereIn('status', ['cancelled', 'rejected'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        $revSummary = $this->computeRevenueSummary($startDate, $endDate);
        $bookingRevenue = $revSummary['treatment_revenue'];
        $bookingPaidCount = $revSummary['treatment_paid_count'];
        $productRevenue = $revSummary['product_revenue'];
        $productPaidCount = $revSummary['product_paid_count'];
        $totalRevenue = $revSummary['total_revenue'];

        $newCustomers = User::where('role', 'customer')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        $pointsIssued = (int) PointTransaction::where('direction', 'credit')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->sum('amount');

        $pointsRedeemed = (int) PointTransaction::where('direction', 'debit')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('COALESCE(SUM(ABS(amount)), 0) as abs_total')
            ->value('abs_total');

        $exchangeRate = Setting::getPointExchangeRate();
        $pointsDiscountTotal = $pointsRedeemed * $exchangeRate;

        $options = new PdfOptions(
            paper: 'a4',
            orientation: 'landscape',
            filename: sprintf('laporan-eksekutif-klinik-%s-%s.pdf', $startDate->format('Y-m-d'), $endDate->format('Y-m-d')),
            mode: 'stream',
            watermark: null,
            showPageNumbers: true,
        );

        $data = [
            'title' => 'Laporan Eksekutif Performa Klinik',
            'documentTitle' => 'LAPORAN EKSEKUTIF OPERASIONAL KLINIK',
            'subtitle' => 'Ringkasan Komprehensif Finansial, Reservasi, dan Loyalitas Pasien',
            'periodText' => $dateRange['label'],
            'totalRevenue' => $totalRevenue,
            'bookingRevenue' => $bookingRevenue,
            'productRevenue' => $productRevenue,
            'bookingPaidCount' => $bookingPaidCount,
            'productPaidCount' => $productPaidCount,
            'totalBookings' => $totalBookings,
            'completedBookings' => $completedBookings,
            'confirmedBookings' => $confirmedBookings,
            'pendingBookings' => $pendingBookings,
            'cancelledBookings' => $cancelledBookings,
            'newCustomers' => $newCustomers,
            'pointsIssued' => $pointsIssued,
            'pointsRedeemed' => $pointsRedeemed,
            'pointsDiscountTotal' => $pointsDiscountTotal,
            'exchangeRate' => $exchangeRate,
        ];

        return $this->pdfService->render('pdf.reports.comprehensive', $data, $options, $request);
    }

    protected function downloadBookingsPdf(Request $request): Response
    {
        $filters = $this->validateFilters($request, false);
        $dateRange = $this->resolveDateRange($filters);
        $startDate = $dateRange['start'];
        $endDate = $dateRange['end'];

        $bookings = Booking::with(['user', 'item', 'items', 'teamMember'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('id', 'desc')
            ->get();

        $totalPrice = (float) $bookings->sum('price');

        $options = new PdfOptions(
            paper: 'a4',
            orientation: 'landscape',
            filename: sprintf('laporan-reservasi-booking-%s-%s.pdf', $startDate->format('Y-m-d'), $endDate->format('Y-m-d')),
            mode: 'stream',
            watermark: null,
            showPageNumbers: true,
        );

        $data = [
            'title' => 'Laporan Reservasi Booking Pasien',
            'documentTitle' => 'LAPORAN RESERVASI BOOKING PASIEN',
            'subtitle' => 'Daftar Booking Medis, Status Kehadiran, dan Tindakan Klinik',
            'periodText' => $dateRange['label'],
            'bookings' => $bookings,
            'totalPrice' => $totalPrice,
        ];

        return $this->pdfService->render('pdf.reports.bookings', $data, $options, $request);
    }

    protected function downloadProductsPdf(Request $request): Response
    {
        $filters = $this->validateFilters($request, false);
        $dateRange = $this->resolveDateRange($filters);
        $startDate = $dateRange['start'];
        $endDate = $dateRange['end'];

        $transactions = $this->getProductSalesRows($startDate, $endDate, true);

        $totalQuantity = (int) $transactions->sum('quantity');
        $totalAmount = (float) $transactions->sum('total_price');

        $options = new PdfOptions(
            paper: 'a4',
            orientation: 'landscape',
            filename: sprintf('laporan-penjualan-produk-%s-%s.pdf', $startDate->format('Y-m-d'), $endDate->format('Y-m-d')),
            mode: 'stream',
            watermark: null,
            showPageNumbers: true,
        );

        $data = [
            'title' => 'Laporan Penjualan Produk Retail & Skincare',
            'documentTitle' => 'LAPORAN PENJUALAN PRODUK RETAIL & SKINCARE',
            'subtitle' => 'Rekapitulasi Transaksi Kasir, Resep Skincare, dan Farmasi Klinik',
            'periodText' => $dateRange['label'],
            'transactions' => $transactions,
            'totalQuantity' => $totalQuantity,
            'totalAmount' => $totalAmount,
        ];

        return $this->pdfService->render('pdf.reports.products', $data, $options, $request);
    }

    protected function downloadCustomersPdf(Request $request): Response
    {
        $filters = $this->validateFilters($request, false);
        $dateRange = $this->resolveDateRange($filters);
        $startDate = $dateRange['start'];
        $endDate = $dateRange['end'];

        $customers = User::where('role', 'customer')
            ->with('membershipTier')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('id', 'desc')
            ->get();

        $totalAvailablePoints = (int) $customers->sum('available_points');
        $totalLifetimePoints = (int) $customers->sum('lifetime_points');

        $options = new PdfOptions(
            paper: 'a4',
            orientation: 'landscape',
            filename: sprintf('laporan-pendaftaran-member-%s-%s.pdf', $startDate->format('Y-m-d'), $endDate->format('Y-m-d')),
            mode: 'stream',
            watermark: null,
            showPageNumbers: true,
        );

        $data = [
            'title' => 'Laporan Pendaftaran & Member Pasien',
            'documentTitle' => 'LAPORAN PENDAFTARAN & STATUS MEMBER KLINIK',
            'subtitle' => 'Database Pasien Terdaftar, Status Keanggotaan, dan Akumulasi Poin',
            'periodText' => $dateRange['label'],
            'customers' => $customers,
            'totalAvailablePoints' => $totalAvailablePoints,
            'totalLifetimePoints' => $totalLifetimePoints,
        ];

        return $this->pdfService->render('pdf.reports.customers', $data, $options, $request);
    }

    protected function downloadPointsPdf(Request $request): Response
    {
        $filters = $this->validateFilters($request, false);
        $dateRange = $this->resolveDateRange($filters);
        $startDate = $dateRange['start'];
        $endDate = $dateRange['end'];

        $transactions = PointTransaction::with('user')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('id', 'desc')
            ->get();

        $totalCredit = (int) $transactions->where('direction', 'credit')->sum('amount');
        $totalDebit = (int) $transactions->where('direction', 'debit')->sum(fn (PointTransaction $t): int => abs((int) $t->amount));

        $options = new PdfOptions(
            paper: 'a4',
            orientation: 'landscape',
            filename: sprintf('laporan-mutasi-poin-%s-%s.pdf', $startDate->format('Y-m-d'), $endDate->format('Y-m-d')),
            mode: 'stream',
            watermark: null,
            showPageNumbers: true,
        );

        $data = [
            'title' => 'Laporan Mutasi Poin Loyalitas Pasien',
            'documentTitle' => 'LAPORAN BUKU BESAR MUTASI POIN LOYALITAS',
            'subtitle' => 'Rekapitulasi Kredit Poin Reward dan Debit Penggunaan Poin',
            'periodText' => $dateRange['label'],
            'transactions' => $transactions,
            'totalCredit' => $totalCredit,
            'totalDebit' => $totalDebit,
        ];

        return $this->pdfService->render('pdf.reports.points', $data, $options, $request);
    }

    protected function downloadPointRedemptionsPdf(Request $request): Response
    {
        $filters = $this->validateFilters($request, false);
        $dateRange = $this->resolveDateRange($filters);
        $startDate = $dateRange['start'];
        $endDate = $dateRange['end'];

        $redemptions = PointTransaction::with('user')
            ->where('direction', 'debit')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('id', 'desc')
            ->get();

        $exchangeRate = Setting::getPointExchangeRate();
        $totalRedeemedPoints = (int) $redemptions->sum(fn (PointTransaction $r): int => abs((int) $r->amount));
        $totalDiscountAmount = $totalRedeemedPoints * $exchangeRate;

        $options = new PdfOptions(
            paper: 'a4',
            orientation: 'landscape',
            filename: sprintf('laporan-penukaran-poin-diskon-%s-%s.pdf', $startDate->format('Y-m-d'), $endDate->format('Y-m-d')),
            mode: 'stream',
            watermark: null,
            showPageNumbers: true,
        );

        $data = [
            'title' => 'Laporan Penukaran Poin Diskon Kasir',
            'documentTitle' => 'LAPORAN PENUKARAN POIN KE DISKON TUNAI',
            'subtitle' => 'Daftar Pemakaian Poin Reward Sebagai Potongan Transaksi Kasir & Booking',
            'periodText' => $dateRange['label'],
            'redemptions' => $redemptions,
            'exchangeRate' => $exchangeRate,
            'totalRedeemedPoints' => $totalRedeemedPoints,
            'totalDiscountAmount' => $totalDiscountAmount,
        ];

        return $this->pdfService->render('pdf.reports.point_redemptions', $data, $options, $request);
    }

    /**
     * Validate shared filters before they are used in queries or filenames.
     *
     * @return array{period: string, start_date?: string, end_date?: string, type?: string}
     */
    private function validateFilters(Request $request, bool $forExport = false): array
    {
        $rules = [
            'period' => ['nullable', Rule::in(self::PERIODS)],
            'start_date' => ['required_if:period,custom', 'nullable', 'date'],
            'end_date' => ['required_if:period,custom', 'nullable', 'date', 'after_or_equal:start_date'],
        ];

        if ($forExport) {
            $rules['type'] = ['nullable', Rule::in([
                'all',
                'comprehensive',
                'bookings',
                'payments',
                'products',
                'customers',
                'points',
                'point_redemptions',
            ])];
        }

        $filters = $request->validate($rules);
        $filters['period'] = $filters['period'] ?? 'month';

        if ($forExport) {
            $filters['type'] = $filters['type'] ?? 'bookings';
        }

        return $filters;
    }

    /**
     * Resolve inclusive date boundaries from validated filters.
     *
     * @param  array{period: string, start_date?: string, end_date?: string}  $filters
     * @return array{start: Carbon, end: Carbon, label: string}
     */
    private function resolveDateRange(array $filters): array
    {
        $today = Carbon::today();

        return match ($filters['period']) {
            'today' => [
                'start' => $today->copy()->startOfDay(),
                'end' => $today->copy()->endOfDay(),
                'label' => 'Hari Ini ('.$today->translatedFormat('d M Y').')',
            ],
            '7_days' => [
                'start' => $today->copy()->subDays(6)->startOfDay(),
                'end' => $today->copy()->endOfDay(),
                'label' => '7 Hari Terakhir',
            ],
            'last_month' => [
                'start' => $today->copy()->subMonthNoOverflow()->startOfMonth(),
                'end' => $today->copy()->subMonthNoOverflow()->endOfMonth(),
                'label' => $today->copy()->subMonthNoOverflow()->translatedFormat('F Y'),
            ],
            'year' => [
                'start' => $today->copy()->startOfYear(),
                'end' => $today->copy()->endOfYear(),
                'label' => 'Tahun '.$today->year,
            ],
            'custom' => [
                'start' => Carbon::parse($filters['start_date'])->startOfDay(),
                'end' => Carbon::parse($filters['end_date'])->endOfDay(),
                'label' => 'Periode Kustom',
            ],
            default => [
                'start' => $today->copy()->startOfMonth(),
                'end' => $today->copy()->endOfMonth(),
                'label' => 'Bulan Ini ('.$today->translatedFormat('F Y').')',
            ],
        };
    }

    /**
     * Apply the report's paid-at date basis, falling back to transaction creation.
     *
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    private function paymentDateQuery(Builder $query, Carbon $startDate, Carbon $endDate): Builder
    {
        return $query->where(function (Builder $query) use ($startDate, $endDate): void {
            $query->whereBetween('paid_at', [$startDate, $endDate])
                ->orWhere(function (Builder $query) use ($startDate, $endDate): void {
                    $query->whereNull('paid_at')
                        ->whereBetween('created_at', [$startDate, $endDate]);
                });
        });
    }

    private function writeBookingsCsv($handle, Carbon $startDate, Carbon $endDate): void
    {
        $this->writeCsvRow($handle, [
            'Kode Booking',
            'Waktu Booking',
            'Nama Pasien',
            'Email',
            'Telepon',
            'Treatment',
            'Dokter / Beautician',
            'Jadwal Treatment',
            'Jam Treatment',
            'Status Booking',
            'Harga',
            'Status Pembayaran',
            'Metode Pembayaran',
        ]);

        $bookings = Booking::with(['user', 'item', 'teamMember'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('id')
            ->lazyById(500);

        foreach ($bookings as $booking) {
            $this->writeCsvRow($handle, [
                $this->csvText($booking->booking_code),
                $booking->created_at?->format('Y-m-d H:i:s') ?? '',
                $this->csvText($booking->customer_name),
                $this->csvText($booking->customer_email ?? ''),
                $this->csvText($booking->customer_phone),
                $this->csvText($booking->item?->name ?? 'Treatment'),
                $this->csvText($booking->teamMember?->name ?? ''),
                $booking->booking_date?->format('Y-m-d') ?? '',
                $this->csvText($booking->booking_time),
                $this->csvText($booking->status),
                $booking->price,
                $this->csvText($booking->getRawOriginal('payment_status') ?? ''),
                $this->csvText($booking->getRawOriginal('payment_method') ?? ''),
            ]);
        }
    }

    private function writePaymentsCsv($handle, Carbon $startDate, Carbon $endDate): void
    {
        $this->writeCsvRow($handle, [
            'Kode Transaksi / Booking',
            'Jenis',
            'Customer',
            'Layanan / Item',
            'Jumlah',
            'Nominal',
            'Metode Bayar',
            'Status Pembayaran',
            'Waktu Pembayaran',
        ]);

        foreach ($this->getPaymentReportRows($startDate, $endDate) as $row) {
            $this->writeCsvRow($handle, [
                $this->csvText($row['code']),
                $row['type'],
                $this->csvText($row['customer']),
                $this->csvText($row['item']),
                $row['quantity'],
                $row['amount'],
                $this->csvText($row['method']),
                'Lunas',
                $row['paid_at_csv'],
            ]);
        }
    }

    private function writeProductsCsv($handle, Carbon $startDate, Carbon $endDate): void
    {
        $this->writeCsvRow($handle, [
            'Kode Transaksi',
            'Waktu Transaksi',
            'Waktu Pembayaran',
            'Nama Customer',
            'Produk',
            'Jumlah',
            'Harga Satuan',
            'Total',
            'Metode Pembayaran',
            'Status Pembayaran',
            'Kasir',
        ]);

        foreach ($this->getProductSalesRows($startDate, $endDate) as $transaction) {
            $this->writeCsvRow($handle, [
                $this->csvText($transaction->transaction_code),
                $transaction->created_at?->format('Y-m-d H:i:s') ?? '',
                $transaction->paid_at?->format('Y-m-d H:i:s') ?? $transaction->created_at?->format('Y-m-d H:i:s') ?? '',
                $this->csvText($transaction->customer_name),
                $this->csvText($transaction->product_name),
                $transaction->quantity,
                $transaction->unit_price,
                $transaction->total_price,
                $this->csvText($transaction->payment_method),
                $this->csvText($transaction->payment_status),
                $this->csvText($transaction->cashier_name),
            ]);
        }
    }

    private function writeCustomersCsv($handle, Carbon $startDate, Carbon $endDate): void
    {
        $this->writeCsvRow($handle, [
            'ID Member',
            'Nama',
            'Email',
            'Telepon',
            'Tier Saat Ini',
            'Poin Tersedia',
            'Poin Seumur Hidup',
            'Tanggal Bergabung',
            'Waktu Pendaftaran',
            'Status Akun',
        ]);

        $customers = User::where('role', 'customer')
            ->with('membershipTier')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('id')
            ->lazyById(500);

        foreach ($customers as $customer) {
            $this->writeCsvRow($handle, [
                $this->csvText($customer->member_id ?? ''),
                $this->csvText($customer->name),
                $this->csvText($customer->email),
                $this->csvText($customer->phone ?? ''),
                $this->csvText($customer->membershipTier?->name ?? ''),
                $customer->available_points,
                $customer->lifetime_points,
                $customer->joined_at?->format('Y-m-d') ?? '',
                $customer->created_at?->format('Y-m-d H:i:s') ?? '',
                $this->csvText($customer->status),
            ]);
        }
    }

    private function writePointsCsv($handle, Carbon $startDate, Carbon $endDate): void
    {
        $this->writeCsvRow($handle, [
            'ID Transaksi',
            'Member',
            'Nomor Telepon',
            'Arah',
            'Jumlah Poin',
            'Tipe',
            'Keterangan',
            'Tanggal',
            'Diproses Oleh',
        ]);

        $transactions = PointTransaction::with('user')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('id')
            ->lazyById(500);

        foreach ($transactions as $transaction) {
            $this->writeCsvRow($handle, [
                $transaction->id,
                $this->csvText($transaction->user?->name ?? 'Tamu'),
                $this->csvText($transaction->user?->phone ?? ''),
                $this->csvText($transaction->direction),
                $transaction->amount,
                $this->csvText($transaction->type),
                $this->csvText($transaction->description ?? ''),
                $transaction->created_at?->format('Y-m-d H:i:s') ?? '',
                $this->csvText($transaction->created_by ?? 'System'),
            ]);
        }
    }

    private function writePointRedemptionsCsv($handle, Carbon $startDate, Carbon $endDate): void
    {
        $this->writeCsvRow($handle, [
            'Waktu Transaksi',
            'Member / Customer',
            'Email',
            'Nomor Telepon',
            'Poin Digunakan',
            'Nilai Potongan (Rp)',
            'Referensi Transaksi',
            'Keterangan',
        ]);

        $redemptions = PointTransaction::with('user')
            ->where('direction', 'debit')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('id')
            ->lazyById(500);

        $rate = Setting::getPointExchangeRate();
        foreach ($redemptions as $item) {
            $pts = abs((int) $item->amount);
            $this->writeCsvRow($handle, [
                $item->created_at?->format('Y-m-d H:i:s') ?? '',
                $this->csvText($item->user?->name ?? 'Member'),
                $this->csvText($item->user?->email ?? '-'),
                $this->csvText($item->user?->phone ?? '-'),
                $pts,
                $pts * $rate,
                $this->csvText($item->reference_type ?? '-'),
                $this->csvText($item->description ?? '-'),
            ]);
        }
    }

    /**
     * Write one CSV row with an explicit escape parameter for Excel compatibility.
     *
     * @param  array<int, mixed>  $values
     */
    private function writeCsvRow($handle, array $values): void
    {
        fputcsv($handle, $values, ',', '"', '');
    }

    private function csvText(string $value): string
    {
        if (preg_match('/^[\x00-\x20]*(?:[=+@]|-(?=\S))/u', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * Dispatch Excel spreadsheet creation for a given report type.
     */
    protected function buildExcelReport(string $type, array $dateRange): Spreadsheet
    {
        return match ($type) {
            'all', 'comprehensive' => $this->buildMasterExcel($dateRange),
            'bookings' => $this->buildBookingsExcel($dateRange),
            'payments' => $this->buildPaymentsExcel($dateRange),
            'products' => $this->buildProductsExcel($dateRange),
            'customers' => $this->buildCustomersExcel($dateRange),
            'points' => $this->buildPointsExcel($dateRange),
            'point_redemptions' => $this->buildPointRedemptionsExcel($dateRange),
        };
    }

    /**
     * Build comprehensive multi-sheet Excel workbook covering all operational modules.
     */
    protected function buildMasterExcel(array $dateRange): Spreadsheet
    {
        $spreadsheet = $this->excelService->createSpreadsheet('Laporan Rekap Menyeluruh Klinik', 'Ringkasan Eksekutif');
        $sheet = $spreadsheet->getActiveSheet();

        $headerRow = $this->excelService->addClinicHeader(
            $sheet,
            'LAPORAN EKSEKUTIF OPERASIONAL & KEUANGAN KLINIK',
            $dateRange['label'].' ('.$dateRange['start']->format('d/m/Y').' - '.$dateRange['end']->format('d/m/Y').')',
            4
        );

        $startDate = $dateRange['start'];
        $endDate = $dateRange['end'];

        $totalBookings = Booking::whereBetween('created_at', [$startDate, $endDate])->count();
        $completedBookings = Booking::where('status', 'completed')
            ->whereBetween('booking_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->count();

        $revSummary = $this->computeRevenueSummary($startDate, $endDate);
        $bookingRevenue = $revSummary['treatment_revenue'];
        $productRevenue = $revSummary['product_revenue'];
        $totalRevenue = $revSummary['total_revenue'];

        $newCustomers = User::where('role', 'customer')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        $pointsIssued = (int) PointTransaction::where('direction', 'credit')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->sum('amount');

        $pointsRedeemed = (int) PointTransaction::where('direction', 'debit')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('COALESCE(SUM(ABS(amount)), 0) as abs_total')
            ->value('abs_total');

        $pointsDiscountTotal = $pointsRedeemed * Setting::getPointExchangeRate();

        $columns = [
            'No',
            'Indikator Kinerja Utama (KPI)',
            'Pencapaian Periode Ini',
            'Satuan / Keterangan',
        ];

        foreach ($columns as $idx => $name) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}{$headerRow}", $name);
        }
        $this->excelService->styleHeaderRow($sheet, $headerRow, count($columns));

        $kpiRows = [
            ['Total Reservasi Masuk', $totalBookings, 'Booking', ExcelDocumentService::FORMAT_INTEGER],
            ['Treatment Berhasil Selesai', $completedBookings, 'Kunjungan Selesai', ExcelDocumentService::FORMAT_INTEGER],
            ['Pendapatan Treatment Medis', $bookingRevenue, 'Rupiah (IDR)', ExcelDocumentService::FORMAT_CURRENCY],
            ['Pendapatan Produk Skincare', $productRevenue, 'Rupiah (IDR)', ExcelDocumentService::FORMAT_CURRENCY],
            ['Total Omzet Kasir & Transaksi', $totalRevenue, 'Rupiah (IDR)', ExcelDocumentService::FORMAT_CURRENCY],
            ['Pertumbuhan Pasien Baru', $newCustomers, 'Member Terdaftar', ExcelDocumentService::FORMAT_INTEGER],
            ['Poin Reward Diterbitkan', $pointsIssued, 'Poin Kredit', ExcelDocumentService::FORMAT_INTEGER],
            ['Poin Reward Ditukarkan', $pointsRedeemed, 'Poin Debit', ExcelDocumentService::FORMAT_INTEGER],
            ['Total Potongan Nilai Poin', $pointsDiscountTotal, 'Rupiah (IDR)', ExcelDocumentService::FORMAT_CURRENCY],
        ];

        $dataStartRow = $headerRow + 1;
        $currentRow = $dataStartRow;

        foreach ($kpiRows as $idx => $row) {
            $sheet->setCellValue("A{$currentRow}", $idx + 1);
            $sheet->setCellValue("B{$currentRow}", $row[0]);
            $sheet->setCellValue("C{$currentRow}", $row[1]);
            $sheet->setCellValue("D{$currentRow}", $row[2]);

            $sheet->getStyle("C{$currentRow}")->getNumberFormat()->setFormatCode($row[3]);
            $currentRow++;
        }

        $dataEndRow = $currentRow - 1;

        $this->excelService->styleDataRows(
            $sheet,
            $dataStartRow,
            $dataEndRow,
            count($columns),
            [],
            [
                1 => Alignment::HORIZONTAL_CENTER,
                2 => Alignment::HORIZONTAL_LEFT,
                3 => Alignment::HORIZONTAL_RIGHT,
                4 => Alignment::HORIZONTAL_LEFT,
            ]
        );

        $guideStart = $currentRow + 2;
        $sheet->setCellValue("A{$guideStart}", 'DAFTAR LEMBAR KERJA (SHEET) DALAM WORKBOOK INI');
        $sheet->mergeCells("A{$guideStart}:D{$guideStart}");
        $sheet->getStyle("A{$guideStart}")->getFont()->setBold(true)->setSize(11)->getColor()->setARGB('FF1F3D57');

        $sheetList = [
            ['Sheet 1', 'Ringkasan Eksekutif', 'Ikhtisar performa, total omzet, dan KPI klinik'],
            ['Sheet 2', 'Reservasi Booking', 'Rincian jadwal booking dan status kehadiran pasien'],
            ['Sheet 3', 'Pembayaran Transaksi', 'Rekap transaksi kasir lunas untuk treatment dan produk'],
            ['Sheet 4', 'Penjualan Produk', 'Detail penjualan produk skincare, kuantitas, dan kasir'],
            ['Sheet 5', 'Database Member', 'Data pendaftaran pasien baru, tier, dan akumulasi poin'],
            ['Sheet 6', 'Mutasi Poin', 'Buku besar kredit dan debit reward poin pasien'],
            ['Sheet 7', 'Penukaran Poin Diskon', 'Rekap penukaran poin langsung ke potongan uang kasir'],
        ];

        $sRow = $guideStart + 1;
        foreach ($sheetList as $s) {
            $sheet->setCellValue("A{$sRow}", $s[0]);
            $sheet->setCellValue("B{$sRow}", $s[1]);
            $sheet->setCellValue("C{$sRow}", $s[2]);
            $sheet->mergeCells("C{$sRow}:D{$sRow}");
            $sheet->getStyle("A{$sRow}")->getFont()->setBold(true);
            $sheet->getStyle("B{$sRow}")->getFont()->setBold(true);
            $sRow++;
        }

        $this->excelService->autoFitColumns($sheet, count($columns), [
            1 => 8,
            2 => 36,
            3 => 28,
            4 => 28,
        ]);

        $this->buildBookingsExcel($dateRange, $spreadsheet);
        $this->buildPaymentsExcel($dateRange, $spreadsheet);
        $this->buildProductsExcel($dateRange, $spreadsheet);
        $this->buildCustomersExcel($dateRange, $spreadsheet);
        $this->buildPointsExcel($dateRange, $spreadsheet);
        $this->buildPointRedemptionsExcel($dateRange, $spreadsheet);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    protected function buildBookingsExcel(array $dateRange, ?Spreadsheet $existingSpreadsheet = null): Spreadsheet
    {
        $spreadsheet = $existingSpreadsheet ?? $this->excelService->createSpreadsheet('Laporan Reservasi Booking', 'Booking');
        $sheet = $existingSpreadsheet ? $spreadsheet->createSheet() : $spreadsheet->getActiveSheet();
        if ($existingSpreadsheet) {
            $sheet->setTitle('Reservasi Booking');
        }

        $headerRow = $this->excelService->addClinicHeader(
            $sheet,
            'LAPORAN RESERVASI BOOKING PASIEN',
            $dateRange['label'].' ('.$dateRange['start']->format('d/m/Y').' - '.$dateRange['end']->format('d/m/Y').')',
            14
        );

        $columns = [
            'No',
            'Kode Booking',
            'Waktu Reservasi',
            'Nama Pasien',
            'No. Telepon',
            'Email',
            'Treatment / Layanan',
            'Dokter / Beautician',
            'Jadwal Treatment',
            'Jam',
            'Status Booking',
            'Status Bayar',
            'Metode Bayar',
            'Tarif / Biaya',
        ];

        foreach ($columns as $idx => $name) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}{$headerRow}", $name);
        }
        $this->excelService->styleHeaderRow($sheet, $headerRow, count($columns));

        $dataStartRow = $headerRow + 1;
        $currentRow = $dataStartRow;

        $bookings = Booking::with(['user', 'item', 'items', 'teamMember'])
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->orderBy('id')
            ->get();

        if ($bookings->isEmpty()) {
            $sheet->setCellValue("A{$currentRow}", 'Tidak ada data reservasi pada periode ini.');
            $sheet->mergeCells("A{$currentRow}:N{$currentRow}");
            $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getRowDimension($currentRow)->setRowHeight(24);
            $this->excelService->autoFitColumns($sheet, count($columns));

            return $spreadsheet;
        }

        foreach ($bookings as $idx => $apt) {
            $sheet->setCellValue("A{$currentRow}", $idx + 1);
            $sheet->setCellValue("B{$currentRow}", $apt->booking_code);
            $sheet->setCellValue("C{$currentRow}", $apt->created_at?->format('d/m/Y H:i') ?? '-');
            $sheet->setCellValue("D{$currentRow}", $apt->customer_name);
            $sheet->setCellValue("E{$currentRow}", $apt->customer_phone ?: '-');
            $sheet->setCellValue("F{$currentRow}", $apt->customer_email ?: '-');
            $sheet->setCellValue("G{$currentRow}", $apt->treatments_summary ?: ($apt->item?->name ?? 'Treatment'));
            $sheet->setCellValue("H{$currentRow}", $apt->teamMember?->name ?? '-');
            $sheet->setCellValue("I{$currentRow}", $apt->booking_date?->format('d/m/Y') ?? '-');
            $sheet->setCellValue("J{$currentRow}", $apt->booking_time ?: '-');
            $sheet->setCellValue("K{$currentRow}", ucfirst($apt->status));
            $sheet->setCellValue("L{$currentRow}", ucfirst($apt->getRawOriginal('payment_status') ?? '-'));
            $sheet->setCellValue("M{$currentRow}", strtoupper($apt->getRawOriginal('payment_method') ?? '-'));
            $sheet->setCellValue("N{$currentRow}", (float) $apt->price);

            $currentRow++;
        }

        $dataEndRow = $currentRow - 1;

        $this->excelService->styleDataRows(
            $sheet,
            $dataStartRow,
            $dataEndRow,
            count($columns),
            [14 => ExcelDocumentService::FORMAT_CURRENCY],
            [
                1 => Alignment::HORIZONTAL_CENTER,
                2 => Alignment::HORIZONTAL_CENTER,
                3 => Alignment::HORIZONTAL_CENTER,
                4 => Alignment::HORIZONTAL_LEFT,
                5 => Alignment::HORIZONTAL_CENTER,
                6 => Alignment::HORIZONTAL_LEFT,
                7 => Alignment::HORIZONTAL_LEFT,
                8 => Alignment::HORIZONTAL_LEFT,
                9 => Alignment::HORIZONTAL_CENTER,
                10 => Alignment::HORIZONTAL_CENTER,
                11 => Alignment::HORIZONTAL_CENTER,
                12 => Alignment::HORIZONTAL_CENTER,
                13 => Alignment::HORIZONTAL_CENTER,
                14 => Alignment::HORIZONTAL_RIGHT,
            ]
        );

        $this->excelService->addTotalRow(
            $sheet,
            $currentRow,
            1,
            13,
            'TOTAL NILAI BOOKING',
            [14],
            $dataStartRow,
            $dataEndRow,
            count($columns),
            [14 => ExcelDocumentService::FORMAT_CURRENCY]
        );

        $this->excelService->autoFitColumns($sheet, count($columns), [
            1 => 6,
            2 => 18,
            3 => 18,
            4 => 24,
            5 => 16,
            6 => 24,
            7 => 28,
            8 => 20,
            9 => 16,
            10 => 12,
            11 => 18,
            12 => 15,
            13 => 16,
            14 => 18,
        ]);

        return $spreadsheet;
    }

    protected function buildPaymentsExcel(array $dateRange, ?Spreadsheet $existingSpreadsheet = null): Spreadsheet
    {
        $spreadsheet = $existingSpreadsheet ?? $this->excelService->createSpreadsheet('Laporan Pembayaran Kasir', 'Pembayaran');
        $sheet = $existingSpreadsheet ? $spreadsheet->createSheet() : $spreadsheet->getActiveSheet();
        if ($existingSpreadsheet) {
            $sheet->setTitle('Pembayaran Transaksi');
        }

        $headerRow = $this->excelService->addClinicHeader(
            $sheet,
            'LAPORAN TRANSAKSI & PEMBAYARAN KASIR',
            $dateRange['label'].' ('.$dateRange['start']->format('d/m/Y').' - '.$dateRange['end']->format('d/m/Y').')',
            10
        );

        $columns = [
            'No',
            'Kode Transaksi / Booking',
            'Kategori Transaksi',
            'Customer / Pasien',
            'Layanan / Produk',
            'Jumlah (Qty)',
            'Metode Pembayaran',
            'Status Bayar',
            'Waktu Pembayaran',
            'Nominal Terbayar',
        ];

        foreach ($columns as $idx => $name) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}{$headerRow}", $name);
        }
        $this->excelService->styleHeaderRow($sheet, $headerRow, count($columns));

        $dataStartRow = $headerRow + 1;
        $currentRow = $dataStartRow;

        $paymentRows = $this->getPaymentReportRows($dateRange['start'], $dateRange['end']);

        if ($paymentRows->isEmpty()) {
            $sheet->setCellValue("A{$currentRow}", 'Tidak ada data pembayaran pada periode ini.');
            $sheet->mergeCells("A{$currentRow}:J{$currentRow}");
            $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getRowDimension($currentRow)->setRowHeight(24);
            $this->excelService->autoFitColumns($sheet, count($columns));

            return $spreadsheet;
        }

        $no = 1;
        foreach ($paymentRows as $row) {
            $sheet->setCellValue("A{$currentRow}", $no++);
            $sheet->setCellValue("B{$currentRow}", $row['code']);
            $sheet->setCellValue("C{$currentRow}", $row['excel_type']);
            $sheet->setCellValue("D{$currentRow}", $row['customer']);
            $sheet->setCellValue("E{$currentRow}", $row['item']);
            $sheet->setCellValue("F{$currentRow}", (int) $row['quantity']);
            $sheet->setCellValue("G{$currentRow}", strtoupper($row['method'] ?: '-'));
            $sheet->setCellValue("H{$currentRow}", 'Lunas');
            $sheet->setCellValue("I{$currentRow}", $row['paid_at']);
            $sheet->setCellValue("J{$currentRow}", (float) $row['amount']);

            $currentRow++;
        }

        $dataEndRow = $currentRow - 1;

        $this->excelService->styleDataRows(
            $sheet,
            $dataStartRow,
            $dataEndRow,
            count($columns),
            [
                6 => ExcelDocumentService::FORMAT_INTEGER,
                10 => ExcelDocumentService::FORMAT_CURRENCY,
            ],
            [
                1 => Alignment::HORIZONTAL_CENTER,
                2 => Alignment::HORIZONTAL_CENTER,
                3 => Alignment::HORIZONTAL_CENTER,
                4 => Alignment::HORIZONTAL_LEFT,
                5 => Alignment::HORIZONTAL_LEFT,
                6 => Alignment::HORIZONTAL_RIGHT,
                7 => Alignment::HORIZONTAL_CENTER,
                8 => Alignment::HORIZONTAL_CENTER,
                9 => Alignment::HORIZONTAL_CENTER,
                10 => Alignment::HORIZONTAL_RIGHT,
            ]
        );

        $this->excelService->addTotalRow(
            $sheet,
            $currentRow,
            1,
            5,
            'TOTAL PENERIMAAN KASIR',
            [6, 10],
            $dataStartRow,
            $dataEndRow,
            count($columns),
            [
                6 => ExcelDocumentService::FORMAT_INTEGER,
                10 => ExcelDocumentService::FORMAT_CURRENCY,
            ]
        );

        $this->excelService->autoFitColumns($sheet, count($columns), [
            1 => 6,
            2 => 22,
            3 => 16,
            4 => 24,
            5 => 28,
            6 => 12,
            7 => 18,
            8 => 14,
            9 => 18,
            10 => 20,
        ]);

        return $spreadsheet;
    }

    protected function buildProductsExcel(array $dateRange, ?Spreadsheet $existingSpreadsheet = null): Spreadsheet
    {
        $spreadsheet = $existingSpreadsheet ?? $this->excelService->createSpreadsheet('Laporan Penjualan Produk', 'Penjualan Produk');
        $sheet = $existingSpreadsheet ? $spreadsheet->createSheet() : $spreadsheet->getActiveSheet();
        if ($existingSpreadsheet) {
            $sheet->setTitle('Penjualan Produk');
        }

        $headerRow = $this->excelService->addClinicHeader(
            $sheet,
            'LAPORAN PENJUALAN PRODUK RETAIL & SKINCARE',
            $dateRange['label'].' ('.$dateRange['start']->format('d/m/Y').' - '.$dateRange['end']->format('d/m/Y').')',
            12
        );

        $columns = [
            'No',
            'Kode Transaksi',
            'Waktu Transaksi',
            'Waktu Lunas',
            'Nama Customer',
            'Produk Skincare',
            'Jumlah (Qty)',
            'Harga Satuan',
            'Total Penjualan',
            'Metode Pembayaran',
            'Status Bayar',
            'Kasir / Petugas',
        ];

        foreach ($columns as $idx => $name) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}{$headerRow}", $name);
        }
        $this->excelService->styleHeaderRow($sheet, $headerRow, count($columns));

        $dataStartRow = $headerRow + 1;
        $currentRow = $dataStartRow;

        $transactions = $this->getProductSalesRows($dateRange['start'], $dateRange['end']);

        if ($transactions->isEmpty()) {
            $sheet->setCellValue("A{$currentRow}", 'Tidak ada data transaksi produk pada periode ini.');
            $sheet->mergeCells("A{$currentRow}:L{$currentRow}");
            $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getRowDimension($currentRow)->setRowHeight(24);
            $this->excelService->autoFitColumns($sheet, count($columns));

            return $spreadsheet;
        }

        foreach ($transactions as $idx => $trx) {
            $sheet->setCellValue("A{$currentRow}", $idx + 1);
            $sheet->setCellValue("B{$currentRow}", $trx->transaction_code);
            $sheet->setCellValue("C{$currentRow}", $trx->created_at?->format('d/m/Y H:i') ?? '-');
            $sheet->setCellValue("D{$currentRow}", ($trx->paid_at ?? $trx->created_at)?->format('d/m/Y H:i') ?? '-');
            $sheet->setCellValue("E{$currentRow}", $trx->customer_name);
            $sheet->setCellValue("F{$currentRow}", $trx->product_name);
            $sheet->setCellValue("G{$currentRow}", (int) $trx->quantity);
            $sheet->setCellValue("H{$currentRow}", (float) $trx->unit_price);
            $sheet->setCellValue("I{$currentRow}", (float) $trx->total_price);
            $sheet->setCellValue("J{$currentRow}", strtoupper($trx->payment_method ?: '-'));
            $sheet->setCellValue("K{$currentRow}", ucfirst($trx->payment_status ?: 'paid'));
            $sheet->setCellValue("L{$currentRow}", $trx->cashier_name ?: '-');

            $currentRow++;
        }

        $dataEndRow = $currentRow - 1;

        $this->excelService->styleDataRows(
            $sheet,
            $dataStartRow,
            $dataEndRow,
            count($columns),
            [
                7 => ExcelDocumentService::FORMAT_INTEGER,
                8 => ExcelDocumentService::FORMAT_CURRENCY,
                9 => ExcelDocumentService::FORMAT_CURRENCY,
            ],
            [
                1 => Alignment::HORIZONTAL_CENTER,
                2 => Alignment::HORIZONTAL_CENTER,
                3 => Alignment::HORIZONTAL_CENTER,
                4 => Alignment::HORIZONTAL_CENTER,
                5 => Alignment::HORIZONTAL_LEFT,
                6 => Alignment::HORIZONTAL_LEFT,
                7 => Alignment::HORIZONTAL_RIGHT,
                8 => Alignment::HORIZONTAL_RIGHT,
                9 => Alignment::HORIZONTAL_RIGHT,
                10 => Alignment::HORIZONTAL_CENTER,
                11 => Alignment::HORIZONTAL_CENTER,
                12 => Alignment::HORIZONTAL_LEFT,
            ]
        );

        $this->excelService->addTotalRow(
            $sheet,
            $currentRow,
            1,
            6,
            'TOTAL PENJUALAN PRODUK',
            [7, 9],
            $dataStartRow,
            $dataEndRow,
            count($columns),
            [
                7 => ExcelDocumentService::FORMAT_INTEGER,
                9 => ExcelDocumentService::FORMAT_CURRENCY,
            ]
        );

        $this->excelService->autoFitColumns($sheet, count($columns), [
            1 => 6,
            2 => 22,
            3 => 18,
            4 => 18,
            5 => 24,
            6 => 28,
            7 => 12,
            8 => 16,
            9 => 18,
            10 => 18,
            11 => 14,
            12 => 20,
        ]);

        return $spreadsheet;
    }

    protected function buildCustomersExcel(array $dateRange, ?Spreadsheet $existingSpreadsheet = null): Spreadsheet
    {
        $spreadsheet = $existingSpreadsheet ?? $this->excelService->createSpreadsheet('Laporan Data Member', 'Member');
        $sheet = $existingSpreadsheet ? $spreadsheet->createSheet() : $spreadsheet->getActiveSheet();
        if ($existingSpreadsheet) {
            $sheet->setTitle('Database Member');
        }

        $headerRow = $this->excelService->addClinicHeader(
            $sheet,
            'LAPORAN PENDAFTARAN & STATUS MEMBER KLINIK',
            $dateRange['label'].' ('.$dateRange['start']->format('d/m/Y').' - '.$dateRange['end']->format('d/m/Y').')',
            10
        );

        $columns = [
            'No',
            'ID Member',
            'Nama Lengkap',
            'Email',
            'Nomor Telepon',
            'Tier Keanggotaan',
            'Poin Tersedia',
            'Poin Seumur Hidup',
            'Tanggal Bergabung',
            'Status Akun',
        ];

        foreach ($columns as $idx => $name) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}{$headerRow}", $name);
        }
        $this->excelService->styleHeaderRow($sheet, $headerRow, count($columns));

        $dataStartRow = $headerRow + 1;
        $currentRow = $dataStartRow;

        $customers = User::where('role', 'customer')
            ->with('membershipTier')
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->orderBy('id')
            ->get();

        if ($customers->isEmpty()) {
            $sheet->setCellValue("A{$currentRow}", 'Tidak ada member baru pada periode ini.');
            $sheet->mergeCells("A{$currentRow}:J{$currentRow}");
            $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getRowDimension($currentRow)->setRowHeight(24);
            $this->excelService->autoFitColumns($sheet, count($columns));

            return $spreadsheet;
        }

        foreach ($customers as $idx => $customer) {
            $sheet->setCellValue("A{$currentRow}", $idx + 1);
            $sheet->setCellValue("B{$currentRow}", $customer->member_id ?: '-');
            $sheet->setCellValue("C{$currentRow}", $customer->name);
            $sheet->setCellValue("D{$currentRow}", $customer->email);
            $sheet->setCellValue("E{$currentRow}", $customer->phone ?: '-');
            $sheet->setCellValue("F{$currentRow}", $customer->membershipTier?->name ?: 'Member');
            $sheet->setCellValue("G{$currentRow}", (int) $customer->available_points);
            $sheet->setCellValue("H{$currentRow}", (int) $customer->lifetime_points);
            $sheet->setCellValue("I{$currentRow}", $customer->joined_at?->format('d/m/Y') ?? $customer->created_at?->format('d/m/Y') ?? '-');
            $sheet->setCellValue("J{$currentRow}", ucfirst($customer->status));

            $currentRow++;
        }

        $dataEndRow = $currentRow - 1;

        $this->excelService->styleDataRows(
            $sheet,
            $dataStartRow,
            $dataEndRow,
            count($columns),
            [
                7 => ExcelDocumentService::FORMAT_INTEGER,
                8 => ExcelDocumentService::FORMAT_INTEGER,
            ],
            [
                1 => Alignment::HORIZONTAL_CENTER,
                2 => Alignment::HORIZONTAL_CENTER,
                3 => Alignment::HORIZONTAL_LEFT,
                4 => Alignment::HORIZONTAL_LEFT,
                5 => Alignment::HORIZONTAL_CENTER,
                6 => Alignment::HORIZONTAL_CENTER,
                7 => Alignment::HORIZONTAL_RIGHT,
                8 => Alignment::HORIZONTAL_RIGHT,
                9 => Alignment::HORIZONTAL_CENTER,
                10 => Alignment::HORIZONTAL_CENTER,
            ]
        );

        $this->excelService->addTotalRow(
            $sheet,
            $currentRow,
            1,
            6,
            'TOTAL POIN ANGGOTA',
            [7, 8],
            $dataStartRow,
            $dataEndRow,
            count($columns),
            [
                7 => ExcelDocumentService::FORMAT_INTEGER,
                8 => ExcelDocumentService::FORMAT_INTEGER,
            ]
        );

        $this->excelService->autoFitColumns($sheet, count($columns), [
            1 => 6,
            2 => 16,
            3 => 26,
            4 => 26,
            5 => 16,
            6 => 18,
            7 => 16,
            8 => 18,
            9 => 18,
            10 => 14,
        ]);

        return $spreadsheet;
    }

    protected function buildPointsExcel(array $dateRange, ?Spreadsheet $existingSpreadsheet = null): Spreadsheet
    {
        $spreadsheet = $existingSpreadsheet ?? $this->excelService->createSpreadsheet('Laporan Mutasi Poin', 'Mutasi Poin');
        $sheet = $existingSpreadsheet ? $spreadsheet->createSheet() : $spreadsheet->getActiveSheet();
        if ($existingSpreadsheet) {
            $sheet->setTitle('Mutasi Poin');
        }

        $headerRow = $this->excelService->addClinicHeader(
            $sheet,
            'LAPORAN BUKU BESAR MUTASI POIN LOYALITAS',
            $dateRange['label'].' ('.$dateRange['start']->format('d/m/Y').' - '.$dateRange['end']->format('d/m/Y').')',
            10
        );

        $columns = [
            'No',
            'ID Mutasi',
            'Nama Member',
            'Nomor Telepon',
            'Arah Mutasi',
            'Jumlah Poin',
            'Tipe Mutasi',
            'Keterangan',
            'Waktu Mutasi',
            'Diproses Oleh',
        ];

        foreach ($columns as $idx => $name) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}{$headerRow}", $name);
        }
        $this->excelService->styleHeaderRow($sheet, $headerRow, count($columns));

        $dataStartRow = $headerRow + 1;
        $currentRow = $dataStartRow;

        $transactions = PointTransaction::with('user')
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->orderBy('id')
            ->get();

        if ($transactions->isEmpty()) {
            $sheet->setCellValue("A{$currentRow}", 'Tidak ada mutasi poin pada periode ini.');
            $sheet->mergeCells("A{$currentRow}:J{$currentRow}");
            $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getRowDimension($currentRow)->setRowHeight(24);
            $this->excelService->autoFitColumns($sheet, count($columns));

            return $spreadsheet;
        }

        foreach ($transactions as $idx => $trx) {
            $sheet->setCellValue("A{$currentRow}", $idx + 1);
            $sheet->setCellValue("B{$currentRow}", '#'.$trx->id);
            $sheet->setCellValue("C{$currentRow}", $trx->user?->name ?? 'Tamu');
            $sheet->setCellValue("D{$currentRow}", $trx->user?->phone ?: '-');
            $sheet->setCellValue("E{$currentRow}", strtoupper($trx->direction));
            $sheet->setCellValue("F{$currentRow}", (int) $trx->amount);
            $sheet->setCellValue("G{$currentRow}", ucfirst($trx->type));
            $sheet->setCellValue("H{$currentRow}", $trx->description ?: '-');
            $sheet->setCellValue("I{$currentRow}", $trx->created_at?->format('d/m/Y H:i') ?? '-');
            $sheet->setCellValue("J{$currentRow}", $trx->created_by ?: 'System');

            $currentRow++;
        }

        $dataEndRow = $currentRow - 1;

        $this->excelService->styleDataRows(
            $sheet,
            $dataStartRow,
            $dataEndRow,
            count($columns),
            [6 => ExcelDocumentService::FORMAT_INTEGER],
            [
                1 => Alignment::HORIZONTAL_CENTER,
                2 => Alignment::HORIZONTAL_CENTER,
                3 => Alignment::HORIZONTAL_LEFT,
                4 => Alignment::HORIZONTAL_CENTER,
                5 => Alignment::HORIZONTAL_CENTER,
                6 => Alignment::HORIZONTAL_RIGHT,
                7 => Alignment::HORIZONTAL_CENTER,
                8 => Alignment::HORIZONTAL_LEFT,
                9 => Alignment::HORIZONTAL_CENTER,
                10 => Alignment::HORIZONTAL_LEFT,
            ]
        );

        $this->excelService->addTotalRow(
            $sheet,
            $currentRow,
            1,
            5,
            'TOTAL POIN TERCATAT',
            [6],
            $dataStartRow,
            $dataEndRow,
            count($columns),
            [6 => ExcelDocumentService::FORMAT_INTEGER]
        );

        $this->excelService->autoFitColumns($sheet, count($columns), [
            1 => 6,
            2 => 14,
            3 => 24,
            4 => 16,
            5 => 14,
            6 => 16,
            7 => 16,
            8 => 30,
            9 => 18,
            10 => 18,
        ]);

        return $spreadsheet;
    }

    protected function buildPointRedemptionsExcel(array $dateRange, ?Spreadsheet $existingSpreadsheet = null): Spreadsheet
    {
        $spreadsheet = $existingSpreadsheet ?? $this->excelService->createSpreadsheet('Laporan Penukaran Poin', 'Penukaran Poin');
        $sheet = $existingSpreadsheet ? $spreadsheet->createSheet() : $spreadsheet->getActiveSheet();
        if ($existingSpreadsheet) {
            $sheet->setTitle('Penukaran Poin Diskon');
        }

        $headerRow = $this->excelService->addClinicHeader(
            $sheet,
            'LAPORAN PENUKARAN POIN DISKON TRANSAKSI',
            $dateRange['label'].' ('.$dateRange['start']->format('d/m/Y').' - '.$dateRange['end']->format('d/m/Y').')',
            9
        );

        $columns = [
            'No',
            'Waktu Penukaran',
            'Member / Customer',
            'Email',
            'Nomor Telepon',
            'Poin Ditukar',
            'Nilai Potongan Tunai',
            'Referensi Transaksi',
            'Keterangan',
        ];

        foreach ($columns as $idx => $name) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}{$headerRow}", $name);
        }
        $this->excelService->styleHeaderRow($sheet, $headerRow, count($columns));

        $dataStartRow = $headerRow + 1;
        $currentRow = $dataStartRow;

        $redemptions = PointTransaction::with('user')
            ->where('direction', 'debit')
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']])
            ->orderBy('id')
            ->get();

        if ($redemptions->isEmpty()) {
            $sheet->setCellValue("A{$currentRow}", 'Tidak ada penukaran poin pada periode ini.');
            $sheet->mergeCells("A{$currentRow}:I{$currentRow}");
            $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getRowDimension($currentRow)->setRowHeight(24);
            $this->excelService->autoFitColumns($sheet, count($columns));

            return $spreadsheet;
        }

        $rate = Setting::getPointExchangeRate();
        foreach ($redemptions as $idx => $item) {
            $pts = abs((int) $item->amount);
            $sheet->setCellValue("A{$currentRow}", $idx + 1);
            $sheet->setCellValue("B{$currentRow}", $item->created_at?->format('d/m/Y H:i') ?? '-');
            $sheet->setCellValue("C{$currentRow}", $item->user?->name ?? 'Member');
            $sheet->setCellValue("D{$currentRow}", $item->user?->email ?: '-');
            $sheet->setCellValue("E{$currentRow}", $item->user?->phone ?: '-');
            $sheet->setCellValue("F{$currentRow}", $pts);
            $sheet->setCellValue("G{$currentRow}", (float) ($pts * $rate));
            $sheet->setCellValue("H{$currentRow}", $item->reference_type ?: '-');
            $sheet->setCellValue("I{$currentRow}", $item->description ?: '-');

            $currentRow++;
        }

        $dataEndRow = $currentRow - 1;

        $this->excelService->styleDataRows(
            $sheet,
            $dataStartRow,
            $dataEndRow,
            count($columns),
            [
                6 => ExcelDocumentService::FORMAT_INTEGER,
                7 => ExcelDocumentService::FORMAT_CURRENCY,
            ],
            [
                1 => Alignment::HORIZONTAL_CENTER,
                2 => Alignment::HORIZONTAL_CENTER,
                3 => Alignment::HORIZONTAL_LEFT,
                4 => Alignment::HORIZONTAL_LEFT,
                5 => Alignment::HORIZONTAL_CENTER,
                6 => Alignment::HORIZONTAL_RIGHT,
                7 => Alignment::HORIZONTAL_RIGHT,
                8 => Alignment::HORIZONTAL_CENTER,
                9 => Alignment::HORIZONTAL_LEFT,
            ]
        );

        $this->excelService->addTotalRow(
            $sheet,
            $currentRow,
            1,
            5,
            'TOTAL PENUKARAN POIN',
            [6, 7],
            $dataStartRow,
            $dataEndRow,
            count($columns),
            [
                6 => ExcelDocumentService::FORMAT_INTEGER,
                7 => ExcelDocumentService::FORMAT_CURRENCY,
            ]
        );

        $this->excelService->autoFitColumns($sheet, count($columns), [
            1 => 6,
            2 => 18,
            3 => 24,
            4 => 26,
            5 => 16,
            6 => 16,
            7 => 20,
            8 => 20,
            9 => 28,
        ]);

        return $spreadsheet;
    }

    /**
     * Compute unified revenue totals from POS Orders, unconverted Bookings, and historical ProductTransactions.
     *
     * @return array{treatment_revenue: float, product_revenue: float, total_revenue: float, treatment_paid_count: int, product_paid_count: int}
     */
    private function computeRevenueSummary(Carbon $startDate, Carbon $endDate): array
    {
        $paidOrders = $this->paymentDateQuery(
            Order::with('items')->where('payment_status', 'paid'),
            $startDate,
            $endDate,
        )->get();

        $orderTreatmentRevenue = 0.0;
        $orderProductRevenue = 0.0;
        $orderTreatmentCount = 0;
        $orderProductCount = 0;

        foreach ($paidOrders as $order) {
            $breakdown = $order->revenueBreakdown();
            $orderTreatmentRevenue += $breakdown['treatment'];
            $orderProductRevenue += $breakdown['product'];

            $hasTreatment = $order->items->contains(fn (OrderItem $i): bool => $i->isTreatment()) || $breakdown['treatment'] > 0;
            $hasProduct = $order->items->contains(fn (OrderItem $i): bool => $i->isProduct());

            if ($hasTreatment) {
                $orderTreatmentCount++;
            }
            if ($hasProduct) {
                $orderProductCount++;
            }
        }

        // Legacy/standalone paid bookings without an active paid POS Order (prevents double-counting POS checkouts)
        $standaloneBookingsQuery = $this->paymentDateQuery(
            Booking::where('payment_status', 'paid')
                ->whereNotIn('status', ['cancelled', 'rejected'])
                ->whereDoesntHave('orders', fn ($q) => $q->whereRaw('LOWER(payment_status) = ?', ['paid'])),
            $startDate,
            $endDate,
        );
        $standaloneBookingRevenue = (float) (clone $standaloneBookingsQuery)->sum('price');
        $standaloneBookingCount = (clone $standaloneBookingsQuery)->count();

        // Historical archive product transactions
        $legacyProductsQuery = $this->paymentDateQuery(
            ProductTransaction::where('payment_status', 'paid'),
            $startDate,
            $endDate,
        );
        $legacyProductRevenue = (float) (clone $legacyProductsQuery)->sum('total_price');
        $legacyProductCount = (clone $legacyProductsQuery)->count();

        $bookingRevenue = $orderTreatmentRevenue + $standaloneBookingRevenue;
        $productRevenue = $orderProductRevenue + $legacyProductRevenue;

        return [
            'treatment_revenue' => $bookingRevenue,
            'product_revenue' => $productRevenue,
            'total_revenue' => $bookingRevenue + $productRevenue,
            'treatment_paid_count' => $orderTreatmentCount + $standaloneBookingCount,
            'product_paid_count' => $orderProductCount + $legacyProductCount,
        ];
    }

    /**
     * Build unified paid transaction rows across POS Orders, standalone Bookings, and archive ProductTransactions.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function getPaymentReportRows(Carbon $startDate, Carbon $endDate, bool $descending = false): Collection
    {
        $rows = collect();

        $orders = $this->paymentDateQuery(
            Order::with(['user', 'items.item'])->where('payment_status', 'paid'),
            $startDate,
            $endDate,
        )->orderBy('id')->get();

        foreach ($orders as $order) {
            $paidTime = $order->paid_at ?? $order->created_at;
            $hasTreatment = $order->items->contains(fn (OrderItem $i): bool => $i->isTreatment());
            $hasProduct = $order->items->contains(fn (OrderItem $i): bool => $i->isProduct());
            $typeLabel = ($hasTreatment && $hasProduct)
                ? 'Treatment & Produk'
                : ($hasProduct ? 'Produk' : 'Treatment');
            $excelTypeLabel = ($hasTreatment && $hasProduct)
                ? 'Kasir POS'
                : ($hasProduct ? 'Produk Retail' : 'Treatment');

            $itemSummary = $order->items
                ->map(fn (OrderItem $item): string => ($item->item_name_snapshot ?: ($item->item?->name ?? 'Item')).($item->quantity > 1 ? ' ('.$item->quantity.'x)' : ''))
                ->join(', ') ?: 'Transaksi Kasir POS';

            $rows->push([
                'code' => $order->order_code,
                'paid_at' => $paidTime?->format('d/m/Y H:i') ?? '-',
                'paid_at_csv' => $paidTime?->format('Y-m-d H:i:s') ?? '',
                'type' => $typeLabel,
                'excel_type' => $excelTypeLabel,
                'customer' => $order->customer_name ?: ($order->user?->name ?? 'Tamu Walk-in'),
                'item' => $itemSummary,
                'quantity' => (int) max(1, $order->items->sum('quantity')),
                'method' => $order->payment_method ?? '-',
                'status' => 'paid',
                'amount' => (float) $order->total_amount,
                'raw_date' => $paidTime?->getTimestamp() ?? 0,
            ]);
        }

        $bookings = $this->paymentDateQuery(
            Booking::with(['user', 'item'])
                ->where('payment_status', 'paid')
                ->whereNotIn('status', ['cancelled', 'rejected'])
                ->whereDoesntHave('orders', fn ($q) => $q->whereRaw('LOWER(payment_status) = ?', ['paid'])),
            $startDate,
            $endDate,
        )->orderBy('id')->get();

        foreach ($bookings as $apt) {
            $paidTime = $apt->paid_at ?? $apt->created_at;
            $rows->push([
                'code' => $apt->transaction_code ?: $apt->booking_code,
                'paid_at' => $paidTime?->format('d/m/Y H:i') ?? '-',
                'paid_at_csv' => $paidTime?->format('Y-m-d H:i:s') ?? '',
                'type' => 'Treatment',
                'excel_type' => 'Treatment',
                'customer' => $apt->customer_name,
                'item' => $apt->item?->name ?? 'Treatment Medis',
                'quantity' => 1,
                'method' => $apt->getRawOriginal('payment_method') ?? '-',
                'status' => 'paid',
                'amount' => (float) $apt->price,
                'raw_date' => $paidTime?->getTimestamp() ?? 0,
            ]);
        }

        $legacyProducts = $this->paymentDateQuery(
            ProductTransaction::with(['user', 'item'])->where('payment_status', 'paid'),
            $startDate,
            $endDate,
        )->orderBy('id')->get();

        foreach ($legacyProducts as $pt) {
            $paidTime = $pt->paid_at ?? $pt->created_at;
            $rows->push([
                'code' => $pt->transaction_code,
                'paid_at' => $paidTime?->format('d/m/Y H:i') ?? '-',
                'paid_at_csv' => $paidTime?->format('Y-m-d H:i:s') ?? '',
                'type' => 'Produk',
                'excel_type' => 'Produk Retail',
                'customer' => $pt->user?->name ?? 'Tamu Walk-in',
                'item' => ($pt->item?->name ?? 'Produk Skincare').($pt->quantity > 1 ? ' ('.$pt->quantity.'x)' : ''),
                'quantity' => (int) $pt->quantity,
                'method' => $pt->payment_method ?? '-',
                'status' => 'paid',
                'amount' => (float) $pt->total_price,
                'raw_date' => $paidTime?->getTimestamp() ?? 0,
            ]);
        }

        return ($descending ? $rows->sortByDesc('raw_date') : $rows->sortBy('raw_date'))->values();
    }

    /**
     * Build unified product sales rows across POS OrderItems and historical ProductTransactions.
     *
     * @return Collection<int, object>
     */
    private function getProductSalesRows(Carbon $startDate, Carbon $endDate, bool $descending = false): Collection
    {
        $rows = collect();

        $orderItems = OrderItem::with(['order.user', 'order.cashier', 'item'])
            ->where('item_type', 'product')
            ->whereHas('order', function (Builder $query) use ($startDate, $endDate): void {
                $query->where('payment_status', 'paid');
                $this->paymentDateQuery($query, $startDate, $endDate);
            })
            ->orderBy('id')
            ->get();

        foreach ($orderItems as $orderItem) {
            $order = $orderItem->order;
            $paidTime = $order?->paid_at ?? $order?->created_at;
            $rows->push((object) [
                'transaction_code' => $order?->order_code ?? '-',
                'created_at' => $order?->created_at,
                'paid_at' => $order?->paid_at ?? $order?->created_at,
                'customer_name' => $order?->customer_name ?: ($order?->user?->name ?? 'Tamu Walk-in'),
                'product_name' => $orderItem->item_name_snapshot ?: ($orderItem->item?->name ?? 'Produk'),
                'quantity' => (int) $orderItem->quantity,
                'unit_price' => (float) $orderItem->unit_price,
                'total_price' => (float) $orderItem->subtotal,
                'payment_method' => $order?->payment_method ?? '-',
                'payment_status' => $order?->payment_status ?? 'paid',
                'cashier_name' => $order?->cashier?->name ?? '',
                'raw_date' => $paidTime?->getTimestamp() ?? 0,
            ]);
        }

        $legacyTransactions = $this->paymentDateQuery(
            ProductTransaction::with(['user', 'item', 'admin']),
            $startDate,
            $endDate,
        )->orderBy('id')->get();

        foreach ($legacyTransactions as $trx) {
            $paidTime = $trx->paid_at ?? $trx->created_at;
            $rows->push((object) [
                'transaction_code' => $trx->transaction_code,
                'created_at' => $trx->created_at,
                'paid_at' => $trx->paid_at ?? $trx->created_at,
                'customer_name' => $trx->user?->name ?? 'Tamu Walk-in',
                'product_name' => $trx->item?->name ?? 'Produk',
                'quantity' => (int) $trx->quantity,
                'unit_price' => (float) $trx->unit_price,
                'total_price' => (float) $trx->total_price,
                'payment_method' => $trx->payment_method ?? '-',
                'payment_status' => $trx->payment_status ?? 'paid',
                'cashier_name' => $trx->admin?->name ?? '',
                'raw_date' => $paidTime?->getTimestamp() ?? 0,
            ]);
        }

        return ($descending ? $rows->sortByDesc('raw_date') : $rows->sortBy('raw_date'))->values();
    }
}
