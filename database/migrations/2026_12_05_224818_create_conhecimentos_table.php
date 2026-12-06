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
        Schema::create('conhecimentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('conhecimentos')->cascadeOnDelete();
            $table->string('titulo', 180);
            $table->text('resumo')->nullable();
            $table->string('estado_dominio', 20)->default('NAO_INICIADO');
            $table->unsignedInteger('intervalo_dias')->default(0);
            $table->date('ultimo_estudo')->nullable();
            $table->date('proxima_revisao')->nullable();
            $table->unsignedInteger('total_questoes')->default(0);
            $table->unsignedInteger('total_acertos')->default(0);
            $table->timestamps();

            $table->index(['proxima_revisao', 'estado_dominio'], 'idx_conhecimentos_revisao');
        });
        DB::statement('ALTER TABLE conhecimentos ADD CONSTRAINT chk_conhecimentos_no_self_parent CHECK (parent_id IS NULL OR parent_id <> id)');
        DB::statement('ALTER TABLE conhecimentos ADD CONSTRAINT chk_conhecimentos_acertos CHECK (total_acertos <= total_questoes)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('conhecimentos');
    }
};
