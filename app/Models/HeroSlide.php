<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HeroSlide extends Model
{
    use HasFactory;

    protected $table = 'hero_slides';

    protected $fillable = [
        'badge',
        'title',
        'subtitle',
        'description',
        'image_path',
        'original_image_path',
        'cta_text',
        'cta_link',
        'secondary_cta_text',
        'secondary_cta_link',
        'promo_badge',
        'trust_badges',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_active' => 'boolean',
        'trust_badges' => 'array',
    ];

    /**
     * Get image URL regardless of storage or external URL.
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::make(
            get: function (?string $value, array $attributes): string {
                $path = $attributes['image_path'] ?? '';
                if (empty($path)) {
                    return asset('images/hero/slide-1.jpg');
                }

                if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                    if (str_contains($path, 'drive.google.com')) {
                        if (preg_match('/\/d\/([a-zA-Z0-9_-]+)/', $path, $matches) || preg_match('/id=([a-zA-Z0-9_-]+)/', $path, $matches)) {
                            return 'https://drive.google.com/thumbnail?id='.$matches[1].'&sz=w1600';
                        }
                    }

                    return $path;
                }

                if (str_starts_with($path, 'images/') || str_starts_with($path, '/images/')) {
                    return asset(ltrim($path, '/'));
                }

                return asset('storage/'.$path);
            }
        );
    }

    /**
     * Get the original source image URL used for re-editing the crop.
     */
    protected function originalImageUrl(): Attribute
    {
        return Attribute::get(function (?string $value, array $attributes): ?string {
            $path = $attributes['original_image_path'] ?? '';

            if (empty($path)) {
                return null;
            }

            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                return $path;
            }

            return asset('storage/'.ltrim($path, '/'));
        });
    }

    /**
     * Scope for active slides only.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for ordered slides.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order', 'asc')->orderBy('id', 'asc');
    }
}
