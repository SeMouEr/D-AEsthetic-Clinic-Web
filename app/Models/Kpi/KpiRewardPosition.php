<?php

namespace App\Models\Kpi;

use App\Enums\Kpi\Qualification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KpiRewardPosition extends Model
{
    use HasFactory;

    protected $table = 'kpi_reward_positions';

    protected $fillable = [
        'period_id',
        'code',
        'title',
        'unit_id',
        'qualification',
        'allowance_cap_idr',
        'bonus_points',
    ];

    protected $casts = [
        'allowance_cap_idr' => 'integer',
        'bonus_points' => 'decimal:2',
        'qualification' => Qualification::class,
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(KpiPeriod::class, 'period_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(KpiUnit::class, 'unit_id');
    }

    public function profiles(): HasMany
    {
        return $this->hasMany(KpiEmployeeProfile::class, 'reward_position_id');
    }
}
