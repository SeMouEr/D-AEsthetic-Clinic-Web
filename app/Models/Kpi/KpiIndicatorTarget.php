<?php

namespace App\Models\Kpi;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiIndicatorTarget extends Model
{
    use HasFactory;

    protected $table = 'kpi_indicator_targets';

    protected $fillable = [
        'indicator_id',
        'quarter',
        'mode',
        'value',
        'link_indicator_id',
        'derived_key',
    ];

    protected $casts = [
        'quarter' => 'integer',
        'value' => 'decimal:4',
    ];

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(KpiIndicator::class, 'indicator_id');
    }

    public function linkIndicator(): BelongsTo
    {
        return $this->belongsTo(KpiIndicator::class, 'link_indicator_id');
    }
}
