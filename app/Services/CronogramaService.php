<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EstadoDominio;
use App\Models\Configuracao;
use App\Models\Conhecimento;
use App\Models\Objetivo;
use App\Models\ObjetivoItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CronogramaService
{
    public const MODO_NOVO_E_REVISAO = 'novo_e_revisao';
    public const MODO_SOMENTE_REVISAO = 'somente_revisao';
    public const MODO_DIA_LIVRE = 'dia_livre';

    /**
     * Retorna o mapa de rotina semanal (0 = Domingo ... 6 = Sábado).
     *
     * @return array<int, string>
     */
    public function rotinaSemanal(): array
    {
        $padrao = array_fill(0, 7, self::MODO_NOVO_E_REVISAO);
        $raw = Configuracao::valor('rotina_semanal');
        if (! $raw) {
            return $padrao;
        }

        $decodificado = json_decode($raw, true);
        if (! is_array($decodificado)) {
            return $padrao;
        }

        foreach (range(0, 6) as $dia) {
            $modo = $decodificado[$dia] ?? $decodificado[(string) $dia] ?? null;
            if (in_array($modo, [self::MODO_NOVO_E_REVISAO, self::MODO_SOMENTE_REVISAO, self::MODO_DIA_LIVRE], true)) {
                $padrao[$dia] = $modo;
            }
        }

        return $padrao;
    }

    /**
     * Salva a rotina semanal flexível nas configurações.
     *
     * @param array<int|string, string> $dias
     * @return array<int, string>
     */
    public function salvarRotinaSemanal(array $dias): array
    {
        $rotina = $this->rotinaSemanal();

        foreach (range(0, 6) as $dia) {
            $modo = $dias[$dia] ?? $dias[(string) $dia] ?? null;
            if (in_array($modo, [self::MODO_NOVO_E_REVISAO, self::MODO_SOMENTE_REVISAO, self::MODO_DIA_LIVRE], true)) {
                $rotina[$dia] = $modo;
            }
        }

        Configuracao::definir('rotina_semanal', json_encode($rotina, JSON_THROW_ON_ERROR));

        return $rotina;
    }

    public function diaPermiteConteudoNovo(Carbon $data, ?array $rotina = null): bool
    {
        $rotina ??= $this->rotinaSemanal();

        return ($rotina[$data->dayOfWeek] ?? self::MODO_NOVO_E_REVISAO) === self::MODO_NOVO_E_REVISAO;
    }

    public function diaEstaLivre(Carbon $data, ?array $rotina = null): bool
    {
        $rotina ??= $this->rotinaSemanal();

        return ($rotina[$data->dayOfWeek] ?? self::MODO_NOVO_E_REVISAO) === self::MODO_DIA_LIVRE;
    }

    /**
     * Retorna a própria data se ela não for dia livre, ou o próximo dia de estudo disponível.
     * Retorna null se todos os 7 dias da semana estiverem marcados como dia livre.
     */
    public function proximoDiaDeEstudo(Carbon $data, ?array $rotina = null): ?Carbon
    {
        $rotina ??= $this->rotinaSemanal();
        $cursor = $data->copy()->startOfDay();

        for ($i = 0; $i < 7; $i++) {
            if (! $this->diaEstaLivre($cursor, $rotina)) {
                return $cursor;
            }
            $cursor->addDay();
        }

        return null;
    }

    /**
     * @return array<int, Carbon>
     */
    private function datasElegiveisParaNovoConteudo(Carbon $inicio, Carbon $fim): array
    {
        $rotina = $this->rotinaSemanal();
        $elegiveis = [];
        $cursor = $inicio->copy()->startOfDay();
        $limite = $fim->copy()->startOfDay();
        while ($cursor->lte($limite)) {
            if ($this->diaPermiteConteudoNovo($cursor, $rotina)) {
                $elegiveis[] = $cursor->copy();
            }
            $cursor->addDay();
        }

        return $elegiveis;
    }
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

        $datasElegiveis = $this->datasElegiveisParaNovoConteudo($inicio, $fim);
        if ($datasElegiveis === []) {
            DB::transaction(fn () => $itens->each(fn (ObjetivoItem $item) => $item->updateQuietly(['data_planejada' => null])));

            return ['atualizados' => $itens->count(), 'inicio' => $inicio->toDateString(), 'fim' => $fim->toDateString()];
        }

        $dias = count($datasElegiveis);
        $capacidadeIdeal = max(1, (int) ceil($itens->count() / $dias));
        $limite = max(1, min(20, max($limitePorDia, $capacidadeIdeal)));

        DB::transaction(function () use ($itens, $datasElegiveis, $dias, $limite): void {
            foreach ($itens->values() as $posicao => $item) {
                $dia = min($dias - 1, intdiv($posicao, $limite));
                $item->updateQuietly(['data_planejada' => $datasElegiveis[$dia]->copy()]);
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

        $datasElegiveis = $this->datasElegiveisParaNovoConteudo($inicio, $fim);
        if ($datasElegiveis === []) {
            $itens->each(fn (ObjetivoItem $item) => $item->update(['data_planejada' => null]));

            return ['atualizados' => $itens->count(), 'inicio' => $inicio->toDateString(), 'fim' => $fim->toDateString()];
        }

        $dias = count($datasElegiveis);
        $limite = $modoCarga === 'dia_trabalho' ? 2 : 4;
        DB::transaction(function () use ($fila, $datasElegiveis, $dias, $limite): void {
            foreach ($fila as $posicao => $item) {
                $dia = min($dias - 1, intdiv($posicao, $limite));
                $item->data_planejada = $datasElegiveis[$dia]->copy();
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
