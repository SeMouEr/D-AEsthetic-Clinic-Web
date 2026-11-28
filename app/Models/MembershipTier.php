<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MembershipTier extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'badge_color',
        'min_lifetime_points',
        'discount_percentage',
        'perks',
        'description',
    ];

    protected $casts = [
        'perks' => 'array',
        'min_lifetime_points' => 'integer',
        'discount_percentage' => 'float',
    ];

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function getPointMultiplierAttribute(): float
    {
        return Setting::getTierMultiplier($this->name);
    }

    public function __toString(): string
    {
        return $this->name ?? '';
    }
}
