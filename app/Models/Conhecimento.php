<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EstadoDominio;
use App\Enums\OrigemStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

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
        'total_acertos',
        'origem_status',
        'ultima_interacao_real',
    ];

    protected function casts(): array
    {
        return [
            'links_estudo' => 'array',
            'estado_dominio' => EstadoDominio::class,
            'origem_status' => OrigemStatus::class,
            'intervalo_dias' => 'integer',
            'ultimo_estudo' => 'date',
            'ultima_interacao_real' => 'datetime',
            'proxima_revisao' => 'date',
            'total_questoes' => 'integer',
            'total_acertos' => 'integer',
        ];
    }

    public function pai(): BelongsTo
    {
        return $this->belongsTo(Conhecimento::class, 'parent_id');
    }

    public function parent(): BelongsTo
    {
        return $this->pai();
    }

    public function filhos(): HasMany
    {
        return $this->hasMany(Conhecimento::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->filhos();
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

    public function revisaoAgendas(): HasMany
    {
        return $this->hasMany(RevisaoAgenda::class, 'conhecimento_id');
    }

    /**
     * RN07: Apenas nós-folha (sem filhos) entram na fila de estudo/revisão diária.
     */
    public function scopeFolhas(Builder $query): Builder
    {
        return $query->whereDoesntHave('children');
    }

    public function scopeComFilhos(Builder $query): Builder
    {
        return $query->whereHas('children');
    }

    public function scopeRevisaoVencida(Builder $query): Builder
    {
        return $query->folhas()
            ->whereNotNull('proxima_revisao')
            ->whereDate('proxima_revisao', '<=', today())
            ->where('estado_dominio', '!=', EstadoDominio::NAO_INICIADO);
    }

    public function isFolha(): bool
    {
        if ($this->relationLoaded('children')) {
            return $this->children->isEmpty();
        }
        if ($this->relationLoaded('filhos')) {
            return $this->filhos->isEmpty();
        }

        return ! $this->children()->exists();
    }

    /**
     * Retorna o nível na árvore (1 = Área, 2 = Disciplina, 3 = Tópico do Edital, 4 = Subtema Atômico).
     */
    public function nivelHierarquico(): int
    {
        $nivel = 1;
        $atual = $this;
        $visitados = [$this->id => true];

        while ($atual->parent_id !== null && $nivel < 10) {
            $pai = $atual->pai;
            if (! $pai || isset($visitados[$pai->id])) {
                break;
            }
            $visitados[$pai->id] = true;
            $nivel++;
            $atual = $pai;
        }

        return $nivel;
    }

    public function caminhoCompleto(string $separador = ' › '): string
    {
        $partes = [$this->titulo];
        $atual = $this;
        $visitados = [$this->id => true];

        while ($atual->parent_id !== null && count($partes) < 10) {
            $pai = $atual->pai;
            if (! $pai || isset($visitados[$pai->id])) {
                break;
            }
            $visitados[$pai->id] = true;
            array_unshift($partes, $pai->titulo);
            $atual = $pai;
        }

        return implode($separador, $partes);
    }

    /**
     * Coleta todos os nós-folha descendentes deste nó (ou o próprio nó se já for folha).
     *
     * @return Collection<int, Conhecimento>
     */
    public function nosFolhaDescendentes(): Collection
    {
        $filhos = $this->relationLoaded('filhos')
            ? $this->filhos
            : $this->filhos()->with('filhos')->get();

        if ($filhos->isEmpty()) {
            return collect([$this]);
        }

        $folhas = collect();
        foreach ($filhos as $filho) {
            $folhas = $folhas->merge($filho->nosFolhaDescendentes());
        }

        return $folhas->values();
    }

    /**
     * RN07: Calcula progresso agregado exclusivamente a partir dos nós-folha descendentes.
     *
     * @return array{
     *     total_folhas: int,
     *     estudados: int,
     *     dominados: int,
     *     consolidados_ou_dominados: int,
     *     pct_estudados: float,
     *     pct_dominados: float,
     *     total_questoes: int,
     *     total_acertos: int,
     *     taxa_acerto: float
     * }
     */
    public function progressoAgregado(): array
    {
        $folhas = $this->nosFolhaDescendentes();
        $totalFolhas = $folhas->count();

        if ($totalFolhas === 0) {
            return [
                'total_folhas'              => 0,
                'estudados'                 => 0,
                'dominados'                 => 0,
                'consolidados_ou_dominados' => 0,
                'pct_estudados'             => 0.0,
                'pct_dominados'             => 0.0,
                'total_questoes'            => 0,
                'total_acertos'             => 0,
                'taxa_acerto'               => 0.0,
            ];
        }

        $estudados = $folhas->filter(
            fn (Conhecimento $f) => $f->estado_dominio !== EstadoDominio::NAO_INICIADO
        )->count();

        $dominados = $folhas->filter(
            fn (Conhecimento $f) => $f->estado_dominio === EstadoDominio::DOMINADO
        )->count();

        $consolidadosOuDominados = $folhas->filter(
            fn (Conhecimento $f) => in_array($f->estado_dominio, [EstadoDominio::CONSOLIDADO, EstadoDominio::DOMINADO], true)
        )->count();

        $totalQuestoes = (int) $folhas->sum('total_questoes');
        $totalAcertos = (int) $folhas->sum('total_acertos');

        return [
            'total_folhas'              => $totalFolhas,
            'estudados'                 => $estudados,
            'dominados'                 => $dominados,
            'consolidados_ou_dominados' => $consolidadosOuDominados,
            'pct_estudados'             => round(($estudados / $totalFolhas) * 100, 1),
            'pct_dominados'             => round(($consolidadosOuDominados / $totalFolhas) * 100, 1),
            'total_questoes'            => $totalQuestoes,
            'total_acertos'             => $totalAcertos,
            'taxa_acerto'               => $totalQuestoes > 0 ? round(($totalAcertos / $totalQuestoes) * 100, 1) : 0.0,
        ];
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
