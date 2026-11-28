<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Notification;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class AdminNotificationSync
{
    /**
     * Synchronize operational events into persistent notifications for staff.
     */
    public function sync(): void
    {
        $adminUsers = User::whereIn('role', ['admin', 'owner'])->get(['id']);

        if ($adminUsers->isEmpty()) {
            return;
        }

        $events = $this->operationalEvents();

        foreach ($adminUsers as $adminUser) {
            foreach ($events as $event) {
                Notification::updateOrCreate(
                    [
                        'user_id' => $adminUser->id,
                        'source_key' => $event['source_key'],
                    ],
                    [
                        'title' => $event['title'],
                        'message' => $event['message'],
                        'icon' => $event['icon'],
                        'type' => $event['type'],
                        'action_url' => $event['action_url'],
                    ],
                );
            }
        }
    }

    /**
     * @return Collection<int, Notification>
     */
    public function forUser(User $user, bool $unreadOnly = false, int $limit = 30): Collection
    {
        $query = $user->notifications()->latest('id');

        if ($unreadOnly) {
            $query->whereNull('read_at');
        }

        return $query->take($limit)->get();
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function operationalEvents(): array
    {
        $events = [];

        $pendingRequests = Booking::where(function ($query): void {
            $query->where('reschedule_status', 'pending')
                ->orWhere('cancellation_status', 'pending');
        })->latest('updated_at')->take(10)->get();

        foreach ($pendingRequests as $booking) {
            $isReschedule = $booking->reschedule_status === 'pending';
            $type = $isReschedule ? 'admin_reschedule' : 'admin_cancellation';
            $sourceKey = $type.':'.$booking->id;
            $message = $isReschedule
                ? "{$booking->customer_name} mengajukan perubahan jadwal booking #{$booking->booking_code} ke ".$booking->reschedule_requested_date?->format('d M Y')." {$booking->reschedule_requested_time} WIB."
                : "{$booking->customer_name} mengajukan pembatalan booking #{$booking->booking_code}. Alasan: {$booking->cancellation_reason}";

            $events[] = [
                'source_key' => $sourceKey,
                'title' => $isReschedule ? 'Permintaan Reschedule Baru' : 'Permohonan Pembatalan Jadwal',
                'message' => $message,
                'icon' => 'calendar',
                'type' => $type,
                'action_url' => route('admin.bookings.show', $booking->id),
            ];
        }

        $recentBookings = Booking::where('status', 'pending')
            ->latest('id')
            ->take(5)
            ->get();

        foreach ($recentBookings as $booking) {
            $events[] = [
                'source_key' => 'admin_booking:'.$booking->id,
                'title' => 'Booking Online Baru Masuk',
                'message' => "{$booking->customer_name} melakukan reservasi {$booking->treatment?->name} untuk tanggal ".$booking->booking_date?->format('d M Y')." jam {$booking->booking_time} WIB.",
                'icon' => 'calendar',
                'type' => 'admin_booking',
                'action_url' => route('admin.bookings.show', $booking->id),
            ];
        }

        $newMembers = User::where('role', 'customer')->latest('id')->take(5)->get();

        foreach ($newMembers as $member) {
            $events[] = [
                'source_key' => 'admin_member:'.$member->id,
                'title' => 'Member Baru Bergabung',
                'message' => "{$member->name} telah mendaftarkan akun member loyalty {$member->member_id}.",
                'icon' => 'user-plus',
                'type' => 'admin_member',
                'action_url' => route('admin.memberships.show', $member->id),
            ];
        }

        $pendingTestimonials = Testimonial::query()
            ->pending()
            ->whereIn('source', ['public', 'member'])
            ->latest('id')
            ->take(10)
            ->get();

        foreach ($pendingTestimonials as $testimonial) {
            $events[] = [
                'source_key' => 'admin_testimonial:'.$testimonial->id,
                'title' => 'Testimoni Baru Menunggu Persetujuan',
                'message' => "{$testimonial->title} mengirimkan testimoni untuk {$testimonial->category} dengan rating {$testimonial->rating}/5.",
                'icon' => 'star',
                'type' => 'admin_testimonial',
                'action_url' => route('admin.testimonials.index', ['status' => 'pending']),
            ];
        }

        return $events;
    }
}
