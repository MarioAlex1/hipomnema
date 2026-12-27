<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CausaErro;
use App\Models\Conhecimento;
use App\Models\Questao;
use App\Models\RegistroErro;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ResolverQuestaoService
{
    /**
     * @return array{questao: Questao, conhecimento: Conhecimento, acertou: bool, erro: ?RegistroErro, erro_anterior_superado: bool}
     */
    public function executar(Questao $questao, array $dados, MotorRevisaoService $motor): array
    {
        $marcada = strtoupper(trim((string) $dados['marcada']));
        $gabarito = strtoupper(trim($questao->gabarito));
        $acertou = $marcada === $gabarito;
        $erroCriado = null;
        $erroAnteriorSuperado = false;

        [$questao, $conhecimento] = DB::transaction(function () use ($questao, $dados, $motor, $marcada, $acertou, &$erroCriado, &$erroAnteriorSuperado): array {
            $questao = Questao::query()->lockForUpdate()->findOrFail($questao->id);
            $conhecimento = Conhecimento::query()->lockForUpdate()->findOrFail($questao->conhecimento_id);

            $questao->vezes_resolvidas++;
            $questao->ultima_resposta_em = now();
            $questao->ultima_resposta_marcada = $marcada;
            $questao->ultima_resposta_acertou = $acertou;
            if ($acertou) $questao->vezes_acertadas++;
            $questao->save();

            $conhecimento->total_questoes++;
            $conhecimento->ultima_interacao_real = now();
            $conhecimento->origem_status = 'USUARIO';

            if ($acertou) {
                $conhecimento->total_acertos++;
                $erroAnteriorSuperado = RegistroErro::where('questao_id', $questao->id)
                    ->where('superado', false)
                    ->update(['superado' => true]) > 0;
                if ($erroAnteriorSuperado) $motor->registrarRecuperacaoDeQuestao($conhecimento);
                $conhecimento->save();
            } else {
                $conhecimento->save();
                $erroCriado = RegistroErro::firstOrNew(['questao_id' => $questao->id, 'superado' => false]);
                $erroCriado->vezes_erradas = $erroCriado->exists
                    ? ((int) $erroCriado->vezes_erradas + 1)
                    : 1;
                $erroCriado->fill([
                    'conhecimento_id' => $questao->conhecimento_id,
                    'banca_id' => $questao->banca_id,
                    'questao_id' => $questao->id,
                    'enunciado_resumido' => Str::limit($questao->enunciado, 180),
                    'alternativa_marcada' => $marcada,
                    'gabarito' => $questao->gabarito,
                    'causa_raiz' => $dados['causa_raiz'] ?? ($questao->causa_erro_padrao?->value ?? CausaErro::LACUNA_TEORICA->value),
                    'conceito_chave' => $questao->comentario ?: 'Revisar o conceito cobrado nesta questão.',
                ]);
                $erroCriado->save();
                $motor->rebaixarParaD1($conhecimento);
            }

            return [$questao, $conhecimento->fresh()];
        });

        return compact('questao', 'conhecimento', 'acertou', 'erroCriado', 'erroAnteriorSuperado');
    }
}
