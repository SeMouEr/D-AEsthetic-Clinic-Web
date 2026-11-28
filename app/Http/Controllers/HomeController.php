<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Faq;
use App\Models\GalleryItem;
use App\Models\HeroSlide;
use App\Models\MembershipTier;
use App\Models\Product;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\Treatment;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Show the public homepage.
     */
    public function index(): View
    {
        try {
            $heroSlides = Schema::hasTable('hero_slides')
                ? HeroSlide::query()->active()->ordered()->get()
                : collect();
        } catch (\Throwable $e) {
            $heroSlides = collect();
        }

        // Featured Treatments
        $featuredTreatments = Treatment::with('category')
            ->active()
            ->featured()
            ->take(8)
            ->get();

        $formattedFeaturedTreatments = $featuredTreatments->map(function ($t) {
            return [
                'id' => $t->id,
                'slug' => $t->slug,
                'name' => $t->name,
                'category' => $t->category_name,
                'short_description' => $t->short_description,
                'price' => (float) $t->effective_price,
                'price_original' => $t->hasActivePromo() ? (float) $t->normal_price : null,
                'promo_price' => $t->hasActivePromo() ? (float) $t->promo_price : null,
                'duration' => $t->duration,
                'points' => (int) $t->points_earned,
                'image' => $t->image,
                'images' => $t->images,
            ];
        })->values()->toArray();

        // Featured Products from Database
        $productsFromDb = Product::with('category')
            ->active()
            ->featured()
            ->take(6)
            ->get();

        $featuredProducts = $productsFromDb->map(function (Product $p) {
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
                'points' => (int) ($p->points_earned ?? 0),
                'image' => $p->image,
                'description' => $p->description,
                'benefits' => is_array($p->benefits) ? $p->benefits : [],
            ];
        })->values()->toArray();

        // Active Events from Database (Replacing legacy promotions)
        $eventsFromDb = Event::active()->where('is_featured', true)->take(4)->get();
        if ($eventsFromDb->isEmpty()) {
            $eventsFromDb = Event::active()->take(4)->get();
        }

        $events = $eventsFromDb->map(function (Event $e) {
            return [
                'slug' => $e->slug,
                'title' => $e->title,
                'badge' => 'Promo Spesial',
                'description' => $e->description,
                'valid_until' => $e->event_end ? $e->event_end->translatedFormat('d F Y') : $e->event_start->translatedFormat('d F Y'),
                'image' => $e->image ?: asset('images/placeholder/promo.jpg'),
                'url' => route('events.show', $e->slug),
            ];
        })->values()->toArray();
        $promotions = $events;

        // Team Members from Database
        $teamFromDb = TeamMember::where('is_active', true)->orderBy('sort_order')->take(4)->get();
        $team = $teamFromDb->map(function (TeamMember $m) {
            return [
                'name' => $m->name,
                'role' => $m->role,
                'image' => $m->image,
                'bio' => $m->bio,
            ];
        })->values()->toArray();

        // Every approved testimonial appears on the homepage.
        $testimonialsFromDb = Testimonial::approved()->latest()->take(6)->get();

        $testimonials = $testimonialsFromDb->map(function (Testimonial $t) {
            return [
                'name' => $t->public_name,
                'rating' => (int) ($t->rating ?: 5),
                'review' => $t->body,
                'treatment' => $t->category ?: 'Perawatan Klinik',
                'date' => ($t->testimonial_at ?? $t->created_at)?->format('d/m/Y H:i'),
            ];
        })->values()->toArray();

        $faqs = Faq::published()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->take(5)
            ->get()
            ->map(fn (Faq $faq): array => [
                'q' => $faq->title,
                'a' => $faq->body,
                'category' => $faq->category,
            ])
            ->values()
            ->toArray();

        $membershipTiers = MembershipTier::query()
            ->orderBy('min_lifetime_points')
            ->orderBy('id')
            ->get();

        // Gallery from Database
        $galleryFromDb = GalleryItem::published()
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->take(8)
            ->get();
        if ($galleryFromDb->isNotEmpty()) {
            $gallery = $galleryFromDb->map(function (GalleryItem $g) {
                $imageUrl = $g->image_url;
                if ($imageUrl && ! str_starts_with($imageUrl, 'http://') && ! str_starts_with($imageUrl, 'https://')) {
                    $imageUrl = asset('storage/'.ltrim($imageUrl, '/'));
                }

                return [
                    'src' => $imageUrl,
                    'alt' => $g->title,
                    'label' => $g->title,
                    'category' => $g->category ?: 'Dokumentasi',
                    'body' => $g->body ?: '',
                ];
            })->values()->toArray();
        } else {
            $gallery = [];
        }

        return view('pages.home', [
            'heroSlides' => $heroSlides,
            'featuredTreatments' => $formattedFeaturedTreatments,
            'featuredProducts' => $featuredProducts,
            'events' => $events,
            'promotions' => $promotions,
            'team' => $team,
            'testimonials' => $testimonials,
            'faqs' => $faqs,
            'gallery' => $gallery,
            'membershipTiers' => $membershipTiers,
        ]);
    }
}
