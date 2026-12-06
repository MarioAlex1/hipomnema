<?php

declare(strict_types=1);

namespace App\Enums;

enum EstadoDominio: string
{
    case NAO_INICIADO = 'NAO_INICIADO';
    case ESTUDADO     = 'ESTUDADO';
    case REVISADO     = 'REVISADO';
    case CONSOLIDADO  = 'CONSOLIDADO';
    case DOMINADO     = 'DOMINADO';

    public function label(): string
    {
        return match ($this) {
            self::NAO_INICIADO => 'Não Iniciado',
            self::ESTUDADO     => 'Estudado',
            self::REVISADO     => 'Revisado',
            self::CONSOLIDADO  => 'Consolidado',
            self::DOMINADO     => 'Dominado',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::NAO_INICIADO => 'bg-slate-100 text-slate-600',
            self::ESTUDADO     => 'bg-sky-100 text-sky-700',
            self::REVISADO     => 'bg-amber-100 text-amber-700',
            self::CONSOLIDADO  => 'bg-indigo-100 text-indigo-700',
            self::DOMINADO     => 'bg-emerald-100 text-emerald-700',
        };
    }
}
