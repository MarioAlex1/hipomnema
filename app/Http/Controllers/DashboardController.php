<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Objetivo;
use App\Services\DashboardService;
use App\Services\MotorRevisaoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardService $dashboard): View
    {
        $modoQuery = $request->string('modo_carga')->toString();
        if (in_array($modoQuery, ['dia_livre', 'dia_trabalho'], true)) {
            session(['modo_carga_diaria' => $modoQuery]);
        }

        $modoCarga = session('modo_carga_diaria', 'dia_livre');
        if (! in_array($modoCarga, ['dia_livre', 'dia_trabalho'], true)) {
            $modoCarga = 'dia_livre';
        }

        return view('dashboard', $dashboard->dados($modoCarga));
    }

    public function alterarModoCarga(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'modo_carga' => ['required', 'in:dia_livre,dia_trabalho'],
        ]);

        session(['modo_carga_diaria' => $dados['modo_carga']]);

        return back();
    }

    public function adiar(Request $request): RedirectResponse
    {
        $dados = $request->validate(['conhecimento_id' => ['required', 'exists:conhecimentos,id']]);
        $chave = 'adiados_' . today()->toDateString();
        $adiados = session($chave, []);
        if (! in_array((int) $dados['conhecimento_id'], $adiados, true)) {
            $adiados[] = (int) $dados['conhecimento_id'];
        }
        session([$chave => $adiados]);

        return back()->with('sucesso', 'Assunto movido para o fim da fila de hoje.');
    }

    public function redistribuirRevisoes(MotorRevisaoService $motor): RedirectResponse
    {
        $objetivo = Objetivo::where('ativo', true)->first();
        $modoCarga = session('modo_carga_diaria', 'dia_livre');
        $tetoHoje = $motor->limiteRevisoes($modoCarga);
        $resultado = $motor->redistribuirRevisoesAcumuladas($objetivo, $tetoHoje, $modoCarga);

        if ($resultado['redistribuidas'] === 0) {
            return back()->with('sucesso', 'As revisões já estão equilibradas.');
        }

        return back()->with(
            'sucesso',
            "{$resultado['redistribuidas']} revisões redistribuídas em {$resultado['dias']} dias (até {$resultado['ate']}): {$resultado['hoje']} para hoje."
        );
    }
}
