<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\View\View;

class CustomerEventController extends Controller
{
    public function index(): View
    {
        $events = Event::active()->orderBy('event_start')->get();

        return view('pages.customer.events.index', compact('events'));
    }
}
