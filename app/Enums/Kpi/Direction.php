<?php

namespace App\Enums\Kpi;

enum Direction: string
{
    case HIGHER = 'higher';
    case LOWER = 'lower';

    public function label(): string
    {
        return match ($this) {
            self::HIGHER => 'Semakin Tinggi Semakin Baik (Maximize)',
            self::LOWER => 'Semakin Rendah Semakin Baik (Minimize)',
        };
    }
}
