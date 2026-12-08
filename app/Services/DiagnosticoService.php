<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EstadoDominio;
use App\Models\Conhecimento;
use App\Models\Flashcard;
use App\Models\Objetivo;
use App\Models\RegistroErro;
use App\Models\SessaoPratica;
use Illuminate\Support\Collection;

class DiagnosticoService
{
    public function __construct(private readonly MotorRevisaoService $motor)
    {
    }
    public function resumoDashboard(?Objetivo $objetivo): array
    {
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
            'revisoes_hoje'     => Conhecimento::revisaoVencida()->count(),
            'flashcards_hoje'   => Flashcard::whereDate('proxima_revisao', '<=', today())->count(),
            'erros_pendentes'   => RegistroErro::where('superado', false)->count(),
            'minutos_hoje'      => (int) SessaoPratica::whereDate('data_pratica', today())->sum('minutos_liquidos'),
            'cobertura_edital'  => $metricas['cobertura'],
            'evidencia_real'    => $metricas['evidencia'],
            'dominio_consolidado' => $metricas['dominio'],
        ];
    }

    /** @return array{cobertura:int,evidencia:int,dominio:int} */
    public function metricasEdital(?Objetivo $objetivo): array
    {
        $folhas = $objetivo?->itens()->with('conhecimento')->get()->pluck('conhecimento')->filter(fn ($c) => $c?->isFolha()) ?? collect();
        return [
            'cobertura' => $folhas->filter(fn (Conhecimento $c) => $c->estado_dominio !== EstadoDominio::NAO_INICIADO)->count(),
            'evidencia' => $folhas->filter(fn (Conhecimento $c) => $c->ultima_interacao_real !== null || $c->sessoes()->exists() || $c->questoes()->where('vezes_resolvidas', '>', 0)->exists() || $c->flashcards()->where(fn ($q) => $q->where('revisoes_certas', '>', 0)->orWhere('revisoes_erradas', '>', 0))->exists())->count(),
            'dominio' => $folhas->filter(fn (Conhecimento $c) => in_array($c->estado_dominio, [EstadoDominio::CONSOLIDADO, EstadoDominio::DOMINADO], true))->count(),
        ];
    }

    /** @return array{score:int,saude:string,cobertura:string,erros:int,taxa:float} */
    public function scoreSaude(Conhecimento $conhecimento, ?Objetivo $objetivo = null): array
    {
        $erros = (int) $conhecimento->erros()->where('superado', false)->count();
        $resolvidas = (int) $conhecimento->total_questoes;
        $taxa = $resolvidas > 0 ? round(($conhecimento->total_acertos / $resolvidas) * 100, 1) : 0.0;
        $peso = (int) ($objetivo?->itens()->where('conhecimento_id', $conhecimento->id)->value('peso') ?? 1);
        $score = $peso + ($erros * 5) + ($resolvidas < 5 ? 3 : 0) + ($taxa < 75 ? 2 : 0);
        if ($conhecimento->proxima_revisao?->lte(today())) $score += 5;
        if ($conhecimento->ultima_interacao_real?->gte(now()->subDays(2))) $score -= 2;
        return ['score' => max(0, $score), 'saude' => $score >= 8 ? 'Crítico' : ($score >= 5 ? 'Atenção' : 'Estável'), 'cobertura' => $resolvidas === 0 ? 'Sem questões' : ($resolvidas < 5 ? 'Poucas questões (< 5)' : ($taxa < 75 ? 'Insuficiente' : 'Confiável')), 'erros' => $erros, 'taxa' => $taxa];
    }

    /** @return Collection<int, Flashcard> */
    public function filaFlashcards(?Objetivo $objetivo, string $modoCarga = 'dia_livre'): Collection
    {
        $limite = $modoCarga === 'dia_trabalho' ? 8 : 15;
        return Flashcard::with('conhecimento')->where(fn ($q) => $q->whereNull('proxima_revisao')->orWhereDate('proxima_revisao', '<=', today()))->get()->sortByDesc(fn (Flashcard $f) => $this->scoreSaude($f->conhecimento, $objetivo)['score'])->take($limite)->values();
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

        if ($modoCarga === 'dia_trabalho') {
            $pesos = $objetivo
                ? \App\Models\ObjetivoItem::where('objetivo_id', $objetivo->id)->pluck('peso', 'conhecimento_id')
                : collect();

            return $ordenadas->sort(function (Conhecimento $a, Conhecimento $b) use ($pesos): int {
                $errosA = (int) ($a->erros_pendentes_count ?? 0);
                $errosB = (int) ($b->erros_pendentes_count ?? 0);
                if ($errosA !== $errosB) {
                    return $errosB <=> $errosA;
                }

                $pesoA = (int) ($pesos[$a->id] ?? 0);
                $pesoB = (int) ($pesos[$b->id] ?? 0);
                if ($pesoA !== $pesoB) {
                    return $pesoB <=> $pesoA;
                }

                return $a->id <=> $b->id;
            })->take($limite)->values();
        }

        $planoHoje = $this->motor->planoHojeRedistribuido($objetivo);
        if ($planoHoje !== null && $planoHoje !== []) {
            $filtradas = $ordenadas->whereIn('id', $planoHoje)->values();
            if ($filtradas->isNotEmpty()) {
                return $filtradas->take($limite)->values();
            }
        }

        return $ordenadas->take($limite)->values();
    }
}
