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
        Schema::create('flashcards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conhecimento_id')->constrained('conhecimentos')->cascadeOnDelete();
            $table->text('pergunta');
            $table->text('resposta');
            $table->unsignedInteger('intervalo_dias')->default(1);
            $table->date('proxima_revisao')->useCurrent();
            $table->unsignedInteger('revisoes_certas')->default(0);
            $table->unsignedInteger('revisoes_erradas')->default(0);
            $table->timestamps();

            $table->index(['proxima_revisao','conhecimento_id'], 'idx_flashcards_revisao');
        });
        DB::statement('ALTER TABLE flashcards ADD CONSTRAINT chk_flashcards_intervalos CHECK (intervalo_dias >= 1)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('flashcards');
    }
};
