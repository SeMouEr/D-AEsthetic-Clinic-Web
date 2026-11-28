<?php

namespace App\Models;

use App\Services\LoyaltyPointService;
use App\Support\TransactionCodeGenerator;
use App\Support\WhatsAppHelper;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    use HasFactory;

    protected $table = 'bookings';

    protected $fillable = [
        'booking_code',
        'user_id',
        'guest_name',
        'guest_phone',
        'guest_email',
        'item_id',
        'team_member_id',
        'booking_date',
        'booking_time',
        'duration_minutes',
        'room_name',
        'status',
        'gross_price',
        'price',
        'points_used',
        'point_discount_amount',
        'point_rate_snapshot',
        'customer_notes',
        'before_photo_path',
        'after_photo_path',
        'health_notes',
        'cancellation_reason',
        'cancellation_status',
        'rejection_reason',
        'points_earned',
        'reschedule_requested_date',
        'reschedule_requested_time',
        'reschedule_reason',
        'reschedule_status',
        'payment_status',
        'payment_method',
        'transaction_code',
        'paid_at',
        'payment_notes',
    ];

    protected $casts = [
        'booking_date' => 'date',
        'reschedule_requested_date' => 'date',
        'duration_minutes' => 'integer',
        'gross_price' => 'decimal:2',
        'price' => 'decimal:2',
        'points_used' => 'integer',
        'point_discount_amount' => 'decimal:2',
        'point_rate_snapshot' => 'integer',
        'points_earned' => 'integer',
        'paid_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    public function treatment(): BelongsTo
    {
        return $this->belongsTo(Treatment::class, 'item_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class, 'booking_id');
    }

    public function getTreatmentsSummaryAttribute(): string
    {
        if ($this->relationLoaded('items') && $this->items->isNotEmpty()) {
            return $this->items->pluck('item_name_snapshot')->join(', ');
        }

        return $this->treatment?->name ?? 'Treatment Medis';
    }

    public function teamMember(): BelongsTo
    {
        return $this->belongsTo(TeamMember::class);
    }

    // Scopes
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeConfirmed(Builder $query): Builder
    {
        return $query->where('status', 'confirmed');
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', 'completed');
    }

    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('booking_date', Carbon::today());
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->whereIn('status', ['pending', 'confirmed']);
    }

    public function scopeHistory(Builder $query): Builder
    {
        return $query->whereIn('status', ['completed', 'rejected']);
    }

    // Accessors for UI Compatibility
    public function getCustomerNameAttribute(): string
    {
        return $this->user?->name ?? $this->guest_name ?? 'Pasien Tamu';
    }

    public function getCustomerPhoneAttribute(): string
    {
        return $this->user?->phone ?: ($this->guest_phone ?: '-');
    }

    public function getCustomerEmailAttribute(): ?string
    {
        return $this->user?->email ?? $this->guest_email;
    }

    public function getCustomerTypeAttribute(): string
    {
        return $this->user ? 'Member' : 'Guest';
    }

    public function getCodeAttribute(): string
    {
        return $this->booking_code;
    }

    public function getCustomerAttribute(): string
    {
        return $this->customer_name;
    }

    public function getPhoneAttribute(): string
    {
        return $this->customer_phone;
    }

    public function getEmailAttribute(): ?string
    {
        return $this->customer_email;
    }

    public function getTypeAttribute(): string
    {
        return $this->customer_type;
    }

    public function getAmountAttribute(): string
    {
        return 'Rp '.number_format($this->price, 0, ',', '.');
    }

    public function getGrossAmountAttribute(): float
    {
        return (float) ($this->gross_price ?: $this->price);
    }

    public function getFormattedGrossAmountAttribute(): string
    {
        return 'Rp '.number_format($this->gross_amount, 0, ',', '.');
    }

    public function getDiscountAmountAttribute(): string
    {
        return 'Rp '.number_format((float) $this->point_discount_amount, 0, ',', '.');
    }

    public function hasPointDiscount(): bool
    {
        return $this->points_used > 0 && (float) $this->point_discount_amount > 0;
    }

    public function getFormattedDateAttribute(): string
    {
        return $this->booking_date ? $this->booking_date->translatedFormat('d M Y') : '-';
    }

    public function getDateAttribute(): string
    {
        return $this->formatted_date;
    }

    public function getTimeAttribute(): string
    {
        return (string) $this->booking_time;
    }

    public function getDoctorAttribute(): string
    {
        return $this->teamMember?->name ?? 'dr. Ummi Hani';
    }

    public function getStaffAttribute(): string
    {
        return $this->doctor;
    }

    public function getRoomAttribute(): string
    {
        return $this->room_name ?? 'Ruang Perawatan Umum';
    }

    public function getPaymentAttribute(): string
    {
        return ucfirst((string) $this->payment_status);
    }

    public function getPaymentStatusAttribute(): string
    {
        return ucfirst(strtolower((string) ($this->attributes['payment_status'] ?? 'unpaid')));
    }

    public function getPaymentMethodAttribute(): string
    {
        return $this->attributes['payment_method'] ?? 'Kasir Klinik (Tunai/QRIS)';
    }

    public function getPointsEarnedAttribute(?int $value): int
    {
        return (int) ($value ?? 0);
    }

    public function getCustomerNoteAttribute(): ?string
    {
        return $this->customer_notes;
    }

    public function getTreatmentNameAttribute(): string
    {
        return $this->treatment?->name ?? 'Treatment Medis';
    }

    public function getDurationAttribute(): string
    {
        return $this->duration_minutes ? "{$this->duration_minutes} menit" : '45-60 menit';
    }

    public function getRejectionReasonAttribute(): ?string
    {
        return $this->attributes['rejection_reason'] ?? null;
    }

    public function getCancellationReasonAttribute(): ?string
    {
        return $this->attributes['cancellation_reason'] ?? null;
    }

    public function getImageAttribute(): string
    {
        return $this->treatment?->image ?? asset('images/placeholders/treatment.svg');
    }

    public function isPaid(): bool
    {
        return strtolower((string) $this->payment_status) === 'paid';
    }

    public function isRefunded(): bool
    {
        return strtolower((string) $this->payment_status) === 'refunded';
    }

    public function hasPendingReschedule(): bool
    {
        return $this->reschedule_status === 'pending';
    }

    public function hasPendingCancellation(): bool
    {
        return $this->cancellation_status === 'pending';
    }

    public function getWhatsAppClinicUrlAttribute(): string
    {
        return WhatsAppHelper::customerBookingConfirmation($this);
    }

    public function getWhatsAppCustomerUrlAttribute(): string
    {
        return WhatsAppHelper::adminConfirmToCustomer($this);
    }

    public function getWhatsAppRejectUrlAttribute(): string
    {
        return WhatsAppHelper::adminRejectToCustomer($this);
    }

    /**
     * Generate unique unified transaction code: TRX-YYYYMMDD-XXXX.
     */
    public static function generateBookingCode(): string
    {
        return TransactionCodeGenerator::generateNext();
    }

    /**
     * All POS Orders ever associated with this booking (including refunded ones).
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'booking_id');
    }

    /**
     * Latest associated POS Order if booking was checked out through cashier.
     */
    public function order(): HasOne
    {
        return $this->hasOne(Order::class, 'booking_id')->latestOfMany('id');
    }

    public function hasOrder(): bool
    {
        return $this->order()->exists();
    }

    public function hasActiveOrder(): bool
    {
        return $this->orders()
            ->whereRaw('LOWER(payment_status) != ?', ['refunded'])
            ->exists();
    }

    /**
     * Award loyalty points to user when booking is completed, record point_transactions, and check tier.
     *
     * @return array{awarded: bool, points: int, upgraded_tier: ?MembershipTier}
     */
    public function awardLoyaltyPoints(string $actor = 'System Auto'): array
    {
        return app(LoyaltyPointService::class)->awardTreatmentPoints($this, $actor);
    }
}
