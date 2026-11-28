<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Content extends Model
{
    use HasFactory;

    protected $table = 'contents';

    protected $fillable = [
        'type', // testimonial, gallery, faq
        'title',
        'is_name_masked',
        'slug',
        'category',
        'source',
        'is_treatment_verified',
        'testimonial_at',
        'treatment_id',
        'excerpt',
        'body',
        'image_url',
        'rating',
        'author_id',
        'sort_order',
        'is_featured',
        'is_published',
        'published_at',
    ];

    protected $casts = [
        'rating' => 'integer',
        'is_treatment_verified' => 'boolean',
        'testimonial_at' => 'datetime',
        'sort_order' => 'integer',
        'is_featured' => 'boolean',
        'is_published' => 'boolean',
        'is_name_masked' => 'boolean',
        'published_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Content $content) {
            if (empty($content->slug) && ! empty($content->title) && $content->type === 'gallery') {
                $baseSlug = Str::slug($content->title);
                $slug = $baseSlug;
                $counter = 1;
                while (static::where('slug', $slug)->exists()) {
                    $slug = "{$baseSlug}-{$counter}";
                    $counter++;
                }
                $content->slug = $slug;
            }
        });
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function treatment(): BelongsTo
    {
        return $this->belongsTo(Treatment::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('is_published', false);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeTestimonials(Builder $query): Builder
    {
        return $query->where('type', 'testimonial');
    }

    public function scopeGallery(Builder $query): Builder
    {
        return $query->where('type', 'gallery');
    }

    public function scopeFaqs(Builder $query): Builder
    {
        return $query->where('type', 'faq');
    }
}
