<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    use HasFactory;

    protected $table = 'items';

    protected $fillable = [
        'category_id',
        'type', // treatment, product
        'inventory_type', // retail, treatment_material, operational
        'name',
        'sku',
        'slug',
        'description',
        'benefits',
        'image_url',
        'normal_price',
        'promo_price',
        'promo_start',
        'promo_end',
        'duration_minutes',
        'staff_type',
        'downtime',
        'suitable_for',
        'frequency',
        'stock',
        'unit', // Syringe, Ampul, Vial, Pcs, Kotak, Pouch, etc.
        'min_stock_alert',
        'size',
        'points_earned',
        'is_featured',
        'status',
    ];

    protected $casts = [
        'benefits' => 'array',
        'normal_price' => 'decimal:2',
        'promo_price' => 'decimal:2',
        'promo_start' => 'date',
        'promo_end' => 'date',
        'duration_minutes' => 'integer',
        'stock' => 'integer',
        'min_stock_alert' => 'integer',
        'points_earned' => 'integer',
        'is_featured' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_item', 'item_id', 'category_id')->withTimestamps();
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'item_id');
    }

    public function scopeTreatments(Builder $query): Builder
    {
        return $query->where('type', 'treatment');
    }

    public function scopeProducts(Builder $query): Builder
    {
        return $query->where('type', 'product');
    }

    public function hasActivePromo(): bool
    {
        if (empty($this->promo_price) || $this->promo_price <= 0) {
            return false;
        }

        $today = Carbon::today();

        if ($this->promo_start && $this->promo_start->startOfDay()->isAfter($today)) {
            return false;
        }

        if ($this->promo_end && $this->promo_end->endOfDay()->isBefore($today)) {
            return false;
        }

        return true;
    }

    public function getPointsAttribute(): int
    {
        return Setting::calculateRewardPoints(
            (float) $this->effective_price,
            (int) ($this->attributes['points_earned'] ?? 0)
        );
    }

    public function getEffectivePriceAttribute(): float
    {
        return $this->hasActivePromo() ? (float) $this->promo_price : (float) $this->normal_price;
    }

    public function getPriceAttribute(): float
    {
        return $this->effective_price;
    }

    public function getHasPromoAttribute(): bool
    {
        return $this->hasActivePromo();
    }

    public function isTreatment(): bool
    {
        return $this->type === 'treatment';
    }

    public function isProduct(): bool
    {
        return $this->type === 'product';
    }

    public function batches(): HasMany
    {
        return $this->hasMany(ItemBatch::class, 'item_id')
            ->orderByRaw('expired_date IS NULL, expired_date ASC')
            ->orderBy('id', 'asc');
    }

    public function activeBatches(): HasMany
    {
        return $this->hasMany(ItemBatch::class, 'item_id')
            ->where('stock', '>', 0)
            ->where('status', 'active')
            ->orderByRaw('expired_date IS NULL, expired_date ASC')
            ->orderBy('id', 'asc');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class, 'item_id')->latest();
    }

    public function getEarliestExpiringBatchAttribute(): ?ItemBatch
    {
        $today = Carbon::today()->toDateString();

        return $this->activeBatches()
            ->where(function (Builder $q) use ($today) {
                $q->whereNull('expired_date')
                    ->orWhere('expired_date', '>=', $today);
            })
            ->first();
    }

    /**
     * @return array{batch_id: int, batch_code: string, stock: int, expired_date: string, text: string}|null
     */
    public function getFefoRecommendationAttribute(): ?array
    {
        $batch = $this->earliest_expiring_batch;
        if (! $batch) {
            return null;
        }

        $unitLabel = $this->unit ?: 'Pcs';
        $edText = $batch->expired_date ? $batch->formatted_expired_date : 'Tidak ada ED';

        return [
            'batch_id' => $batch->id,
            'batch_code' => $batch->batch_code,
            'stock' => (int) $batch->stock,
            'expired_date' => $edText,
            'text' => "Prioritas FEFO: Batch {$batch->batch_code} (Exp: {$edText}) - Sisa {$batch->stock} {$unitLabel}",
        ];
    }

    public function isRetail(): bool
    {
        return ($this->inventory_type ?? 'retail') === 'retail';
    }

    public function isTreatmentMaterial(): bool
    {
        return ($this->inventory_type ?? '') === 'treatment_material';
    }

    public function isOperational(): bool
    {
        return ($this->inventory_type ?? '') === 'operational';
    }

    public function getInventoryTypeLabelAttribute(): string
    {
        return match ($this->inventory_type) {
            'treatment_material' => 'Bahan Treatment Medis',
            'operational' => 'Alat Operasional (BHP)',
            default => 'Produk Skincare (Retail)',
        };
    }

    /**
     * Strip non-digit formatting (e.g. "150.000") from currency inputs.
     */
    public static function sanitizeCurrencyInput(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', (string) $value);

        return $digits !== '' ? $digits : null;
    }

    /**
     * Calculate default reward points from a product's normal price using active loyalty policy.
     */
    public static function calculateDefaultRewardPoints(float $normalPrice): int
    {
        $threshold = max(1, Setting::getTreatmentSpendThreshold());
        $ptsPerThreshold = max(1, Setting::getTreatmentPointsPerThreshold());

        return (int) (floor($normalPrice / $threshold) * $ptsPerThreshold);
    }

    /**
     * Parse newline-delimited or array benefit items into a clean list.
     *
     * @return array<int, string>
     */
    public static function parseBenefitsInput(mixed $benefits): array
    {
        if (is_array($benefits)) {
            return array_values(array_filter(array_map('trim', $benefits)));
        }

        if (is_string($benefits)) {
            return array_values(array_filter(array_map('trim', explode("\n", $benefits))));
        }

        return [];
    }
}
