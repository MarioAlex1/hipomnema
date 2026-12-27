<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CausaErro;
use App\Models\Questao;
use Illuminate\Support\Facades\DB;

class QuestaoService
{
    /**
     * Importa um lote já validado, ignorando apenas itens inválidos do pacote.
     * A transação garante que o lote não fique parcialmente persistido.
     */
    /** @return array{importadas:int,rejeitadas:int} */
    public function importar(array $lista, int $conhecimentoId, ?int $bancaId = null): array
    {
        $resultado = ['importadas' => 0, 'rejeitadas' => 0];

        DB::transaction(function () use ($lista, $conhecimentoId, $bancaId, &$resultado): void {
            $linhas = [];
            foreach ($lista as $item) {
                if (! is_array($item) || empty($item['enunciado']) || empty($item['alternativas']) || ! is_array($item['alternativas']) || empty($item['gabarito'])) {
                    $resultado['rejeitadas']++;
                    continue;
                }

                $alternativas = Questao::normalizarAlternativas($item['alternativas']);
                if (count($alternativas) < 2) {
                    $resultado['rejeitadas']++;
                    continue;
                }

                $linhas[] = [
                    'conhecimento_id' => $conhecimentoId,
                    'banca_id' => $bancaId,
                    'ano' => $item['ano'] ?? null,
                    'orgao' => $item['orgao'] ?? null,
                    'enunciado' => $item['enunciado'],
                    'alternativas' => $alternativas,
                    'gabarito' => strtoupper(trim((string) $item['gabarito'])),
                    'comentario' => $item['comentario'] ?? null,
                    'dificuldade' => $item['dificuldade'] ?? 'MEDIO',
                    'causa_erro_padrao' => $this->causaErroImportada($item['causa_erro_padrao'] ?? $item['causa_erro'] ?? $item['causa_raiz'] ?? null),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            foreach (array_chunk($linhas, 250) as $bloco) {
                Questao::query()->insert(array_map(static function (array $linha): array {
                    $linha['alternativas'] = json_encode($linha['alternativas'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                    return $linha;
                }, $bloco));
            }
            $resultado['importadas'] = count($linhas);
        });

        return $resultado;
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
