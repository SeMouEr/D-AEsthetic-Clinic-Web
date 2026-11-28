<?php

namespace App\Models\Kpi;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KpiUnit extends Model
{
    use HasFactory;

    protected $table = 'kpi_units';

    protected $fillable = [
        'code',
        'name',
        'head_title',
        'sort',
        'is_active',
        'has_individuals',
        'duties',
    ];

    protected $casts = [
        'sort' => 'integer',
        'is_active' => 'boolean',
        'has_individuals' => 'boolean',
        'duties' => 'array',
    ];

    public function profiles(): HasMany
    {
        return $this->hasMany(KpiEmployeeProfile::class, 'unit_id');
    }

    public function indicators(): HasMany
    {
        return $this->hasMany(KpiIndicator::class, 'unit_id');
    }

    public function rewardPositions(): HasMany
    {
        return $this->hasMany(KpiRewardPosition::class, 'unit_id');
    }

    public function revenueEntries(): HasMany
    {
        return $this->hasMany(KpiRevenueEntry::class, 'unit_id');
    }
}
