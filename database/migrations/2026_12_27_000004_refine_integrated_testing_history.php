<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $destino = DB::table('conhecimentos')
                ->where('titulo', 'Integração entre TDD, BDD e ATDD')
                ->value('id');

            if (! $destino) {
                return;
            }

            DB::table('questoes')
                ->whereIn('id', [626, 629, 630, 631])
                ->update(['conhecimento_id' => $destino]);

            DB::table('flashcards')
                ->whereIn('id', [829, 834])
                ->update(['conhecimento_id' => $destino]);

            DB::table('registro_erros')
                ->where(function ($query): void {
                    $query->whereIn('questao_id', [626, 629, 630, 631])
                        ->orWhereIn('flashcard_id', [829, 834]);
                })
                ->update(['conhecimento_id' => $destino]);
        });
    }

    public function down(): void
    {
        // Não desfaz a classificação de conteúdo para evitar reintroduzir
        // histórico no agrupador.
    }
};
