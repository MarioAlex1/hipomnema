<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\EstadoDominio;
use App\Models\Conhecimento;
use App\Models\Flashcard;
use App\Models\Objetivo;
use App\Models\ObjetivoItem;
use App\Models\SessaoPratica;
use App\Services\CronogramaService;
use App\Services\DiagnosticoService;
use App\Services\MotorRevisaoService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class EvolucoesV13Test extends TestCase
{
    use DatabaseTransactions;

    public function test_data_da_prova_redistribui_apenas_topicos_novos(): void
    {
        $objetivo = Objetivo::where('ativo', true)->firstOrFail();
        $folha = Conhecimento::folhas()->where('estado_dominio', EstadoDominio::NAO_INICIADO)->firstOrFail();
        $item = $objetivo->itens()->where('conhecimento_id', $folha->id)->firstOrFail();
        $item->update(['data_planejada' => today()->subMonth()]);
        $this->patch(route('cronograma.objetivo.update'), ['data_prova' => '2027-01-20', 'dias_margem_revisao_final' => 10])->assertRedirect();
        $objetivo->refresh();
        $resultado = app(CronogramaService::class)->redistribuirNovos($objetivo);
        $this->assertGreaterThanOrEqual(1, $resultado['atualizados']);
        $this->assertGreaterThanOrEqual(today()->toDateString(), $item->fresh()->data_planejada->toDateString());
        $this->assertSame('2027-01-20', $objetivo->fresh()->data_prova->toDateString());
    }

    public function test_margem_final_dez_dias_bloqueia_conteudo_novo_ate_a_prova(): void
    {
        $objetivo = Objetivo::where('ativo', true)->firstOrFail();
        $folha = Conhecimento::folhas()->where('estado_dominio', EstadoDominio::NAO_INICIADO)->firstOrFail();
        $item = $objetivo->itens()->where('conhecimento_id', $folha->id)->firstOrFail();
        $item->update(['data_planejada' => today()]);
        $objetivo->update(['data_prova' => today()->addDays(10), 'dias_margem_revisao_final' => 10]);

        $resultado = app(CronogramaService::class)->redistribuirNovos($objetivo->fresh());

        $this->assertSame(0, $resultado['atualizados']);
        $this->assertNull($item->fresh()->data_planejada);
    }

    public function test_cronograma_exibe_conteudo_novo_e_revisao_no_mesmo_endpoint(): void
    {
        $objetivo = Objetivo::where('ativo', true)->firstOrFail();
        $novo = Conhecimento::folhas()->where('estado_dominio', EstadoDominio::NAO_INICIADO)->firstOrFail();
        $revisao = Conhecimento::folhas()->where('estado_dominio', '!=', EstadoDominio::NAO_INICIADO)->firstOrFail();
        $objetivo->itens()->where('conhecimento_id', $novo->id)->update(['data_planejada' => today()]);
        $revisao->update(['proxima_revisao' => today()]);
        $this->get(route('cronograma.index'))->assertOk()->assertSee('Conteúdo Novo')->assertSee('Revisão Espaçada');
    }

    public function test_evidencia_real_e_regra_minima_bloqueiam_promocao_prematura(): void
    {
        $pai = Conhecimento::create(['titulo' => 'Disciplina evidência', 'estado_dominio' => EstadoDominio::NAO_INICIADO]);
        $topico = Conhecimento::create(['parent_id' => $pai->id, 'titulo' => 'Tópico seed', 'estado_dominio' => EstadoDominio::ESTUDADO, 'origem_status' => 'SEED']);
        $this->assertNull($topico->ultima_interacao_real);
        $sessao = SessaoPratica::create(['conhecimento_id' => $topico->id, 'tipo' => 'QUESTOES', 'total_questoes' => 4, 'acertos' => 4, 'minutos_liquidos' => 20]);
        app(MotorRevisaoService::class)->processarSessao($sessao);
        $topico->refresh();
        $this->assertNotNull($topico->ultima_interacao_real);
        $this->assertSame('USUARIO', $topico->origem_status->value);
        $this->assertNotSame(EstadoDominio::CONSOLIDADO, $topico->estado_dominio);
    }

    public function test_fila_de_flashcards_respeita_teto_diario(): void
    {
        $topico = Conhecimento::folhas()->firstOrFail();
        for ($i = 0; $i < 20; $i++) {
            Flashcard::create(['conhecimento_id' => $topico->id, 'pergunta' => "Pergunta {$i}", 'resposta' => 'Resposta', 'proxima_revisao' => today()->subDay()]);
        }
        $fila = app(DiagnosticoService::class)->filaFlashcards(Objetivo::where('ativo', true)->first(), 'dia_livre');
        $this->assertCount(15, $fila);
    }
}
