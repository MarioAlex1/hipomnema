<?php

declare(strict_types=1);

namespace App\Enums;

enum CausaErro: string
{
    case LACUNA_TEORICA = 'LACUNA_TEORICA';
    case INTERPRETACAO = 'INTERPRETACAO';
    case PEGADINHA_BANCA = 'PEGADINHA_BANCA';
    case ATENCAO = 'ATENCAO';

    public function label(): string
    {
        return match ($this) {
            self::LACUNA_TEORICA => 'Lacuna Teórica',
            self::INTERPRETACAO => 'Interpretação',
            self::PEGADINHA_BANCA => 'Pegadinha Banca',
            self::ATENCAO => 'Atenção',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::LACUNA_TEORICA  => 'bg-rose-100 text-rose-700',
            self::INTERPRETACAO   => 'bg-orange-100 text-orange-700',
            self::PEGADINHA_BANCA => 'bg-purple-100 text-purple-700',
            self::ATENCAO         => 'bg-amber-100 text-amber-700',
        };
    }
}
