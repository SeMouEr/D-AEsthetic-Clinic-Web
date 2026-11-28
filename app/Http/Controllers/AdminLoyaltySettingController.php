<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\MembershipTier;
use App\Models\Setting;
use App\Models\User;
use App\Services\LoyaltyPointService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminLoyaltySettingController extends Controller
{
    public function __construct(private readonly LoyaltyPointService $loyaltyService) {}

    /**
     * Display the owner-only loyalty points & membership configuration page.
     */
    public function index(): View
    {
        // Owner authorization check (defense-in-depth)
        abort_unless(auth()->user()?->isOwner(), 403, 'Akses terbatas hanya untuk Owner klinik.');

        $silverTier = MembershipTier::where('name', 'Silver')->first();
        $goldTier = MembershipTier::where('name', 'Gold')->first();
        $bronzeTier = MembershipTier::where('name', 'Bronze')->first();

        $settings = [
            'welcome_bonus_enabled' => filter_var(Setting::get('welcome_bonus_enabled', true), FILTER_VALIDATE_BOOLEAN),
            'welcome_bonus_points' => (int) Setting::get('welcome_bonus_points', 10),
            'treatment_points_enabled' => filter_var(Setting::get('treatment_points_enabled', true), FILTER_VALIDATE_BOOLEAN),
            'treatment_point_method' => (string) Setting::get('treatment_point_method', 'treatment_fixed'),
            'treatment_spend_threshold' => (int) Setting::get('treatment_spend_threshold', 10000),
            'treatment_points_per_threshold' => (int) Setting::get('treatment_points_per_threshold', 1),
            'referral_enabled' => filter_var(Setting::get('referral_enabled', true), FILTER_VALIDATE_BOOLEAN),
            'referral_reward_method' => (string) Setting::get('referral_reward_method', 'fixed'),
            'referral_fixed_points' => (int) Setting::get('referral_fixed_points', 200),
            'referral_spend_threshold' => (int) Setting::get('referral_spend_threshold', 10000),
            'referral_points_per_threshold' => (int) Setting::get('referral_points_per_threshold', 1),
            'referral_min_spend' => (int) Setting::get('referral_min_spend', 100000),
            'referral_max_points' => Setting::get('referral_max_points') !== '' && Setting::get('referral_max_points') !== null ? (int) Setting::get('referral_max_points') : null,
            'referral_referee_enabled' => filter_var(Setting::get('referral_referee_enabled', true), FILTER_VALIDATE_BOOLEAN),
            'referral_referee_points' => (int) Setting::get('referral_referee_points', 50),
            'referral_referee_timing' => (string) Setting::get('referral_referee_timing', 'registration'),
            'referral_reward_frequency' => (string) Setting::get('referral_reward_frequency', 'once'),
            'referral_recurring_reward_method' => (string) Setting::get('referral_recurring_reward_method', 'same_as_first'),
            'referral_recurring_fixed_points' => (int) Setting::get('referral_recurring_fixed_points', 25),
            'referral_recurring_spend_threshold' => (int) Setting::get('referral_recurring_spend_threshold', 50000),
            'referral_recurring_points_per_threshold' => (int) Setting::get('referral_recurring_points_per_threshold', 1),
            'referral_recurring_max_points' => Setting::get('referral_recurring_max_points') !== '' && Setting::get('referral_recurring_max_points') !== null ? (int) Setting::get('referral_recurring_max_points') : null,
            'referral_recurring_limit_count' => (int) Setting::get('referral_recurring_limit_count', 0),
            'birthday_reward_enabled' => filter_var(Setting::get('birthday_reward_enabled', true), FILTER_VALIDATE_BOOLEAN),
            'birthday_reward_points' => (int) Setting::get('birthday_reward_points', 100),
            'birthday_requires_paid_treatment' => filter_var(Setting::get('birthday_requires_paid_treatment', true), FILTER_VALIDATE_BOOLEAN),
            'points_expiry_months' => (int) Setting::get('points_expiry_months', 6),
            'point_redemption_enabled' => filter_var(Setting::get('point_redemption_enabled', true), FILTER_VALIDATE_BOOLEAN),
            'point_exchange_rate' => (int) Setting::get('point_exchange_rate', 1000),
            'point_min_redeem' => (int) Setting::get('point_min_redeem', 1),
            'point_max_discount_percent' => (int) Setting::get('point_max_discount_percent', 100),
            'min_silver_points' => (int) ($silverTier?->min_lifetime_points ?? Setting::get('min_silver_points', 1000)),
            'min_gold_points' => (int) ($goldTier?->min_lifetime_points ?? Setting::get('min_gold_points', 3000)),
            'tier_multiplier_bronze' => (float) Setting::get('tier_multiplier_bronze', 1.0),
            'tier_multiplier_silver' => (float) Setting::get('tier_multiplier_silver', 1.5),
            'tier_multiplier_gold' => (float) Setting::get('tier_multiplier_gold', 2.0),
            'tier_retention_enabled' => Setting::isTierRetentionEnabled(),
            'tier_retention_months' => Setting::getTierRetentionMonths(),
            'tier_retention_silver_min_spend' => (int) Setting::get('tier_retention_silver_min_spend', 5000000),
            'tier_retention_gold_min_spend' => (int) Setting::get('tier_retention_gold_min_spend', 10000000),
            'tier_retention_downgrade_mode' => Setting::getTierRetentionDowngradeMode(),
            'tier_retention_reminder_days' => Setting::getTierRetentionReminderDays(),
        ];

        // Member tier distributions
        $tierCounts = [
            'Bronze' => User::where('role', 'customer')->where(fn ($q) => $q->whereNull('membership_tier_id')->orWhere('membership_tier_id', $bronzeTier?->id))->count(),
            'Silver' => User::where('role', 'customer')->where('membership_tier_id', $silverTier?->id)->count(),
            'Gold' => User::where('role', 'customer')->where('membership_tier_id', $goldTier?->id)->count(),
        ];

        // Recent audit logs for loyalty settings
        $auditLogs = AuditLog::where('module', 'LoyaltyPolicy')
            ->latest('id')
            ->take(10)
            ->get();

        return view('pages.admin.settings.loyalty', compact('settings', 'tierCounts', 'auditLogs', 'silverTier', 'goldTier', 'bronzeTier'));
    }

    /**
     * Preview tier impact via JSON before submitting changes.
     */
    public function previewTierImpact(Request $request): JsonResponse
    {
        abort_unless(auth()->user()?->isOwner(), 403, 'Akses terbatas hanya untuk Owner klinik.');

        $validated = $request->validate([
            'silver_points' => ['required', 'integer', 'min:1'],
            'gold_points' => ['required', 'integer', 'gt:silver_points'],
        ], [
            'silver_points.min' => 'Batas Silver minimal 1 poin.',
            'gold_points.gt' => 'Batas Gold harus lebih tinggi dari batas Silver.',
        ]);

        $impact = $this->loyaltyService->previewTierImpact(
            (int) $validated['silver_points'],
            (int) $validated['gold_points']
        );

        return response()->json([
            'success' => true,
            'impact' => $impact,
        ]);
    }

    /**
     * Update loyalty program & membership configuration.
     */
    public function update(Request $request): RedirectResponse|JsonResponse
    {
        abort_unless(auth()->user()?->isOwner(), 403, 'Akses terbatas hanya untuk Owner klinik.');

        // Normalize unchecked toggles and omitted optional fields before validation.
        $currentSettings = Setting::where('group', 'loyalty')->pluck('value', 'key')->toArray();
        $request->merge([
            'welcome_bonus_enabled' => $request->has('welcome_bonus_enabled')
                ? $request->boolean('welcome_bonus_enabled')
                : filter_var($currentSettings['welcome_bonus_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'treatment_points_enabled' => $request->has('treatment_points_enabled')
                ? $request->boolean('treatment_points_enabled')
                : filter_var($currentSettings['treatment_points_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'referral_enabled' => $request->has('referral_enabled')
                ? $request->boolean('referral_enabled')
                : filter_var($currentSettings['referral_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'referral_referee_enabled' => $request->has('referral_referee_enabled')
                ? $request->boolean('referral_referee_enabled')
                : filter_var($currentSettings['referral_referee_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'referral_referee_points' => (int) $request->input('referral_referee_points', $currentSettings['referral_referee_points'] ?? 50),
            'referral_referee_timing' => (string) $request->input('referral_referee_timing', $currentSettings['referral_referee_timing'] ?? 'registration'),
            'referral_reward_frequency' => (string) $request->input('referral_reward_frequency', $currentSettings['referral_reward_frequency'] ?? 'once'),
            'referral_recurring_reward_method' => (string) $request->input('referral_recurring_reward_method', $currentSettings['referral_recurring_reward_method'] ?? 'same_as_first'),
            'referral_recurring_fixed_points' => (int) $request->input('referral_recurring_fixed_points', $currentSettings['referral_recurring_fixed_points'] ?? 25),
            'referral_recurring_spend_threshold' => (int) $request->input('referral_recurring_spend_threshold', $currentSettings['referral_recurring_spend_threshold'] ?? 50000),
            'referral_recurring_points_per_threshold' => (int) $request->input('referral_recurring_points_per_threshold', $currentSettings['referral_recurring_points_per_threshold'] ?? 1),
            'referral_recurring_max_points' => $request->input('referral_recurring_max_points', $currentSettings['referral_recurring_max_points'] ?? null),
            'referral_recurring_limit_count' => (int) $request->input('referral_recurring_limit_count', $currentSettings['referral_recurring_limit_count'] ?? 0),
            'birthday_reward_enabled' => $request->has('birthday_reward_enabled')
                ? $request->boolean('birthday_reward_enabled')
                : filter_var($currentSettings['birthday_reward_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'birthday_requires_paid_treatment' => $request->has('birthday_requires_paid_treatment')
                ? $request->boolean('birthday_requires_paid_treatment')
                : filter_var($currentSettings['birthday_requires_paid_treatment'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'point_redemption_enabled' => $request->has('point_redemption_enabled')
                ? $request->boolean('point_redemption_enabled')
                : filter_var($currentSettings['point_redemption_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'point_exchange_rate' => (int) $request->input('point_exchange_rate', $currentSettings['point_exchange_rate'] ?? 1000),
            'point_min_redeem' => (int) $request->input('point_min_redeem', $currentSettings['point_min_redeem'] ?? 1),
            'point_max_discount_percent' => (int) $request->input('point_max_discount_percent', $currentSettings['point_max_discount_percent'] ?? 100),
            'tier_multiplier_bronze' => (float) $request->input('tier_multiplier_bronze', $currentSettings['tier_multiplier_bronze'] ?? 1.0),
            'tier_multiplier_silver' => (float) $request->input('tier_multiplier_silver', $currentSettings['tier_multiplier_silver'] ?? 1.5),
            'tier_multiplier_gold' => (float) $request->input('tier_multiplier_gold', $currentSettings['tier_multiplier_gold'] ?? 2.0),
            'tier_retention_enabled' => $request->has('tier_retention_enabled')
                ? $request->boolean('tier_retention_enabled')
                : filter_var($currentSettings['tier_retention_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'tier_retention_months' => (int) $request->input('tier_retention_months', $currentSettings['tier_retention_months'] ?? 12),
            'tier_retention_silver_min_spend' => (int) $request->input('tier_retention_silver_min_spend', $currentSettings['tier_retention_silver_min_spend'] ?? 5000000),
            'tier_retention_gold_min_spend' => (int) $request->input('tier_retention_gold_min_spend', $currentSettings['tier_retention_gold_min_spend'] ?? 10000000),
            'tier_retention_downgrade_mode' => (string) $request->input('tier_retention_downgrade_mode', $currentSettings['tier_retention_downgrade_mode'] ?? 'soft'),
            'tier_retention_reminder_days' => (int) $request->input('tier_retention_reminder_days', $currentSettings['tier_retention_reminder_days'] ?? 30),
            'apply_tier_upgrades' => $request->has('apply_tier_upgrades')
                ? $request->boolean('apply_tier_upgrades')
                : true,
        ]);

        $treatmentEnabled = $request->boolean('treatment_points_enabled');
        $treatmentMethod = (string) $request->input('treatment_point_method', $currentSettings['treatment_point_method'] ?? 'treatment_fixed');
        $referralEnabled = $request->boolean('referral_enabled');
        $referralMethod = (string) $request->input('referral_reward_method', $currentSettings['referral_reward_method'] ?? 'fixed');
        $request->merge([
            'treatment_point_method' => $treatmentMethod,
            'referral_reward_method' => $referralMethod,
        ]);

        $rules = [
            // A. Registration Bonus
            'welcome_bonus_enabled' => ['required', 'boolean'],
            'welcome_bonus_points' => ['required_if:welcome_bonus_enabled,1', 'nullable', 'integer', 'min:0'],

            // B. Treatment Points
            'treatment_points_enabled' => ['required', 'boolean'],
            'treatment_point_method' => ['required_if:treatment_points_enabled,1', 'nullable', 'in:treatment_fixed,net_spend'],

            // C. Referral Reward
            'referral_enabled' => ['required', 'boolean'],
            'referral_reward_method' => ['required_if:referral_enabled,1', 'nullable', 'in:fixed,spend'],
            'referral_min_spend' => ['required_if:referral_enabled,1', 'nullable', 'integer', 'min:0'],
            'referral_max_points' => ['nullable', 'integer', 'min:1'],
            'referral_referee_enabled' => ['required', 'boolean'],
            'referral_referee_points' => ['required_if:referral_referee_enabled,1', 'nullable', 'integer', 'min:0'],
            'referral_referee_timing' => ['required_if:referral_referee_enabled,1', 'nullable', 'in:registration,first_treatment'],
            'referral_reward_frequency' => ['required_if:referral_enabled,1', 'nullable', 'in:once,recurring'],
            'referral_recurring_reward_method' => ['required_if:referral_reward_frequency,recurring', 'nullable', 'in:same_as_first,fixed,spend'],
            'referral_recurring_fixed_points' => ['nullable', 'integer', 'min:0'],
            'referral_recurring_spend_threshold' => ['nullable', 'integer', 'min:1'],
            'referral_recurring_points_per_threshold' => ['nullable', 'integer', 'min:0'],
            'referral_recurring_max_points' => ['nullable', 'integer', 'min:1'],
            'referral_recurring_limit_count' => ['nullable', 'integer', 'min:0'],

            // D. Birthday Gift
            'birthday_reward_enabled' => ['required', 'boolean'],
            'birthday_reward_points' => [$request->boolean('birthday_reward_enabled') ? 'required' : 'nullable', 'integer', 'min:0'],
            'birthday_requires_paid_treatment' => ['required', 'boolean'],

            // E. Tier Thresholds & Multipliers
            'min_silver_points' => ['required', 'integer', 'min:1'],
            'min_gold_points' => ['required', 'integer', 'gt:min_silver_points'],
            'tier_multiplier_bronze' => ['required', 'numeric', 'min:1.0', 'max:5.0'],
            'tier_multiplier_silver' => ['required', 'numeric', 'gte:tier_multiplier_bronze', 'max:5.0'],
            'tier_multiplier_gold' => ['required', 'numeric', 'gte:tier_multiplier_silver', 'max:5.0'],
            'tier_retention_enabled' => ['required', 'boolean'],
            'tier_retention_months' => ['required', 'integer', 'min:1', 'max:36'],
            'tier_retention_silver_min_spend' => ['required', 'integer', 'min:0'],
            'tier_retention_gold_min_spend' => ['required', 'integer', 'gte:tier_retention_silver_min_spend'],
            'tier_retention_downgrade_mode' => ['required', 'string', 'in:soft,strict'],
            'tier_retention_reminder_days' => ['required', 'integer', 'min:1', 'max:90'],
            'apply_tier_upgrades' => ['nullable', 'boolean'],

            // F. Point Expiry & Cash Exchange
            'points_expiry_months' => ['required', 'integer', 'min:1', 'max:60'],
            'point_redemption_enabled' => ['required', 'boolean'],
            'point_exchange_rate' => ['required', 'integer', 'min:1'],
            'point_min_redeem' => ['required', 'integer', 'min:1'],
            'point_max_discount_percent' => ['required', 'integer', 'min:1', 'max:100'],
        ];

        if ($treatmentEnabled && $treatmentMethod === 'net_spend') {
            $rules['treatment_spend_threshold'] = ['required', 'integer', 'min:1'];
            $rules['treatment_points_per_threshold'] = ['required', 'integer', 'min:0'];
        } else {
            $rules['treatment_spend_threshold'] = ['nullable', 'integer', 'min:1'];
            $rules['treatment_points_per_threshold'] = ['nullable', 'integer', 'min:0'];
        }

        if ($referralEnabled && $referralMethod === 'fixed') {
            $rules['referral_fixed_points'] = ['required', 'integer', 'min:0'];
            $rules['referral_spend_threshold'] = ['nullable', 'integer', 'min:1'];
            $rules['referral_points_per_threshold'] = ['nullable', 'integer', 'min:0'];
        } elseif ($referralEnabled) {
            $rules['referral_fixed_points'] = ['nullable', 'integer', 'min:0'];
            $rules['referral_spend_threshold'] = ['required', 'integer', 'min:1'];
            $rules['referral_points_per_threshold'] = ['required', 'integer', 'min:0'];
        }

        $validated = $request->validate($rules, [
            'min_gold_points.gt' => 'Ambang batas poin Gold harus lebih tinggi dari ambang batas Silver.',
            'treatment_spend_threshold.min' => 'Kelipatan belanja nominal treatment minimal Rp 1.',
            'referral_spend_threshold.min' => 'Kelipatan belanja referral minimal Rp 1.',
            'points_expiry_months.min' => 'Masa aktif poin minimal 1 bulan.',
            'tier_multiplier_bronze.min' => 'Pengali poin Bronze minimal 1.0x.',
            'tier_multiplier_silver.gte' => 'Pengali poin Silver harus sama atau lebih tinggi dari Bronze.',
            'tier_multiplier_gold.gte' => 'Pengali poin Gold harus sama atau lebih tinggi dari Silver.',
            'tier_retention_gold_min_spend.gte' => 'Minimal belanja retensi Gold harus sama atau lebih tinggi dari Silver.',
        ]);

        $oldSettings = Setting::where('group', 'loyalty')->pluck('value', 'key')->toArray();
        $welcomeBonusPoints = (int) ($validated['welcome_bonus_points'] ?? $currentSettings['welcome_bonus_points'] ?? 10);
        $birthdayRewardPoints = (int) ($validated['birthday_reward_points'] ?? $currentSettings['birthday_reward_points'] ?? 100);
        $treatmentSpendThreshold = (int) ($validated['treatment_spend_threshold'] ?? $currentSettings['treatment_spend_threshold'] ?? 10000);
        $treatmentPointsPerThreshold = (int) ($validated['treatment_points_per_threshold'] ?? $currentSettings['treatment_points_per_threshold'] ?? 1);
        $referralFixedPoints = (int) ($validated['referral_fixed_points'] ?? $currentSettings['referral_fixed_points'] ?? 200);
        $referralSpendThreshold = (int) ($validated['referral_spend_threshold'] ?? $currentSettings['referral_spend_threshold'] ?? 10000);
        $referralPointsPerThreshold = (int) ($validated['referral_points_per_threshold'] ?? $currentSettings['referral_points_per_threshold'] ?? 1);

        $tierResult = DB::transaction(function () use (
            $request,
            $validated,
            $oldSettings,
            $currentSettings,
            $welcomeBonusPoints,
            $birthdayRewardPoints,
            $treatmentSpendThreshold,
            $treatmentPointsPerThreshold,
            $referralFixedPoints,
            $referralSpendThreshold,
            $referralPointsPerThreshold
        ): array {
            $settingEntries = [
                'welcome_bonus_enabled' => $validated['welcome_bonus_enabled'] ? '1' : '0',
                'welcome_bonus_points' => (string) $welcomeBonusPoints,
                'treatment_points_enabled' => $request->boolean('treatment_points_enabled') ? '1' : '0',
                'treatment_point_method' => $validated['treatment_point_method'] ?? $currentSettings['treatment_point_method'] ?? 'treatment_fixed',
                'treatment_spend_threshold' => (string) $treatmentSpendThreshold,
                'treatment_points_per_threshold' => (string) $treatmentPointsPerThreshold,
                'points_per_ten_thousand' => (string) ($treatmentSpendThreshold === 10000 ? $treatmentPointsPerThreshold : Setting::get('points_per_ten_thousand', 1)),
                'referral_enabled' => $validated['referral_enabled'] ? '1' : '0',
                'referral_reward_method' => $validated['referral_reward_method'],
                'referral_fixed_points' => (string) $referralFixedPoints,
                'referral_spend_threshold' => (string) $referralSpendThreshold,
                'referral_points_per_threshold' => (string) $referralPointsPerThreshold,
                'referral_min_spend' => (string) ($validated['referral_min_spend'] ?? $currentSettings['referral_min_spend'] ?? 100000),
                'referral_max_points' => isset($validated['referral_max_points']) ? (string) $validated['referral_max_points'] : '',
                'referral_referee_enabled' => $validated['referral_referee_enabled'] ? '1' : '0',
                'referral_referee_points' => (string) ($validated['referral_referee_points'] ?? 50),
                'referral_referee_timing' => (string) ($validated['referral_referee_timing'] ?? 'registration'),
                'referral_reward_frequency' => (string) ($validated['referral_reward_frequency'] ?? 'once'),
                'referral_recurring_reward_method' => (string) ($validated['referral_recurring_reward_method'] ?? 'same_as_first'),
                'referral_recurring_fixed_points' => (string) ($validated['referral_recurring_fixed_points'] ?? 25),
                'referral_recurring_spend_threshold' => (string) ($validated['referral_recurring_spend_threshold'] ?? 50000),
                'referral_recurring_points_per_threshold' => (string) ($validated['referral_recurring_points_per_threshold'] ?? 1),
                'referral_recurring_max_points' => isset($validated['referral_recurring_max_points']) && $validated['referral_recurring_max_points'] !== '' ? (string) $validated['referral_recurring_max_points'] : '',
                'referral_recurring_limit_count' => (string) ($validated['referral_recurring_limit_count'] ?? 0),
                'birthday_reward_enabled' => $validated['birthday_reward_enabled'] ? '1' : '0',
                'birthday_reward_points' => (string) $birthdayRewardPoints,
                'birthday_requires_paid_treatment' => $validated['birthday_requires_paid_treatment'] ? '1' : '0',
                'points_expiry_months' => (string) ($validated['points_expiry_months'] ?? $currentSettings['points_expiry_months'] ?? 6),
                'point_redemption_enabled' => $validated['point_redemption_enabled'] ? '1' : '0',
                'point_exchange_rate' => (string) max(1, (int) ($validated['point_exchange_rate'] ?? 1000)),
                'point_min_redeem' => (string) max(1, (int) ($validated['point_min_redeem'] ?? 1)),
                'point_max_discount_percent' => (string) max(1, min(100, (int) ($validated['point_max_discount_percent'] ?? 100))),
                'tier_multiplier_bronze' => (string) round((float) $validated['tier_multiplier_bronze'], 2),
                'tier_multiplier_silver' => (string) round((float) $validated['tier_multiplier_silver'], 2),
                'tier_multiplier_gold' => (string) round((float) $validated['tier_multiplier_gold'], 2),
                'tier_retention_enabled' => $validated['tier_retention_enabled'] ? '1' : '0',
                'tier_retention_months' => (string) ((int) $validated['tier_retention_months']),
                'tier_retention_silver_min_spend' => (string) ((int) $validated['tier_retention_silver_min_spend']),
                'tier_retention_gold_min_spend' => (string) ((int) $validated['tier_retention_gold_min_spend']),
                'tier_retention_downgrade_mode' => (string) $validated['tier_retention_downgrade_mode'],
                'tier_retention_reminder_days' => (string) ((int) $validated['tier_retention_reminder_days']),
            ];

            foreach ($settingEntries as $key => $value) {
                Setting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $value, 'group' => 'loyalty']
                );
            }

            // Remove legacy duplicate alias rows so Setting::get() aliases always resolve to canonical keys
            Setting::whereIn('key', ['welcome_points', 'referral_points', 'referral_reward_points'])->delete();

            $tierResult = $this->loyaltyService->updateTierThresholds(
                (int) $validated['min_silver_points'],
                (int) $validated['min_gold_points'],
                $request->boolean('apply_tier_upgrades', true)
            );

            if ($validated['tier_retention_enabled']) {
                $this->loyaltyService->initializeMissingTierPeriods();
            }

            AuditLog::create([
                'user_id' => auth()->id(),
                'actor_name' => auth()->user()?->name ?? 'Owner',
                'action' => 'UPDATE_LOYALTY_POLICY',
                'module' => 'LoyaltyPolicy',
                'recordId' => 'loyalty',
                'old_values' => $oldSettings,
                'new_values' => array_merge($validated, [
                    'welcome_bonus_points' => $welcomeBonusPoints,
                    'treatment_points_enabled' => $request->boolean('treatment_points_enabled'),
                    'treatment_point_method' => $validated['treatment_point_method'] ?? $currentSettings['treatment_point_method'] ?? 'treatment_fixed',
                ]),
                'description' => 'Owner '.auth()->user()?->name.' memperbarui konfigurasi sistem poin & membership.'.($tierResult['upgraded_count'] > 0 ? " ({$tierResult['upgraded_count']} member ter-upgrade)" : ''),
                'ip_address' => $request->ip(),
            ]);

            return $tierResult;
        });

        $message = 'Kebijakan poin dan membership berhasil disimpan dan aktif berlaku untuk transaksi baru!';
        if ($tierResult['upgraded_count'] > 0) {
            $message .= " Sebanyak {$tierResult['upgraded_count']} member yang memenuhi syarat berhasil dinaikkan tier-nya.";
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'upgraded_count' => $tierResult['upgraded_count'],
            ]);
        }

        return redirect()->route('admin.settings.loyalty')->with('success', $message);
    }
}
