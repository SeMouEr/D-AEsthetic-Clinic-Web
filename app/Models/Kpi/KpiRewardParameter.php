<?php

namespace App\Models\Kpi;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiRewardParameter extends Model
{
    use HasFactory;

    protected $table = 'kpi_reward_parameters';

    protected $fillable = [
        'period_id',
        'bonus_percent_revenue',
        'bonus_percent_excess',
        'min_unit_score',
        'partial_share',
        'predicate_factors',
    ];

    protected $casts = [
        'bonus_percent_revenue' => 'decimal:4',
        'bonus_percent_excess' => 'decimal:4',
        'min_unit_score' => 'decimal:4',
        'partial_share' => 'decimal:4',
        'predicate_factors' => 'array',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(KpiPeriod::class, 'period_id');
    }
}
