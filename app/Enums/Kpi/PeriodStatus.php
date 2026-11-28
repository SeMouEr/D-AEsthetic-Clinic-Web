<?php

namespace App\Enums\Kpi;

enum PeriodStatus: string
{
    case DRAFT = 'draft';
    case BERJALAN = 'berjalan';
    case DITETAPKAN = 'ditetapkan';
    case ARSIP = 'arsip';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draf Rencana',
            self::BERJALAN => 'Berjalan / Aktif',
            self::DITETAPKAN => 'Ditetapkan / Terkunci',
            self::ARSIP => 'Diarsipkan',
        };
    }

    public function isLocked(): bool
    {
        return in_array($this, [self::DITETAPKAN, self::ARSIP], true);
    }
}
