<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Event;
use App\Models\PointTransaction;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Carbon;

class AdminPageData
{
    /**
     * Build shared admin dashboard data from operational tables.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $todayBookings = Booking::with(['user.membershipTier', 'item', 'treatment', 'items', 'teamMember', 'orders'])
            ->today()
            ->orderBy('booking_time')
            ->get();

        $adminCustomers = User::with(['membershipTier'])
            ->withMax(['bookings as last_treatment_at' => function ($query): void {
                $query->where('status', 'completed');
            }], 'booking_date')
            ->where('role', 'customer')
            ->latest('id')
            ->get()
            ->map(fn (User $customer): object => (object) [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'email' => $customer->email,
                'memberId' => $customer->member_id,
                'tier' => $customer->tier_name,
                'availablePoints' => (int) $customer->available_points,
                'lifetimePoints' => (int) $customer->lifetime_points,
                'lastTreatment' => $customer->last_treatment_at
                    ? Carbon::parse($customer->last_treatment_at)->format('d M Y')
                    : '-',
                'status' => ucfirst((string) ($customer->status ?? 'active')),
                'clinicalNote' => $customer->clinical_notes,
                'internalNote' => $customer->internal_notes,
            ]);

        $adminStats = (object) [
            'bookingsToday' => $todayBookings->count(),
            'pendingBookings' => Booking::pending()->count(),
            'confirmedBookings' => Booking::confirmed()->count(),
            'completedBookings' => Booking::completed()->count(),
            'newCustomersToday' => User::where('role', 'customer')->whereDate('created_at', Carbon::today())->count(),
            'newMembersToday' => User::where('role', 'customer')->whereDate('joined_at', Carbon::today())->count(),
            'totalMembers' => $adminCustomers->count(),
            'pointsIssuedToday' => PointTransaction::where('direction', 'credit')->whereDate('created_at', Carbon::today())->sum('amount'),
            'pointsRedeemedToday' => (int) PointTransaction::where('direction', 'debit')->whereDate('created_at', Carbon::today())->selectRaw('COALESCE(SUM(ABS(amount)), 0) as abs_total')->value('abs_total'),
            'rewardsRedeemedToday' => PointTransaction::where('direction', 'debit')->whereDate('created_at', Carbon::today())->count(),
        ];

        $pendingActions = Booking::with('user')
            ->where(function ($query): void {
                $query->where('reschedule_status', 'pending')
                    ->orWhere('cancellation_status', 'pending');
            })
            ->latest('id')
            ->take(10)
            ->get()
            ->map(fn (Booking $booking): object => (object) [
                'id' => $booking->id,
                'bookingCode' => $booking->booking_code,
                'type' => $booking->reschedule_status === 'pending'
                    ? 'Reschedule Request'
                    : 'Cancellation Request',
                'customer' => $booking->customer_name,
                'phone' => $booking->customer_phone,
                'reason' => $booking->reschedule_status === 'pending'
                    ? $booking->reschedule_reason
                    : $booking->cancellation_reason,
                'originalSchedule' => $booking->booking_date?->format('d M Y').' '.$booking->booking_time,
                'requestedSchedule' => $booking->reschedule_status === 'pending'
                    ? $booking->reschedule_requested_date?->format('d M Y').' '.$booking->reschedule_requested_time
                    : '-',
            ]);

        return [
            'operatingHours' => Setting::getOperatingHours(),
            'adminStats' => $adminStats,
            'adminTodayBookings' => $todayBookings,
            'adminPendingActions' => $pendingActions,
            'adminRecentActivities' => AuditLog::latest('id')->take(10)->get(),
            'adminCustomers' => $adminCustomers,
            'adminPayments' => Booking::with(['user', 'item'])->latest('id')->take(25)->get(),
            'adminPointsLedger' => PointTransaction::with('user')->latest('id')->take(25)->get()
                ->map(fn (PointTransaction $transaction): object => (object) [
                    'member' => $transaction->user?->name ?? 'Pasien Tamu',
                    'reason' => $transaction->description ?: ucfirst((string) $transaction->type),
                    'date' => $transaction->created_at?->format('d M Y H:i') ?? '-',
                    'createdBy' => $transaction->created_by ? 'Admin #'.$transaction->created_by : 'Sistem',
                    'amount' => $transaction->direction === 'debit'
                        ? -abs((int) $transaction->amount)
                        : abs((int) $transaction->amount),
                ]),
            'adminAuditLogs' => AuditLog::latest('id')->take(25)->get(),
            'adminUsers' => User::whereIn('role', ['admin', 'owner'])->latest('id')->get(),
            'adminNotifs' => collect(),
            'adminActivePromotions' => Event::active()->latest('is_featured')->orderBy('event_start')->take(10)->get()
                ->map(fn (Event $event): object => (object) [
                    'title' => $event->title,
                    'badge' => $event->is_featured ? 'Featured' : 'Aktif',
                    'discount' => 'Penawaran aktif',
                    'period' => $event->event_start->format('d M Y').' - '.($event->event_end?->format('d M Y') ?? 'Selesai'),
                    'target' => $event->location ?: "D'Aesthetic Clinic",
                    'image' => $event->image,
                ]),
            'adminActiveEvents' => Event::active()->latest('is_featured')->orderBy('event_start')->take(10)->get(),
        ];
    }
}
