<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Item;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\TeamMember;
use App\Models\Treatment;
use App\Models\User;
use App\Services\ImageOptimizerService;
use App\Services\InventoryService;
use App\Services\LoyaltyPointService;
use App\Services\OrderService;
use App\Services\Pdf\PdfDocumentService;
use App\Services\Pdf\PdfOptions;
use App\Support\CustomerNotificationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminBookingController extends Controller
{
    public function __construct(
        private readonly ImageOptimizerService $imageOptimizer,
        protected readonly PdfDocumentService $pdfService
    ) {}

    /**
     * Display listing of bookings with live filters and real pagination.
     */
    public function index(Request $request): View
    {
        $query = Booking::with(['treatment', 'items', 'user', 'teamMember', 'order', 'orders'])
            ->orderBy('booking_date', 'desc')
            ->orderBy('booking_time', 'asc');

        // Search query
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('booking_code', 'like', "%{$search}%")
                    ->orWhere('transaction_code', 'like', "%{$search}%")
                    ->orWhere('guest_name', 'like', "%{$search}%")
                    ->orWhere('guest_phone', 'like', "%{$search}%")
                    ->orWhereHas('treatment', fn ($tq) => $tq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('items', fn ($iq) => $iq->where('item_name_snapshot', 'like', "%{$search}%"))
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        // Date filter
        $dateFilter = $request->input('date', 'all');
        if ($dateFilter === 'today') {
            $query->whereDate('booking_date', Carbon::today());
        } elseif ($dateFilter === 'yesterday') {
            $query->whereDate('booking_date', Carbon::yesterday());
        } elseif ($dateFilter === 'tomorrow') {
            $query->whereDate('booking_date', Carbon::tomorrow());
        } elseif ($dateFilter === '7d') {
            $query->whereBetween('booking_date', [
                Carbon::today()->subDays(6),
                Carbon::today(),
            ]);
        } elseif ($dateFilter === '30d') {
            $query->whereBetween('booking_date', [
                Carbon::today()->subDays(29),
                Carbon::today(),
            ]);
        } elseif ($dateFilter === 'month') {
            $query->whereBetween('booking_date', [
                Carbon::now()->startOfMonth(),
                Carbon::now()->endOfMonth(),
            ]);
        } elseif ($dateFilter === 'week') {
            $query->whereBetween('booking_date', [
                Carbon::now()->startOfWeek(),
                Carbon::now()->endOfWeek(),
            ]);
        } elseif ($dateFilter !== 'all' && ! empty($dateFilter)) {
            $query->whereDate('booking_date', $dateFilter);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('booking_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('booking_date', '<=', $request->input('date_to'));
        }

        // Treatment filter
        if ($treatmentId = $request->input('treatment')) {
            $query->where(function ($q) use ($treatmentId) {
                $q->where('item_id', $treatmentId)
                    ->orWhereHas('treatment', fn ($tq) => $tq->where('name', $treatmentId));
            });
        }

        // Status filter
        if ($status = $request->input('status')) {
            if ($status === 'cancellation_pending') {
                $query->where('cancellation_status', 'pending');
            } elseif ($status === 'reschedule_pending') {
                $query->where('reschedule_status', 'pending');
            } else {
                $query->where('status', strtolower($status));
            }
        }

        // Payment status filter
        if ($payment = $request->input('payment')) {
            $query->where('payment_status', strtolower($payment));
        }

        $bookings = $query->get();

        // Dynamic Counters
        $countToday = Booking::whereDate('booking_date', Carbon::today())->count();
        $countPending = Booking::where('status', 'pending')->count();
        $countConfirmed = Booking::where('status', 'confirmed')->count();
        $countCompleted = Booking::where('status', 'completed')->count();

        // Dropdown data for manual booking modal
        $treatments = Treatment::active()->orderBy('name')->get();
        $products = Product::active()->orderBy('name')->get();
        $teamMembers = TeamMember::where('is_active', true)->orderBy('name')->get();
        $members = User::registeredMembersForSelection();

        return view('pages.admin.bookings.index', compact(
            'bookings',
            'countToday',
            'countPending',
            'countConfirmed',
            'countCompleted',
            'treatments',
            'products',
            'teamMembers',
            'members'
        ));
    }

    /**
     * Show single booking details.
     */
    public function show(string|int $id): View
    {
        $booking = Booking::with(['treatment', 'user', 'teamMember', 'items.item', 'order', 'orders'])
            ->where('id', $id)
            ->orWhere('booking_code', $id)
            ->firstOrFail();

        $catalogItems = Item::where('status', 'active')
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return view('pages.admin.bookings.show', compact('booking', 'catalogItems'));
    }

    /**
     * Stream a private before/after treatment photo to authorized staff.
     */
    public function photo(string|int $id, string $photo): BinaryFileResponse
    {
        abort_unless(in_array($photo, ['before', 'after'], true), 404);

        $booking = Booking::findOrFail($id);
        $path = $photo === 'before' ? $booking->before_photo_path : $booking->after_photo_path;

        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path));
    }

    /**
     * Store the private before-treatment photo taken or uploaded by staff.
     */
    public function storeBeforePhoto(Request $request, string|int $id): RedirectResponse
    {
        $validated = $request->validate([
            'before_photo' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:20480'],
        ]);

        $booking = Booking::findOrFail($id);

        if ($booking->before_photo_path) {
            Storage::disk('local')->delete($booking->before_photo_path);
        }

        $booking->update([
            'before_photo_path' => $this->imageOptimizer->storeOptimized(
                $validated['before_photo'],
                'booking-photos',
                'local'
            ),
        ]);

        return redirect()->route('admin.bookings.show', $booking->id)
            ->with('success', 'Foto before-treatment berhasil disimpan secara privat.');
    }

    /**
     * Store the private after-treatment photo from the treatment room.
     */
    public function storeAfterPhoto(Request $request, string|int $id): RedirectResponse
    {
        $validated = $request->validate([
            'after_photo' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:20480'],
        ]);

        $booking = Booking::findOrFail($id);

        if ($booking->after_photo_path) {
            Storage::disk('local')->delete($booking->after_photo_path);
        }

        $booking->update([
            'after_photo_path' => $this->imageOptimizer->storeOptimized(
                $validated['after_photo'],
                'booking-photos',
                'local'
            ),
        ]);

        return redirect()->route('admin.bookings.show', $booking->id)
            ->with('success', 'Foto after-treatment berhasil disimpan secara privat.');
    }

    /**
     * Store manual booking created by Admin / Kasir (Walk-in or Phone).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_type' => ['nullable', 'string', 'in:auto,member,guest'],
            'user_id' => [
                'nullable',
                'required_if:customer_type,member',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', User::ROLE_CUSTOMER)),
            ],
            'customer' => [
                'nullable',
                Rule::requiredIf(fn () => $request->input('customer_type') !== 'member' && ! $request->filled('user_id')),
                'string',
                'max:255',
            ],
            'phone' => [
                'nullable',
                Rule::requiredIf(fn () => $request->input('customer_type') !== 'member' && ! $request->filled('user_id')),
                'string',
                'max:30',
            ],
            'treatment' => ['nullable'],
            'treatment_id' => ['nullable'],
            'treatments' => ['nullable', 'array'],
            'treatments.*' => ['integer', 'min:1'],
            'products' => ['nullable', 'array'],
            'products.*' => ['integer', 'min:1'],
            'date' => ['required', 'date'],
            'time' => [
                'required',
                'date_format:H:i',
                function (string $attribute, string $value, \Closure $fail): void {
                    if (! Setting::isValidBookingSlot($value)) {
                        $fail('Pilih waktu booking yang valid sesuai jadwal operasional klinik.');
                    }
                },
            ],
            'payment' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'team_member_id' => ['nullable', 'exists:team_members,id'],
            'room_name' => ['nullable', 'string', 'max:100'],
        ], [
            'user_id.required_if' => 'Pilih member yang sudah terdaftar terlebih dahulu atau beralih ke mode Belum Member.',
        ]);

        $customerType = (string) ($validated['customer_type'] ?? 'auto');

        $treatmentQuantities = collect($validated['treatments'] ?? [])
            ->mapWithKeys(fn ($quantity, $id) => [(int) $id => (int) $quantity])
            ->filter(fn ($quantity) => $quantity > 0);

        if ($treatmentQuantities->isEmpty()) {
            $singleTreatment = null;
            if (! empty($validated['treatment_id'])) {
                $singleTreatment = Treatment::find($validated['treatment_id']);
            }
            if (! $singleTreatment && ! empty($validated['treatment'])) {
                $singleTreatment = Treatment::where('name', $validated['treatment'])
                    ->orWhere('id', $validated['treatment'])
                    ->first();
            }
            if ($singleTreatment) {
                $treatmentQuantities->put($singleTreatment->id, 1);
            }
        }

        $treatments = Treatment::active()->whereIn('id', $treatmentQuantities->keys())->get();
        if ($treatments->count() !== $treatmentQuantities->count() || $treatments->isEmpty()) {
            return back()->withErrors(['treatments' => 'Pilih minimal satu treatment aktif yang valid.'])->withInput();
        }

        $productQuantities = collect($validated['products'] ?? [])
            ->mapWithKeys(fn ($quantity, $id) => [(int) $id => (int) $quantity])
            ->filter(fn ($quantity) => $quantity > 0);

        $products = $productQuantities->isNotEmpty()
            ? Product::active()->whereIn('id', $productQuantities->keys())->get()
            : collect();

        $primaryTreatment = $treatments->first();
        $totalTreatmentPrice = $treatments->sum(fn ($item) => (float) $item->effective_price * $treatmentQuantities[$item->id]);
        $totalProductPrice = $products->sum(fn ($item) => (float) $item->effective_price * $productQuantities[$item->id]);
        $totalGrossPrice = $totalTreatmentPrice + $totalProductPrice;

        $submittedName = trim((string) ($validated['customer'] ?? ''));
        $submittedPhone = trim((string) ($validated['phone'] ?? ''));

        /** @var User|null $user */
        $user = null;
        if (! empty($validated['user_id'])) {
            $user = User::with('membershipTier')
                ->where('role', User::ROLE_CUSTOMER)
                ->findOrFail($validated['user_id']);
        } elseif ($customerType !== 'guest' && $submittedPhone !== '') {
            // Link automatically if customer phone matches an existing registered member
            $user = User::with('membershipTier')
                ->where('role', User::ROLE_CUSTOMER)
                ->where('phone', $submittedPhone)
                ->first();
        }

        $customerName = $user ? $user->name : $submittedName;
        $customerPhone = $submittedPhone !== '' ? $submittedPhone : (string) ($user?->phone ?? '');
        $guestName = $user ? null : $customerName;
        $guestPhone = $user
            ? (empty($user->phone) && $customerPhone !== '' ? $customerPhone : null)
            : $customerPhone;

        $tierName = $user?->membershipTier?->name ?? $user?->tier_name ?? 'Bronze';

        $totalDuration = $treatments->sum(fn ($item) => (int) ($item->duration_minutes ?: 60) * $treatmentQuantities[$item->id]);
        $fixedPoints = (int) $treatments->sum(fn ($item) => max(0, (int) ($item->points_earned ?: 0)) * $treatmentQuantities[$item->id])
            + (int) $products->sum(fn ($item) => max(0, (int) ($item->points_earned ?: 0)) * $productQuantities[$item->id]);
        $totalPoints = Setting::calculateRewardPoints($totalGrossPrice, $fixedPoints, $tierName);

        $paymentStatus = strtolower($validated['payment'] ?? 'unpaid') === 'paid' ? 'paid' : 'unpaid';

        $booking = DB::transaction(function () use ($validated, $user, $customerName, $customerPhone, $guestName, $guestPhone, $primaryTreatment, $treatments, $treatmentQuantities, $products, $productQuantities, $totalGrossPrice, $totalDuration, $totalPoints, $paymentStatus) {
            $booking = Booking::create([
                'booking_code' => Booking::generateBookingCode(),
                'user_id' => $user?->id,
                'guest_name' => $guestName,
                'guest_phone' => $guestPhone,
                'item_id' => $primaryTreatment->id,
                'team_member_id' => $validated['team_member_id'] ?? null,
                'booking_date' => $validated['date'],
                'booking_time' => $validated['time'],
                'duration_minutes' => max(15, $totalDuration),
                'room_name' => $validated['room_name'] ?? null,
                'status' => 'confirmed',
                'gross_price' => $totalGrossPrice,
                'price' => $totalGrossPrice,
                'customer_notes' => $validated['notes'] ?? null,
                'points_earned' => $totalPoints,
                'payment_status' => $paymentStatus,
                'payment_method' => $paymentStatus === 'paid' ? 'Cash' : 'Kasir Klinik (Tunai/QRIS)',
                'paid_at' => $paymentStatus === 'paid' ? now() : null,
            ]);

            foreach ($treatments as $treatment) {
                $quantity = $treatmentQuantities[$treatment->id];
                $booking->items()->create([
                    'item_id' => $treatment->id,
                    'item_type' => 'treatment',
                    'item_name_snapshot' => $treatment->name,
                    'quantity' => $quantity,
                    'price' => (float) $treatment->effective_price,
                    'duration_minutes' => (int) ($treatment->duration_minutes ?: 60),
                    'points_earned' => (int) ($treatment->points_earned ?: 0),
                ]);
            }

            foreach ($products as $product) {
                $quantity = $productQuantities[$product->id];
                $booking->items()->create([
                    'item_id' => $product->id,
                    'item_type' => 'product',
                    'item_name_snapshot' => $product->name,
                    'quantity' => $quantity,
                    'price' => (float) $product->effective_price,
                    'duration_minutes' => 0,
                    'points_earned' => (int) ($product->points_earned ?: 0),
                ]);
            }

            if ($paymentStatus === 'paid') {
                $orderCode = Order::generateOrderCode($booking);

                foreach ($products as $product) {
                    $qty = $productQuantities[$product->id];
                    $itemRecord = Item::whereKey($product->id)->lockForUpdate()->first();
                    if ($itemRecord && $itemRecord->isProduct()) {
                        if ($itemRecord->stock < $qty) {
                            throw ValidationException::withMessages([
                                'products' => "Stok produk '{$itemRecord->name}' tidak mencukupi (Tersisa: {$itemRecord->stock} pcs).",
                            ]);
                        }
                        app(InventoryService::class)->deductStockFefo(
                            $itemRecord,
                            $qty,
                            "Booking Pra-Bayar ({$booking->booking_code})",
                            'Order',
                            $orderCode,
                            auth()->user()
                        );
                    }
                }

                $order = Order::create([
                    'order_code' => $orderCode,
                    'booking_id' => $booking->id,
                    'user_id' => $user?->id,
                    'customer_type' => $user ? 'member' : 'guest',
                    'customer_name' => $user ? $user->name : $customerName,
                    'customer_phone' => $user ? ($user->phone ?: ($guestPhone ?: null)) : $customerPhone,
                    'customer_email' => $user?->email,
                    'source' => 'booking',
                    'subtotal' => $totalGrossPrice,
                    'discount_amount' => 0,
                    'points_used' => 0,
                    'point_discount_amount' => 0,
                    'total_amount' => $totalGrossPrice,
                    'points_earned' => 0,
                    'points_awarded_at' => null,
                    'payment_status' => 'paid',
                    'payment_method' => 'Cash',
                    'paid_at' => now(),
                    'cashier_id' => auth()->id(),
                    'notes' => 'Pembayaran di muka saat pembuatan Booking.',
                ]);

                $booking->load('items');
                foreach ($booking->items as $aptItem) {
                    $order->items()->create([
                        'item_id' => $aptItem->item_id,
                        'item_type' => $aptItem->item_type,
                        'item_name_snapshot' => $aptItem->item_name_snapshot,
                        'item_sku_snapshot' => null,
                        'quantity' => $aptItem->quantity,
                        'unit_price' => (float) $aptItem->price,
                        'discount_amount' => 0,
                        'subtotal' => ((float) $aptItem->price) * $aptItem->quantity,
                        'assigned_staff_id' => $booking->team_member_id,
                        'points_earned' => 0,
                    ]);
                }
            }

            return $booking;
        });

        return redirect()->route('admin.bookings')
            ->with('success', "Booking {$booking->booking_code} untuk {$customerName} berhasil ditambahkan ke jadwal!");
    }

    /**
     * Confirm a pending booking without assigning staff or room.
     */
    public function confirm(int|string $id): RedirectResponse
    {
        $booking = Booking::where('id', $id)->orWhere('booking_code', $id)->firstOrFail();

        $booking->update(['status' => 'confirmed']);
        app(CustomerNotificationService::class)->bookingConfirmed($booking->fresh(['treatment']));

        return back()->with('success', "Booking {$booking->booking_code} berhasil DIKONFIRMASI!");
    }

    /**
     * Reject an booking with reason.
     */
    public function reject(Request $request, int|string $id): RedirectResponse
    {
        $booking = Booking::where('id', $id)->orWhere('booking_code', $id)->firstOrFail();

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $booking->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'],
        ]);
        app(CustomerNotificationService::class)->bookingRejected($booking->fresh(['treatment']));

        return back()->with('success', "Booking {$booking->booking_code} telah DITOLAK dengan alasan yang dicatat.");
    }

    /**
     * Reschedule booking (new date & time).
     */
    public function reschedule(Request $request, int|string $id): RedirectResponse
    {
        $booking = Booking::where('id', $id)->orWhere('booking_code', $id)->firstOrFail();

        abort_if(in_array($booking->status, ['completed', 'cancelled'], true), 422, 'Booking yang sudah selesai atau dibatalkan tidak dapat diubah jadwalnya.');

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
        ]);

        $scheduledAt = Carbon::parse($validated['new_date'].' '.$validated['new_time']);
        if ($scheduledAt->isPast()) {
            return back()->withErrors(['new_time' => 'Waktu jadwal baru yang dipilih sudah lewat. Silakan pilih waktu di masa depan.']);
        }

        $booking->update([
            'booking_date' => $validated['new_date'],
            'booking_time' => $validated['new_time'],
            'reschedule_status' => 'approved',
        ]);
        app(CustomerNotificationService::class)->bookingRescheduled($booking->fresh(['treatment']));

        return back()->with('success', "Jadwal booking {$booking->booking_code} berhasil dipindahkan!");
    }

    /**
     * Reject a customer's reschedule request.
     */
    public function rejectReschedule(Request $request, int|string $id): RedirectResponse
    {
        $booking = Booking::where(function ($query) use ($id): void {
            $query->where('id', $id)->orWhere('booking_code', $id);
        })->firstOrFail();

        abort_unless($booking->reschedule_status === 'pending', 422, 'Tidak ada permohonan reschedule yang menunggu.');

        $booking->update([
            'reschedule_status' => 'rejected',
        ]);

        app(CustomerNotificationService::class)->bookingRescheduleRejected($booking->fresh(['treatment']));

        return back()->with('success', "Permohonan reschedule booking {$booking->booking_code} telah ditolak. Jadwal tetap sesuai waktu semula.");
    }

    /**
     * Complete an booking and award loyalty points.
     */
    public function complete(Request $request, int|string $id): RedirectResponse
    {
        $pointsResult = DB::transaction(function () use ($id, $request): array {
            $booking = Booking::with(['user', 'treatment', 'items.item', 'orders'])
                ->where(function ($query) use ($id): void {
                    $query->where('id', $id)->orWhere('booking_code', $id);
                })
                ->lockForUpdate()
                ->firstOrFail();

            if ($booking->status === 'completed') {
                return [
                    'booking' => $booking,
                    'awarded' => false,
                    'points' => 0,
                    'upgraded_tier' => null,
                ];
            }

            if ($booking->status !== 'confirmed') {
                abort(422, 'Hanya booking yang sudah dikonfirmasi yang dapat diselesaikan.');
            }

            $hasActiveOrder = $booking->hasActiveOrder();

            // Optional points adjustment by cashier at completion
            if ($request->has('points_used') && $booking->user) {
                $requestedPoints = max(0, (int) $request->input('points_used'));
                $discountCalc = Setting::calculatePointDiscount(
                    $requestedPoints,
                    (float) ($booking->gross_price ?: $booking->price),
                    (int) $booking->user->available_points
                );

                $booking->update([
                    'points_used' => $discountCalc['points_used'],
                    'point_discount_amount' => $discountCalc['discount_amount'],
                    'point_rate_snapshot' => $discountCalc['rate'],
                    'price' => $discountCalc['net_price'],
                ]);
            }

            // Execute atomic point redemption if points are used
            if ($booking->points_used > 0) {
                app(LoyaltyPointService::class)->redeemPointsForBooking(
                    $booking,
                    (int) $booking->points_used,
                    auth()->user()
                );
            }

            $rawPaymentMethod = $request->input('payment_method')
                ?: ($booking->getRawOriginal('payment_method') ?: 'Cash');

            $booking->update([
                'status' => 'completed',
                'payment_status' => 'paid',
                'payment_method' => $rawPaymentMethod,
                'paid_at' => $booking->paid_at ?: now(),
            ]);

            // Decrement inventory for any product add-ons using FEFO (skip if prepaid order already deducted it)
            if (! $hasActiveOrder) {
                foreach ($booking->items as $aptItem) {
                    if ($aptItem->item && $aptItem->item->isProduct()) {
                        $qty = max(1, (int) $aptItem->quantity);
                        app(InventoryService::class)->deductStockFefo(
                            $aptItem->item,
                            $qty,
                            "Selesai Booking ({$booking->booking_code})",
                            'Booking',
                            $booking->booking_code,
                            auth()->user()
                        );
                    }
                }
            }

            // Award and synchronize loyalty points before recording unified Order so Order.points_earned stays exact
            $result = $booking->fresh(['user', 'treatment', 'items'])->awardLoyaltyPoints();
            $booking = $booking->fresh(['user', 'treatment', 'items', 'order']);

            $creditedPoints = $booking->user_id
                ? app(LoyaltyPointService::class)->getNetActiveAwardedPointsForBooking($booking, (int) $booking->user_id)
                : 0;
            if ($creditedPoints <= 0 && ! empty($result['awarded'])) {
                $creditedPoints = (int) $result['points'];
            }

            // Record unified Order for cashier records if no active order exists
            if (! $hasActiveOrder) {
                $subtotal = (float) ($booking->gross_price ?: $booking->price);
                $discount = (float) $booking->point_discount_amount;
                $netTotal = (float) $booking->price;

                $order = Order::create([
                    'order_code' => Order::generateOrderCode($booking),
                    'booking_id' => $booking->id,
                    'user_id' => $booking->user_id,
                    'customer_type' => $booking->user_id ? 'member' : 'guest',
                    'customer_name' => $booking->user ? $booking->user->name : ($booking->guest_name ?? 'Pelanggan'),
                    'customer_phone' => $booking->user ? $booking->user->phone : $booking->guest_phone,
                    'customer_email' => $booking->user ? $booking->user->email : $booking->guest_email,
                    'source' => 'booking',
                    'subtotal' => $subtotal,
                    'discount_amount' => 0,
                    'points_used' => (int) $booking->points_used,
                    'point_discount_amount' => $discount,
                    'total_amount' => $netTotal,
                    'points_earned' => $creditedPoints,
                    'points_awarded_at' => $creditedPoints > 0 ? now() : null,
                    'payment_status' => 'paid',
                    'payment_method' => $booking->payment_method,
                    'transaction_reference' => $request->input('transaction_reference'),
                    'paid_at' => now(),
                    'cashier_id' => auth()->id(),
                    'notes' => 'Diselesaikan via modul Booking.',
                ]);

                if ($booking->items->isNotEmpty()) {
                    foreach ($booking->items as $aptItem) {
                        $order->items()->create([
                            'item_id' => $aptItem->item_id,
                            'item_type' => $aptItem->item_type ?: ($aptItem->item?->type ?? 'treatment'),
                            'item_name_snapshot' => $aptItem->item_name_snapshot ?: ($aptItem->item?->name ?? 'Layanan'),
                            'item_sku_snapshot' => null,
                            'quantity' => $aptItem->quantity ?: 1,
                            'unit_price' => (float) $aptItem->price,
                            'discount_amount' => 0,
                            'subtotal' => ((float) $aptItem->price) * ($aptItem->quantity ?: 1),
                            'assigned_staff_id' => $booking->team_member_id,
                            'points_earned' => (int) ($aptItem->points_earned ?? 0),
                        ]);
                    }
                } elseif ($booking->item_id) {
                    $order->items()->create([
                        'item_id' => $booking->item_id,
                        'item_type' => 'treatment',
                        'item_name_snapshot' => $booking->treatment?->name ?? 'Treatment',
                        'item_sku_snapshot' => null,
                        'quantity' => 1,
                        'unit_price' => (float) ($booking->treatment?->effective_price ?: $booking->price),
                        'discount_amount' => 0,
                        'subtotal' => (float) ($booking->treatment?->effective_price ?: $booking->price),
                        'assigned_staff_id' => $booking->team_member_id,
                        'points_earned' => $creditedPoints,
                    ]);
                }
            } elseif ($activeOrder = $booking->orders()->whereRaw('LOWER(payment_status) != ?', ['refunded'])->latest('id')->first()) {
                $activeOrder->update([
                    'points_used' => (int) $booking->points_used,
                    'point_discount_amount' => (float) $booking->point_discount_amount,
                    'total_amount' => (float) $booking->price,
                    'points_earned' => $creditedPoints,
                    'points_awarded_at' => $creditedPoints > 0 ? now() : $activeOrder->points_awarded_at,
                ]);
            }

            $result['booking'] = $booking->fresh(['user', 'treatment']);

            return $result;
        });

        $booking = $pointsResult['booking'];

        $message = "Booking {$booking->booking_code} telah SELESAI (Completed)!";
        if ($booking->points_used > 0) {
            $message .= ' Potongan '.number_format($booking->points_used, 0, ',', '.').' poin (Rp '.number_format($booking->point_discount_amount, 0, ',', '.').') telah didebit dari akun member.';
        }
        if (! empty($pointsResult['awarded'])) {
            $message .= " Poin loyalitas baru (+{$pointsResult['points']} pts) berhasil dikreditkan ke member.";
            if (! empty($pointsResult['upgraded_tier'])) {
                $message .= " Selamat! Member berhasil naik ke tier {$pointsResult['upgraded_tier']->name}!";
            }
        }

        return back()->with('success', $message);
    }

    /**
     * Download or stream receipt invoice PDF for an booking.
     */
    public function downloadReceiptPdf(Request $request, string|int $id): Response
    {
        $booking = Booking::with([
            'treatment',
            'user.membershipTier',
            'teamMember',
            'items.item',
            'order.items.item',
            'order.items.assignedStaff',
            'order.cashier',
        ])
            ->where('id', $id)
            ->orWhere('booking_code', $id)
            ->firstOrFail();

        // Self-healing: If completed but active order record does not exist yet (e.g. historical/seeded data), create it
        if (! $booking->hasActiveOrder() && $booking->status === 'completed') {
            $subtotal = (float) ($booking->gross_price ?: $booking->price);
            $discount = (float) $booking->point_discount_amount;
            $netTotal = (float) $booking->price;

            $order = Order::create([
                'order_code' => Order::generateOrderCode($booking),
                'booking_id' => $booking->id,
                'user_id' => $booking->user_id,
                'customer_type' => $booking->user_id ? 'member' : 'guest',
                'customer_name' => $booking->user ? $booking->user->name : ($booking->guest_name ?? 'Pelanggan'),
                'customer_phone' => $booking->user ? $booking->user->phone : $booking->guest_phone,
                'customer_email' => $booking->user ? $booking->user->email : $booking->guest_email,
                'source' => 'booking',
                'subtotal' => $subtotal,
                'discount_amount' => 0,
                'points_used' => (int) $booking->points_used,
                'point_discount_amount' => $discount,
                'total_amount' => $netTotal,
                'points_earned' => (int) $booking->points_earned,
                'points_awarded_at' => $booking->points_earned > 0 ? now() : null,
                'payment_status' => strtolower((string) ($booking->getRawOriginal('payment_status') ?: 'paid')),
                'payment_method' => $booking->getRawOriginal('payment_method') ?: 'Cash',
                'transaction_reference' => $booking->transaction_code,
                'paid_at' => $booking->paid_at ?: now(),
                'cashier_id' => auth()->id(),
                'notes' => 'Diselesaikan via modul Booking.',
            ]);

            if ($booking->items->isNotEmpty()) {
                foreach ($booking->items as $aptItem) {
                    $order->items()->create([
                        'item_id' => $aptItem->item_id,
                        'item_type' => $aptItem->item_type ?: ($aptItem->item?->type ?? 'treatment'),
                        'item_name_snapshot' => $aptItem->item_name_snapshot ?: ($aptItem->item?->name ?? 'Layanan'),
                        'item_sku_snapshot' => null,
                        'quantity' => $aptItem->quantity ?: 1,
                        'unit_price' => (float) $aptItem->price,
                        'discount_amount' => 0,
                        'subtotal' => ((float) $aptItem->price) * ($aptItem->quantity ?: 1),
                        'assigned_staff_id' => $booking->team_member_id,
                        'points_earned' => (int) ($aptItem->points_earned ?? 0),
                    ]);
                }
            } elseif ($booking->item_id) {
                $order->items()->create([
                    'item_id' => $booking->item_id,
                    'item_type' => 'treatment',
                    'item_name_snapshot' => $booking->treatment?->name ?? 'Treatment',
                    'item_sku_snapshot' => null,
                    'quantity' => 1,
                    'unit_price' => (float) ($booking->treatment?->effective_price ?: $booking->price),
                    'discount_amount' => 0,
                    'subtotal' => (float) ($booking->treatment?->effective_price ?: $booking->price),
                    'assigned_staff_id' => $booking->team_member_id,
                    'points_earned' => (int) $booking->points_earned,
                ]);
            }

            $booking->load(['order.items.item', 'order.items.assignedStaff', 'order.cashier']);
        }

        /** @var Order|null $order */
        $order = $booking->order;

        if (! $order) {
            abort(404, 'Bukti faktur kasir untuk booking ini belum tersedia. Pastikan status booking sudah diselesaikan.');
        }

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
            'statusBadgeText' => $order->payment_status === 'paid' ? 'LUNAS' : strtoupper($order->payment_status),
            'statusBadgeClass' => $order->payment_status === 'paid' ? 'badge-success' : 'badge-warning',
            'order' => $order,
            'receiptFooterNote' => $receiptFooterNote,
        ];

        return $this->pdfService->render('pdf.pos.receipt', $data, $options, $request);
    }

    /**
     * Reopen a completed booking back to confirmed status (Correction / Mistake recovery).
     */
    public function reopen(Request $request, string|int $id): RedirectResponse
    {
        $validated = $request->validate([
            'reopen_reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reopen_reason.required' => 'Wajib mengisi alasan pembatalan penyelesaian / koreksi status.',
            'reopen_reason.min' => 'Alasan koreksi minimal 5 karakter.',
        ]);

        $booking = Booking::with(['order', 'orders', 'user'])
            ->where('id', $id)
            ->orWhere('booking_code', $id)
            ->firstOrFail();

        if ($booking->status !== 'completed') {
            return back()->with('error', 'Hanya booking berstatus Completed yang dapat dikoreksi.');
        }

        DB::transaction(function () use ($booking, $validated) {
            $actor = auth()->user();

            $activeOrders = $booking->orders()
                ->whereRaw('LOWER(payment_status) != ?', ['refunded'])
                ->get();

            // If active order(s) exist, refund/cancel them to claw back points and restore stock
            foreach ($activeOrders as $activeOrder) {
                app(OrderService::class)->refundOrder(
                    $activeOrder,
                    'Koreksi status booking: '.$validated['reopen_reason'],
                    $actor
                );
            }

            // Ensure any remaining pre-debited redemption points without active Order refund are restored cleanly
            app(LoyaltyPointService::class)->refundBookingPoints(
                $booking->fresh(),
                'Koreksi status booking: '.$validated['reopen_reason'],
                $actor
            );

            $freshApt = $booking->fresh();
            $grossPrice = (float) ($freshApt->gross_price ?: $freshApt->price);

            $freshApt->update([
                'status' => 'confirmed',
                'payment_status' => 'unpaid',
                'points_used' => 0,
                'point_discount_amount' => 0,
                'price' => $grossPrice,
                'paid_at' => null,
            ]);

            AuditLog::record(
                $actor,
                'booking.reopened',
                "Membuka kembali booking {$booking->booking_code} ke status Confirmed. Alasan: {$validated['reopen_reason']}",
                ['booking_id' => $booking->id, 'booking_code' => $booking->booking_code]
            );
        });

        return back()->with('success', "Booking {$booking->booking_code} berhasil dibuka kembali ke status Terkonfirmasi (Confirmed). Silakan lakukan penyesuaian yang diperlukan.");
    }

    public function approveCancellation(int|string $id): RedirectResponse
    {
        $booking = Booking::where(function ($query) use ($id): void {
            $query->where('id', $id)->orWhere('booking_code', $id);
        })->firstOrFail();

        abort_unless($booking->cancellation_status === 'pending', 422, 'Tidak ada permohonan pembatalan yang menunggu.');

        // Refund points if previously redeemed
        app(LoyaltyPointService::class)->refundBookingPoints($booking, 'Permohonan pembatalan disetujui klinik', auth()->user());

        $booking->update([
            'status' => 'cancelled',
            'cancellation_status' => 'approved',
        ]);
        app(CustomerNotificationService::class)->cancellationApproved($booking->fresh(['treatment']));

        return back()->with('success', "Permohonan pembatalan {$booking->booking_code} disetujui.");
    }

    public function rejectCancellation(int|string $id): RedirectResponse
    {
        $booking = Booking::where(function ($query) use ($id): void {
            $query->where('id', $id)->orWhere('booking_code', $id);
        })->firstOrFail();

        abort_unless($booking->cancellation_status === 'pending', 422, 'Tidak ada permohonan pembatalan yang menunggu.');

        $booking->update(['cancellation_status' => 'rejected']);
        app(CustomerNotificationService::class)->cancellationRejected($booking->fresh(['treatment']));

        return back()->with('success', "Permohonan pembatalan {$booking->booking_code} ditolak.");
    }

    /**
     * Update payment status (Paid, Unpaid, Refunded).
     */
    public function updatePayment(Request $request, int|string $id): RedirectResponse
    {
        $booking = Booking::where('id', $id)->orWhere('booking_code', $id)->firstOrFail();

        $validated = $request->validate([
            'payment_status' => ['required', 'in:paid,unpaid,refunded,Paid,Unpaid,Refunded'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'transaction_code' => ['nullable', 'string', 'max:100', Rule::unique('bookings', 'transaction_code')->ignore($booking->id)],
            'payment_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $status = strtolower($validated['payment_status']);
        $transactionCode = ! empty(trim((string) ($validated['transaction_code'] ?? ''))) ? trim((string) $validated['transaction_code']) : null;
        $paymentNotes = ! empty(trim((string) ($validated['payment_notes'] ?? ''))) ? trim((string) $validated['payment_notes']) : null;

        if ($status === 'refunded' && $booking->hasActiveOrder()) {
            $activeOrders = $booking->orders()
                ->whereRaw('LOWER(payment_status) != ?', ['refunded'])
                ->get();

            foreach ($activeOrders as $activeOrder) {
                app(OrderService::class)->refundOrder(
                    $activeOrder,
                    $paymentNotes ?: 'Status pembayaran diubah menjadi Refunded oleh kasir',
                    auth()->user()
                );
            }
        }

        $booking->update([
            'payment_status' => $status,
            'payment_method' => $validated['payment_method'] ?? $booking->payment_method,
            'paid_at' => $status === 'paid' ? ($booking->paid_at ?: now()) : null,
            'transaction_code' => $transactionCode,
            'payment_notes' => $paymentNotes,
        ]);

        // Sinkronisasi faktur kasir terkait jika ada dan tidak dalam proses refund terpisah
        if ($status !== 'refunded' && $booking->hasOrder() && $booking->order) {
            $booking->order->update([
                'payment_status' => $status,
                'payment_method' => $booking->payment_method,
                'transaction_reference' => $transactionCode,
                'notes' => $paymentNotes ?: $booking->order->notes,
                'paid_at' => $booking->paid_at,
            ]);
        }

        if ($status === 'paid') {
            if ($booking->points_used > 0) {
                app(LoyaltyPointService::class)->redeemPointsForBooking($booking, (int) $booking->points_used, auth()->user());
            }

            if ($booking->status === 'completed') {
                $booking->fresh(['user', 'treatment', 'items'])->awardLoyaltyPoints(auth()->user()?->name ?? 'Admin Kasir');
            }
        } elseif ($status === 'refunded') {
            app(LoyaltyPointService::class)->refundBookingPoints($booking->fresh(), 'Status pembayaran diubah menjadi Refunded oleh kasir', auth()->user());
        }

        return back()->with('success', "Status pembayaran booking {$booking->booking_code} berhasil diperbarui.");
    }

    /**
     * Cancel an booking.
     */
    public function cancel(Request $request, int|string $id): RedirectResponse
    {
        $booking = Booking::where('id', $id)->orWhere('booking_code', $id)->firstOrFail();

        if ($booking->status === 'completed' && $booking->hasActiveOrder()) {
            return back()->with('error', 'Booking sudah selesai dan memiliki transaksi lunas. Gunakan fitur Buka Kembali / Refund terlebih dahulu.');
        }

        app(LoyaltyPointService::class)->refundBookingPoints(
            $booking,
            $request->input('cancellation_reason', 'Dibatalkan oleh staf klinik.'),
            auth()->user()
        );

        $booking->update([
            'status' => 'cancelled',
            'cancellation_reason' => $request->input('cancellation_reason', 'Dibatalkan oleh staf klinik.'),
        ]);

        return back()->with('success', "Booking {$booking->booking_code} telah DIBATALKAN.");
    }

    /**
     * Add an item (treatment add-on or product) to the booking.
     */
    public function addItem(Request $request, int|string $id): RedirectResponse
    {
        $booking = Booking::with(['items', 'treatment'])
            ->where('id', $id)
            ->orWhere('booking_code', $id)
            ->firstOrFail();

        abort_if(in_array($booking->status, ['completed', 'cancelled'], true), 422, 'Tidak dapat menambah item pada booking yang sudah selesai atau dibatalkan.');

        $validated = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $item = Item::findOrFail($validated['item_id']);
        $qty = (int) $validated['quantity'];

        // If items collection is empty and booking has base treatment, snapshot it first
        if ($booking->items->isEmpty() && $booking->item_id) {
            $booking->items()->create([
                'item_id' => $booking->item_id,
                'item_type' => 'treatment',
                'item_name_snapshot' => $booking->treatment?->name ?? 'Treatment Utama',
                'quantity' => 1,
                'price' => (float) ($booking->treatment?->effective_price ?: $booking->price),
                'duration_minutes' => (int) ($booking->treatment?->duration_minutes ?: 60),
                'points_earned' => (int) ($booking->treatment?->points_earned ?: 0),
            ]);
        }

        // Check if item already exists in booking items
        $existing = $booking->items()->where('item_id', $item->id)->first();
        if ($existing) {
            $existing->increment('quantity', $qty);
        } else {
            $booking->items()->create([
                'item_id' => $item->id,
                'item_type' => $item->type,
                'item_name_snapshot' => $item->name,
                'quantity' => $qty,
                'price' => (float) $item->effective_price,
                'duration_minutes' => $item->isTreatment() ? (int) ($item->duration_minutes ?: 30) : 0,
                'points_earned' => (int) ($item->points_earned ?: 0),
            ]);
        }

        $this->syncBookingTotals($booking);

        return back()->with('success', "Item {$item->name} (x{$qty}) berhasil ditambahkan ke jadwal booking.");
    }

    /**
     * Remove an item from the booking.
     */
    public function removeItem(int|string $id, int|string $itemId): RedirectResponse
    {
        $booking = Booking::with(['items'])
            ->where('id', $id)
            ->orWhere('booking_code', $id)
            ->firstOrFail();

        abort_if(in_array($booking->status, ['completed', 'cancelled'], true), 422, 'Tidak dapat menghapus item dari booking yang sudah selesai atau dibatalkan.');

        $bookingItem = $booking->items()->where('id', $itemId)->firstOrFail();
        $name = $bookingItem->item_name_snapshot;
        $bookingItem->delete();

        $this->syncBookingTotals($booking);

        return back()->with('success', "Item {$name} berhasil dihapus dari booking.");
    }

    /**
     * Recalculate gross price, net price, duration, and points for booking based on items.
     */
    private function syncBookingTotals(Booking $booking): void
    {
        $booking->load(['items', 'user.membershipTier']);

        if ($booking->items->isNotEmpty()) {
            $gross = 0.0;
            $duration = 0;
            $fixedPoints = 0;

            foreach ($booking->items as $it) {
                $gross += ((float) $it->price) * $it->quantity;
                $duration += ((int) $it->duration_minutes) * $it->quantity;
                $fixedPoints += max(0, (int) $it->points_earned) * $it->quantity;
            }

            $discount = (float) $booking->point_discount_amount;
            $net = max(0.0, $gross - $discount);
            $tierName = $booking->user?->membershipTier?->name ?? $booking->user?->tier_name ?? 'Bronze';
            $estimatedPoints = Setting::calculateRewardPoints($net, $fixedPoints, $tierName);

            $booking->update([
                'gross_price' => $gross,
                'price' => $net,
                'duration_minutes' => max(15, $duration),
                'points_earned' => $estimatedPoints,
            ]);
        }
    }
}
