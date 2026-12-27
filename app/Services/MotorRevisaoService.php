<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EstadoDominio;
use App\Enums\TipoSessao;
use App\Models\Conhecimento;
use App\Models\Flashcard;
use App\Models\Objetivo;
use App\Models\ObjetivoItem;
use App\Models\RegistroErro;
use App\Models\RevisaoAgenda;
use App\Enums\CausaErro;
use App\Models\SessaoPratica;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class MotorRevisaoService
{
    private const ESCADA = [0, 1, 3, 7, 15, 30, 60];

    public function processarSessao(SessaoPratica $sessao, bool $comDuvida = false): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($sessao, $comDuvida): void {
            $sessaoBloqueada = SessaoPratica::query()->lockForUpdate()->find($sessao->id);

            if (! $sessaoBloqueada || $sessaoBloqueada->processada_em !== null) {
                return;
            }

            $conhecimento = Conhecimento::query()
                ->lockForUpdate()
                ->find($sessaoBloqueada->conhecimento_id);

            if (! $conhecimento || ! $conhecimento->isFolha()) {
                return;
            }

            $this->processarSessaoBloqueada($conhecimento, $sessaoBloqueada, $comDuvida);
            $sessaoBloqueada->forceFill(['processada_em' => now()])->save();
        });
    }

    private function processarSessaoBloqueada(Conhecimento $conhecimento, SessaoPratica $sessao, bool $comDuvida): void
    {
        // Captura a situação antes de reagendar para não perder o atraso original.
        $estavaVencida = $this->revisaoVencida($conhecimento);

        $hoje = today();
        // Uma sessão lançada retroativamente preserva a data de estudo, mas
        // nunca cria uma nova pendência no passado. Sessões futuras mantêm a
        // data informada como base do próximo intervalo.
        $baseProximaRevisao = $sessao->data_pratica && $sessao->data_pratica->isFuture()
            ? $sessao->data_pratica->copy()
            : $hoje->copy();
        $conhecimento->ultimo_estudo = $sessao->data_pratica ?? $hoje;
        $conhecimento->ultima_interacao_real = now();
        $conhecimento->origem_status = $sessao->tipo === TipoSessao::REVISAO_ATIVA ? 'REVISAO' : 'USUARIO';
        $this->concluirAgendasDoConhecimento($conhecimento);

        // RN02 (Parte 1): Estudo teórico sem bateria de questões
        if ($sessao->tipo === TipoSessao::TEORIA && $sessao->total_questoes === 0) {
            $conhecimento->intervalo_dias = 1;
            $conhecimento->proxima_revisao = $baseProximaRevisao->copy()->addDay();

            if ($conhecimento->estado_dominio === EstadoDominio::NAO_INICIADO) {
                $conhecimento->estado_dominio = EstadoDominio::ESTUDADO;
            }

            $conhecimento->save();
            return;
        }

        // RN02 (Parte 2): Revisão ativa sem bateria de questões
        if ($sessao->tipo === TipoSessao::REVISAO_ATIVA && $sessao->total_questoes === 0) {
            $novoIntervalo = $this->avancarIntervalo($conhecimento->intervalo_dias);
            if ($conhecimento->total_questoes < 20) {
                $novoIntervalo = min($novoIntervalo, 15);
            }

            $conhecimento->intervalo_dias = $novoIntervalo;
            $conhecimento->proxima_revisao = $baseProximaRevisao->copy()->addDays($novoIntervalo);

            if ($conhecimento->estado_dominio === EstadoDominio::ESTUDADO) {
                $conhecimento->estado_dominio = EstadoDominio::REVISADO;
            }

            $conhecimento->save();
            return;
        }

        // Caso 3: Prática com questões
        if ($sessao->total_questoes > 0) {
            $conhecimento->total_questoes += $sessao->total_questoes;
            $conhecimento->total_acertos += $sessao->acertos;

            $taxaSessao = ($sessao->acertos / $sessao->total_questoes) * 100;

            // Acertou menos de 70% na sessão -> volta para D1
            if ($taxaSessao < 70.0) {
                $this->rebaixarParaD1($conhecimento);
                return;
            }

            // Fast-Track de validação para backlog acumulado:
            // ESTUDADO com intervalo <= 1 + bateria >= 5 questões + >= 80% acerto (sem dúvida) -> D7 direto
            if (
                ! $comDuvida
                && $conhecimento->estado_dominio === EstadoDominio::ESTUDADO
                && $conhecimento->intervalo_dias <= 1
                && $sessao->total_questoes >= 5
                && $taxaSessao >= 80.0
            ) {
                $conhecimento->intervalo_dias = 7;
                $conhecimento->proxima_revisao = $baseProximaRevisao->copy()->addDays(7);
                $conhecimento->estado_dominio = EstadoDominio::REVISADO;
                $conhecimento->save();
                return;
            }

            // Acertou >= 70% -> sobe 1 degrau na escada D1 -> D60
            $novoIntervalo = $this->avancarIntervalo($conhecimento->intervalo_dias);
            $conhecimento->intervalo_dias = $novoIntervalo;
            $conhecimento->proxima_revisao = $baseProximaRevisao->copy()->addDays($novoIntervalo);

            // RN01: Promove o estado de domínio conforme degrau e histórico acumulado
            $conhecimento->estado_dominio = $this->calcularEstadoDominio($conhecimento, $taxaSessao, $estavaVencida);
        }

        $conhecimento->save();
    }

    /**
     * RF14 (Calibração Metacognitiva): Quando o estudante acerta marcando "Na dúvida / Chute",
     * não avança o intervalo além de D1/D3 e sinaliza o tópico para revisão próxima.
     */
    public function registrarAcertoComDuvida(Conhecimento $conhecimento): void
    {
        $this->comConhecimentoBloqueado($conhecimento, function (Conhecimento $conhecimento): void {
            $intervaloLimitado = $conhecimento->intervalo_dias <= 1 ? 1 : 3;

            $conhecimento->intervalo_dias = min($intervaloLimitado, 3);
            $conhecimento->proxima_revisao = today()->addDays($conhecimento->intervalo_dias);

            if ($conhecimento->estado_dominio === EstadoDominio::NAO_INICIADO) {
                $conhecimento->estado_dominio = EstadoDominio::ESTUDADO;
            } elseif ($conhecimento->estado_dominio === EstadoDominio::DOMINADO) {
                $conhecimento->estado_dominio = EstadoDominio::CONSOLIDADO;
            }

            $conhecimento->save();
        });
    }

    /**
     * Recuperar uma questão errada confirma uma melhora, mas não equivale a
     * dominar o assunto. Avança apenas um degrau na escada de revisão.
     */
    public function registrarRecuperacaoDeQuestao(Conhecimento $conhecimento): void
    {
        $this->comConhecimentoBloqueado($conhecimento, function (Conhecimento $conhecimento): void {
            $novoIntervalo = $this->avancarIntervalo($conhecimento->intervalo_dias);
            $conhecimento->intervalo_dias = $novoIntervalo;
            $conhecimento->proxima_revisao = today()->addDays($novoIntervalo);

            if ($conhecimento->estado_dominio === EstadoDominio::NAO_INICIADO) {
                $conhecimento->estado_dominio = EstadoDominio::ESTUDADO;
            } elseif ($conhecimento->estado_dominio === EstadoDominio::ESTUDADO) {
                $conhecimento->estado_dominio = EstadoDominio::REVISADO;
            }

            $conhecimento->save();
        });
    }

    public function registrarErroFlashcard(Flashcard $flashcard): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($flashcard): void {
            $flashcardBloqueado = Flashcard::query()
                ->lockForUpdate()
                ->find($flashcard->id);

            if (! $flashcardBloqueado) {
                return;
            }

            $this->registrarErroFlashcardBloqueado($flashcardBloqueado);
            $flashcard->setRawAttributes($flashcardBloqueado->getAttributes());
        });
    }

    private function registrarErroFlashcardBloqueado(Flashcard $flashcard): void
    {
        $amanha = today()->addDay();

        $flashcard->intervalo_dias = 1;
        $flashcard->revisoes_erradas++;
        $flashcard->proxima_revisao = $amanha;
        $flashcard->save();

        RegistroErro::updateOrCreate(
            ['flashcard_id' => $flashcard->id, 'superado' => false],
            [
                'conhecimento_id' => $flashcard->conhecimento_id,
                'enunciado_resumido' => $flashcard->pergunta,
                'conceito_chave' => $flashcard->resposta,
                'causa_raiz' => CausaErro::LACUNA_TEORICA,
            ]
        );

        $conhecimento = Conhecimento::query()
            ->lockForUpdate()
            ->find($flashcard->conhecimento_id);
        if (! $conhecimento) {
            return;
        }
        $conhecimento->ultima_interacao_real = now();
        $conhecimento->origem_status = 'REVISAO';

        if ($conhecimento->proxima_revisao === null || $conhecimento->proxima_revisao->gt($amanha)) {
            $conhecimento->proxima_revisao = $amanha;
        }

        $chaveErrosHoje = sprintf('flashcard_erros:%d:%s', $conhecimento->id, today()->toDateString());
        Cache::add($chaveErrosHoje, 0, today()->endOfDay());
        $errosHoje = (int) Cache::increment($chaveErrosHoje);

        if ($errosHoje >= 2 && in_array($conhecimento->estado_dominio, [EstadoDominio::DOMINADO, EstadoDominio::CONSOLIDADO], true)) {
            $conhecimento->estado_dominio = EstadoDominio::REVISADO;
        } elseif ($conhecimento->estado_dominio === EstadoDominio::DOMINADO) {
            $conhecimento->estado_dominio = EstadoDominio::CONSOLIDADO;
        }

        $conhecimento->save();
    }

    public function rebaixarParaD1(Conhecimento $conhecimento): void
    {
        $this->comConhecimentoBloqueado($conhecimento, function (Conhecimento $conhecimento): void {
            $conhecimento->intervalo_dias = 1;
            $conhecimento->proxima_revisao = today()->addDay();

            // Se já estava consolidado ou dominado, regride para REVISADO
            if (in_array($conhecimento->estado_dominio, [EstadoDominio::CONSOLIDADO, EstadoDominio::DOMINADO], true)) {
                $conhecimento->estado_dominio = EstadoDominio::REVISADO;
            } elseif ($conhecimento->estado_dominio === EstadoDominio::NAO_INICIADO) {
                $conhecimento->estado_dominio = EstadoDominio::ESTUDADO;
            }

            $conhecimento->save();
        });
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

    private function calcularEstadoDominio(Conhecimento $conhecimento, float $taxaSessao, bool $estavaVencida = false): EstadoDominio
    {
        $taxaHistorica = $conhecimento->total_questoes > 0
            ? ($conhecimento->total_acertos / $conhecimento->total_questoes) * 100
            : 0.0;

        $errosPendentes = $conhecimento->erros()->where('superado', false)->count();

        // Um tópico já consolidado não é promovido por uma sessão com erro;
        // a regressão explícita ocorre em rebaixarParaD1(). Isso preserva o
        // estado anterior durante o processamento da bateria e impede avanço.
        if ($errosPendentes > 0 && in_array($conhecimento->estado_dominio, [EstadoDominio::CONSOLIDADO, EstadoDominio::DOMINADO], true)) {
            return $conhecimento->estado_dominio;
        }

        if (
            $conhecimento->intervalo_dias >= 30
            && $conhecimento->total_questoes >= 20
            && $taxaHistorica >= 85.0
            && $taxaSessao >= 85.0
            && $errosPendentes === 0
            && ! $estavaVencida
        ) {
            return EstadoDominio::DOMINADO;
        }

        if (
            $conhecimento->intervalo_dias >= 7
            && $conhecimento->total_questoes >= 10
            && $taxaHistorica >= 80.0
            && $errosPendentes === 0
            && ! $estavaVencida
        ) {
            return EstadoDominio::CONSOLIDADO;
        }

        return EstadoDominio::REVISADO;
    }

    private function revisaoVencida(Conhecimento $conhecimento): bool
    {
        return $conhecimento->proxima_revisao !== null && $conhecimento->proxima_revisao->lte(today());
    }

    /**
     * Ordena revisões vencidas de forma determinística conforme RN06:
     * Atraso absoluto continua sendo a proteção principal. Dentro de uma
     * diferença pequena de atraso, peso, erros e atraso relativo passam a
     * alterar a prioridade por uma pontuação determinística.
     *
     * @param Collection<int, Conhecimento> $acumuladas
     * @return Collection<int, Conhecimento>
     */
    public function ordenarRevisoesAtrasadas(Collection $acumuladas, ?Objetivo $objetivo = null, ?Carbon $hoje = null): Collection
    {
        $hoje = ($hoje ?? today())->copy()->startOfDay();

        $pesos = $objetivo
            ? ObjetivoItem::where('objetivo_id', $objetivo->id)->pluck('peso', 'conhecimento_id')
            : collect();

        $itens = $acumuladas->all();

        usort($itens, static function (Conhecimento $a, Conhecimento $b) use ($hoje, $pesos): int {
            $diasAtrasoA = $a->proxima_revisao
                ? max(0, (int) $a->proxima_revisao->copy()->startOfDay()->diffInDays($hoje, false))
                : 0;
            $diasAtrasoB = $b->proxima_revisao
                ? max(0, (int) $b->proxima_revisao->copy()->startOfDay()->diffInDays($hoje, false))
                : 0;

            $pesoA = (int) ($pesos[$a->id] ?? 1);
            $pesoB = (int) ($pesos[$b->id] ?? 1);
            $atrasoRelativoA = $diasAtrasoA / max(1, (int) $a->intervalo_dias);
            $atrasoRelativoB = $diasAtrasoB / max(1, (int) $b->intervalo_dias);
            $errosA = min(1, (int) ($a->erros_pendentes_count ?? 0));
            $errosB = min(1, (int) ($b->erros_pendentes_count ?? 0));

            // O fator 100 mantém um dia inteiro de atraso acima de qualquer
            // combinação de peso/erro; os demais fatores tornam o peso efetivo
            // quando os atrasos são próximos, sem produzir saltos arbitrários.
            $prioridadeA = ($diasAtrasoA * 100) + ($pesoA * 10) + ($errosA * 5) + $atrasoRelativoA;
            $prioridadeB = ($diasAtrasoB * 100) + ($pesoB * 10) + ($errosB * 5) + $atrasoRelativoB;
            if ($prioridadeA !== $prioridadeB) {
                return $prioridadeB <=> $prioridadeA;
            }

            return $a->id <=> $b->id;
        });

        return collect($itens)->values();
    }

    /**
     * Redistribui revisões vencidas/acumuladas nos próximos dias sem comprometer
     * a reta final antes da prova, priorizando risco de esquecimento, erros, peso
     * e alternância de disciplinas por dia.
     *
     * @return array{redistribuidas: int, hoje: int, dias: int, ate: ?string}
     */
    public function redistribuirRevisoesAcumuladas(?Objetivo $objetivo = null, ?int $tetoHoje = null, string $modoCarga = 'dia_livre'): array
    {
        $hoje = today();
        $modoCarga = in_array($modoCarga, ['dia_livre', 'dia_trabalho'], true) ? $modoCarga : 'dia_livre';
        $tetoHoje = $tetoHoje === null
            ? $this->limiteRevisoes($modoCarga)
            : max(1, $tetoHoje);

        // Cada modo possui um plano independente. Sempre invalida o plano
        // anterior antes de recalcular para não reutilizar a fila de outro
        // teto dentro do mesmo dia.
        $chavePlano = $this->chavePlanoRedistribuicao($objetivo, $hoje, $modoCarga);
        Cache::forget($chavePlano);

        $acumuladas = Conhecimento::withCount([
            'erros as erros_pendentes_count' => fn ($q) => $q->where('superado', false),
        ])
            ->revisaoVencida()
            ->get();

        $filaOrdenada = $this->ordenarRevisoesAtrasadas($acumuladas, $objetivo, $hoje)->values();

        if ($acumuladas->isEmpty()) {
            Cache::put(
                $chavePlano,
                $filaOrdenada->pluck('id')->all(),
                $hoje->copy()->endOfDay()
            );

            return [
                'redistribuidas' => 0,
                'hoje'           => $acumuladas->count(),
                'dias'           => 1,
                'ate'            => $hoje->format('d/m'),
            ];
        }

        $janelaDias = $this->calcularJanelaRedistribuicao($objetivo, $hoje);

        $fila = $filaOrdenada->all();
        $pesosObjetivo = $objetivo
            ? ObjetivoItem::where('objetivo_id', $objetivo->id)->pluck('peso', 'conhecimento_id')
            : collect();

        $capacidades = $this->calcularCapacidadesDiarias($objetivo, $hoje, $janelaDias, count($fila), $tetoHoje);

        $agendamentos = [];
        $agendaRows = [];
        $diasUsados = 0;
        $ultimaData = $hoje;
        $revisoesHoje = 0;

        foreach ($capacidades as $offset => $vagas) {
            if ($fila === [] || $vagas <= 0) {
                continue;
            }

            $dataAlvo = $hoje->copy()->addDays($offset);
            $qtdDia = 0;

            while ($qtdDia < $vagas && $fila !== []) {
                // A fila global já está ordenada; manter o consumo sequencial
                // garante que dia_trabalho seja sempre o prefixo de dia_livre.
                $escolhido = array_shift($fila);

                if ($objetivo) {
                    $peso = (int) ($pesosObjetivo[$escolhido->id] ?? 1);
                    $agendaRows[] = [
                        'objetivo_id' => $objetivo->id,
                        'conhecimento_id' => $escolhido->id,
                        'data_vencimento' => $escolhido->proxima_revisao?->toDateString(),
                        'data_planejada' => $dataAlvo->toDateString(),
                        'peso_snapshot' => max(1, $peso),
                        'status' => 'PENDENTE',
                        'concluida_em' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                $agendamentos[] = [$escolhido, $dataAlvo];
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

        if ($objetivo && $agendaRows !== []) {
            RevisaoAgenda::upsert(
                $agendaRows,
                ['objetivo_id', 'conhecimento_id'],
                ['data_vencimento', 'data_planejada', 'peso_snapshot', 'status', 'concluida_em', 'updated_at']
            );
        }

        // RN06: Nunca sobrescreve proxima_revisao no banco; persiste o plano
        // também na agenda para sobreviver a cache expirado e a novas requisições.
        $planoHoje = [];
        foreach ($agendamentos as [$conhecimento, $dataAlvo]) {
            if ($dataAlvo->isSameDay($hoje)) {
                $planoHoje[] = $conhecimento->id;
            }
        }

        if ($objetivo) {
            $planoHoje = RevisaoAgenda::pendentes()
                ->where('objetivo_id', $objetivo->id)
                ->whereDate('data_planejada', $hoje)
                ->pluck('conhecimento_id')
                ->all();
        }

        Cache::put(
            $chavePlano,
            $planoHoje,
            $hoje->copy()->endOfDay()
        );

        return [
            'redistribuidas' => max(0, count($agendamentos) - $revisoesHoje),
            'hoje'           => $revisoesHoje,
            'dias'           => $diasUsados,
            'ate'            => $ultimaData->format('d/m'),
        ];
    }

    /**
     * @return array<int, int>|null
     */
    public function planoHojeRedistribuido(?Objetivo $objetivo = null, ?Carbon $hoje = null, string $modoCarga = 'dia_livre'): ?array
    {
        $hoje = $hoje ?? today();
        if ($objetivo) {
            return RevisaoAgenda::pendentes()
                ->where('objetivo_id', $objetivo->id)
                ->whereDate('data_planejada', $hoje)
                ->pluck('conhecimento_id')
                ->all();
        }
        $plano = Cache::get($this->chavePlanoRedistribuicao($objetivo, $hoje, $modoCarga));

        return is_array($plano) ? $plano : null;
    }

    public function limiteRevisoes(string $modoCarga): int
    {
        return $modoCarga === 'dia_trabalho' ? 3 : 8;
    }

    private function chavePlanoRedistribuicao(?Objetivo $objetivo, Carbon $hoje, string $modoCarga = 'dia_livre'): string
    {
        return sprintf('revisoes_redistribuidas_%d_%s_%s', $objetivo?->id ?? 0, $modoCarga, $hoje->toDateString());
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
    private function calcularCapacidadesDiarias(?Objetivo $objetivo, Carbon $hoje, int $janelaDias, int $totalRevisoes, int $tetoHoje): array
    {
        $fim = $hoje->copy()->addDays($janelaDias - 1);

        $novosPorDia = $objetivo
            ? ObjetivoItem::where('objetivo_id', $objetivo->id)
                ->whereBetween('data_planejada', [$hoje->toDateString(), $fim->toDateString()])
                ->whereHas('conhecimento', fn ($q) => $q->folhas()->where('estado_dominio', EstadoDominio::NAO_INICIADO))
                ->get()
                ->groupBy(fn ($item) => $item->data_planejada?->toDateString())
                ->map->count()
            : collect();

        $jaAgendadasFuturo = Conhecimento::folhas()
            ->whereNotNull('proxima_revisao')
            ->where('estado_dominio', '!=', EstadoDominio::NAO_INICIADO)
            ->whereBetween('proxima_revisao', [$hoje->copy()->addDay()->toDateString(), $fim->toDateString()])
            ->toBase()
            ->selectRaw('proxima_revisao, COUNT(*) as total')
            ->groupBy('proxima_revisao')
            ->pluck('total', 'proxima_revisao')
            ->mapWithKeys(fn ($qtd, $dt) => [Carbon::parse((string) $dt)->toDateString() => (int) $qtd]);

        if ($objetivo) {
            $agendadas = RevisaoAgenda::pendentes()
                ->where('objetivo_id', $objetivo->id)
                ->whereBetween('data_planejada', [$hoje->copy()->addDay()->toDateString(), $fim->toDateString()])
                ->toBase()
                ->selectRaw('data_planejada, COUNT(*) as total')
                ->groupBy('data_planejada')
                ->pluck('total', 'data_planejada');
            foreach ($agendadas as $data => $qtd) {
                $chave = Carbon::parse((string) $data)->toDateString();
                $jaAgendadasFuturo[$chave] = (int) ($jaAgendadasFuturo[$chave] ?? 0) + (int) $qtd;
            }
        }

        $capacidades = [];
        for ($offset = 0; $offset < $janelaDias; $offset++) {
            $chave = $hoje->copy()->addDays($offset)->toDateString();
            $novos = (int) ($novosPorDia[$chave] ?? 0);
            if ($offset === 0) {
                $capacidades[$offset] = $tetoHoje;
                continue;
            }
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
            $menorDia = null;
            foreach ($capacidades as $offset => $capacidade) {
                // O teto de hoje é uma regra explícita do modo de carga;
                // qualquer capacidade extra deve ser absorvida pelos dias
                // seguintes, sem estourar a fila exibida ao estudante.
                if ($offset === 0 && count($capacidades) > 1) {
                    continue;
                }

                if ($menorDia === null || $capacidade < $capacidades[$menorDia]) {
                    $menorDia = $offset;
                }
            }

            $menorDia ??= 0;
            $capacidades[$menorDia]++;
            $soma++;
        }
        ksort($capacidades);

        return $capacidades;
    }

    private function concluirAgendasDoConhecimento(Conhecimento $conhecimento): void
    {
        RevisaoAgenda::pendentes()
            ->where('conhecimento_id', $conhecimento->id)
            ->update(['status' => 'CONCLUIDA', 'concluida_em' => now()]);
    }

    /**
     * Serializa as transições disparadas por questão/flashcard e sincroniza o
     * objeto recebido pelo controller, evitando que um save posterior grave
     * atributos antigos por cima da progressão recém-calculada.
     */
    private function comConhecimentoBloqueado(Conhecimento $conhecimento, callable $acao): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($conhecimento, $acao): void {
            $bloqueado = Conhecimento::query()
                ->lockForUpdate()
                ->find($conhecimento->id);

            if (! $bloqueado) {
                return;
            }

            $conhecimento->setRawAttributes($bloqueado->getAttributes());
            $acao($conhecimento);
        });
    }
}
