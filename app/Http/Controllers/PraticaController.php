<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\CicloBloco;
use App\Models\SessaoPratica;
use App\Services\CicloService;
use App\Services\MotorRevisaoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PraticaController extends Controller
{
    public function store(Request $request, MotorRevisaoService $motor, CicloService $ciclo): RedirectResponse
    {
        $dados = $request->validate([
            'conhecimento_id'  => ['required', 'exists:conhecimentos,id'],
            'banca_id'         => ['nullable', 'exists:bancas,id'],
            'ciclo_bloco_id'   => ['nullable', 'exists:ciclo_blocos,id'],
            'tipo'             => ['required', 'in:TEORIA,REVISAO_ATIVA,QUESTOES'],
            'total_questoes'   => ['required', 'integer', 'min:0'],
            'acertos'          => ['required', 'integer', 'min:0', 'lte:total_questoes'],
            'minutos_liquidos' => ['required', 'integer', 'min:1'],
            'data_pratica'     => ['nullable', 'date'],
        ]);

        $dados['data_pratica'] ??= today()->toDateString();

        DB::transaction(function () use ($dados, $motor, $ciclo): void {
            $blocoId = $dados['ciclo_bloco_id'] ?? null;
            unset($dados['ciclo_bloco_id']);

            $sessao = SessaoPratica::create($dados);
            $motor->processarSessao($sessao);

            if ($blocoId) {
                $bloco = CicloBloco::find($blocoId);
                if ($bloco) {
                    $ciclo->registrarMinutos($bloco, (int) $dados['minutos_liquidos']);
                }
            }
        });

        return back()->with('sucesso', 'Sessão registrada e revisão atualizada!');
    }
}