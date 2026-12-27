<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('questoes')->whereIn('id', [759, 763])->update(['conhecimento_id' => 288]);
            DB::table('questoes')->whereIn('id', [760, 761, 762, 764])->update(['conhecimento_id' => 289]);
            DB::table('flashcards')->whereIn('id', [912, 913])->update(['conhecimento_id' => 288]);
            DB::table('flashcards')->whereIn('id', [914, 915, 916, 917])->update(['conhecimento_id' => 289]);

            DB::table('questoes')->whereIn('id', [777, 778, 780, 781])->update(['conhecimento_id' => 290]);
            DB::table('questoes')->where('id', 779)->update(['conhecimento_id' => 291]);
            DB::table('flashcards')->whereIn('id', [931, 932, 934, 935])->update(['conhecimento_id' => 290]);
            DB::table('flashcards')->where('id', 933)->update(['conhecimento_id' => 291]);

            DB::table('registro_erros')
                ->where(function ($query): void {
                    $query->whereIn('questao_id', [759, 763, 777, 778, 779, 780, 781])
                        ->orWhereIn('flashcard_id', [912, 913, 931, 932, 933, 934, 935]);
                })
                ->get()
                ->each(function ($erro): void {
                    $destino = $erro->questao_id
                        ? DB::table('questoes')->where('id', $erro->questao_id)->value('conhecimento_id')
                        : DB::table('flashcards')->where('id', $erro->flashcard_id)->value('conhecimento_id');
                    if ($destino) {
                        DB::table('registro_erros')->where('id', $erro->id)->update(['conhecimento_id' => $destino]);
                    }
                });

            foreach ([52, 53] as $origem) {
                DB::table('conhecimentos')->where('id', $origem)->update([
                    'estado_dominio' => 'NAO_INICIADO',
                    'intervalo_dias' => 0,
                    'ultimo_estudo' => null,
                    'proxima_revisao' => null,
                    'total_questoes' => 0,
                    'total_acertos' => 0,
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        // Não desfaz a classificação de conteúdo para evitar reintroduzir
        // histórico nos agrupadores.
    }
};
