<?php

namespace App\Enums\Kpi;

enum Nature: string
{
    case CUMULATIVE = 'cumulative';
    case PER_PERIOD = 'per_period';

    public function label(): string
    {
        return match ($this) {
            self::CUMULATIVE => 'Kumulatif (Total s.d. TW ini)',
            self::PER_PERIOD => 'Per Periode (Hanya TW ini)',
        };
    }
}
