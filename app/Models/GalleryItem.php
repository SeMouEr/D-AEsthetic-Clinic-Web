<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

class GalleryItem extends Content
{
    protected static function booted(): void
    {
        static::addGlobalScope('gallery', function (Builder $builder) {
            $builder->where('type', 'gallery');
        });

        static::creating(function (Content $content) {
            $content->type = 'gallery';
        });
    }
}
