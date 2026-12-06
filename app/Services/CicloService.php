<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CicloBloco;
use App\Models\Objetivo;
use Illuminate\Support\Facades\DB;

class CicloService
{
    public function blocoAtual(Objetivo $objetivo): ?CicloBloco
    {
        return $objetivo->cicloBlocos()
            ->with('conhecimento')
            ->where('concluido_na_volta', false)
            ->orderBy('ordem')
            ->first();
    }

    public function registrarMinutos(CicloBloco $bloco, int $minutos): void
    {
        if ($minutos <= 0) {
            return;
        }

        DB::transaction(function () use ($bloco, $minutos): void {
            $bloco->minutos_feitos += $minutos;

            if ($bloco->minutos_feitos >= $bloco->minutos_meta) {
                $bloco->concluido_na_volta = true;
            }

            $bloco->save();

            // Se todos os blocos da volta foram concluídos, reinicia a volta automaticamente
            $restantes = CicloBloco::where('objetivo_id', $bloco->objetivo_id)
                ->where('concluido_na_volta', false)
                ->exists();

            if (! $restantes) {
                CicloBloco::where('objetivo_id', $bloco->objetivo_id)->update([
                    'minutos_feitos'    => 0,
                    'concluido_na_volta' => false,
                ]);
            }
        });
    }
}