<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $leaf = function (int $parentId, string $title, int $weight): int {
                $existing = DB::table('conhecimentos')
                    ->where('parent_id', $parentId)
                    ->where('titulo', $title)
                    ->value('id');

                if ($existing) {
                    return (int) $existing;
                }

                $id = DB::table('conhecimentos')->insertGetId([
                    'parent_id' => $parentId,
                    'titulo' => $title,
                    'estado_dominio' => 'NAO_INICIADO',
                    'intervalo_dias' => 0,
                    'total_questoes' => 0,
                    'total_acertos' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $objetivoId = DB::table('objetivos')->where('ativo', true)->value('id');
                if ($objetivoId) {
                    $ordem = ((int) DB::table('objetivo_itens')->where('objetivo_id', $objetivoId)->max('ordem')) + 1;
                    DB::table('objetivo_itens')->insert([
                        'objetivo_id' => $objetivoId,
                        'conhecimento_id' => $id,
                        'texto_edital' => $title,
                        'peso' => $weight,
                        'ordem' => $ordem,
                        'data_planejada' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                return (int) $id;
            };

            $fundamentosAgeis = $leaf(45, 'Fundamentos Ágeis, Manifesto e Métricas', 5);
            $integracaoTestes = $leaf(47, 'Integração entre TDD, BDD e ATDD', 4);

            $mapQuestion = function (int $parentId, callable $resolver): void {
                DB::table('questoes')->where('conhecimento_id', $parentId)->get()->each(function ($questao) use ($resolver): void {
                    DB::table('questoes')->where('id', $questao->id)->update([
                        'conhecimento_id' => $resolver((string) $questao->enunciado),
                    ]);
                });
            };

            $mapFlashcard = function (int $parentId, callable $resolver): void {
                DB::table('flashcards')->where('conhecimento_id', $parentId)->get()->each(function ($card) use ($resolver): void {
                    DB::table('flashcards')->where('id', $card->id)->update([
                        'conhecimento_id' => $resolver((string) $card->pergunta),
                    ]);
                });
            };

            $mapQuestion(9, fn (string $text): int => preg_match('/coloca|pronome|mesoclise|proclise|enclise/ui', $text) ? 266 : 265);
            $mapFlashcard(9, fn (string $text): int => preg_match('/coloca|pronome|mesoclise|proclise|enclise/ui', $text) ? 266 : 265);

            $mapQuestion(10, fn (string $text): int => preg_match('/pontua|vírgula|virgula/ui', $text) ? 267 : 268);
            $mapFlashcard(10, fn (string $text): int => preg_match('/pontua|vírgula|virgula/ui', $text) ? 267 : 268);

            $mapQuestion(16, function (string $text): int {
                if (preg_match('/juro|capital|montante|juros/ui', $text)) return 270;
                if (preg_match('/porcent|desconto|aumento/ui', $text)) return 269;
                return 271;
            });
            $mapFlashcard(16, function (string $text): int {
                if (preg_match('/juro|capital|montante|juros/ui', $text)) return 270;
                if (preg_match('/porcent|desconto|aumento/ui', $text)) return 269;
                return 271;
            });

            $mapQuestion(45, function (string $text) use ($fundamentosAgeis): int {
                return preg_match('/kanban|wip|lead time|cycle time|sistema puxado|scrum e kanban/ui', $text) ? 280 : $fundamentosAgeis;
            });
            $mapFlashcard(45, function (string $text) use ($fundamentosAgeis): int {
                return preg_match('/kanban|wip|lead time|cycle time|sistema puxado|scrum e kanban/ui', $text) ? 280 : $fundamentosAgeis;
            });

            $mapQuestion(47, function (string $text) use ($integracaoTestes): int {
                if (preg_match('/atdd|três amigos|tres amigos|aceitação|aceitacao/ui', $text)) return 283;
                if (preg_match('/bdd|gherkin|comportamento/ui', $text)) return 282;
                if (preg_match('/tdd|teste primeiro|codificação|codificacao/ui', $text)) return 281;
                return $integracaoTestes;
            });
            $mapFlashcard(47, function (string $text) use ($integracaoTestes): int {
                if (preg_match('/atdd|três amigos|tres amigos|aceitação|aceitacao/ui', $text)) return 283;
                if (preg_match('/bdd|gherkin|comportamento/ui', $text)) return 282;
                if (preg_match('/tdd|teste primeiro|codificação|codificacao/ui', $text)) return 281;
                return $integracaoTestes;
            });

            $destinosSessao = [9 => 265, 10 => 268, 16 => 269, 45 => $fundamentosAgeis, 47 => $integracaoTestes];
            foreach ($destinosSessao as $origem => $destino) {
                DB::table('sessao_praticas')->where('conhecimento_id', $origem)->update(['conhecimento_id' => $destino]);
            }

            foreach ([9, 10, 16, 45, 47] as $origem) {
                $erros = DB::table('registro_erros')->where('conhecimento_id', $origem)->get();
                foreach ($erros as $erro) {
                    $destino = null;
                    if ($erro->questao_id) {
                        $destino = DB::table('questoes')->where('id', $erro->questao_id)->value('conhecimento_id');
                    } elseif ($erro->flashcard_id) {
                        $destino = DB::table('flashcards')->where('id', $erro->flashcard_id)->value('conhecimento_id');
                    }
                    $destino ??= match ($origem) {
                        9 => 265,
                        10 => 268,
                        16 => 269,
                        45 => $fundamentosAgeis,
                        47 => $integracaoTestes,
                    };
                    DB::table('registro_erros')->where('id', $erro->id)->update(['conhecimento_id' => $destino]);
                }
            }

            $destinosContadores = [9 => 265, 10 => 268, 16 => 269, 45 => $fundamentosAgeis, 47 => $integracaoTestes];
            foreach ($destinosContadores as $origem => $destino) {
                $origemNo = DB::table('conhecimentos')->where('id', $origem)->first();
                if (! $origemNo) continue;

                DB::table('conhecimentos')->where('id', $destino)->update([
                    'total_questoes' => DB::raw('total_questoes + ' . (int) $origemNo->total_questoes),
                    'total_acertos' => DB::raw('total_acertos + ' . (int) $origemNo->total_acertos),
                    'estado_dominio' => DB::raw("CASE WHEN estado_dominio = 'NAO_INICIADO' AND " . ((int) $origemNo->total_questoes > 0 ? 'TRUE' : 'FALSE') . " THEN 'ESTUDADO' ELSE estado_dominio END"),
                    'intervalo_dias' => DB::raw('GREATEST(intervalo_dias, ' . (int) $origemNo->intervalo_dias . ')'),
                    'proxima_revisao' => $origemNo->proxima_revisao ?: DB::raw('proxima_revisao'),
                    'updated_at' => now(),
                ]);

                DB::table('conhecimentos')->where('id', $origem)->update([
                    'estado_dominio' => 'NAO_INICIADO',
                    'intervalo_dias' => 0,
                    'ultimo_estudo' => null,
                    'proxima_revisao' => null,
                    'total_questoes' => 0,
                    'total_acertos' => 0,
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        // Os registros foram reorganizados sem perda; não é seguro desfazer
        // automaticamente sem reintroduzir vínculos ambíguos nos agrupadores.
    }
};
