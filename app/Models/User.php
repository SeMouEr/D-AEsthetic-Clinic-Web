<?php

namespace App\Models;

use App\Models\Kpi\KpiEmployeeProfile;
use Illuminate\Auth\Passwords\CanResetPassword as CanResetPasswordTrait;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class User extends Authenticatable implements CanResetPassword
{
    use CanResetPasswordTrait, HasFactory, Notifiable;

    public const ROLE_OWNER = 'owner';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_CUSTOMER = 'customer';

    public const ROLE_KARYAWAN = 'karyawan';

    public const ROLES = [
        self::ROLE_OWNER,
        self::ROLE_ADMIN,
        self::ROLE_CUSTOMER,
        self::ROLE_KARYAWAN,
    ];

    protected $attributes = [
        'status' => 'active',
        'role' => self::ROLE_CUSTOMER,
    ];

    protected $fillable = [
        'name',
        'email',
        'phone',
        'role',
        'avatar_url',
        'status',
        'birthdate',
        'gender',
        'must_change_password',
        'address',
        'occupation',
        'skin_type',
        'skin_condition',
        'complaint',
        'allergy',
        'medical_history',
        'current_medication',
        'member_id',
        'membership_tier_id',
        'tier_period_started_at',
        'tier_expires_at',
        'available_points',
        'lifetime_points',
        'points_expire_at',
        'last_qualifying_activity_at',
        'joined_at',
        'referral_code',
        'referred_by_id',
        'referral_status',
        'referral_reward_awarded_at',
        'clinical_notes',
        'internal_notes',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'birthdate' => 'date',
            'must_change_password' => 'boolean',
            'joined_at' => 'datetime',
            'available_points' => 'integer',
            'lifetime_points' => 'integer',
            'points_expire_at' => 'datetime',
            'tier_period_started_at' => 'datetime',
            'tier_expires_at' => 'datetime',
            'last_qualifying_activity_at' => 'datetime',
            'referral_reward_awarded_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if ($user->role === self::ROLE_CUSTOMER) {
                // Ensure Bronze membership tier if not set
                if (empty($user->membership_tier_id)) {
                    $bronzeTier = MembershipTier::where('name', 'Bronze')->first()
                        ?? MembershipTier::orderBy('min_lifetime_points', 'asc')->first()
                        ?? MembershipTier::create([
                            'name' => 'Bronze',
                            'badge_color' => 'amber',
                            'min_lifetime_points' => 0,
                            'discount_percentage' => 0.00,
                            'perks' => ['Welcome bonus 10 poin', 'Tukar poin langsung jadi potongan transaksi kasir'],
                            'description' => 'Tier awal untuk setiap anggota baru D\'AEsthetic Clinic.',
                        ]);

                    $user->membership_tier_id = $bronzeTier->id;
                }

                // Ensure unique Member ID if not set
                if (empty($user->member_id)) {
                    $user->member_id = static::generateUniqueMemberId();
                }

                // Ensure unique Referral Code if not set
                if (empty($user->referral_code)) {
                    $user->referral_code = static::generateUniqueReferralCode();
                }

                // Default points
                if ($user->available_points === null) {
                    $user->available_points = 0;
                }
                if ($user->lifetime_points === null) {
                    $user->lifetime_points = 0;
                }
                if (empty($user->joined_at)) {
                    $user->joined_at = now();
                }
                if (empty($user->points_expire_at)) {
                    $expiryMonths = Setting::getPointsExpiryMonths();
                    $user->points_expire_at = now()->addMonthsNoOverflow($expiryMonths);
                }
            }
        });
    }

    public static function generateUniqueMemberId(): string
    {
        do {
            $memberId = 'DAE-M-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT);
        } while (static::where('member_id', $memberId)->exists());

        return $memberId;
    }

    public static function generateUniqueReferralCode(): string
    {
        do {
            $code = 'DAE-'.strtoupper(Str::random(6));
        } while (static::where('referral_code', $code)->exists());

        return $code;
    }

    /**
     * Check user's lifetime points against membership tiers and upgrade if eligible.
     */
    public function checkAndUpgradeTier(): ?MembershipTier
    {
        $currentTier = $this->membershipTier ?? $this->tier;
        $lifetime = (int) $this->lifetime_points;

        $eligibleTier = MembershipTier::where('min_lifetime_points', '<=', $lifetime)
            ->orderBy('min_lifetime_points', 'desc')
            ->first();

        if ($eligibleTier && (! $currentTier || $eligibleTier->min_lifetime_points > ($currentTier->min_lifetime_points ?? 0))) {
            $this->membership_tier_id = $eligibleTier->id;
            if (Setting::isTierRetentionEnabled() && (int) $eligibleTier->min_lifetime_points > 0) {
                $now = now();
                $this->tier_period_started_at = $now;
                $this->tier_expires_at = $now->copy()->addMonthsNoOverflow(Setting::getTierRetentionMonths());
            }
            $this->save();

            return $eligibleTier;
        }

        return null;
    }

    /**
     * Recalculate user's tier based on current lifetime points (supports downgrade on refund/clawback).
     */
    public function recalculateTier(): ?MembershipTier
    {
        $lifetime = (int) $this->lifetime_points;

        $eligibleTier = MembershipTier::where('min_lifetime_points', '<=', $lifetime)
            ->orderBy('min_lifetime_points', 'desc')
            ->first();

        if ($eligibleTier && $this->membership_tier_id !== $eligibleTier->id) {
            $this->membership_tier_id = $eligibleTier->id;
            if ((int) $eligibleTier->min_lifetime_points <= 0) {
                $this->tier_period_started_at = null;
                $this->tier_expires_at = null;
            } elseif (Setting::isTierRetentionEnabled()) {
                $now = now();
                $this->tier_period_started_at = $now;
                $this->tier_expires_at = $now->copy()->addMonthsNoOverflow(Setting::getTierRetentionMonths());
            }
            $this->save();

            return $eligibleTier;
        }

        return null;
    }

    public function tier(): BelongsTo
    {
        return $this->belongsTo(MembershipTier::class, 'membership_tier_id');
    }

    public function membershipTier(): BelongsTo
    {
        return $this->belongsTo(MembershipTier::class, 'membership_tier_id');
    }

    public function referredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by_id');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(User::class, 'referred_by_id');
    }

    public function pointTransactions(): HasMany
    {
        return $this->hasMany(PointTransaction::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function testimonials(): HasMany
    {
        return $this->hasMany(Testimonial::class, 'author_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function eventRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isCustomer(): bool
    {
        return $this->role === self::ROLE_CUSTOMER;
    }

    public function isKaryawan(): bool
    {
        return $this->role === self::ROLE_KARYAWAN;
    }

    /**
     * Relasi ke profil karyawan KPI (dibuat di Sesi 2).
     */
    public function kpiProfile(): HasOne
    {
        return $this->hasOne(KpiEmployeeProfile::class, 'user_id');
    }

    /**
     * Get the resolved URL for the user's avatar.
     */
    public function getAvatarAttribute(): ?string
    {
        if (! empty($this->avatar_url)) {
            if (str_starts_with($this->avatar_url, 'http://') || str_starts_with($this->avatar_url, 'https://')) {
                return $this->avatar_url;
            }

            return asset('storage/'.$this->avatar_url);
        }

        return null;
    }

    // UI & Component Compatibility Accessors
    public function getAvailablePointsAttribute(): int
    {
        return (int) ($this->attributes['available_points'] ?? 0);
    }

    public function getLifetimePointsAttribute(): int
    {
        return (int) ($this->attributes['lifetime_points'] ?? 0);
    }

    public function getReferralCodeAttribute(): string
    {
        return (string) ($this->attributes['referral_code'] ?? '');
    }

    public function getFullNameAttribute(): string
    {
        return $this->name;
    }

    public function getFirstNameAttribute(): string
    {
        return explode(' ', trim($this->name))[0];
    }

    public function getTierNameAttribute(): string
    {
        return $this->membershipTier?->name ?? 'Bronze';
    }

    public function getPointMultiplierAttribute(): float
    {
        return Setting::getTierMultiplier($this->tier_name);
    }

    public function getMemberIdFormattedAttribute(): string
    {
        return $this->member_id ?? '-';
    }

    public function getJoinDateAttribute(): string
    {
        $date = $this->joined_at ?? $this->created_at;

        return $date ? $date->translatedFormat('F Y') : '-';
    }

    public function getPointsExpireFormattedAttribute(): ?string
    {
        return $this->points_expire_at ? $this->points_expire_at->translatedFormat('d M Y') : null;
    }

    public function getPointsExpireFullAttribute(): ?string
    {
        return $this->points_expire_at ? $this->points_expire_at->translatedFormat('d F Y') : null;
    }

    public function getDaysUntilPointsExpireAttribute(): ?int
    {
        if (! $this->points_expire_at) {
            return null;
        }

        return (int) max(0, ceil(now()->diffInDays($this->points_expire_at, false)));
    }

    public function getIsPointsExpiringSoonAttribute(): bool
    {
        if (! $this->points_expire_at || $this->available_points <= 0) {
            return false;
        }

        return $this->points_expire_at->isFuture() && now()->diffInDays($this->points_expire_at) <= 30;
    }

    public function getReferralPointsEarnedAttribute(): int
    {
        return (int) $this->pointTransactions()
            ->whereIn('type', ['referral', 'referral_reward'])
            ->where('direction', 'credit')
            ->sum('amount');
    }

    public function getReferralNominalEarnedAttribute(): int
    {
        $rate = (int) Setting::get('point_conversion_rate', 1000);

        return $this->referral_points_earned * $rate;
    }

    /**
     * Retrieve active registered members formatted for admin POS and booking selectors.
     *
     * @return Collection<int, array{id: int, name: string, phone: string, email: string|null, member_id: string, tier: string, available_points: int}>
     */
    public static function registeredMembersForSelection(?int $includeUserId = null): Collection
    {
        return static::where('role', self::ROLE_CUSTOMER)
            ->where('status', 'active')
            ->where(function ($query) use ($includeUserId): void {
                $query->where(function ($sub): void {
                    $sub->where('name', 'not like', '%admin%')
                        ->where('email', 'not like', '%admin%');
                });

                if ($includeUserId) {
                    $query->orWhere('id', $includeUserId);
                }
            })
            ->with('membershipTier')
            ->orderBy('name')
            ->get()
            ->map(function (self $user): array {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone ?? '-',
                    'email' => $user->email,
                    'member_id' => $user->member_id ?? 'MBR-'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT),
                    'tier' => $user->membershipTier?->name ?? 'Bronze',
                    'available_points' => (int) $user->available_points,
                ];
            })
            ->values();
    }
}
