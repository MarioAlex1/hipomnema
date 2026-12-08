<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CicloBloco extends Model
{
    protected $table = 'ciclo_blocos';

    protected $fillable = [
        'objetivo_id',
        'conhecimento_id',
        'ordem',
        'minutos_meta',
        'minutos_feitos',
        'concluido_na_volta'
    ];

    protected function casts(): array
    {
        return [
            'ordem' => 'integer',
            'minutos_meta' => 'integer',
            'minutos_feitos' => 'integer',
            'concluido_na_volta' => 'boolean'
        ];
    }

    public function objetivo(): BelongsTo
    {
        return $this->belongsTo(Objetivo::class, 'objetivo_id');
    }

    public function conhecimento(): BelongsTo
    {
        return $this->belongsTo(Conhecimento::class, 'conhecimento_id');
    }
}
