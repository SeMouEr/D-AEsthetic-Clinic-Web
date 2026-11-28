<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'group',
    ];

    /**
     * In-memory cache for all settings to prevent N+1 query floods.
     *
     * @var array<string, mixed>|null
     */
    protected static ?array $runtimeCache = null;

    /**
     * Load all settings into an in-memory dictionary once per request.
     *
     * @return array<string, mixed>
     */
    public static function getAllCached(): array
    {
        if (app()->runningUnitTests()) {
            try {
                return static::query()->pluck('value', 'key')->all();
            } catch (\Throwable) {
                return [];
            }
        }

        if (static::$runtimeCache === null) {
            try {
                static::$runtimeCache = static::query()->pluck('value', 'key')->all();
            } catch (\Throwable) {
                return [];
            }
        }

        return static::$runtimeCache;
    }

    /**
     * Invalidate in-memory cache.
     */
    public static function clearCache(): void
    {
        static::$runtimeCache = null;
    }

    protected static function booted(): void
    {
        static::saved(fn () => static::clearCache());
        static::deleted(fn () => static::clearCache());
    }

    /**
     * Get a setting value with fallback to defaults.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $aliases = [
            'open_time' => 'opening_hour',
            'opening_time' => 'opening_hour',
            'clinic_open_time' => 'opening_hour',
            'close_time' => 'closing_hour',
            'closing_time' => 'closing_hour',
            'clinic_close_time' => 'closing_hour',
            'clinic_instagram' => 'instagram_url',
            'clinic_tiktok' => 'tiktok_url',
            'clinic_facebook' => 'facebook_url',
            'clinic_maps_url' => 'google_maps_url',
            'maps_url' => 'google_maps_url',
            'clinic_doctor' => 'doctor_in_charge',
            'about_text' => 'about_description',
            'referral_reward_points' => 'referral_fixed_points',
            'referral_points' => 'referral_fixed_points',
            'referral_fixed_points' => 'referral_reward_points',
            'welcome_points' => 'welcome_bonus_points',
            'welcome_bonus_points' => 'welcome_points',
            'birthday_points' => 'birthday_reward_points',
            'birthday_gift_points' => 'birthday_reward_points',
            'birthday_reward_points' => 'birthday_points',
            'birthday_gift_enabled' => 'birthday_reward_enabled',
            'birthday_reward_enabled' => 'birthday_gift_enabled',
        ];

        $candidateKeys = array_unique(array_filter([$key, $aliases[$key] ?? null]));

        $all = static::getAllCached();
        foreach ($candidateKeys as $candidateKey) {
            if (array_key_exists($candidateKey, $all) && $all[$candidateKey] !== null) {
                return $all[$candidateKey];
            }
        }

        $defaults = [
            'clinic_name' => "D'AEsthetic Clinic",
            'clinic_tagline' => 'by dr. Eny',
            'clinic_short_description' => 'Klinik kecantikan medis modern yang mengutamakan keamanan, kualitas perawatan terbaik, dan hasil alami.',
            'operating_days' => 'Senin - Minggu',
            'doctor_in_charge' => 'dr. Ummi Hani',
            'clinic_address' => 'Ruko Orchard Park, Blok I-9, Batam Centre, Batam',
            'clinic_phone' => '082322999336',
            'clinic_email' => 'daestheticclinicbydreny@gmail.com',
            'clinic_whatsapp' => '082322999336',
            'opening_hour' => '10:00',
            'open_time' => '10:00',
            'closing_hour' => '18:00',
            'close_time' => '18:00',
            'booking_interval' => '30',
            'instagram_url' => 'https://www.instagram.com/daesthetic_clinic/',
            'tiktok_url' => 'https://www.tiktok.com/@d_aestheticlinicbydr.eny',
            'facebook_url' => 'https://www.facebook.com/daestheticclinic.bydreny',
            'google_maps_url' => 'https://maps.app.goo.gl/q3Rxjm81jG8VFK1U6',
            'google_maps_embed_url' => 'https://maps.google.com/maps?q=1.1154108,104.0645474+(D%E2%80%99AEsthetic+Clinic+by+dr.Eny)&t=&z=17&ie=UTF8&iwloc=B&output=embed',
            'clinic_logo' => "images/logo/Logo D'AEsthetic Clinic - Icon Only.png",
            'clinic_favicon' => 'images/logo/Icon Thumbnail.png',
            'seo_meta_title' => "D'AEsthetic Clinic by dr. Eny — Clean & Modern Aesthetic Clinic",
            'seo_meta_description' => "Website Resmi D'AEsthetic Clinic by dr. Eny. Perawatan estetika medis modern, terpercaya, dan elegan.",
            'receipt_footer_note' => 'Terima kasih atas kepercayaan Anda merawat kesehatan & kecantikan kulit bersama kami.',
            'about_pillar_1_title' => 'Diagnosis & Konsultasi Mendalam',
            'about_pillar_1_desc' => 'Evaluasi menyeluruh kondisi kulit sebelum menentukan rencana perawatan medis.',
            'about_pillar_2_title' => 'Protokol Sterilisasi Klinis',
            'about_pillar_2_desc' => 'Seluruh instrumen medis disterilkan secara ketat untuk menjamin keamanan tindakan.',
            'why_us_heading' => 'Pengalaman Klinik Berbasis Medis yang Menenangkan',
            'why_us_subheading' => 'Kami meyakini setiap kondisi kulit memerlukan diagnosis akurat, bukan formula seragam. Setiap tindakan ditangani dengan integritas klinis, peralatan steril, dan ruang perawatan yang privat.',
            'why_us_pillar_1_title' => 'Bahan & Serum Medis Terdaftar BPOM',
            'why_us_pillar_1_desc' => 'Seluruh sediaan obat, serum injeksi, dan skincare yang digunakan terdaftar resmi di BPOM, higienis, dan teruji klinis untuk keamanan jangka panjang.',
            'why_us_pillar_2_title' => 'Ruang Tindakan Steril & Tenang',
            'why_us_pillar_2_desc' => 'Setiap sesi perawatan berlangsung di ruangan berstandar medis yang tenang dan bersih, memberikan kenyamanan dan privasi penuh selama tindakan.',
            'why_us_pillar_3_title' => 'Konsultasi & Diagnosis Personal',
            'why_us_pillar_3_desc' => 'Rencana perawatan disusun langsung setelah evaluasi mendalam oleh dokter, memastikan tindakan tepat sasaran tanpa tindakan berlebih yang tidak diperlukan.',
            'home_cta_heading' => 'Konsultasikan Kondisi Kulit Anda Bersama Tim Dokter',
            'home_cta_description' => 'Dapatkan evaluasi medis yang akurat dan perawatan yang disesuaikan secara personal di ruang klinik yang tenang dan privat.',
            // Loyalty System Settings
            'welcome_bonus_enabled' => '1',
            'welcome_bonus_points' => '10',
            'welcome_points' => '10',
            'treatment_points_enabled' => '1',
            'treatment_point_method' => 'treatment_fixed', // treatment_fixed | net_spend
            'treatment_spend_threshold' => '10000',
            'treatment_points_per_threshold' => '1',
            'points_per_ten_thousand' => '1',
            'referral_enabled' => '1',
            'referral_reward_method' => 'spend', // fixed | spend
            'referral_fixed_points' => '200',
            'referral_points' => '200',
            'referral_reward_points' => '200',
            'referral_spend_threshold' => '10000',
            'referral_points_per_threshold' => '1',
            'referral_min_spend' => '100000',
            'referral_max_points' => '',
            'referral_referee_enabled' => '1',
            'referral_referee_points' => '50',
            'referral_referee_timing' => 'registration', // registration | first_treatment
            'referral_reward_frequency' => 'once', // once | recurring
            'referral_recurring_reward_method' => 'same_as_first', // same_as_first | fixed | spend
            'referral_recurring_fixed_points' => '25',
            'referral_recurring_spend_threshold' => '50000',
            'referral_recurring_points_per_threshold' => '1',
            'referral_recurring_max_points' => '',
            'referral_recurring_limit_count' => '0', // 0 = unlimited
            'birthday_reward_enabled' => '1',
            'birthday_reward_points' => '100',
            'birthday_requires_paid_treatment' => '1',
            'points_expiry_months' => '6',
            'min_silver_points' => '1000',
            'min_gold_points' => '3000',
            'tier_multiplier_bronze' => '1.0',
            'tier_multiplier_silver' => '1.5',
            'tier_multiplier_gold' => '2.0',
            'tier_retention_enabled' => '0',
            'tier_retention_months' => '12',
            'tier_retention_silver_min_spend' => '5000000',
            'tier_retention_gold_min_spend' => '10000000',
            'tier_retention_downgrade_mode' => 'soft',
            'tier_retention_reminder_days' => '30',
            'annual_point_reset' => '31 December',
            'instagram_url' => 'https://www.instagram.com/daesthetic_clinic/',
            'tiktok_url' => 'https://www.tiktok.com/@d_aestheticlinicbydr.eny',
            'facebook_url' => 'https://www.facebook.com/daestheticclinic.bydreny',
            'google_maps_url' => 'https://maps.app.goo.gl/q3Rxjm81jG8VFK1U6',
        ];

        return $default ?? ($defaults[$key] ?? null);
    }

    /**
     * Get clinic operating hours and booking interval configuration.
     *
     * @return array{open: string, close: string, interval: int}
     */
    /**
     * Set a setting value.
     */
    public static function set(string $key, mixed $value, string $group = 'general'): self
    {
        static::clearCache();

        return static::updateOrCreate(
            ['key' => $key],
            ['value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value, 'group' => $group]
        );
    }

    public static function getOperatingHours(): array
    {
        return [
            'open' => (string) static::get('opening_hour', '10:00'),
            'close' => (string) static::get('closing_hour', '18:00'),
            'interval' => (int) static::get('booking_interval', 30),
        ];
    }

    /**
     * Generate valid booking time slots based on database settings.
     *
     * @return array<int, string>
     */
    public static function getValidBookingSlots(): array
    {
        $hours = static::getOperatingHours();
        $openParts = explode(':', $hours['open']);
        $closeParts = explode(':', $hours['close']);

        $openMinutes = ((int) $openParts[0]) * 60 + ((int) ($openParts[1] ?? 0));
        $closeMinutes = ((int) $closeParts[0]) * 60 + ((int) ($closeParts[1] ?? 0));
        $interval = max(15, (int) $hours['interval']);

        $slots = [];
        for ($m = $openMinutes; $m <= $closeMinutes; $m += $interval) {
            $h = (int) floor($m / 60);
            $min = $m % 60;
            $slots[] = sprintf('%02d:%02d', $h, $min);
        }

        return $slots;
    }

    /**
     * Check if a given time is a valid booking slot.
     */
    public static function isValidBookingSlot(string $time): bool
    {
        $normalized = substr(trim($time), 0, 5);

        return in_array($normalized, static::getValidBookingSlots(), true);
    }

    /**
     * Check whether a booking date and time are still in the future.
     */
    public static function isBookingTimeAvailable(?string $date, string $time): bool
    {
        if (! $date || ! static::isValidBookingSlot($time) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }

        try {
            $bookingAt = Carbon::createFromFormat(
                '!Y-m-d H:i',
                $date.' '.substr(trim($time), 0, 5),
                config('app.timezone')
            );
        } catch (\Throwable) {
            return false;
        }

        return $bookingAt !== false && $bookingAt->isFuture();
    }

    /**
     * Check if a date has any available booking slots remaining.
     */
    public static function hasAvailableBookingSlotsOnDate(?string $date): bool
    {
        if (! $date || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }

        $now = Carbon::now(config('app.timezone'));

        try {
            $targetDate = Carbon::createFromFormat('Y-m-d', $date, config('app.timezone'))->startOfDay();
        } catch (\Throwable) {
            return false;
        }

        if ($targetDate->lt($now->copy()->startOfDay())) {
            return false;
        }

        if ($targetDate->gt($now->copy()->startOfDay())) {
            return true;
        }

        // For today: check if at least one slot is still available in the future
        foreach (static::getValidBookingSlots() as $slot) {
            if (static::isBookingTimeAvailable($date, $slot)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get configurable referral reward points.
     */
    public static function getReferralRewardPoints(): int
    {
        $val = static::get('referral_fixed_points');
        if ($val === null || $val === '') {
            $val = static::get('referral_reward_points', 200);
        }

        return (int) $val;
    }

    public static function isWelcomeBonusEnabled(): bool
    {
        return filter_var(static::get('welcome_bonus_enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    public static function isTreatmentPointsEnabled(): bool
    {
        return filter_var(static::get('treatment_points_enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    public static function getTreatmentPointMethod(): string
    {
        return (string) static::get('treatment_point_method', 'treatment_fixed');
    }

    public static function getTreatmentSpendThreshold(): int
    {
        return max(1, (int) static::get('treatment_spend_threshold', 10000));
    }

    public static function getTreatmentPointsPerThreshold(): int
    {
        return max(0, (int) static::get('treatment_points_per_threshold', 1));
    }

    /**
     * Get the dynamic point multiplier for a given membership tier (Bronze, Silver, Gold).
     */
    public static function getTierMultiplier(?string $tierName = null): float
    {
        $normalized = strtolower(trim((string) $tierName));
        if ($normalized === 'gold') {
            return max(1.0, (float) static::get('tier_multiplier_gold', 2.0));
        }
        if ($normalized === 'silver') {
            return max(1.0, (float) static::get('tier_multiplier_silver', 1.5));
        }

        return max(1.0, (float) static::get('tier_multiplier_bronze', 1.0));
    }

    /**
     * Get all tier multipliers as an associative array.
     *
     * @return array<string, float>
     */
    public static function getAllTierMultipliers(): array
    {
        return [
            'Bronze' => static::getTierMultiplier('Bronze'),
            'Silver' => static::getTierMultiplier('Silver'),
            'Gold' => static::getTierMultiplier('Gold'),
        ];
    }

    /**
     * Calculate effective cashback percentage for a membership tier when using net-spend points.
     */
    public static function getTierCashbackPercent(?string $tierName = null): ?float
    {
        if (static::getTreatmentPointMethod() !== 'net_spend') {
            return null;
        }

        $threshold = static::getTreatmentSpendThreshold();
        $pointsPerThreshold = static::getTreatmentPointsPerThreshold();
        $exchangeRate = static::getPointExchangeRate();

        if ($threshold <= 0 || $pointsPerThreshold <= 0 || $exchangeRate <= 0) {
            return null;
        }

        $multiplier = static::getTierMultiplier($tierName);

        return round((($pointsPerThreshold * $exchangeRate) / $threshold) * 100 * $multiplier, 2);
    }

    /**
     * Format effective cashback percentage label for display (e.g. "2%", "5%", "7%", "2,5%").
     */
    public static function formatTierCashbackLabel(?string $tierName = null): ?string
    {
        $percent = static::getTierCashbackPercent($tierName);
        if ($percent === null || $percent <= 0) {
            return null;
        }

        return rtrim(rtrim(number_format($percent, 2, ',', '.'), '0'), ',').'%';
    }

    /**
     * Build a patient-friendly summary sentence describing how a tier earns points.
     */
    public static function formatTierBenefitSummary(?string $tierName = null): string
    {
        $mul = static::getTierMultiplier($tierName);
        $mulLabel = rtrim(rtrim(number_format($mul, 2, '.', ''), '0'), '.').'x';
        $cashback = static::formatTierCashbackLabel($tierName);

        if ($cashback !== null) {
            return $mul > 1.0
                ? "Cashback Poin {$cashback} di setiap transaksi ({$mulLabel} lebih cepat)"
                : "Cashback Poin {$cashback} di setiap transaksi ({$mulLabel} poin standar)";
        }

        return $mul > 1.0
            ? "Perolehan poin {$mulLabel} lebih cepat di setiap transaksi"
            : "Perolehan poin standar ({$mulLabel}) di setiap transaksi";
    }

    public static function isTierRetentionEnabled(): bool
    {
        return filter_var(static::get('tier_retention_enabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    public static function getTierRetentionMonths(): int
    {
        return max(1, min(36, (int) static::get('tier_retention_months', 12)));
    }

    public static function getTierRetentionMinSpend(?string $tierName = null): int
    {
        $normalized = strtolower(trim((string) $tierName));
        if ($normalized === 'gold') {
            return max(0, (int) static::get('tier_retention_gold_min_spend', 10000000));
        }
        if ($normalized === 'silver') {
            return max(0, (int) static::get('tier_retention_silver_min_spend', 5000000));
        }

        return 0;
    }

    public static function getTierRetentionDowngradeMode(): string
    {
        $mode = strtolower(trim((string) static::get('tier_retention_downgrade_mode', 'soft')));

        return in_array($mode, ['soft', 'strict'], true) ? $mode : 'soft';
    }

    public static function getTierRetentionReminderDays(): int
    {
        return max(1, min(90, (int) static::get('tier_retention_reminder_days', 30)));
    }

    /**
     * Calculate purchase reward points using the shared treatment and product policy,
     * applying dynamic tier multiplier acceleration if tier is provided.
     */
    public static function calculateRewardPoints(float $spendAmount, ?int $fixedPoints = null, ?string $tierName = null): int
    {
        if (! static::isTreatmentPointsEnabled()) {
            return 0;
        }

        $spendAmount = max(0, $spendAmount);
        $method = static::getTreatmentPointMethod();
        $basePoints = 0;

        if ($method === 'net_spend') {
            $threshold = static::getTreatmentSpendThreshold();
            $pointsPerThreshold = static::getTreatmentPointsPerThreshold();
            if ($spendAmount > 0 && $pointsPerThreshold > 0) {
                $basePoints = (int) (floor($spendAmount / $threshold) * $pointsPerThreshold);
            }
        } elseif ($fixedPoints !== null && $fixedPoints > 0) {
            $basePoints = $fixedPoints;
        } else {
            // Fallback ratio if treatment fixed points is 0 or null
            $fallbackRatio = max(1, (int) static::get('points_per_ten_thousand', 1));
            $basePoints = (int) (floor($spendAmount / 10000) * $fallbackRatio);
        }

        if ($basePoints <= 0) {
            return 0;
        }

        $multiplier = static::getTierMultiplier($tierName);

        return (int) round($basePoints * $multiplier);
    }

    /**
     * Preserve the treatment-specific entry point for existing callers.
     */
    public static function calculateTreatmentPoints(float $spendAmount, ?int $treatmentFixedPoints = null, ?string $tierName = null): int
    {
        return static::calculateRewardPoints($spendAmount, $treatmentFixedPoints, $tierName);
    }

    public static function getWelcomeBonusPoints(): int
    {
        return max(0, (int) static::get('welcome_bonus_points', 10));
    }

    public static function isReferralEnabled(): bool
    {
        return filter_var(static::get('referral_enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    public static function isReferralRefereeEnabled(): bool
    {
        return static::isReferralEnabled() && filter_var(static::get('referral_referee_enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    public static function getReferralRefereePoints(): int
    {
        return max(0, (int) static::get('referral_referee_points', 50));
    }

    public static function getReferralRefereeTiming(): string
    {
        $timing = (string) static::get('referral_referee_timing', 'registration');

        return in_array($timing, ['registration', 'first_treatment'], true) ? $timing : 'registration';
    }

    public static function getReferralRewardFrequency(): string
    {
        $freq = (string) static::get('referral_reward_frequency', 'once');

        return in_array($freq, ['once', 'recurring'], true) ? $freq : 'once';
    }

    public static function isReferralRecurring(): bool
    {
        return static::getReferralRewardFrequency() === 'recurring';
    }

    public static function getReferralRecurringRewardMethod(): string
    {
        $method = (string) static::get('referral_recurring_reward_method', 'same_as_first');

        return in_array($method, ['same_as_first', 'fixed', 'spend'], true) ? $method : 'same_as_first';
    }

    public static function isBirthdayRewardEnabled(): bool
    {
        return filter_var(static::get('birthday_reward_enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    public static function getBirthdayRewardPoints(): int
    {
        return max(0, (int) static::get('birthday_reward_points', 100));
    }

    public static function getPointsExpiryMonths(): int
    {
        return max(1, (int) static::get('points_expiry_months', 6));
    }

    public static function isPointRedemptionEnabled(): bool
    {
        return filter_var(static::get('point_redemption_enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    public static function getPointExchangeRate(): int
    {
        return max(1, (int) static::get('point_exchange_rate', 1000));
    }

    public static function getPointMinRedeem(): int
    {
        return max(1, (int) static::get('point_min_redeem', 1));
    }

    public static function getPointMaxDiscountPercent(): int
    {
        $val = (int) static::get('point_max_discount_percent', 100);

        return max(1, min(100, $val));
    }

    /**
     * Calculate point discount safely given requested points and gross price.
     *
     * @return array{points_used: int, discount_amount: float, net_amount: float, rate: int}
     */
    public static function calculatePointDiscount(int $requestedPoints, float $grossAmount, int $userAvailablePoints = 0): array
    {
        if (! static::isPointRedemptionEnabled() || $requestedPoints <= 0 || $grossAmount <= 0) {
            return [
                'points_used' => 0,
                'discount_amount' => 0.0,
                'net_amount' => $grossAmount,
                'net_price' => $grossAmount,
                'rate' => static::getPointExchangeRate(),
            ];
        }

        $rate = static::getPointExchangeRate();
        $minPoints = static::getPointMinRedeem();
        $maxPercent = static::getPointMaxDiscountPercent();

        $maxDiscountAllowed = ($grossAmount * $maxPercent) / 100;
        $maxPointsAllowedByDiscount = (int) floor($maxDiscountAllowed / $rate);

        // Cap by user available points if provided
        $usablePoints = $userAvailablePoints > 0 ? min($requestedPoints, $userAvailablePoints) : $requestedPoints;
        $usablePoints = min($usablePoints, $maxPointsAllowedByDiscount);

        if ($usablePoints < $minPoints) {
            return [
                'points_used' => 0,
                'discount_amount' => 0.0,
                'net_amount' => $grossAmount,
                'net_price' => $grossAmount,
                'rate' => $rate,
            ];
        }

        $discountAmount = (float) ($usablePoints * $rate);
        $netAmount = max(0.0, $grossAmount - $discountAmount);

        return [
            'points_used' => $usablePoints,
            'discount_amount' => $discountAmount,
            'net_amount' => $netAmount,
            'net_price' => $netAmount,
            'rate' => $rate,
        ];
    }
}
