<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('registro_erros')->where('causa_raiz', 'INTERPRETACAO')->update(['causa_raiz' => 'ATENCAO']);
        if (Schema::hasColumn('questoes', 'tipo_questao')) {
            Schema::table('questoes', fn (Blueprint $table) => $table->dropColumn('tipo_questao'));
        }
    }

    public function down(): void
    {
        // A migração é intencionalmente irreversível: não é possível distinguir
        // registros ATENCAO antigos dos registros já criados nessa categoria.
    }
};
