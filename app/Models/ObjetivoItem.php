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

    protected static function booted(): void
    {
        static::creating(function (self $item): void {
            if ((int) $item->ordem < 1) {
                $item->ordem = ((int) static::where('objetivo_id', $item->objetivo_id)->max('ordem')) + 1;
            }
        });
    }

    public function objetivo(): BelongsTo
    {
        return $this->belongsTo(Objetivo::class, 'objetivo_id');
    }

    public function conhecimento(): BelongsTo
    {
        return $this->belongsTo(Conhecimento::class, 'conhecimento_id');
    }

    /**
     * Rótulo relativo de prazo em relação a hoje para dar noção visual de tempo.
     */
    public function prazoBadge(): ?array
    {
        if (! $this->data_planejada) {
            return null;
        }

        $hoje = today();
        $data = $this->data_planejada->copy()->startOfDay();
        $diff = (int) $hoje->diffInDays($data, false);
        $dataFmt = $data->format('d/m');

        if ($diff < 0) {
            $dias = abs($diff);
            return [
                'texto'   => "Atrasado {$dias}d · {$dataFmt}",
                'classes' => 'bg-rose-50 text-rose-700 border border-rose-200/80 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30',
            ];
        }

        if ($diff === 0) {
            return [
                'texto'   => "Hoje · {$dataFmt}",
                'classes' => 'bg-blue-50 text-blue-700 border border-blue-200/80 dark:bg-blue-500/15 dark:text-blue-300 dark:border-blue-500/30',
            ];
        }

        if ($diff === 1) {
            return [
                'texto'   => "Amanhã · {$dataFmt}",
                'classes' => 'bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
            ];
        }

        return [
            'texto'   => "Em {$diff}d · {$dataFmt}",
            'classes' => 'bg-slate-100 text-slate-500 border border-slate-200/80 dark:bg-slate-800/80 dark:text-slate-400 dark:border-slate-700/80',
        ];
    }
}
