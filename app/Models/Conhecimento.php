<?php

namespace App\Models;

use App\Enums\EstadoDominio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Conhecimento extends Model
{
    protected $table = 'conhecimentos';

    protected $fillable = [
        'parent_id',
        'titulo',
        'resumo',
        'links_estudo',
        'estado_dominio',
        'intervalo_dias',
        'ultimo_estudo',
        'proxima_revisao',
        'total_questoes',
        'total_acertos'
    ];

    protected function casts(): array
    {
        return [
            'links_estudo' => 'array',
            'estado_dominio' => EstadoDominio::class,
            'intervalo_dias' => 'integer',
            'ultimo_estudo' => 'date',
            'proxima_revisao' => 'date',
            'total_questoes' => 'integer',
            'total_acertos' => 'integer',
        ];
    }

    public function pai(): BelongsTo
    {
        return $this->belongsTo(Conhecimento::class, 'parent_id');
    }

    public function filhos(): HasMany
    {
        return $this->hasMany(Conhecimento::class, 'parent_id');
    }

    public function flashcards(): HasMany
    {
        return $this->hasMany(Flashcard::class, 'conhecimento_id');
    }

    public function questoes(): HasMany
    {
        return $this->hasMany(Questao::class, 'conhecimento_id');
    }

    public function sessoes(): HasMany
    {
        return $this->hasMany(SessaoPratica::class, 'conhecimento_id');
    }

    public function erros(): HasMany
    {
        return $this->hasMany(RegistroErro::class, 'conhecimento_id');
    }

    public function scopeRevisaoVencida(Builder $query):Builder
    {
        return $query->whereNotNull('proxima_revisao')
            ->whereDate('proxima_revisao', '<=', today())
            ->where('estado_dominio', '!=', EstadoDominio::NAO_INICIADO);
    }

    public function taxaAcerto(): float
    {
        if ($this->total_questoes === 0) {
            return 0;
        }

        return round(($this->total_acertos / $this->total_questoes) * 100, 1);
    }

    /**
     * Rótulo relativo da próxima revisão para destacar vencimentos e atrasos.
     */
    public function revisaoBadge(): ?array
    {
        if (! $this->proxima_revisao || $this->estado_dominio === EstadoDominio::NAO_INICIADO) {
            return null;
        }

        $diff = (int) today()->diffInDays($this->proxima_revisao->copy()->startOfDay(), false);

        if ($diff < 0) {
            $dias = abs($diff);
            return [
                'texto'   => "Atrasada {$dias}d",
                'classes' => 'bg-amber-50 text-amber-700 border border-amber-200/80 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30',
            ];
        }

        if ($diff === 0) {
            return [
                'texto'   => 'Hoje',
                'classes' => 'bg-emerald-50 text-emerald-700 border border-emerald-200/80 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30',
            ];
        }

        if ($diff === 1) {
            return [
                'texto'   => 'Amanhã',
                'classes' => 'bg-slate-100 text-slate-600 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
            ];
        }

        return [
            'texto'   => $this->proxima_revisao->format('d/m'),
            'classes' => 'bg-slate-100 text-slate-500 border border-slate-200/80 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700',
        ];
    }
}
