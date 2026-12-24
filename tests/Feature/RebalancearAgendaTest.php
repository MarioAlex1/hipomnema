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
            'ordem' => 30000,
            'data_planejada' => today()->subDay(),
        ]);
        $itemIniciado = ObjetivoItem::create([
            'objetivo_id' => $objetivo->id,
            'conhecimento_id' => $iniciado->id,
            'texto_edital' => 'Iniciado',
            'peso' => 1,
            'ordem' => 30001,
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

    public function test_rotina_permite_dia_livre_e_nao_agenda_conteudo_nesse_dia(): void
    {
        $objetivo = Objetivo::where('ativo', true)->firstOrFail();
        $pai = Conhecimento::create(['titulo' => 'Área rotina flexível']);
        $pendente = Conhecimento::create(['parent_id' => $pai->id, 'titulo' => 'Tópico rotina', 'estado_dominio' => EstadoDominio::NAO_INICIADO]);
        $item = ObjetivoItem::create([
            'objetivo_id' => $objetivo->id,
            'conhecimento_id' => $pendente->id,
            'texto_edital' => 'Tópico rotina',
            'peso' => 1,
            'ordem' => 602,
        ]);

        $rotina = array_fill(0, 7, CronogramaService::MODO_NOVO_E_REVISAO);
        $diaLivre = today()->dayOfWeek;
        $rotina[$diaLivre] = CronogramaService::MODO_DIA_LIVRE;
        $servico = app(CronogramaService::class);
        $servico->salvarRotinaSemanal($rotina);
        $servico->rebalancearAgenda($objetivo, today()->addDays(14), 1);

        $this->assertSame(CronogramaService::MODO_DIA_LIVRE, $servico->rotinaSemanal()[$diaLivre]);
        $this->assertNotSame($diaLivre, $item->fresh()->data_planejada->dayOfWeek);

        $semDiasDeEstudo = array_fill(0, 7, CronogramaService::MODO_DIA_LIVRE);
        $servico->salvarRotinaSemanal($semDiasDeEstudo);
        $servico->rebalancearAgenda($objetivo, today()->addDays(14), 1);

        $this->assertNull($item->fresh()->data_planejada);
    }

    public function test_rotina_pode_ser_salva_sem_dia_livre(): void
    {
        $dias = array_fill(0, 7, CronogramaService::MODO_NOVO_E_REVISAO);

        app(CronogramaService::class)->salvarRotinaSemanal($dias);

        $this->assertSame($dias, app(CronogramaService::class)->rotinaSemanal());
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('semanaDias', fn ($dias) => collect($dias)->every(fn ($dia) => ! $dia['dia_livre']));
    }

    public function test_cronograma_salva_e_exibe_o_dia_livre(): void
    {
        $dias = array_fill(0, 7, CronogramaService::MODO_NOVO_E_REVISAO);
        $dias[today()->dayOfWeek] = CronogramaService::MODO_DIA_LIVRE;

        $this->patch(route('cronograma.rotina.update'), ['dias' => $dias])->assertRedirect();
        $this->assertSame(CronogramaService::MODO_DIA_LIVRE, app(CronogramaService::class)->rotinaSemanal()[today()->dayOfWeek]);

        $this->get(route('cronograma.index'))->assertOk()->assertSee('Dia livre');
        $respDashboard = $this->get(route('dashboard'))->assertOk()->assertSee('Hoje é dia livre');
        $this->assertSame(0, $respDashboard->viewData('resumo')['revisoes_hoje']);
        $this->assertSame(0, $respDashboard->viewData('resumo')['tarefas_hoje']);

        // Mesmo no modo Dia de Trabalho, dia livre tem prioridade visual
        $this->post(route('dashboard.modo-carga'), ['modo_carga' => 'dia_trabalho'])->assertRedirect();
        $this->get(route('dashboard'))->assertOk()->assertSee('Hoje é dia livre');
    }

    public function test_revisao_em_dia_livre_aparece_no_proximo_dia_de_estudo_no_cronograma(): void
    {
        $pai = Conhecimento::create(['titulo' => 'Área revisão dia livre']);
        $topico = Conhecimento::create([
            'parent_id' => $pai->id,
            'titulo' => 'Revisão movida do dia livre',
            'estado_dominio' => EstadoDominio::ESTUDADO,
            'proxima_revisao' => today(),
        ]);

        $dias = array_fill(0, 7, CronogramaService::MODO_NOVO_E_REVISAO);
        $dias[today()->dayOfWeek] = CronogramaService::MODO_DIA_LIVRE;
        app(CronogramaService::class)->salvarRotinaSemanal($dias);

        $amanha = today()->addDay()->toDateString();
        $resp = $this->get(route('cronograma.index'))->assertOk();
        $porDia = $resp->viewData('porDia');

        $this->assertTrue($porDia->has($amanha));
        $this->assertTrue(
            collect($porDia->get($amanha))->contains(fn ($entrada) => $entrada['obj']->id === $topico->id)
        );
    }
}
