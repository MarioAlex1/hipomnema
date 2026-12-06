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
        Schema::create('registro_erros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conhecimento_id')->constrained('conhecimentos')->cascadeOnDelete();
            $table->foreignId('banca_id')->nullable()->constrained('bancas')->nullOnDelete();
            $table->foreignId('questao_id')->nullable()->constrained('questoes')->nullOnDelete();
            $table->text('enunciado_resumido')->nullable();
            $table->string('alternativa_marcada', 10)->nullable();
            $table->string('gabarito', 10)->nullable();
            $table->string('causa_raiz', 40);
            $table->text('conceito_chave');
            $table->boolean('superado')->default(false);

            $table->timestamps();
        });
        DB::statement('CREATE INDEX idx_registro_erros_pendentes ON registro_erros (conhecimento_id) WHERE superado = FALSE');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('registro_erros');
    }
};
