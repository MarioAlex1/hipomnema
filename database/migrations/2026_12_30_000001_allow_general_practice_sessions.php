<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sessao_praticas', function (Blueprint $table): void {
            $table->foreignId('conhecimento_id')->nullable()->change();
            $table->uuid('arena_checkpoint_id')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('sessao_praticas', function (Blueprint $table): void {
            $table->dropUnique(['arena_checkpoint_id']);
            $table->dropColumn('arena_checkpoint_id');
            // General practice history cannot be safely assigned to a topic.
        });
    }
};
