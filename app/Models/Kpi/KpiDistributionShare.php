<?php

namespace App\Models\Kpi;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiDistributionShare extends Model
{
    use HasFactory;

    protected $table = 'kpi_distribution_shares';

    protected $fillable = [
        'period_id',
        'clinic_indicator_id',
        'unit_indicator_id',
        'share_percent',
        'is_remainder',
    ];

    protected $casts = [
        'share_percent' => 'decimal:4',
        'is_remainder' => 'boolean',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(KpiPeriod::class, 'period_id');
    }

    public function clinicIndicator(): BelongsTo
    {
        return $this->belongsTo(KpiIndicator::class, 'clinic_indicator_id');
    }

    public function unitIndicator(): BelongsTo
    {
        return $this->belongsTo(KpiIndicator::class, 'unit_indicator_id');
    }
}
