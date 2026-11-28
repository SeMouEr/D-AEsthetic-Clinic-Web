<?php

namespace App\Models\Kpi;

use App\Enums\Kpi\Qualification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KpiEmployeeProfile extends Model
{
    use HasFactory;

    protected $table = 'kpi_employee_profiles';

    protected $fillable = [
        'user_id',
        'unit_id',
        'position',
        'qualification',
        'is_unit_head',
        'reward_position_id',
        'is_active',
    ];

    protected $casts = [
        'qualification' => Qualification::class,
        'is_unit_head' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(KpiUnit::class, 'unit_id');
    }

    public function rewardPosition(): BelongsTo
    {
        return $this->belongsTo(KpiRewardPosition::class, 'reward_position_id');
    }

    public function realizations(): HasMany
    {
        return $this->hasMany(KpiRealization::class, 'employee_user_id', 'user_id');
    }
}
