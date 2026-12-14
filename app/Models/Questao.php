<?php

namespace App\Models;

use App\Enums\CausaErro;
use App\Enums\DificuldadeQuestao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Questao extends Model
{
    protected $table = 'questoes';

    protected $fillable = [
        'conhecimento_id',
        'banca_id',
        'ano',
        'orgao',
        'enunciado',
        'imagem_path',
        'alternativas',
        'gabarito',
        'comentario',
        'vezes_resolvidas',
        'vezes_acertadas',
        'ultima_resposta_em',
        'ultima_resposta_marcada',
        'ultima_resposta_acertou',
        'dificuldade',
        'causa_erro_padrao',
    ];

    protected function casts(): array
    {
        return [
            'ano' => 'integer',
            'alternativas' => 'array',
            'vezes_resolvidas' => 'integer',
            'vezes_acertadas' => 'integer',
            'ultima_resposta_em' => 'datetime',
            'ultima_resposta_acertou' => 'boolean',
            'dificuldade' => DificuldadeQuestao::class,
            'causa_erro_padrao' => CausaErro::class,
        ];
    }

    public function conhecimento(): BelongsTo
    {
        return $this->belongsTo(Conhecimento::class, 'conhecimento_id');
    }

    public function banca(): BelongsTo
    {
        return $this->belongsTo(Banca::class, 'banca_id');
    }

    public function erros(): HasMany
    {
        return $this->hasMany(RegistroErro::class);
    }

    /** @return array<int, array{visual:string,chave:string,texto:string}> */
    public function alternativasEmbaralhadas(): array
    {
        $itens = collect($this->alternativas ?? [])->map(fn ($texto, $chave) => [
            'chave' => strtoupper((string) $chave),
            'texto' => (string) $texto,
        ])->values()->all();
        $embaralhadas = [];
        while ($itens !== []) {
            $indice = random_int(0, count($itens) - 1);
            $embaralhadas[] = array_splice($itens, $indice, 1)[0];
        }
        return collect($embaralhadas)->values()->map(fn (array $item, int $indice) => [
            'visual' => chr(65 + $indice),
            ...$item,
        ])->all();
    }
}
