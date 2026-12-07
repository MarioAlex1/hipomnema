<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\EstadoDominio;
use App\Models\CicloBloco;
use App\Models\Conhecimento;
use App\Models\Flashcard;
use App\Models\Objetivo;
use App\Models\ObjetivoItem;
use App\Models\Questao;
use App\Models\RegistroErro;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class EstudoFluxoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_todas_as_paginas_principais_carregam_com_sucesso(): void
    {
        $topico = Conhecimento::whereNotNull('parent_id')->firstOrFail();

        $this->get(route('dashboard'))->assertOk()->assertSee('Entrar na Sala do Bloco');
        $this->get(route('conhecimentos.index'))->assertOk()->assertSee('Importar Pacote (JSON)');
        $this->get(route('conhecimentos.show', $topico))->assertOk()->assertSee('Entrar na Sala de Estudo');
        $this->get(route('flashcards.revisar'))->assertOk();
        $this->get(route('questoes.index'))->assertOk();
        $this->get(route('erros.index'))->assertOk();
        $this->get(route('estudar.show', $topico))->assertOk()->assertSee('Roteiro, Links');
    }

    public function test_sala_de_estudos_preenche_bloco_minutos_e_modo_da_url(): void
    {
        $objetivo = Objetivo::where('ativo', true)->firstOrFail();
        $bloco = CicloBloco::where('objetivo_id', $objetivo->id)->orderBy('ordem')->firstOrFail();

        $url = route('estudar.show', [
            'conhecimento'   => $bloco->conhecimento_id,
            'ciclo_bloco_id' => $bloco->id,
            'minutos'        => 45,
            'modo'           => 'revisao',
        ]);

        $response = $this->get($url);

        $response->assertOk();
        $response->assertSee('name="ciclo_bloco_id" value="' . $bloco->id . '"', false);
        $response->assertSee('value="45"', false);
        $response->assertSee('<option value="REVISAO_ATIVA" selected>Revisão Ativa</option>', false);
        $response->assertSee('Contagem 45 min');
    }

    public function test_adicionar_e_remover_links_de_estudo_via_json_e_redirect(): void
    {
        $topico = Conhecimento::whereNotNull('parent_id')->firstOrFail();
        $topico->update(['links_estudo' => null]);

        $respAdd = $this->postJson(route('estudar.links.store', $topico), [
            'titulo' => 'Documentação PostgreSQL',
            'url'    => 'https://www.postgresql.org/docs/',
        ]);

        $respAdd->assertOk()
            ->assertJsonPath('sucesso', true)
            ->assertJsonCount(1, 'links');

        $this->assertSame('Documentação PostgreSQL', $topico->fresh()->links_estudo[0]['titulo']);

        $respDel = $this->deleteJson(route('estudar.links.destroy', [$topico, 0]));

        $respDel->assertOk()
            ->assertJsonPath('sucesso', true)
            ->assertJsonCount(0, 'links');
    }

    public function test_importador_unico_de_pacote_popula_resumo_links_flashcards_e_questoes(): void
    {
        $topico = Conhecimento::create([
            'parent_id'      => Conhecimento::whereNull('parent_id')->firstOrFail()->id,
            'titulo'         => 'Tópico Teste Importação',
            'estado_dominio' => EstadoDominio::NAO_INICIADO,
        ]);

        $payload = json_encode([
            'resumo' => 'Resumo objetivo sobre índices B-Tree.',
            'links'  => [
                ['titulo' => 'Aula B-Tree', 'url' => 'https://example.com/btree'],
            ],
            'flashcards' => [
                ['pergunta' => 'Qual o índice padrão do PostgreSQL?', 'resposta' => 'B-Tree'],
                ['pergunta' => 'Quando usar GIN?', 'resposta' => 'Para arrays, JSONB e full-text search'],
            ],
            'questoes' => [
                [
                    'enunciado'    => 'No PostgreSQL, o tipo padrão de índice criado por CREATE INDEX é:',
                    'alternativas' => ['A' => 'Hash', 'B' => 'B-Tree', 'C' => 'GIN', 'D' => 'GiST'],
                    'gabarito'     => 'B',
                    'comentario'   => 'O índice padrão no PostgreSQL é o B-Tree.',
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $response = $this->post(route('conhecimentos.importar-pacote'), [
            'conhecimento_id' => $topico->id,
            'payload_json'    => $payload,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('sucesso');

        $topico->refresh();
        $this->assertSame('Resumo objetivo sobre índices B-Tree.', $topico->resumo);
        $this->assertCount(1, $topico->links_estudo);
        $this->assertSame(2, $topico->flashcards()->count());
        $this->assertSame(1, $topico->questoes()->count());
    }

    public function test_responder_flashcard_e_questao_via_json_na_sala(): void
    {
        $topico = Conhecimento::create([
            'parent_id'      => Conhecimento::whereNull('parent_id')->firstOrFail()->id,
            'titulo'         => 'Tópico Teste Prática Sala',
            'estado_dominio' => EstadoDominio::CONSOLIDADO,
            'intervalo_dias' => 7,
        ]);

        $card = Flashcard::create([
            'conhecimento_id' => $topico->id,
            'pergunta'        => 'O que é ACID?',
            'resposta'        => 'Atomicidade, Consistência, Isolamento e Durabilidade',
            'intervalo_dias'  => 1,
            'proxima_revisao' => today(),
        ]);

        $this->postJson(route('flashcards.responder', $card), ['acertou' => 1])
            ->assertOk()
            ->assertJsonPath('acertou', true)
            ->assertJsonPath('intervalo_dias', 3);

        $questao = Questao::create([
            'conhecimento_id' => $topico->id,
            'enunciado'       => 'A letra I de ACID significa:',
            'alternativas'    => ['A' => 'Integridade', 'B' => 'Isolamento'],
            'gabarito'        => 'B',
            'comentario'      => 'I refere-se a Isolamento entre transações concorrentes.',
        ]);

        $this->postJson(route('questoes.responder', $questao), [
            'marcada'    => 'A',
            'causa_raiz' => 'LACUNA_TEORICA',
        ])
            ->assertOk()
            ->assertJsonPath('acertou', false)
            ->assertJsonPath('gabarito', 'B')
            ->assertJsonPath('intervalo_dias', 1)
            ->assertJsonPath('erro.causa_label', 'Lacuna Teórica');

        $this->assertTrue(
            RegistroErro::where('questao_id', $questao->id)->where('superado', false)->exists()
        );
    }

    public function test_ciclo_store_e_reiniciar_volta_funcionam(): void
    {
        $topico = Conhecimento::whereNotNull('parent_id')->firstOrFail();

        $this->post(route('ciclo.store'), [
            'conhecimento_id' => $topico->id,
            'minutos_meta'    => 50,
        ])->assertRedirect()->assertSessionHas('sucesso');

        $this->post(route('ciclo.reiniciar'))
            ->assertRedirect()
            ->assertSessionHas('sucesso');
    }

    public function test_ciclo_ajax_store_update_reordenar_e_destroy_funcionam(): void
    {
        $objetivo = Objetivo::where('ativo', true)->firstOrFail();
        $topico = Conhecimento::whereNotNull('parent_id')->firstOrFail();

        $respStore = $this->postJson(route('ciclo.store'), [
            'conhecimento_id' => $topico->id,
            'minutos_meta'    => 75,
        ]);

        $respStore->assertOk()->assertJsonPath('sucesso', true);
        $blocos = $respStore->json('blocos');
        $novoBloco = collect($blocos)->last();

        $this->patchJson(route('ciclo.update', $novoBloco['id']), [
            'conhecimento_id' => $topico->id,
            'minutos_meta'    => 90,
            'ordem'           => $novoBloco['ordem'],
        ])->assertOk()->assertJsonPath('sucesso', true);

        $idsInvertidos = collect($blocos)->pluck('id')->reverse()->values()->all();
        $respReordenar = $this->patchJson(route('ciclo.reordenar'), [
            'ordem' => $idsInvertidos,
        ]);
        $respReordenar->assertOk()->assertJsonPath('sucesso', true);
        $this->assertSame($idsInvertidos[0], $respReordenar->json('blocos.0.id'));

        $this->deleteJson(route('ciclo.destroy', $novoBloco['id']))
            ->assertOk()
            ->assertJsonPath('sucesso', true);

        $this->postJson(route('ciclo.reiniciar'))
            ->assertOk()
            ->assertJsonPath('sucesso', true);

        $this->assertGreaterThanOrEqual(1, CicloBloco::where('objetivo_id', $objetivo->id)->count());
    }

    public function test_sincronizar_ciclo_gera_quatro_blocos_cronologicos_intercalados(): void
    {
        $objetivo = Objetivo::where('ativo', true)->firstOrFail();

        $resp = $this->postJson(route('ciclo.sincronizar'));
        $resp->assertOk()->assertJsonPath('sucesso', true);

        $blocos = $resp->json('blocos');
        $this->assertCount(4, $blocos);
        $this->assertSame(4, CicloBloco::where('objetivo_id', $objetivo->id)->count());

        // Garante que não há duas disciplinas iguais consecutivas quando há alternativas
        for ($i = 1; $i < count($blocos); $i++) {
            $this->assertNotSame($blocos[$i - 1]['area'], $blocos[$i]['area']);
        }
    }

    public function test_ritmo_da_semana_e_badges_de_prazo_nao_marcam_topico_como_estudado(): void
    {
        $objetivo = Objetivo::where('ativo', true)->firstOrFail();
        $pai = Conhecimento::whereNull('parent_id')->firstOrFail();

        $atrasado = Conhecimento::create([
            'parent_id'      => $pai->id,
            'titulo'         => 'Tópico Atrasado Sem Sessão',
            'estado_dominio' => EstadoDominio::NAO_INICIADO,
        ]);

        $itemAtrasado = ObjetivoItem::create([
            'objetivo_id'     => $objetivo->id,
            'conhecimento_id' => $atrasado->id,
            'texto_edital'    => $atrasado->titulo,
            'peso'            => 3,
            'ordem'           => 999,
            'data_planejada'  => today()->subDays(2),
        ]);

        $badge = $itemAtrasado->prazoBadge();
        $this->assertNotNull($badge);
        $this->assertStringContainsString('Atrasado 2d', $badge['texto']);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ritmo da semana')
            ->assertSee('Atrasado 2d');

        $this->assertSame(EstadoDominio::NAO_INICIADO, $atrasado->fresh()->estado_dominio);
    }

    public function test_redistribuir_revisoes_acumuladas_equilibra_carga_diaria_antes_da_prova(): void
    {
        Conhecimento::whereNotNull('parent_id')
            ->where('estado_dominio', '!=', EstadoDominio::NAO_INICIADO)
            ->limit(10)
            ->update(['proxima_revisao' => today()]);

        $totalAntes = Conhecimento::revisaoVencida()->count();
        $this->assertGreaterThanOrEqual(10, $totalAntes);

        $this->post(route('revisoes.redistribuir'))
            ->assertRedirect()
            ->assertSessionHas('sucesso');

        $hojeDepois = Conhecimento::revisaoVencida()->count();
        $this->assertSame($totalAntes, $hojeDepois);

        $objetivo = Objetivo::where('ativo', true)->first();
        $planoHoje = app(\App\Services\MotorRevisaoService::class)->planoHojeRedistribuido($objetivo);
        $this->assertIsArray($planoHoje);
        $this->assertGreaterThanOrEqual(1, count($planoHoje));
        $this->assertLessThan($totalAntes, count($planoHoje));
    }
}
