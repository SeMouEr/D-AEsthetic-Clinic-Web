<?php

namespace App\Models\Kpi;

use App\Enums\Kpi\RealizationStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiRealization extends Model
{
    use HasFactory;

    protected $table = 'kpi_realizations';

    protected $fillable = [
        'indicator_id',
        'employee_user_id',
        'quarter',
        'value',
        'status',
        'input_by',
        'submitted_at',
        'verified_by',
        'verified_at',
        'reject_reason',
        'notes',
        'evidence_url',
    ];

    protected $casts = [
        'quarter' => 'integer',
        'value' => 'decimal:4',
        'status' => RealizationStatus::class,
        'submitted_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(KpiIndicator::class, 'indicator_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_user_id');
    }

    public function inputter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'input_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
