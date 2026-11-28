<?php

namespace App\Models\Kpi;

use App\Enums\Kpi\SourceCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiRevenueEntry extends Model
{
    use HasFactory;

    protected $table = 'kpi_revenue_entries';

    protected $fillable = [
        'period_id',
        'month',
        'source_code',
        'amount_idr',
        'unit_id',
        'input_by',
        'notes',
    ];

    protected $casts = [
        'month' => 'integer',
        'source_code' => SourceCode::class,
        'amount_idr' => 'integer',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(KpiPeriod::class, 'period_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(KpiUnit::class, 'unit_id');
    }

    public function inputter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'input_by');
    }
}
