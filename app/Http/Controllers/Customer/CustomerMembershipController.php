<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\MembershipTier;
use App\Models\Setting;
use App\Models\User;
use App\Services\LoyaltyPointService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CustomerMembershipController extends Controller
{
    /**
     * Display customer membership dashboard with real database metrics.
     */
    public function index(): View
    {
        /** @var User $customer */
        $customer = Auth::user();
        $customer->load([
            'membershipTier',
            'tier',
            'referrals' => fn ($q) => $q->latest('id'),
        ]);

        $hasPaidCompletedTreatment = $customer->bookings()
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->where('price', '>', 0)
            ->exists();

        $pointTransactions = $customer->pointTransactions()
            ->latest('id')
            ->take(25)
            ->get();

        $tiers = MembershipTier::orderBy('min_lifetime_points', 'asc')->get();
        $welcomeBonusPoints = Setting::getWelcomeBonusPoints();
        $welcomeBonusEnabled = filter_var(Setting::get('welcome_bonus_enabled', true), FILTER_VALIDATE_BOOLEAN);

        // Calculate progress to next tier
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

        return view('pages.customer.membership.index', compact(
            'customer',
            'pointTransactions',
            'tiers',
            'tierProgress',
            'tierRetention',
            'hasPaidCompletedTreatment',
            'welcomeBonusPoints',
            'welcomeBonusEnabled'
        ));
    }
}
