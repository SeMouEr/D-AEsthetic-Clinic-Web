<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

class Faq extends Content
{
    /**
     * Return the FAQ categories available to administrators and visitors.
     *
     * @return array<int, string>
     */
    public static function categories(): array
    {
        return ['Umum', 'Booking', 'Treatment', 'Membership & Poin', 'Produk & Skincare'];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('faq', function (Builder $builder) {
            $builder->where('type', 'faq');
        });

        static::creating(function (Content $content) {
            $content->type = 'faq';
        });
    }

    // Accessor aliases for backward compatibility
    public function getQuestionAttribute(): ?string
    {
        return $this->title;
    }

    public function setQuestionAttribute(string $value): void
    {
        $this->attributes['title'] = $value;
    }

    public function getAnswerAttribute(): ?string
    {
        return $this->body;
    }

    public function setAnswerAttribute(string $value): void
    {
        $this->attributes['body'] = $value;
    }
}
