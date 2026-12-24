<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ciclo_blocos', function (Blueprint $table): void {
            $table->timestamp('volta_iniciada_em')->useCurrent();
        });

        DB::table('ciclo_blocos')->update([
            'volta_iniciada_em' => DB::raw('COALESCE(GREATEST(created_at, updated_at), CURRENT_TIMESTAMP)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('ciclo_blocos', function (Blueprint $table): void {
            $table->dropColumn('volta_iniciada_em');
        });
    }
};