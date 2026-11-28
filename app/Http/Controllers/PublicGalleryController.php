<?php

namespace App\Http\Controllers;

use App\Models\GalleryItem;
use Illuminate\View\View;

class PublicGalleryController extends Controller
{
    /**
     * Display the public gallery page.
     */
    public function index(): View
    {
        $galleryItems = GalleryItem::published()
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->orderBy('id')
            ->get()
            ->map(function ($item) {
                $imageUrl = $item->image_url;
                if ($imageUrl && ! str_starts_with($imageUrl, 'http://') && ! str_starts_with($imageUrl, 'https://')) {
                    $imageUrl = asset('storage/'.ltrim($imageUrl, '/'));
                }
                $item->image_url = $imageUrl;

                return $item;
            });

        if ($galleryItems->isEmpty()) {
            $galleryItems = collect([
                (object) [
                    'title' => 'Ruang Perawatan Utama',
                    'category' => 'Fasilitas Klinik',
                    'body' => 'Ruang perawatan privat dan higienis berstandar medis tinggi.',
                    'image_url' => asset('storage/gallery/6S5aUYzqCCpMYdJZ8JHumWrnZ3DyWTJkkXoRUyiv.webp'),
                ],
                (object) [
                    'title' => 'Ruang Konsultasi Medis',
                    'category' => 'Fasilitas Klinik',
                    'body' => 'Ruang konsultasi dokter untuk evaluasi kondisi kulit mendalam.',
                    'image_url' => asset('storage/gallery/Wcbzg5dNyieT6qDGZXRn9iCV24J4oK24HtvFCgSf.webp'),
                ],
                (object) [
                    'title' => 'Lobi & Meja Admin',
                    'category' => 'Clinic Atmosphere',
                    'body' => 'Area penyambutan yang tenang dan pelayanan ramah admin klinik.',
                    'image_url' => asset('storage/gallery/X5h5e46771NZGGFGJ11qEgGVRd4sSIeUWf4qBDkT.webp'),
                ],
                (object) [
                    'title' => 'Peralatan Medis Modern',
                    'category' => 'Ruang Tindakan',
                    'body' => 'Didukung teknologi dermatologi teruji dan protokol sterilisasi ketat.',
                    'image_url' => asset('storage/gallery/XIC4FRNhVNXosgO7PayGLVq7fTCbAba8xjDtryKn.webp'),
                ],
            ]);
        }

        $defaultCategories = ['Before-After', 'Fasilitas Klinik', 'Ruang Tindakan', 'Clinic Atmosphere'];
        $dbCategories = GalleryItem::published()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->whereNotNull('category')
            ->pluck('category')
            ->unique()
            ->values()
            ->all();
        $allCategories = collect(array_unique(array_merge($defaultCategories, $dbCategories)));
        $categories = collect(['Semua'])->merge($allCategories)->values();

        return view('pages.gallery.index', compact('galleryItems', 'categories'));
    }
}
