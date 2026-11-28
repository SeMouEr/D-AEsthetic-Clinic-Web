<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\MembershipTier;
use App\Models\Notification;
use App\Models\Order;
use App\Models\PointTransaction;
use App\Models\ProductTransaction;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LoyaltyPointService
{
    /**
     * Award welcome bonus points to a newly registered user.
     * Bonus only adds available_points (spendable balance), never tier-qualifying points (lifetime_points).
     */
    public function awardWelcomeBonus(User $user): ?PointTransaction
    {
        if (! Setting::isWelcomeBonusEnabled()) {
            return null;
        }

        $points = Setting::getWelcomeBonusPoints();
        if ($points <= 0) {
            return null;
        }

        $idempotencyKey = "welcome_bonus_user_{$user->id}";

        return DB::transaction(function () use ($user, $points, $idempotencyKey): ?PointTransaction {
            /** @var User $lockedUser */
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if (PointTransaction::where('idempotency_key', $idempotencyKey)->exists()) {
                return null;
            }

            $expiryMonths = Setting::getPointsExpiryMonths();
            $now = Carbon::now();

            $policySnapshot = [
                'type' => 'welcome_bonus',
                'welcome_bonus_enabled' => true,
                'welcome_bonus_points' => $points,
                'points_expiry_months' => $expiryMonths,
                'awarded_at' => $now->toIso8601String(),
            ];

            // 1. Credit available_points ONLY (lifetime_points untouched)
            $lockedUser->increment('available_points', $points);

            // 2. Set initial points_expire_at if not yet set
            if (! $lockedUser->points_expire_at) {
                $lockedUser->points_expire_at = $now->copy()->addMonthsNoOverflow($expiryMonths);
                $lockedUser->save();
            }

            // 3. Create ledger entry
            return PointTransaction::create([
                'user_id' => $lockedUser->id,
                'amount' => $points,
                'direction' => 'credit',
                'affects_tier' => false,
                'tier_points_amount' => 0,
                'type' => 'welcome_bonus',
                'source' => 'Registration',
                'description' => "Bonus selamat datang pendaftaran akun member baru (+{$points} Poin)",
                'created_by' => 'System Auto',
                'idempotency_key' => $idempotencyKey,
                'policy_snapshot' => $policySnapshot,
                'reference_id' => "REG-{$lockedUser->id}",
            ]);
        });
    }

    /**
     * Award referee bonus points upon new account registration if referral system
     * and referee reward are active with 'registration' timing.
     */
    public function awardRefereeRegistrationBonus(User $referee): ?PointTransaction
    {
        if (! $referee->referred_by_id) {
            return null;
        }

        // Self-referral prevention
        if ((int) $referee->referred_by_id === (int) $referee->id) {
            return null;
        }

        if (! Setting::isReferralRefereeEnabled()) {
            return null;
        }

        if (Setting::getReferralRefereeTiming() !== 'registration') {
            return null;
        }

        $points = Setting::getReferralRefereePoints();
        if ($points <= 0) {
            return null;
        }

        $idempotencyKey = "referral_referee_bonus_{$referee->id}";

        return DB::transaction(function () use ($referee, $points, $idempotencyKey): ?PointTransaction {
            /** @var User $lockedReferee */
            $lockedReferee = User::whereKey($referee->id)->lockForUpdate()->firstOrFail();

            if (PointTransaction::where('idempotency_key', $idempotencyKey)->exists()) {
                return null;
            }

            /** @var User|null $referrer */
            $referrer = User::find($lockedReferee->referred_by_id);
            if (! $referrer) {
                return null;
            }

            $expiryMonths = Setting::getPointsExpiryMonths();
            $now = Carbon::now();

            $policySnapshot = [
                'type' => 'referral_referee_bonus',
                'referee_id' => $lockedReferee->id,
                'referee_name' => $lockedReferee->name,
                'referrer_id' => $referrer->id,
                'referrer_name' => $referrer->name,
                'reward_points' => $points,
                'timing' => 'registration',
                'awarded_at' => $now->toIso8601String(),
            ];

            // 1. Credit available_points to referee (lifetime_points untouched)
            $lockedReferee->increment('available_points', $points);

            // 2. Ensure expiration date is set
            if (! $lockedReferee->points_expire_at) {
                $lockedReferee->points_expire_at = $now->copy()->addMonthsNoOverflow($expiryMonths);
                $lockedReferee->save();
            }

            // 3. Create transaction record for referee
            $tx = PointTransaction::create([
                'user_id' => $lockedReferee->id,
                'amount' => $points,
                'direction' => 'credit',
                'affects_tier' => false,
                'tier_points_amount' => 0,
                'type' => 'referral',
                'source' => 'Referral',
                'description' => "Bonus pendaftaran referral (+{$points} Poin) dari undangan {$referrer->name} ({$referrer->member_id})",
                'created_by' => 'System Auto',
                'idempotency_key' => $idempotencyKey,
                'policy_snapshot' => $policySnapshot,
                'reference_id' => "REF-REG-{$lockedReferee->id}",
            ]);

            // 4. Send notification to referee
            Notification::create([
                'user_id' => $lockedReferee->id,
                'title' => 'Bonus Referral Pendaftaran! 🎁',
                'message' => "Selamat! Anda mendapatkan bonus referral +{$points} poin karena bergabung menggunakan kode undangan {$referrer->name}.",
                'icon' => 'gift',
                'type' => 'referral_reward',
            ]);

            return $tx;
        });
    }

    /**
     * Calculate and award treatment points when a booking is completed and paid.
     * Supports both PAID-first or COMPLETED-first.
     *
     * @return array{awarded: bool, points: int, upgraded_tier: ?MembershipTier}
     */
    public function awardTreatmentPoints(Booking $booking, string $actor = 'System Auto'): array
    {
        $emptyResult = [
            'awarded' => false,
            'points' => 0,
            'upgraded_tier' => null,
        ];

        // Must have user, must be COMPLETED and PAID
        if (! $booking->user_id) {
            return $emptyResult;
        }

        $status = strtolower((string) $booking->status);
        $paymentStatus = strtolower((string) $booking->payment_status);

        if ($status !== 'completed' || $paymentStatus !== 'paid') {
            return $emptyResult;
        }

        $idempotencyKey = "treatment_booking_{$booking->id}";

        return DB::transaction(function () use ($booking, $actor, $idempotencyKey, $emptyResult): array {
            /** @var Booking $lockedBooking */
            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $lockedBooking->loadMissing(['items', 'treatment']);
            /** @var User $lockedUser */
            $lockedUser = User::whereKey($lockedBooking->user_id)->lockForUpdate()->firstOrFail();

            // Idempotency check: skip if this booking currently has active un-reversed treatment points
            if ($this->getNetActiveAwardedPointsForBooking($lockedBooking, $lockedUser->id) > 0) {
                return $emptyResult;
            }

            $effectiveKey = $idempotencyKey;
            $cycle = 1;
            while (PointTransaction::where('idempotency_key', $effectiveKey)->exists()) {
                $cycle++;
                $effectiveKey = "{$idempotencyKey}_r{$cycle}";
            }

            // Calculate points based on active policy
            $method = Setting::getTreatmentPointMethod();
            $spendThreshold = Setting::getTreatmentSpendThreshold();
            $pointsPerThreshold = Setting::getTreatmentPointsPerThreshold();
            $netSpend = max(0.0, (float) $lockedBooking->price);

            $fixedCandidate = $lockedBooking->items->isNotEmpty()
                ? (int) $lockedBooking->items->sum(
                    fn ($item): int => max(0, (int) $item->points_earned) * max(1, (int) $item->quantity)
                )
                : (int) ($lockedBooking->points_earned ?: ($lockedBooking->treatment?->points_earned ?? 0));
            $tierName = $lockedUser->membershipTier?->name ?? $lockedUser->tier_name ?? 'Bronze';
            $points = Setting::calculateRewardPoints($netSpend, $fixedCandidate, $tierName);

            // Synchronize points_earned on booking record
            if ((int) $lockedBooking->points_earned !== $points) {
                $lockedBooking->update(['points_earned' => $points]);
            }

            // Fully free treatments produce 0 points
            if ($netSpend <= 0 && $points <= 0) {
                return $emptyResult;
            }

            $policySnapshot = [
                'method' => $method,
                'net_spend' => $netSpend,
                'spend_threshold' => $spendThreshold,
                'points_per_threshold' => $pointsPerThreshold,
                'tier_name' => $tierName,
                'tier_multiplier' => Setting::getTierMultiplier($tierName),
                'calculated_points' => $points,
                'booking_code' => $lockedBooking->booking_code,
            ];

            // 1. Credit points to available_points and lifetime_points (tier-qualifying)
            if ($points > 0) {
                $lockedUser->increment('available_points', $points);
                $lockedUser->increment('lifetime_points', $points);

                // 2. Record ledger transaction
                PointTransaction::create([
                    'user_id' => $lockedUser->id,
                    'amount' => $points,
                    'direction' => 'credit',
                    'affects_tier' => true,
                    'tier_points_amount' => $points,
                    'type' => 'treatment',
                    'source' => 'Booking',
                    'description' => "Poin reward dari treatment {$lockedBooking->treatment?->name} ({$lockedBooking->booking_code})",
                    'created_by' => $actor,
                    'idempotency_key' => $effectiveKey,
                    'policy_snapshot' => $policySnapshot,
                    'reference_id' => $lockedBooking->booking_code,
                ]);
            }

            // 3. Extend points expiry (Qualifying Activity)
            $activityDate = $lockedBooking->paid_at ?: Carbon::now();
            $expiryMonths = Setting::getPointsExpiryMonths();
            $lockedUser->last_qualifying_activity_at = $activityDate;
            $lockedUser->points_expire_at = Carbon::parse($activityDate)->addMonthsNoOverflow($expiryMonths);
            $lockedUser->save();

            // 4. Upgrade tier if eligible based on lifetime_points
            $upgradedTier = $lockedUser->checkAndUpgradeTier();

            // 5. Evaluate conditional Referral Reward for referrer
            $this->processReferralReward($lockedUser, $lockedBooking);

            return [
                'awarded' => $points > 0,
                'points' => $points,
                'upgraded_tier' => $upgradedTier,
            ];
        });
    }

    /**
     * Process referral reward for referrer when referee completes a paid treatment.
     * Supports both one-time (first visit) and recurring (all subsequent qualifying visits).
     * Referral bonus ONLY adds available_points to referrer, NOT lifetime_points.
     */
    public function processReferralReward(User $referee, Booking $booking): ?PointTransaction
    {
        if (! $referee->referred_by_id) {
            return null;
        }

        // Self-referral prevention
        if ((int) $referee->referred_by_id === (int) $referee->id) {
            $referee->update(['referral_status' => 'ineligible']);

            return null;
        }

        return DB::transaction(function () use ($referee, $booking): ?PointTransaction {
            /** @var User $lockedReferee */
            $lockedReferee = User::whereKey($referee->id)->lockForUpdate()->firstOrFail();

            if (! Setting::isReferralEnabled()) {
                return null;
            }

            if ($lockedReferee->referral_status === 'ineligible') {
                return null;
            }

            $isRecurring = Setting::isReferralRecurring();
            $isFirstReward = ($lockedReferee->referral_status !== 'completed');

            // If one-time mode and already completed, do nothing
            if (! $isRecurring && ! $isFirstReward) {
                return null;
            }

            /** @var User|null $referrer */
            $referrer = User::whereKey($lockedReferee->referred_by_id)->lockForUpdate()->first();
            if (! $referrer) {
                $lockedReferee->update(['referral_status' => 'ineligible']);

                return null;
            }

            $netSpend = max(0.0, (float) $booking->price);
            $minSpend = max(0, (int) Setting::get('referral_min_spend', 100000));

            // FIRST REWARD EVALUATION
            if ($isFirstReward) {
                $idempotencyKey = "referral_referee_{$lockedReferee->id}";
                if (PointTransaction::where('idempotency_key', $idempotencyKey)->exists()) {
                    return null;
                }

                // If first visit is below min spend:
                // - In one-time mode, mark ineligible permanently
                // - In recurring mode, just return null for this visit so they can qualify on future visits
                if ($netSpend < $minSpend) {
                    if (! $isRecurring) {
                        $lockedReferee->update(['referral_status' => 'ineligible']);
                    }

                    return null;
                }

                // Calculate first reward points
                $method = (string) Setting::get('referral_reward_method', 'fixed');
                $points = 0;

                if ($method === 'spend') {
                    $threshold = max(1, (int) Setting::get('referral_spend_threshold', 10000));
                    $ptsPerThreshold = max(0, (int) Setting::get('referral_points_per_threshold', 1));
                    $points = (int) (floor($netSpend / $threshold) * $ptsPerThreshold);
                } else {
                    $points = Setting::getReferralRewardPoints();
                }

                // Apply optional max cap if configured
                $maxPointsRaw = Setting::get('referral_max_points');
                if ($maxPointsRaw !== null && $maxPointsRaw !== '' && is_numeric($maxPointsRaw)) {
                    $maxCap = (int) $maxPointsRaw;
                    if ($maxCap > 0 && $points > $maxCap) {
                        $points = $maxCap;
                    }
                }

                if ($points <= 0) {
                    $lockedReferee->update(['referral_status' => 'completed', 'referral_reward_awarded_at' => now()]);

                    return null;
                }

                $policySnapshot = [
                    'method' => $method,
                    'is_recurring' => false,
                    'referee_id' => $lockedReferee->id,
                    'referee_name' => $lockedReferee->name,
                    'first_booking_code' => $booking->booking_code,
                    'net_spend' => $netSpend,
                    'min_spend' => $minSpend,
                    'reward_points' => $points,
                    'awarded_at' => now()->toIso8601String(),
                ];

                $referrer->increment('available_points', $points);

                $lockedReferee->update([
                    'referral_status' => 'completed',
                    'referral_reward_awarded_at' => now(),
                ]);

                $tx = PointTransaction::create([
                    'user_id' => $referrer->id,
                    'amount' => $points,
                    'direction' => 'credit',
                    'affects_tier' => false,
                    'tier_points_amount' => 0,
                    'type' => 'referral',
                    'source' => 'Referral',
                    'description' => "Bonus referral: {$lockedReferee->name} ({$lockedReferee->member_id}) telah menyelesaikan treatment pertamanya ({$booking->booking_code})",
                    'created_by' => 'System Auto',
                    'idempotency_key' => $idempotencyKey,
                    'policy_snapshot' => $policySnapshot,
                    'reference_id' => $booking->booking_code,
                ]);

                Notification::create([
                    'user_id' => $referrer->id,
                    'title' => 'Bonus Referral Diterima! 🎁',
                    'message' => "Teman yang Anda undang ({$lockedReferee->name}) telah menyelesaikan treatment pertamanya! Anda mendapatkan reward +{$points} poin loyalitas.",
                    'icon' => 'gift',
                    'type' => 'referral_reward',
                ]);

                // Award referee if timing is 'first_treatment'
                if (Setting::isReferralRefereeEnabled() && Setting::getReferralRefereeTiming() === 'first_treatment') {
                    $refereePoints = Setting::getReferralRefereePoints();
                    $refereeIdempotencyKey = "referral_referee_bonus_{$lockedReferee->id}";

                    if ($refereePoints > 0 && ! PointTransaction::where('idempotency_key', $refereeIdempotencyKey)->exists()) {
                        $lockedReferee->increment('available_points', $refereePoints);

                        PointTransaction::create([
                            'user_id' => $lockedReferee->id,
                            'amount' => $refereePoints,
                            'direction' => 'credit',
                            'affects_tier' => false,
                            'tier_points_amount' => 0,
                            'type' => 'referral',
                            'source' => 'Referral',
                            'description' => "Bonus referral kunjungan pertama (+{$refereePoints} Poin) atas undangan {$referrer->name} ({$referrer->member_id})",
                            'created_by' => 'System Auto',
                            'idempotency_key' => $refereeIdempotencyKey,
                            'policy_snapshot' => [
                                'type' => 'referral_referee_bonus',
                                'referee_id' => $lockedReferee->id,
                                'referrer_id' => $referrer->id,
                                'reward_points' => $refereePoints,
                                'timing' => 'first_treatment',
                                'first_booking_code' => $booking->booking_code,
                                'awarded_at' => now()->toIso8601String(),
                            ],
                            'reference_id' => $booking->booking_code,
                        ]);

                        Notification::create([
                            'user_id' => $lockedReferee->id,
                            'title' => 'Bonus Referral Treatment Pertama! 🎁',
                            'message' => "Selamat! Anda mendapatkan bonus referral +{$refereePoints} poin atas penyelesaian treatment pertama Anda.",
                            'icon' => 'gift',
                            'type' => 'referral_reward',
                        ]);
                    }
                }

                return $tx;
            }

            // SUBSEQUENT RECURRING REWARD EVALUATION
            if ($isRecurring && ! $isFirstReward) {
                // Check repeat limit count (0 = unlimited recurring rewards)
                $limitCount = (int) Setting::get('referral_recurring_limit_count', 0);
                if ($limitCount > 0) {
                    $previousRecurringCount = PointTransaction::where('type', 'referral')
                        ->where('user_id', $referrer->id)
                        ->where('idempotency_key', 'like', "referral_recurring_{$lockedReferee->id}_booking_%")
                        ->count();

                    if ($previousRecurringCount >= $limitCount) {
                        return null;
                    }
                }

                $idempotencyKey = "referral_recurring_{$lockedReferee->id}_booking_{$booking->id}";
                if (PointTransaction::where('idempotency_key', $idempotencyKey)->exists()) {
                    return null;
                }

                if ($netSpend < $minSpend) {
                    return null;
                }

                // Calculate recurring reward points
                $recMethod = Setting::getReferralRecurringRewardMethod();
                $points = 0;

                if ($recMethod === 'same_as_first') {
                    $method = (string) Setting::get('referral_reward_method', 'fixed');
                    if ($method === 'spend') {
                        $threshold = max(1, (int) Setting::get('referral_spend_threshold', 10000));
                        $ptsPerThreshold = max(0, (int) Setting::get('referral_points_per_threshold', 1));
                        $points = (int) (floor($netSpend / $threshold) * $ptsPerThreshold);
                    } else {
                        $points = Setting::getReferralRewardPoints();
                    }
                } elseif ($recMethod === 'spend') {
                    $threshold = max(1, (int) Setting::get('referral_recurring_spend_threshold', 50000));
                    $ptsPerThreshold = max(0, (int) Setting::get('referral_recurring_points_per_threshold', 1));
                    $points = (int) (floor($netSpend / $threshold) * $ptsPerThreshold);
                } else {
                    $points = max(0, (int) Setting::get('referral_recurring_fixed_points', 25));
                }

                // Apply max cap (recurring cap first, then global referral_max_points)
                $maxPointsRaw = Setting::get('referral_recurring_max_points');
                if ($maxPointsRaw === null || $maxPointsRaw === '') {
                    $maxPointsRaw = Setting::get('referral_max_points');
                }
                if ($maxPointsRaw !== null && $maxPointsRaw !== '' && is_numeric($maxPointsRaw)) {
                    $maxCap = (int) $maxPointsRaw;
                    if ($maxCap > 0 && $points > $maxCap) {
                        $points = $maxCap;
                    }
                }

                if ($points <= 0) {
                    return null;
                }

                $policySnapshot = [
                    'is_recurring' => true,
                    'method' => $recMethod,
                    'referee_id' => $lockedReferee->id,
                    'referee_name' => $lockedReferee->name,
                    'booking_code' => $booking->booking_code,
                    'net_spend' => $netSpend,
                    'min_spend' => $minSpend,
                    'reward_points' => $points,
                    'awarded_at' => now()->toIso8601String(),
                ];

                $referrer->increment('available_points', $points);

                $tx = PointTransaction::create([
                    'user_id' => $referrer->id,
                    'amount' => $points,
                    'direction' => 'credit',
                    'affects_tier' => false,
                    'tier_points_amount' => 0,
                    'type' => 'referral',
                    'source' => 'Referral',
                    'description' => "Bonus referral loyalty: {$lockedReferee->name} ({$lockedReferee->member_id}) telah menyelesaikan treatment ({$booking->booking_code})",
                    'created_by' => 'System Auto',
                    'idempotency_key' => $idempotencyKey,
                    'policy_snapshot' => $policySnapshot,
                    'reference_id' => $booking->booking_code,
                ]);

                Notification::create([
                    'user_id' => $referrer->id,
                    'title' => 'Bonus Referral Loyalitas! 🎁',
                    'message' => "Teman yang Anda undang ({$lockedReferee->name}) kembali menyelesaikan treatment ({$booking->booking_code})! Anda mendapatkan reward loyalty +{$points} poin.",
                    'icon' => 'gift',
                    'type' => 'referral_reward',
                ]);

                return $tx;
            }

            return null;
        });
    }

    /**
     * Award birthday gift reward points to a member.
     * Evaluated with Asia/Jakarta timezone, handles Feb 29 on non-leap years.
     * Only adds available_points, never lifetime_points.
     *
     * @return array{awarded: bool, reason: string, points: int}
     */
    public function awardBirthdayReward(User $user, Carbon $forDate, bool $isDryRun = false): array
    {
        if (! Setting::isBirthdayRewardEnabled()) {
            return ['awarded' => false, 'reason' => 'Program hadiah ulang tahun sedang nonaktif.', 'points' => 0];
        }

        if (! $user->birthdate) {
            return ['awarded' => false, 'reason' => 'Tanggal lahir member belum terisi.', 'points' => 0];
        }

        $tz = 'Asia/Jakarta';
        $evalDate = $forDate->copy()->setTimezone($tz);
        $userBirthdate = Carbon::parse($user->birthdate)->setTimezone($tz);

        // Check if date matches birthday (with leap year Feb 29 handled on Feb 28 for non-leap years)
        $isBirthdayToday = false;
        if ($userBirthdate->month === $evalDate->month && $userBirthdate->day === $evalDate->day) {
            $isBirthdayToday = true;
        } elseif ($userBirthdate->month === 2 && $userBirthdate->day === 29 && ! $evalDate->isLeapYear() && $evalDate->month === 2 && $evalDate->day === 28) {
            $isBirthdayToday = true;
        }

        if (! $isBirthdayToday) {
            return ['awarded' => false, 'reason' => 'Bukan hari ulang tahun member.', 'points' => 0];
        }

        // Check optional requirement: member must have completed at least 1 paid treatment
        $requiresPaidTreatment = filter_var(Setting::get('birthday_requires_paid_treatment', true), FILTER_VALIDATE_BOOLEAN);
        if ($requiresPaidTreatment) {
            $hasPaidTreatment = ($user->lifetime_points > 0) || Booking::where('user_id', $user->id)
                ->where('status', 'completed')
                ->where('payment_status', 'paid')
                ->where('price', '>', 0)
                ->exists();

            if (! $hasPaidTreatment) {
                return ['awarded' => false, 'reason' => 'Member belum pernah menyelesaikan treatment berbayar.', 'points' => 0];
            }
        }

        $idempotencyKey = "birthday_reward_{$user->id}_{$evalDate->year}";

        // Check if already awarded in this calendar year
        $alreadyAwarded = PointTransaction::where('idempotency_key', $idempotencyKey)
            ->orWhere(function ($q) use ($user, $evalDate) {
                $q->where('user_id', $user->id)
                    ->whereIn('type', ['birthday_gift', 'birthday_bonus'])
                    ->whereYear('created_at', $evalDate->year);
            })
            ->exists();

        if ($alreadyAwarded) {
            return ['awarded' => false, 'reason' => "Hadiah ulang tahun tahun {$evalDate->year} sudah pernah diterima.", 'points' => 0];
        }

        $points = Setting::getBirthdayRewardPoints();
        if ($points <= 0) {
            return ['awarded' => false, 'reason' => 'Nominal hadiah ulang tahun diset 0.', 'points' => 0];
        }

        if ($isDryRun) {
            return ['awarded' => true, 'reason' => "Simulasi: Member berhak menerima +{$points} poin ulang tahun.", 'points' => $points];
        }

        return DB::transaction(function () use ($user, $points, $evalDate, $idempotencyKey): array {
            /** @var User $lockedUser */
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if (PointTransaction::where('idempotency_key', $idempotencyKey)->exists()) {
                return ['awarded' => false, 'reason' => 'Hadiah sudah tercatat dalam proses konkuren.', 'points' => 0];
            }

            // 1. Credit available_points ONLY (lifetime_points untouched)
            $lockedUser->increment('available_points', $points);

            $policySnapshot = [
                'type' => 'birthday_reward',
                'year' => $evalDate->year,
                'points' => $points,
                'awarded_at' => $evalDate->toIso8601String(),
            ];

            // 2. Record transaction
            PointTransaction::create([
                'user_id' => $lockedUser->id,
                'amount' => $points,
                'direction' => 'credit',
                'affects_tier' => false,
                'tier_points_amount' => 0,
                'type' => 'birthday_bonus',
                'source' => 'Birthday Scheduler',
                'description' => "Hadiah Spesial Ulang Tahun dari D'AEsthetic Clinic (+{$points} Poin)",
                'created_by' => 'Sistem Otomatisasi',
                'idempotency_key' => $idempotencyKey,
                'policy_snapshot' => $policySnapshot,
                'reference_id' => "BDAY-{$evalDate->year}-{$lockedUser->id}",
            ]);

            // 3. Send Notification
            Notification::create([
                'user_id' => $lockedUser->id,
                'title' => 'Selamat Ulang Tahun! 🎂✨',
                'message' => "Selamat ulang tahun dari seluruh keluarga besar D'AEsthetic Clinic! Kami telah menambahkan hadiah istimewa +{$points} poin loyalitas ke akun Anda. Semoga senantiasa sehat, bahagia, dan bersinar!",
                'icon' => 'gift',
                'type' => 'birthday',
            ]);

            return ['awarded' => true, 'reason' => "Hadiah +{$points} poin berhasil diberikan.", 'points' => $points];
        });
    }

    /**
     * Extend points expiry on paid product purchase (Qualifying Activity).
     */
    public function extendExpiryOnProductPurchase(User $user, ?Carbon $activityDate = null): void
    {
        $date = $activityDate ?: Carbon::now();
        $expiryMonths = Setting::getPointsExpiryMonths();

        DB::transaction(function () use ($user, $date, $expiryMonths): void {
            /** @var User $lockedUser */
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            // Always extend points_expire_at on qualifying product purchase
            $lockedUser->last_qualifying_activity_at = $date;
            $lockedUser->points_expire_at = $date->copy()->addMonthsNoOverflow($expiryMonths);
            $lockedUser->save();
        });
    }

    /**
     * Check and expire available points if the inactivity threshold has passed.
     * Lifetime points and tier are preserved.
     */
    public function expirePointsForUser(User $user, ?Carbon $now = null): ?PointTransaction
    {
        $currentTime = $now ?: Carbon::now();

        return DB::transaction(function () use ($user, $currentTime): ?PointTransaction {
            /** @var User $lockedUser */
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->available_points <= 0) {
                return null;
            }

            if (! $lockedUser->points_expire_at || Carbon::parse($lockedUser->points_expire_at)->gt($currentTime)) {
                return null;
            }

            $pointsToDeduct = (int) $lockedUser->available_points;
            $lockedUser->update(['available_points' => 0]);

            $idempotencyKey = "expiry_user_{$lockedUser->id}_{$currentTime->format('Y_m_d')}";

            $tx = PointTransaction::create([
                'user_id' => $lockedUser->id,
                'amount' => -$pointsToDeduct,
                'direction' => 'debit',
                'affects_tier' => false,
                'tier_points_amount' => 0,
                'type' => 'expiry',
                'source' => 'Points Expiry Policy',
                'description' => "Saldo poin telah kedaluwarsa karena tidak ada aktivitas transaksi berbayar dalam masa aktif ({$pointsToDeduct} Poin). Akumulasi poin tier tetap aman.",
                'created_by' => 'System Auto',
                'idempotency_key' => $idempotencyKey,
                'policy_snapshot' => [
                    'expired_at' => $currentTime->toIso8601String(),
                    'deducted_points' => $pointsToDeduct,
                    'lifetime_points_preserved' => $lockedUser->lifetime_points,
                ],
                'reference_id' => "EXP-{$lockedUser->id}-{$currentTime->format('Ymd')}",
            ]);

            Notification::create([
                'user_id' => $lockedUser->id,
                'title' => 'Pemberitahuan Kedaluwarsa Poin 📅',
                'message' => "Saldo poin Anda sebesar {$pointsToDeduct} poin telah kedaluwarsa sesuai kebijakan masa aktif. Perlu diketahui bahwa status tier membership Anda tetap aman.",
                'icon' => 'clock',
                'type' => 'point_expiry',
            ]);

            return $tx;
        });
    }

    /**
     * Preview tier impact when proposed thresholds are entered.
     *
     * @return array{
     *     current_silver: int,
     *     current_gold: int,
     *     new_silver: int,
     *     new_gold: int,
     *     potential_upgrades: int,
     *     below_new_threshold_existing: int,
     *     tier_counts: array<string, int>
     * }
     */
    public function previewTierImpact(int $newSilver, int $newGold): array
    {
        $silverTier = MembershipTier::where('name', 'Silver')->first();
        $goldTier = MembershipTier::where('name', 'Gold')->first();

        $currentSilver = (int) ($silverTier?->min_lifetime_points ?? 1000);
        $currentGold = (int) ($goldTier?->min_lifetime_points ?? 3000);

        $potentialSilverUpgrades = User::where('role', 'customer')
            ->where('lifetime_points', '>=', $newSilver)
            ->where(function ($query): void {
                $query->whereNull('membership_tier_id')
                    ->orWhereHas('membershipTier', fn ($tierQuery) => $tierQuery->where('name', 'Bronze'));
            })
            ->count();

        $potentialGoldUpgrades = $silverTier
            ? User::where('role', 'customer')
                ->whereHas('membershipTier', fn ($query) => $query->whereKey($silverTier->id))
                ->where('lifetime_points', '>=', $newGold)
                ->count()
            : 0;
        $potentialUpgrades = $potentialSilverUpgrades + $potentialGoldUpgrades;

        // Existing members who currently hold Silver or Gold but whose lifetime_points < new higher threshold
        $belowNewThresholdExisting = 0;
        if ($newSilver > $currentSilver) {
            $belowNewThresholdExisting += User::where('role', 'customer')
                ->where('membership_tier_id', $silverTier?->id)
                ->where('lifetime_points', '<', $newSilver)
                ->count();
        }
        if ($newGold > $currentGold) {
            $belowNewThresholdExisting += User::where('role', 'customer')
                ->where('membership_tier_id', $goldTier?->id)
                ->where('lifetime_points', '<', $newGold)
                ->count();
        }

        $tierCounts = [
            'Bronze' => User::where('role', 'customer')->where(fn ($q) => $q->whereNull('membership_tier_id')->orWhereHas('membershipTier', fn ($t) => $t->where('name', 'Bronze')))->count(),
            'Silver' => User::where('role', 'customer')->whereHas('membershipTier', fn ($t) => $t->where('name', 'Silver'))->count(),
            'Gold' => User::where('role', 'customer')->whereHas('membershipTier', fn ($t) => $t->where('name', 'Gold'))->count(),
        ];

        return [
            'current_silver' => $currentSilver,
            'current_gold' => $currentGold,
            'new_silver' => $newSilver,
            'new_gold' => $newGold,
            'potential_upgrades' => $potentialUpgrades,
            'below_new_threshold_existing' => $belowNewThresholdExisting,
            'tier_counts' => $tierCounts,
        ];
    }

    /**
     * Update tier thresholds safely without automatic downgrading.
     */
    public function updateTierThresholds(int $newSilver, int $newGold, bool $applyUpgrades = true): array
    {
        if ($newSilver <= 0) {
            throw new InvalidArgumentException('Ambang batas tier Silver harus lebih besar dari 0 poin.');
        }

        if ($newGold <= $newSilver) {
            throw new InvalidArgumentException('Ambang batas tier Gold harus lebih tinggi dari tier Silver.');
        }

        return DB::transaction(function () use ($newSilver, $newGold, $applyUpgrades): array {
            $silverTier = MembershipTier::updateOrCreate(['name' => 'Silver'], [
                'min_lifetime_points' => $newSilver,
                'badge_color' => 'slate',
                'discount_percentage' => 5.0,
            ]);

            $goldTier = MembershipTier::updateOrCreate(['name' => 'Gold'], [
                'min_lifetime_points' => $newGold,
                'badge_color' => 'amber',
                'discount_percentage' => 10.0,
            ]);

            // Save in Setting table as well for instant access
            Setting::updateOrCreate(['key' => 'min_silver_points'], ['value' => (string) $newSilver, 'group' => 'loyalty']);
            Setting::updateOrCreate(['key' => 'min_gold_points'], ['value' => (string) $newGold, 'group' => 'loyalty']);

            $upgradedCount = 0;
            if ($applyUpgrades) {
                // Safely upgrade members whose lifetime points meet or exceed the new threshold
                $customers = User::where('role', 'customer')->cursor();
                foreach ($customers as $customer) {
                    $upgraded = $customer->checkAndUpgradeTier();
                    if ($upgraded) {
                        $upgradedCount++;
                    }
                }
            }

            return [
                'success' => true,
                'silver_points' => $newSilver,
                'gold_points' => $newGold,
                'upgraded_count' => $upgradedCount,
            ];
        });
    }

    /**
     * Check if a member can redeem a reward.
     * Enforces the requirement that member must have completed at least one paid treatment.
     *
     * @return array{can_redeem: bool, reason: ?string}
     */
    /**
     * Atomically redeem customer loyalty points as direct cash discount for a booking.
     *
     * @return array{success: bool, points_used: int, discount_amount: float, net_amount: float, message: string}
     */
    public function redeemPointsForBooking(Booking $booking, int $requestedPoints, ?User $actor = null): array
    {
        if ($requestedPoints <= 0 || ! $booking->user_id) {
            return [
                'success' => true,
                'points_used' => 0,
                'discount_amount' => 0.0,
                'net_amount' => (float) ($booking->gross_price ?: $booking->price),
                'message' => 'Tidak ada poin yang digunakan.',
            ];
        }

        return DB::transaction(function () use ($booking, $requestedPoints, $actor): array {
            /** @var User $customer */
            $customer = User::whereKey($booking->user_id)->lockForUpdate()->firstOrFail();

            /** @var Booking $lockedBooking */
            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            // Validate customer has sufficient points
            if ($customer->available_points < $requestedPoints) {
                throw new InvalidArgumentException("Saldo poin member ({$customer->available_points}) tidak mencukupi untuk penukaran {$requestedPoints} poin.");
            }

            // Idempotency: if points are currently actively debited (not yet refunded) for this booking
            if ($this->getNetActiveRedeemedPointsForBooking($lockedBooking, $customer->id) > 0) {
                return [
                    'success' => true,
                    'points_used' => (int) $lockedBooking->points_used,
                    'discount_amount' => (float) $lockedBooking->point_discount_amount,
                    'net_amount' => (float) $lockedBooking->price,
                    'message' => 'Poin untuk booking ini sudah dipotong sebelumnya.',
                ];
            }

            if (in_array(strtolower((string) $lockedBooking->status), ['cancelled', 'rejected'], true)) {
                return [
                    'success' => false,
                    'points_used' => $lockedBooking->points_used,
                    'discount_amount' => (float) $lockedBooking->point_discount_amount,
                    'net_amount' => (float) $lockedBooking->price,
                    'message' => 'Booking ini telah dibatalkan/ditolak.',
                ];
            }

            $grossPrice = (float) ($lockedBooking->gross_price ?: $lockedBooking->price);
            $calculation = Setting::calculatePointDiscount($requestedPoints, $grossPrice, $customer->available_points);

            $pointsToDeduct = $calculation['points_used'];
            if ($pointsToDeduct <= 0) {
                return [
                    'success' => false,
                    'points_used' => 0,
                    'discount_amount' => 0.0,
                    'net_amount' => $grossPrice,
                    'message' => 'Poin tidak mencukupi atau berada di bawah batas minimum pemakaian.',
                ];
            }

            // Deduct available_points only (lifetime_points untouched)
            $customer->decrement('available_points', $pointsToDeduct);

            $discountAmount = $calculation['discount_amount'];
            $netAmount = $calculation['net_amount'];
            $rate = $calculation['rate'];

            // Record debit transaction in ledger
            PointTransaction::create([
                'user_id' => $customer->id,
                'amount' => -$pointsToDeduct,
                'direction' => 'debit',
                'affects_tier' => false,
                'tier_points_amount' => 0,
                'type' => 'checkout_redemption',
                'source' => 'Booking',
                'description' => "Potongan pembayaran booking {$lockedBooking->booking_code} (-{$pointsToDeduct} Poin = Rp ".number_format($discountAmount, 0, ',', '.').')',
                'created_by' => $actor?->name ?? 'Admin Kasir',
                'reference_id' => $lockedBooking->booking_code,
                'policy_snapshot' => [
                    'booking_code' => $lockedBooking->booking_code,
                    'gross_price' => $grossPrice,
                    'points_used' => $pointsToDeduct,
                    'point_exchange_rate' => $rate,
                    'discount_amount' => $discountAmount,
                    'net_amount' => $netAmount,
                ],
            ]);

            // Update booking
            $lockedBooking->update([
                'gross_price' => $grossPrice,
                'points_used' => $pointsToDeduct,
                'point_discount_amount' => $discountAmount,
                'point_rate_snapshot' => $rate,
                'price' => $netAmount,
            ]);

            return [
                'success' => true,
                'points_used' => $pointsToDeduct,
                'discount_amount' => $discountAmount,
                'net_amount' => $netAmount,
                'message' => "Berhasil memotong {$pointsToDeduct} poin (senilai Rp ".number_format($discountAmount, 0, ',', '.').').',
            ];
        });
    }

    /**
     * Refund booking points back to customer if cancelled or refunded.
     */
    public function refundBookingPoints(Booking $booking, ?string $reason = null, ?User $actor = null): ?PointTransaction
    {
        if ($booking->points_used <= 0 || ! $booking->user_id) {
            return null;
        }

        return DB::transaction(function () use ($booking, $reason, $actor): ?PointTransaction {
            /** @var User $customer */
            $customer = User::whereKey($booking->user_id)->lockForUpdate()->firstOrFail();

            /** @var Booking $lockedBooking */
            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            $netDebited = $this->getNetActiveRedeemedPointsForBooking($lockedBooking, $customer->id);

            if ($netDebited <= 0) {
                // Points were never debited (e.g. cancelled before payment) or already refunded via Order refund.
                $lockedBooking->update([
                    'points_used' => 0,
                    'point_discount_amount' => 0,
                    'price' => $lockedBooking->gross_price ?: $lockedBooking->price,
                ]);

                return null;
            }

            $pointsToRefund = $lockedBooking->points_used > 0
                ? min((int) $lockedBooking->points_used, $netDebited)
                : $netDebited;

            if ($pointsToRefund <= 0) {
                return null;
            }

            // Refund available_points
            $customer->increment('available_points', $pointsToRefund);

            $refundTx = PointTransaction::create([
                'user_id' => $customer->id,
                'amount' => $pointsToRefund,
                'direction' => 'credit',
                'affects_tier' => false,
                'tier_points_amount' => 0,
                'type' => 'checkout_refund',
                'source' => 'Booking',
                'description' => "Pengembalian {$pointsToRefund} poin booking {$lockedBooking->booking_code}".($reason ? " ({$reason})" : ''),
                'created_by' => $actor?->name ?? 'System Auto',
                'reference_id' => $lockedBooking->booking_code,
                'policy_snapshot' => [
                    'booking_code' => $lockedBooking->booking_code,
                    'points_refunded' => $pointsToRefund,
                    'reason' => $reason,
                ],
            ]);

            // Reset booking point fields while keeping gross price
            $lockedBooking->update([
                'points_used' => 0,
                'point_discount_amount' => 0,
                'price' => $lockedBooking->gross_price ?: $lockedBooking->price,
            ]);

            return $refundTx;
        });
    }

    /**
     * Compute active (un-reversed) treatment points credited for a booking across booking and linked orders.
     */
    public function getNetActiveAwardedPointsForBooking(Booking $booking, int $userId): int
    {
        $linkedOrderCodes = Order::where('booking_id', $booking->id)
            ->pluck('order_code')
            ->filter()
            ->values()
            ->all();

        $totalCredited = (int) PointTransaction::where('user_id', $userId)
            ->where('direction', 'credit')
            ->where('type', 'treatment')
            ->where(function ($query) use ($booking, $linkedOrderCodes): void {
                $query->where('idempotency_key', "treatment_booking_{$booking->id}")
                    ->orWhere('idempotency_key', 'like', "treatment_booking_{$booking->id}_r%")
                    ->orWhere(function ($q) use ($booking): void {
                        $q->where('source', 'Booking')
                            ->where(function ($inner) use ($booking): void {
                                $inner->where('reference_id', $booking->booking_code)
                                    ->orWhere('description', 'like', "%{$booking->booking_code}%");
                            });
                    });

                if ($linkedOrderCodes !== []) {
                    $query->orWhere(function ($q) use ($linkedOrderCodes): void {
                        $q->where('source', 'Order')
                            ->whereIn('reference_id', $linkedOrderCodes);
                    });
                }
            })
            ->get()
            ->sum(fn (PointTransaction $tx): int => abs((int) $tx->amount));

        $reversalRefs = array_values(array_unique(array_filter(array_merge(
            [$booking->booking_code, "REVERSAL-{$booking->booking_code}"],
            array_map(fn (string $code): string => "REVERSAL-{$code}", $linkedOrderCodes)
        ))));

        $totalReversed = (int) PointTransaction::where('user_id', $userId)
            ->where('direction', 'debit')
            ->where('type', 'points_reversal')
            ->where(function ($query) use ($booking, $reversalRefs): void {
                $query->where('idempotency_key', 'like', "treatment_reversal_{$booking->id}%")
                    ->orWhereIn('reference_id', $reversalRefs);
            })
            ->get()
            ->sum(fn (PointTransaction $tx): int => abs((int) $tx->amount));

        return max(0, $totalCredited - $totalReversed);
    }

    /**
     * Compute active (un-refunded) checkout redemption points debited for a booking or its orders.
     */
    public function getNetActiveRedeemedPointsForBooking(Booking $booking, int $userId): int
    {
        $linkedOrderCodes = Order::where('booking_id', $booking->id)
            ->pluck('order_code')
            ->filter()
            ->values()
            ->all();

        $debitRefs = array_values(array_unique(array_filter(array_merge(
            [$booking->booking_code],
            $linkedOrderCodes
        ))));

        $totalDebited = (int) PointTransaction::where('user_id', $userId)
            ->where('type', 'checkout_redemption')
            ->whereIn('reference_id', $debitRefs)
            ->get()
            ->sum(fn (PointTransaction $tx): int => abs((int) $tx->amount));

        $refundRefs = array_values(array_unique(array_filter(array_merge(
            [$booking->booking_code, "REFUND-{$booking->booking_code}"],
            array_map(fn (string $code): string => "REFUND-{$code}", $linkedOrderCodes)
        ))));

        $totalRefunded = (int) PointTransaction::where('user_id', $userId)
            ->whereIn('type', ['checkout_refund', 'order_refund'])
            ->whereIn('reference_id', $refundRefs)
            ->get()
            ->sum(fn (PointTransaction $tx): int => abs((int) $tx->amount));

        return max(0, $totalDebited - $totalRefunded);
    }

    /**
     * Initialize rolling tier periods for existing Silver/Gold members when retention is enabled.
     */
    public function initializeMissingTierPeriods(): int
    {
        if (! Setting::isTierRetentionEnabled()) {
            return 0;
        }

        $months = Setting::getTierRetentionMonths();
        $now = Carbon::now();
        $updated = 0;

        $members = User::where('role', 'customer')
            ->whereNull('tier_expires_at')
            ->whereHas('membershipTier', fn ($q) => $q->where('min_lifetime_points', '>', 0))
            ->get();

        foreach ($members as $member) {
            $member->update([
                'tier_period_started_at' => $member->tier_period_started_at ?? $now,
                'tier_expires_at' => $now->copy()->addMonthsNoOverflow($months),
            ]);
            $updated++;
        }

        return $updated;
    }

    /**
     * Sum net qualifying spend across paid POS orders, standalone paid bookings, and legacy product transactions.
     */
    public function calculateTierPeriodSpend(User $user, ?Carbon $periodStart = null, ?Carbon $periodEnd = null): float
    {
        $start = ($periodStart ?? $user->tier_period_started_at ?? Carbon::now()->subMonthsNoOverflow(Setting::getTierRetentionMonths()))->copy();
        $end = ($periodEnd ?? Carbon::now())->copy();

        $applyPaidWindow = function ($query) use ($start, $end): void {
            $query->where(function ($q) use ($start, $end): void {
                $q->whereBetween('paid_at', [$start, $end])
                    ->orWhere(function ($inner) use ($start, $end): void {
                        $inner->whereNull('paid_at')
                            ->whereBetween('created_at', [$start, $end]);
                    });
            });
        };

        $orderQuery = Order::where('user_id', $user->id)
            ->whereRaw('LOWER(payment_status) = ?', ['paid']);
        $applyPaidWindow($orderQuery);
        $orderSpend = (float) $orderQuery->sum('total_amount');

        $bookingQuery = Booking::where('user_id', $user->id)
            ->where('payment_status', 'paid')
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->whereDoesntHave('orders', fn ($q) => $q->whereRaw('LOWER(payment_status) = ?', ['paid']));
        $applyPaidWindow($bookingQuery);
        $bookingSpend = (float) $bookingQuery->sum('price');

        $legacyProductQuery = ProductTransaction::where('user_id', $user->id)
            ->where('payment_status', 'paid');
        $applyPaidWindow($legacyProductQuery);
        $legacyProductSpend = (float) $legacyProductQuery->sum('total_price');

        return $orderSpend + $bookingSpend + $legacyProductSpend;
    }

    /**
     * Build a structured summary of a customer's current tier retention status and spend progress.
     *
     * @return array<string, mixed>
     */
    public function getTierRetentionSummary(User $user): array
    {
        $enabled = Setting::isTierRetentionEnabled();
        $tierName = (string) ($user->tier_name ?? 'Bronze');
        $minSpend = Setting::getTierRetentionMinSpend($tierName);
        $months = Setting::getTierRetentionMonths();
        $reminderDays = Setting::getTierRetentionReminderDays();
        $downgradeMode = Setting::getTierRetentionDowngradeMode();
        $applicable = $enabled && $minSpend > 0;

        if (! $applicable) {
            return [
                'enabled' => $enabled,
                'applicable' => false,
                'tier_name' => $tierName,
                'period_start' => $user->tier_period_started_at,
                'expires_at' => $user->tier_expires_at,
                'expires_formatted' => $user->tier_expires_at?->translatedFormat('d M Y'),
                'days_remaining' => null,
                'time_remaining_label' => null,
                'min_spend' => $minSpend,
                'silver_min_spend' => Setting::getTierRetentionMinSpend('Silver'),
                'silver_milestone' => null,
                'current_spend' => 0.0,
                'remaining_spend' => (float) $minSpend,
                'percentage' => 0,
                'is_qualified' => false,
                'is_expiring_soon' => false,
                'duration_months' => $months,
                'downgrade_mode' => $downgradeMode,
            ];
        }

        $now = Carbon::now();
        $periodStart = ($user->tier_period_started_at ?? $now)->copy();
        $expiresAt = ($user->tier_expires_at ?? $periodStart->copy()->addMonthsNoOverflow($months))->copy();
        $currentSpend = $this->calculateTierPeriodSpend($user, $periodStart, $now);
        $remainingSpend = max(0.0, $minSpend - $currentSpend);
        $percentage = $minSpend > 0 ? (int) min(100, floor(($currentSpend / $minSpend) * 100)) : 100;
        $isQualified = $currentSpend >= $minSpend;
        $daysRemaining = (int) max(0, ceil($now->diffInDays($expiresAt, false)));
        $isExpiringSoon = ! $isQualified && $expiresAt->isFuture() && $daysRemaining <= $reminderDays;
        $timeRemainingLabel = match (true) {
            $daysRemaining >= 60 => ((int) round($daysRemaining / 30)).' bulan lagi',
            $daysRemaining > 0 => $daysRemaining.' hari lagi',
            default => 'Berakhir hari ini',
        };
        $silverMinSpend = Setting::getTierRetentionMinSpend('Silver');
        $silverMilestone = ($downgradeMode === 'strict' && strtolower($tierName) === 'gold' && $silverMinSpend > 0 && $silverMinSpend < $minSpend)
            ? [
                'min_spend' => $silverMinSpend,
                'percentage' => (int) round(($silverMinSpend / $minSpend) * 100),
                'reached' => $currentSpend >= $silverMinSpend,
                'remaining' => max(0.0, $silverMinSpend - $currentSpend),
            ]
            : null;

        return [
            'enabled' => true,
            'applicable' => true,
            'tier_name' => $tierName,
            'period_start' => $periodStart,
            'expires_at' => $expiresAt,
            'expires_formatted' => $expiresAt->translatedFormat('d M Y'),
            'days_remaining' => $daysRemaining,
            'time_remaining_label' => $timeRemainingLabel,
            'min_spend' => $minSpend,
            'silver_min_spend' => $silverMinSpend,
            'silver_milestone' => $silverMilestone,
            'current_spend' => $currentSpend,
            'remaining_spend' => $remainingSpend,
            'percentage' => $percentage,
            'is_qualified' => $isQualified,
            'is_expiring_soon' => $isExpiringSoon,
            'duration_months' => $months,
            'downgrade_mode' => $downgradeMode,
        ];
    }

    /**
     * Evaluate expired Silver/Gold tier periods and renew or downgrade according to active policy.
     *
     * @return array{enabled: bool, initialized: int, renewed: int, downgraded: int}
     */
    public function evaluateTierRetentions(bool $dryRun = false): array
    {
        if (! Setting::isTierRetentionEnabled()) {
            return ['enabled' => false, 'initialized' => 0, 'renewed' => 0, 'downgraded' => 0];
        }

        $initialized = $dryRun ? 0 : $this->initializeMissingTierPeriods();
        $months = Setting::getTierRetentionMonths();
        $mode = Setting::getTierRetentionDowngradeMode();
        $now = Carbon::now();

        $tiersAsc = MembershipTier::orderBy('min_lifetime_points', 'asc')->get()->values();
        $bronzeTier = $tiersAsc->first();
        $silverTier = $tiersAsc->firstWhere('name', 'Silver') ?? ($tiersAsc->get(1));

        $dueMembers = User::with('membershipTier')
            ->where('role', 'customer')
            ->whereNotNull('tier_expires_at')
            ->where('tier_expires_at', '<=', $now)
            ->whereHas('membershipTier', fn ($q) => $q->where('min_lifetime_points', '>', 0))
            ->get();

        $renewed = 0;
        $downgraded = 0;

        foreach ($dueMembers as $member) {
            $oldTier = $member->membershipTier;
            if (! $oldTier || (int) $oldTier->min_lifetime_points <= 0) {
                continue;
            }

            $oldExpiry = $member->tier_expires_at->copy();
            $periodStart = ($member->tier_period_started_at ?? $oldExpiry->copy()->subMonthsNoOverflow($months))->copy();
            $minSpend = Setting::getTierRetentionMinSpend($oldTier->name);
            $spend = $this->calculateTierPeriodSpend($member, $periodStart, $oldExpiry);

            if ($minSpend <= 0 || $spend >= $minSpend) {
                if ($dryRun) {
                    $renewed++;

                    continue;
                }

                DB::transaction(function () use ($member, $oldTier, $oldExpiry, $months, $spend, $minSpend, $now): void {
                    /** @var User $locked */
                    $locked = User::whereKey($member->id)->lockForUpdate()->firstOrFail();
                    if (! $locked->tier_expires_at || $locked->tier_expires_at->gt($now)) {
                        return;
                    }

                    $newExpiry = $now->copy()->addMonthsNoOverflow($months);
                    $locked->update([
                        'tier_period_started_at' => $now,
                        'tier_expires_at' => $newExpiry,
                    ]);

                    $sourceKey = "tier_retained:{$locked->id}:{$oldExpiry->format('Y-m-d')}";
                    if (! Notification::where('source_key', $sourceKey)->exists()) {
                        Notification::create([
                            'user_id' => $locked->id,
                            'title' => "Status {$oldTier->name} Member Diperpanjang",
                            'message' => "Terima kasih! Status {$oldTier->name} Member Anda diperpanjang hingga {$newExpiry->translatedFormat('d F Y')} karena telah memenuhi minimal belanja periode ini.",
                            'icon' => 'award',
                            'type' => 'tier_retained',
                            'action_url' => route('customer.membership'),
                            'source_key' => $sourceKey,
                        ]);
                    }

                    AuditLog::record(
                        action: 'TIER_RETENTION_RENEWED',
                        module: 'Customers',
                        recordId: (string) $locked->id,
                        oldValues: ['tier' => $oldTier->name, 'expires_at' => $oldExpiry->toDateString()],
                        newValues: ['tier' => $oldTier->name, 'expires_at' => $newExpiry->toDateString(), 'period_spend' => $spend, 'min_spend' => $minSpend],
                        description: "Perpanjangan otomatis {$oldTier->name} Member untuk {$locked->name} (Belanja Rp ".number_format($spend, 0, ',', '.').').',
                        userId: null,
                        actorName: 'System Auto'
                    );
                });

                $renewed++;

                continue;
            }

            // Target tier when retention threshold is not met
            $targetTier = $bronzeTier;
            if ($mode === 'soft') {
                $currentIndex = $tiersAsc->search(fn (MembershipTier $t): bool => $t->id === $oldTier->id);
                if ($currentIndex !== false && $currentIndex > 0) {
                    $targetTier = $tiersAsc->get($currentIndex - 1);
                }
            } elseif (strtolower($oldTier->name) === 'gold' && $silverTier && $spend >= Setting::getTierRetentionMinSpend('Silver')) {
                $targetTier = $silverTier;
            }

            if (! $targetTier) {
                continue;
            }

            if ($dryRun) {
                $downgraded++;

                continue;
            }

            DB::transaction(function () use ($member, $oldTier, $targetTier, $oldExpiry, $months, $spend, $minSpend, $now): void {
                /** @var User $locked */
                $locked = User::whereKey($member->id)->lockForUpdate()->firstOrFail();
                if (! $locked->tier_expires_at || $locked->tier_expires_at->gt($now)) {
                    return;
                }

                $isBronze = (int) $targetTier->min_lifetime_points <= 0;
                $newStart = $isBronze ? null : $now;
                $newExpiry = $isBronze ? null : $now->copy()->addMonthsNoOverflow($months);

                $locked->update([
                    'membership_tier_id' => $targetTier->id,
                    'tier_period_started_at' => $newStart,
                    'tier_expires_at' => $newExpiry,
                ]);

                $sourceKey = "tier_downgraded:{$locked->id}:{$oldExpiry->format('Y-m-d')}";
                if (! Notification::where('source_key', $sourceKey)->exists()) {
                    Notification::create([
                        'user_id' => $locked->id,
                        'title' => "Penyesuaian Tingkat Member ke {$targetTier->name}",
                        'message' => "Masa berlaku {$oldTier->name} Member Anda berakhir pada {$oldExpiry->translatedFormat('d F Y')}. Tingkat member kini disesuaikan menjadi {$targetTier->name}. Saldo {$locked->available_points} poin belanja Anda tetap aman.",
                        'icon' => 'info',
                        'type' => 'tier_downgraded',
                        'action_url' => route('customer.membership'),
                        'source_key' => $sourceKey,
                    ]);
                }

                AuditLog::record(
                    action: 'TIER_RETENTION_DOWNGRADED',
                    module: 'Customers',
                    recordId: (string) $locked->id,
                    oldValues: ['tier' => $oldTier->name, 'expires_at' => $oldExpiry->toDateString()],
                    newValues: ['tier' => $targetTier->name, 'expires_at' => $newExpiry?->toDateString(), 'period_spend' => $spend, 'min_spend' => $minSpend],
                    description: "Penyesuaian tier {$locked->name} dari {$oldTier->name} ke {$targetTier->name} setelah evaluasi tahunan.",
                    userId: null,
                    actorName: 'System Auto'
                );
            });

            $downgraded++;
        }

        return [
            'enabled' => true,
            'initialized' => $initialized,
            'renewed' => $renewed,
            'downgraded' => $downgraded,
        ];
    }

    /**
     * Send idempotent reminders to Silver/Gold members whose tier period expires soon and haven't met target spend.
     *
     * @return array{enabled: bool, notified: int, skipped: int}
     */
    public function notifyTierRetentionReminders(?int $daysOverride = null, bool $dryRun = false): array
    {
        if (! Setting::isTierRetentionEnabled()) {
            return ['enabled' => false, 'notified' => 0, 'skipped' => 0];
        }

        $days = max(1, $daysOverride ?? Setting::getTierRetentionReminderDays());
        $now = Carbon::now();
        $deadline = $now->copy()->addDays($days);

        $candidates = User::with('membershipTier')
            ->where('role', 'customer')
            ->whereNotNull('tier_expires_at')
            ->where('tier_expires_at', '>', $now)
            ->where('tier_expires_at', '<=', $deadline)
            ->whereHas('membershipTier', fn ($q) => $q->where('min_lifetime_points', '>', 0))
            ->get();

        $notified = 0;
        $skipped = 0;

        foreach ($candidates as $member) {
            $summary = $this->getTierRetentionSummary($member);
            if (! $summary['applicable'] || $summary['is_qualified']) {
                $skipped++;

                continue;
            }

            /** @var Carbon $expiresAt */
            $expiresAt = $summary['expires_at'];
            $sourceKey = "tier_retention_reminder:{$member->id}:{$expiresAt->format('Y-m-d')}";
            if (Notification::where('source_key', $sourceKey)->exists()) {
                $skipped++;

                continue;
            }

            if ($dryRun) {
                $notified++;

                continue;
            }

            $remainingFormatted = 'Rp '.number_format((float) $summary['remaining_spend'], 0, ',', '.');
            Notification::create([
                'user_id' => $member->id,
                'title' => "Pengingat Status {$summary['tier_name']} Member",
                'message' => "Status {$summary['tier_name']} Member Anda berlaku hingga {$expiresAt->translatedFormat('d F Y')}. Tambah transaksi {$remainingFormatted} lagi untuk mempertahankan keuntungan tier Anda.",
                'icon' => 'clock',
                'type' => 'tier_retention_reminder',
                'action_url' => route('customer.membership'),
                'source_key' => $sourceKey,
            ]);
            $notified++;
        }

        return [
            'enabled' => true,
            'notified' => $notified,
            'skipped' => $skipped,
        ];
    }

    /**
     * Manually extend a Silver/Gold member's tier retention period by an Owner.
     */
    public function extendMemberTier(User $member, int $months, string $reason, User $actor): User
    {
        $member->loadMissing('membershipTier');
        $tierName = (string) $member->tier_name;
        if (! $member->membershipTier || (int) $member->membershipTier->min_lifetime_points <= 0) {
            throw new InvalidArgumentException('Perpanjangan masa tier hanya berlaku untuk member Silver atau Gold.');
        }

        return DB::transaction(function () use ($member, $months, $reason, $actor, $tierName): User {
            /** @var User $locked */
            $locked = User::whereKey($member->id)->lockForUpdate()->firstOrFail();
            $oldExpiry = $locked->tier_expires_at?->copy();
            $baseDate = ($oldExpiry && $oldExpiry->isFuture()) ? $oldExpiry->copy() : Carbon::now();
            $newExpiry = $baseDate->addMonthsNoOverflow($months);

            $locked->update([
                'tier_period_started_at' => $locked->tier_period_started_at ?? Carbon::now(),
                'tier_expires_at' => $newExpiry,
            ]);

            AuditLog::record(
                action: 'EXTEND_MEMBER_TIER',
                module: 'Customers',
                recordId: (string) $locked->id,
                oldValues: ['tier' => $tierName, 'tier_expires_at' => $oldExpiry?->toDateString()],
                newValues: ['tier' => $tierName, 'tier_expires_at' => $newExpiry->toDateString(), 'added_months' => $months],
                description: "Owner {$actor->name} memperpanjang masa {$tierName} Member untuk {$locked->name} (+{$months} bulan s/d {$newExpiry->format('d/m/Y')}). Alasan: {$reason}",
                userId: $actor->id,
                actorName: $actor->name
            );

            Notification::create([
                'user_id' => $locked->id,
                'title' => "Masa {$tierName} Member Diperpanjang",
                'message' => "Status {$tierName} Member Anda telah diperpanjang hingga {$newExpiry->translatedFormat('d F Y')}. Alasan: {$reason}",
                'icon' => 'award',
                'type' => 'tier_extended',
                'action_url' => route('customer.membership'),
                'source_key' => "tier_extended:{$locked->id}:{$newExpiry->timestamp}",
            ]);

            return $locked->fresh(['membershipTier']);
        });
    }
}
