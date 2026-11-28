<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Event;
use App\Models\MembershipTier;
use App\Models\User;
use App\Services\LoyaltyPointService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CustomerPageData
{
    /**
     * Build the shared data required by legacy customer Blade pages from the database.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $customer = Auth::user();

        if (! $customer instanceof User) {
            return [
                'customer' => (object) [],
                'bookings' => collect(),
                'rewards' => collect(),
                'upcomingBooking' => null,
                'recentTreatments' => collect(),
                'notifications' => collect(),
                'pointTransactions' => collect(),
                'featuredEvents' => collect(),
                'featuredPromotions' => collect(),
                'tierProgress' => null,
                'tierRetention' => null,
            ];
        }

        $customer->loadMissing([
            'membershipTier',
            'referrals' => fn ($query) => $query->latest('id'),
        ]);

        $bookings = Booking::with(['item.categories', 'treatment', 'items', 'teamMember'])
            ->where('user_id', $customer->id)
            ->latest('booking_date')
            ->latest('booking_time')
            ->get();

        $upcomingBooking = $bookings
            ->filter(fn (Booking $booking): bool => in_array($booking->status, ['pending', 'confirmed'], true))
            ->sortBy(fn (Booking $booking): string => $booking->booking_date?->format('Y-m-d').' '.$booking->booking_time)
            ->first();

        $recentTreatments = $bookings
            ->where('status', 'completed')
            ->take(5)
            ->map(fn (Booking $booking): object => (object) [
                'treatment' => $booking->treatments_summary ?: ($booking->treatment?->name ?? 'Treatment Medis'),
                'date' => $booking->booking_date?->translatedFormat('d F Y') ?? '-',
                'status' => Str::headline($booking->status),
                'pointsEarned' => (int) $booking->points_earned,
            ]);

        $customerView = (object) [
            'id' => $customer->id,
            'firstName' => Str::before($customer->name, ' '),
            'fullName' => $customer->name,
            'memberId' => $customer->member_id,
            'tier' => $customer->tier_name,
            'availablePoints' => (int) $customer->available_points,
            'lifetimePoints' => (int) $customer->lifetime_points,
            'points_expire_at' => $customer->points_expire_at,
            'pointsExpireAt' => $customer->points_expire_at,
            'pointsExpireFormatted' => $customer->points_expire_at ? $customer->points_expire_at->translatedFormat('d M Y') : null,
            'pointsExpireFull' => $customer->points_expire_at ? $customer->points_expire_at->translatedFormat('d F Y') : null,
            'daysUntilExpiry' => $customer->points_expire_at ? (int) max(0, ceil(now()->diffInDays($customer->points_expire_at, false))) : null,
            'isExpiringSoon' => $customer->points_expire_at ? ($customer->points_expire_at->isFuture() && now()->diffInDays($customer->points_expire_at) <= 30) : false,
            'joinDate' => $customer->joined_at?->translatedFormat('F Y') ?? '-',
            'referralCode' => $customer->referral_code,
            'referrals' => $customer->referrals,
            'referralPoints' => (int) $customer->referral_points_earned,
            'referralNominal' => (int) $customer->referral_nominal_earned,
            'user' => $customer,
        ];

        $tiers = MembershipTier::orderBy('min_lifetime_points', 'asc')->get();
        $currentLifetime = (int) $customer->lifetime_points;
        $currentTierName = $customer->tier_name;
        $nextTier = null;
        $nextThreshold = null;
        $currentTierThreshold = 0;

        foreach ($tiers as $index => $t) {
            if ($t->name === $currentTierName || $t->id === $customer->membership_tier_id) {
                $currentTierThreshold = (int) $t->min_lifetime_points;
                if (isset($tiers[$index + 1])) {
                    $nextTier = $tiers[$index + 1]->name;
                    $nextThreshold = (int) $tiers[$index + 1]->min_lifetime_points;
                }
                break;
            }
        }

        if (! $nextTier) {
            $higherTier = $tiers->first(fn ($t) => (int) $t->min_lifetime_points > $currentLifetime);
            if ($higherTier) {
                $nextTier = $higherTier->name;
                $nextThreshold = (int) $higherTier->min_lifetime_points;
            }
        }

        $tierProgress = [
            'current_points' => $currentLifetime,
            'current_tier' => $currentTierName,
            'next_tier' => $nextTier,
            'next_threshold' => $nextThreshold,
            'points_needed' => $nextThreshold ? max(0, $nextThreshold - $currentLifetime) : 0,
            'percentage' => $nextThreshold
                ? (int) min(100, max(0, (($currentLifetime - $currentTierThreshold) / max(1, $nextThreshold - $currentTierThreshold)) * 100))
                : 100,
        ];

        $tierRetention = app(LoyaltyPointService::class)->getTierRetentionSummary($customer);

        return [
            'customer' => $customerView,
            'bookings' => $bookings,
            'rewards' => collect(),
            'upcomingBooking' => $upcomingBooking,
            'recentTreatments' => $recentTreatments,
            'notifications' => collect(),
            'pointTransactions' => $customer->pointTransactions()->latest('id')->take(25)->get(),
            'featuredEvents' => Event::active()->with('items')->orderByDesc('is_featured')->orderBy('event_start')->take(6)->get(),
            'featuredPromotions' => collect(),
            'tierProgress' => $tierProgress,
            'tierRetention' => $tierRetention,
        ];
    }
}
