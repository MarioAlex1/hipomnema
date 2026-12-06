<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EstadoDominio;
use App\Models\Conhecimento;
use App\Models\Flashcard;
use App\Models\Objetivo;
use App\Models\RegistroErro;
use App\Models\SessaoPratica;

class DiagnosticoService
{
    public function resumoDashboard(?Objetivo $objetivo): array
    {
        $diasParaProva = $objetivo?->data_prova
            ? (int) today()->diffInDays($objetivo->data_prova, false)
            : null;

        $totalItensEdital = $objetivo ? $objetivo->itens()->count() : 0;

        $itensDominados = $objetivo
            ? $objetivo->itens()
                ->whereHas('conhecimento', fn ($q) => $q->whereIn('estado_dominio', [
                    EstadoDominio::CONSOLIDADO,
                    EstadoDominio::DOMINADO,
                ]))
                ->count()
            : 0;

        $progressoEdital = $totalItensEdital > 0
            ? round(($itensDominados / $totalItensEdital) * 100, 1)
            : 0.0;

        return [
            'dias_para_prova'   => $diasParaProva,
            'progresso_edital'  => $progressoEdital,
            'itens_concluidos'  => $itensDominados,
            'total_itens'       => $totalItensEdital,
            'revisoes_hoje'     => Conhecimento::revisaoVencida()->count(),
            'flashcards_hoje'   => Flashcard::whereDate('proxima_revisao', '<=', today())->count(),
            'erros_pendentes'   => RegistroErro::where('superado', false)->count(),
            'minutos_hoje'      => (int) SessaoPratica::whereDate('data_pratica', today())->sum('minutos_liquidos'),
        ];
    }
}