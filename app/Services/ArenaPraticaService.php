<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DificuldadeQuestao;
use App\Models\Conhecimento;
use App\Models\Questao;
use Illuminate\Support\Collection;

class ArenaPraticaService
{
    /** @param array<string, mixed> $filtros */
    public function questoes(array $filtros): Collection
    {
        $query = Questao::with(['conhecimento.pai.pai.pai', 'banca']);
        if ($filtros['bancaId'] !== null) $query->where('banca_id', $filtros['bancaId']);
        if ($filtros['ano'] !== null) $query->where('ano', $filtros['ano']);

        if ($filtros['disciplinaId'] !== null) {
            $no = Conhecimento::with('filhos.filhos.filhos')->find($filtros['disciplinaId']);
            if ($no) {
                $ids = $no->nosFolhaDescendentes()->pluck('id')->all();
                $query->whereIn('conhecimento_id', $ids !== [] ? $ids : [$filtros['disciplinaId']]);
            }
        }

        if ($filtros['status'] === 'ineditas') $query->where('vezes_resolvidas', 0);
        if ($filtros['status'] === 'erradas') $query->whereColumn('vezes_acertadas', '<', 'vezes_resolvidas');
        if ($filtros['dificuldadeMinima']) {
            $rank = array_search($filtros['dificuldadeMinima']->value, ['FACIL', 'MEDIO', 'DIFICIL'], true);
            $query->whereRaw("CASE dificuldade WHEN 'FACIL' THEN 0 WHEN 'MEDIO' THEN 1 WHEN 'DIFICIL' THEN 2 ELSE 1 END >= ?", [$rank]);
        }
        if ($filtros['semelhantes']) {
            $query->withCount(['erros as erros_abertos_count' => fn ($q) => $q->where('superado', false)])
                ->orderBy('vezes_resolvidas')->orderBy('erros_abertos_count')
                ->orderByRaw("CASE dificuldade WHEN 'DIFICIL' THEN 2 WHEN 'MEDIO' THEN 1 ELSE 0 END DESC")->orderByDesc('id');
        } else {
            $query->latest();
        }

        $questoes = $query->limit(60)->get();
        return $questoes->each(fn (Questao $questao) => $questao->setAttribute('alternativas_exibicao', $questao->alternativasEmbaralhadas()));
    }
}
