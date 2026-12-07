<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EstadoDominio;
use App\Models\CicloBloco;
use App\Models\Conhecimento;
use App\Models\Objetivo;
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

    /**
     * Monta o ciclo com os 4 próximos blocos priorizando a data planejada
     * e intercalando disciplinas para favorecer a prática intercalada.
     */
    public function sincronizarComCronograma(Objetivo $objetivo, int $limite = 4): void
    {
        $itensPendentes = $objetivo->itens()
            ->with('conhecimento.pai')
            ->whereHas('conhecimento', fn ($q) => $q->where('estado_dominio', EstadoDominio::NAO_INICIADO))
            ->orderByRaw('CASE WHEN data_planejada IS NULL THEN 1 ELSE 0 END')
            ->orderBy('data_planejada')
            ->orderBy('ordem')
            ->limit($limite * 2)
            ->get();

        $selecionados = $this->intercalarPorDisciplina(
            $itensPendentes->take($limite)->values(),
            fn ($item) => $item->conhecimento?->parent_id ?? $item->conhecimento_id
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

            // Fallback de consolidação: todos iniciados -> usa as 4 revisões mais urgentes intercaladas
            $revisoes = Conhecimento::with('pai')
                ->whereNotNull('parent_id')
                ->orderByRaw('CASE WHEN proxima_revisao IS NULL THEN 1 ELSE 0 END')
                ->orderBy('proxima_revisao')
                ->orderBy('intervalo_dias')
                ->limit($limite)
                ->get();

            $revisoesIntercaladas = $this->intercalarPorDisciplina(
                $revisoes,
                fn (Conhecimento $c) => $c->parent_id ?? $c->id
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

    public function registrarMinutos(CicloBloco $bloco, int $minutos): void
    {
        if ($minutos <= 0) {
            return;
        }

        DB::transaction(function () use ($bloco, $minutos): void {
            $bloco->minutos_feitos += $minutos;

            if ($bloco->minutos_feitos >= $bloco->minutos_meta) {
                $bloco->concluido_na_volta = true;
            }

            $bloco->save();

            // Se todos os blocos da volta foram concluídos, reinicia a volta automaticamente
            $restantes = CicloBloco::where('objetivo_id', $bloco->objetivo_id)
                ->where('concluido_na_volta', false)
                ->exists();

            if (! $restantes) {
                CicloBloco::where('objetivo_id', $bloco->objetivo_id)->update([
                    'minutos_feitos'    => 0,
                    'concluido_na_volta' => false,
                ]);
            }
        });
    }
}