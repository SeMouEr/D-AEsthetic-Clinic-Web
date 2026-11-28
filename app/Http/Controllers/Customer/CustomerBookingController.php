<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Order;
use App\Models\Setting;
use App\Services\Pdf\PdfDocumentService;
use App\Services\Pdf\PdfOptions;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class CustomerBookingController extends Controller
{
    /**
     * Display patient's own bookings.
     */
    public function index(): View
    {
        $bookings = Booking::with(['treatment', 'teamMember', 'items.item', 'order.items.item', 'orders'])
            ->where('user_id', auth()->id())
            ->orderBy('booking_date', 'desc')
            ->orderBy('booking_time', 'desc')
            ->get();

        $upcomingList = $bookings->filter(function ($item) {
            return in_array(strtolower($item->status), ['pending', 'confirmed']);
        });

        $historyList = $bookings->filter(function ($item) {
            return in_array(strtolower($item->status), ['completed', 'rejected']);
        });

        $cancelledList = $bookings->filter(function ($item) {
            return strtolower($item->status) === 'cancelled';
        });

        $counts = [
            'upcoming' => $upcomingList->count(),
            'history' => $historyList->count(),
            'cancelled' => $cancelledList->count(),
            'all' => $bookings->count(),
        ];

        return view('pages.customer.bookings.index', compact(
            'bookings',
            'upcomingList',
            'historyList',
            'cancelledList',
            'counts'
        ));
    }

    /**
     * Show single booking details for customer.
     */
    public function show(string|int $id): View
    {
        $booking = Booking::with(['treatment', 'teamMember', 'items.item', 'order.items.item', 'orders'])
            ->where('user_id', auth()->id())
            ->where(function ($q) use ($id) {
                $q->where('id', $id)->orWhere('booking_code', $id);
            })
            ->firstOrFail();

        return view('pages.customer.bookings.show', compact('booking'));
    }

    /**
     * Request a reschedule for this booking.
     */
    public function reschedule(Request $request, string|int $id): RedirectResponse
    {
        $booking = Booking::where('user_id', auth()->id())
            ->where(function ($q) use ($id) {
                $q->where('id', $id)->orWhere('booking_code', $id);
            })
            ->firstOrFail();

        if (in_array($booking->status, ['completed', 'cancelled'], true)) {
            return back()->with('error', 'Booking yang sudah selesai atau dibatalkan tidak dapat diubah jadwalnya.');
        }

        if ($booking->cancellation_status === 'pending') {
            return back()->with('error', 'Booking sedang dalam proses permohonan pembatalan.');
        }

        $validated = $request->validate([
            'new_date' => ['required', 'date', 'after_or_equal:today'],
            'new_time' => [
                'required',
                'string',
                function (string $attribute, string $value, \Closure $fail): void {
                    if (! Setting::isValidBookingSlot($value)) {
                        $fail('Pilih waktu booking yang valid sesuai jadwal operasional klinik.');
                    }
                },
            ],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $scheduledAt = Carbon::parse($validated['new_date'].' '.$validated['new_time']);
        if ($scheduledAt->isPast()) {
            return back()->withErrors(['new_time' => 'Waktu jadwal baru yang dipilih sudah lewat. Silakan pilih waktu di masa depan.']);
        }

        $booking->update([
            'reschedule_requested_date' => $validated['new_date'],
            'reschedule_requested_time' => $validated['new_time'],
            'reschedule_reason' => $validated['reason'] ?? null,
            'reschedule_status' => 'pending',
        ]);

        return back()->with('success', 'Permohonan perubahan jadwal berhasil diajukan dan sedang menunggu persetujuan tim klinik.');
    }

    /**
     * Cancel booking by patient.
     */
    public function cancel(Request $request, string|int $id): RedirectResponse
    {
        $booking = Booking::where('user_id', auth()->id())
            ->where(function ($q) use ($id) {
                $q->where('id', $id)->orWhere('booking_code', $id);
            })
            ->firstOrFail();

        if (in_array($booking->status, ['completed', 'cancelled'], true)) {
            return back()->with('error', 'Booking yang sudah selesai atau dibatalkan tidak dapat dibatalkan lagi.');
        }

        if ($booking->cancellation_status === 'pending') {
            return back()->with('error', 'Permohonan pembatalan untuk booking ini sedang menunggu konfirmasi.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $fullReason = trim($validated['reason'].($validated['note'] ? ': '.$validated['note'] : ''));

        $booking->update([
            'cancellation_status' => 'pending',
            'cancellation_reason' => $fullReason,
        ]);

        return back()->with('success', 'Permohonan pembatalan berhasil diajukan dan menunggu persetujuan tim klinik.');
    }

    /**
     * Download cashier receipt PDF for customer's own order.
     */
    public function downloadReceiptPdf(Request $request, string|int $id, PdfDocumentService $pdfService): Response
    {
        /** @var Order $order */
        $order = Order::with(['user', 'items.item', 'cashier'])
            ->where(function ($q) use ($id) {
                $q->where('id', $id)->orWhere('order_code', $id);
            })
            ->firstOrFail();

        // Strict Ownership Check (Anti-IDOR)
        if ((int) $order->user_id !== (int) auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengunduh nota transaksi ini.');
        }

        $receiptFooterNote = Setting::where('key', 'receipt_footer_note')->value('value')
            ?? Setting::where('key', 'invoice_note')->value('value')
            ?? 'Terima kasih atas kunjungan dan kepercayaan Anda pada D\'Aesthetic Clinic.';

        $options = new PdfOptions(
            paper: 'a5',
            orientation: 'portrait',
            filename: 'nota-'.strtolower(str_replace(['/', ' '], '-', $order->order_code)).'.pdf',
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

        return $pdfService->render('pdf.pos.receipt', $data, $options, $request);
    }
}
