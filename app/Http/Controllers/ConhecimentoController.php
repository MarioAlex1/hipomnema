<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\EstadoDominio;
use App\Models\Conhecimento;
use App\Models\Objetivo;
use App\Models\ObjetivoItem;
use App\Services\PacoteConhecimentoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConhecimentoController extends Controller
{
    public function index(Request $request): View
    {
        $objetivo = Objetivo::with('banca')->where('ativo', true)->first();
        $filtro = $request->string('filtro')->toString();
        $todosNos = Conhecimento::withCount([
            'erros as erros_pendentes_count' => fn ($q) => $q->where('superado', false),
            'flashcards', 'questoes',
        ])->with(['sessoes' => fn ($q) => $q->latest('data_pratica')->limit(3)])->orderBy('id')->get();
        $porPai = $todosNos->groupBy(fn (Conhecimento $n) => $n->parent_id ?? 0);
        $nosPorId = $todosNos->keyBy('id');

        foreach ($todosNos as $no) {
            $no->setRelation('filhos', $porPai->get($no->id, collect())->values());
            $no->setRelation('pai', $no->parent_id ? $nosPorId->get($no->parent_id) : null);
        }

        $areas = $porPai->get(0, collect())->values();
        $paisDisponiveis = collect();
        $percorrerPais = function ($lista, int $nivel) use (&$percorrerPais, &$paisDisponiveis): void {
            if ($nivel > 3) return;
            foreach ($lista as $no) {
                $paisDisponiveis->push(['id' => $no->id, 'titulo' => $no->titulo, 'nivel' => $nivel]);
                $percorrerPais($no->filhos, $nivel + 1);
            }
        };
        $percorrerPais($areas, 1);
        $topicos = $todosNos->filter(fn (Conhecimento $n) => $n->filhos->isEmpty())->values();
        $itensEdital = $objetivo ? ObjetivoItem::with('conhecimento.pai')->where('objetivo_id', $objetivo->id)->orderBy('ordem')->get() : collect();

        return view('conhecimentos.index', [
            'objetivo' => $objetivo, 'areas' => $areas, 'paisDisponiveis' => $paisDisponiveis,
            'topicos' => $topicos, 'filtro' => $filtro, 'itensEdital' => $itensEdital,
            'itensPorConhecimento' => $itensEdital->keyBy('conhecimento_id'), 'estados' => EstadoDominio::cases(),
        ]);
    }

    public function show(Conhecimento $conhecimento): View
    {
        $conhecimento->load(['pai', 'flashcards', 'questoes.banca', 'sessoes' => fn ($q) => $q->latest('data_pratica')->limit(10), 'erros' => fn ($q) => $q->latest()]);
        return view('conhecimentos.show', compact('conhecimento'));
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate(['parent_id' => ['nullable', 'exists:conhecimentos,id'], 'titulo' => ['required', 'string', 'max:180'], 'resumo' => ['nullable', 'string']]);
        Conhecimento::create($dados);
        return back()->with('sucesso', 'Tópico adicionado à árvore de conhecimentos.');
    }

    public function mover(Request $request, Conhecimento $conhecimento): RedirectResponse
    {
        $dados = $request->validate(['parent_id' => ['nullable', 'integer', 'exists:conhecimentos,id']]);
        $novoPaiId = isset($dados['parent_id']) ? (int) $dados['parent_id'] : null;
        if ($novoPaiId === $conhecimento->id) return back()->withErrors(['parent_id' => 'Um item não pode ser pai de si mesmo.']);
        $cursor = $novoPaiId ? Conhecimento::select('id', 'parent_id')->find($novoPaiId) : null;
        $visitados = [];
        while ($cursor !== null && ! isset($visitados[$cursor->id])) {
            if ($cursor->id === $conhecimento->id) return back()->withErrors(['parent_id' => 'Não é possível mover uma pasta para dentro de um subitem dela mesma.']);
            $visitados[$cursor->id] = true;
            $cursor = $cursor->parent_id ? Conhecimento::select('id', 'parent_id')->find($cursor->parent_id) : null;
        }
        $conhecimento->update(['parent_id' => $novoPaiId]);
        return back()->with('sucesso', 'Localização atualizada na árvore de conhecimentos.');
    }

    public function importarPacote(Request $request, PacoteConhecimentoService $pacotes): RedirectResponse
    {
        $dados = $request->validate([
            'conhecimento_id' => ['required', 'exists:conhecimentos,id'], 'banca_id' => ['nullable', 'exists:bancas,id'],
            'substituir_resumo' => ['nullable', 'boolean'], 'payload_json' => ['required', 'json'],
        ]);
        $payload = json_decode($dados['payload_json'], true);
        if (! is_array($payload) || array_is_list($payload)) {
            return back()->withErrors(['payload_json' => 'O JSON do pacote deve ser um objeto contendo as chaves resumo, links, flashcards e/ou questoes.']);
        }

        ['conhecimento' => $conhecimento, 'contagem' => $contagem] = $pacotes->importar(
            Conhecimento::findOrFail($dados['conhecimento_id']), $payload,
            isset($dados['banca_id']) ? (int) $dados['banca_id'] : null,
            $request->boolean('substituir_resumo'),
        );
        $partes = [];
        if ($contagem['resumo']) $partes[] = 'resumo atualizado';
        if ($contagem['links'] > 0) $partes[] = "{$contagem['links']} link(s)";
        if ($contagem['flashcards'] > 0) $partes[] = "{$contagem['flashcards']} flashcard(s)";
        if ($contagem['questoes'] > 0) $partes[] = "{$contagem['questoes']} questão(ões)";
        if ($partes === []) return back()->withErrors(['payload_json' => 'Nenhum item válido foi encontrado no JSON enviado.']);
        return back()->with('sucesso', "Pacote importado para \"{$conhecimento->titulo}\": " . implode(', ', $partes) . '.');
    }
}
