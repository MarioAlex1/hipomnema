<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Conhecimento;
use App\Models\Objetivo;
use App\Models\ObjetivoItem;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Tests\TestCase;

class ObjetivoItemIntegrityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_nao_permite_conhecimento_duplicado_no_mesmo_objetivo(): void
    {
        $objetivo = Objetivo::create(['titulo' => 'Objetivo integridade', 'ativo' => false]);
        $conhecimento = Conhecimento::create(['titulo' => 'Tópico integridade']);

        ObjetivoItem::create([
            'objetivo_id' => $objetivo->id,
            'conhecimento_id' => $conhecimento->id,
            'texto_edital' => 'Tópico',
            'peso' => 1,
            'ordem' => 1,
        ]);

        $this->expectException(QueryException::class);
        ObjetivoItem::create([
            'objetivo_id' => $objetivo->id,
            'conhecimento_id' => $conhecimento->id,
            'texto_edital' => 'Tópico duplicado',
            'peso' => 1,
            'ordem' => 2,
        ]);
    }

    public function test_reordenacao_em_lote_nao_colide_com_unique_deferrable(): void
    {
        $objetivo = Objetivo::create(['titulo' => 'Objetivo reordenação', 'ativo' => false]);
        $a = Conhecimento::create(['titulo' => 'A']);
        $b = Conhecimento::create(['titulo' => 'B']);
        $itemA = ObjetivoItem::create(['objetivo_id' => $objetivo->id, 'conhecimento_id' => $a->id, 'texto_edital' => 'A', 'ordem' => 1]);
        $itemB = ObjetivoItem::create(['objetivo_id' => $objetivo->id, 'conhecimento_id' => $b->id, 'texto_edital' => 'B', 'ordem' => 2]);

        DB::transaction(function () use ($itemA, $itemB): void {
            $itemA->update(['ordem' => 2]);
            $itemB->update(['ordem' => 1]);
        });

        $this->assertSame(2, $itemA->fresh()->ordem);
        $this->assertSame(1, $itemB->fresh()->ordem);
    }
}
