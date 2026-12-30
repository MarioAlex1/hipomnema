<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CausaErro;
use App\Enums\DificuldadeQuestao;
use App\Enums\EstadoDominio;
use App\Enums\TipoSessao;
use App\Models\Banca;
use App\Models\Conhecimento;
use App\Models\Objetivo;
use App\Models\Questao;
use App\Models\RegistroErro;
use App\Models\SessaoPratica;
use App\Services\CicloService;
use App\Services\MotorRevisaoService;
use App\Services\ArenaPraticaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ArenaPraticaController extends Controller
{
    public function registrarCheckpoint(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'checkpoint_id' => ['required', 'uuid'],
            'minutos' => ['required', 'integer', 'min:0', 'max:1440'],
            'questoes' => ['nullable', 'integer', 'min:0'],
            'acertos' => ['nullable', 'integer', 'min:0', 'lte:questoes'],
        ]);

        abort_if(($dados['minutos'] ?? 0) === 0 && ($dados['questoes'] ?? 0) === 0, 422);

        $sessao = SessaoPratica::firstOrCreate(
            ['arena_checkpoint_id' => $dados['checkpoint_id']],
            [
                'conhecimento_id' => null,
                'tipo' => TipoSessao::QUESTOES,
                'total_questoes' => $dados['questoes'] ?? 0,
                'acertos' => $dados['acertos'] ?? 0,
                'minutos_liquidos' => $dados['minutos'],
                'data_pratica' => today(),
            ]
        );

        return response()->json(['registrado' => $sessao->wasRecentlyCreated]);
    }

    public function index(Request $request, ArenaPraticaService $arena): View
    {
        $bancaId = $request->filled('banca_id') ? $request->integer('banca_id') : null;
        $ano = $request->filled('ano') ? $request->integer('ano') : null;
        $disciplinaId = $request->filled('disciplina_id') ? $request->integer('disciplina_id') : null;
        $status = $request->string('status', 'todas')->toString();
        $semelhantes = $request->boolean('semelhantes');
        $dificuldadeMinima = DificuldadeQuestao::tryFrom($request->string('dificuldade_minima')->toString());
        $intercalado = $request->boolean('intercalado');

        $questoes = $arena->questoes(compact('bancaId', 'ano', 'disciplinaId', 'status', 'semelhantes', 'dificuldadeMinima'));

        if ($intercalado && $questoes->count() > 1) {
            $questoes = $this->intercalarQuestoes($questoes);
        }

        $todosNos = Conhecimento::orderBy('id')->get();
        $porPai = $todosNos->groupBy(fn (Conhecimento $n) => $n->parent_id ?? 0);
        foreach ($todosNos as $no) {
            $no->setRelation('filhos', $porPai->get($no->id, collect())->values());
        }

        $disciplinasOpcoes = collect();
        $percorrer = function (Collection $lista, int $nivel) use (&$percorrer, &$disciplinasOpcoes): void {
            foreach ($lista as $no) {
                $disciplinasOpcoes->push([
                    'id'     => $no->id,
                    'titulo' => $no->titulo,
                    'nivel'  => $nivel,
                ]);
                if ($no->filhos->isNotEmpty()) {
                    $percorrer($no->filhos, $nivel + 1);
                }
            }
        };
        $percorrer($porPai->get(0, collect())->values(), 1);

        $anos = Questao::whereNotNull('ano')
            ->distinct()
            ->orderByDesc('ano')
            ->pluck('ano');

        return view('pratica.index', [
            'questoes'          => $questoes,
            'bancas'            => Banca::orderBy('nome')->get(),
            'anos'              => $anos,
            'disciplinasOpcoes' => $disciplinasOpcoes,
            'causasErro'        => CausaErro::cases(),
            'filtros'           => [
                'banca_id'      => $bancaId,
                'ano'           => $ano,
                'disciplina_id' => $disciplinaId,
                'status'        => $status,
                'semelhantes'   => $semelhantes,
                'dificuldade_minima' => $dificuldadeMinima?->value,
                'intercalado'   => $intercalado,
            ],
        ]);
    }

    public function responder(Request $request, MotorRevisaoService $motor, CicloService $ciclo): RedirectResponse|JsonResponse
    {
        $dados = $request->validate([
            'questao_id' => ['required', 'integer', 'exists:questoes,id'],
            'marcada'    => ['required', 'string', 'max:10'],
            'confianca'  => ['nullable', 'string', 'in:certeza,duvida'],
            'causa_raiz' => ['nullable', 'string'],
            'mapa_visual' => ['nullable', 'json'],
        ]);

        $questao = Questao::with('conhecimento')->findOrFail($dados['questao_id']);
        $marcada = strtoupper(trim($dados['marcada']));
        $gabarito = strtoupper(trim($questao->gabarito));
        $acertou = $marcada === $gabarito;
        $mapaVisual = json_decode($dados['mapa_visual'] ?? '{}', true);
        $gabaritoVisual = strtoupper((string) ($mapaVisual[$gabarito] ?? $gabarito));
        $marcadaVisual = strtoupper((string) ($mapaVisual[$marcada] ?? $marcada));
        $confianca = $dados['confianca'] ?? 'certeza';
        $revisaoSinalizada = false;
        $erroCriado = null;
        $erroAnteriorSuperado = false;

        DB::transaction(function () use (
            &$questao,
            $acertou,
            $marcada,
            $confianca,
            $dados,
            $motor,
            &$revisaoSinalizada,
            &$erroCriado,
            &$erroAnteriorSuperado
        ): void {
            // Serializa respostas da mesma questão para que dois erros simultâneos
            // reutilizem o mesmo registro pendente.
            $questao = Questao::query()
                ->with('conhecimento')
                ->lockForUpdate()
                ->findOrFail($questao->id);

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
                if ($confianca === 'certeza') {
                    $erroAnteriorSuperado = RegistroErro::where('questao_id', $questao->id)
                        ->where('superado', false)
                        ->update(['superado' => true]) > 0;
                }
                if ($confianca === 'duvida') {
                    $motor->registrarAcertoComDuvida($conhecimento);
                    $revisaoSinalizada = true;
                } elseif ($erroAnteriorSuperado) {
                    $motor->registrarRecuperacaoDeQuestao($conhecimento);
                } else {
                    if ($conhecimento->estado_dominio === EstadoDominio::NAO_INICIADO) {
                        $conhecimento->estado_dominio = EstadoDominio::ESTUDADO;
                    }
                    $conhecimento->save();
                }
            } else {
                $conhecimento->save();

                $erroCriado = RegistroErro::firstOrNew([
                    'questao_id' => $questao->id,
                    'superado' => false,
                ]);
                $erroCriado->vezes_erradas = $erroCriado->exists
                    ? ((int) $erroCriado->vezes_erradas + 1)
                    : 1;
                $erroCriado->fill([
                    'conhecimento_id'     => $questao->conhecimento_id,
                    'banca_id'            => $questao->banca_id,
                    'questao_id'          => $questao->id,
                    'enunciado_resumido'  => Str::limit($questao->enunciado, 180),
                    'alternativa_marcada' => $marcada,
                    'gabarito'            => $questao->gabarito,
                    'causa_raiz'          => $dados['causa_raiz'] ?: CausaErro::LACUNA_TEORICA->value,
                    'conceito_chave'      => $questao->comentario ?: 'Revisar o conceito cobrado nesta questão.',
                ]);
                $erroCriado->save();

                $motor->rebaixarParaD1($conhecimento);
                $revisaoSinalizada = true;
            }
        });

        $conhecimentoAtualizado = $questao->conhecimento->fresh();
        $objetivo = Objetivo::where('ativo', true)->first();
        if ($objetivo && $conhecimentoAtualizado) {
            $ciclo->concluirBlocosAposResponderQuestao($objetivo, $conhecimentoAtualizado);
        }

        if (! $acertou) {
            $mensagem = "Você marcou {$marcadaVisual}, mas o gabarito é {$gabaritoVisual}. Erro enviado para o Caderno e assunto agendado para D1.";
        } elseif ($revisaoSinalizada) {
            $mensagem = "Acertou ({$gabaritoVisual}), mas como marcou 'Na dúvida / Chute', o intervalo foi limitado a D{$conhecimentoAtualizado->intervalo_dias} e sinalizado para revisão.";
        } else {
            $mensagem = $erroAnteriorSuperado
                ? "Acertou com certeza! Gabarito {$gabaritoVisual} confirmado. Erro anterior marcado como superado e revisão reagendada para D{$conhecimentoAtualizado->intervalo_dias}."
                : "Acertou com certeza! Gabarito {$gabaritoVisual} confirmado.";
        }

        if ($request->expectsJson()) {
            return response()->json([
                'acertou'            => $acertou,
                'marcada'            => $marcada,
                'gabarito'           => $gabarito,
                'marcada_visual'     => $marcadaVisual,
                'gabarito_visual'    => $gabaritoVisual,
                'confianca'          => $confianca,
                'revisao_sinalizada' => $revisaoSinalizada,
                'erro_anterior_superado' => $erroAnteriorSuperado,
                'comentario'         => $questao->comentario,
                'vezes_resolvidas'   => $questao->vezes_resolvidas,
                'vezes_acertadas'    => $questao->vezes_acertadas,
                'respondida_hoje'    => $questao->ultima_resposta_em?->isToday() ?? false,
                'estado_label'       => $conhecimentoAtualizado->estado_dominio->label(),
                'intervalo_dias'     => $conhecimentoAtualizado->intervalo_dias,
                'estado_classes'     => $conhecimentoAtualizado->estado_dominio->badgeClasses(),
                'erro'               => $erroCriado ? [
                    'id'             => $erroCriado->id,
                    'vezes_erradas'  => $erroCriado->vezes_erradas,
                    'causa_raiz'     => $erroCriado->causa_raiz->value,
                    'causa_label'    => $erroCriado->causa_raiz->label(),
                    'conceito_chave' => $erroCriado->conceito_chave,
                ] : null,
                'mensagem'           => $mensagem,
            ]);
        }

        return back()
            ->with($acertou ? 'sucesso' : 'erro_questao', $mensagem)
            ->with('questao_respondida', [
                'id'                 => $questao->id,
                'acertou'            => $acertou,
                'revisao_sinalizada' => $revisaoSinalizada,
            ]);
    }

    /**
     * Embaralha questões em round-robin por subtema para treinar discriminação de padrões (Interleaving).
     *
     * @param Collection<int, Questao> $questoes
     * @return Collection<int, Questao>
     */
    private function intercalarQuestoes(Collection $questoes): Collection
    {
        // Ordem estável para a sessão poder ser restaurada após atualizar a página.
        $grupos = $questoes->groupBy('conhecimento_id')->values();

        $resultado = collect();
        $indice = 0;

        while (true) {
            $adicionou = false;
            foreach ($grupos as $grupo) {
                if ($grupo->has($indice)) {
                    $resultado->push($grupo->get($indice));
                    $adicionou = true;
                }
            }
            if (! $adicionou) {
                break;
            }
            $indice++;
        }

        return $resultado;
    }
}
