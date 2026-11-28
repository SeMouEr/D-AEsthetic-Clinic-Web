<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Event;
use App\Models\Product;
use App\Models\Treatment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerCatalogController extends Controller
{
    public function index(Request $request): View
    {
        $type = $request->query('type', 'all');
        $search = trim((string) $request->query('search', ''));
        $category = trim((string) $request->query('category', ''));
        $treatments = collect();
        $products = collect();
        $events = collect();

        $categoryFilter = function ($query) use ($category): void {
            $query->where(function ($nested) use ($category): void {
                $nested->whereHas('category', fn ($categoryQuery) => $categoryQuery->where('name', $category))
                    ->orWhereHas('categories', fn ($categoryQuery) => $categoryQuery->where('name', $category));
            });
        };

        if ($type !== 'product' && $type !== 'event' && $type !== 'promo') {
            $treatments = Treatment::with(['categories', 'category'])->active()
                ->when($search, fn ($query) => $query->where('name', 'like', "%{$search}%"))
                ->when($category, $categoryFilter)->latest('is_featured')->latest('id')->get();
        }

        if ($type !== 'treatment' && $type !== 'event' && $type !== 'promo') {
            $products = Product::with(['categories', 'category'])->active()
                ->when($search, fn ($query) => $query->where('name', 'like', "%{$search}%"))
                ->when($category, $categoryFilter)->latest('is_featured')->latest('id')->get();
        }

        if ($type === 'event' || $type === 'promo' || $type === 'all') {
            $events = Event::active()
                ->when($search, fn ($query) => $query->where(function ($nested) use ($search): void {
                    $nested->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                }))
                ->with('items')
                ->latest('is_featured')
                ->orderBy('event_start')
                ->get();
        }

        $categories = Category::query()->orderBy('name')->pluck('name');

        // Promos for slider (featured prioritized first, then active promos)
        $featuredEvents = Event::active()->with('items')->orderByDesc('is_featured')->orderBy('event_start')->take(6)->get();

        return view('pages.customer.catalog.index', compact(
            'treatments',
            'products',
            'events',
            'categories',
            'type',
            'search',
            'category',
            'featuredEvents'
        ));
    }
}
