<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;
use Illuminate\View\View;

class PublicProductController extends Controller
{
    /**
     * Display the skincare products catalog.
     */
    public function index(): View
    {
        $productsFromDb = Product::with(['category', 'categories'])
            ->active()
            ->latest()
            ->get();

        $products = $productsFromDb->map(function (Product $p) {
            return [
                'id' => $p->id,
                'slug' => $p->slug,
                'name' => $p->name,
                'category' => $p->category_name,
                'price' => (float) $p->effective_price,
                'price_original' => $p->hasActivePromo() ? (float) $p->normal_price : null,
                'promo_price' => $p->hasActivePromo() ? (float) $p->promo_price : null,
                'size' => $p->size,
                'stock' => (int) $p->stock,
                'points' => Setting::calculateRewardPoints((float) $p->effective_price, (int) ($p->points_earned ?? 0)),
                'image' => $p->image,
                'description' => $p->description,
                'benefits' => is_array($p->benefits) ? $p->benefits : [],
            ];
        })->values()->toArray();

        $categories = array_values(array_unique(array_filter(array_column($products, 'category'))));
        $multipliers = Setting::getAllTierMultipliers();

        return view('pages.products.index', [
            'products' => $products,
            'categories' => $categories,
            'goldMultiplier' => $multipliers['Gold'] ?? 2.0,
            'pointExchangeRate' => Setting::getPointExchangeRate(),
        ]);
    }

    /**
     * Show a single active product detail from the public catalog.
     */
    public function show(string $slug): View
    {
        $productModel = Product::with(['categories', 'category'])
            ->active()
            ->where('slug', $slug)
            ->firstOrFail();

        $product = $this->formatProductArray($productModel);
        $categoryIds = $productModel->categories->pluck('id')->toArray();

        if ($productModel->category_id && ! in_array($productModel->category_id, $categoryIds, true)) {
            $categoryIds[] = $productModel->category_id;
        }

        $relatedQuery = Product::with(['categories', 'category'])
            ->active()
            ->where('id', '!=', $productModel->id);

        if (! empty($categoryIds)) {
            $relatedQuery->where(function ($query) use ($categoryIds) {
                $query->whereIn('category_id', $categoryIds)
                    ->orWhereHas('categories', fn ($categoryQuery) => $categoryQuery->whereIn('categories.id', $categoryIds));
            });
        }

        $relatedModels = $relatedQuery->latest()->take(3)->get();

        if ($relatedModels->isEmpty()) {
            $relatedModels = Product::with(['categories', 'category'])
                ->active()
                ->where('id', '!=', $productModel->id)
                ->latest()
                ->take(3)
                ->get();
        }

        return view('pages.products.show', [
            'product' => $product,
            'relatedProducts' => $relatedModels->map(fn (Product $related) => $this->formatProductArray($related)),
        ]);
    }

    /**
     * Format a product model into the public detail and catalog shape.
     *
     * @return array<string, mixed>
     */
    private function formatProductArray(Product $product): array
    {
        return [
            'id' => $product->id,
            'slug' => $product->slug,
            'name' => $product->name,
            'category' => $product->category_name,
            'categories' => $product->categories->pluck('name')->values()->all(),
            'price' => (float) $product->effective_price,
            'price_original' => $product->hasActivePromo() ? (float) $product->normal_price : null,
            'promo_price' => $product->hasActivePromo() ? (float) $product->promo_price : null,
            'size' => $product->size,
            'stock' => (int) $product->stock,
            'points' => Setting::calculateRewardPoints((float) $product->effective_price, (int) ($product->points_earned ?? 0)),
            'image' => $product->image,
            'description' => $product->description,
            'benefits' => is_array($product->benefits) ? $product->benefits : [],
            'is_featured' => (bool) $product->is_featured,
        ];
    }
}
