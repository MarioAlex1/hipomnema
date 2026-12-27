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
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class EstudoFluxoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_todas_as_paginas_principais_carregam_com_sucesso(): void
    {
        $topico = Conhecimento::folhas()->firstOrFail();

        $this->get(route('dashboard'))->assertOk()->assertSee('Entrar na Sala do Bloco');
        $this->get(route('conhecimentos.index'))->assertOk()->assertSee('Importar Pacote (JSON)');
        $this->get(route('conhecimentos.show', $topico))->assertOk()->assertSee('Entrar na Sala de Estudo');
        $this->get(route('flashcards.revisar'))->assertOk();
        $this->get(route('questoes.index'))->assertOk();
        $this->get(route('erros.index'))->assertOk();
        $this->get(route('estudar.show', $topico))->assertOk()->assertSee('Roteiro, Links');
    }

    public function test_superar_erro_responde_com_json_para_atualizacao_sem_reload(): void
    {
        $topico = Conhecimento::folhas()->firstOrFail();
        $erro = RegistroErro::create([
            'conhecimento_id' => $topico->id,
            'causa_raiz'      => 'LACUNA_TEORICA',
            'conceito_chave'  => 'Revisar este conceito.',
            'superado'        => false,
        ]);

        $this->get(route('erros.index'))
            ->assertOk()
            ->assertSee('onsubmit="return superarErroAjax(event, this)"', false);

        $this->patchJson(route('erros.superar', $erro))
            ->assertOk()
            ->assertJsonPath('sucesso', true)
            ->assertJsonPath('superado', true);

        $this->assertTrue($erro->fresh()->superado);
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
        $response->assertSee('value="0"', false);
        $response->assertSee('name="tipo" value="REVISAO_ATIVA"', false)
            ->assertSee('Revisão ativa');
        $response->assertSee('Contagem 45 min');
    }

    public function test_sala_oferece_saida_sem_concluir_sessao(): void
    {
        $topico = Conhecimento::folhas()->firstOrFail();

        $this->get(route('estudar.show', $topico))
            ->assertOk()
            ->assertSee('data-lucide="video"', false)
            ->assertSee('Sair sem concluir')
            ->assertSee('id="btn-sair-sem-concluir"', false)
            ->assertSee('class="hidden flex-1 sm:flex-none px-2.5', false)
            ->assertSee('sairSemConcluirSessao()', false)
            ->assertSee('role="dialog" aria-modal="true"', false)
            ->assertSee('Continuar estudando')
            ->assertSee('O tempo desta sessão não será registrado.')
            ->assertSee('confirmarSaidaSemConcluir()', false)
            ->assertDontSee('window.confirm', false);
    }

    public function test_entrar_no_bloco_abre_diretamente_a_sala_do_subtema(): void
    {
        $objetivo = Objetivo::where('ativo', true)->firstOrFail();
        CicloBloco::where('objetivo_id', $objetivo->id)->delete();

        $tema = Conhecimento::create([
            'titulo'         => 'Tema Pai do Fluxo',
            'estado_dominio' => EstadoDominio::NAO_INICIADO,
        ]);
        $subtema = Conhecimento::create([
            'parent_id'      => $tema->id,
            'titulo'         => 'Subtema do Bloco Atual',
            'estado_dominio' => EstadoDominio::NAO_INICIADO,
        ]);
        $bloco = CicloBloco::create([
            'objetivo_id'        => $objetivo->id,
            'conhecimento_id'    => $subtema->id,
            'ordem'              => 1,
            'minutos_meta'       => 30,
            'minutos_feitos'     => 0,
            'concluido_na_volta' => false,
        ]);

        $salaUrl = route('estudar.show', [
            'conhecimento'   => $subtema->id,
            'ciclo_bloco_id' => $bloco->id,
            'minutos'        => 30,
            'modo'           => 'estudo',
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('href="' . e($salaUrl) . '"', false);

        $this->get($salaUrl)
            ->assertOk()
            ->assertSee('Subtema do Bloco Atual')
            ->assertSee('timer-display', false)
            ->assertSee('Roteiro, Links &amp; Resumo', false)
            ->assertSee('Flashcards (')
            ->assertSee('Questões (')
            ->assertSee('Importar JSON')
            ->assertSee('Ver visão geral do tema')
            ->assertDontSee('Concluir contexto e ir para o subtema');

        $this->assertSame(EstadoDominio::NAO_INICIADO, $subtema->fresh()->estado_dominio);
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
                    'causa_erro_padrao' => 'PEGADINHA_BANCA',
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
        $this->assertSame('PEGADINHA_BANCA', $topico->questoes()->first()->causa_erro_padrao->value);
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
        $erroFlashcard = RegistroErro::create([
            'conhecimento_id' => $topico->id,
            'flashcard_id'    => $card->id,
            'causa_raiz'      => 'LACUNA_TEORICA',
            'conceito_chave'  => 'Revisar a resposta deste flashcard.',
            'superado'        => false,
        ]);

        $this->postJson(route('flashcards.responder', $card), ['acertou' => 1])
            ->assertOk()
            ->assertJsonPath('acertou', true)
            ->assertJsonPath('intervalo_dias', 3);

        $this->assertTrue($erroFlashcard->fresh()->superado);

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
            // A é exibida visualmente como B e B como A nesta tentativa.
            'mapa_visual' => json_encode(['A' => 'B', 'B' => 'A']),
        ])
            ->assertOk()
            ->assertJsonPath('acertou', false)
            ->assertJsonPath('gabarito', 'B')
            ->assertJsonPath('gabarito_visual', 'A')
            ->assertJsonPath('marcada_visual', 'B')
            ->assertJsonPath('respondida_hoje', true)
            ->assertJsonPath('intervalo_dias', 1)
            ->assertJsonPath('erro.causa_label', 'Lacuna Teórica');

        // A sala reaberta no mesmo dia preserva contador e estado visual da questão.
        $this->get(route('estudar.show', $topico))
            ->assertOk()
            ->assertSee('Hoje: 1 respondidas · 0 acertos')
            ->assertSee('name="questoes_feitas" id="input-questoes-feitas-sessao" value="1"', false)
            ->assertSee('name="flashcards_feitos" value="1"', false)
            ->assertSee('Respondida hoje')
            ->assertSee('Resolvida 1x · Hoje')
            ->assertSee('js/estudo.js', false);

        $this->assertTrue(
            RegistroErro::where('questao_id', $questao->id)->where('superado', false)->exists()
        );
        $this->assertTrue($questao->fresh()->ultima_resposta_em?->isToday());
        $this->assertSame('A', $questao->fresh()->ultima_resposta_marcada);
        $this->assertFalse($questao->fresh()->ultima_resposta_acertou);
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
            ->assertSee('Ritmo da semana');

        $this->assertSame(EstadoDominio::NAO_INICIADO, $atrasado->fresh()->estado_dominio);
    }

    public function test_bloco_concluido_nao_exibe_badge_de_atraso_no_ciclo(): void
    {
        $objetivo = Objetivo::where('ativo', true)->firstOrFail();
        $pai = Conhecimento::whereNull('parent_id')->firstOrFail();
        CicloBloco::where('objetivo_id', $objetivo->id)->delete();

        $topico = Conhecimento::create([
            'parent_id'      => $pai->id,
            'titulo'         => 'Bloco Atrasado Concluído',
            'estado_dominio' => EstadoDominio::NAO_INICIADO,
        ]);
        ObjetivoItem::create([
            'objetivo_id'     => $objetivo->id,
            'conhecimento_id' => $topico->id,
            'texto_edital'    => $topico->titulo,
            'peso'            => 3,
            'ordem'           => 999,
            'data_planejada'  => today()->subDays(37),
        ]);
        CicloBloco::create([
            'objetivo_id'        => $objetivo->id,
            'conhecimento_id'    => $topico->id,
            'ordem'              => 1,
            'minutos_meta'       => 30,
            'minutos_feitos'     => 30,
            'concluido_na_volta' => true,
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Bloco Atrasado Concluído')
            ->assertSee('Feito')
            ->assertDontSee('Atrasado 37d');

        $this->assertSame(EstadoDominio::NAO_INICIADO, $topico->fresh()->estado_dominio);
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

    public function test_rn05_concluir_bloco_hoje_nao_empurra_demais_blocos_para_amanha(): void
    {
        $objetivo = Objetivo::where('ativo', true)->firstOrFail();
        $pai = Conhecimento::whereNull('parent_id')->firstOrFail();

        CicloBloco::where('objetivo_id', $objetivo->id)->delete();

        $t1 = Conhecimento::create(['parent_id' => $pai->id, 'titulo' => 'Bloco Hoje 1', 'estado_dominio' => EstadoDominio::NAO_INICIADO]);
        $t2 = Conhecimento::create(['parent_id' => $pai->id, 'titulo' => 'Bloco Hoje 2', 'estado_dominio' => EstadoDominio::NAO_INICIADO]);
        $t3 = Conhecimento::create(['parent_id' => $pai->id, 'titulo' => 'Bloco Hoje 3', 'estado_dominio' => EstadoDominio::NAO_INICIADO]);

        $hoje = today();
        $item1 = ObjetivoItem::create(['objetivo_id' => $objetivo->id, 'conhecimento_id' => $t1->id, 'texto_edital' => 'T1', 'peso' => 3, 'ordem' => 901, 'data_planejada' => $hoje]);
        $item2 = ObjetivoItem::create(['objetivo_id' => $objetivo->id, 'conhecimento_id' => $t2->id, 'texto_edital' => 'T2', 'peso' => 3, 'ordem' => 902, 'data_planejada' => $hoje]);
        $item3 = ObjetivoItem::create(['objetivo_id' => $objetivo->id, 'conhecimento_id' => $t3->id, 'texto_edital' => 'T3', 'peso' => 3, 'ordem' => 903, 'data_planejada' => $hoje]);

        $b1 = CicloBloco::create(['objetivo_id' => $objetivo->id, 'conhecimento_id' => $t1->id, 'ordem' => 1, 'minutos_meta' => 60, 'minutos_feitos' => 0, 'concluido_na_volta' => false]);
        $b2 = CicloBloco::create(['objetivo_id' => $objetivo->id, 'conhecimento_id' => $t2->id, 'ordem' => 2, 'minutos_meta' => 60, 'minutos_feitos' => 0, 'concluido_na_volta' => false]);
        $b3 = CicloBloco::create(['objetivo_id' => $objetivo->id, 'conhecimento_id' => $t3->id, 'ordem' => 3, 'minutos_meta' => 60, 'minutos_feitos' => 0, 'concluido_na_volta' => false]);

        $this->post(route('praticas.store'), [
            'conhecimento_id'  => $t1->id,
            'ciclo_bloco_id'   => $b1->id,
            'tipo'             => 'TEORIA',
            'total_questoes'   => 1,
            'acertos'          => 1,
            'minutos_liquidos' => 25,
        ])->assertRedirect();

        // Apenas t1 foi atualizado para D+1
        $this->assertSame(EstadoDominio::REVISADO, $t1->fresh()->estado_dominio);
        $this->assertSame($hoje->copy()->addDay()->toDateString(), $t1->fresh()->proxima_revisao?->toDateString());
        $this->assertSame(EstadoDominio::NAO_INICIADO, $t2->fresh()->estado_dominio);
        $this->assertSame(EstadoDominio::NAO_INICIADO, $t3->fresh()->estado_dominio);

        // b1 foi concluído, mas b2 e b3 permanecem pendentes hoje e com data_planejada = hoje
        $this->assertTrue($b1->fresh()->concluido_na_volta);
        $this->assertSame(25, $b1->fresh()->minutos_feitos);
        $this->assertFalse($b2->fresh()->concluido_na_volta);
        $this->assertFalse($b3->fresh()->concluido_na_volta);
        $this->assertSame($hoje->toDateString(), $item2->fresh()->data_planejada?->toDateString());
        $this->assertSame($hoje->toDateString(), $item3->fresh()->data_planejada?->toDateString());

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Bloco Atual · #2')
            ->assertSee('Bloco Hoje 2')
            ->assertSee('Bloco Hoje 3')
            ->assertSee('25m estudados');
    }

    public function test_bloco_exige_questao_ou_flashcard_para_concluir(): void
    {
        $objetivo = Objetivo::where('ativo', true)->firstOrFail();
        $pai = Conhecimento::whereNull('parent_id')->firstOrFail();

        CicloBloco::where('objetivo_id', $objetivo->id)->delete();

        $semCriterio = Conhecimento::create(['parent_id' => $pai->id, 'titulo' => 'Sessão sem critério', 'estado_dominio' => EstadoDominio::NAO_INICIADO]);
        $comFlashcard = Conhecimento::create(['parent_id' => $pai->id, 'titulo' => 'Sessão com card', 'estado_dominio' => EstadoDominio::NAO_INICIADO]);
        $comQuestao = Conhecimento::create(['parent_id' => $pai->id, 'titulo' => 'Sessão com questão respondida', 'estado_dominio' => EstadoDominio::NAO_INICIADO]);

        $blocoSemCriterio = CicloBloco::create(['objetivo_id' => $objetivo->id, 'conhecimento_id' => $semCriterio->id, 'ordem' => 1, 'minutos_meta' => 30, 'minutos_feitos' => 0, 'concluido_na_volta' => false]);
        $blocoComFlashcard = CicloBloco::create(['objetivo_id' => $objetivo->id, 'conhecimento_id' => $comFlashcard->id, 'ordem' => 2, 'minutos_meta' => 60, 'minutos_feitos' => 0, 'concluido_na_volta' => false]);
        $blocoComQuestao = CicloBloco::create(['objetivo_id' => $objetivo->id, 'conhecimento_id' => $comQuestao->id, 'ordem' => 3, 'minutos_meta' => 60, 'minutos_feitos' => 0, 'concluido_na_volta' => false]);

        $this->post(route('praticas.store'), [
            'conhecimento_id'  => $semCriterio->id,
            'ciclo_bloco_id'   => $blocoSemCriterio->id,
            'tipo'             => 'TEORIA',
            'total_questoes'   => 0,
            'acertos'          => 0,
            'minutos_liquidos' => 30,
        ])->assertRedirect();

        $this->assertFalse($blocoSemCriterio->fresh()->concluido_na_volta);

        $this->patch(route('ciclo.update', $blocoSemCriterio), [
            'conhecimento_id' => $semCriterio->id,
            'minutos_meta'    => 10,
            'ordem'           => 1,
        ])->assertRedirect();

        $this->assertFalse($blocoSemCriterio->fresh()->concluido_na_volta);

        $this->post(route('praticas.store'), [
            'conhecimento_id'   => $comFlashcard->id,
            'ciclo_bloco_id'    => $blocoComFlashcard->id,
            'tipo'              => 'TEORIA',
            'total_questoes'    => 0,
            'acertos'           => 0,
            'flashcards_feitos' => 1,
            'minutos_liquidos'  => 20,
        ])->assertRedirect();

        $this->assertTrue($blocoComFlashcard->fresh()->concluido_na_volta);
        $this->assertSame(20, $blocoComFlashcard->fresh()->minutos_feitos);

        $this->post(route('praticas.store'), [
            'conhecimento_id'  => $comQuestao->id,
            'ciclo_bloco_id'   => $blocoComQuestao->id,
            'tipo'             => 'TEORIA',
            'total_questoes'   => 0,
            'acertos'          => 0,
            'questoes_feitas'  => 1,
            'minutos_liquidos' => 20,
        ])->assertRedirect();

        $this->assertTrue($blocoComQuestao->fresh()->concluido_na_volta);
        $this->assertSame(0, $comQuestao->fresh()->total_questoes);
    }

    public function test_dashboard_conclui_bloco_com_subtemas_praticados_fora_do_ciclo(): void
    {
        $objetivo = Objetivo::where('ativo', true)->firstOrFail();
        CicloBloco::where('objetivo_id', $objetivo->id)->delete();

        $area = Conhecimento::create(['titulo' => 'Área ciclo externo']);
        $central = Conhecimento::create(['parent_id' => $area->id, 'titulo' => 'Tema central ciclo', 'estado_dominio' => EstadoDominio::NAO_INICIADO]);
        $subtemaUm = Conhecimento::create(['parent_id' => $central->id, 'titulo' => 'Subtema ciclo um', 'estado_dominio' => EstadoDominio::NAO_INICIADO]);
        $subtemaDois = Conhecimento::create(['parent_id' => $central->id, 'titulo' => 'Subtema ciclo dois', 'estado_dominio' => EstadoDominio::NAO_INICIADO]);
        $proximo = Conhecimento::create(['parent_id' => $area->id, 'titulo' => 'Próximo tópico ciclo', 'estado_dominio' => EstadoDominio::NAO_INICIADO]);

        $blocoCentral = CicloBloco::create(['objetivo_id' => $objetivo->id, 'conhecimento_id' => $central->id, 'ordem' => 1, 'minutos_meta' => 60, 'minutos_feitos' => 0, 'concluido_na_volta' => false]);
        $blocoProximo = CicloBloco::create(['objetivo_id' => $objetivo->id, 'conhecimento_id' => $proximo->id, 'ordem' => 2, 'minutos_meta' => 60, 'minutos_feitos' => 0, 'concluido_na_volta' => false]);

        $questaoUm = Questao::create(['conhecimento_id' => $subtemaUm->id, 'enunciado' => 'Questão fora do ciclo um', 'alternativas' => ['A' => 'Correta', 'B' => 'Errada'], 'gabarito' => 'A']);
        $questaoDois = Questao::create(['conhecimento_id' => $subtemaDois->id, 'enunciado' => 'Questão fora do ciclo dois', 'alternativas' => ['A' => 'Correta', 'B' => 'Errada'], 'gabarito' => 'A']);

        $this->post(route('questoes.responder', $questaoUm), ['marcada' => 'A'])->assertRedirect();
        $this->get(route('dashboard'))->assertOk();
        $this->assertFalse($blocoCentral->fresh()->concluido_na_volta);

        $this->post(route('questoes.responder', $questaoDois), ['marcada' => 'A'])->assertRedirect();
        $this->get(route('dashboard'))->assertOk();

        $this->assertTrue($blocoCentral->fresh()->concluido_na_volta);
        $this->assertSame($blocoProximo->id, app(\App\Services\CicloService::class)->blocoAtual($objetivo)?->id);

        $blocoCentral->update(['concluido_na_volta' => false]);
        $this->get(route('dashboard'))->assertOk();
        $this->assertTrue($blocoCentral->fresh()->concluido_na_volta);

        $this->post(route('ciclo.reiniciar'))->assertRedirect();
        $this->get(route('dashboard'))->assertOk();
        $this->assertFalse($blocoCentral->fresh()->concluido_na_volta);
    }

    public function test_arena_pratica_conclui_bloco_do_ciclo_automaticamente(): void
    {
        $objetivo = Objetivo::where('ativo', true)->firstOrFail();
        CicloBloco::where('objetivo_id', $objetivo->id)->delete();

        $area = Conhecimento::create(['titulo' => 'Área arena ciclo']);
        $topico = Conhecimento::create(['parent_id' => $area->id, 'titulo' => 'Tópico arena ciclo', 'estado_dominio' => EstadoDominio::NAO_INICIADO]);
        $bloco = CicloBloco::create(['objetivo_id' => $objetivo->id, 'conhecimento_id' => $topico->id, 'ordem' => 1, 'minutos_meta' => 30, 'minutos_feitos' => 0, 'concluido_na_volta' => false]);
        $questao = Questao::create(['conhecimento_id' => $topico->id, 'enunciado' => 'Questão arena bloco', 'alternativas' => ['A' => 'Correta', 'B' => 'Errada'], 'gabarito' => 'A']);

        $this->postJson(route('pratica.responder'), [
            'questao_id' => $questao->id,
            'marcada' => 'A',
            'confianca' => 'certeza',
        ])->assertOk();

        $this->assertTrue($bloco->fresh()->concluido_na_volta);
    }

    public function test_tempo_acima_da_meta_e_subtemas_preservam_minutos_e_redirecionamento(): void
    {
        $objetivo = Objetivo::where('ativo', true)->firstOrFail();
        $pai = Conhecimento::create(['titulo' => 'Tema com sequência', 'estado_dominio' => EstadoDominio::NAO_INICIADO]);
        $subtema1 = Conhecimento::create(['parent_id' => $pai->id, 'titulo' => 'Primeiro subtema', 'estado_dominio' => EstadoDominio::NAO_INICIADO]);
        $subtema2 = Conhecimento::create(['parent_id' => $pai->id, 'titulo' => 'Segundo subtema', 'estado_dominio' => EstadoDominio::NAO_INICIADO]);
        $bloco = CicloBloco::create(['objetivo_id' => $objetivo->id, 'conhecimento_id' => $pai->id, 'ordem' => 1, 'minutos_meta' => 30, 'minutos_feitos' => 0, 'concluido_na_volta' => false]);

        $this->post(route('praticas.store'), [
            'conhecimento_id'  => $subtema1->id,
            'ciclo_bloco_id'   => $bloco->id,
            'grupo_id'         => $pai->id,
            'subtema_indice'   => 0,
            'subtemas_total'   => 2,
            'tipo'             => 'TEORIA',
            'total_questoes'   => 1,
            'acertos'          => 1,
            'minutos_liquidos' => 700,
        ])->assertRedirect(route('estudar.show', [
            'conhecimento'    => $subtema2->id,
            'ciclo_bloco_id'  => $bloco->id,
            'minutos'         => 30,
            'modo'            => 'estudo',
            'grupo_id'        => $pai->id,
            'subtema_indice'  => 1,
            'subtemas_total'  => 2,
        ]));

        $this->assertSame(700, $bloco->fresh()->minutos_feitos);
        $this->assertFalse($bloco->fresh()->concluido_na_volta);

        $this->post(route('praticas.store'), [
            'conhecimento_id'   => $subtema2->id,
            'ciclo_bloco_id'    => $bloco->id,
            'grupo_id'          => $pai->id,
            'subtema_indice'    => 1,
            'subtemas_total'    => 2,
            'tipo'              => 'TEORIA',
            'total_questoes'    => 0,
            'acertos'           => 0,
            'flashcards_feitos' => 1,
            'minutos_liquidos'  => 25,
        ])->assertRedirect();

        $this->assertSame(725, $bloco->fresh()->minutos_feitos);
        $this->assertTrue($bloco->fresh()->concluido_na_volta);
    }

    public function test_arena_pratica_filtros_intercalado_e_calibracao_metacognitiva(): void
    {
        $pai = Conhecimento::whereNull('parent_id')->firstOrFail();
        $sub1 = Conhecimento::create(['parent_id' => $pai->id, 'titulo' => 'Subtema Arena 1', 'estado_dominio' => EstadoDominio::CONSOLIDADO, 'intervalo_dias' => 15]);
        $sub2 = Conhecimento::create(['parent_id' => $pai->id, 'titulo' => 'Subtema Arena 2', 'estado_dominio' => EstadoDominio::REVISADO, 'intervalo_dias' => 7]);

        $q1 = Questao::create([
            'conhecimento_id' => $sub1->id,
            'ano'             => 2025,
            'enunciado'       => 'Questão Arena 1',
            'alternativas'    => ['A' => 'Certo', 'B' => 'Errado'],
            'gabarito'        => 'A',
        ]);
        $q2 = Questao::create([
            'conhecimento_id' => $sub2->id,
            'ano'             => 2025,
            'enunciado'       => 'Questão Arena 2',
            'alternativas'    => ['A' => 'Errado', 'B' => 'Certo'],
            'gabarito'        => 'B',
        ]);

        $this->get(route('pratica.index', ['disciplina_id' => $pai->id, 'ano' => 2025, 'intercalado' => 1]))
            ->assertOk()
            ->assertSee('Arena de Prática')
            ->assertSee('Questão Arena 1')
            ->assertSee('Questão Arena 2');

        // Acerto marcando "Na dúvida / Chute" limita intervalo e sinaliza revisão
        $this->postJson(route('pratica.responder'), [
            'questao_id' => $q1->id,
            'marcada'    => 'A',
            'confianca'  => 'duvida',
        ])
            ->assertOk()
            ->assertJsonPath('acertou', true)
            ->assertJsonPath('revisao_sinalizada', true);

        $this->assertLessThanOrEqual(3, $sub1->fresh()->intervalo_dias);
        $this->assertSame(1, $q1->fresh()->vezes_acertadas);
        $this->assertTrue($q1->fresh()->ultima_resposta_em?->isToday());
        $this->assertSame('A', $q1->fresh()->ultima_resposta_marcada);
        $this->assertTrue($q1->fresh()->ultima_resposta_acertou);

        // Erro na Arena registra no Caderno de Erros e rebaixa para D1
        $this->postJson(route('pratica.responder'), [
            'questao_id' => $q2->id,
            'marcada'    => 'A',
            'confianca'  => 'certeza',
            'causa_raiz' => 'LACUNA_TEORICA',
        ])
            ->assertOk()
            ->assertJsonPath('acertou', false)
            ->assertJsonPath('intervalo_dias', 1);

        $this->assertTrue(RegistroErro::where('questao_id', $q2->id)->where('superado', false)->exists());
        $this->assertFalse($q2->fresh()->ultima_resposta_acertou);
    }

    public function test_importacao_json_sem_resumo_nao_sobrescreve_resumo_autoral_e_sala_exibe_guia_e_timer(): void
    {
        $pai = Conhecimento::whereNull('parent_id')->firstOrFail();
        $topico = Conhecimento::create([
            'parent_id'      => $pai->id,
            'titulo'         => 'Tópico Autoral',
            'resumo'         => 'Meu resumo escrito por mim.',
            'estado_dominio' => EstadoDominio::ESTUDADO,
        ]);

        $payloadSemResumo = json_encode([
            'flashcards' => [
                ['pergunta' => 'P1', 'resposta' => 'R1'],
            ],
        ], JSON_THROW_ON_ERROR);

        $this->post(route('conhecimentos.importar-pacote'), [
            'conhecimento_id'   => $topico->id,
            'substituir_resumo' => 1,
            'payload_json'      => $payloadSemResumo,
        ])->assertRedirect()->assertSessionHas('sucesso');

        $this->assertSame('Meu resumo escrito por mim.', $topico->fresh()->resumo);

        $this->get(route('estudar.show', $topico))
            ->assertOk()
            ->assertSee('Inserir Estrutura Guiada')
            ->assertSee('js/estudo.js', false)
            ->assertSee('Retomar');
    }

    public function test_modo_carga_diaria_dia_livre_vs_dia_trabalho_limita_fila_e_exibe_drenagem(): void
    {
        $pai = Conhecimento::whereNull('parent_id')->firstOrFail();

        for ($i = 1; $i <= 11; $i++) {
            Conhecimento::create([
                'parent_id'       => $pai->id,
                'titulo'          => "Subtema Backlog {$i}",
                'estado_dominio'  => EstadoDominio::ESTUDADO,
                'intervalo_dias'  => 1,
                'proxima_revisao' => today(),
            ]);
        }

        $totalRevisoesVencidas = Conhecimento::revisaoVencida()->count();

        // Modo dia_livre: teto de 8 revisões e indicador de drenagem
        $objetivo = Objetivo::where('ativo', true)->firstOrFail();
        Cache::forget("revisoes_redistribuidas_{$objetivo->id}_dia_livre_" . today()->toDateString());
        Cache::forget("revisoes_redistribuidas_{$objetivo->id}_dia_trabalho_" . today()->toDateString());

        $this->post(route('dashboard.modo-carga'), ['modo_carga' => 'dia_livre'])
            ->assertRedirect();

        $respLivre = $this->get(route('dashboard'));
        $respLivre->assertOk()
            ->assertSee('8/8')
            ->assertSee('redistribuídas')
            ->assertSee('no modo Manhã + Tarde');
        $this->assertCount(8, $respLivre->viewData('revisoesPendentes'));
        $this->assertSame(8, $respLivre->viewData('resumo')['revisoes_hoje']);
        $this->assertSame($totalRevisoesVencidas - 8, $respLivre->viewData('resumo')['revisoes_redistribuidas']);
        $this->assertSame(
            $respLivre->viewData('resumo')['revisoes_hoje'] + $respLivre->viewData('resumo')['novos_hoje'],
            $respLivre->viewData('resumo')['tarefas_hoje'],
        );
        $idsLivre = $respLivre->viewData('revisoesPendentes')->pluck('id')->all();

        // Modo dia_trabalho: as 3 primeiras da mesma ordenação determinística
        $this->post(route('dashboard.modo-carga'), ['modo_carga' => 'dia_trabalho'])
            ->assertRedirect();

        $respTrabalho = $this->get(route('dashboard'));
        $respTrabalho->assertOk()
            ->assertSee('3/3')
            ->assertSee('adiadas')
            ->assertSee('no modo Dia de Trabalho')
            ->assertSee('Modo Dia de Trabalho ativo');
        $this->assertCount(3, $respTrabalho->viewData('revisoesPendentes'));
        $this->assertSame(3, $respTrabalho->viewData('resumo')['revisoes_hoje']);
        $this->assertSame($totalRevisoesVencidas - 3, $respTrabalho->viewData('resumo')['revisoes_redistribuidas']);
        $this->assertSame(
            $respTrabalho->viewData('resumo')['revisoes_hoje'] + $respTrabalho->viewData('resumo')['novos_hoje'],
            $respTrabalho->viewData('resumo')['tarefas_hoje'],
        );
        $this->assertSame(array_slice($idsLivre, 0, 3), $respTrabalho->viewData('revisoesPendentes')->pluck('id')->all());
    }
}
