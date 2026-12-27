<?php

namespace App\Models;

use App\Enums\CausaErro;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistroErro extends Model
{
    protected $table = 'registro_erros';

    protected $fillable = [
        'conhecimento_id',
        'banca_id',
        'questao_id',
        'flashcard_id',
        'enunciado_resumido',
        'alternativa_marcada',
        'gabarito',
        'causa_raiz',
        'conceito_chave',
        'vezes_erradas',
        'superado'
    ];

    protected function casts(): array
    {
        return [
            'causa_raiz' => CausaErro::class,
            'superado' => 'boolean',
            'vezes_erradas' => 'integer',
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

    public function questao(): BelongsTo
    {
        return $this->belongsTo(Questao::class, 'questao_id');
    }

    public function flashcard(): BelongsTo
    {
        return $this->belongsTo(Flashcard::class);
    }
}
