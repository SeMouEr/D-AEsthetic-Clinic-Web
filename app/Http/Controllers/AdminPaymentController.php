<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminPaymentController extends Controller
{
    /**
     * Display a listing of bookings and their cashier billing status.
     */
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $status = $request->query('status'); // 'paid', 'unpaid', 'refunded'
        $method = $request->query('method'); // 'QRIS', 'Transfer', 'Cash'

        $query = Booking::with(['user', 'item', 'treatment', 'items', 'order', 'orders'])->latest('id');

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('booking_code', 'like', "%{$search}%")
                    ->orWhere('transaction_code', 'like', "%{$search}%")
                    ->orWhere('guest_name', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                    ->orWhereHas('item', fn ($iq) => $iq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('items', fn ($iq) => $iq->where('item_name_snapshot', 'like', "%{$search}%"));
            });
        }

        if (! empty($status)) {
            $query->where('payment_status', strtolower($status));
        }

        if (! empty($method)) {
            $query->where('payment_method', $method);
        }

        $payments = $query->paginate(50)->withQueryString();

        return view('pages.admin.payments.index', compact('payments', 'search', 'status', 'method'));
    }
}
