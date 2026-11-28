<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'slug', 'description', 'rules', 'image_path', 'image_url', 'event_start', 'event_end',
        'location', 'button_text', 'registration_required', 'is_active', 'is_featured', 'is_archived',
    ];

    protected $casts = [
        'event_start' => 'datetime', 'event_end' => 'datetime',
        'registration_required' => 'boolean', 'is_active' => 'boolean', 'is_featured' => 'boolean', 'is_archived' => 'boolean',
    ];

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function attendees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'event_registrations')->withPivot(['status', 'registered_at', 'notes'])->withTimestamps();
    }

    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'event_items', 'event_id', 'item_id');
    }

    public function treatments(): BelongsToMany
    {
        return $this->belongsToMany(Treatment::class, 'event_items', 'event_id', 'item_id');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'event_items', 'event_id', 'item_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_archived', false)->where(function (Builder $builder): void {
            $builder->whereNull('event_end')->orWhere('event_end', '>=', Carbon::now());
        });
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->active()->where('is_featured', true);
    }

    public function isUpcoming(): bool
    {
        return $this->event_start->isFuture();
    }

    public function isFinished(): bool
    {
        return ($this->event_end ?: $this->event_start)->isPast();
    }

    public function getImageAttribute(): ?string
    {
        if ($this->image_path) {
            return str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')
                ? $this->image_path
                : url('/storage/'.ltrim($this->image_path, '/'));
        }

        return $this->image_url;
    }
}
