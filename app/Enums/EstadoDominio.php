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
            self::NAO_INICIADO => 'bg-slate-100 text-slate-600 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
            self::ESTUDADO     => 'bg-sky-50 text-sky-700 border border-sky-200/80 dark:bg-sky-500/15 dark:text-sky-300 dark:border-sky-500/30',
            self::REVISADO     => 'bg-amber-50 text-amber-700 border border-amber-200/80 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30',
            self::CONSOLIDADO  => 'bg-violet-50 text-violet-700 border border-violet-200/80 dark:bg-violet-500/15 dark:text-violet-300 dark:border-violet-500/30',
            self::DOMINADO     => 'bg-emerald-50 text-emerald-700 border border-emerald-200/80 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30',
        };
    }
}
