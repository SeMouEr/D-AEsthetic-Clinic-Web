<?php

namespace App\Http\Controllers;

use App\Models\HeroSlide;
use App\Services\ImageOptimizerService;
use App\Services\SequenceManagerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminHeroSlideController extends Controller
{
    public function __construct(
        private readonly ImageOptimizerService $imageOptimizer,
        private readonly SequenceManagerService $sequenceManager
    ) {}

    /**
     * Display a listing of the hero slides.
     */
    public function index(): View
    {
        $this->sequenceManager->normalize(HeroSlide::class);
        $slides = HeroSlide::query()->ordered()->get();

        return view('pages.admin.hero-slides.index', compact('slides'));
    }

    /**
     * Show the form for creating a new hero slide.
     */
    public function create(): View
    {
        $nextOrder = $this->sequenceManager->getNextOrder(HeroSlide::class);
        $maxOrder = $nextOrder;

        $slide = new HeroSlide([
            'sort_order' => $nextOrder,
            'is_active' => true,
            'cta_text' => 'Reservasi Jadwal',
            'cta_link' => '/booking',
            'secondary_cta_text' => 'Jelajahi Treatment',
            'secondary_cta_link' => '/treatments',
            'trust_badges' => [
                ['text' => 'Dokter Berpengalaman'],
                ['text' => 'Formula Teruji Klinis'],
                ['text' => 'Ruang Steril & Nyaman'],
            ],
        ]);

        return view('pages.admin.hero-slides.create', compact('slide', 'maxOrder'));
    }

    /**
     * Store a newly created hero slide in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateSlide($request, isNew: true);

        if ($request->hasFile('image_file')) {
            $path = $this->imageOptimizer->storeOptimized($request->file('image_file'), 'hero-slides');
            $validated['image_path'] = $path;

            if ($request->hasFile('original_image_file')) {
                $validated['original_image_path'] = $this->imageOptimizer->storeOptimized($request->file('original_image_file'), 'hero-slides/originals');
            }
        } elseif (! empty($request->input('image_url'))) {
            $validated['image_path'] = $request->input('image_url');
        } else {
            $validated['image_path'] = 'images/placeholder/hero-slide.jpg';
        }

        $validated['is_active'] = $request->boolean('is_active', true);
        $targetOrder = $request->filled('sort_order') ? (int) $request->input('sort_order') : null;
        $validated['sort_order'] = $this->sequenceManager->insertAt(HeroSlide::class, $targetOrder);
        $validated['trust_badges'] = $this->processTrustBadges($request->input('trust_badges', []));

        HeroSlide::create($validated);

        return redirect()->route('admin.hero-slides.index')->with('success', 'Slide banner baru berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified hero slide.
     */
    public function edit(HeroSlide $heroSlide): View
    {
        $maxOrder = $this->sequenceManager->getMaxOrder(HeroSlide::class);

        return view('pages.admin.hero-slides.edit', ['slide' => $heroSlide, 'maxOrder' => $maxOrder]);
    }

    /**
     * Update the specified hero slide in storage.
     */
    public function update(Request $request, HeroSlide $heroSlide): RedirectResponse
    {
        $validated = $this->validateSlide($request, isNew: false);

        if ($request->hasFile('image_file')) {
            // Delete old file if stored locally
            if ($heroSlide->image_path && ! str_starts_with($heroSlide->image_path, 'http') && Storage::disk('public')->exists($heroSlide->image_path)) {
                Storage::disk('public')->delete($heroSlide->image_path);
            }
            $path = $this->imageOptimizer->storeOptimized($request->file('image_file'), 'hero-slides');
            $validated['image_path'] = $path;

            if ($heroSlide->original_image_path && Storage::disk('public')->exists($heroSlide->original_image_path)) {
                Storage::disk('public')->delete($heroSlide->original_image_path);
            }

            if ($request->hasFile('original_image_file')) {
                $validated['original_image_path'] = $this->imageOptimizer->storeOptimized($request->file('original_image_file'), 'hero-slides/originals');
            } else {
                $validated['original_image_path'] = null;
            }
        } elseif (! empty($request->input('image_url'))) {
            if ($heroSlide->original_image_path && ! str_starts_with($heroSlide->original_image_path, 'http') && Storage::disk('public')->exists($heroSlide->original_image_path)) {
                Storage::disk('public')->delete($heroSlide->original_image_path);
            }

            $validated['image_path'] = $request->input('image_url');
            $validated['original_image_path'] = null;
        }

        $validated['is_active'] = $request->boolean('is_active');
        $validated['trust_badges'] = $this->processTrustBadges($request->input('trust_badges', []));

        if ($request->filled('sort_order')) {
            $this->sequenceManager->reorder($heroSlide, (int) $request->input('sort_order'));
            unset($validated['sort_order']);
        }

        $heroSlide->update($validated);

        return redirect()->route('admin.hero-slides.index')->with('success', 'Slide banner berhasil diperbarui.');
    }

    /**
     * Remove the specified hero slide from storage.
     */
    public function destroy(HeroSlide $heroSlide): RedirectResponse
    {
        if ($heroSlide->image_path && ! str_starts_with($heroSlide->image_path, 'http') && Storage::disk('public')->exists($heroSlide->image_path)) {
            Storage::disk('public')->delete($heroSlide->image_path);
        }

        if ($heroSlide->original_image_path && ! str_starts_with($heroSlide->original_image_path, 'http') && Storage::disk('public')->exists($heroSlide->original_image_path)) {
            Storage::disk('public')->delete($heroSlide->original_image_path);
        }

        $oldOrder = (int) $heroSlide->sort_order;
        $heroSlide->delete();

        $this->sequenceManager->shiftAfterDelete(HeroSlide::class, $oldOrder);

        return redirect()->route('admin.hero-slides.index')->with('success', 'Slide banner berhasil dihapus.');
    }

    /**
     * Toggle the active status of a slide.
     */
    public function toggleStatus(HeroSlide $heroSlide): RedirectResponse|JsonResponse
    {
        $heroSlide->update([
            'is_active' => ! $heroSlide->is_active,
        ]);

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'is_active' => $heroSlide->is_active,
                'message' => 'Status slide berhasil diubah.',
            ]);
        }

        return back()->with('success', 'Status slide berhasil diubah.');
    }

    /**
     * Move hero slide up one position in display order.
     */
    public function moveUp(HeroSlide $heroSlide): RedirectResponse|JsonResponse
    {
        $moved = $this->sequenceManager->moveUp($heroSlide);
        $message = $moved
            ? "Urutan slide '{$heroSlide->title}' berhasil dinaikkan."
            : "Slide '{$heroSlide->title}' sudah berada di posisi teratas.";

        if (request()->expectsJson()) {
            return response()->json([
                'success' => $moved,
                'message' => $message,
            ]);
        }

        return back()->with($moved ? 'success' : 'info', $message);
    }

    /**
     * Move hero slide down one position in display order.
     */
    public function moveDown(HeroSlide $heroSlide): RedirectResponse|JsonResponse
    {
        $moved = $this->sequenceManager->moveDown($heroSlide);
        $message = $moved
            ? "Urutan slide '{$heroSlide->title}' berhasil diturunkan."
            : "Slide '{$heroSlide->title}' sudah berada di posisi terbawah.";

        if (request()->expectsJson()) {
            return response()->json([
                'success' => $moved,
                'message' => $message,
            ]);
        }

        return back()->with($moved ? 'success' : 'info', $message);
    }

    /**
     * Validate slide inputs.
     */
    private function validateSlide(Request $request, bool $isNew = true): array
    {
        $maxAllowed = $isNew
            ? $this->sequenceManager->getNextOrder(HeroSlide::class)
            : $this->sequenceManager->getMaxOrder(HeroSlide::class);

        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'subtitle' => ['nullable', 'string', 'max:150'],
            'badge' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'image_file' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:20480'],
            'original_image_file' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:20480'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'cta_text' => ['nullable', 'string', 'max:50'],
            'cta_link' => ['nullable', 'string', 'max:255'],
            'secondary_cta_text' => ['nullable', 'string', 'max:50'],
            'secondary_cta_link' => ['nullable', 'string', 'max:255'],
            'promo_badge' => ['nullable', 'string', 'max:100'],
            'trust_badges' => ['nullable', 'array', 'max:5'],
            'trust_badges.*.text' => ['nullable', 'string', 'max:60'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:'.$maxAllowed],
        ], [
            'title.required' => 'Judul headline slide wajib diisi.',
            'sort_order.min' => 'Nomor urutan minimal 1.',
            'sort_order.max' => "Nomor urutan tidak boleh melompat. Urutan yang tersedia adalah 1 sampai {$maxAllowed}.",
            'image_file.image' => 'File harus berupa gambar (JPG, PNG, WebP).',
            'image_file.max' => 'Ukuran file asli maksimal 20 MB. File di atas 3 MB akan dikompres otomatis.',
        ]);
    }

    /**
     * Process and clean trust badges input.
     *
     * @param  array<int, array<string, string>>  $raw
     * @return array<int, array<string, string>>
     */
    private function processTrustBadges(array $raw): array
    {
        return collect($raw)
            ->filter(fn ($item) => ! empty(trim($item['text'] ?? '')))
            ->map(fn ($item) => ['text' => trim($item['text'])])
            ->values()
            ->all();
    }
}
