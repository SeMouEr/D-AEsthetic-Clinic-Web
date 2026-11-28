<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Services\SequenceManagerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminFaqController extends Controller
{
    public function __construct(
        private readonly SequenceManagerService $sequenceManager
    ) {}

    /**
     * Display a listing of FAQs in admin console.
     */
    public function index(Request $request): View
    {
        $this->sequenceManager->normalize(Faq::class);

        $search = $request->query('search', '');
        $category = $request->query('category', '');
        $status = $request->query('status', '');
        $sortBy = $request->query('sort', 'sort_order');

        // Muat seluruh FAQ agar filter dan sorting berjalan instan tanpa reload browser
        $faqs = Faq::orderBy('sort_order')->orderBy('id')->get();
        $nextSortOrder = $this->sequenceManager->getNextOrder(Faq::class);
        $maxSortOrder = $this->sequenceManager->getMaxOrder(Faq::class);

        $allFaqs = Faq::all();
        $stats = [
            'total' => $allFaqs->count(),
            'published' => $allFaqs->where('is_published', true)->count(),
            'pending_questions' => $allFaqs
                ->where('source', 'public_question')
                ->where('is_published', false)
                ->count(),
            'categories_count' => $allFaqs->pluck('category')->unique()->count(),
        ];

        $categories = collect(Faq::categories());

        return view('pages.admin.faq.index', compact('faqs', 'stats', 'categories', 'category', 'search', 'sortBy', 'status', 'nextSortOrder', 'maxSortOrder'));
    }

    /**
     * Store a newly created FAQ in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateFaq($request, isNew: true);

        $validated['is_published'] = $request->boolean('is_published');
        $targetOrder = $request->filled('sort_order') ? (int) $request->input('sort_order') : null;
        $validated['sort_order'] = $this->sequenceManager->insertAt(Faq::class, $targetOrder);

        Faq::create($validated);

        return redirect()->route('admin.faq.index')->with('success', "FAQ '{$validated['title']}' berhasil ditambahkan.");
    }

    /**
     * Update the specified FAQ in storage.
     */
    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $validated = $this->validateFaq($request, isNew: false);

        $validated['is_published'] = $request->boolean('is_published');

        if ($request->filled('sort_order')) {
            $this->sequenceManager->reorder($faq, (int) $request->input('sort_order'));
            unset($validated['sort_order']);
        }

        $faq->update($validated);

        return redirect()->route('admin.faq.index')->with('success', "FAQ '{$faq->title}' berhasil diperbarui.");
    }

    /**
     * Remove the specified FAQ from storage.
     */
    public function destroy(Faq $faq): RedirectResponse
    {
        $question = $faq->title;
        $oldOrder = (int) $faq->sort_order;
        $faq->delete();

        $this->sequenceManager->shiftAfterDelete(Faq::class, $oldOrder);

        return redirect()->route('admin.faq.index')->with('success', "FAQ '{$question}' berhasil dihapus.");
    }

    /**
     * Toggle published status of FAQ.
     */
    public function togglePublish(Faq $faq): RedirectResponse|JsonResponse
    {
        if (! $faq->is_published && blank($faq->body)) {
            $message = 'Tambahkan jawaban terlebih dahulu sebelum menampilkan pertanyaan ini.';

            if (request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'is_published' => false,
                    'message' => $message,
                ], 422);
            }

            return back()->with('error', $message);
        }

        $faq->update(['is_published' => ! $faq->is_published]);

        $message = $faq->is_published ? 'FAQ berhasil diaktifkan.' : 'FAQ dinonaktifkan.';

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'is_published' => $faq->is_published,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Move FAQ up one position in display order.
     */
    public function moveUp(Faq $faq): RedirectResponse|JsonResponse
    {
        $moved = $this->sequenceManager->moveUp($faq);
        $message = $moved
            ? "Urutan FAQ '{$faq->title}' berhasil dinaikkan."
            : "FAQ '{$faq->title}' sudah berada di posisi teratas.";

        if (request()->expectsJson()) {
            return response()->json([
                'success' => $moved,
                'message' => $message,
            ]);
        }

        return back()->with($moved ? 'success' : 'info', $message);
    }

    /**
     * Move FAQ down one position in display order.
     */
    public function moveDown(Faq $faq): RedirectResponse|JsonResponse
    {
        $moved = $this->sequenceManager->moveDown($faq);
        $message = $moved
            ? "Urutan FAQ '{$faq->title}' berhasil diturunkan."
            : "FAQ '{$faq->title}' sudah berada di posisi terbawah.";

        if (request()->expectsJson()) {
            return response()->json([
                'success' => $moved,
                'message' => $message,
            ]);
        }

        return back()->with($moved ? 'success' : 'info', $message);
    }

    private function validateFaq(Request $request, bool $isNew = true): array
    {
        $maxAllowed = $isNew
            ? $this->sequenceManager->getNextOrder(Faq::class)
            : $this->sequenceManager->getMaxOrder(Faq::class);

        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'category' => ['required', 'string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:'.$maxAllowed],
            'is_published' => ['nullable', 'boolean'],
        ], [
            'title.required' => 'Pertanyaan FAQ wajib diisi.',
            'body.required' => 'Jawaban FAQ wajib diisi.',
            'category.required' => 'Kategori FAQ wajib dipilih.',
            'sort_order.min' => 'Nomor urutan minimal 1.',
            'sort_order.max' => "Nomor urutan tidak boleh melompat. Urutan yang tersedia adalah 1 sampai {$maxAllowed}.",
        ]);
    }
}
