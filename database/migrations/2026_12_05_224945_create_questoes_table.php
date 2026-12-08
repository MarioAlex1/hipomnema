<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB; 

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('questoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conhecimento_id')->constrained('conhecimentos')->cascadeOnDelete();
            $table->foreignId('banca_id')->nullable()->constrained('bancas')->nullOnDelete();
            $table->unsignedSmallInteger('ano')->nullable();
            $table->string('orgao',120)->nullable();
            $table->text('enunciado');
            $table->string('imagem_path',255)->nullable();
            $table->jsonb('alternativas');
            $table->string('gabarito',5);
            $table->text('comentario')->nullable();
            $table->unsignedInteger('vezes_resolvidas')->default(0);
            $table->unsignedInteger('vezes_acertadas')->default(0);
            $table->index(['conhecimento_id','banca_id'], 'idx_questoes_filtro');
            $table->timestamps();
        });
        DB::statement('ALTER TABLE questoes ADD CONSTRAINT chk_questoes_acertos CHECK(vezes_acertadas <- vezes_resolvidas)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questoes');
    }
};
