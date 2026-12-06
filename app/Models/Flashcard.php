<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Flashcard extends Model
{
    protected $table = 'flashcards';

    protected $fillable = [
        'conhecimento_id',
        'pergunta',
        'resposta',
        'intervalo_dias',
        'proxima_revisao',
        'revisoes_certas',
        'revisoes_erradas'
    ];

    protected function casts(): array
    {
        return [
            'intervalo_dias' => 'integer',
            'proxima_revisao' => 'date',
            'revisoes_certas' => 'integer',
            'revisoes_erradas' => 'integer'
        ];
    }

    public function conhecimento(): BelongsTo
    {
        return $this->belongsTo(Conhecimento::class, 'conhecimento_id');
    }
}
