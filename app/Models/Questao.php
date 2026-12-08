<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
        'vezes_acertadas'
    ];

    protected function casts(): array
    {
        return [
            'ano' => 'integer',
            'alternativas' => 'array',
            'vezes_resolvidas' => 'integer',
            'vezes_acertadas' => 'integer'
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
}
