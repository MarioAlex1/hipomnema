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
        Schema::create('sessao_praticas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conhecimento_id')->constrained('conhecimentos')->cascadeOnDelete();
            $table->foreignId('banca_id')->nullable()->constrained('bancas')->nullOnDelete();
            $table->string('tipo', 30);
            $table->unsignedInteger('total_questoes')->default(0);
            $table->unsignedInteger('acertos')->default(0);
            $table->unsignedInteger('minutos_liquidos')->default(0);
            $table->date('data_pratica')->useCurrent();
            $table->index(['conhecimento_id', 'data_pratica'], 'idx_conhecimento_data');
            $table->index(['banca_id', 'conhecimento_id'], 'idx_conhecimento_banca');
            $table->timestamps();
        });
        DB::statement('ALTER TABLE sessao_praticas ADD CONSTRAINT chk_acerto_questoes CHECK (acertos <= total_questoes)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessao_praticas');
    }
};
