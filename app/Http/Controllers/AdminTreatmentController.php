<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Setting;
use App\Models\Treatment;
use App\Services\ImageOptimizerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminTreatmentController extends Controller
{
    public function __construct(private readonly ImageOptimizerService $imageOptimizer) {}

    /**
     * Display a listing of treatments in the admin console.
     */
    public function index(Request $request): View
    {
        $search = $request->query('search', '');
        $categoryId = $request->query('category_id', '');
        $status = $request->query('status', 'all');

        // Muat seluruh katalog agar filter & sort dapat berjalan instan tanpa reload browser
        $treatments = Treatment::with(['categories', 'category'])->latest()->get();

        $activeFeaturedCount = $treatments->where('is_featured', true)->where('status', 'active')->count();
        $stats = [
            'total' => $treatments->count(),
            'active' => $treatments->where('status', 'active')->count(),
            'promo' => $treatments->filter(fn ($t) => $t->hasActivePromo() && $t->status === 'active')->count(),
            'archived' => $treatments->where('status', 'archived')->count(),
            'featured' => $activeFeaturedCount,
            'max_featured' => Treatment::MAX_FEATURED,
        ];

        $categories = Category::forTreatments()->withCount('treatments')->orderBy('name')->get();

        return view('pages.admin.treatments.index', compact('treatments', 'categories', 'stats', 'status', 'search', 'categoryId'));
    }

    /**
     * Store a newly created treatment in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateTreatment($request);

        if ($request->boolean('is_featured') && Treatment::active()->featured()->count() >= Treatment::MAX_FEATURED) {
            return back()->withInput()->withErrors([
                'is_featured' => 'Batas maksimal treatment unggulan tercapai ('.Treatment::MAX_FEATURED.' slot). Nonaktifkan salah satu treatment unggulan lain terlebih dahulu.',
            ]);
        }

        $categoryIds = $this->resolveCategories($request);
        $primaryCategoryId = $categoryIds[0] ?? null;

        $imagePath = $this->resolveImage($request);

        $benefits = $this->formatBenefits($request->input('benefits', []));

        $treatment = Treatment::create([
            'category_id' => $primaryCategoryId,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'benefits' => $benefits,
            'image_url' => $imagePath,
            'normal_price' => $validated['normal_price'],
            'promo_price' => $validated['promo_price'] ?? null,
            'promo_start' => $validated['promo_start'] ?? null,
            'promo_end' => $validated['promo_end'] ?? null,
            'duration_minutes' => $validated['duration_minutes'] ?? 60,
            'staff_type' => $validated['staff_type'] ?? 'Beautician',
            'points_earned' => $validated['points_earned'] ?? (int) (floor(((float) $validated['normal_price']) / max(1, Setting::getTreatmentSpendThreshold())) * max(1, Setting::getTreatmentPointsPerThreshold())),
            'is_featured' => $request->boolean('is_featured'),
            'downtime' => $validated['downtime'] ?? null,
            'suitable_for' => $validated['suitable_for'] ?? null,
            'frequency' => $validated['frequency'] ?? null,
            'status' => 'active',
        ]);

        if (! empty($categoryIds)) {
            $treatment->categories()->sync($categoryIds);
        }

        AuditLog::record(
            action: 'CREATE_TREATMENT',
            module: 'Treatments',
            recordId: (string) $treatment->id,
            newValues: $treatment->toArray(),
            description: 'Menambahkan treatment baru "'.$treatment->name.'" ke katalog.'
        );

        return redirect()->route('admin.treatments.index')->with('success', "Treatment '{$validated['name']}' berhasil ditambahkan ke katalog.");
    }

    /**
     * Update the specified treatment in storage.
     */
    public function update(Request $request, Treatment $treatment): RedirectResponse
    {
        $validated = $this->validateTreatment($request, $treatment);

        if ($request->boolean('is_featured') && ! $treatment->is_featured && Treatment::active()->featured()->count() >= Treatment::MAX_FEATURED) {
            return back()->withInput()->withErrors([
                'is_featured' => 'Batas maksimal treatment unggulan tercapai ('.Treatment::MAX_FEATURED.' slot). Nonaktifkan salah satu treatment unggulan lain terlebih dahulu.',
            ]);
        }

        $categoryIds = $this->resolveCategories($request);
        $primaryCategoryId = ! empty($categoryIds) ? $categoryIds[0] : $treatment->category_id;

        $imagePath = $this->resolveImage($request, $treatment);

        $benefits = $this->formatBenefits($request->input('benefits', []));

        $treatment->update([
            'category_id' => $primaryCategoryId,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'benefits' => $benefits,
            'image_url' => $imagePath,
            'normal_price' => $validated['normal_price'],
            'promo_price' => $validated['promo_price'] ?? null,
            'promo_start' => $validated['promo_start'] ?? null,
            'promo_end' => $validated['promo_end'] ?? null,
            'duration_minutes' => $validated['duration_minutes'] ?? 60,
            'staff_type' => $validated['staff_type'] ?? $treatment->staff_type,
            'points_earned' => $validated['points_earned'] ?? (int) (floor(((float) $validated['normal_price']) / max(1, Setting::getTreatmentSpendThreshold())) * max(1, Setting::getTreatmentPointsPerThreshold())),
            'is_featured' => ($validated['status'] ?? $treatment->status) === 'archived' ? false : $request->boolean('is_featured'),
            'downtime' => $validated['downtime'] ?? null,
            'suitable_for' => $validated['suitable_for'] ?? null,
            'frequency' => $validated['frequency'] ?? null,
            'status' => $validated['status'] ?? $treatment->status,
        ]);

        if ($request->has('category_ids') || ! empty($categoryIds)) {
            $treatment->categories()->sync($categoryIds);
        }

        AuditLog::record(
            action: 'UPDATE_TREATMENT',
            module: 'Treatments',
            recordId: (string) $treatment->id,
            oldValues: $treatment->getOriginal(),
            newValues: $treatment->toArray(),
            description: 'Memperbarui data treatment "'.$treatment->name.'".'
        );

        return redirect()->route('admin.treatments.index')->with('success', "Treatment '{$treatment->name}' berhasil diperbarui.");
    }

    /**
     * Archive the specified treatment (hide from public & booking, preserve bookings).
     */
    public function archive(Treatment $treatment): RedirectResponse
    {
        $oldStatus = $treatment->status;
        $treatment->update([
            'status' => 'archived',
            'is_featured' => false,
        ]);

        AuditLog::record(
            action: 'ARCHIVE_TREATMENT',
            module: 'Treatments',
            recordId: (string) $treatment->id,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => 'archived'],
            description: 'Mengarsipkan treatment "'.$treatment->name.'" sehingga tidak tampil di katalog publik.'
        );

        return redirect()->route('admin.treatments.index')->with('success', "Treatment '{$treatment->name}' berhasil diarsipkan.");
    }

    /**
     * Restore an archived treatment to active status.
     */
    public function restore(Treatment $treatment): RedirectResponse
    {
        $treatment->update(['status' => 'active']);

        AuditLog::record(
            action: 'RESTORE_TREATMENT',
            module: 'Treatments',
            recordId: (string) $treatment->id,
            oldValues: ['status' => 'archived'],
            newValues: ['status' => 'active'],
            description: 'Mengaktifkan kembali treatment "'.$treatment->name.'".'
        );

        return redirect()->route('admin.treatments.index')->with('success', "Treatment '{$treatment->name}' berhasil diaktifkan kembali.");
    }

    /**
     * Toggle featured status on homepage.
     */
    public function toggleFeatured(Treatment $treatment): RedirectResponse|JsonResponse
    {
        $willFeature = ! $treatment->is_featured;

        if ($willFeature) {
            $currentFeaturedCount = Treatment::active()->featured()->count();
            if ($currentFeaturedCount >= Treatment::MAX_FEATURED) {
                $errorMessage = 'Batas maksimal tercapai. Maksimal hanya '.Treatment::MAX_FEATURED.' treatment yang dapat ditampilkan di Beranda. Silakan nonaktifkan salah satu bintang treatment unggulan lain terlebih dahulu.';
                if (request()->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'is_featured' => false,
                        'message' => $errorMessage,
                        'featured_count' => $currentFeaturedCount,
                        'max_featured' => Treatment::MAX_FEATURED,
                    ], 422);
                }

                return redirect()->route('admin.treatments.index')->with('error', $errorMessage);
            }
        }

        $oldFeatured = $treatment->is_featured;
        $treatment->update(['is_featured' => $willFeature]);
        $newFeaturedCount = Treatment::active()->featured()->count();

        AuditLog::record(
            action: 'TOGGLE_TREATMENT_FEATURED',
            module: 'Treatments',
            recordId: (string) $treatment->id,
            oldValues: ['is_featured' => $oldFeatured],
            newValues: ['is_featured' => $treatment->is_featured],
            description: 'Mengubah tampilan unggulan treatment "'.$treatment->name.'" menjadi '.($treatment->is_featured ? 'ditampilkan' : 'tidak ditampilkan').'.'
        );

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'is_featured' => $treatment->is_featured,
                'message' => 'Status featured treatment berhasil diperbarui.',
                'featured_count' => $newFeaturedCount,
                'max_featured' => Treatment::MAX_FEATURED,
            ]);
        }

        return redirect()->route('admin.treatments.index')->with('success', 'Status featured treatment berhasil diperbarui.');
    }

    /**
     * Remove or safely archive the treatment.
     */
    public function destroy(Treatment $treatment): RedirectResponse
    {
        $treatmentName = $treatment->name;
        if ($treatment->bookings()->exists()) {
            $treatment->update(['status' => 'archived']);

            AuditLog::record(
                action: 'ARCHIVE_TREATMENT',
                module: 'Treatments',
                recordId: (string) $treatment->id,
                oldValues: ['status' => $treatment->getOriginal('status')],
                newValues: ['status' => 'archived'],
                description: 'Treatment "'.$treatmentName.'" diarsipkan karena sudah memiliki riwayat reservasi.'
            );

            return redirect()->route('admin.treatments.index')->with('warning', "Treatment '{$treatment->name}' memiliki riwayat reservasi pasien sehingga otomatis diarsipkan (bukan dihapus permanen).");
        }

        if ($treatment->image_url && ! str_starts_with($treatment->image_url, 'http') && Storage::disk('public')->exists($treatment->image_url)) {
            Storage::disk('public')->delete($treatment->image_url);
        }

        $treatment->delete();

        AuditLog::record(
            action: 'DELETE_TREATMENT',
            module: 'Treatments',
            recordId: (string) $treatment->id,
            oldValues: ['name' => $treatmentName, 'status' => $treatment->status],
            description: 'Menghapus treatment "'.$treatmentName.'" dari sistem.'
        );

        return redirect()->route('admin.treatments.index')->with('success', "Treatment '{$treatment->name}' berhasil dihapus.");
    }

    /**
     * Resolve category IDs dynamically from category_ids array, single category_id, or new_category_name.
     *
     * @return array<int, int>
     */
    private function resolveCategories(Request $request): array
    {
        $categoryIds = [];

        // 1. From category_ids array (multi-category tag selector)
        if ($request->has('category_ids') && is_array($request->input('category_ids'))) {
            foreach ($request->input('category_ids') as $id) {
                if (is_numeric($id) && (int) $id > 0) {
                    $categoryIds[] = (int) $id;
                }
            }
        }

        // 2. From single category_id (backwards compatibility / single select)
        if ($request->filled('category_id')) {
            $catId = (int) $request->input('category_id');
            if ($catId > 0 && ! in_array($catId, $categoryIds, true)) {
                $categoryIds[] = $catId;
            }
        }

        // 3. From new_category_name (inline creation)
        if ($request->filled('new_category_name')) {
            $categoryName = trim($request->input('new_category_name'));
            if ($categoryName !== '') {
                $category = Category::firstOrCreate(
                    ['name' => $categoryName, 'type' => 'treatment'],
                    ['slug' => Str::slug($categoryName), 'description' => "Kategori treatment {$categoryName}"]
                );
                if (! in_array($category->id, $categoryIds, true)) {
                    $categoryIds[] = $category->id;
                }
            }
        }

        return array_values(array_unique($categoryIds));
    }

    /**
     * Handle uploaded file or image URL resolution.
     */
    private function resolveImage(Request $request, ?Treatment $treatment = null): string
    {
        if ($request->hasFile('image_file')) {
            if ($treatment && $treatment->image_url && ! str_starts_with($treatment->image_url, 'http') && Storage::disk('public')->exists($treatment->image_url)) {
                Storage::disk('public')->delete($treatment->image_url);
            }

            return $this->imageOptimizer->storeOptimized($request->file('image_file'), 'treatments');
        }

        if ($request->filled('image_url')) {
            return trim($request->input('image_url'));
        }

        return $treatment?->image_url ?? 'images/placeholder/treatment.jpg';
    }

    /**
     * Format and filter empty benefit items.
     */
    private function formatBenefits(mixed $benefits): array
    {
        if (! is_array($benefits)) {
            return [];
        }

        return array_values(array_filter(array_map('trim', $benefits)));
    }

    /**
     * Validation rules for treatment create and update.
     */
    private function validateTreatment(Request $request, ?Treatment $treatment = null): array
    {
        $this->normalizePriceInputs($request);

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['nullable', 'exists:categories,id'],
            'new_category_name' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'benefits' => ['nullable', 'array'],
            'benefits.*' => ['nullable', 'string', 'max:255'],
            'normal_price' => ['required', 'numeric', 'min:0'],
            'promo_price' => ['nullable', 'numeric', 'min:0'],
            'promo_start' => ['nullable', 'date'],
            'promo_end' => ['nullable', 'date'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:480'],
            'staff_type' => ['nullable', 'string', 'in:Dokter,Beautician'],
            'points_earned' => ['nullable', 'integer', 'min:0'],
            'is_featured' => ['nullable', 'boolean'],
            'downtime' => ['nullable', 'string', 'max:255'],
            'suitable_for' => ['nullable', 'string', 'max:255'],
            'frequency' => ['nullable', 'string', 'max:255'],
            'image_file' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:20480'],
            'image_url' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama treatment wajib diisi.',
            'normal_price.required' => 'Harga normal treatment wajib diisi.',
            'duration_minutes.required' => 'Durasi tindakan treatment wajib diisi.',
            'image_file.image' => 'File harus berupa foto/gambar (JPG, PNG, WebP).',
            'image_file.max' => 'Ukuran file asli maksimal 20 MB. File di atas 3 MB akan dikompres otomatis.',
        ]);
    }

    private function normalizePriceInputs(Request $request): void
    {
        foreach (['normal_price', 'promo_price'] as $field) {
            if ($request->filled($field)) {
                $request->merge([$field => preg_replace('/\D+/', '', (string) $request->input($field))]);
            }
        }
    }
}
