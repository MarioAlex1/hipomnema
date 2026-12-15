<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CausaErro;
use App\Enums\EstadoDominio;
use App\Models\Conhecimento;
use App\Models\Flashcard;
use App\Models\Objetivo;
use App\Models\ObjetivoItem;
use App\Models\Questao;
use App\Models\RegistroErro;
use App\Models\SessaoPratica;
use App\Services\CronogramaService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RebalancearAgendaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_rebalanceia_apenas_d0_e_preserva_historico_relacionado(): void
    {
        $objetivo = Objetivo::where('ativo', true)->firstOrFail();
        $pai = Conhecimento::create(['titulo' => 'Área rebalanceamento']);
        $pendente = Conhecimento::create(['parent_id' => $pai->id, 'titulo' => 'Pendente', 'estado_dominio' => EstadoDominio::NAO_INICIADO]);
        $iniciado = Conhecimento::create(['parent_id' => $pai->id, 'titulo' => 'Iniciado', 'estado_dominio' => EstadoDominio::ESTUDADO]);

        $itemPendente = ObjetivoItem::create([
            'objetivo_id' => $objetivo->id,
            'conhecimento_id' => $pendente->id,
            'texto_edital' => 'Pendente',
            'peso' => 5,
            'ordem' => 60000,
            'data_planejada' => today()->subDay(),
        ]);
        $itemIniciado = ObjetivoItem::create([
            'objetivo_id' => $objetivo->id,
            'conhecimento_id' => $iniciado->id,
            'texto_edital' => 'Iniciado',
            'peso' => 1,
            'ordem' => 60001,
            'data_planejada' => today()->subDay(),
        ]);

        $questao = Questao::create(['conhecimento_id' => $iniciado->id, 'enunciado' => 'Q', 'alternativas' => ['A' => '1', 'B' => '2'], 'gabarito' => 'A']);
        $flashcard = Flashcard::create(['conhecimento_id' => $iniciado->id, 'pergunta' => 'P', 'resposta' => 'R', 'proxima_revisao' => today()]);
        $sessao = SessaoPratica::create(['conhecimento_id' => $iniciado->id, 'tipo' => 'TEORIA', 'minutos_liquidos' => 10]);
        $erro = RegistroErro::create(['conhecimento_id' => $iniciado->id, 'questao_id' => $questao->id, 'causa_raiz' => CausaErro::LACUNA_TEORICA->value, 'conceito_chave' => 'K']);

        app(CronogramaService::class)->rebalancearAgenda($objetivo, today()->addDays(2), 1);

        $this->assertNotNull($itemPendente->fresh()->data_planejada);
        $this->assertSame(today()->subDay()->toDateString(), $itemIniciado->fresh()->data_planejada->toDateString());
        $this->assertSame($iniciado->id, $questao->fresh()->conhecimento_id);
        $this->assertSame($iniciado->id, $flashcard->fresh()->conhecimento_id);
        $this->assertSame($iniciado->id, $sessao->fresh()->conhecimento_id);
        $this->assertSame($iniciado->id, $erro->fresh()->conhecimento_id);
    }
}
