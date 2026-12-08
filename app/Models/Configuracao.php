<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Configuracao extends Model
{
    protected $table = 'configuracoes';

    protected $fillable = ['chave', 'valor'];

    public static function valor(string $chave, ?string $padrao = null): ?string
    {
        return static::query()->where('chave', $chave)->value('valor') ?? $padrao;
    }

    public static function definir(string $chave, string $valor): void
    {
        static::query()->updateOrCreate(['chave' => $chave], ['valor' => $valor]);
    }
}
