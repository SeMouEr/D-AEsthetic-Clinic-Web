<?php

namespace App\Models\Kpi;

use App\Enums\Kpi\PeriodStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class KpiPeriod extends Model
{
    use HasFactory;

    protected $table = 'kpi_periods';

    protected $fillable = [
        'year',
        'label',
        'active_quarter',
        'status',
        'locked_at',
        'set_by',
        'set_at',
    ];

    protected $casts = [
        'year' => 'integer',
        'active_quarter' => 'integer',
        'status' => PeriodStatus::class,
        'locked_at' => 'datetime',
        'set_at' => 'datetime',
    ];

    public function parameters(): HasMany
    {
        return $this->hasMany(KpiPeriodParameter::class, 'period_id');
    }

    public function indicators(): HasMany
    {
        return $this->hasMany(KpiIndicator::class, 'period_id');
    }

    public function distributionShares(): HasMany
    {
        return $this->hasMany(KpiDistributionShare::class, 'period_id');
    }

    public function beauticianFactors(): HasMany
    {
        return $this->hasMany(KpiBeauticianFactor::class, 'period_id');
    }

    public function rewardParameters(): HasOne
    {
        return $this->hasOne(KpiRewardParameter::class, 'period_id');
    }

    public function rewardPositions(): HasMany
    {
        return $this->hasMany(KpiRewardPosition::class, 'period_id');
    }

    public function rewardOverrides(): HasMany
    {
        return $this->hasMany(KpiRewardOverride::class, 'period_id');
    }

    public function revenueEntries(): HasMany
    {
        return $this->hasMany(KpiRevenueEntry::class, 'period_id');
    }

    public function sheetApprovals(): HasMany
    {
        return $this->hasMany(KpiSheetApproval::class, 'period_id');
    }

    public function setter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'set_by');
    }

    public function isLocked(): bool
    {
        return $this->status?->isLocked() ?? false;
    }
}
