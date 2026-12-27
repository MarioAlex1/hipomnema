<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EstadoDominio;
use App\Models\Conhecimento;
use App\Models\Flashcard;
use App\Models\Objetivo;
use App\Models\ObjetivoItem;
use App\Models\RegistroErro;
use App\Models\SessaoPratica;
use Illuminate\Support\Collection;

class DiagnosticoService
{
    public function __construct(
        private readonly MotorRevisaoService $motor,
        private readonly CronogramaService $cronograma,
    ) {
    }

    /** @var array<int, array<int, int>> */
    private array $pesosPorObjetivo = [];
    public function resumoDashboard(?Objetivo $objetivo, ?string $modoCarga = null): array
    {
        $modoCarga = in_array($modoCarga, ['dia_livre', 'dia_trabalho'], true)
            ? $modoCarga
            : session('modo_carga_diaria', 'dia_livre');
        $hojeDiaLivre = $this->cronograma->diaEstaLivre(today());
        $limiteRevisoes = $this->limiteRevisoes($modoCarga);
        $redistribuicao = $this->motor->redistribuirRevisoesAcumuladas($objetivo, $limiteRevisoes, $modoCarga);
        $revisoesVencidas = Conhecimento::revisaoVencida()->count();
        $revisoesHoje = $hojeDiaLivre ? 0 : (int) $redistribuicao['hoje'];
        $revisoesRedistribuidas = $hojeDiaLivre ? 0 : (int) $redistribuicao['redistribuidas'];
        $novosHoje = $this->novosAtivosHoje($objetivo, $modoCarga);

        $diasParaProva = $objetivo?->data_prova
            ? (int) today()->diffInDays($objetivo->data_prova, false)
            : null;

        $totalItensEdital = $objetivo
            ? $objetivo->itens()->whereHas('conhecimento', fn ($q) => $q->folhas())->count()
            : 0;

        $itensDominados = $objetivo
            ? $objetivo->itens()
                ->whereHas('conhecimento', fn ($q) => $q->folhas()->whereIn('estado_dominio', [
                    EstadoDominio::CONSOLIDADO,
                    EstadoDominio::DOMINADO,
                ]))
                ->count()
            : 0;

        $progressoEdital = $totalItensEdital > 0
            ? round(($itensDominados / $totalItensEdital) * 100, 1)
            : 0.0;

        $metricas = $this->metricasEdital($objetivo);
        return [
            'dias_para_prova'   => $diasParaProva,
            'progresso_edital'  => $progressoEdital,
            'itens_concluidos'  => $itensDominados,
            'total_itens'       => $totalItensEdital,
            'revisoes_hoje'     => $revisoesHoje,
            'revisoes_vencidas' => $revisoesVencidas,
            'revisoes_redistribuidas' => $revisoesRedistribuidas,
            'novos_hoje'        => $novosHoje,
            'tarefas_hoje'      => $revisoesHoje + $novosHoje,
            'flashcards_hoje'   => Flashcard::whereDate('proxima_revisao', '<=', today())->count(),
            'erros_pendentes'   => RegistroErro::where('superado', false)->count(),
            'minutos_hoje'      => (int) SessaoPratica::whereDate('data_pratica', today())->sum('minutos_liquidos'),
            'cobertura_edital'  => $metricas['cobertura'],
            'evidencia_real'    => $metricas['evidencia'],
            'dominio_consolidado' => $metricas['dominio'],
        ];
    }

    public function limiteRevisoes(string $modoCarga): int
    {
        return $this->motor->limiteRevisoes($modoCarga);
    }

    private function novosAtivosHoje(?Objetivo $objetivo, string $modoCarga): int
    {
        if (! $objetivo || $modoCarga === 'dia_trabalho' || ! $this->cronograma->diaPermiteConteudoNovo(today())) {
            return 0;
        }

        $adiados = session('adiados_' . today()->toDateString(), []);

        return $objetivo->itens()
            ->whereDate('data_planejada', today())
            ->when($adiados !== [], fn ($q) => $q->whereNotIn('conhecimento_id', $adiados))
            ->whereHas('conhecimento', fn ($q) => $q->folhas()->where('estado_dominio', EstadoDominio::NAO_INICIADO))
            ->limit(4)
            ->get()
            ->count();
    }

