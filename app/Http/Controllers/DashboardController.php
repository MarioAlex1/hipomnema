<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\EstadoDominio;
use App\Enums\CausaErro;
use App\Models\Banca;
use App\Models\Conhecimento;
use App\Models\Objetivo;
use App\Models\RegistroErro;
use App\Models\SessaoPratica;
use App\Services\CicloService;
use App\Services\DiagnosticoService;
use App\Services\MotorRevisaoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(DiagnosticoService $diagnostico, CicloService $ciclo): View
    {
        $objetivo = Objetivo::with(['banca', 'cicloBlocos.conhecimento.pai'])
            ->where('ativo', true)
            ->first();

        $resumo     = $diagnostico->resumoDashboard($objetivo);
        $blocoAtual = $objetivo ? $ciclo->blocoAtual($objetivo) : null;

        // Percentuais para a barra de cobertura do edital
        $contagensPorEstado = Conhecimento::whereNotNull('parent_id')
            ->toBase()
            ->selectRaw('estado_dominio, COUNT(*) as total')
            ->groupBy('estado_dominio')
            ->pluck('total', 'estado_dominio');

        $totalTopicos = (int) $contagensPorEstado->sum();
        $cobertura = [];
        foreach (EstadoDominio::cases() as $estado) {
            $qtd = (int) ($contagensPorEstado[$estado->value] ?? 0);
            $cobertura[$estado->value] = [
                'label'   => $estado->label(),
                'qtd'     => $qtd,
                'pct'     => $totalTopicos > 0 ? (int) round(($qtd / $totalTopicos) * 100) : 0,
                'largura' => $totalTopicos > 0 ? round(($qtd / $totalTopicos) * 100, 2) : 0.0,
            ];
        }

        $revisoesPendentes = Conhecimento::with('pai')
            ->withCount(['flashcards', 'erros as erros_pendentes_count' => fn ($q) => $q->where('superado', false)])
            ->revisaoVencida()
            ->orderBy('proxima_revisao')
            ->limit(15)
            ->get();

        $metasHoje = $objetivo
            ? $objetivo->itens()
                ->with('conhecimento.pai')
                ->whereHas('conhecimento', fn ($q) => $q->where('estado_dominio', EstadoDominio::NAO_INICIADO))
                ->orderBy('data_planejada')
                ->limit(4)
                ->get()
            : collect();

        $itensCiclo = $objetivo && $objetivo->cicloBlocos->isNotEmpty()
            ? $objetivo->itens()
                ->whereIn('conhecimento_id', $objetivo->cicloBlocos->pluck('conhecimento_id'))
                ->get()
                ->keyBy('conhecimento_id')
            : collect();

        // Linha do tempo da semana (-2d, Ontem, Hoje, Amanhã, +3d)
        $hoje = today();
        $inicioSemana = $hoje->copy()->subDays(2);
        $fimSemana = $hoje->copy()->addDays(4);

        $minutosPorDia = SessaoPratica::toBase()
            ->whereBetween('data_pratica', [$inicioSemana->toDateString(), $fimSemana->toDateString()])
            ->selectRaw('data_pratica, SUM(minutos_liquidos) as total')
            ->groupBy('data_pratica')
            ->pluck('total', 'data_pratica')
            ->mapWithKeys(fn ($val, $dt) => [Carbon::parse((string) $dt)->toDateString() => (int) $val]);

        $itensSemana = $objetivo
            ? $objetivo->itens()
                ->with('conhecimento')
                ->whereBetween('data_planejada', [$inicioSemana->toDateString(), $fimSemana->toDateString()])
                ->get()
                ->groupBy(fn ($item) => $item->data_planejada?->toDateString())
            : collect();

        $revisoesPorDia = Conhecimento::whereNotNull('proxima_revisao')
            ->where('estado_dominio', '!=', EstadoDominio::NAO_INICIADO)
            ->whereBetween('proxima_revisao', [$hoje->toDateString(), $fimSemana->toDateString()])
            ->toBase()
            ->selectRaw('proxima_revisao, COUNT(*) as total')
            ->groupBy('proxima_revisao')
            ->pluck('total', 'proxima_revisao')
            ->mapWithKeys(fn ($qtd, $dt) => [Carbon::parse((string) $dt)->toDateString() => (int) $qtd]);

        $semanaDias = [];
        for ($i = -2; $i <= 4; $i++) {
            $data = $hoje->copy()->addDays($i);
            $chave = $data->toDateString();
            $itensDia = $itensSemana->get($chave, collect());

            $rotuloDia = match ($i) {
                -1      => 'Ontem',
                0       => 'Hoje',
                1       => 'Amanhã',
                default => ucfirst($data->locale('pt_BR')->minDayName),
            };

            $pendentesDia = $itensDia->filter(
                fn ($it) => $it->conhecimento?->estado_dominio === EstadoDominio::NAO_INICIADO
            )->count();
            $concluidosDia = $itensDia->count() - $pendentesDia;

            $semanaDias[] = [
                'rotulo'       => $rotuloDia,
                'data_fmt'     => $data->format('d/m'),
                'is_hoje'      => $i === 0,
                'is_passado'   => $i < 0,
                'is_futuro'    => $i > 0,
                'minutos'      => (int) ($minutosPorDia[$chave] ?? 0),
                'pendentes'    => $pendentesDia,
                'concluidos'   => $concluidosDia,
                'total_dia'    => $itensDia->count(),
                'revisoes_dia' => $i === 0
                    ? (int) $resumo['revisoes_hoje']
                    : (int) ($revisoesPorDia[$chave] ?? 0),
            ];
        }

        $atrasadosTotal = $objetivo
            ? $objetivo->itens()
                ->whereDate('data_planejada', '<', $hoje->toDateString())
                ->whereHas('conhecimento', fn ($q) => $q->where('estado_dominio', EstadoDominio::NAO_INICIADO))
                ->count()
            : 0;

        // Sequência de dias seguidos estudando (streak)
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

        return view('dashboard', [
            'objetivo'          => $objetivo,
            'resumo'            => $resumo,
            'blocoAtual'        => $blocoAtual,
            'cicloBlocos'       => $objetivo?->cicloBlocos ?? collect(),
            'itensCiclo'        => $itensCiclo,
            'semanaDias'        => $semanaDias,
            'atrasadosTotal'    => $atrasadosTotal,
            'sequenciaDias'     => $sequenciaDias,
            'cobertura'         => $cobertura,
            'totalTopicos'      => $totalTopicos,
            'revisoesPendentes' => $revisoesPendentes,
            'metasHoje'         => $metasHoje,
            'errosPendentes'    => RegistroErro::where('superado', false)->count(),
            'topicos'           => Conhecimento::with('pai')->whereNotNull('parent_id')->orderBy('titulo')->get(),
            'bancas'            => Banca::orderBy('nome')->get(),
            'causasErro'        => CausaErro::cases(),
        ]);
    }

    public function redistribuirRevisoes(MotorRevisaoService $motor): RedirectResponse
    {
        $objetivo = Objetivo::where('ativo', true)->first();
        $resultado = $motor->redistribuirRevisoesAcumuladas($objetivo);

        if ($resultado['redistribuidas'] === 0) {
            return back()->with('sucesso', 'As revisões já estão equilibradas.');
        }

        return back()->with(
            'sucesso',
            "{$resultado['redistribuidas']} revisões redistribuídas em {$resultado['dias']} dias (até {$resultado['ate']}): {$resultado['hoje']} para hoje."
        );
    }
}