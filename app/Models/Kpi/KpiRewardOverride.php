<?php

namespace App\Models\Kpi;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiRewardOverride extends Model
{
    use HasFactory;

    protected $table = 'kpi_reward_overrides';

    protected $fillable = [
        'period_id',
        'quarter',
        'employee_user_id',
        'unit_id',
        'type',
        'reason',
        'set_by',
    ];

    protected $casts = [
        'quarter' => 'integer',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(KpiPeriod::class, 'period_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_user_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(KpiUnit::class, 'unit_id');
    }

    public function setter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'set_by');
    }
}
