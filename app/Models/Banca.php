<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Banca extends Model
{
    protected $table = 'bancas';

    protected $fillable = [
        'nome',
        'estilo',
        'observacoes',
    ];

    public function objetivos(): HasMany
    {
        return $this->hasMany(Objetivo::class, 'banca_id');
    }

    public function questoes(): HasMany
    {
        return $this->hasMany(Questao::class, 'banca_id');
    }
}
