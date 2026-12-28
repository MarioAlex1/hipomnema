<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\CicloBloco;
use App\Models\Objetivo;
use App\Services\CicloService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CicloController extends Controller
{
    public function registrar(Request $request, CicloBloco $bloco, CicloService $ciclo): RedirectResponse
    {
        $dados = $request->validate([
            'minutos' => ['required', 'integer', 'min:1', 'max:300'],
        ]);

        $ciclo->registrarMinutos($bloco, (int) $dados['minutos']);

        return back()->with('sucesso', 'Minutos somados ao bloco do ciclo!');
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $dados = $request->validate([
            'conhecimento_id' => ['required', 'exists:conhecimentos,id'],
            'minutos_meta'    => ['required', 'integer', 'min:10', 'max:600'],
            'ordem'           => ['nullable', 'integer', 'min:1'],
        ]);

        $objetivo = Objetivo::where('ativo', true)->firstOrFail();

        DB::transaction(function () use ($objetivo, $dados): void {
            $proximaOrdem = ($objetivo->cicloBlocos()->max('ordem') ?? 0) + 1;

            $bloco = CicloBloco::create([
                'objetivo_id'        => $objetivo->id,
                'conhecimento_id'    => $dados['conhecimento_id'],
                'ordem'              => $dados['ordem'] ?? $proximaOrdem,
                'minutos_meta'       => $dados['minutos_meta'],
                'minutos_feitos'     => 0,
                'concluido_na_volta' => false,
                'volta_iniciada_em'  => now(),
            ]);

            $this->normalizarOrdem($objetivo->id, $bloco->id);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'sucesso'  => true,
                'mensagem' => 'Bloco adicionado ao ciclo!',
                'blocos'   => $this->blocosSerializados($objetivo->id),
            ]);
        }

        return back()->with('sucesso', 'Bloco adicionado ao ciclo de estudos!');
    }

    public function update(Request $request, CicloBloco $bloco): RedirectResponse|JsonResponse
    {
        $dados = $request->validate([
            'conhecimento_id' => ['required', 'exists:conhecimentos,id'],
            'minutos_meta'    => ['required', 'integer', 'min:10', 'max:600'],
            'ordem'           => ['required', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($bloco, $dados): void {
            $bloco->update([
                'conhecimento_id'    => (int) $dados['conhecimento_id'],
                'minutos_meta'       => (int) $dados['minutos_meta'],
                'ordem'              => (int) $dados['ordem'],
                'concluido_na_volta' => (int) $dados['conhecimento_id'] === $bloco->conhecimento_id
                    ? $bloco->concluido_na_volta
                    : false,
                'volta_iniciada_em'  => (int) $dados['conhecimento_id'] === $bloco->conhecimento_id
                    ? $bloco->volta_iniciada_em
                    : now(),
            ]);

            $this->normalizarOrdem($bloco->objetivo_id, $bloco->id);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'sucesso'  => true,
                'mensagem' => 'Bloco atualizado!',
                'blocos'   => $this->blocosSerializados($bloco->objetivo_id),
            ]);
        }

        return back()->with('sucesso', 'Bloco atualizado com sucesso!');
    }

    public function reordenar(Request $request): RedirectResponse|JsonResponse
    {
        $dados = $request->validate([
            'ordem'   => ['required', 'array', 'min:1'],
            'ordem.*' => ['required', 'integer', 'exists:ciclo_blocos,id'],
        ]);

        $objetivo = Objetivo::where('ativo', true)->firstOrFail();

        DB::transaction(function () use ($objetivo, $dados): void {
            $blocosDoObjetivo = CicloBloco::where('objetivo_id', $objetivo->id)
                ->whereIn('id', $dados['ordem'])
                ->get()
                ->keyBy('id');

            $posicao = 1;
            foreach ($dados['ordem'] as $blocoId) {
                if (isset($blocosDoObjetivo[$blocoId])) {
                    $blocosDoObjetivo[$blocoId]->update(['ordem' => $posicao++]);
                }
            }

            $this->normalizarOrdem($objetivo->id);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'sucesso'  => true,
                'mensagem' => 'Ordem do ciclo atualizada!',
                'blocos'   => $this->blocosSerializados($objetivo->id),
            ]);
        }

        return back()->with('sucesso', 'Ordem do ciclo atualizada!');
    }

    public function destroy(Request $request, CicloBloco $bloco): RedirectResponse|JsonResponse
    {
        $objetivoId = $bloco->objetivo_id;

        DB::transaction(function () use ($bloco, $objetivoId): void {
            $bloco->delete();
            $this->normalizarOrdem($objetivoId);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'sucesso'  => true,
                'mensagem' => 'Bloco removido.',
                'blocos'   => $this->blocosSerializados($objetivoId),
            ]);
        }

        return back()->with('sucesso', 'Bloco removido do ciclo.');
    }

    public function reiniciarVolta(Request $request): RedirectResponse|JsonResponse
    {
        $objetivo = Objetivo::where('ativo', true)->firstOrFail();

        CicloBloco::where('objetivo_id', $objetivo->id)->update([
            'minutos_feitos'     => 0,
            'concluido_na_volta' => false,
            'volta_iniciada_em'  => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'sucesso'  => true,
                'mensagem' => 'Volta atual reiniciada!',
                'blocos'   => $this->blocosSerializados($objetivo->id),
            ]);
        }

        return back()->with('sucesso', 'Volta atual do ciclo reiniciada com sucesso!');
    }

    public function sincronizar(Request $request, CicloService $ciclo): RedirectResponse|JsonResponse
    {
        $dados = $request->validate([
            'limite' => ['nullable', 'integer', 'min:1', 'max:4'],
        ]);
        $objetivo = Objetivo::where('ativo', true)->firstOrFail();
        $resultado = $ciclo->sincronizarComCronograma($objetivo, (int) ($dados['limite'] ?? 4));
        $mensagem = $resultado['sem_conteudo']
            ? 'Não há mais tópicos novos nem revisões vencidas disponíveis para este ciclo.'
            : sprintf(
                'Ciclo atualizado com %d %s%s.',
                $resultado['total'],
                $resultado['total'] === 1 ? 'bloco' : 'blocos',
                $resultado['revisoes'] > 0
                    ? ' (' . $resultado['novos'] . ' novos e ' . $resultado['revisoes'] . ' revisões)'
                    : ''
            ) . ($resultado['total'] < $resultado['limite']
                ? ' Só há ' . $resultado['total'] . ' ' . ($resultado['total'] === 1 ? 'conteúdo disponível' : 'conteúdos disponíveis') . ' agora.'
                : '');

        if ($request->expectsJson()) {
            return response()->json([
                'sucesso'  => true,
                'mensagem' => $mensagem,
                'resultado' => $resultado,
                'blocos'   => $this->blocosSerializados($objetivo->id),
            ]);
        }

        return back()->with('sucesso', $mensagem);
    }

    public function pular(Request $request, CicloBloco $bloco, CicloService $ciclo): RedirectResponse|JsonResponse
    {
        $novoBloco = $ciclo->substituirBloco($bloco);
        $mensagem = $novoBloco
            ? "Bloco pulado e substituído por {$novoBloco->conhecimento?->titulo}."
            : 'Bloco pulado. Não há outro conteúdo novo disponível no cronograma.';

        if ($request->expectsJson()) {
            return response()->json([
                'sucesso' => true,
                'mensagem' => $mensagem,
                'substituido' => (bool) $novoBloco,
                'blocos' => $this->blocosSerializados($bloco->objetivo_id),
            ]);
        }

        return back()->with('sucesso', $mensagem);
    }

    private function normalizarOrdem(int $objetivoId, ?int $prioritarioId = null): void
    {
        $blocos = CicloBloco::where('objetivo_id', $objetivoId)
            ->orderBy('ordem')
            ->get()
            ->sortBy(fn (CicloBloco $b) => [$b->ordem, $b->id === $prioritarioId ? 0 : 1, $b->id])
            ->values();

        foreach ($blocos as $index => $item) {
            $novaOrdem = $index + 1;
            if ($item->ordem !== $novaOrdem) {
                $item->update(['ordem' => $novaOrdem]);
            }
        }
    }

    private function blocosSerializados(int $objetivoId): array
    {
        $blocos = CicloBloco::with('conhecimento.pai')
            ->where('objetivo_id', $objetivoId)
            ->orderBy('ordem')
            ->get();

        $atualId = $blocos->firstWhere('concluido_na_volta', false)?->id;

        return $blocos->map(fn (CicloBloco $b) => [
            'id'                 => $b->id,
            'ordem'              => $b->ordem,
            'conhecimento_id'    => $b->conhecimento_id,
            'titulo'             => $b->conhecimento?->titulo,
            'area'               => $b->conhecimento?->pai?->titulo,
            'minutos_meta'       => $b->minutos_meta,
            'minutos_feitos'     => $b->minutos_feitos,
            'concluido_na_volta' => $b->concluido_na_volta,
            'is_atual'           => $b->id === $atualId,
        ])->values()->all();
    }
}
