<?php

declare(strict_types=1);

namespace App\Enums;

enum OrigemStatus: string
{
    case SEED = 'SEED';
    case IMPORTACAO = 'IMPORTACAO';
    case USUARIO = 'USUARIO';
    case REVISAO = 'REVISAO';

    public function label(): string
    {
        return match ($this) {
            self::SEED => 'Base inicial',
            self::IMPORTACAO => 'Importação',
            self::USUARIO => 'Estudo real',
            self::REVISAO => 'Revisão real',
        };
    }
}
