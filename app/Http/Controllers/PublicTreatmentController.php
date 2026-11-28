<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Setting;
use App\Models\Treatment;
use Illuminate\View\View;

class PublicTreatmentController extends Controller
{
    /**
     * Show the treatments listing page using real database data.
     */
    public function index(): View
    {
        $treatmentModels = Treatment::with(['categories', 'category'])
            ->active()
            ->latest()
            ->get();

        $treatments = $treatmentModels->map(function (Treatment $t) {
            return $this->formatTreatmentArray($t);
        })->values()->toArray();

        $categories = Category::forTreatments()->orderBy('name')->pluck('name')->toArray();
        if (empty($categories)) {
            $categories = array_values(array_unique(array_filter(array_column($treatments, 'category'))));
        }

        $multipliers = Setting::getAllTierMultipliers();

        return view('pages.treatments.index', [
            'treatments' => $treatments,
            'categories' => $categories,
            'goldMultiplier' => $multipliers['Gold'] ?? 2.0,
            'pointExchangeRate' => Setting::getPointExchangeRate(),
        ]);
    }

    /**
     * Show a single treatment detail from database.
     */
    public function show(string $slug): View
    {
        $treatmentModel = Treatment::with(['categories', 'category'])
            ->active()
            ->where('slug', $slug)
            ->firstOrFail();

        $treatment = $this->formatTreatmentArray($treatmentModel);

        $assignedCategoryIds = $treatmentModel->categories->pluck('id')->toArray();
        if ($treatmentModel->category_id && ! in_array($treatmentModel->category_id, $assignedCategoryIds, true)) {
            $assignedCategoryIds[] = $treatmentModel->category_id;
        }

        $relatedModels = Treatment::with(['categories', 'category'])
            ->active()
            ->where('id', '!=', $treatmentModel->id)
            ->where(function ($q) use ($assignedCategoryIds) {
                if (! empty($assignedCategoryIds)) {
                    $q->whereIn('category_id', $assignedCategoryIds)
                        ->orWhereHas('categories', fn ($cq) => $cq->whereIn('categories.id', $assignedCategoryIds));
                }
            })
            ->take(4)
            ->get();

        if ($relatedModels->isEmpty()) {
            $relatedModels = Treatment::with(['categories', 'category'])
                ->active()
                ->where('id', '!=', $treatmentModel->id)
                ->take(4)
                ->get();
        }

        $relatedTreatments = $relatedModels->map(function (Treatment $t) {
            return $this->formatTreatmentArray($t);
        })->values();

        return view('pages.treatments.show', [
            'treatment' => $treatment,
            'relatedTreatments' => $relatedTreatments,
        ]);
    }

    /**
     * Format a Treatment model into a frontend-ready array representation.
     */
    private function formatTreatmentArray(Treatment $t): array
    {
        return [
            'id' => $t->id,
            'slug' => $t->slug,
            'name' => $t->name,
            'category' => $t->category_name,
            'categories' => $t->category_names,
            'short_description' => $t->short_description,
            'description' => $t->description,
            'details' => $t->description,
            'price' => (float) $t->effective_price,
            'price_original' => $t->hasActivePromo() ? (float) $t->normal_price : null,
            'promo_price' => $t->hasActivePromo() ? (float) $t->promo_price : null,
            'duration' => $t->duration,
            'duration_minutes' => $t->duration_minutes,
            'staff_type' => $t->staff_type ?? 'Beautician',
            'points' => (int) $t->points,
            'images' => $t->images,
            'image' => $t->image,
            'benefits' => $t->benefits ?? [],
            'downtime' => $t->downtime ?? 'Tidak ada (Bisa langsung beraktivitas)',
            'suitable_for' => $t->suitable_for ?? 'Semua jenis kulit',
            'frequency' => $t->frequency ?? 'Dianjurkan setiap 3–4 minggu sekali',
            'promo_until' => $t->promo_end ? $t->promo_end->format('Y-m-d') : null,
            'is_featured' => (bool) $t->is_featured,
        ];
    }
}
