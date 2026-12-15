<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Objetivo extends Model
{
    protected $table = 'objetivos';

    protected $fillable = [
        'banca_id',
        'titulo',
        'data_prova',
        'dias_margem_revisao_final',
        'ativo'
    ];
    
    protected function casts(): array
    {
        return [
            'data_prova' => 'date',
            'dias_margem_revisao_final' => 'integer',
            'ativo' => 'boolean',
        ];
    }

    public function banca(): BelongsTo
    {
        return $this->belongsTo(Banca::class, 'banca_id');
    }

    public function itens(): HasMany
    {
        return $this->hasMany(ObjetivoItem::class, 'objetivo_id')->orderBy('ordem')->orderBy('id');
    }

    public function cicloBlocos(): HasMany
    {
        return $this->hasMany(CicloBloco::class, 'objetivo_id')->orderBy('ordem');
    }
}
