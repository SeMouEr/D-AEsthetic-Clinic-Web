<?php

namespace App\Models\Kpi;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiSheetApproval extends Model
{
    use HasFactory;

    protected $table = 'kpi_sheet_approvals';

    protected $fillable = [
        'period_id',
        'quarter',
        'unit_id',
        'employee_user_id',
        'agreed_by',
        'agreed_at',
        'set_by',
        'set_at',
        'note',
    ];

    protected $casts = [
        'quarter' => 'integer',
        'agreed_at' => 'datetime',
        'set_at' => 'datetime',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(KpiPeriod::class, 'period_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(KpiUnit::class, 'unit_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_user_id');
    }

    public function agreedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agreed_by');
    }

    public function setBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'set_by');
    }
}
