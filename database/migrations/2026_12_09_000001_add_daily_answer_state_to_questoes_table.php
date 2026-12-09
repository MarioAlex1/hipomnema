<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questoes', function (Blueprint $table): void {
            if (! Schema::hasColumn('questoes', 'ultima_resposta_em')) {
                $table->timestamp('ultima_resposta_em')->nullable()->index();
            }
            if (! Schema::hasColumn('questoes', 'ultima_resposta_marcada')) {
                $table->string('ultima_resposta_marcada', 10)->nullable();
            }
            if (! Schema::hasColumn('questoes', 'ultima_resposta_acertou')) {
                $table->boolean('ultima_resposta_acertou')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('questoes', function (Blueprint $table): void {
            if (Schema::hasColumn('questoes', 'ultima_resposta_em')) {
                $table->dropIndex(['ultima_resposta_em']);
                $table->dropColumn('ultima_resposta_em');
            }
            foreach (['ultima_resposta_marcada', 'ultima_resposta_acertou'] as $coluna) {
                if (Schema::hasColumn('questoes', $coluna)) {
                    $table->dropColumn($coluna);
                }
            }
        });
    }
};
