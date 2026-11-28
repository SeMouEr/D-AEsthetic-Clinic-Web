<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\Product;
use App\Services\ImageOptimizerService;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminProductController extends Controller
{
    public function __construct(private readonly ImageOptimizerService $imageOptimizer) {}

    /**
     * Display a listing of skincare products in the admin console.
     */
    public function index(Request $request): View
    {
        $search = $request->query('search', '');
        $categoryId = $request->query('category_id', '');
        $status = $request->query('status', 'all');
        $sort = $request->query('sort', 'newest');

        // Muat seluruh produk agar filter & sort berjalan instan di client side tanpa reload
        $products = Product::with(['category', 'categories'])->latest()->get();

        $allProducts = Product::all();
        $stats = [
            'total' => $allProducts->count(),
            'active' => $allProducts->where('status', 'active')->count(),
            'low_stock' => $allProducts->where('stock', '<', 10)->where('status', 'active')->count(),
            'promo' => $allProducts->filter(fn ($p) => $p->hasActivePromo() && $p->status === 'active')->count(),
            'archived' => $allProducts->where('status', 'archived')->count(),
        ];

        $categories = Category::forProducts()->withCount('products')->orderBy('name')->get();

        return view('pages.admin.products.index', compact('products', 'categories', 'stats', 'status', 'search', 'categoryId', 'sort'));
    }

    /**
     * Store a newly created product in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProduct($request);

        if ($request->hasFile('image_file')) {
            $path = $this->imageOptimizer->storeOptimized($request->file('image_file'), 'products');
            $validated['image_url'] = $path;
        } elseif (! empty($request->input('image_url'))) {
            $validated['image_url'] = $request->input('image_url');
        } else {
            $validated['image_url'] = 'images/placeholder/product.jpg';
        }

        $validated['benefits'] = Item::parseBenefitsInput($request->input('benefits'));
        $validated['status'] = $request->input('status', 'active');
        $validated['is_featured'] = $validated['status'] !== 'archived'
            && $request->boolean('is_featured', false);

        $initialStock = (int) $validated['stock'];
        $expiredDate = $validated['expired_date'] ?? null;
        $validated['stock'] = 0;
        $validated['unit'] = trim((string) ($validated['unit'] ?? '')) ?: 'Pcs';
        $validated['min_stock_alert'] = max(1, (int) ($validated['min_stock_alert'] ?? 5));
        $validated['inventory_type'] = 'retail';
        unset($validated['expired_date']);

        if (! $request->filled('points_earned')) {
            $validated['points_earned'] = Item::calculateDefaultRewardPoints((float) $validated['normal_price']);
        }

        $product = Product::create($validated);

        app(InventoryService::class)->addStockBatch(
            $product,
            $initialStock,
            $expiredDate,
            null,
            'Stok awal pembuatan produk katalog',
            auth()->user()
        );

        return redirect()->route('admin.products.index')->with('success', "Produk skincare '{$validated['name']}' berhasil ditambahkan.");
    }

    /**
     * Update the specified product in storage.
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $this->validateProduct($request, $product->id);

        if ($request->hasFile('image_file')) {
            if ($product->image_url && ! str_starts_with($product->image_url, 'http') && Storage::disk('public')->exists($product->image_url)) {
                Storage::disk('public')->delete($product->image_url);
            }
            $path = $this->imageOptimizer->storeOptimized($request->file('image_file'), 'products');
            $validated['image_url'] = $path;
        } elseif ($request->filled('image_url')) {
            $validated['image_url'] = $request->input('image_url');
        }

        $validated['benefits'] = Item::parseBenefitsInput($request->input('benefits'));
        $validated['status'] = $request->input('status', $product->status);
        $validated['is_featured'] = $validated['status'] !== 'archived'
            && $request->boolean('is_featured', false);

        unset($validated['stock'], $validated['expired_date']);

        if (! $request->filled('points_earned')) {
            $validated['points_earned'] = Item::calculateDefaultRewardPoints((float) $validated['normal_price']);
        }

        $product->update($validated);

        return redirect()->route('admin.products.index')->with('success', "Produk skincare '{$product->name}' berhasil diperbarui.");
    }

    /**
     * Remove the specified product from storage.
     */
    public function destroy(Product $product): RedirectResponse
    {
        if ($product->image_url && ! str_starts_with($product->image_url, 'http') && Storage::disk('public')->exists($product->image_url)) {
            Storage::disk('public')->delete($product->image_url);
        }

        $productName = $product->name;
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', "Produk '{$productName}' berhasil dihapus.");
    }

    /**
     * Toggle active/archived status for a product.
     */
    public function toggleArchive(Product $product): RedirectResponse|JsonResponse
    {
        $newStatus = $product->status === 'archived' ? 'active' : 'archived';
        $product->update([
            'status' => $newStatus,
            'is_featured' => $newStatus === 'archived' ? false : $product->is_featured,
        ]);

        $message = $newStatus === 'archived' ? 'Produk berhasil diarsipkan.' : 'Produk berhasil diaktifkan kembali.';

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'status' => $newStatus,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Toggle whether an active product is displayed in the homepage featured section.
     */
    public function toggleFeatured(Product $product): RedirectResponse|JsonResponse
    {
        if ($product->status === 'archived') {
            $message = 'Produk arsip tidak dapat dijadikan featured.';

            if (request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 422);
            }

            return back()->with('error', $message);
        }

        $newFeaturedStatus = ! $product->is_featured;
        $product->update(['is_featured' => $newFeaturedStatus]);
        $message = $newFeaturedStatus
            ? 'Produk berhasil ditampilkan sebagai featured di halaman utama.'
            : 'Produk berhasil dihapus dari featured halaman utama.';

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'is_featured' => $newFeaturedStatus,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    private function validateProduct(Request $request, ?int $productId = null): array
    {
        $this->normalizePriceInputs($request);

        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'normal_price' => ['required', 'numeric', 'min:0'],
            'promo_price' => ['nullable', 'numeric', 'min:0', 'lt:normal_price'],
            'promo_start' => ['nullable', 'date'],
            'promo_end' => ['nullable', 'date', 'after_or_equal:promo_start'],
            'stock' => $productId === null ? ['required', 'integer', 'min:1'] : ['nullable', 'integer', 'min:0'],
            'unit' => ['nullable', 'string', 'max:50'],
            'min_stock_alert' => ['nullable', 'integer', 'min:1'],
            'expired_date' => ['nullable', 'date'],
            'size' => ['nullable', 'string', 'max:50'],
            'points_earned' => ['nullable', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'benefits' => ['nullable'],
            'image_file' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:20480'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'status' => ['nullable', 'in:active,draft,archived'],
            'is_featured' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama produk wajib diisi.',
            'normal_price.required' => 'Harga normal wajib diisi.',
            'promo_price.lt' => 'Harga promo harus lebih rendah dari harga normal.',
            'promo_end.after_or_equal' => 'Tanggal akhir promo harus sama atau setelah tanggal mulai promo.',
            'stock.required' => 'Stok awal produk wajib diisi minimal 1.',
            'stock.min' => 'Stok awal produk minimal 1 unit.',
            'min_stock_alert.min' => 'Batas minimum stok menipis minimal 1.',
            'image_file.image' => 'File harus berupa gambar (JPG, PNG, WebP).',
            'image_file.mimes' => 'Format gambar yang diizinkan hanya JPG, PNG, dan WebP.',
            'image_file.max' => 'Ukuran file asli maksimal 20 MB. File di atas 3 MB akan dikompres otomatis.',
        ]);
    }

    private function normalizePriceInputs(Request $request): void
    {
        foreach (['normal_price', 'promo_price'] as $field) {
            if ($request->filled($field)) {
                $request->merge([$field => Item::sanitizeCurrencyInput($request->input($field))]);
            }
        }
    }
}
