<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Treatment;
use App\Models\User;
use App\Services\ImageOptimizerService;
use App\Support\CustomerNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private readonly ImageOptimizerService $imageOptimizer) {}

    /**
     * Show booking wizard page.
     */
    public function create(Request $request): View
    {
        $treatments = Treatment::with('category')
            ->active()
            ->get()
            ->map(function ($treatment) {
                return [
                    'id' => $treatment->id,
                    'slug' => $treatment->slug,
                    'name' => $treatment->name,
                    'category' => $treatment->category_name,
                    'description' => $treatment->short_description,
                    'price' => (float) $treatment->normal_price,
                    'promo_price' => $treatment->hasActivePromo() ? (float) $treatment->promo_price : null,
                    'duration' => $treatment->duration_minutes,
                    'points' => (int) $treatment->points,
                    'image' => $treatment->image,
                ];
            });

        // Active products with stock > 0 for optional add-on during booking
        $products = Product::with('category')
            ->active()
            ->where('stock', '>', 0)
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'slug' => $product->slug,
                    'name' => $product->name,
                    'category' => $product->category_name,
                    'description' => $product->description,
                    'price' => (float) $product->normal_price,
                    'promo_price' => $product->hasActivePromo() ? (float) $product->promo_price : null,
                    'stock' => (int) $product->stock,
                    'size' => $product->size,
                    'image' => $product->image,
                ];
            });

        $preselected = $request->query('treatment');

        $userProfile = null;
        if (auth()->check()) {
            $user = auth()->user();
            $userProfile = [
                'name' => $user->name,
                'email' => $user->email,
                'whatsapp' => $user->phone ?? '',
            ];
        }

        $bookingSlots = Setting::getValidBookingSlots();
        $userPoints = auth()->check() ? (int) auth()->user()->available_points : 0;
        $pointRedemption = [
            'enabled' => Setting::isPointRedemptionEnabled(),
            'rate' => Setting::getPointExchangeRate(),
            'min' => Setting::getPointMinRedeem(),
            'max_percent' => Setting::getPointMaxDiscountPercent(),
        ];
        $loyaltyPolicy = [
            'enabled' => Setting::isTreatmentPointsEnabled(),
            'method' => Setting::getTreatmentPointMethod(),
            'threshold' => Setting::getTreatmentSpendThreshold(),
            'points_per_threshold' => Setting::getTreatmentPointsPerThreshold(),
        ];

        return view('pages.booking.create', compact('treatments', 'products', 'preselected', 'userProfile', 'bookingSlots', 'userPoints', 'pointRedemption', 'loyaltyPolicy'));
    }

    /**
     * Store booking from booking wizard.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'treatment' => ['nullable'],
            'treatment_slug' => ['nullable', 'string'],
            'treatment_id' => ['nullable'],
            'date' => [
                'required',
                'date',
                'after_or_equal:today',
                function (string $attribute, string $value, \Closure $fail): void {
                    if (! Setting::hasAvailableBookingSlotsOnDate($value)) {
                        $fail('Tanggal yang dipilih sudah lewat atau jam operasional untuk tanggal tersebut telah berakhir.');
                    }
                },
            ],
            'time' => [
                'required',
                'date_format:H:i',
                function (string $attribute, string $value, \Closure $fail) use ($request): void {
                    if (! Setting::isValidBookingSlot($value)) {
                        $fail('Pilih waktu booking yang valid sesuai jadwal operasional klinik.');
                    } elseif (! Setting::isBookingTimeAvailable($request->input('date'), $value)) {
                        $fail('Jam booking tersebut sudah lewat. Pilih jam lain yang masih tersedia.');
                    }
                },
            ],
            'name' => ['required', 'string', 'max:255', 'regex:/^[\pL\s\'\.,\-]+$/u'],
            'whatsapp' => ['required', 'string', 'max:25'],
            'email' => ['required', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'points_used' => ['nullable', 'integer', 'min:0'],
            'before_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:20480'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.regex' => 'Nama lengkap hanya boleh berisi huruf (tidak boleh mengandung angka).',
        ]);

        // Resolve treatment(s)
        $treatmentIds = [];
        if ($request->has('treatment_ids') && is_array($request->input('treatment_ids'))) {
            $treatmentIds = array_filter(array_map('intval', $request->input('treatment_ids')));
        } elseif ($request->has('treatments') && is_array($request->input('treatments'))) {
            foreach ($request->input('treatments') as $t) {
                if (is_array($t) && ! empty($t['id'])) {
                    $treatmentIds[] = (int) $t['id'];
                } elseif (is_numeric($t)) {
                    $treatmentIds[] = (int) $t;
                }
            }
        }

        // Deduplicate treatments (cannot select same treatment twice)
        $treatmentIds = array_values(array_unique($treatmentIds));

        // Fallback for single treatment selection
        if (empty($treatmentIds)) {
            $treatmentSlug = $validated['treatment_slug']
                ?? (is_array($request->treatment) ? ($request->treatment['slug'] ?? null) : $request->treatment);

            $treatmentId = $validated['treatment_id']
                ?? (is_array($request->treatment) ? ($request->treatment['id'] ?? null) : null);

            if ($treatmentId) {
                $treatmentIds[] = (int) $treatmentId;
            } elseif ($treatmentSlug) {
                $foundId = Treatment::active()->where('slug', $treatmentSlug)->value('id');
                if ($foundId) {
                    $treatmentIds[] = (int) $foundId;
                }
            }
        }

        $selectedTreatments = Treatment::active()
            ->whereIn('id', $treatmentIds)
            ->get();

        if ($selectedTreatments->isEmpty()) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Layanan treatment yang dipilih tidak valid atau sudah tidak aktif.',
                    'errors' => ['treatment' => ['Pilih minimal satu layanan treatment yang tersedia.']],
                ], 422);
            }

            return back()->withErrors(['treatment' => 'Pilih minimal satu layanan treatment yang valid.'])->withInput();
        }

        $primaryTreatment = $selectedTreatments->first();
        $totalTreatmentGrossPrice = (float) $selectedTreatments->sum(fn ($t) => (float) $t->effective_price);
        $totalDuration = (int) $selectedTreatments->sum(fn ($t) => (int) ($t->duration_minutes ?: 60));

        // Resolve optional skincare products (if any selected)
        $productSelections = []; // item_id => quantity
        if ($request->has('products') && is_array($request->input('products'))) {
            foreach ($request->input('products') as $p) {
                if (is_array($p) && ! empty($p['id'])) {
                    $qty = max(1, (int) ($p['quantity'] ?? 1));
                    $productSelections[(int) $p['id']] = $qty;
                } elseif (is_numeric($p)) {
                    $productSelections[(int) $p] = 1;
                }
            }
        } elseif ($request->has('product_ids') && is_array($request->input('product_ids'))) {
            foreach ($request->input('product_ids') as $pId) {
                if (is_numeric($pId)) {
                    $productSelections[(int) $pId] = 1;
                }
            }
        }

        $selectedProducts = collect();
        $totalProductGrossPrice = 0.0;
        if (! empty($productSelections)) {
            $selectedProducts = Product::where('status', 'active')
                ->whereIn('id', array_keys($productSelections))
                ->get();

            foreach ($selectedProducts as $prod) {
                $qty = $productSelections[$prod->id] ?? 1;
                $totalProductGrossPrice += ((float) $prod->effective_price) * $qty;
            }
        }

        $totalGrossPrice = $totalTreatmentGrossPrice + $totalProductGrossPrice;

        // Determine user relation
        $user = auth()->user();
        $userId = $user?->id;
        $bookingCode = Booking::generateBookingCode();

        $pointsRequested = max(0, (int) $request->input('points_used', 0));
        $pointsUsed = 0;
        $pointDiscount = 0.0;
        $finalPrice = $totalGrossPrice;
        $rate = 0;

        if ($userId && $pointsRequested > 0 && Setting::isPointRedemptionEnabled()) {
            $userAvailablePoints = (int) (auth()->user()?->available_points ?? 0);
            $calc = Setting::calculatePointDiscount($pointsRequested, $totalGrossPrice, $userAvailablePoints);
            $pointsUsed = $calc['points_used'];
            $pointDiscount = $calc['discount_amount'];
            $finalPrice = $calc['net_amount'];
            $rate = $calc['rate'];
        }

        $beforePhotoPath = null;
        if ($request->hasFile('before_photo')) {
            $beforePhotoPath = $this->imageOptimizer->storeOptimized(
                $request->file('before_photo'),
                'booking-photos',
                'local'
            );
        }

        $fixedRewardPoints = (int) $selectedTreatments->sum(
            fn ($treatment): int => max(0, (int) $treatment->points_earned)
        ) + (int) $selectedProducts->sum(
            fn ($product): int => max(0, (int) $product->points_earned) * max(1, (int) ($productSelections[$product->id] ?? 1))
        );

        $booking = Booking::create([
            'booking_code' => $bookingCode,
            'user_id' => $userId,
            'guest_name' => $userId ? null : $validated['name'],
            'guest_phone' => $userId ? null : $validated['whatsapp'],
            'guest_email' => $userId ? null : $validated['email'],
            'item_id' => $primaryTreatment->id,
            'booking_date' => $validated['date'],
            'booking_time' => $validated['time'],
            'duration_minutes' => $totalDuration ?: 60,
            'status' => 'pending',
            'gross_price' => $totalGrossPrice,
            'price' => $finalPrice,
            'points_used' => $pointsUsed,
            'point_discount_amount' => $pointDiscount,
            'point_rate_snapshot' => $rate,
            'customer_notes' => $validated['notes'] ?? null,
            'before_photo_path' => $beforePhotoPath,
            'points_earned' => Setting::calculateRewardPoints((float) $finalPrice, $fixedRewardPoints, $user?->tier_name),
            'payment_status' => 'unpaid',
        ]);

        // Save line items for all treatments
        foreach ($selectedTreatments as $tr) {
            $booking->items()->create([
                'item_id' => $tr->id,
                'item_type' => 'treatment',
                'item_name_snapshot' => $tr->name,
                'quantity' => 1,
                'price' => (float) $tr->effective_price,
                'duration_minutes' => (int) ($tr->duration_minutes ?: 60),
                'points_earned' => (int) ($tr->points_earned ?: 0),
            ]);
        }

        // Save line items for optional products
        foreach ($selectedProducts as $pr) {
            $qty = $productSelections[$pr->id] ?? 1;
            $booking->items()->create([
                'item_id' => $pr->id,
                'item_type' => 'product',
                'item_name_snapshot' => $pr->name,
                'quantity' => $qty,
                'price' => (float) $pr->effective_price,
                'duration_minutes' => 0, // Product adds 0 room minutes
                'points_earned' => (int) ($pr->points_earned ?: 0),
            ]);
        }

        app(CustomerNotificationService::class)->bookingSubmitted($booking->fresh(['treatment', 'items']));

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Booking berhasil diajukan! Jadwal kamu berstatus Pending dan menunggu konfirmasi admin klinik.',
                'booking_code' => $booking->booking_code,
                'whatsapp_url' => $booking->whatsapp_clinic_url,
                'booking' => [
                    'id' => $booking->id,
                    'code' => $booking->booking_code,
                    'treatment' => $booking->treatments_summary,
                    'treatments_count' => $selectedTreatments->count(),
                    'date' => $booking->formatted_date,
                    'time' => $booking->booking_time,
                    'duration' => $totalDuration,
                    'price' => $booking->amount,
                ],
                'redirect_url' => auth()->user()?->isCustomer()
                    ? route('customer.booking.show', $booking->id)
                    : null,
            ]);
        }

        if (auth()->user()?->isCustomer()) {
            return redirect()->route('customer.booking.show', $booking->id)->with([
                'success' => 'Booking berhasil diajukan dan sedang menunggu konfirmasi admin klinik.',
                'just_booked' => true,
            ]);
        }

        return redirect()->route('booking')->with([
            'booking_success' => true,
            'booking_code' => $booking->booking_code,
            'whatsapp_url' => $booking->whatsapp_clinic_url,
        ]);
    }
}
