<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questoes', function (Blueprint $table): void {
            $table->string('causa_erro_padrao', 30)->default('LACUNA_TEORICA')->after('dificuldade');
        });
    }

    public function down(): void
    {
        Schema::table('questoes', fn (Blueprint $table) => $table->dropColumn('causa_erro_padrao'));
    }
};
