<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CausaErro;
use App\Enums\DificuldadeQuestao;
use App\Models\Conhecimento;
use App\Models\Flashcard;
use App\Models\Questao;
use Illuminate\Support\Facades\DB;

class PacoteConhecimentoService
{
    /** @return array{conhecimento: Conhecimento, contagem: array{resumo: bool, links: int, flashcards: int, questoes: int, rejeitados: int}} */
    public function importar(Conhecimento $conhecimento, array $payload, ?int $bancaId, bool $substituirResumo): array
    {
        $contagem = ['resumo' => false, 'links' => 0, 'flashcards' => 0, 'questoes' => 0, 'rejeitados' => 0];

        $conhecimento = DB::transaction(function () use ($conhecimento, $payload, $bancaId, $substituirResumo, &$contagem): Conhecimento {
            $conhecimento = Conhecimento::lockForUpdate()->findOrFail($conhecimento->id);
            $alterouConhecimento = false;

            if (is_string($payload['resumo'] ?? null) && trim($payload['resumo']) !== '') {
                $novoResumo = trim($payload['resumo']);
                $conhecimento->resumo = $substituirResumo || blank($conhecimento->resumo)
                    ? $novoResumo
                    : trim((string) $conhecimento->resumo) . "\n\n" . $novoResumo;
                $contagem['resumo'] = true;
                $alterouConhecimento = true;
            }

            $this->adicionarLinks($conhecimento, $payload['links'] ?? [], $contagem, $alterouConhecimento);
            if ($alterouConhecimento) {
                $conhecimento->save();
            }

            $this->adicionarFlashcards($conhecimento, $payload['flashcards'] ?? [], $contagem);
            $this->adicionarQuestoes($conhecimento, $payload['questoes'] ?? [], $bancaId, $contagem);

            return $conhecimento;
        });

        return compact('conhecimento', 'contagem');
    }

    private function adicionarLinks(Conhecimento $conhecimento, mixed $links, array &$contagem, bool &$alterou): void
    {
        if (! is_array($links) || $links === []) {
            return;
        }

        $atuais = $conhecimento->links_estudo ?? [];
        $urls = array_column($atuais, 'url');
        foreach ($links as $item) {
            if (! is_array($item)) {
                continue;
            }
            $url = trim((string) ($item['url'] ?? ''));
            if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL) || ! in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true) || in_array($url, $urls, true)) {
                continue;
            }
            $titulo = trim((string) ($item['titulo'] ?? $item['title'] ?? ''));
            $atuais[] = [
                'titulo' => mb_substr($titulo !== '' ? $titulo : $url, 0, 140),
                'url' => mb_substr($url, 0, 500),
                'ordem' => max(1, min(999, (int) ($item['ordem'] ?? count($atuais) + 1))),
                'etapa' => in_array(($item['etapa'] ?? ''), ['CONCEITO', 'APROFUNDAMENTO', 'EXERCICIOS'], true) ? $item['etapa'] : 'CONCEITO',
            ];
            $urls[] = $url;
            $contagem['links']++;
            $alterou = true;
        }
        $conhecimento->links_estudo = collect($atuais)->sortBy('ordem')->values()->all();
    }

    private function adicionarFlashcards(Conhecimento $conhecimento, mixed $cards, array &$contagem): void
    {
        if (! is_array($cards)) {
            return;
        }
        foreach ($cards as $card) {
            if (! is_array($card)) {
                $contagem['rejeitados']++;
                continue;
            }
            $pergunta = trim((string) ($card['pergunta'] ?? $card['frente'] ?? ''));
            $resposta = trim((string) ($card['resposta'] ?? $card['verso'] ?? ''));
            if ($pergunta === '' || $resposta === '') {
                $contagem['rejeitados']++;
                continue;
            }
            $linhas[] = ['conhecimento_id' => $conhecimento->id, 'pergunta' => $pergunta, 'resposta' => $resposta, 'intervalo_dias' => 1, 'proxima_revisao' => today(), 'created_at' => now(), 'updated_at' => now()];
        }
        foreach (array_chunk($linhas ?? [], 250) as $bloco) {
            Flashcard::query()->insert($bloco);
        }
        $contagem['flashcards'] += count($linhas ?? []);
    }

    private function adicionarQuestoes(Conhecimento $conhecimento, mixed $questoes, ?int $bancaId, array &$contagem): void
    {
        if (! is_array($questoes)) {
            return;
        }
        $linhas = [];
        foreach ($questoes as $item) {
            if (! is_array($item) || empty($item['enunciado']) || empty($item['alternativas']) || ! is_array($item['alternativas']) || empty($item['gabarito'])) {
                $contagem['rejeitados']++;
                continue;
            }
            $alternativas = Questao::normalizarAlternativas($item['alternativas']);
            if (count($alternativas) < 2) {
                $contagem['rejeitados']++;
                continue;
            }
            $linhas[] = [
                'conhecimento_id' => $conhecimento->id,
                'banca_id' => $bancaId,
                'ano' => isset($item['ano']) && is_numeric($item['ano']) ? (int) $item['ano'] : null,
                'orgao' => ! empty($item['orgao']) ? mb_substr(trim((string) $item['orgao']), 0, 120) : null,
                'enunciado' => trim((string) $item['enunciado']),
                'alternativas' => $alternativas,
                'gabarito' => mb_substr(strtoupper(trim((string) $item['gabarito'])), 0, 5),
                'comentario' => ! empty($item['comentario']) ? trim((string) $item['comentario']) : null,
                'dificuldade' => isset($item['dificuldade']) && DificuldadeQuestao::tryFrom((string) $item['dificuldade']) ? $item['dificuldade'] : 'MEDIO',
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
        $contagem['questoes'] += count($linhas);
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
