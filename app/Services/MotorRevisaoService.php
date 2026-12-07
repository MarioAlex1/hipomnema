<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EstadoDominio;
use App\Models\Conhecimento;
use App\Models\Objetivo;
use App\Models\ObjetivoItem;
use App\Models\SessaoPratica;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MotorRevisaoService
{
    private const ESCADA = [0, 1, 3, 7, 15, 30, 60];

    public function processarSessao(SessaoPratica $sessao): void
    {
        $conhecimento = $sessao->conhecimento;
        $conhecimento->ultimo_estudo = $sessao->data_pratica ?? today();

        // Caso 1: Estudo teórico inicial (sem bateria de questões)
        if ($sessao->tipo === 'TEORIA' && $sessao->total_questoes === 0) {
            if ($conhecimento->estado_dominio === EstadoDominio::NAO_INICIADO) {
                $conhecimento->estado_dominio = EstadoDominio::ESTUDADO;
                $conhecimento->intervalo_dias = 1;
                $conhecimento->proxima_revisao = today()->addDay();
            }

            $conhecimento->save();
            return;
        }

        // Caso 2: Prática com questões ou Revisão Ativa
        if ($sessao->total_questoes > 0) {
            $conhecimento->total_questoes += $sessao->total_questoes;
            $conhecimento->total_acertos += $sessao->acertos;

            $taxaSessao = ($sessao->acertos / $sessao->total_questoes) * 100;

            // RN03: Acertou menos de 70% na sessão -> volta para D1
            if ($taxaSessao < 70.0) {
                $this->rebaixarParaD1($conhecimento);
                return;
            }

            // RN01: Acertou >= 70% -> sobe 1 degrau na escada D1 -> D60
            $novoIntervalo = $this->avancarIntervalo($conhecimento->intervalo_dias);
            $conhecimento->intervalo_dias = $novoIntervalo;
            $conhecimento->proxima_revisao = today()->addDays($novoIntervalo);

            // RN02: Promove o estado de domínio conforme o degrau e taxa acumulada
            $conhecimento->estado_dominio = $this->calcularEstadoDominio($conhecimento);
        }

        $conhecimento->save();
    }

    public function rebaixarParaD1(Conhecimento $conhecimento): void
    {
        $conhecimento->intervalo_dias = 1;
        $conhecimento->proxima_revisao = today()->addDay();

        // Se já estava consolidado ou dominado, regride para REVISADO
        if (in_array($conhecimento->estado_dominio, [EstadoDominio::CONSOLIDADO, EstadoDominio::DOMINADO], true)) {
            $conhecimento->estado_dominio = EstadoDominio::REVISADO;
        } elseif ($conhecimento->estado_dominio === EstadoDominio::NAO_INICIADO) {
            $conhecimento->estado_dominio = EstadoDominio::ESTUDADO;
        }

        $conhecimento->save();
    }

    private function avancarIntervalo(int $intervaloAtual): int
    {
        $indiceAtual = array_search($intervaloAtual, self::ESCADA, true);

        // Se por algum motivo o intervalo não estiver na escada, começa em 1 dia
        if ($indiceAtual === false) {
            return 1;
        }

        $proximoIndice = min($indiceAtual + 1, count(self::ESCADA) - 1);

        return self::ESCADA[$proximoIndice];
    }

    private function calcularEstadoDominio(Conhecimento $conhecimento): EstadoDominio
    {
        $semErrosPendentes = $conhecimento->erros()->where('superado', false)->doesntExist();

        if (
            $conhecimento->intervalo_dias >= 30
            && $conhecimento->taxaAcerto() >= 85.0
            && $semErrosPendentes
        ) {
            return EstadoDominio::DOMINADO;
        }

        if ($conhecimento->intervalo_dias >= 7) {
            return EstadoDominio::CONSOLIDADO;
        }

        return EstadoDominio::REVISADO;
    }

    /**
     * Redistribui revisões vencidas/acumuladas nos próximos dias sem comprometer
     * a reta final antes da prova, priorizando risco de esquecimento, erros, peso
     * e alternância de disciplinas por dia.
     *
     * @return array{redistribuidas: int, hoje: int, dias: int, ate: ?string}
     */
    public function redistribuirRevisoesAcumuladas(?Objetivo $objetivo = null): array
    {
        $hoje = today();

        $acumuladas = Conhecimento::withCount([
            'erros as erros_pendentes_count' => fn ($q) => $q->where('superado', false),
        ])
            ->revisaoVencida()
            ->get();

        if ($acumuladas->count() <= 3) {
            return [
                'redistribuidas' => 0,
                'hoje'           => $acumuladas->count(),
                'dias'           => 1,
                'ate'            => $hoje->format('d/m'),
            ];
        }

        $janelaDias = $this->calcularJanelaRedistribuicao($objetivo, $hoje);

        $pesos = $objetivo
            ? ObjetivoItem::where('objetivo_id', $objetivo->id)->pluck('peso', 'conhecimento_id')
            : collect();

        // Prioriza maior risco de esquecimento (tempo sem estudar), erros pendentes, baixa taxa e peso
        $fila = $acumuladas->sortByDesc(function (Conhecimento $c) use ($hoje, $pesos): int {
            $diasSemEstudo = $c->ultimo_estudo
                ? max(0, (int) $c->ultimo_estudo->copy()->startOfDay()->diffInDays($hoje, false))
                : 14;
            $erros = (int) ($c->erros_pendentes_count ?? 0);
            $peso = (int) ($pesos[$c->id] ?? 3);
            $baixaTaxa = ($c->total_questoes > 0 && $c->taxaAcerto() < 70.0) ? 10 : 0;

            return ($erros * 15) + $baixaTaxa + ($diasSemEstudo * 2) + ($peso * 3);
        })->values()->all();

        $capacidades = $this->calcularCapacidadesDiarias($objetivo, $hoje, $janelaDias, count($fila));

        $agendamentos = [];
        $diasUsados = 0;
        $ultimaData = $hoje;
        $revisoesHoje = 0;

        foreach ($capacidades as $offset => $vagas) {
            if ($fila === [] || $vagas <= 0) {
                continue;
            }

            $dataAlvo = $hoje->copy()->addDays($offset);
            $disciplinasDoDia = [];
            $qtdDia = 0;

            while ($qtdDia < $vagas && $fila !== []) {
                $escolhidoIdx = 0;
                foreach ($fila as $idx => $candidato) {
                    if (! in_array($candidato->parent_id, $disciplinasDoDia, true)) {
                        $escolhidoIdx = $idx;
                        break;
                    }
                }

                $escolhido = $fila[$escolhidoIdx];
                array_splice($fila, $escolhidoIdx, 1);

                $agendamentos[] = [$escolhido, $dataAlvo];
                $disciplinasDoDia[] = $escolhido->parent_id;
                $qtdDia++;
            }

            if ($qtdDia > 0) {
                $diasUsados++;
                $ultimaData = $dataAlvo;
                if ($offset === 0) {
                    $revisoesHoje = $qtdDia;
                }
            }
        }

        DB::transaction(function () use ($agendamentos): void {
            foreach ($agendamentos as [$conhecimento, $dataAlvo]) {
                $conhecimento->proxima_revisao = $dataAlvo;
                $conhecimento->save();
            }
        });

        return [
            'redistribuidas' => count($agendamentos),
            'hoje'           => $revisoesHoje,
            'dias'           => $diasUsados,
            'ate'            => $ultimaData->format('d/m'),
        ];
    }

    private function calcularJanelaRedistribuicao(?Objetivo $objetivo, Carbon $hoje): int
    {
        if (! $objetivo?->data_prova) {
            return 8;
        }

        $diasAteProva = max(1, (int) $hoje->diffInDays($objetivo->data_prova->copy()->startOfDay(), false));

        if ($diasAteProva > 10) {
            return min(10, $diasAteProva - 7);
        }

        return max(1, $diasAteProva - 1);
    }

    /**
     * @return array<int, int>
     */
    private function calcularCapacidadesDiarias(?Objetivo $objetivo, Carbon $hoje, int $janelaDias, int $totalRevisoes): array
    {
        $fim = $hoje->copy()->addDays($janelaDias - 1);

        $novosPorDia = $objetivo
            ? ObjetivoItem::where('objetivo_id', $objetivo->id)
                ->whereBetween('data_planejada', [$hoje->toDateString(), $fim->toDateString()])
                ->whereHas('conhecimento', fn ($q) => $q->where('estado_dominio', EstadoDominio::NAO_INICIADO))
                ->get()
                ->groupBy(fn ($item) => $item->data_planejada?->toDateString())
                ->map->count()
            : collect();

        $jaAgendadasFuturo = Conhecimento::whereNotNull('proxima_revisao')
            ->where('estado_dominio', '!=', EstadoDominio::NAO_INICIADO)
            ->whereBetween('proxima_revisao', [$hoje->copy()->addDay()->toDateString(), $fim->toDateString()])
            ->toBase()
            ->selectRaw('proxima_revisao, COUNT(*) as total')
            ->groupBy('proxima_revisao')
            ->pluck('total', 'proxima_revisao')
            ->mapWithKeys(fn ($qtd, $dt) => [Carbon::parse((string) $dt)->toDateString() => (int) $qtd]);

        $capacidades = [];
        for ($offset = 0; $offset < $janelaDias; $offset++) {
            $chave = $hoje->copy()->addDays($offset)->toDateString();
            $novos = (int) ($novosPorDia[$chave] ?? 0);
            $base = match (true) {
                $novos === 0 => 4,
                $novos === 1 => 3,
                default      => 2,
            };
            $ocupadas = $offset === 0 ? 0 : (int) ($jaAgendadasFuturo[$chave] ?? 0);
            $capacidades[$offset] = max(1, $base - $ocupadas);
        }

        // Garante que todas as revisões caibam dentro da janela antes da prova
        $soma = array_sum($capacidades);
        while ($soma < $totalRevisoes) {
            asort($capacidades);
            $menorDia = array_key_first($capacidades);
            $capacidades[$menorDia]++;
            $soma++;
        }
        ksort($capacidades);

        return $capacidades;
    }
}