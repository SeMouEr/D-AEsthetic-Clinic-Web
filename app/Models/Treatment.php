<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class Treatment extends Item
{
    public const MAX_FEATURED = 8;

    protected static function booted(): void
    {
        static::addGlobalScope('treatment', function (Builder $builder) {
            $builder->where('type', 'treatment');
        });

        static::creating(function (Item $item) {
            $item->type = 'treatment';
            if (empty($item->slug) && ! empty($item->name)) {
                $baseSlug = Str::slug($item->name);
                $slug = $baseSlug;
                $counter = 1;
                while (Item::where('slug', $slug)->exists()) {
                    $slug = "{$baseSlug}-{$counter}";
                    $counter++;
                }
                $item->slug = $slug;
            }
        });
    }

    /**
     * Scope query to only active treatments.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope query to archived treatments.
     */
    public function scopeArchived(Builder $query): Builder
    {
        return $query->where('status', 'archived');
    }

    /**
     * Scope query to featured treatments.
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * Determine if treatment currently has an active promo discount.
     */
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

    /**
     * Effective price taking promo into account.
     */
    public function getEffectivePriceAttribute(): float
    {
        return $this->hasActivePromo() ? (float) $this->promo_price : (float) $this->normal_price;
    }

    /**
     * Frontend compatibility: price alias.
     */
    public function getPriceAttribute(): float
    {
        return $this->effective_price;
    }

    /**
     * Frontend compatibility: original price when promo is active.
     */
    public function getPriceOriginalAttribute(): ?float
    {
        return $this->hasActivePromo() ? (float) $this->normal_price : null;
    }

    /**
     * Formatted duration string.
     */
    public function getDurationAttribute(): string
    {
        return "{$this->duration_minutes} menit";
    }

    /**
     * Loyalty points alias, dynamically calculated based on active policy.
     */
    public function getPointsAttribute(): int
    {
        return Setting::calculateRewardPoints($this->effective_price, (int) ($this->attributes['points_earned'] ?? 0));
    }

    /**
     * Calculate points dynamically for a specific spend amount.
     */
    public function calculatePoints(?float $customPrice = null): int
    {
        $price = $customPrice !== null ? $customPrice : $this->effective_price;

        return Setting::calculateRewardPoints($price, (int) ($this->attributes['points_earned'] ?? 0));
    }

    /**
     * Category name accessor (joins multiple category names if present).
     */
    public function getCategoryNameAttribute(): string
    {
        if ($this->relationLoaded('categories') && $this->categories->isNotEmpty()) {
            return $this->categories->pluck('name')->join(', ');
        }

        return $this->category?->name ?? 'Treatment';
    }

    /**
     * Category names list accessor.
     *
     * @return array<int, string>
     */
    public function getCategoryNamesAttribute(): array
    {
        if ($this->relationLoaded('categories') && $this->categories->isNotEmpty()) {
            return $this->categories->pluck('name')->toArray();
        }

        return $this->category?->name ? [$this->category->name] : [];
    }

    /**
     * Resolves the displayable image URL.
     */
    public function getImageAttribute(): string
    {
        if (! empty($this->image_url)) {
            if (str_starts_with($this->image_url, 'http://') || str_starts_with($this->image_url, 'https://') || str_starts_with($this->image_url, '/')) {
                return $this->image_url;
            }

            return url('/storage/'.ltrim($this->image_url, '/'));
        }

        return asset('images/placeholder/treatment.jpg');
    }

    /**
     * Frontend compatibility: images array.
     */
    public function getImagesAttribute(): array
    {
        return [$this->image];
    }

    /**
     * Details text fallback.
     */
    public function getDetailsAttribute(): ?string
    {
        return $this->description;
    }

    /**
     * Short summary of description.
     */
    public function getShortDescriptionAttribute(): string
    {
        return Str::limit(strip_tags($this->description ?? ''), 120);
    }
}
