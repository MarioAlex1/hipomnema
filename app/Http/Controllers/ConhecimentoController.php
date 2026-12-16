<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\EstadoDominio;
use App\Models\Conhecimento;
use App\Models\Flashcard;
use App\Models\Objetivo;
use App\Models\ObjetivoItem;
use App\Models\Questao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Enums\DificuldadeQuestao;
use App\Enums\CausaErro;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ConhecimentoController extends Controller
{
    public function index(Request $request): View
    {
        $objetivo = Objetivo::with('banca')->where('ativo', true)->first();
        $filtro = $request->string('filtro')->toString();

        $todosNos = Conhecimento::withCount([
            'erros as erros_pendentes_count' => fn ($q) => $q->where('superado', false),
            'flashcards',
            'questoes',
        ])->with([
            'sessoes' => fn ($q) => $q->latest('data_pratica')->limit(3),
        ])->orderBy('id')->get();

        $porPai = $todosNos->groupBy(fn (Conhecimento $n) => $n->parent_id ?? 0);
        $nosPorId = $todosNos->keyBy('id');

        foreach ($todosNos as $no) {
            $no->setRelation('filhos', $porPai->get($no->id, collect())->values());
            $no->setRelation('pai', $no->parent_id ? $nosPorId->get($no->parent_id) : null);
        }

        $areas = $porPai->get(0, collect())->values();

        // Lista achatada com nível (1 a 3) para o seletor de nó pai (suportando 4 níveis: Área -> Disciplina -> Tópico -> Subtema)
        $paisDisponiveis = collect();
        $percorrerPais = function ($lista, int $nivel) use (&$percorrerPais, &$paisDisponiveis): void {
            if ($nivel > 3) {
                return;
            }
            foreach ($lista as $no) {
                $paisDisponiveis->push([
                    'id'     => $no->id,
                    'titulo' => $no->titulo,
                    'nivel'  => $nivel,
                ]);
                $percorrerPais($no->filhos, $nivel + 1);
            }
        };
        $percorrerPais($areas, 1);

        $topicos = $todosNos->filter(fn (Conhecimento $n) => $n->filhos->isEmpty())->values();

        $itensEdital = $objetivo
            ? ObjetivoItem::with('conhecimento.pai')
                ->where('objetivo_id', $objetivo->id)
                ->orderBy('ordem')
                ->get()
            : collect();

        $itensPorConhecimento = $itensEdital->keyBy('conhecimento_id');
        $estados = EstadoDominio::cases();

        return view('conhecimentos.index', compact(
            'objetivo',
            'areas',
            'paisDisponiveis',
            'topicos',
            'filtro',
            'itensEdital',
            'itensPorConhecimento',
            'estados'
        ));
    }

    public function show(Conhecimento $conhecimento): View
    {
        $conhecimento->load([
            'pai',
            'flashcards',
            'questoes.banca',
            'sessoes' => fn ($q) => $q->latest('data_pratica')->limit(10),
            'erros' => fn ($q) => $q->latest(),
        ]);

        return view('conhecimentos.show', compact('conhecimento'));
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'parent_id' => ['nullable', 'exists:conhecimentos,id'],
            'titulo'    => ['required', 'string', 'max:180'],
            'resumo'    => ['nullable', 'string'],
        ]);

        Conhecimento::create($dados);

        return back()->with('sucesso', 'Tópico adicionado à árvore de conhecimentos.');
    }

    public function mover(Request $request, Conhecimento $conhecimento): RedirectResponse
    {
        $dados = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:conhecimentos,id'],
        ]);

        $novoPaiId = isset($dados['parent_id']) ? (int) $dados['parent_id'] : null;

        if ($novoPaiId === $conhecimento->id) {
            return back()->withErrors(['parent_id' => 'Um item não pode ser pai de si mesmo.']);
        }

        if ($novoPaiId !== null) {
            $cursor = Conhecimento::select('id', 'parent_id')->find($novoPaiId);
            $visitados = [];
            while ($cursor !== null && ! isset($visitados[$cursor->id])) {
                if ($cursor->id === $conhecimento->id) {
                    return back()->withErrors(['parent_id' => 'Não é possível mover uma pasta para dentro de um subitem dela mesma.']);
                }
                $visitados[$cursor->id] = true;
                $cursor = $cursor->parent_id
                    ? Conhecimento::select('id', 'parent_id')->find($cursor->parent_id)
                    : null;
            }
        }

        $conhecimento->update(['parent_id' => $novoPaiId]);

        return back()->with('sucesso', 'Localização atualizada na árvore de conhecimentos.');
    }

    public function importarPacote(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'conhecimento_id'   => ['required', 'exists:conhecimentos,id'],
            'banca_id'          => ['nullable', 'exists:bancas,id'],
            'substituir_resumo' => ['nullable', 'boolean'],
            'payload_json'      => ['required', 'json'],
        ]);

        $payload = json_decode($dados['payload_json'], true);

        if (! is_array($payload) || array_is_list($payload)) {
            return back()->withErrors([
                'payload_json' => 'O JSON do pacote deve ser um objeto contendo as chaves resumo, links, flashcards e/ou questoes.',
            ]);
        }

        $contagem = [
            'resumo'     => false,
            'links'      => 0,
            'flashcards' => 0,
            'questoes'   => 0,
        ];

        $conhecimento = DB::transaction(function () use ($dados, $payload, $request, &$contagem): Conhecimento {
            $conhecimento = Conhecimento::lockForUpdate()->findOrFail($dados['conhecimento_id']);
            $alterouConhecimento = false;

            if (! empty($payload['resumo']) && is_string($payload['resumo'])) {
                $novoResumo = trim($payload['resumo']);
                if ($novoResumo !== '') {
                    if ($request->boolean('substituir_resumo') || blank($conhecimento->resumo)) {
                        $conhecimento->resumo = $novoResumo;
                    } else {
                        $conhecimento->resumo = trim((string) $conhecimento->resumo) . "\n\n" . $novoResumo;
                    }
                    $alterouConhecimento = true;
                    $contagem['resumo'] = true;
                }
            }

            if (! empty($payload['links']) && is_array($payload['links'])) {
                $linksAtuais = $conhecimento->links_estudo ?? [];
                $urlsExistentes = array_column($linksAtuais, 'url');

                foreach ($payload['links'] as $item) {
                    if (! is_array($item)) {
                        continue;
                    }
                    $url = trim((string) ($item['url'] ?? ''));
                    $titulo = trim((string) ($item['titulo'] ?? $item['title'] ?? ''));

                    if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
                        continue;
                    }
                    $esquema = parse_url($url, PHP_URL_SCHEME);
                    if (! in_array($esquema, ['http', 'https'], true) || in_array($url, $urlsExistentes, true)) {
                        continue;
                    }

                    $linksAtuais[] = [
                        'titulo' => mb_substr($titulo !== '' ? $titulo : $url, 0, 140),
                        'url'    => mb_substr($url, 0, 500),
                        'ordem'  => max(1, min(999, (int) ($item['ordem'] ?? count($linksAtuais) + 1))),
                        'etapa'  => in_array(($item['etapa'] ?? ''), ['CONCEITO', 'APROFUNDAMENTO', 'EXERCICIOS'], true)
                            ? $item['etapa'] : 'CONCEITO',
                    ];
                    $urlsExistentes[] = $url;
                    $contagem['links']++;
                    $alterouConhecimento = true;
                }

                $conhecimento->links_estudo = collect($linksAtuais)->sortBy('ordem')->values()->all();
            }

            if ($alterouConhecimento) {
                $conhecimento->save();
            }

            if (! empty($payload['flashcards']) && is_array($payload['flashcards'])) {
                foreach ($payload['flashcards'] as $card) {
                    if (! is_array($card)) {
                        continue;
                    }
                    $pergunta = trim((string) ($card['pergunta'] ?? $card['frente'] ?? ''));
                    $resposta = trim((string) ($card['resposta'] ?? $card['verso'] ?? ''));

                    if ($pergunta === '' || $resposta === '') {
                        continue;
                    }

                    Flashcard::create([
                        'conhecimento_id' => $conhecimento->id,
                        'pergunta'        => $pergunta,
                        'resposta'        => $resposta,
                        'intervalo_dias'  => 1,
                        'proxima_revisao' => today(),
                    ]);
                    $contagem['flashcards']++;
                }
            }

            if (! empty($payload['questoes']) && is_array($payload['questoes'])) {
                foreach ($payload['questoes'] as $q) {
                    if (! is_array($q) || empty($q['enunciado']) || empty($q['alternativas']) || ! is_array($q['alternativas']) || empty($q['gabarito'])) {
                        continue;
                    }

                    $alternativas = array_filter($q['alternativas'], fn ($texto) => filled($texto));
                    if (count($alternativas) < 2) {
                        continue;
                    }

                    Questao::create([
                        'conhecimento_id' => $conhecimento->id,
                        'banca_id'        => $dados['banca_id'] ?? null,
                        'ano'             => isset($q['ano']) && is_numeric($q['ano']) ? (int) $q['ano'] : null,
                        'orgao'           => ! empty($q['orgao']) ? mb_substr(trim((string) $q['orgao']), 0, 120) : null,
                        'enunciado'       => trim((string) $q['enunciado']),
                        'alternativas'    => $alternativas,
                        'gabarito'        => mb_substr(strtoupper(trim((string) $q['gabarito'])), 0, 5),
                        'comentario'      => ! empty($q['comentario']) ? trim((string) $q['comentario']) : null,
                        'dificuldade'     => isset($q['dificuldade']) && DificuldadeQuestao::tryFrom((string) $q['dificuldade']) ? $q['dificuldade'] : 'MEDIO',
                        'causa_erro_padrao' => $this->causaErroImportada($q['causa_erro_padrao'] ?? $q['causa_erro'] ?? $q['causa_raiz'] ?? null),
                    ]);
                    $contagem['questoes']++;
                }
            }

            return $conhecimento;
        });

        $partes = [];
        if ($contagem['resumo']) {
            $partes[] = 'resumo atualizado';
        }
        if ($contagem['links'] > 0) {
            $partes[] = "{$contagem['links']} link(s)";
        }
        if ($contagem['flashcards'] > 0) {
            $partes[] = "{$contagem['flashcards']} flashcard(s)";
        }
        if ($contagem['questoes'] > 0) {
            $partes[] = "{$contagem['questoes']} questão(ões)";
        }

        if ($partes === []) {
            return back()->withErrors([
                'payload_json' => 'Nenhum item válido foi encontrado no JSON enviado.',
            ]);
        }

        return back()->with(
            'sucesso',
            "Pacote importado para \"{$conhecimento->titulo}\": " . implode(', ', $partes) . '.'
        );
    }

    private function causaErroImportada(mixed $valor): string
    {
        return match (strtoupper(trim((string) $valor))) {
            'PEGADINHA', 'PEGADINHA_BANCA' => CausaErro::PEGADINHA_BANCA->value,
            'ATENCAO', 'ATENÇÃO' => CausaErro::ATENCAO->value,
            default => CausaErro::LACUNA_TEORICA->value,
        };
    }
}
