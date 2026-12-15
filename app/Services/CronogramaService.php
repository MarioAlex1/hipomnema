<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EstadoDominio;
use App\Models\Conhecimento;
use App\Models\Objetivo;
use App\Models\ObjetivoItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CronogramaService
{
    /**
     * Redistribui somente folhas D0 ainda não iniciadas.
     *
     * @return array{atualizados:int,inicio:string,fim:string}
     */
    public function rebalancearAgenda(Objetivo $objetivo, ?Carbon $ate = null, int $limitePorDia = 4): array
    {
        $inicio = today();
        $fim = $ate?->copy()->startOfDay()
            ?? $objetivo->data_prova?->copy()->subDays(max(0, (int) $objetivo->dias_margem_revisao_final) + 1)
            ?? $inicio->copy()->addDays(30);

        if ($fim->lt($inicio)) {
            return ['atualizados' => 0, 'inicio' => $inicio->toDateString(), 'fim' => $fim->toDateString()];
        }

        $itens = $objetivo->itens()
            ->with('conhecimento')
            ->whereHas('conhecimento', fn ($q) => $q->folhas()->where('estado_dominio', EstadoDominio::NAO_INICIADO))
            ->orderByDesc('peso')
            ->orderBy('ordem')
            ->orderBy('id')
            ->get();

        if ($itens->isEmpty()) {
            return ['atualizados' => 0, 'inicio' => $inicio->toDateString(), 'fim' => $fim->toDateString()];
        }

        $dias = max(1, $inicio->diffInDays($fim) + 1);
        $capacidadeIdeal = max(1, (int) ceil($itens->count() / $dias));
        $limite = max(1, min(20, max($limitePorDia, $capacidadeIdeal)));

        DB::transaction(function () use ($itens, $inicio, $dias, $limite): void {
            foreach ($itens->values() as $posicao => $item) {
                $dia = min($dias - 1, intdiv($posicao, $limite));
                $item->updateQuietly(['data_planejada' => $inicio->copy()->addDays($dia)]);
            }
        });

        return [
            'atualizados' => $itens->count(),
            'inicio' => $inicio->toDateString(),
            'fim' => $fim->toDateString(),
        ];
    }

    /**
     * Replaneja somente conteúdo novo. Revisões continuam sob o motor espaçado.
     * O cursor alterna a disciplina e usa peso como frequência de seleção.
     *
     * @return array{atualizados:int,inicio:string,fim:string}
     */
    public function redistribuirNovos(Objetivo $objetivo, string $modoCarga = 'dia_livre'): array
    {
        $inicio = today();
        // A margem final é exclusiva para revisão: se a prova é em D, o
        // último dia de conteúdo novo é D - margem - 1.
        $fim = $objetivo->data_prova?->copy()->subDays(max(0, (int) $objetivo->dias_margem_revisao_final) + 1)
            ?? $inicio->copy()->addDays(30);

        $itens = $objetivo->itens()->with('conhecimento')->whereHas('conhecimento', fn ($q) => $q->folhas()->where('estado_dominio', EstadoDominio::NAO_INICIADO))->get();
        if ($itens->isEmpty()) {
            return ['atualizados' => 0, 'inicio' => $inicio->toDateString(), 'fim' => $fim->toDateString()];
        }

        // Já estamos na margem final (ou depois dela): não agendar conteúdo
        // novo para hoje, para a prova, nem deixar uma data antiga enganosa.
        if ($fim->lt($inicio)) {
            $itens->each(fn (ObjetivoItem $item) => $item->update(['data_planejada' => null]));

            return ['atualizados' => 0, 'inicio' => $inicio->toDateString(), 'fim' => $fim->toDateString()];
        }

        $pesos = $itens->groupBy(fn (ObjetivoItem $item) => $this->disciplinaId($item->conhecimento));
        $ordemDisciplinas = $pesos->keys()->sort(function ($a, $b) use ($pesos): int {
            $zeroA = $pesos[$a]->every(fn (ObjetivoItem $i) => $i->conhecimento?->estado_dominio === EstadoDominio::NAO_INICIADO);
            $zeroB = $pesos[$b]->every(fn (ObjetivoItem $i) => $i->conhecimento?->estado_dominio === EstadoDominio::NAO_INICIADO);
            if ($zeroA !== $zeroB) {
                return $zeroB <=> $zeroA;
            }
            return $pesos[$b]->sum(fn (ObjetivoItem $i) => max(1, (int) $i->peso)) <=> $pesos[$a]->sum(fn (ObjetivoItem $i) => max(1, (int) $i->peso));
        })->values();
        $porDisciplina = $pesos->map(fn (Collection $grupo) => $grupo->sortByDesc('peso')->values()->all())->all();
        $fila = [];
        $indice = 0;
        while ($ordemDisciplinas->contains(fn ($id) => ($porDisciplina[$id] ?? []) !== [])) {
            $disciplina = $ordemDisciplinas[$indice % $ordemDisciplinas->count()];
            if (($porDisciplina[$disciplina] ?? []) !== []) {
                $fila[] = array_shift($porDisciplina[$disciplina]);
            }
            $indice++;
        }

        $dias = max(1, $inicio->diffInDays($fim) + 1);
        $limite = $modoCarga === 'dia_trabalho' ? 2 : 4;
        DB::transaction(function () use ($fila, $inicio, $dias, $limite): void {
            foreach ($fila as $posicao => $item) {
                $dia = min($dias - 1, intdiv($posicao, $limite));
                $item->data_planejada = $inicio->copy()->addDays($dia);
                $item->save();
            }
        });

        return ['atualizados' => count($fila), 'inicio' => $inicio->toDateString(), 'fim' => $fim->toDateString()];
    }

    private function disciplinaId(?Conhecimento $conhecimento): int
    {
        $atual = $conhecimento;
        $anterior = $conhecimento;
        while ($atual?->pai) {
            $anterior = $atual;
            $atual = $atual->pai;
        }

        return (int) ($atual?->id ?? $anterior?->id ?? 0);
    }
}
