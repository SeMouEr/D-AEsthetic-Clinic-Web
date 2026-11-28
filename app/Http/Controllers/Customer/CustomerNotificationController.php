<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class CustomerNotificationController extends Controller
{
    public function index(): View
    {
        $user = request()->user();

        $notifications = $user->notifications()
            ->latest('id')
            ->get()
            ->map(fn (Notification $notification): object => (object) [
                'title' => $notification->title,
                'message' => $notification->message,
                'icon' => $notification->icon,
                'type' => $notification->type,
                'created_at' => $notification->created_at,
                'time' => $notification->created_at?->diffForHumans() ?? '-',
                'action_url' => $notification->action_url,
                'unread' => $notification->read_at === null,
            ]);

        $user->notifications()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return view('pages.customer.notifications.index', compact('notifications'));
    }

    /**
     * Return unread customer notifications for the global toast and indicator.
     */
    public function poll(): JsonResponse
    {
        $notifications = request()->user()->notifications()
            ->whereNull('read_at')
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (Notification $notification): array => [
                'id' => (string) $notification->id,
                'title' => $notification->title,
                'message' => $notification->message,
                'action_url' => $notification->action_url,
            ])
            ->values();

        return response()->json($notifications);
    }
}
