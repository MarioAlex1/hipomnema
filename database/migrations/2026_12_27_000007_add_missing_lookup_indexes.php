<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conhecimentos', function (Blueprint $table): void {
            // A árvore consulta filhos por parent_id em praticamente toda
            // navegação e na identificação de nós-folha.
            $table->index('parent_id', 'idx_conhecimentos_parent_id');
        });

        Schema::table('objetivo_itens', function (Blueprint $table): void {
            // Usado ao localizar edital, ciclo e itens ligados a um tema.
            $table->index('conhecimento_id', 'idx_objetivo_itens_conhecimento_id');
        });
    }

    public function down(): void
    {
        Schema::table('objetivo_itens', function (Blueprint $table): void {
            $table->dropIndex('idx_objetivo_itens_conhecimento_id');
        });

        Schema::table('conhecimentos', function (Blueprint $table): void {
            $table->dropIndex('idx_conhecimentos_parent_id');
        });
    }
};
