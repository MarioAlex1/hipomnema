<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CausaErro;
use App\Enums\EstadoDominio;
use App\Models\Banca;
use App\Models\Conhecimento;
use App\Models\Configuracao;
use App\Models\Objetivo;
use App\Models\RegistroErro;
use App\Models\SessaoPratica;
use Illuminate\Support\Carbon;

class DashboardService
{
    public function __construct(
        private readonly DiagnosticoService $diagnostico,
        private readonly CicloService $ciclo,
        private readonly CronogramaService $cronograma,
    ) {
    }

    /** @return array<string, mixed> */
    public function dados(string $modoCarga): array
    {
        $limiteRevisoes = $this->diagnostico->limiteRevisoes($modoCarga);
        $objetivo = Objetivo::with(['banca', 'cicloBlocos.conhecimento.pai'])
            ->where('ativo', true)
            ->first();

        if ($objetivo) {
            $this->ciclo->reconciliarBlocosComQuestoesRespondidas($objetivo);
            $objetivo->unsetRelation('cicloBlocos');
            $objetivo->load('cicloBlocos.conhecimento.pai');
        }

        $resumo = $this->diagnostico->resumoDashboard($objetivo, $modoCarga);
        $metricas = $this->diagnostico->metricasEdital($objetivo);
        $blocoAtual = $objetivo ? $this->ciclo->blocoAtual($objetivo) : null;
        $backlogTotal = (int) ($resumo['revisoes_vencidas'] ?? $resumo['revisoes_hoje']);
        $diasParaZerar = $backlogTotal > 0 ? (int) ceil($backlogTotal / $limiteRevisoes) : 0;

        $coberturaData = $this->coberturaPorEstado();
        $rotinaSemanal = $this->cronograma->rotinaSemanal();
        $hoje = today();
        $hojeDiaLivre = $this->cronograma->diaEstaLivre($hoje, $rotinaSemanal);
        $revisoesPendentes = $hojeDiaLivre
            ? collect()
            : $this->diagnostico->revisoesPendentes($objetivo, $limiteRevisoes, $modoCarga);

        $adiados = session('adiados_' . $hoje->toDateString(), []);
        if ($adiados !== []) {
            $partes = $revisoesPendentes->partition(fn ($topico) => ! in_array($topico->id, $adiados, true));
            $revisoesPendentes = $partes[0]->concat($partes[1])->values();
        }

        $hojeSomenteRevisao = ! $hojeDiaLivre && ! $this->cronograma->diaPermiteConteudoNovo($hoje, $rotinaSemanal);
        $metasHoje = $this->metasHoje($objetivo, $modoCarga, $hojeDiaLivre, $hojeSomenteRevisao, $adiados);
        $itensCiclo = $this->itensCiclo($objetivo);
        $cicloDisponibilidade = $this->disponibilidadeCiclo($objetivo);
        $semana = $this->semana($objetivo, $resumo, $rotinaSemanal, $hoje);
        $novosAtrasados = $this->novosAtrasados($objetivo, $hoje);
        $diasComSessao = SessaoPratica::toBase()
            ->select('data_pratica')
            ->distinct()
            ->orderByDesc('data_pratica')
            ->limit(60)
            ->pluck('data_pratica')
            ->map(fn ($dt) => Carbon::parse((string) $dt)->toDateString())
            ->flip();

        $sequenciaDias = 0;
        $cursor = $diasComSessao->has($hoje->toDateString()) ? $hoje->copy() : $hoje->copy()->subDay();
        while ($diasComSessao->has($cursor->toDateString())) {
            $sequenciaDias++;
            $cursor->subDay();
        }

        return [
            'objetivo'           => $objetivo,
            'resumo'             => $resumo,
            'blocoAtual'         => $blocoAtual,
            'cicloBlocos'        => $objetivo?->cicloBlocos ?? collect(),
            'itensCiclo'         => $itensCiclo,
            'cicloDisponibilidade' => $cicloDisponibilidade,
            'semanaDias'         => $semana,
            'atrasadosTotal'     => $novosAtrasados + (int) ($resumo['revisoes_vencidas'] ?? 0),
            'sequenciaDias'      => $sequenciaDias,
            'cobertura'          => $coberturaData['cobertura'],
            'totalTopicos'       => $coberturaData['total'],
            'revisoesPendentes'  => $revisoesPendentes,
            'metasHoje'          => $metasHoje,
            'hojeSomenteRevisao' => $hojeSomenteRevisao,
            'hojeDiaLivre'       => $hojeDiaLivre,
            'modoCarga'          => $modoCarga,
            'limiteRevisoes'     => $limiteRevisoes,
            'diasParaZerar'      => $diasParaZerar,
            'errosPendentes'     => RegistroErro::where('superado', false)->count(),
            'topicos'            => Conhecimento::with('pai.pai')->folhas()->orderBy('titulo')->get(),
            'bancas'             => Banca::orderBy('nome')->get(),
            'causasErro'         => CausaErro::cases(),
            'nomeEstudante'      => Configuracao::valor('nome_estudante'),
            'metricas'           => $metricas,
            'filaFlashcards'     => $this->diagnostico->filaFlashcards($objetivo, $modoCarga),
            'saudeTopicos'       => Conhecimento::folhas()->with('erros')->get()
                ->mapWithKeys(fn (Conhecimento $c) => [$c->id => $this->diagnostico->scoreSaude($c, $objetivo)]),
        ];
    }

