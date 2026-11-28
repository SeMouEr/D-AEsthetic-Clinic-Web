<?php

namespace App\Models\Kpi;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiPeriodParameter extends Model
{
    use HasFactory;

    protected $table = 'kpi_period_parameters';

    protected $fillable = [
        'period_id',
        'key',
        'value',
        'note',
        'is_example',
    ];

    protected $casts = [
        'value' => 'decimal:4',
        'is_example' => 'boolean',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(KpiPeriod::class, 'period_id');
    }
}
