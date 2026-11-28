<?php

namespace App\Enums\Kpi;

enum IndicatorScope: string
{
    case CLINIC = 'clinic';
    case UNIT = 'unit';
    case INDIVIDUAL = 'individual';

    public function label(): string
    {
        return match ($this) {
            self::CLINIC => 'Klinik',
            self::UNIT => 'Unit',
            self::INDIVIDUAL => 'Individu',
        };
    }
}
