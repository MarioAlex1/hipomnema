<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CausaErro;
use App\Models\Banca;
use App\Models\CicloBloco;
use App\Models\Conhecimento;
use App\Models\Objetivo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EstudoController extends Controller
{
    public function show(Request $request, Conhecimento $conhecimento): View|RedirectResponse
    {
        if (! $conhecimento->isFolha()) {
            $folha = $conhecimento->nosFolhaDescendentes()->sortBy('id')->first();

            if ($folha) {
                return redirect()
                    ->route('estudar.show', $folha)
                    ->with('info', 'Escolha um subtema atômico para estudar e registrar seu progresso.');
            }
        }

        $conhecimento->load([
            'pai.pai.pai',
            'filhos' => fn ($q) => $q->with('filhos')->orderBy('id'),
            'flashcards' => fn ($q) => $q->orderBy('proxima_revisao')->orderBy('id'),
            'questoes.banca',
            'erros' => fn ($q) => $q->where('superado', false)->latest(),
            'sessoes' => fn ($q) => $q->latest('data_pratica')->limit(5),
        ]);
        $conhecimento->questoes->each(fn ($questao) => $questao->setAttribute('alternativas_exibicao', $questao->alternativasEmbaralhadas()));

        $objetivo = Objetivo::with('banca')->where('ativo', true)->first();
        $blocoCiclo = null;

        if ($request->filled('ciclo_bloco_id')) {
            $blocoCiclo = CicloBloco::with('conhecimento')->find($request->integer('ciclo_bloco_id'));
        }

        // Fallback: sobe na hierarquia (subassunto -> assunto -> disciplina) para achar o bloco no ciclo ativo
        if (! $blocoCiclo && $objetivo) {
            $idsHierarquia = [];
            $atual = $conhecimento;
            while ($atual) {
                $idsHierarquia[] = $atual->id;
                $atual = $atual->pai;
            }

            $blocoCiclo = CicloBloco::with('conhecimento')
                ->where('objetivo_id', $objetivo->id)
                ->whereIn('conhecimento_id', $idsHierarquia)
                ->first();
        }

        $minutosUrl = $request->integer('minutos');
        $minutosUrl = $minutosUrl > 0 ? $minutosUrl : null;
        $ehContexto = ! $conhecimento->isFolha();
        $minutosRestantes = $blocoCiclo
            ? max(0, (int) $blocoCiclo->minutos_meta - (int) $blocoCiclo->minutos_feitos)
            : ($minutosUrl ?? 0);
        // O contexto orienta o estudo, mas não deve consumir sozinho toda a meta.
        $minutosContexto = min(15, max(1, $minutosRestantes ?: 15));
        $grupoId = $request->integer('grupo_id') ?: ($ehContexto ? $conhecimento->id : null);
        $subtemasGrupo = $grupoId
            ? (Conhecimento::find($grupoId)?->nosFolhaDescendentes() ?? collect())->sortBy('id')->values()
            : collect();
        $subtemasTotal = $subtemasGrupo->count();
        $minutosSubtema = $subtemasTotal > 0 && $ehContexto
            ? max(1, intdiv(max(1, $minutosRestantes), $subtemasTotal))
            : ($minutosUrl ?? $minutosRestantes);
        $subtemaIndice = $subtemasGrupo->search(fn (Conhecimento $item) => $item->id === $conhecimento->id);

        $modoUrl = $request->string('modo')->toString();
        $tipoQuery = $request->string('tipo')->toString();

        if (in_array($tipoQuery, ['TEORIA', 'REVISAO_ATIVA', 'QUESTOES'], true)) {
            $tipoSessaoPadrao = $tipoQuery;
        } elseif ($modoUrl === 'revisao') {
            $tipoSessaoPadrao = 'REVISAO_ATIVA';
        } elseif ($modoUrl === 'estudo') {
            $tipoSessaoPadrao = $conhecimento->intervalo_dias === 0 ? 'TEORIA' : 'QUESTOES';
        } else {
            $tipoSessaoPadrao = $conhecimento->intervalo_dias === 0 ? 'TEORIA' : 'REVISAO_ATIVA';
        }

        return view('estudar.show', [
            'conhecimento'     => $conhecimento,
            'blocoCiclo'       => $blocoCiclo,
            'minutosUrl'       => $ehContexto ? ($minutosUrl ?? $minutosContexto) : ($minutosUrl ?? ($minutosRestantes > 0 ? $minutosRestantes : null)),
            'minutosRestantes' => $minutosRestantes,
            'minutosContexto'  => $minutosContexto,
            'grupoId'           => $grupoId,
            'subtemasTotal'     => $subtemasTotal,
            'subtemaIndice'     => $subtemaIndice === false ? null : $subtemaIndice,
            'minutosSubtema'    => $minutosSubtema,
            'modoUrl'          => $modoUrl,
            'tipoSessaoPadrao' => $tipoSessaoPadrao,
            'objetivo'         => $objetivo,
            'bancas'           => Banca::orderBy('nome')->get(),
            'causasErro'       => CausaErro::cases(),
            'ehContexto'       => $ehContexto,
        ]);
    }

    public function salvarResumo(Request $request, Conhecimento $conhecimento): RedirectResponse|JsonResponse
    {
        $dados = $request->validate([
            'resumo' => ['nullable', 'string'],
        ]);

        $conhecimento->update(['resumo' => $dados['resumo']]);

        if ($request->expectsJson()) {
            return response()->json([
                'sucesso'  => true,
                'mensagem' => 'Material e anotações do tópico salvos!',
            ]);
        }

        return back()->with('sucesso', 'Material e anotações do tópico salvos!');
    }

    public function adicionarLink(Request $request, Conhecimento $conhecimento): RedirectResponse|JsonResponse
    {
        $dados = $request->validate([
            'titulo' => ['required', 'string', 'max:140'],
            'url'    => ['required', 'url:http,https', 'max:500'],
            'ordem'  => ['nullable', 'integer', 'min:1', 'max:999'],
            'etapa'  => ['nullable', 'in:CONCEITO,APROFUNDAMENTO,EXERCICIOS'],
        ]);

        $links = $conhecimento->links_estudo ?? [];
        $links[] = [
            'titulo' => trim($dados['titulo']),
            'url'    => trim($dados['url']),
            'ordem'  => (int) ($dados['ordem'] ?? count($links) + 1),
            'etapa'  => $dados['etapa'] ?? 'CONCEITO',
        ];

        $conhecimento->update(['links_estudo' => collect($links)->sortBy('ordem')->values()->all()]);

        if ($request->expectsJson()) {
            return response()->json([
                'sucesso'  => true,
                'links'    => $conhecimento->links_estudo,
                'mensagem' => 'Link adicionado ao tópico!',
            ]);
        }

        return back()->with('sucesso', 'Link adicionado aos materiais de apoio!');
    }

    public function removerLink(Request $request, Conhecimento $conhecimento, int $indice): RedirectResponse|JsonResponse
    {
        $links = $conhecimento->links_estudo ?? [];

        if (array_key_exists($indice, $links)) {
            unset($links[$indice]);
            $conhecimento->update(['links_estudo' => array_values($links)]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'sucesso'  => true,
                'links'    => $conhecimento->links_estudo ?? [],
                'mensagem' => 'Link removido.',
            ]);
        }

        return back()->with('sucesso', 'Link removido dos materiais de apoio.');
    }
}
