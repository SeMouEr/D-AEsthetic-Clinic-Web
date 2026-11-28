<?php

namespace App\Models\Kpi;

use App\Enums\Kpi\Qualification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiBeauticianFactor extends Model
{
    use HasFactory;

    protected $table = 'kpi_beautician_factors';

    protected $fillable = [
        'period_id',
        'qualification',
        'treatment_factor',
        'infus_weight',
    ];

    protected $casts = [
        'qualification' => Qualification::class,
        'treatment_factor' => 'decimal:4',
        'infus_weight' => 'decimal:4',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(KpiPeriod::class, 'period_id');
    }
}
