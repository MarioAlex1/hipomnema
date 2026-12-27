<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revisao_agendas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('objetivo_id')->constrained('objetivos')->cascadeOnDelete();
            $table->foreignId('conhecimento_id')->constrained('conhecimentos')->cascadeOnDelete();
            $table->date('data_vencimento');
            $table->date('data_planejada');
            $table->unsignedSmallInteger('peso_snapshot')->default(1);
            $table->string('status', 20)->default('PENDENTE');
            $table->timestamp('concluida_em')->nullable();
            $table->timestamps();

            $table->unique(['objetivo_id', 'conhecimento_id']);
            $table->index(['objetivo_id', 'status', 'data_planejada'], 'idx_revisao_agendas_fila');
            $table->index(['conhecimento_id', 'status'], 'idx_revisao_agendas_conhecimento');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revisao_agendas');
    }
};
