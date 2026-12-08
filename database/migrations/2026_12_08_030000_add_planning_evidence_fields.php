<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('objetivos', function (Blueprint $table): void {
            $table->unsignedSmallInteger('dias_margem_revisao_final')->default(10)->after('data_prova');
        });

        Schema::table('conhecimentos', function (Blueprint $table): void {
            $table->string('origem_status', 20)->default('USUARIO')->after('estado_dominio');
            $table->timestamp('ultima_interacao_real')->nullable()->after('ultimo_estudo');
            $table->index(['origem_status', 'ultima_interacao_real'], 'idx_conhecimentos_evidencia');
        });

        // Backfill idempotente: só classifica como seed quando não existe evidência
        // em nenhuma das três fontes mensuráveis do sistema.
        DB::statement("UPDATE conhecimentos c SET origem_status = CASE WHEN EXISTS (SELECT 1 FROM sessao_praticas s WHERE s.conhecimento_id = c.id) OR EXISTS (SELECT 1 FROM questoes q WHERE q.conhecimento_id = c.id AND q.vezes_resolvidas > 0) OR EXISTS (SELECT 1 FROM flashcards f WHERE f.conhecimento_id = c.id AND (f.revisoes_certas > 0 OR f.revisoes_erradas > 0)) THEN 'USUARIO' ELSE 'SEED' END, ultima_interacao_real = CASE WHEN EXISTS (SELECT 1 FROM sessao_praticas s WHERE s.conhecimento_id = c.id) OR EXISTS (SELECT 1 FROM questoes q WHERE q.conhecimento_id = c.id AND q.vezes_resolvidas > 0) OR EXISTS (SELECT 1 FROM flashcards f WHERE f.conhecimento_id = c.id AND (f.revisoes_certas > 0 OR f.revisoes_erradas > 0)) THEN COALESCE((SELECT MAX(s.created_at) FROM sessao_praticas s WHERE s.conhecimento_id = c.id), (SELECT MAX(q.updated_at) FROM questoes q WHERE q.conhecimento_id = c.id AND q.vezes_resolvidas > 0), (SELECT MAX(f.updated_at) FROM flashcards f WHERE f.conhecimento_id = c.id AND (f.revisoes_certas > 0 OR f.revisoes_erradas > 0))) ELSE NULL END WHERE c.estado_dominio = 'ESTUDADO' AND NOT EXISTS (SELECT 1 FROM conhecimentos ch WHERE ch.parent_id = c.id)");
    }

    public function down(): void
    {
        Schema::table('conhecimentos', function (Blueprint $table): void {
            $table->dropIndex('idx_conhecimentos_evidencia');
            $table->dropColumn(['origem_status', 'ultima_interacao_real']);
        });
        Schema::table('objetivos', function (Blueprint $table): void {
            $table->dropColumn('dias_margem_revisao_final');
        });
    }
};
