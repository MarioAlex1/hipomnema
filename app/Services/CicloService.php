<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EstadoDominio;
use App\Models\CicloBloco;
use App\Models\Conhecimento;
use App\Models\Objetivo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CicloService
{
    public function blocoAtual(Objetivo $objetivo): ?CicloBloco
    {
        return $objetivo->cicloBlocos()
            ->with('conhecimento.pai')
            ->where('concluido_na_volta', false)
            ->orderBy('ordem')
            ->first();
    }

    public function reconciliarBlocosComQuestoesRespondidas(Objetivo $objetivo): void
    {
        $blocosPendentes = CicloBloco::with('conhecimento')
            ->where('objetivo_id', $objetivo->id)
            ->where('concluido_na_volta', false)
            ->get();

        if ($blocosPendentes->isEmpty()) {
            return;
        }

        $idsParaConcluir = [];
        foreach ($blocosPendentes as $bloco) {
            $inicioVolta = $bloco->volta_iniciada_em ?? $bloco->created_at;
            if (! $inicioVolta || ! $bloco->conhecimento) {
                continue;
            }

            $folhas = $bloco->conhecimento->nosFolhaDescendentes();
            $todasComQuestaoNaVolta = $folhas->isNotEmpty()
                && $folhas->every(fn (Conhecimento $folha) => $this->possuiQuestaoNaVolta($folha, $inicioVolta));

            if ($todasComQuestaoNaVolta) {
                $idsParaConcluir[] = $bloco->id;
            }
        }

        if ($idsParaConcluir !== []) {
            CicloBloco::whereIn('id', $idsParaConcluir)
                ->where('concluido_na_volta', false)
                ->update(['concluido_na_volta' => true]);
        }
    }

    public function concluirBlocosAposResponderQuestao(Objetivo $objetivo, Conhecimento $conhecimento): void
    {
        $idsHierarquia = [];
        $visitados = [];
        $atual = $conhecimento;
        while ($atual && ! isset($visitados[$atual->id])) {
            $visitados[$atual->id] = true;
            $idsHierarquia[] = $atual->id;
            $atual = $atual->pai;
        }

        DB::transaction(function () use ($objetivo, $idsHierarquia, $conhecimento): void {
            $blocosPendentes = CicloBloco::with('conhecimento')
                ->where('objetivo_id', $objetivo->id)
                ->whereIn('conhecimento_id', $idsHierarquia)
                ->where('concluido_na_volta', false)
                ->lockForUpdate()
                ->get();

            foreach ($blocosPendentes as $bloco) {
                $inicioVolta = $bloco->volta_iniciada_em ?? $bloco->created_at;
                if (! $inicioVolta || ! $bloco->conhecimento) {
                    continue;
                }

                $folhas = $bloco->conhecimento->nosFolhaDescendentes();
                $todasComQuestaoNaVolta = $folhas->isNotEmpty() && $folhas->every(
                    fn (Conhecimento $folha) => $folha->id === $conhecimento->id
                        || $this->possuiQuestaoNaVolta($folha, $inicioVolta)
                );

                if ($todasComQuestaoNaVolta) {
                    $bloco->update(['concluido_na_volta' => true]);
                }
            }
        });
    }

    private function possuiQuestaoNaVolta(Conhecimento $conhecimento, Carbon $inicioVolta): bool
    {
        return $conhecimento->questoes()
            ->where('vezes_resolvidas', '>', 0)
            ->where('ultima_resposta_em', '>=', $inicioVolta)
            ->exists()
            || $conhecimento->sessoes()
                ->where('total_questoes', '>', 0)
                ->where('created_at', '>=', $inicioVolta)
                ->exists();
    }

    /**
     * Retorna todos os blocos pendentes da volta/dia atual em ordem.
     *
     * @return Collection<int, CicloBloco>
     */
    public function blocosPendentes(Objetivo $objetivo): Collection
    {
        return $objetivo->cicloBlocos()
            ->with('conhecimento.pai')
            ->where('concluido_na_volta', false)
            ->orderBy('ordem')
            ->get();
    }

    /**
     * Monta o ciclo com os 4 próximos blocos priorizando a data planejada
     * e intercalando disciplinas para favorecer a prática intercalada.
     */
    public function sincronizarComCronograma(Objetivo $objetivo, int $limite = 4): void
    {
        $itensPendentes = $objetivo->itens()
            ->with('conhecimento.pai')
            ->whereHas('conhecimento', fn ($q) => $q->folhas()->where('estado_dominio', EstadoDominio::NAO_INICIADO))
            ->orderByRaw('CASE WHEN data_planejada IS NULL THEN 1 ELSE 0 END')
            ->orderBy('data_planejada')
            ->orderBy('ordem')
            ->limit($limite * 2)
            ->get();

        $selecionados = $this->intercalarPorDisciplina(
            $itensPendentes->take($limite)->values(),
            fn ($item) => $this->disciplinaRaizId($item->conhecimento)
        );

        DB::transaction(function () use ($objetivo, $selecionados, $limite): void {
            CicloBloco::where('objetivo_id', $objetivo->id)->delete();

            if ($selecionados->isNotEmpty()) {
                foreach ($selecionados as $idx => $item) {
                    $conhecimento = $item->conhecimento;
                    $isEspecifico = str_starts_with($conhecimento?->pai?->titulo ?? '', 'Específicos');
                    $minutosMeta = ($isEspecifico || ($item->peso ?? 0) >= 4) ? 75 : 60;

                    CicloBloco::create([
                        'objetivo_id'        => $objetivo->id,
                        'conhecimento_id'    => $item->conhecimento_id,
                        'ordem'              => $idx + 1,
                        'minutos_meta'       => $minutosMeta,
                        'minutos_feitos'     => 0,
                        'concluido_na_volta' => false,
                    ]);
                }

                return;
            }

            // Fallback de consolidação: todos iniciados -> usa as 4 revisões mais urgentes intercaladas (apenas nós-folha)
            $revisoes = Conhecimento::with('pai')
                ->folhas()
                ->orderByRaw('CASE WHEN proxima_revisao IS NULL THEN 1 ELSE 0 END')
                ->orderBy('proxima_revisao')
                ->orderBy('intervalo_dias')
                ->limit($limite)
                ->get();

            $revisoesIntercaladas = $this->intercalarPorDisciplina(
                $revisoes,
                fn (Conhecimento $c) => $this->disciplinaRaizId($c)
            );

            foreach ($revisoesIntercaladas as $idx => $conhecimento) {
                CicloBloco::create([
                    'objetivo_id'        => $objetivo->id,
                    'conhecimento_id'    => $conhecimento->id,
                    'ordem'              => $idx + 1,
                    'minutos_meta'       => 45,
                    'minutos_feitos'     => 0,
                    'concluido_na_volta' => false,
                ]);
            }
        });
    }

    /**
     * Reordena preservando prioridade cronológica, mas evitando blocos
     * consecutivos da mesma disciplina quando há alternativa disponível.
     */
    private function intercalarPorDisciplina(Collection $itens, callable $grupoFn): Collection
    {
        $restantes = $itens->values()->all();
        $resultado = [];
        $ultimoGrupo = null;

        while ($restantes !== []) {
            $contagens = [];
            foreach ($restantes as $item) {
                $g = $grupoFn($item);
                $contagens[$g] = ($contagens[$g] ?? 0) + 1;
            }

            $escolhidoIdx = 0;
            if ($ultimoGrupo !== null) {
                $melhorScore = -1;
                foreach ($restantes as $idx => $item) {
                    $g = $grupoFn($item);
                    if ($g !== $ultimoGrupo && $contagens[$g] > $melhorScore) {
                        $melhorScore = $contagens[$g];
                        $escolhidoIdx = $idx;
                    }
                }
            }

            $escolhido = $restantes[$escolhidoIdx];
            array_splice($restantes, $escolhidoIdx, 1);

            $resultado[] = $escolhido;
            $ultimoGrupo = $grupoFn($escolhido);
        }

        return collect($resultado);
    }

    /**
     * Agrupa folhas pela disciplina (nível 2), mesmo quando a árvore possui
     * Tópico e Subtema entre a folha e a disciplina.
     */
    private function disciplinaRaizId(?Conhecimento $conhecimento): int
    {
        if (! $conhecimento) {
            return 0;
        }

        $atual = $conhecimento;
        $anterior = $conhecimento;
        $visitados = [];
        while ($atual->parent_id !== null && ! isset($visitados[$atual->id])) {
            $visitados[$atual->id] = true;
            $pai = $atual->relationLoaded('pai') ? $atual->pai : $atual->pai()->first();
            if (! $pai) {
                break;
            }
            $anterior = $atual;
            $atual = $pai;
            if ($atual->parent_id === null) {
                return $anterior->id;
            }
        }

        return $atual->id;
    }

    public function registrarMinutos(CicloBloco $bloco, int $minutos, bool $concluirBloco = false): void
    {
        if ($minutos <= 0 && ! $concluirBloco) {
            return;
        }

        DB::transaction(function () use ($bloco, $minutos, $concluirBloco): void {
            $blocoAtualizado = CicloBloco::lockForUpdate()->findOrFail($bloco->id);
            if ($minutos > 0) {
                $blocoAtualizado->minutos_feitos += $minutos;
            }

            if ($concluirBloco) {
                $blocoAtualizado->concluido_na_volta = true;
            }

            $blocoAtualizado->save();

            // RN05: Atualiza apenas o bloco concluído; demais blocos pendentes
            // permanecem disponíveis na fila de Hoje até serem executados ou a volta ser reiniciada.
        });
    }

    /**
     * Retira o bloco atual da volta e ocupa sua posição com o próximo conteúdo
     * novo do cronograma. Assim, pular não reduz a volta nem deixa um buraco.
     */
    public function substituirBloco(CicloBloco $bloco): ?CicloBloco
    {
        return DB::transaction(function () use ($bloco): ?CicloBloco {
            $blocoAtual = CicloBloco::lockForUpdate()->findOrFail($bloco->id);
            $idsNoCiclo = CicloBloco::where('objetivo_id', $blocoAtual->objetivo_id)
                ->where('id', '!=', $blocoAtual->id)
                ->pluck('conhecimento_id');

            $proximo = Objetivo::findOrFail($blocoAtual->objetivo_id)->itens()
                ->with('conhecimento.pai')
                ->whereNotIn('conhecimento_id', $idsNoCiclo)
                ->where('conhecimento_id', '!=', $blocoAtual->conhecimento_id)
                ->whereHas('conhecimento', fn ($q) => $q->folhas()->where('estado_dominio', EstadoDominio::NAO_INICIADO))
                ->orderByRaw('CASE WHEN data_planejada IS NULL THEN 1 ELSE 0 END')
                ->orderBy('data_planejada')
                ->orderBy('ordem')
                ->first();

            if (! $proximo) {
                // Sem conteúdo novo disponível, o item não deve continuar
                // prendendo a posição do ciclo indefinidamente.
                $blocoAtual->delete();
                return null;
            }

            $conhecimento = $proximo->conhecimento;
            $blocoAtual->update([
                'conhecimento_id'    => $conhecimento->id,
                'minutos_feitos'     => 0,
                'concluido_na_volta' => false,
                'volta_iniciada_em'  => now(),
            ]);

            return $blocoAtual->fresh('conhecimento.pai');
        });
    }
}
