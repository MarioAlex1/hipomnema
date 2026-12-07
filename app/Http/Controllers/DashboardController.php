<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\EstadoDominio;
use App\Enums\CausaErro;
use App\Models\Banca;
use App\Models\Conhecimento;
use App\Models\Objetivo;
use App\Models\RegistroErro;
use App\Services\CicloService;
use App\Services\DiagnosticoService;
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

        $datasPlanejadas = $objetivo && $objetivo->cicloBlocos->isNotEmpty()
            ? $objetivo->itens()
                ->whereIn('conhecimento_id', $objetivo->cicloBlocos->pluck('conhecimento_id'))
                ->get()
                ->mapWithKeys(fn ($item) => [$item->conhecimento_id => $item->data_planejada])
            : collect();

        return view('dashboard', [
            'objetivo'          => $objetivo,
            'resumo'            => $resumo,
            'blocoAtual'        => $blocoAtual,
            'cicloBlocos'       => $objetivo?->cicloBlocos ?? collect(),
            'datasPlanejadas'   => $datasPlanejadas,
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
}