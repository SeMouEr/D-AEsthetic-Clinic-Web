<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminCategoryController extends Controller
{
    /**
     * Store a newly created category.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name'],
            'type' => ['nullable', 'in:treatment,product,inventory'],
        ]);

        $name = trim($validated['name']);
        $type = $validated['type'] ?? 'treatment';
        $category = Category::create([
            'name' => $name,
            'slug' => Str::slug($name),
            'type' => $type,
            'description' => "Kategori {$type} {$name}",
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Kategori '{$name}' berhasil ditambahkan.",
                'category' => $category,
            ]);
        }

        return back()->with('success', "Kategori '{$name}' berhasil ditambahkan.");
    }

    /**
     * Update the name of a category.
     */
    public function update(Request $request, Category $category): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name,'.$category->id],
        ]);

        $name = trim($validated['name']);
        $category->update([
            'name' => $name,
            'slug' => Str::slug($name),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Kategori '{$category->name}' berhasil diperbarui.",
                'category' => $category,
            ]);
        }

        return back()->with('success', "Kategori '{$category->name}' berhasil diperbarui.");
    }

    /**
     * Delete a category, safely detaching attached treatments and products.
     */
    public function destroy(Request $request, Category $category): RedirectResponse|JsonResponse
    {
        $name = $category->name;

        // Remove legacy pivot associations before clearing direct item category links.
        $category->items()->detach();

        // Preserve items while unlinking their direct category relationship.
        Item::where('category_id', $category->id)->update(['category_id' => null]);

        $category->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Kategori '{$name}' berhasil dihapus.",
            ]);
        }

        return back()->with('success', "Kategori '{$name}' berhasil dihapus.");
    }

    /**
     * Return all categories as JSON.
     */
    public function index(Request $request): JsonResponse
    {
        $type = $request->query('type', 'treatment');
        $query = Category::where('type', $type)->orderBy('name');

        if ($type === 'product') {
            $categories = $query->withCount('products')->get(['id', 'name', 'slug']);
        } else {
            $categories = $query->withCount('treatments')->get(['id', 'name', 'slug']);
        }

        return response()->json($categories);
    }
}
