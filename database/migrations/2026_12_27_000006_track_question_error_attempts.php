<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registro_erros', function (Blueprint $table): void {
            $table->unsignedInteger('vezes_erradas')->default(1)->after('conceito_chave');
        });
    }

    public function down(): void
    {
        Schema::table('registro_erros', function (Blueprint $table): void {
            $table->dropColumn('vezes_erradas');
        });
    }
};
