<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ObjetivoItem extends Model
{
    protected $table = 'objetivo_itens';

    protected $fillable = [
        'objetivo_id',
        'conhecimento_id',
        'texto_edital',
        'peso',
        'ordem',
        'data_planejada'
    ];

    protected function casts(): array
    {
        return [
            'peso' => 'integer',
            'ordem' => 'integer',
            'data_planejada' => 'date',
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
