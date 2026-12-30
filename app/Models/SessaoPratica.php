<?php

namespace App\Models;

use App\Enums\TipoSessao;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessaoPratica extends Model
{
    protected $table = 'sessao_praticas';

    protected $fillable = [
        'conhecimento_id',
        'banca_id',
        'tipo',
        'total_questoes',
        'acertos',
        'minutos_liquidos',
        'data_pratica',
        'processada_em',
        'arena_checkpoint_id',
    ];

    protected function casts(): array
    {
        return [
            'total_questoes' => 'integer',
            'acertos' => 'integer',
            'minutos_liquidos' => 'integer',
            'data_pratica' => 'date',
            'processada_em' => 'datetime',
            'tipo' => TipoSessao::class,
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
