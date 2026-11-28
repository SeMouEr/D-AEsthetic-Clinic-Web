<?php

namespace App\Http\Controllers;

use App\Models\Testimonial;
use App\Models\Treatment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TestimonialController extends Controller
{
    /**
     * Search active treatments for the public testimonial form.
     */
    public function searchTreatments(Request $request): JsonResponse
    {
        $search = trim($request->string('q')->toString());

        if ($search === '') {
            return response()->json([]);
        }

        $treatments = Treatment::query()
            ->active()
            ->where('name', 'like', "%{$search}%")
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name']);

        return response()->json($treatments);
    }

    /**
     * Submit a customer review (moderated: default pending).
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'treatment' => ['nullable', 'string', 'max:150'],
            'treatment_id' => [
                'nullable',
                'integer',
                Rule::exists('items', 'id')->where(fn ($query) => $query
                    ->where('type', 'treatment')
                    ->where('status', 'active')),
            ],
            'booking_code' => ['nullable', 'string', 'max:50'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'review' => ['required', 'string', 'min:5', 'max:1000'],
            'is_anonymous' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'rating.required' => 'Silakan pilih rating kepuasan (1-5 bintang).',
            'review.required' => 'Tuliskan pengalaman perawatan Anda.',
            'review.min' => 'Ulasan minimal 5 karakter.',
        ]);

        $treatmentName = $validated['treatment'] ?? 'Perawatan Klinik';
        if (! empty($validated['treatment_id'])) {
            $treatmentModel = Treatment::query()->find($validated['treatment_id']);
            if ($treatmentModel) {
                $treatmentName = $treatmentModel->name;
            }
        }

        $user = $request->user();
        $isMember = $user?->isCustomer() ?? false;
        $isTreatmentVerified = false;

        if ($isMember && $user) {
            $bookingQuery = $user->bookings()->completed();
            if (! empty($validated['booking_code'])) {
                $isTreatmentVerified = (clone $bookingQuery)->where('booking_code', $validated['booking_code'])->exists();
            }
            if (! $isTreatmentVerified && ! empty($validated['treatment_id'])) {
                $isTreatmentVerified = (clone $bookingQuery)->where('item_id', $validated['treatment_id'])->exists();
            }
            if (! $isTreatmentVerified) {
                $isTreatmentVerified = $bookingQuery->exists();
            }
        }

        $displayName = $validated['name'];
        if ($request->boolean('is_anonymous')) {
            $initial = Str::upper(Str::substr($displayName, 0, 1));
            $displayName = $initial.'*** (Member)';
        }

        $testimonialAt = now();

        $testimonial = Testimonial::create([
            'title' => $displayName,
            'treatment_id' => $validated['treatment_id'] ?? null,
            'category' => $treatmentName,
            'source' => $isMember ? 'member' : 'public',
            'is_treatment_verified' => $isTreatmentVerified,
            'rating' => $validated['rating'],
            'body' => $validated['review'],
            'testimonial_at' => $testimonialAt,
            'is_published' => false, // Pending moderation
            'is_featured' => false,
            'is_name_masked' => true,
            'author_id' => $user?->id,
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Terima kasih! Ulasan & rating Anda berhasil dikirim dan akan segera ditinjau oleh tim klinik.',
                'testimonial' => [
                    'id' => $testimonial->id,
                    'name' => $displayName,
                    'treatment' => $treatmentName,
                    'rating' => (int) $validated['rating'],
                    'review' => $validated['review'],
                    'date' => $testimonialAt->translatedFormat('d F Y'),
                    'is_treatment_verified' => $isTreatmentVerified,
                ],
            ]);
        }

        return back()
            ->with('testimonial_success', 'Terima kasih! Ulasan Anda berhasil dikirim dan sedang menunggu peninjauan tim klinik.')
            ->with('testimonial_submitted', [
                'name' => $displayName,
                'treatment' => $treatmentName,
                'rating' => (int) $validated['rating'],
                'review' => $validated['review'],
                'date' => $testimonialAt->format('d/m/Y H:i'),
            ]);
    }
}
