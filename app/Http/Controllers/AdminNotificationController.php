<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Notification;
use App\Support\AdminNotificationSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminNotificationController extends Controller
{
    public function __construct(private readonly AdminNotificationSync $notificationSync) {}

    /**
     * Display operational notifications.
     */
    public function index(Request $request): View
    {
        $adminUser = auth()->user();
        $this->notificationSync->sync();

        $filter = $request->query('filter', 'all');

        $allNotifs = $adminUser
            ? $this->notificationSync->forUser($adminUser, false, 50)
            : collect();

        $unreadCount = $adminUser ? $adminUser->notifications()->whereNull('read_at')->count() : 0;
        $readCount = $adminUser ? $adminUser->notifications()->whereNotNull('read_at')->count() : 0;
        $totalCount = $unreadCount + $readCount;

        $filtered = match ($filter) {
            'unread' => $allNotifs->filter(fn ($n) => $n->read_at === null),
            'read' => $allNotifs->filter(fn ($n) => $n->read_at !== null),
            default => $allNotifs,
        };

        $adminNotifs = $filtered->map(fn ($notification): object => (object) [
            'id' => $notification->id,
            'title' => $notification->title,
            'desc' => $notification->message,
            'time' => $notification->created_at?->diffForHumans() ?? '-',
            'unread' => $notification->read_at === null,
            'type' => $notification->type,
            'route' => $notification->action_url ?? route('admin.notifications'),
            'open_url' => route('admin.notifications.open', $notification->id),
            'read_url' => route('admin.notifications.mark-one-read', $notification->id),
        ]);

        return view('pages.admin.notifications.index', compact('adminNotifs', 'unreadCount', 'readCount', 'totalCount', 'filter'));
    }

    /**
     * Mark a single notification as read and redirect to its action URL.
     */
    public function open(Notification $notification): RedirectResponse
    {
        $user = auth()->user();
        if ($user && $notification->user_id === $user->id && $notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return redirect($notification->action_url ?? route('admin.notifications'));
    }

    /**
     * Mark a single notification as read without redirection.
     */
    public function markAsRead(Request $request, Notification $notification): JsonResponse|RedirectResponse
    {
        $user = auth()->user();
        if ($user && $notification->user_id === $user->id && $notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Notifikasi ditandai sebagai telah dibaca.',
                'unread_count' => $user ? $user->notifications()->whereNull('read_at')->count() : 0,
            ]);
        }

        return back()->with('success', 'Notifikasi ditandai sebagai telah dibaca.');
    }

    /**
     * Return the latest unread notifications for the admin header.
     */
    public function poll(): JsonResponse
    {
        $adminUser = auth()->user();
        $this->notificationSync->sync();

        $notifications = $this->notificationSync->forUser($adminUser, true, 5)
            ->map(fn ($notification): array => [
                'id' => $notification->id,
                'title' => $notification->title,
                'message' => $notification->message,
                'type' => $notification->type,
                'action_url' => $notification->action_url ?? route('admin.notifications'),
            ]);

        return response()->json($notifications->values());
    }

    /**
     * Return live counters used by the admin shell and booking page.
     */
    public function status(): JsonResponse
    {
        $adminUser = auth()->user();
        $this->notificationSync->sync();

        return response()->json([
            'pending_bookings' => Booking::pending()->count(),
            'unread_notifications' => $adminUser
                ? $adminUser->notifications()->whereNull('read_at')->count()
                : 0,
        ]);
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllAsRead(Request $request): JsonResponse|RedirectResponse
    {
        $user = auth()->user();
        if ($user) {
            $user->notifications()->whereNull('read_at')->update(['read_at' => now()]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Seluruh notifikasi ditandai sebagai telah dibaca.',
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', 'Seluruh notifikasi ditandai sebagai telah dibaca.');
    }
}
