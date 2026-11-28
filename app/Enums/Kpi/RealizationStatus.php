<?php

namespace App\Enums\Kpi;

enum RealizationStatus: string
{
    case DRAFT = 'draft';
    case DIAJUKAN = 'diajukan';
    case TERVERIFIKASI = 'terverifikasi';
    case DITOLAK = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draf',
            self::DIAJUKAN => 'Diajukan',
            self::TERVERIFIKASI => 'Terverifikasi',
            self::DITOLAK => 'Ditolak',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::DRAFT => 'bg-surface-muted text-text-secondary border-border-default',
            self::DIAJUKAN => 'bg-status-warning/10 text-status-warning border-status-warning/30',
            self::TERVERIFIKASI => 'bg-status-success/10 text-status-success border-status-success/30',
            self::DITOLAK => 'bg-status-danger/10 text-status-danger border-status-danger/30',
        };
    }
}
