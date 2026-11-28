<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Item;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Treatment;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminPosController extends Controller
{
    public function __construct(
        protected OrderService $orderService
    ) {}

    /**
     * Display POS Cashier interface.
     */
    public function index(Request $request): View
    {
        $bookingId = $request->query('booking_id');
        $preselectedBooking = null;
        $preselectedBlockedReason = null;
        $preselectedWarnings = [];

        if ($bookingId) {
            $preselectedBooking = Booking::with(['user.membershipTier', 'treatment', 'items.item', 'order', 'orders'])
                ->where('id', $bookingId)
                ->first();
        }

        // Active catalog items (Treatments & In-stock Products)
        $catalogItems = Item::where('status', 'active')
            ->with('categories')
            ->orderBy('type')
            ->orderBy('name')
            ->get()
            ->map(function (Item $item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'type' => $item->type, // 'treatment' or 'product'
                    'price' => (float) $item->effective_price,
                    'original_price' => (float) ($item->normal_price ?? 0),
                    'has_promo' => $item->has_promo,
                    'stock' => $item->isProduct() ? (int) $item->stock : null,
                    'duration' => $item->isTreatment() ? ($item->duration_minutes ?: 60) : null,
                    'category' => $item->categories->first()?->name ?? ($item->isTreatment() ? 'Treatment' : 'Produk'),
                    'image' => $this->resolveCatalogImage($item),
                    'placeholder_image' => asset('images/placeholder/'.($item->isProduct() ? 'product' : 'treatment').'.jpg'),
                    'points_earned' => (int) ($item->points_earned ?? 0),
                ];
            });

        if ($preselectedBooking) {
            if (in_array(strtolower((string) $preselectedBooking->status), ['cancelled', 'rejected'], true)) {
                $preselectedBlockedReason = "Booking {$preselectedBooking->booking_code} sudah dibatalkan/ditolak dan tidak dapat diproses di kasir.";
            } elseif ($preselectedBooking->isPaid() || $preselectedBooking->hasActiveOrder()) {
                $preselectedBlockedReason = "Booking {$preselectedBooking->booking_code} sudah lunas atau sudah memiliki transaksi kasir aktif.";
            }

            $catalogById = $catalogItems->keyBy('id');
            if ($preselectedBooking->items->isNotEmpty()) {
                foreach ($preselectedBooking->items as $aptItem) {
                    $catItem = $catalogById->get($aptItem->item_id);
                    if (! $catItem) {
                        $preselectedWarnings[] = "Item '{$aptItem->item_name_snapshot}' pada booking tidak lagi aktif di katalog.";
                    } elseif ($catItem['type'] === 'product' && ($catItem['stock'] ?? 0) < max(1, (int) $aptItem->quantity)) {
                        $preselectedWarnings[] = "Stok '{$catItem['name']}' tersisa {$catItem['stock']} pcs (booking meminta {$aptItem->quantity} pcs).";
                    }
                }
            } elseif ($preselectedBooking->item_id && ! $catalogById->has($preselectedBooking->item_id)) {
                $preselectedWarnings[] = "Treatment '{$preselectedBooking->treatment_name}' pada booking tidak lagi aktif di katalog.";
            }
        }

        // Registered members list (Strictly active customers, excluding staff/admin accounts unless linked to preselected booking)
        $members = User::registeredMembersForSelection($preselectedBooking?->user_id);

        $pointRedemption = [
            'enabled' => Setting::isPointRedemptionEnabled(),
            'exchange_rate' => Setting::getPointExchangeRate(),
            'min_redeem' => Setting::getPointMinRedeem(),
            'max_discount_percent' => Setting::getPointMaxDiscountPercent(),
        ];

        $loyaltyPolicy = [
            'enabled' => Setting::isTreatmentPointsEnabled(),
            'method' => Setting::getTreatmentPointMethod(),
            'threshold' => Setting::getTreatmentSpendThreshold(),
            'points_per_threshold' => Setting::getTreatmentPointsPerThreshold(),
            'points_per_ten_thousand' => max(1, (int) Setting::get('points_per_ten_thousand', 1)),
        ];

        return view('pages.admin.pos.index', compact(
            'catalogItems',
            'members',
            'pointRedemption',
            'loyaltyPolicy',
            'preselectedBooking',
            'preselectedBlockedReason',
            'preselectedWarnings'
        ));
    }

    /**
     * Store and finalize a POS Cashier transaction.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $paymentMethodMap = [
            'cash' => 'Cash',
            'qris' => 'QRIS',
            'transfer' => 'Transfer',
            'debit' => 'Debit Card',
            'credit' => 'Credit Card',
            'card' => 'Debit Card',
        ];
        $inputPayment = strtolower(trim((string) $request->input('payment_method')));
        if (isset($paymentMethodMap[$inputPayment])) {
            $request->merge(['payment_method' => $paymentMethodMap[$inputPayment]]);
        }

        if ($request->input('customer_type') === 'member' && ! $request->filled('customer_name') && $request->filled('user_id')) {
            $user = User::find($request->input('user_id'));
            if ($user) {
                $request->merge([
                    'customer_name' => $user->name,
                    'customer_phone' => $request->input('customer_phone') ?: $user->phone,
                    'customer_email' => $request->input('customer_email') ?: $user->email,
                ]);
            }
        } elseif ($request->input('customer_type') === 'guest') {
            if (! $request->filled('customer_name') && $request->filled('guest_name')) {
                $request->merge(['customer_name' => $request->input('guest_name')]);
            }
            if (! $request->filled('customer_phone') && $request->filled('guest_phone')) {
                $request->merge(['customer_phone' => $request->input('guest_phone')]);
            }
        }

        $validated = $request->validate([
            'customer_type' => ['required', 'string', 'in:member,guest'],
            'user_id' => ['nullable', 'required_if:customer_type,member', 'exists:users,id'],
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_phone' => ['nullable', 'string', 'max:35'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'booking_id' => ['nullable', 'exists:bookings,id'],
            'source' => ['nullable', 'string', 'in:booking,walk_in,cashier'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'exists:items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'points_used' => ['nullable', 'integer', 'min:0'],
            'payment_method' => ['required', 'string', 'in:Cash,QRIS,Transfer,Debit Card,Credit Card'],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'items.required' => 'Keranjang transaksi tidak boleh kosong.',
            'items.min' => 'Tambahkan minimal 1 treatment atau produk ke keranjang.',
            'payment_method.required' => 'Pilih metode pembayaran transaksi.',
            'customer_name.required' => 'Nama pelanggan wajib diisi.',
            'user_id.required_if' => 'Pilih data member untuk pelanggan bertipe member.',
        ]);

        if (! empty($validated['booking_id'])) {
            $booking = Booking::find($validated['booking_id']);
            if ($booking) {
                if (in_array(strtolower((string) $booking->status), ['cancelled', 'rejected'], true)) {
                    throw ValidationException::withMessages([
                        'booking_id' => 'Booking ini telah dibatalkan atau ditolak dan tidak dapat diproses pembayarannya.',
                    ]);
                }
                if ($booking->status === 'completed' || $booking->isPaid() || $booking->hasActiveOrder()) {
                    throw ValidationException::withMessages([
                        'booking_id' => 'Booking ini sudah diselesaikan, lunas, atau sudah memiliki transaksi pembayaran kasir yang aktif.',
                    ]);
                }
            }
        }

        /** @var User $cashier */
        $cashier = auth()->user();

        $validated['transaction_reference'] = ! empty(trim((string) ($validated['transaction_reference'] ?? ''))) ? trim((string) $validated['transaction_reference']) : null;
        $validated['notes'] = ! empty(trim((string) ($validated['notes'] ?? ''))) ? trim((string) $validated['notes']) : null;

        $order = $this->orderService->createOrder($validated, $cashier);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Transaksi berhasil diproses!',
                'order' => $order,
                'redirect_url' => route('admin.orders.show', $order->id),
            ]);
        }

        return redirect()->route('admin.orders.show', $order->id)
            ->with('success', "Transaksi kasir {$order->order_code} berhasil diselesaikan!");
    }

    private function resolveCatalogImage(Item $item): string
    {
        $imagePath = trim((string) $item->image_url);

        if ($imagePath === '') {
            return asset('images/placeholder/'.($item->isProduct() ? 'product' : 'treatment').'.jpg');
        }

        if (str_starts_with($imagePath, 'http://') || str_starts_with($imagePath, 'https://') || str_starts_with($imagePath, '/')) {
            return $imagePath;
        }

        if (str_starts_with($imagePath, 'images/')) {
            return asset($imagePath);
        }

        return asset('storage/'.ltrim($imagePath, '/'));
    }
}
