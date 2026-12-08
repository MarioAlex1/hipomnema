<?php

declare(strict_types=1);

namespace App\Enums;

enum DificuldadeQuestao: string
{
    case FACIL = 'FACIL';
    case MEDIO = 'MEDIO';
    case DIFICIL = 'DIFICIL';

    public function label(): string
    {
        return match ($this) {
            self::FACIL => 'Fácil',
            self::MEDIO => 'Médio',
            self::DIFICIL => 'Difícil',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::FACIL => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
            self::MEDIO => 'bg-amber-50 text-amber-700 border border-amber-200',
            self::DIFICIL => 'bg-rose-50 text-rose-700 border border-rose-200',
        };
    }
}
