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
        Schema::create('ciclo_blocos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('objetivo_id')->constrained('objetivos')->cascadeOnDelete();
            $table->foreignId('conhecimento_id')->constrained('conhecimentos')->cascadeOnDelete();
            $table->unsignedSmallInteger('ordem');
            $table->unsignedSmallInteger('minutos_meta');
            $table->unsignedSmallInteger('minutos_feitos')->default(0);
            $table->boolean('concluido_na_volta')->default(false);
            $table->index(['objetivo_id','concluido_na_volta','ordem'], 'idx_ciclo_ativo');
            $table->timestamps();
        });
        DB::statement('ALTER TABLE ciclo_blocos ADD CONSTRAINT chk_meta CHECK (minutos_meta > 0)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ciclo_blocos');
    }
};