    /** @return array{cobertura:int,evidencia:int,dominio:int} */
    public function metricasEdital(?Objetivo $objetivo): array
    {
        if (! $objetivo) {
            return ['cobertura' => 0, 'evidencia' => 0, 'dominio' => 0];
        }

        $folhaIds = $objetivo->itens()
            ->whereHas('conhecimento', fn ($q) => $q->folhas())
            ->pluck('conhecimento_id');

        if ($folhaIds->isEmpty()) {
            return ['cobertura' => 0, 'evidencia' => 0, 'dominio' => 0];
        }

        $folhas = Conhecimento::whereIn('id', $folhaIds)->get(['id', 'estado_dominio']);
        $evidencia = Conhecimento::whereIn('id', $folhaIds)
            ->where(function ($query): void {
                $query->whereNotNull('ultima_interacao_real')
                    ->orWhereHas('sessoes')
                    ->orWhereHas('questoes', fn ($q) => $q->where('vezes_resolvidas', '>', 0))
                    ->orWhereHas('flashcards', fn ($q) => $q
                        ->where('revisoes_certas', '>', 0)
                        ->orWhere('revisoes_erradas', '>', 0));
            })
            ->count();

        return [
            'cobertura' => $folhas->filter(fn (Conhecimento $c) => $c->estado_dominio !== EstadoDominio::NAO_INICIADO)->count(),
            'evidencia' => $evidencia,
            'dominio' => $folhas->filter(fn (Conhecimento $c) => in_array($c->estado_dominio, [EstadoDominio::CONSOLIDADO, EstadoDominio::DOMINADO], true))->count(),
        ];
    }

    /** @return array{score:int,saude:string,cobertura:string,erros:int,taxa:float} */
    public function scoreSaude(Conhecimento $conhecimento, ?Objetivo $objetivo = null): array
    {
        $erros = $conhecimento->relationLoaded('erros')
            ? $conhecimento->erros->where('superado', false)->count()
            : (int) $conhecimento->erros()->where('superado', false)->count();
        $resolvidas = (int) $conhecimento->total_questoes;
        $taxa = $resolvidas > 0 ? round(($conhecimento->total_acertos / $resolvidas) * 100, 1) : 0.0;
        $peso = $objetivo ? ($this->pesosDoObjetivo($objetivo)[$conhecimento->id] ?? 1) : 1;
        $score = $peso + ($erros * 5) + ($resolvidas < 5 ? 3 : 0) + ($taxa < 75 ? 2 : 0);
        if ($conhecimento->proxima_revisao?->lte(today())) $score += 5;
        if ($conhecimento->ultima_interacao_real?->gte(now()->subDays(2))) $score -= 2;
        return ['score' => max(0, $score), 'saude' => $score >= 8 ? 'Crítico' : ($score >= 5 ? 'Atenção' : 'Estável'), 'cobertura' => $resolvidas === 0 ? 'Sem questões' : ($resolvidas < 5 ? 'Poucas questões (< 5)' : ($taxa < 75 ? 'Insuficiente' : 'Confiável')), 'erros' => $erros, 'taxa' => $taxa];
    }

    /** @return Collection<int, Flashcard> */
    public function filaFlashcards(?Objetivo $objetivo, string $modoCarga = 'dia_livre'): Collection
    {
        $limite = $modoCarga === 'dia_trabalho' ? 8 : 15;
        return Flashcard::with('conhecimento.erros')
            ->where(fn ($q) => $q->whereNull('proxima_revisao')->orWhereDate('proxima_revisao', '<=', today()))
            ->get()
            ->sortByDesc(fn (Flashcard $f) => $this->scoreSaude($f->conhecimento, $objetivo)['score'])
            ->take($limite)
            ->values();
    }

    /** @return array<int, int> */
    private function pesosDoObjetivo(Objetivo $objetivo): array
    {
        if (! array_key_exists($objetivo->id, $this->pesosPorObjetivo)) {
            $this->pesosPorObjetivo[$objetivo->id] = ObjetivoItem::query()
                ->where('objetivo_id', $objetivo->id)
                ->pluck('peso', 'conhecimento_id')
                ->map(fn ($peso): int => max(1, (int) $peso))
                ->all();
        }

        return $this->pesosPorObjetivo[$objetivo->id];
    }

    /**
     * @return Collection<int, Conhecimento>
     */
    public function revisoesPendentes(?Objetivo $objetivo, int $limite = 8, string $modoCarga = 'dia_livre'): Collection
    {
        $vencidas = Conhecimento::with('pai')
            ->withCount(['flashcards', 'erros as erros_pendentes_count' => fn ($q) => $q->where('superado', false)])
            ->revisaoVencida()
            ->get();

        $ordenadas = $this->motor->ordenarRevisoesAtrasadas($vencidas, $objetivo);

        $planoHoje = $this->motor->planoHojeRedistribuido($objetivo, null, $modoCarga);
        if ($planoHoje !== null) {
            return $ordenadas->whereIn('id', $planoHoje)->take($limite)->values();
        }

        return $ordenadas->take($limite)->values();
    }
}
