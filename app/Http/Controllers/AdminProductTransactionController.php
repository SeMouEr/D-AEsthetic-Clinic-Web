<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\PointTransaction;
use App\Models\Product;
use App\Models\ProductTransaction;
use App\Models\Setting;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\LoyaltyPointService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminProductTransactionController extends Controller
{
    /**
     * Display a listing of product sales transactions.
     */
    public function index(Request $request): View
    {
        $search = $request->query('search');

        $query = ProductTransaction::with(['user', 'product', 'admin'])->latest();

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('transaction_code', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('member_id', 'like', "%{$search}%"))
                    ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$search}%"));
            });
        }

        $transactions = $query->paginate(50)->withQueryString();

        $todayTransactions = ProductTransaction::whereDate('created_at', today())->where('payment_status', 'paid')->get();
        $stats = [
            'total_sales_today' => $todayTransactions->sum('total_price'),
            'total_orders_today' => $todayTransactions->count(),
            'total_points_awarded' => $todayTransactions->sum('points_awarded'),
            'total_all_time' => ProductTransaction::where('payment_status', 'paid')->count(),
        ];

        $products = Product::where('status', 'active')->where('stock', '>', 0)->orderBy('name')->get();
        $members = User::where('role', 'customer')->orderBy('name')->get(['id', 'name', 'member_id', 'phone']);
        $loyaltyPolicy = [
            'enabled' => Setting::isTreatmentPointsEnabled(),
            'method' => Setting::getTreatmentPointMethod(),
            'threshold' => Setting::getTreatmentSpendThreshold(),
            'points_per_threshold' => Setting::getTreatmentPointsPerThreshold(),
            'points_per_ten_thousand' => max(1, (int) Setting::get('points_per_ten_thousand', 1)),
        ];

        return view('pages.admin.products.transactions', compact('transactions', 'stats', 'products', 'members', 'loyaltyPolicy', 'search'));
    }

    /**
     * Store a newly created product transaction (Manual Cashier).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'user_id' => ['nullable', 'exists:users,id'],
            'payment_method' => ['required', 'string', 'in:Cash,QRIS,Transfer,Debit Card,Credit Card'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'item_id.required' => 'Pilih produk yang dibeli.',
            'quantity.min' => 'Jumlah pembelian minimal 1 pcs.',
            'payment_method.required' => 'Pilih metode pembayaran.',
        ]);

        return DB::transaction(function () use ($validated, $request) {
            $product = Product::where('id', $validated['item_id'])->lockForUpdate()->firstOrFail();

            $qty = (int) $validated['quantity'];
            if ($product->stock < $qty) {
                return back()->withInput()->withErrors([
                    'quantity' => "Stok produk '{$product->name}' tidak mencukupi. Sisa stok: {$product->stock} pcs.",
                ]);
            }

            $unitPrice = (float) $product->effective_price;
            $totalPrice = $unitPrice * $qty;
            $fixedRewardPoints = max(0, (int) $product->points_earned) * $qty;

            $customerUser = ! empty($validated['user_id']) ? User::whereKey($validated['user_id'])->first() : null;
            $tierName = $customerUser?->tier_name;
            $pointsAwarded = Setting::calculateRewardPoints($totalPrice, $fixedRewardPoints, $tierName);

            // Generate unique transaction code
            $code = 'TRX-PRD-'.date('Ymd').'-'.str_pad((string) (ProductTransaction::count() + 1), 4, '0', STR_PAD_LEFT);

            // Deduct stock via FEFO engine (synchronizes item_batches and records inventory_movements)
            app(InventoryService::class)->deductStockFefo(
                $product,
                $qty,
                "Penjualan Produk Kasir (#{$code})",
                'ProductTransaction',
                $code,
                auth()->user()
            );

            // Create Transaction record
            $transaction = ProductTransaction::create([
                'transaction_code' => $code,
                'user_id' => $validated['user_id'] ?? null,
                'item_id' => $product->id,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'total_price' => $totalPrice,
                'points_awarded' => $pointsAwarded,
                'payment_method' => $validated['payment_method'],
                'payment_status' => 'paid',
                'paid_at' => now(),
                'admin_id' => auth()->id(),
                'notes' => $validated['notes'] ?? null,
            ]);

            // If customer/member is selected, credit loyalty points and auto-upgrade tier
            $memberName = 'Non-Member (Walk-in)';
            if (! empty($validated['user_id'])) {
                $user = User::whereKey($validated['user_id'])->lockForUpdate()->first();
                if ($user) {
                    $memberName = $user->name;
                    if ($pointsAwarded > 0) {
                        $user->increment('available_points', $pointsAwarded);
                        $user->increment('lifetime_points', $pointsAwarded);

                        PointTransaction::create([
                            'user_id' => $user->id,
                            'amount' => $pointsAwarded,
                            'direction' => 'credit',
                            'affects_tier' => true,
                            'tier_points_amount' => $pointsAwarded,
                            'type' => 'product',
                            'source' => 'Manual Cashier',
                            'description' => "Poin pembelian {$product->name} ({$qty} pcs) #{$code}",
                            'created_by' => auth()->user()?->name ?? 'Kasir Klinik',
                            'idempotency_key' => "product_transaction_{$transaction->id}",
                            'reference_id' => $code,
                        ]);

                        $user->checkAndUpgradeTier();

                        Notification::create([
                            'user_id' => $user->id,
                            'title' => 'Pembelian Produk Sukses',
                            'message' => "Terima kasih telah berbelanja {$product->name} ({$qty} pcs). Anda memperoleh +{$pointsAwarded} poin loyalty.",
                            'icon' => 'shopping-bag',
                            'type' => 'transaction',
                        ]);
                    }

                    // Qualifying activity: extend points expiry for product purchase
                    app(LoyaltyPointService::class)->extendExpiryOnProductPurchase($user, $transaction->paid_at ?: now());
                }
            }

            // Record Audit Log
            AuditLog::create([
                'user_id' => auth()->id(),
                'actor_name' => auth()->user()?->name ?? 'Kasir Klinik',
                'action' => "Penjualan Produk #{$code}",
                'description' => "Transaksi kasir manual: {$product->name} ({$qty} pcs) untuk {$memberName}. Total Rp ".number_format($totalPrice, 0, ',', '.'),
                'ip_address' => $request->ip(),
            ]);

            return redirect()->route('admin.products.transactions')->with('success', "Transaksi kasir #{$code} berhasil dicatat. Stok berkurang {$qty} pcs.");
        });
    }
}
