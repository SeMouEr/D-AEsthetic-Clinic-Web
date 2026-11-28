<?php

namespace App\Enums\Kpi;

enum Qualification: string
{
    case NON_MEDIS = 'non_medis';
    case PERAWAT = 'perawat';
    case BIDAN = 'bidan';
    case PERAWAT_BIDAN = 'perawat_bidan';

    public function label(): string
    {
        return match ($this) {
            self::NON_MEDIS => 'Non-medis',
            self::PERAWAT => 'Perawat',
            self::BIDAN => 'Bidan',
            self::PERAWAT_BIDAN => 'Perawat / Bidan',
        };
    }

    public function isMedical(): bool
    {
        return in_array($this, [self::PERAWAT, self::BIDAN, self::PERAWAT_BIDAN], true);
    }

    /**
     * Normalize qualification into the indicator qualification_scope value.
     */
    public function indicatorScope(): string
    {
        return $this->isMedical()
            ? self::PERAWAT_BIDAN->value
            : self::NON_MEDIS->value;
    }

    /**
     * All enum backing values treated as medical personnel (Perawat/Bidan).
     *
     * @return array<int, string>
     */
    public static function medicalValues(): array
    {
        return [
            self::PERAWAT->value,
            self::BIDAN->value,
            self::PERAWAT_BIDAN->value,
        ];
    }
}
