<?php

namespace App\Enums\Kpi;

enum SourceCode: string
{
    case DOKTER = 'DOKTER';
    case BEAUTICIAN = 'BEAUTICIAN';
    case INFUS = 'INFUS';
    case FRONT_OFFICE = 'FRONT_OFFICE';
    case ONLINE = 'ONLINE';

    public function label(): string
    {
        return match ($this) {
            self::DOKTER => 'Layanan Medis Dokter (U1)',
            self::BEAUTICIAN => 'Treatment Beautician (U2)',
            self::INFUS => 'Tindakan Infus Whitening/Immune (U2)',
            self::FRONT_OFFICE => 'Kasir / Produk OTC Front Office (U3)',
            self::ONLINE => 'Penjualan Eksternal / CS Online (U4)',
        };
    }

    public function allowedUnitCode(): string
    {
        return match ($this) {
            self::DOKTER => 'U1',
            self::BEAUTICIAN, self::INFUS => 'U2',
            self::FRONT_OFFICE => 'U3',
            self::ONLINE => 'U4',
        };
    }
}
