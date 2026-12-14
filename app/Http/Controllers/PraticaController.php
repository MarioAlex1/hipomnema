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
            'contexto'         => ['nullable', 'boolean'],
        ]);

        $dados['data_pratica'] ??= today()->toDateString();
        $contexto = (bool) ($dados['contexto'] ?? false);
        $blocoIdRegistrado = null;

        DB::transaction(function () use ($dados, $motor, $ciclo, &$blocoIdRegistrado): void {
            $blocoId = $dados['ciclo_bloco_id'] ?? null;
            $blocoIdRegistrado = $blocoId ? (int) $blocoId : null;
            unset($dados['ciclo_bloco_id']);
            unset($dados['contexto']);

            $sessao = SessaoPratica::create($dados);
            $motor->processarSessao($sessao);

            if ($blocoId) {
                $bloco = CicloBloco::find($blocoId);
                if ($bloco) {
                    $ciclo->registrarMinutos($bloco, (int) $dados['minutos_liquidos']);
                }
            }
        });

        if ($contexto && $blocoIdRegistrado) {
            $bloco = CicloBloco::with('conhecimento')->find($blocoIdRegistrado);
            if ($bloco?->conhecimento_id) {
                $restante = max(0, (int) $bloco->minutos_meta - (int) $bloco->minutos_feitos);
                return redirect()->route('estudar.show', array_filter([
                    'conhecimento' => $bloco->conhecimento_id,
                    'ciclo_bloco_id' => $bloco->id,
                    'minutos' => $restante > 0 ? $restante : null,
                    'modo' => 'estudo',
                ]))->with('sucesso', 'Contexto concluído. Agora aprofunde o subtema.');
            }
        }

        return back()->with('sucesso', 'Sessão registrada e revisão atualizada!');
    }
}
