<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CausaErro;
use App\Enums\DificuldadeQuestao;
use App\Models\Objetivo;
use App\Models\Questao;
use App\Models\RegistroErro;
use App\Services\CicloService;
use App\Services\MotorRevisaoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuestaoController extends Controller
{
    public function index(Request $request): View
    {
        $query = Questao::with(['conhecimento.pai', 'banca'])->latest();

        if ($request->filled('conhecimento_id')) {
            $query->where('conhecimento_id', $request->integer('conhecimento_id'));
        }

        if ($request->filled('banca_id')) {
            $query->where('banca_id', $request->integer('banca_id'));
        }

        if ($request->filled('ano')) {
            $query->where('ano', $request->integer('ano'));
        }

        if ($request->filled('dificuldade')) {
            $query->where('dificuldade', $request->string('dificuldade')->toString());
        }

        if ($request->filled('busca')) {
            $termo = '%' . mb_strtolower(trim($request->string('busca')->toString())) . '%';
            $query->where(function ($q) use ($termo): void {
                $q->whereRaw('LOWER(enunciado) LIKE ?', [$termo])
                    ->orWhereRaw("LOWER(COALESCE(comentario, '')) LIKE ?", [$termo]);
            });
        }

        if ($request->string('status')->toString() === 'nao_resolvidas') {
            $query->where('vezes_resolvidas', 0);
        } elseif ($request->string('status')->toString() === 'erradas') {
            $query->whereColumn('vezes_acertadas', '<', 'vezes_resolvidas');
        }

        $questoes = $query->paginate(15);
        $questoes->getCollection()->each(fn (Questao $questao) => $questao->setAttribute('alternativas_exibicao', $questao->alternativasEmbaralhadas()));

        $anosDisponiveis = Questao::whereNotNull('ano')->distinct()->orderByDesc('ano')->pluck('ano');
        $dificuldades = DificuldadeQuestao::cases();
        $causasErro = CausaErro::cases();

        return view('questoes.index', compact('questoes', 'anosDisponiveis', 'dificuldades', 'causasErro'));
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'conhecimento_id' => ['required', 'exists:conhecimentos,id'],
            'banca_id'        => ['nullable', 'exists:bancas,id'],
            'ano'             => ['nullable', 'integer', 'min:1990', 'max:2030'],
            'orgao'           => ['nullable', 'string', 'max:120'],
            'enunciado'       => ['required', 'string'],
            'alternativas'    => ['required', 'array', 'min:2'],
            'gabarito'        => ['required', 'string', 'max:5'],
            'comentario'      => ['nullable', 'string'],
            'dificuldade'     => ['nullable', Rule::enum(DificuldadeQuestao::class)],
            'causa_erro_padrao' => ['nullable', Rule::enum(CausaErro::class)],
            'imagem_arquivo'  => ['nullable', 'image', 'max:4096'],
            'imagem_base64'   => ['nullable', 'string'],
        ]);

        // Filtra alternativas vazias e padroniza chaves (A, B, C, D, E)
        $dados['alternativas'] = array_filter(
            $dados['alternativas'],
            fn ($texto) => filled($texto)
        );
        $dados['gabarito'] = strtoupper(trim($dados['gabarito']));

        if ($request->hasFile('imagem_arquivo')) {
            $dados['imagem_path'] = $request->file('imagem_arquivo')->store('questoes', 'public');
        } elseif (! empty($dados['imagem_base64']) && str_starts_with($dados['imagem_base64'], 'data:image/')) {
            $dados['imagem_path'] = $this->salvarBase64($dados['imagem_base64']);
        }

        unset($dados['imagem_arquivo'], $dados['imagem_base64']);

        Questao::create($dados);

        return back()->with('sucesso', 'Questão cadastrada no banco!');
    }

    public function update(Request $request, Questao $questao): RedirectResponse
    {
        $dados = $request->validate([
            'conhecimento_id'   => ['required', 'exists:conhecimentos,id'],
            'banca_id'          => ['nullable', 'exists:bancas,id'],
            'ano'               => ['nullable', 'integer', 'min:1990', 'max:2030'],
            'orgao'             => ['nullable', 'string', 'max:120'],
            'enunciado'         => ['required', 'string'],
            'alternativas'      => ['required', 'array', 'min:2'],
            'gabarito'          => ['required', 'string', 'max:5'],
            'comentario'        => ['nullable', 'string'],
            'dificuldade'       => ['nullable', Rule::enum(DificuldadeQuestao::class)],
            'causa_erro_padrao' => ['nullable', Rule::enum(CausaErro::class)],
            'imagem_arquivo'    => ['nullable', 'image', 'max:4096'],
            'imagem_base64'     => ['nullable', 'string'],
        ]);

        $dados['alternativas'] = array_filter(
            $dados['alternativas'],
            fn ($texto) => filled($texto)
        );
        $dados['gabarito'] = strtoupper(trim($dados['gabarito']));

        if ($request->hasFile('imagem_arquivo')) {
            if ($questao->imagem_path) {
                Storage::disk('public')->delete($questao->imagem_path);
            }
            $dados['imagem_path'] = $request->file('imagem_arquivo')->store('questoes', 'public');
        } elseif (! empty($dados['imagem_base64']) && str_starts_with($dados['imagem_base64'], 'data:image/')) {
            if ($questao->imagem_path) {
                Storage::disk('public')->delete($questao->imagem_path);
            }
            $dados['imagem_path'] = $this->salvarBase64($dados['imagem_base64']);
        }

        unset($dados['imagem_arquivo'], $dados['imagem_base64']);

        $questao->update($dados);

        return back()->with('sucesso', 'Questão atualizada com sucesso!');
    }

    public function importarJson(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'conhecimento_id' => ['required', 'exists:conhecimentos,id'],
            'banca_id'        => ['nullable', 'exists:bancas,id'],
            'payload_json'    => ['required', 'json'],
        ]);

        $lista = json_decode($dados['payload_json'], true);

        if (! is_array($lista)) {
            return back()->withErrors(['payload_json' => 'O JSON precisa ser um array de questões.']);
        }

        $importadas = 0;

        DB::transaction(function () use ($lista, $dados, &$importadas): void {
            foreach ($lista as $item) {
                if (empty($item['enunciado']) || empty($item['alternativas']) || ! is_array($item['alternativas']) || empty($item['gabarito'])) {
                    continue;
                }

                $alternativas = Questao::normalizarAlternativas($item['alternativas']);
                if (count($alternativas) < 2) {
                    continue;
                }

                Questao::create([
                    'conhecimento_id' => $dados['conhecimento_id'],
                    'banca_id'        => $dados['banca_id'] ?? null,
                    'ano'             => $item['ano'] ?? null,
                    'orgao'           => $item['orgao'] ?? null,
                    'enunciado'       => $item['enunciado'],
                    'alternativas'    => $alternativas,
                    'gabarito'        => strtoupper(trim((string) $item['gabarito'])),
                    'comentario'      => $item['comentario'] ?? null,
                    'dificuldade'     => $item['dificuldade'] ?? 'MEDIO',
                    'causa_erro_padrao' => $this->causaErroImportada($item['causa_erro_padrao'] ?? $item['causa_erro'] ?? $item['causa_raiz'] ?? null),
                ]);

                $importadas++;
            }
        });

        return back()->with('sucesso', "{$importadas} questões importadas em lote com sucesso!");
    }

    private function causaErroImportada(mixed $valor): string
    {
        return match (strtoupper(trim((string) $valor))) {
            'PEGADINHA', 'PEGADINHA_BANCA' => CausaErro::PEGADINHA_BANCA->value,
            'ATENCAO', 'ATENÇÃO' => CausaErro::ATENCAO->value,
            default => CausaErro::LACUNA_TEORICA->value,
        };
    }

    public function responder(Request $request, Questao $questao, MotorRevisaoService $motor, CicloService $ciclo): RedirectResponse|JsonResponse
    {
        $dados = $request->validate([
            'marcada'    => ['required', 'string', 'max:10'],
            'causa_raiz' => ['nullable', 'string'],
            'mapa_visual' => ['nullable', 'json'],
        ]);

        $marcada = strtoupper(trim($dados['marcada']));
        $gabarito = strtoupper(trim($questao->gabarito));
        $acertou = $marcada === $gabarito;
        $mapaVisual = json_decode($dados['mapa_visual'] ?? '{}', true);
        $gabaritoVisual = strtoupper((string) ($mapaVisual[$gabarito] ?? $gabarito));
        $marcadaVisual = strtoupper((string) ($mapaVisual[$marcada] ?? $marcada));
        $erroCriado = null;
        $erroAnteriorSuperado = false;

        DB::transaction(function () use ($questao, $acertou, $marcada, $dados, $motor, &$erroCriado, &$erroAnteriorSuperado): void {
            $questao->vezes_resolvidas++;
            $questao->ultima_resposta_em = now();
            $questao->ultima_resposta_marcada = $marcada;
            $questao->ultima_resposta_acertou = $acertou;
            if ($acertou) {
                $questao->vezes_acertadas++;
            }
            $questao->save();

            $conhecimento = $questao->conhecimento;
            $conhecimento->total_questoes++;
            $conhecimento->ultima_interacao_real = now();
            $conhecimento->origem_status = 'USUARIO';

            if ($acertou) {
                $conhecimento->total_acertos++;
                $erroAnteriorSuperado = RegistroErro::where('questao_id', $questao->id)
                    ->where('superado', false)
                    ->update(['superado' => true]) > 0;
                if ($erroAnteriorSuperado) {
                    $motor->registrarRecuperacaoDeQuestao($conhecimento);
                }
                $conhecimento->save();
            } else {
                $conhecimento->save();

                $erroCriado = RegistroErro::firstOrNew([
                    'questao_id' => $questao->id,
                    'superado' => false,
                ]);
                $erroCriado->fill([
                    'conhecimento_id'     => $questao->conhecimento_id,
                    'banca_id'            => $questao->banca_id,
                    'questao_id'          => $questao->id,
                    'enunciado_resumido'  => Str::limit($questao->enunciado, 180),
                    'alternativa_marcada' => $marcada,
                    'gabarito'            => $questao->gabarito,
                    'causa_raiz'          => $dados['causa_raiz'] ?: ($questao->causa_erro_padrao?->value ?? CausaErro::LACUNA_TEORICA->value),
                    'conceito_chave'      => $questao->comentario ?: 'Revisar o conceito cobrado nesta questão.',
                ]);
                $erroCriado->save();

                $motor->rebaixarParaD1($conhecimento);
            }
        });

        $conhecimentoAtualizado = $questao->conhecimento->fresh();
        $objetivo = Objetivo::where('ativo', true)->first();
        if ($objetivo) {
            $ciclo->concluirBlocosAposResponderQuestao($objetivo, $conhecimentoAtualizado);
        }

        $mensagem = $acertou
            ? ($erroAnteriorSuperado
                ? "Acertou! Gabarito {$gabaritoVisual} confirmado. Erro anterior marcado como superado e revisão reagendada para D{$conhecimentoAtualizado->intervalo_dias}."
                : "Acertou! Gabarito {$gabaritoVisual} confirmado.")
            : "Você marcou {$marcadaVisual}, mas o gabarito é {$gabaritoVisual}. Erro enviado para o Caderno e assunto agendado para D1.";

        if ($request->expectsJson()) {
            return response()->json([
                'acertou'           => $acertou,
                'marcada'           => $marcada,
                'gabarito'          => $gabarito,
                'marcada_visual'    => $marcadaVisual,
                'gabarito_visual'   => $gabaritoVisual,
                'comentario'        => $questao->comentario,
                'vezes_resolvidas'  => $questao->vezes_resolvidas,
                'vezes_acertadas'   => $questao->vezes_acertadas,
                'erro_anterior_superado' => $erroAnteriorSuperado,
                'respondida_hoje'   => $questao->ultima_resposta_em?->isToday() ?? false,
                'estado_label'      => $conhecimentoAtualizado->estado_dominio->label(),
                'intervalo_dias'    => $conhecimentoAtualizado->intervalo_dias,
                'estado_classes'    => $conhecimentoAtualizado->estado_dominio->badgeClasses(),
                'erro'              => $erroCriado ? [
                    'causa_label'    => $erroCriado->causa_raiz->label(),
                    'conceito_chave' => $erroCriado->conceito_chave,
                ] : null,
                'mensagem'          => $mensagem,
            ]);
        }

        return back()
            ->with($acertou ? 'sucesso' : 'erro_questao', $mensagem)
            ->with('questao_respondida', [
                'id'         => $questao->id,
                'acertou'    => $acertou,
                'marcada'    => $marcada,
                'gabarito'   => $gabarito,
                'comentario' => $questao->comentario,
                'erro_anterior_superado' => $erroAnteriorSuperado,
                'mensagem'   => $mensagem,
            ]);
    }

    private function salvarBase64(string $dataUri): string
    {
        [$meta, $conteudo] = explode(',', $dataUri, 2);
        $extensao = str_contains($meta, 'png') ? 'png' : 'jpg';
        $caminho = 'questoes/' . Str::uuid() . '.' . $extensao;

        Storage::disk('public')->put($caminho, base64_decode($conteudo));

        return $caminho;
    }
}
