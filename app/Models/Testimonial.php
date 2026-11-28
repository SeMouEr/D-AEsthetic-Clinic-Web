<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

class Testimonial extends Content
{
    protected static function booted(): void
    {
        static::addGlobalScope('testimonial', function (Builder $builder) {
            $builder->where('type', 'testimonial');
        });

        static::creating(function (Content $content) {
            $content->type = 'testimonial';
        });
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('is_published', false);
    }

    public function getCustomerNameAttribute(): string
    {
        return $this->title;
    }

    public function getPublicNameAttribute(): string
    {
        if (! $this->is_name_masked) {
            return $this->title;
        }

        return collect(preg_split('/\s+/', trim($this->title), -1, PREG_SPLIT_NO_EMPTY))
            ->map(function (string $part): string {
                if (mb_strlen($part) <= 1) {
                    return $part;
                }

                return mb_substr($part, 0, 1).''.str_repeat('*', max(2, mb_strlen($part) - 1));
            })
            ->implode(' ');
    }

    public function getTreatmentNameAttribute(): ?string
    {
        return $this->category;
    }

    public function getSourceLabelAttribute(): string
    {
        return match ($this->source) {
            'admin' => 'Input Admin',
            'public' => 'Pengunjung Website',
            'member' => 'Member',
            default => 'Data Lama',
        };
    }

    public function approve(): bool
    {
        return $this->update([
            'is_published' => true,
            'published_at' => now(),
        ]);
    }

    public function reject(): bool
    {
        return $this->update([
            'is_published' => false,
        ]);
    }
}
