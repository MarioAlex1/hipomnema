<?php

declare(strict_types=1);

use App\Enums\EstadoDominio;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $agora = now();

        $pastaId = DB::table('conhecimentos')
            ->whereNull('parent_id')
            ->where('titulo', 'Específica de TI')
            ->value('id');

        if (! $pastaId) {
            $pastaId = DB::table('conhecimentos')->insertGetId([
                'parent_id'      => null,
                'titulo'         => 'Específica de TI',
                'estado_dominio' => EstadoDominio::NAO_INICIADO->value,
                'created_at'     => $agora,
                'updated_at'     => $agora,
            ]);
        }

        DB::table('conhecimentos')
            ->whereNull('parent_id')
            ->where('id', '!=', $pastaId)
            ->where('titulo', 'like', 'Específicos — %')
            ->update([
                'parent_id'  => $pastaId,
                'updated_at' => $agora,
            ]);
    }

    public function down(): void
    {
        $pastaId = DB::table('conhecimentos')
            ->whereNull('parent_id')
            ->where('titulo', 'Específica de TI')
            ->value('id');

        if ($pastaId) {
            DB::table('conhecimentos')
                ->where('parent_id', $pastaId)
                ->where('titulo', 'like', 'Específicos — %')
                ->update([
                    'parent_id'  => null,
                    'updated_at' => now(),
                ]);

            $temFilhos = DB::table('conhecimentos')->where('parent_id', $pastaId)->exists();
            if (! $temFilhos) {
                DB::table('conhecimentos')->where('id', $pastaId)->delete();
            }
        }
    }
};
