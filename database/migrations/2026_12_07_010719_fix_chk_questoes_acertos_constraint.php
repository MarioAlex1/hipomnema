<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE questoes DROP CONSTRAINT IF EXISTS chk_questoes_acertos');
        DB::statement('ALTER TABLE questoes ADD CONSTRAINT chk_questoes_acertos CHECK (vezes_acertadas <= vezes_resolvidas)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE questoes DROP CONSTRAINT IF EXISTS chk_questoes_acertos');
        DB::statement('ALTER TABLE questoes ADD CONSTRAINT chk_questoes_acertos CHECK (vezes_acertadas < (- vezes_resolvidas))');
    }
};
