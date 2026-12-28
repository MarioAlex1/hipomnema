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
     * Monta o ciclo com até $limite blocos. Primeiro entram os tópicos novos
     * do edital; quando eles acabam, o espaço restante é ocupado pelas
     * revisões vencidas. Assim o ciclo continua útil depois de zerar o edital.
     *
     * @return array{limite:int, novos:int, revisoes:int, total:int, sem_conteudo:bool}
     */
    public function sincronizarComCronograma(Objetivo $objetivo, int $limite = 4): array
    {
        $limite = max(1, min(4, $limite));
        $itensPendentes = $objetivo->itens()
            ->with('conhecimento.pai')
            ->whereHas('conhecimento', fn ($q) => $q->folhas()->where('estado_dominio', EstadoDominio::NAO_INICIADO))
            ->orderByRaw('CASE WHEN data_planejada IS NULL THEN 1 ELSE 0 END')
            ->orderBy('data_planejada')
            ->orderBy('ordem')
            ->get();

        $novosSelecionados = $this->intercalarPorDisciplina(
            $itensPendentes,
            fn ($item) => $this->disciplinaRaizId($item->conhecimento)
        )->take($limite)->values();

        $idsNovos = $novosSelecionados->pluck('conhecimento_id');
        $revisoesRestantes = collect();
        if ($novosSelecionados->count() < $limite) {
            $revisoesRestantes = Conhecimento::with('pai')
                ->revisaoVencida()
                ->when($idsNovos->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $idsNovos))
                ->orderBy('proxima_revisao')
                ->orderBy('intervalo_dias')
                ->limit($limite - $novosSelecionados->count())
                ->get();
        }

        $selecionados = $novosSelecionados->concat($revisoesRestantes)->values();

        DB::transaction(function () use ($objetivo, $selecionados): void {
            CicloBloco::where('objetivo_id', $objetivo->id)->delete();

            if ($selecionados->isNotEmpty()) {
                foreach ($selecionados as $idx => $item) {
                    $ehRevisao = $item instanceof Conhecimento;
                    $conhecimento = $ehRevisao ? $item : $item->conhecimento;
                    $isEspecifico = str_starts_with($conhecimento?->pai?->titulo ?? '', 'Específicos');
                    $minutosMeta = $ehRevisao ? 45 : (($isEspecifico || ($item->peso ?? 0) >= 4) ? 75 : 60);

                    CicloBloco::create([
                        'objetivo_id'        => $objetivo->id,
                        'conhecimento_id'    => $conhecimento->id,
                        'ordem'              => $idx + 1,
                        'minutos_meta'       => $minutosMeta,
                        'minutos_feitos'     => 0,
                        'concluido_na_volta' => false,
                    ]);
                }
            }
        });

        return [
            'limite'       => $limite,
            'novos'        => $novosSelecionados->count(),
            'revisoes'     => $revisoesRestantes->count(),
            'total'        => $selecionados->count(),
            'sem_conteudo' => $selecionados->isEmpty(),
        ];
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
     * Agrupa pelos assuntos imediatos exibidos como "área" no ciclo. Isso
     * mantém a alternância visível mesmo quando vários subtemas pertencem à
     * mesma disciplina ampla.
     */
    private function disciplinaRaizId(?Conhecimento $conhecimento): int
    {
        if (! $conhecimento) {
            return 0;
        }

        return $conhecimento->parent_id ?? $conhecimento->id;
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
