<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'type',
        'description',
    ];

    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'category_item', 'category_id', 'item_id')->withTimestamps();
    }

    public function treatments(): BelongsToMany
    {
        return $this->belongsToMany(Treatment::class, 'category_item', 'category_id', 'item_id')->withTimestamps();
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_id');
    }

    public function scopeForTreatments(Builder $query): Builder
    {
        return $query->where('type', 'treatment');
    }

    public function scopeForProducts(Builder $query): Builder
    {
        return $query->where('type', 'product');
    }

    public function scopeForInventory(Builder $query): Builder
    {
        return $query->where('type', 'inventory');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('name');
    }
}
