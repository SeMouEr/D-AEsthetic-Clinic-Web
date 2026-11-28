<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Services\ImageOptimizerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminEventController extends Controller
{
    public function __construct(private readonly ImageOptimizerService $imageOptimizer) {}

    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');
        $search = $request->query('search');
        $query = Event::query()->latest('event_start');
        if ($search) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%")->orWhere('location', 'like', "%{$search}%"));
        }
        if ($status === 'active') {
            $query->active();
        } elseif ($status === 'upcoming') {
            $query->active()->where('event_start', '>', now());
        } elseif ($status === 'finished') {
            $query->where('event_end', '<', now());
        } elseif ($status === 'archived') {
            $query->where('is_archived', true);
        }
        $events = $query->get();
        $allEvents = Event::query()->get();
        $stats = [
            'total' => $allEvents->count(),
            'active' => $allEvents->filter(fn (Event $event): bool => $event->is_active && ! $event->is_archived && ! $event->isFinished())->count(),
            'upcoming' => $allEvents->filter(fn (Event $event): bool => $event->is_active && ! $event->is_archived && $event->isUpcoming())->count(),
            'finished' => $allEvents->filter(fn (Event $event): bool => $event->isFinished())->count(),
            'archived' => $allEvents->where('is_archived', true)->count(),
        ];

        return view('pages.admin.events.index', compact('events', 'stats', 'status', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateEvent($request);
        $validated['slug'] = $this->uniqueSlug($validated['title']);
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['is_archived'] = false;
        $event = Event::create($validated);
        $this->storeImage($request, $event);

        return to_route('admin.events.index')->with('success', "Promo '{$event->title}' berhasil dibuat.");
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $validated = $this->validateEvent($request);
        $validated['slug'] = $event->title !== $validated['title'] ? $this->uniqueSlug($validated['title'], $event->id) : $event->slug;
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['is_featured'] = $request->boolean('is_featured');
        if (! $request->filled('image_url') && ! $request->hasFile('image')) {
            unset($validated['image_url']);
        }
        $event->update($validated);
        $this->storeImage($request, $event);

        return to_route('admin.events.index')->with('success', "Promo '{$event->title}' berhasil diperbarui.");
    }

    public function destroy(Event $event): RedirectResponse
    {
        if ($event->image_path) {
            Storage::disk('public')->delete($event->image_path);
        }
        $title = $event->title;
        $event->delete();

        return to_route('admin.events.index')->with('success', "Promo '{$title}' berhasil dihapus.");
    }

    public function toggleStatus(Event $event): RedirectResponse
    {
        $event->update(['is_active' => ! $event->is_active]);

        return back()->with('success', $event->is_active ? 'Promo berhasil diaktifkan.' : 'Promo dinonaktifkan.');
    }

    public function toggleFeatured(Event $event): RedirectResponse
    {
        if ($event->is_archived) {
            return back()->with('error', 'Promo arsip tidak dapat dijadikan Tampil di Beranda.');
        }
        $event->update(['is_featured' => ! $event->is_featured]);

        return back()->with('success', $event->is_featured ? 'Promo ditampilkan di Beranda.' : 'Promo dihapus dari Beranda.');
    }

    public function toggleArchive(Event $event): RedirectResponse
    {
        $archived = ! $event->is_archived;
        $event->update(['is_archived' => $archived, 'is_featured' => $archived ? false : $event->is_featured]);

        return back()->with('success', $archived ? 'Promo diarsipkan.' : 'Promo dipulihkan dari arsip.');
    }

    private function validateEvent(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'rules' => ['nullable', 'string', 'max:5000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
            'image_url' => ['nullable', 'url', 'max:2048'],
            'event_start' => ['required', 'date'],
            'event_end' => ['nullable', 'date', 'after_or_equal:event_start'],
            'location' => ['nullable', 'string', 'max:150'],
            'button_text' => ['nullable', 'string', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
        ]);
        unset($validated['image']);
        $validated['button_text'] = ($validated['button_text'] ?? null) ?: 'Lihat Promo';
        $validated['registration_required'] = false;

        return $validated;
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'event';
        $slug = $base;
        $counter = 2;
        while (Event::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }

    private function storeImage(Request $request, Event $event): void
    {
        if ($request->hasFile('image')) {
            if ($event->image_path) {
                Storage::disk('public')->delete($event->image_path);
            }
            $event->update(['image_path' => $this->imageOptimizer->storeOptimized($request->file('image'), 'events'), 'image_url' => null]);
        } elseif ($request->filled('image_url')) {
            if ($event->image_path) {
                Storage::disk('public')->delete($event->image_path);
            }
            $event->update(['image_path' => null, 'image_url' => trim((string) $request->input('image_url'))]);
        }
    }
}
