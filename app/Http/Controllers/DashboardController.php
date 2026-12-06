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
        $objetivo = Objetivo::with(['banca', 'cicloBlocos.conhecimento'])
            ->where('ativo', true)
            ->first();

        $resumo     = $diagnostico->resumoDashboard($objetivo);
        $blocoAtual = $objetivo ? $ciclo->blocoAtual($objetivo) : null;

        // Percentuais para a barra de cobertura do edital (topo do protótipo)
        $totalTopicos = Conhecimento::whereNotNull('parent_id')->count();
        $cobertura = [];
        foreach (EstadoDominio::cases() as $estado) {
            $qtd = Conhecimento::whereNotNull('parent_id')
                ->where('estado_dominio', $estado)
                ->count();
            $cobertura[$estado->value] = $totalTopicos > 0 ? round(($qtd / $totalTopicos) * 100) : 0;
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

        return view('dashboard', [
            'objetivo'          => $objetivo,
            'resumo'            => $resumo,
            'blocoAtual'        => $blocoAtual,
            'cicloBlocos'       => $objetivo?->cicloBlocos ?? collect(),
            'cobertura'         => $cobertura,
            'revisoesPendentes' => $revisoesPendentes,
            'metasHoje'         => $metasHoje,
            'errosPendentes'    => RegistroErro::where('superado', false)->count(),
            'topicos'           => Conhecimento::with('pai')->whereNotNull('parent_id')->orderBy('titulo')->get(),
            'bancas'            => Banca::orderBy('nome')->get(),
            'causasErro'        => CausaErro::cases(),
        ]);
    }
}