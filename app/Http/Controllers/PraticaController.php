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
            'questoes_feitas'  => ['nullable', 'integer', 'min:0'],
            'flashcards_feitos' => ['nullable', 'integer', 'min:0'],
            'minutos_liquidos' => ['required', 'integer', 'min:1'],
            'data_pratica'     => ['nullable', 'date'],
            'contexto'         => ['nullable', 'boolean'],
            'grupo_id'         => ['nullable', 'integer', 'exists:conhecimentos,id'],
            'subtema_indice'   => ['nullable', 'integer', 'min:0'],
            'subtemas_total'   => ['nullable', 'integer', 'min:1'],
            'acao_apos_concluir' => ['nullable', 'in:proximo,permanecer'],
        ]);

        $dados['data_pratica'] ??= today()->toDateString();
        $contexto = (bool) ($dados['contexto'] ?? false);
        $acaoAposConcluir = $dados['acao_apos_concluir'] ?? 'proximo';
        $blocoIdRegistrado = null;
        $conhecimentoId = (int) $dados['conhecimento_id'];
        $grupoId = $dados['grupo_id'] ?? null;
        $subtemaIndice = $dados['subtema_indice'] ?? null;

        $grupo = null;
        $subtemas = collect();
        $primeiroSubtema = null;
        $proximoSubtema = null;

        if ($acaoAposConcluir !== 'permanecer' && $contexto) {
            $grupo = \App\Models\Conhecimento::find($conhecimentoId);
            $subtemas = $grupo?->nosFolhaDescendentes()->sortBy('id')->values() ?? collect();
            $primeiroSubtema = $subtemas->first();
        } elseif ($acaoAposConcluir !== 'permanecer' && ! $contexto && $grupoId !== null && $subtemaIndice !== null) {
            $grupo = \App\Models\Conhecimento::find($grupoId);
            $subtemas = $grupo?->nosFolhaDescendentes()->sortBy('id')->values() ?? collect();
            $proximoSubtema = $subtemas->get(((int) $subtemaIndice) + 1);
        }

        $temProximoSubtema = ($contexto && $acaoAposConcluir !== 'permanecer' && ($primeiroSubtema !== null || ! empty($dados['ciclo_bloco_id'])))
            || (! $contexto && $acaoAposConcluir !== 'permanecer' && $proximoSubtema !== null);
        $temCriterioEstudo = (int) $dados['total_questoes'] > 0
            || (int) ($dados['questoes_feitas'] ?? 0) > 0
            || (int) ($dados['flashcards_feitos'] ?? 0) > 0;

        DB::transaction(function () use ($dados, $motor, $ciclo, &$blocoIdRegistrado, $temCriterioEstudo, $temProximoSubtema): void {
            $blocoId = $dados['ciclo_bloco_id'] ?? null;
            $blocoIdRegistrado = $blocoId ? (int) $blocoId : null;
            unset($dados['ciclo_bloco_id']);
            unset($dados['questoes_feitas']);
            unset($dados['flashcards_feitos']);
            unset($dados['contexto']);
            unset($dados['grupo_id'], $dados['subtema_indice'], $dados['subtemas_total'], $dados['acao_apos_concluir']);

            $sessao = SessaoPratica::create($dados);
            $motor->processarSessao($sessao);

            if ($blocoId) {
                $bloco = CicloBloco::find($blocoId);
                if ($bloco) {
                    $ciclo->registrarMinutos($bloco, (int) $dados['minutos_liquidos'], $temCriterioEstudo && ! $temProximoSubtema);
                }
            }
        });

        if ($acaoAposConcluir !== 'permanecer' && $contexto) {
            $bloco = $blocoIdRegistrado ? CicloBloco::with('conhecimento')->find($blocoIdRegistrado) : null;

            if ($primeiroSubtema || $bloco?->conhecimento_id) {
                $restante = $bloco
                    ? max(0, (int) $bloco->minutos_meta - (int) $bloco->minutos_feitos)
                    : 0;
                $minutosPlanejados = $restante > 0 ? $restante : (int) ($bloco?->minutos_meta ?? 0);
                $minutosPorSubtema = $bloco && $subtemas->count() > 0
                    ? max(1, intdiv(max(1, $minutosPlanejados), $subtemas->count()))
                    : null;

                return redirect()->route('estudar.show', array_filter([
                    'conhecimento' => $primeiroSubtema?->id ?? $bloco?->conhecimento_id,
                    'ciclo_bloco_id' => $bloco?->id,
                    'minutos' => $minutosPorSubtema,
                    'modo' => 'estudo',
                    'grupo_id' => $conhecimentoId,
                    'subtema_indice' => 0,
                    'subtemas_total' => $subtemas->count() ?: null,
                ], fn ($v) => $v !== null))->with('sucesso', 'Contexto concluído. Agora aprofunde o subtema.');
            }
        }

        if ($acaoAposConcluir !== 'permanecer' && ! $contexto && $proximoSubtema) {
            $blocoAtual = $blocoIdRegistrado ? CicloBloco::find($blocoIdRegistrado) : null;
            $restante = $blocoAtual
                ? max(0, (int) $blocoAtual->minutos_meta - (int) $blocoAtual->minutos_feitos)
                : (int) $dados['minutos_liquidos'];
            $subtemasRestantes = max(1, $subtemas->count() - ((int) $subtemaIndice + 1));
            $minutosPlanejados = $restante > 0 ? $restante : (int) ($blocoAtual?->minutos_meta ?? $restante);
            $minutosProximo = max(1, intdiv(max(1, $minutosPlanejados), $subtemasRestantes));

            return redirect()->route('estudar.show', [
                'conhecimento' => $proximoSubtema->id,
                'ciclo_bloco_id' => $blocoIdRegistrado,
                'minutos' => $minutosProximo,
                'modo' => 'estudo',
                'grupo_id' => $grupoId,
                'subtema_indice' => ((int) $subtemaIndice) + 1,
                'subtemas_total' => $subtemas->count(),
            ])->with('sucesso', 'Subtema concluído. Continue pelo próximo subtema.');
        }

        return back()->with('sucesso', 'Sessão registrada e revisão atualizada!');
    }
}
