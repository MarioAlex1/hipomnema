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
        Schema::create('objetivo_itens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('objetivo_id')->constrained('objetivos')->cascadeOnDelete();
            $table->foreignId('conhecimento_id')->constrained('conhecimentos')->cascadeOnDelete();
            $table->string('texto_edital',255);
            $table->unsignedTinyInteger('peso')->default(1);
            $table->unsignedSmallInteger('ordem')->default(0);
            $table->date('data_planejada')->nullable();
            $table->unique(['objetivo_id', 'conhecimento_id'], 'uq_objetivo_conhecimento');
            $table->index(['objetivo_id', 'data_planejada'], 'idx_objetivo_itens_agenda');
            
            $table->timestamps();
        });
        DB::statement('ALTER TABLE objetivo_itens ADD CONSTRAINT chk_objetivo_itens_peso CHECK (peso BETWEEN 1 AND 5)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('objetivo_itens');
    }
};
