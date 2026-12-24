<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CicloBloco extends Model
{
    protected $table = 'ciclo_blocos';

    protected static function booted(): void
    {
        static::creating(function (CicloBloco $bloco): void {
            $bloco->volta_iniciada_em ??= now();
        });
    }

    protected $fillable = [
        'objetivo_id',
        'conhecimento_id',
        'ordem',
        'minutos_meta',
        'minutos_feitos',
        'concluido_na_volta',
        'volta_iniciada_em'
    ];

    protected function casts(): array
    {
        return [
            'ordem' => 'integer',
            'minutos_meta' => 'integer',
            'minutos_feitos' => 'integer',
            'concluido_na_volta' => 'boolean',
            'volta_iniciada_em' => 'datetime',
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
