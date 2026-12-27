<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RevisaoAgenda extends Model
{
    protected $table = 'revisao_agendas';

    protected $fillable = ['objetivo_id', 'conhecimento_id', 'data_vencimento', 'data_planejada', 'peso_snapshot', 'status', 'concluida_em'];

    protected function casts(): array
    {
        return ['data_vencimento' => 'date', 'data_planejada' => 'date', 'peso_snapshot' => 'integer', 'concluida_em' => 'datetime'];
    }

    public function objetivo(): BelongsTo
    {
        return $this->belongsTo(Objetivo::class);
    }

    public function conhecimento(): BelongsTo
    {
        return $this->belongsTo(Conhecimento::class);
    }

    public function scopePendentes(Builder $query): Builder
    {
        return $query->where('status', 'PENDENTE');
    }
}