    /** @return array{cobertura: array<string, array<string, int|float|string>>, total: int} */
    private function coberturaPorEstado(): array
    {
        $contagens = Conhecimento::folhas()
            ->toBase()
            ->selectRaw('estado_dominio, COUNT(*) as total')
            ->groupBy('estado_dominio')
            ->pluck('total', 'estado_dominio');
        $total = (int) $contagens->sum();
        $cobertura = [];

        foreach (EstadoDominio::cases() as $estado) {
            $qtd = (int) ($contagens[$estado->value] ?? 0);
            $cobertura[$estado->value] = [
                'label' => $estado->label(),
                'qtd' => $qtd,
                'pct' => $total > 0 ? (int) round(($qtd / $total) * 100) : 0,
                'largura' => $total > 0 ? round(($qtd / $total) * 100, 2) : 0.0,
            ];
        }

        return ['cobertura' => $cobertura, 'total' => $total];
    }

    private function metasHoje(?Objetivo $objetivo, string $modoCarga, bool $diaLivre, bool $somenteRevisao, array $adiados)
    {
        if (! $objetivo || $modoCarga === 'dia_trabalho' || $somenteRevisao || $diaLivre) {
            return collect();
        }

        return $objetivo->itens()
            ->with('conhecimento.pai')
            ->whereHas('conhecimento', fn ($q) => $q->folhas()->where('estado_dominio', EstadoDominio::NAO_INICIADO))
            ->when($adiados !== [], fn ($q) => $q->whereNotIn('conhecimento_id', $adiados))
            ->orderBy('data_planejada')
            ->limit(4)
            ->get();
    }

    private function itensCiclo(?Objetivo $objetivo)
    {
        if (! $objetivo || $objetivo->cicloBlocos->isEmpty()) {
            return collect();
        }

        return $objetivo->itens()
            ->whereIn('conhecimento_id', $objetivo->cicloBlocos->pluck('conhecimento_id'))
            ->get()
            ->keyBy('conhecimento_id');
    }

    /** @return array{novos:int, revisoes:int, total:int} */
    private function disponibilidadeCiclo(?Objetivo $objetivo): array
    {
        $novos = $objetivo
            ? $objetivo->itens()
                ->whereHas('conhecimento', fn ($q) => $q->folhas()->where('estado_dominio', EstadoDominio::NAO_INICIADO))
                ->count()
            : 0;
        $revisoes = Conhecimento::revisaoVencida()->count();

        return ['novos' => $novos, 'revisoes' => $revisoes, 'total' => $novos + $revisoes];
    }

    private function novosAtrasados(?Objetivo $objetivo, Carbon $hoje): int
    {
        return $objetivo
            ? $objetivo->itens()
                ->whereDate('data_planejada', '<', $hoje->toDateString())
                ->whereHas('conhecimento', fn ($q) => $q->folhas()->where('estado_dominio', EstadoDominio::NAO_INICIADO))
                ->count()
            : 0;
    }

    private function semana(?Objetivo $objetivo, array $resumo, array $rotinaSemanal, Carbon $hoje): array
    {
        $inicio = $hoje->copy()->subDays(2);
        $fim = $hoje->copy()->addDays(4);
        $minutos = SessaoPratica::toBase()
            ->whereBetween('data_pratica', [$inicio->toDateString(), $fim->toDateString()])
            ->selectRaw('data_pratica, SUM(minutos_liquidos) as total')
            ->groupBy('data_pratica')
            ->pluck('total', 'data_pratica')
            ->mapWithKeys(fn ($val, $dt) => [Carbon::parse((string) $dt)->toDateString() => (int) $val]);
        $itens = $objetivo
            ? $objetivo->itens()->with('conhecimento')->whereBetween('data_planejada', [$inicio->toDateString(), $fim->toDateString()])->get()->groupBy(fn ($item) => $item->data_planejada?->toDateString())
            : collect();
        $revisoes = Conhecimento::folhas()
            ->whereNotNull('proxima_revisao')
            ->where('estado_dominio', '!=', EstadoDominio::NAO_INICIADO)
            ->whereBetween('proxima_revisao', [$hoje->toDateString(), $fim->toDateString()])
            ->toBase()
            ->selectRaw('proxima_revisao, COUNT(*) as total')
            ->groupBy('proxima_revisao')
            ->pluck('total', 'proxima_revisao')
            ->mapWithKeys(fn ($qtd, $dt) => [Carbon::parse((string) $dt)->toDateString() => (int) $qtd]);
        $dias = [];

        for ($i = -2; $i <= 4; $i++) {
            $data = $hoje->copy()->addDays($i);
            $chave = $data->toDateString();
            $itensDia = $itens->get($chave, collect());
            $diaLivre = $this->cronograma->diaEstaLivre($data, $rotinaSemanal);
            $pendentes = $itensDia->filter(fn ($item) => $item->conhecimento?->estado_dominio === EstadoDominio::NAO_INICIADO)->count();
            $rotulo = match ($i) {
                -2 => 'Anteontem', -1 => 'Ontem', 0 => 'Hoje', 1 => 'Amanhã',
                default => ucfirst($data->locale('pt_BR')->dayName),
            };
            $dias[] = [
                'rotulo' => $rotulo, 'data_fmt' => $data->format('d/m'),
                'is_hoje' => $i === 0, 'is_passado' => $i < 0, 'is_futuro' => $i > 0,
                'somente_revisao' => ! $diaLivre && ! $this->cronograma->diaPermiteConteudoNovo($data, $rotinaSemanal),
                'dia_livre' => $diaLivre, 'minutos' => (int) ($minutos[$chave] ?? 0),
                'pendentes' => $pendentes, 'concluidos' => $itensDia->count() - $pendentes,
                'total_dia' => $itensDia->count(),
                'revisoes_dia' => $diaLivre ? 0 : ($i === 0 ? (int) $resumo['revisoes_hoje'] : (int) ($revisoes[$chave] ?? 0)),
            ];
        }

        return $dias;
    }
}
