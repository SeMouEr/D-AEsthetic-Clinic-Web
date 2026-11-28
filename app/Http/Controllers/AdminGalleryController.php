<?php

namespace App\Http\Controllers;

use App\Models\GalleryItem;
use App\Services\ImageOptimizerService;
use App\Services\SequenceManagerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminGalleryController extends Controller
{
    public function __construct(
        private readonly ImageOptimizerService $imageOptimizer,
        private readonly SequenceManagerService $sequenceManager
    ) {}

    /**
     * Display a listing of gallery items in admin console.
     */
    public function index(Request $request): View
    {
        $this->sequenceManager->normalize(GalleryItem::class);

        $search = $request->query('search', '');
        $category = $request->query('category', '');
        $sort = $request->query('sort', 'order');

        // Muat seluruh foto galeri agar filter & sort berjalan instan di client side tanpa reload
        $items = GalleryItem::orderBy('sort_order')->orderByDesc('created_at')->orderBy('id')->get();
        $nextSortOrder = $this->sequenceManager->getNextOrder(GalleryItem::class);
        $maxSortOrder = $this->sequenceManager->getMaxOrder(GalleryItem::class);

        $allItems = GalleryItem::all();
        $stats = [
            'total' => $allItems->count(),
            'published' => $allItems->where('is_published', true)->count(),
            'before_after' => $allItems->where('category', 'Before-After')->count(),
            'facilities' => $allItems->where('category', 'Fasilitas Klinik')->count(),
        ];

        $categories = collect(['Before-After', 'Fasilitas Klinik', 'Ruang Tindakan', 'Clinic Atmosphere']);

        return view('pages.admin.gallery.index', compact('items', 'stats', 'categories', 'category', 'search', 'sort', 'nextSortOrder', 'maxSortOrder'));
    }

    /**
     * Store a newly created gallery photo in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateGallery($request, isNew: true);

        if ($request->hasFile('image_file')) {
            $path = $this->imageOptimizer->storeOptimized($request->file('image_file'), 'gallery');
            $validated['image_url'] = $path;
        } elseif ($request->filled('image_url')) {
            $validated['image_url'] = $request->input('image_url');
        } else {
            $validated['image_url'] = 'images/placeholder/gallery.jpg';
        }

        $targetOrder = $request->filled('sort_order') ? (int) $request->input('sort_order') : null;
        $validated['sort_order'] = $this->sequenceManager->insertAt(GalleryItem::class, $targetOrder);
        $validated['is_published'] = $request->boolean('is_published', true);
        $validated['is_featured'] = $request->boolean('is_featured', false);

        GalleryItem::create($validated);

        return redirect()->route('admin.gallery.index')->with('success', "Foto galeri '{$validated['title']}' berhasil ditambahkan.");
    }

    /**
     * Update the specified gallery photo in storage.
     */
    public function update(Request $request, GalleryItem $gallery): RedirectResponse
    {
        $validated = $this->validateGallery($request, isNew: false);

        if ($request->hasFile('image_file')) {
            if ($gallery->image_url && ! str_starts_with($gallery->image_url, 'http') && Storage::disk('public')->exists($gallery->image_url)) {
                Storage::disk('public')->delete($gallery->image_url);
            }
            $path = $this->imageOptimizer->storeOptimized($request->file('image_file'), 'gallery');
            $validated['image_url'] = $path;
        } elseif ($request->filled('image_url')) {
            $validated['image_url'] = $request->input('image_url');
        }

        $validated['is_published'] = $request->boolean('is_published', true);
        $validated['is_featured'] = $request->boolean('is_featured', false);

        if ($request->filled('sort_order')) {
            $this->sequenceManager->reorder($gallery, (int) $request->input('sort_order'));
            unset($validated['sort_order']);
        }

        $gallery->update($validated);

        return redirect()->route('admin.gallery.index')->with('success', "Foto galeri '{$gallery->title}' berhasil diperbarui.");
    }

    /**
     * Remove the specified gallery item from storage.
     */
    public function destroy(GalleryItem $gallery): RedirectResponse
    {
        if ($gallery->image_url && ! str_starts_with($gallery->image_url, 'http') && Storage::disk('public')->exists($gallery->image_url)) {
            Storage::disk('public')->delete($gallery->image_url);
        }

        $title = $gallery->title;
        $oldOrder = (int) $gallery->sort_order;
        $gallery->delete();

        $this->sequenceManager->shiftAfterDelete(GalleryItem::class, $oldOrder);

        return redirect()->route('admin.gallery.index')->with('success', "Foto galeri '{$title}' berhasil dihapus.");
    }

    /**
     * Toggle active/published status of gallery photo.
     */
    public function toggleStatus(GalleryItem $gallery): RedirectResponse|JsonResponse
    {
        $gallery->update(['is_published' => ! $gallery->is_published]);

        $message = $gallery->is_published ? 'Foto galeri berhasil ditampilkan.' : 'Foto galeri berhasil dinonaktifkan/disembunyikan.';

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'is_published' => $gallery->is_published,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Toggle featured status of gallery photo.
     */
    public function toggleFeatured(GalleryItem $gallery): RedirectResponse|JsonResponse
    {
        $gallery->update(['is_featured' => ! $gallery->is_featured]);

        $message = $gallery->is_featured ? 'Foto ditandai sebagai featured.' : 'Foto batal dijadikan featured.';

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'is_featured' => $gallery->is_featured,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Move gallery item up one position in display order.
     */
    public function moveUp(GalleryItem $gallery): RedirectResponse|JsonResponse
    {
        $moved = $this->sequenceManager->moveUp($gallery);
        $message = $moved
            ? "Urutan foto galeri '{$gallery->title}' berhasil dinaikkan."
            : "Foto galeri '{$gallery->title}' sudah berada di posisi teratas.";

        if (request()->expectsJson()) {
            return response()->json([
                'success' => $moved,
                'message' => $message,
            ]);
        }

        return back()->with($moved ? 'success' : 'info', $message);
    }

    /**
     * Move gallery item down one position in display order.
     */
    public function moveDown(GalleryItem $gallery): RedirectResponse|JsonResponse
    {
        $moved = $this->sequenceManager->moveDown($gallery);
        $message = $moved
            ? "Urutan foto galeri '{$gallery->title}' berhasil diturunkan."
            : "Foto galeri '{$gallery->title}' sudah berada di posisi terbawah.";

        if (request()->expectsJson()) {
            return response()->json([
                'success' => $moved,
                'message' => $message,
            ]);
        }

        return back()->with($moved ? 'success' : 'info', $message);
    }

    private function validateGallery(Request $request, bool $isNew = true): array
    {
        $maxAllowed = $isNew
            ? $this->sequenceManager->getNextOrder(GalleryItem::class)
            : $this->sequenceManager->getMaxOrder(GalleryItem::class);

        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:100'],
            'body' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:'.$maxAllowed],
            'image_file' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:20480'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'is_published' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
        ], [
            'title.required' => 'Judul foto galeri wajib diisi.',
            'category.required' => 'Kategori galeri wajib dipilih.',
            'sort_order.min' => 'Nomor urutan minimal 1.',
            'sort_order.max' => "Nomor urutan tidak boleh melompat. Urutan yang tersedia adalah 1 sampai {$maxAllowed}.",
            'image_file.max' => 'Ukuran file asli maksimal 20 MB. File di atas 3 MB akan dikompres otomatis.',
        ]);
    }
}
