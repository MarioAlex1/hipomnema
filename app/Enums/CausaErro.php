<?php

declare(strict_types=1);

namespace App\Enums;

enum CausaErro: string
{
    case LACUNA_TEORICA = 'LACUNA_TEORICA';
    case PEGADINHA_BANCA = 'PEGADINHA_BANCA';
    case ATENCAO = 'ATENCAO';

    public function label(): string
    {
        return match ($this) {
            self::LACUNA_TEORICA => 'Lacuna Teórica',
            self::PEGADINHA_BANCA => 'Pegadinha da Banca',
            self::ATENCAO => 'Atenção / Leitura',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::LACUNA_TEORICA  => 'bg-rose-100 text-rose-700',
            self::PEGADINHA_BANCA => 'bg-purple-100 text-purple-700',
            self::ATENCAO         => 'bg-amber-100 text-amber-700',
        };
    }
}
