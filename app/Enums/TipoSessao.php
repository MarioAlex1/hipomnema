<?php

declare(strict_types=1);

namespace App\Enums;

enum TipoSessao: string
{
    case TEORIA = 'TEORIA';
    case REVISAO_ATIVA = 'REVISAO_ATIVA';
    case QUESTOES = 'QUESTOES';

    public function label(): string
    {
        return match ($this) {
            self::TEORIA => 'Teoria (D0 → D1)',
            self::REVISAO_ATIVA => 'Revisão ativa',
            self::QUESTOES => 'Bateria de questões',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::TEORIA => 'bg-sky-50 text-sky-700 border border-sky-200',
            self::REVISAO_ATIVA => 'bg-violet-50 text-violet-700 border border-violet-200',
            self::QUESTOES => 'bg-blue-50 text-blue-700 border border-blue-200',
        };
    }
}
