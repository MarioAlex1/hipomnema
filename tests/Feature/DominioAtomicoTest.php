<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CausaErro;
use App\Models\Flashcard;
use App\Models\Objetivo;
use App\Models\ObjetivoItem;
use App\Models\Questao;
use App\Models\RegistroErro;
use App\Models\SessaoPratica;
use Database\Seeders\BoaViagemCetredeSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DominioAtomicoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_estudar_agrupador_redireciona_para_folha_pendente(): void
    {
        $agrupador = \App\Models\Conhecimento::whereHas('children')->firstOrFail();
        $folha = $agrupador->nosFolhaDescendentes()->firstOrFail();

        $this->get(route('estudar.show', $agrupador))
            ->assertRedirect(route('estudar.show', $folha))
            ->assertSessionHas('info');
    }

    public function test_seeder_transfere_historico_do_agrupador_para_primeira_folha(): void
    {
        $agrupador = \App\Models\Conhecimento::where('titulo', 'Porcentagem, Juro Simples e Sistemas de Medidas / Monetário')->firstOrFail();
        $folha = $agrupador->filhos()->orderBy('id')->firstOrFail();
        $objetivo = Objetivo::where('ativo', true)->firstOrFail();

        $sessao = SessaoPratica::create(['conhecimento_id' => $agrupador->id, 'tipo' => 'TEORIA', 'data_pratica' => today()]);
        $questao = Questao::create(['conhecimento_id' => $agrupador->id, 'enunciado' => 'Histórico órfão', 'alternativas' => ['A' => '1', 'B' => '2'], 'gabarito' => 'A']);
        $card = Flashcard::create(['conhecimento_id' => $agrupador->id, 'pergunta' => 'P', 'resposta' => 'R', 'proxima_revisao' => today()]);
        $erro = RegistroErro::create(['conhecimento_id' => $agrupador->id, 'questao_id' => $questao->id, 'causa_raiz' => CausaErro::LACUNA_TEORICA->value, 'conceito_chave' => 'K']);
        ObjetivoItem::create(['objetivo_id' => $objetivo->id, 'conhecimento_id' => $agrupador->id, 'texto_edital' => 'Legado', 'peso' => 1]);

        app(BoaViagemCetredeSeeder::class)->run();

        $this->assertSame($folha->id, $sessao->fresh()->conhecimento_id);
        $this->assertSame($folha->id, $questao->fresh()->conhecimento_id);
        $this->assertSame($folha->id, $card->fresh()->conhecimento_id);
        $this->assertSame($folha->id, $erro->fresh()->conhecimento_id);
        $this->assertDatabaseMissing('objetivo_itens', ['objetivo_id' => $objetivo->id, 'conhecimento_id' => $agrupador->id]);
    }

    public function test_erro_aberto_da_mesma_questao_e_atualizado_sem_duplicar(): void
    {
        $folha = \App\Models\Conhecimento::folhas()->firstOrFail();
        $questao = Questao::create(['conhecimento_id' => $folha->id, 'enunciado' => 'Não duplicar', 'alternativas' => ['A' => '1', 'B' => '2'], 'gabarito' => 'A']);

        $payload = ['marcada' => 'B', 'causa_raiz' => CausaErro::LACUNA_TEORICA->value];
        $this->post(route('questoes.responder', $questao), $payload);
        $this->post(route('questoes.responder', $questao), $payload);

        $this->assertSame(1, RegistroErro::where('questao_id', $questao->id)->where('superado', false)->count());
        $this->assertSame('B', RegistroErro::where('questao_id', $questao->id)->firstOrFail()->alternativa_marcada);
        $this->assertSame(2, RegistroErro::where('questao_id', $questao->id)->firstOrFail()->vezes_erradas);
    }

    public function test_acerto_posterior_supera_erro_e_avanca_revisao(): void
    {
        $folha = \App\Models\Conhecimento::folhas()->firstOrFail();
        $folha->update(['intervalo_dias' => 1, 'proxima_revisao' => today()->addDay()]);
        $questao = Questao::create([
            'conhecimento_id' => $folha->id,
            'enunciado'       => 'Recuperar questão',
            'alternativas'    => ['A' => '1', 'B' => '2'],
            'gabarito'        => 'A',
        ]);

        $this->post(route('questoes.responder', $questao), ['marcada' => 'B']);
        $this->postJson(route('questoes.responder', $questao), ['marcada' => 'A'])
            ->assertOk()
            ->assertJsonPath('erro_anterior_superado', true)
            ->assertJsonPath('intervalo_dias', 3);

        $this->assertDatabaseHas('registro_erros', [
            'questao_id' => $questao->id,
            'superado'   => true,
        ]);
        $this->assertSame(3, $folha->fresh()->intervalo_dias);
    }
}
