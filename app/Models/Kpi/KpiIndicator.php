<?php

namespace App\Models\Kpi;

use App\Enums\Kpi\Direction;
use App\Enums\Kpi\IndicatorScope;
use App\Enums\Kpi\Nature;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KpiIndicator extends Model
{
    use HasFactory;

    protected $table = 'kpi_indicators';

    protected $fillable = [
        'period_id',
        'scope',
        'unit_id',
        'qualification_scope',
        'perspective',
        'number',
        'name',
        'source',
        'uom',
        'nature',
        'direction',
        'weight',
        'explanation',
        'supports_clinic_numbers',
        'mutual_group',
        'aggregation',
        'is_summable_to_clinic',
        'sort',
        'is_active',
        'is_example',
    ];

    protected $casts = [
        'scope' => IndicatorScope::class,
        'nature' => Nature::class,
        'direction' => Direction::class,
        'weight' => 'decimal:4',
        'supports_clinic_numbers' => 'array',
        'is_summable_to_clinic' => 'boolean',
        'is_active' => 'boolean',
        'is_example' => 'boolean',
        'sort' => 'integer',
        'number' => 'integer',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(KpiPeriod::class, 'period_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(KpiUnit::class, 'unit_id');
    }

    public function targets(): HasMany
    {
        return $this->hasMany(KpiIndicatorTarget::class, 'indicator_id');
    }

    public function realizations(): HasMany
    {
        return $this->hasMany(KpiRealization::class, 'indicator_id');
    }

    public function distributionSharesAsClinic(): HasMany
    {
        return $this->hasMany(KpiDistributionShare::class, 'clinic_indicator_id');
    }

    public function distributionSharesAsUnit(): HasMany
    {
        return $this->hasMany(KpiDistributionShare::class, 'unit_indicator_id');
    }

    public function isAutoSyncedUnitRevenue(?string $unitCode = null): bool
    {
        if ($this->scope !== IndicatorScope::UNIT) {
            return false;
        }

        $code = $unitCode ?? $this->unit?->code;

        return match ($code) {
            'U1', 'U3', 'U4' => (int) $this->number === 1,
            'U2' => in_array((int) $this->number, [1, 2], true),
            default => false,
        };
    }

    public function autoSyncedSourceCode(?string $unitCode = null): ?string
    {
        if (! $this->isAutoSyncedUnitRevenue($unitCode)) {
            return null;
        }

        $code = $unitCode ?? $this->unit?->code;

        return match ($code) {
            'U1' => 'DOKTER',
            'U2' => (int) $this->number === 1 ? 'BEAUTICIAN' : 'INFUS',
            'U3' => 'FRONT_OFFICE',
            'U4' => 'ONLINE',
            default => null,
        };
    }
}
