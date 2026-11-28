<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\View\View;

class PublicEventController extends Controller
{
    public function index(): View
    {
        return view('pages.events.index', [
            'events' => Event::active()->orderBy('event_start')->get(),
        ]);
    }

    public function show(Event $event): View
    {
        abort_unless($event->is_active && ! $event->is_archived, 404);

        return view('pages.events.show', compact('event'));
    }
}
