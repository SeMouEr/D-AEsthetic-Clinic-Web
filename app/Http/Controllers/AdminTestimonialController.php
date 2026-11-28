<?php

namespace App\Http\Controllers;

use App\Models\Testimonial;
use App\Models\Treatment;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminTestimonialController extends Controller
{
    /**
     * Display a listing of customer testimonials for moderation.
     */
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $status = $request->query('status', 'all');
        $source = in_array($request->query('source'), ['manual', 'public', 'member', 'verified', 'uncategorized'], true)
            ? $request->query('source')
            : 'all';

        $query = Testimonial::with('treatment')->latest();

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('body', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($status === 'approved') {
            $query->approved();
        } elseif ($status === 'pending') {
            $query->pending();
        }

        match ($source) {
            'manual' => $query->where('source', 'admin'),
            'public' => $query->where('source', 'public'),
            'member' => $query->where('source', 'member'),
            'verified' => $query->where('source', 'member')->where('is_treatment_verified', true),
            'uncategorized' => $query->whereNull('source'),
            default => null,
        };

        $testimonials = $query->get();

        $allTestimonials = Testimonial::all();
        $stats = [
            'total' => $allTestimonials->count(),
            'pending' => $allTestimonials->where('is_published', false)->count(),
            'approved' => $allTestimonials->where('is_published', true)->count(),
            'average_rating' => round($allTestimonials->avg('rating') ?: 5, 1),
            'manual' => $allTestimonials->where('source', 'admin')->count(),
            'public' => $allTestimonials->where('source', 'public')->count(),
            'member' => $allTestimonials->where('source', 'member')->count(),
            'verified' => $allTestimonials->where('is_treatment_verified', true)->count(),
            'uncategorized' => $allTestimonials->whereNull('source')->count(),
        ];

        $treatments = Treatment::query()->orderBy('name')->get(['id', 'name', 'status']);

        return view('pages.admin.testimonials.index', compact('testimonials', 'stats', 'status', 'source', 'search', 'treatments'));
    }

    /**
     * Store a manually entered customer testimonial (e.g. from guestbook).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateTestimonial($request);

        $validated['category'] = $this->resolveTreatmentName($validated['treatment_id'] ?? null);
        $validated['source'] = 'admin';
        $validated['is_treatment_verified'] = false;
        $validated['testimonial_at'] = Carbon::parse($validated['testimonial_at'])->toDateTimeString();

        $validated['is_published'] = $request->boolean('is_published', true);
        $validated['is_name_masked'] = $request->boolean('is_name_masked');
        $validated['published_at'] = $validated['is_published'] ? now() : null;

        Testimonial::create($validated);

        return redirect()->route('admin.testimonials.index')->with('success', "Testimoni dari '{$validated['title']}' berhasil ditambahkan.");
    }

    /**
     * Update the specified testimonial in storage.
     */
    public function update(Request $request, Testimonial $testimonial): RedirectResponse
    {
        $validated = $this->validateTestimonial($request);

        $validated['category'] = $this->resolveTreatmentName($validated['treatment_id'] ?? null);
        $validated['testimonial_at'] = Carbon::parse($validated['testimonial_at'])->toDateTimeString();

        $validated['is_published'] = $request->boolean('is_published', true);
        $validated['is_name_masked'] = $request->boolean('is_name_masked');
        if ($validated['is_published'] && ! $testimonial->published_at) {
            $validated['published_at'] = now();
        }

        $testimonial->update($validated);

        return redirect()->route('admin.testimonials.index')->with('success', "Testimoni dari '{$testimonial->title}' berhasil diperbarui.");
    }

    /**
     * Toggle status (published/approved) of testimonial.
     */
    public function toggleStatus(Testimonial $testimonial): RedirectResponse|JsonResponse
    {
        $newStatus = ! $testimonial->is_published;
        $testimonial->update([
            'is_published' => $newStatus,
            'published_at' => $newStatus ? ($testimonial->published_at ?: now()) : null,
        ]);

        $message = $newStatus ? "Testimoni dari {$testimonial->title} telah disetujui/diaktifkan." : "Testimoni dari {$testimonial->title} telah dinonaktifkan/disembunyikan.";

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'is_published' => $newStatus,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Approve a pending testimonial.
     */
    public function approve(Testimonial $testimonial): RedirectResponse|JsonResponse
    {
        $testimonial->approve();

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Testimoni dari {$testimonial->title} telah disetujui dan akan tampil di website.",
            ]);
        }

        return back()->with('success', "Testimoni dari {$testimonial->title} telah disetujui.");
    }

    /**
     * Reject or unpublish a testimonial.
     */
    public function reject(Testimonial $testimonial): RedirectResponse|JsonResponse
    {
        $testimonial->reject();

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Testimoni dari {$testimonial->title} telah ditolak/disembunyikan.",
            ]);
        }

        return back()->with('success', "Testimoni dari {$testimonial->title} telah disembunyikan.");
    }

    /**
     * Toggle featured status of testimonial.
     */
    public function toggleFeatured(Testimonial $testimonial): RedirectResponse|JsonResponse
    {
        $newStatus = ! $testimonial->is_featured;
        $testimonial->update(['is_featured' => $newStatus]);

        $message = $newStatus
            ? "Testimoni dari {$testimonial->title} dijadikan ulasan unggulan."
            : "Testimoni dari {$testimonial->title} dihapus dari ulasan unggulan.";

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'is_featured' => $newStatus,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Remove the specified testimonial.
     */
    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        $name = $testimonial->title;
        $testimonial->delete();

        return redirect()->route('admin.testimonials.index')->with('success', "Testimoni dari '{$name}' berhasil dihapus.");
    }

    private function validateTestimonial(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:100'], // customer name
            'category' => ['nullable', 'string', 'max:100'], // treatment or product name
            'treatment_id' => [
                'nullable',
                'integer',
                Rule::exists('items', 'id')->where(fn ($query) => $query->where('type', 'treatment')),
            ],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'body' => ['required', 'string', 'max:1000'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'testimonial_at' => ['required', 'date', 'before_or_equal:now'],
            'is_published' => ['nullable', 'boolean'],
            'is_name_masked' => ['nullable', 'boolean'],
        ], [
            'title.required' => 'Nama pasien wajib diisi.',
            'rating.required' => 'Rating bintang (1-5) wajib dipilih.',
            'body.required' => 'Isi ulasan testimoni wajib diisi.',
            'testimonial_at.required' => 'Waktu testimoni wajib diisi.',
            'testimonial_at.before_or_equal' => 'Waktu testimoni tidak boleh di masa depan.',
        ]);
    }

    private function resolveTreatmentName(?int $treatmentId): ?string
    {
        if (! $treatmentId) {
            return null;
        }

        return Treatment::query()->whereKey($treatmentId)->value('name');
    }
}
