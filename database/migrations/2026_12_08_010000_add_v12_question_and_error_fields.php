<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questoes', function (Blueprint $table): void {
            $table->string('dificuldade', 20)->nullable()->default('MEDIO');
        });

        Schema::table('registro_erros', function (Blueprint $table): void {
            $table->foreignId('flashcard_id')->nullable()->after('questao_id')->constrained('flashcards')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('registro_erros', fn (Blueprint $table) => $table->dropConstrainedForeignId('flashcard_id'));
        Schema::table('questoes', fn (Blueprint $table) => $table->dropColumn('dificuldade'));
    }
};
