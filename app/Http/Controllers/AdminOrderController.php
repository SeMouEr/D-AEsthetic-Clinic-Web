<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Services\OrderService;
use App\Services\Pdf\PdfDocumentService;
use App\Services\Pdf\PdfOptions;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AdminOrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService,
        protected PdfDocumentService $pdfService
    ) {}

    /**
     * Display a listing of orders / cashier transactions.
     */
    public function index(Request $request): View
    {
        $search = $request->query('search', '');
        $customerType = $request->query('customer_type', ''); // 'member', 'guest'
        $source = $request->query('source', ''); // 'walk_in', 'booking'
        $status = $request->query('status', ''); // 'paid', 'refunded', 'unpaid'
        $method = $request->query('method', '');
        $date = $request->query('date', 'all'); // 'all', 'today', 'yesterday', '7d', '30d', 'month', 'range', 'YYYY-MM-DD'
        $dateFrom = $request->query('date_from', '');
        $dateTo = $request->query('date_to', '');

        // Muat seluruh order agar filter & search berjalan instan tanpa reload browser
        $orders = Order::with(['user.membershipTier', 'items.item', 'cashier', 'booking'])->latest('id')->get();

        // Summary statistics
        $todayPaidOrders = Order::whereDate('paid_at', Carbon::today())->whereRaw('LOWER(payment_status) = ?', ['paid'])->get();
        $stats = [
            'omzet_today' => (float) $todayPaidOrders->sum('total_amount'),
            'orders_today' => (int) $todayPaidOrders->count(),
            'points_used_today' => (int) $todayPaidOrders->sum('points_used'),
            'points_awarded_today' => (int) $todayPaidOrders->sum('points_earned'),
            'total_all_time' => (int) Order::whereRaw('LOWER(payment_status) = ?', ['paid'])->count(),
        ];

        return view('pages.admin.orders.index', compact(
            'orders',
            'stats',
            'search',
            'customerType',
            'source',
            'status',
            'method',
            'date',
            'dateFrom',
            'dateTo'
        ));
    }

    /**
     * Display the specified order receipt & invoice detail.
     */
    public function show(int $id): View
    {
        $order = Order::with([
            'user.membershipTier',
            'items.item',
            'items.assignedStaff',
            'cashier',
            'booking.treatment',
        ])->findOrFail($id);

        return view('pages.admin.orders.show', compact('order'));
    }

    /**
     * Download or stream official receipt invoice PDF (PDF-A1).
     */
    public function downloadReceiptPdf(Request $request, int $id): Response
    {
        $order = Order::with([
            'user.membershipTier',
            'items.item',
            'items.assignedStaff',
            'cashier',
            'booking.treatment',
        ])->findOrFail($id);

        $receiptFooterNote = (string) Setting::get('receipt_footer_note', 'Terima kasih atas kunjungan Anda di D\'Aesthetic Clinic by dr. Eny.');

        $options = new PdfOptions(
            filename: 'nota-'.strtolower(str_replace(['/', ' '], '-', $order->order_code)).'.pdf',
            paper: 'a5',
            orientation: 'portrait',
            mode: 'stream',
            watermark: $order->isRefunded() ? 'REFUND' : null,
            showPageNumbers: true,
        );

        $data = [
            'title' => "Faktur Kasir #{$order->order_code}",
            'documentTitle' => 'FAKTUR / NOTA PEMBAYARAN',
            'subtitle' => 'Bukti Pembayaran Layanan & Produk Resmi Klinik',
            'documentNumber' => $order->order_code,
            'periodText' => Carbon::parse($order->paid_at ?? $order->created_at)->translatedFormat('d F Y'),
            'statusBadgeText' => $order->isPaid() ? 'LUNAS' : ($order->isRefunded() ? 'REFUND' : strtoupper((string) $order->payment_status)),
            'statusBadgeClass' => $order->isPaid() ? 'badge-success' : 'badge-warning',
            'order' => $order,
            'receiptFooterNote' => $receiptFooterNote,
        ];

        return $this->pdfService->render('pdf.pos.receipt', $data, $options, $request);
    }

    /**
     * Refund an order and roll back inventory & points.
     */
    public function refund(Request $request, int $id): RedirectResponse
    {
        if (! $request->filled('reason') && $request->filled('refund_reason')) {
            $request->merge(['reason' => $request->input('refund_reason')]);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => 'Wajib mengisi alasan pembatalan / refund transaksi.',
        ]);

        /** @var Order $order */
        $order = Order::findOrFail($id);

        if ($order->isRefunded()) {
            return back()->with('error', 'Transaksi ini sudah pernah direfund sebelumnya.');
        }

        /** @var User $actor */
        $actor = auth()->user();

        $this->orderService->refundOrder($order, $validated['reason'], $actor);

        return back()->with('success', "Transaksi {$order->order_code} berhasil direfund dan dibatalkan.");
    }
}
