<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Str;

class Product extends Item
{
    protected $appends = ['image'];

    protected static function booted(): void
    {
        static::addGlobalScope('product', function (Builder $builder) {
            $builder->where('type', 'product')
                ->where(function (Builder $q) {
                    $q->whereNull('inventory_type')->orWhere('inventory_type', 'retail');
                });
        });

        static::creating(function (Item $item) {
            $item->type = 'product';
            $item->inventory_type = $item->inventory_type ?: 'retail';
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

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->where('status', 'archived');
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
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

    public function getEffectivePriceAttribute(): float
    {
        return $this->hasActivePromo() ? (float) $this->promo_price : (float) $this->normal_price;
    }

    public function getPriceAttribute(): float
    {
        return $this->effective_price;
    }

    public function setPriceAttribute($value): void
    {
        $this->attributes['normal_price'] = $value;
    }

    public function getPriceOriginalAttribute(): ?float
    {
        return $this->hasActivePromo() ? (float) $this->normal_price : null;
    }

    public function getCategoryNameAttribute(): string
    {
        return $this->category?->name ?? 'Skincare';
    }

    protected function image(): Attribute
    {
        return Attribute::make(
            get: function (?string $value, array $attributes): string {
                $path = $attributes['image_url'] ?? '';
                if (empty($path)) {
                    return asset('images/placeholder/product.jpg');
                }
                if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                    return $path;
                }
                if (str_starts_with($path, 'images/') || str_starts_with($path, '/images/')) {
                    return asset(ltrim($path, '/'));
                }

                return asset('storage/'.$path);
            }
        );
    }
}
