<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sessao_praticas', function (Blueprint $table): void {
            $table->timestamp('processada_em')->nullable()->after('data_pratica');
            $table->index('processada_em', 'idx_sessao_processada_em');
        });
    }

    public function down(): void
    {
        Schema::table('sessao_praticas', function (Blueprint $table): void {
            $table->dropIndex('idx_sessao_processada_em');
            $table->dropColumn('processada_em');
        });
    }
};
