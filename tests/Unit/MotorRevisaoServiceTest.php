<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\CausaErro;
use App\Enums\EstadoDominio;
use App\Models\Conhecimento;
use App\Models\Flashcard;
use App\Models\Objetivo;
use App\Models\ObjetivoItem;
use App\Models\RegistroErro;
use App\Models\SessaoPratica;
use App\Services\DiagnosticoService;
use App\Services\MotorRevisaoService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class MotorRevisaoServiceTest extends TestCase
{
    use DatabaseTransactions;

    private MotorRevisaoService $motor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->motor = app(MotorRevisaoService::class);
    }

    private function criarTopico(array $atributos = []): Conhecimento
    {
        $pai = Conhecimento::firstOrCreate(
            ['parent_id' => null, 'titulo' => 'Disciplina Teste Motor'],
            ['estado_dominio' => EstadoDominio::NAO_INICIADO]
        );

        return Conhecimento::create(array_merge([
            'parent_id'       => $pai->id,
            'titulo'          => 'Tópico Teste ' . uniqid(),
            'estado_dominio'  => EstadoDominio::REVISADO,
            'intervalo_dias'  => 3,
            'total_questoes'  => 0,
            'total_acertos'   => 0,
        ], $atributos));
    }

    public function test_rn01_nao_promove_para_consolidado_ou_dominado_sem_historico_acumulado_minimo(): void
    {
        // Apenas 5 questões no histórico (< 10), mesmo com intervalo >= 7 e 100% na sessão
        $topico = $this->criarTopico([
            'intervalo_dias' => 3,
            'total_questoes' => 1,
            'total_acertos'  => 1,
        ]);

        $sessao = SessaoPratica::create([
            'conhecimento_id'  => $topico->id,
            'tipo'             => 'REVISAO_ATIVA',
            'total_questoes'   => 4,
            'acertos'          => 4,
            'minutos_liquidos' => 30,
            'data_pratica'     => today(),
        ]);

        $this->motor->processarSessao($sessao);
        $topico->refresh();

        $this->assertSame(7, $topico->intervalo_dias);
        $this->assertSame(5, $topico->total_questoes);
        $this->assertSame(EstadoDominio::REVISADO, $topico->estado_dominio);

        // Atinge >= 10 questões mas taxa histórica < 75% (7/10 = 70%) -> não promove para CONSOLIDADO
        $topicoBaixaTaxa = $this->criarTopico([
            'intervalo_dias' => 3,
            'total_questoes' => 6,
            'total_acertos'  => 3,
        ]);

        $sessao2 = SessaoPratica::create([
            'conhecimento_id'  => $topicoBaixaTaxa->id,
            'tipo'             => 'REVISAO_ATIVA',
            'total_questoes'   => 4,
            'acertos'          => 4, // 100% na sessão, mas 7/10 = 70% histórico
            'minutos_liquidos' => 25,
            'data_pratica'     => today(),
        ]);

        $this->motor->processarSessao($sessao2);
        $topicoBaixaTaxa->refresh();

        $this->assertSame(7, $topicoBaixaTaxa->intervalo_dias);
        $this->assertSame(EstadoDominio::REVISADO, $topicoBaixaTaxa->estado_dominio);

        // Atinge >= 10 questões e >= 75% histórico -> promove para CONSOLIDADO
        $topicoConsolidado = $this->criarTopico([
            'intervalo_dias' => 3,
            'total_questoes' => 6,
            'total_acertos'  => 4,
        ]);

        $sessao3 = SessaoPratica::create([
            'conhecimento_id'  => $topicoConsolidado->id,
            'tipo'             => 'REVISAO_ATIVA',
            'total_questoes'   => 4,
            'acertos'          => 4, // 8/10 = 80% histórico
            'minutos_liquidos' => 25,
            'data_pratica'     => today(),
        ]);

        $this->motor->processarSessao($sessao3);
        $topicoConsolidado->refresh();

        $this->assertSame(EstadoDominio::CONSOLIDADO, $topicoConsolidado->estado_dominio);
    }

    public function test_rn01_dominado_exige_intervalo_30_historico_20_taxa_85_bateria_85_e_zero_erros(): void
    {
        // Tem 20 questões, 90% histórico, intervalo 15->30, mas bateria atual 75% (< 85%) -> fica CONSOLIDADO
        $topico = $this->criarTopico([
            'estado_dominio' => EstadoDominio::CONSOLIDADO,
            'intervalo_dias' => 15,
            'total_questoes' => 16,
            'total_acertos'  => 15,
        ]);

        $sessaoBateriaBaixa = SessaoPratica::create([
            'conhecimento_id'  => $topico->id,
            'tipo'             => 'REVISAO_ATIVA',
            'total_questoes'   => 4,
            'acertos'          => 3, // 75% na bateria atual; 18/20 = 90% histórico
            'minutos_liquidos' => 20,
            'data_pratica'     => today(),
        ]);

        $this->motor->processarSessao($sessaoBateriaBaixa);
        $topico->refresh();

        $this->assertSame(30, $topico->intervalo_dias);
        $this->assertSame(EstadoDominio::CONSOLIDADO, $topico->estado_dominio);

        // Com erro pendente não superado, também não promove para DOMINADO
        $topicoComErro = $this->criarTopico([
            'estado_dominio' => EstadoDominio::CONSOLIDADO,
            'intervalo_dias' => 15,
            'total_questoes' => 16,
            'total_acertos'  => 14,
        ]);

        RegistroErro::create([
            'conhecimento_id' => $topicoComErro->id,
            'conceito_chave'  => 'Conceito Teste Dominado',
            'causa_raiz'      => CausaErro::LACUNA_TEORICA,
            'superado'        => false,
        ]);

        $sessaoPerfeita = SessaoPratica::create([
            'conhecimento_id'  => $topicoComErro->id,
            'tipo'             => 'REVISAO_ATIVA',
            'total_questoes'   => 4,
            'acertos'          => 4, // 100% na bateria, 18/20 = 90% histórico
            'minutos_liquidos' => 20,
            'data_pratica'     => today(),
        ]);

        $this->motor->processarSessao($sessaoPerfeita);
        $this->assertSame(EstadoDominio::CONSOLIDADO, $topicoComErro->fresh()->estado_dominio);

        // Sem erros pendentes, 20+ questões, >= 85% histórico e >= 85% bateria -> DOMINADO
        $topicoComErro->erros()->update(['superado' => true]);
        $sessaoDominado = SessaoPratica::create([
            'conhecimento_id'  => $topicoComErro->id,
            'tipo'             => 'REVISAO_ATIVA',
            'total_questoes'   => 4,
            'acertos'          => 4,
            'minutos_liquidos' => 20,
            'data_pratica'     => today(),
        ]);

        $this->motor->processarSessao($sessaoDominado);
        $this->assertSame(EstadoDominio::DOMINADO, $topicoComErro->fresh()->estado_dominio);
    }

    public function test_rn02_revisao_sem_questoes_teoria_e_revisao_ativa(): void
    {
        // TEORIA sem questões: intervalo_dias = 1, proxima_revisao = hoje + 1, NAO_INICIADO -> ESTUDADO
        $topicoTeoria = $this->criarTopico([
            'estado_dominio' => EstadoDominio::NAO_INICIADO,
            'intervalo_dias' => 0,
        ]);

        $sessaoTeoria = SessaoPratica::create([
            'conhecimento_id'  => $topicoTeoria->id,
            'tipo'             => 'TEORIA',
            'total_questoes'   => 0,
            'acertos'          => 0,
            'minutos_liquidos' => 40,
            'data_pratica'     => today(),
        ]);

        $this->motor->processarSessao($sessaoTeoria);
        $topicoTeoria->refresh();

        $this->assertSame(1, $topicoTeoria->intervalo_dias);
        $this->assertSame(today()->addDay()->toDateString(), $topicoTeoria->proxima_revisao?->toDateString());
        $this->assertSame(EstadoDominio::ESTUDADO, $topicoTeoria->estado_dominio);

        // REVISAO_ATIVA sem questões: avança escada (1 -> 3) e promove ESTUDADO -> REVISADO
        $sessaoRevisao1 = SessaoPratica::create([
            'conhecimento_id'  => $topicoTeoria->id,
            'tipo'             => 'REVISAO_ATIVA',
            'total_questoes'   => 0,
            'acertos'          => 0,
            'minutos_liquidos' => 25,
            'data_pratica'     => today(),
        ]);

        $this->motor->processarSessao($sessaoRevisao1);
        $topicoTeoria->refresh();

        $this->assertSame(3, $topicoTeoria->intervalo_dias);
        $this->assertSame(today()->addDays(3)->toDateString(), $topicoTeoria->proxima_revisao?->toDateString());
        $this->assertSame(EstadoDominio::REVISADO, $topicoTeoria->estado_dominio);

        // Sem histórico mínimo de questões, teto da escada em REVISAO_ATIVA sem questões é 15 dias
        $topicoTeoria->update(['intervalo_dias' => 15]);
        $sessaoRevisaoTeto = SessaoPratica::create([
            'conhecimento_id'  => $topicoTeoria->id,
            'tipo'             => 'REVISAO_ATIVA',
            'total_questoes'   => 0,
            'acertos'          => 0,
            'minutos_liquidos' => 20,
            'data_pratica'     => today(),
        ]);

        $this->motor->processarSessao($sessaoRevisaoTeto);
        $topicoTeoria->refresh();

        $this->assertSame(15, $topicoTeoria->intervalo_dias);
        $this->assertSame(today()->addDays(15)->toDateString(), $topicoTeoria->proxima_revisao?->toDateString());
    }

    public function test_rn03_erro_em_flashcard_antecipa_revisao_sem_zerar_intervalo_e_regride_dominado(): void
    {
        $topico = $this->criarTopico([
            'estado_dominio'  => EstadoDominio::DOMINADO,
            'intervalo_dias'  => 30,
            'proxima_revisao' => today()->addDays(20),
            'total_questoes'  => 25,
            'total_acertos'   => 23,
        ]);

        Cache::forget(sprintf('flashcard_erros:%d:%s', $topico->id, today()->toDateString()));

        $card1 = Flashcard::create([
            'conhecimento_id' => $topico->id,
            'pergunta'        => 'Pergunta 1',
            'resposta'        => 'Resposta 1',
            'intervalo_dias'  => 15,
            'proxima_revisao' => today(),
        ]);

        $card2 = Flashcard::create([
            'conhecimento_id' => $topico->id,
            'pergunta'        => 'Pergunta 2',
            'resposta'        => 'Resposta 2',
            'intervalo_dias'  => 7,
            'proxima_revisao' => today(),
        ]);

        // 1º erro no dia: flashcard volta para D1/amanhã; tópico mantém intervalo 30, antecipa para amanhã e regride para CONSOLIDADO
        $this->motor->registrarErroFlashcard($card1);
        $card1->refresh();
        $topico->refresh();

        $this->assertSame(1, $card1->intervalo_dias);
        $this->assertSame(today()->addDay()->toDateString(), $card1->proxima_revisao?->toDateString());
        $this->assertSame(30, $topico->intervalo_dias);
        $this->assertSame(today()->addDay()->toDateString(), $topico->proxima_revisao?->toDateString());
        $this->assertSame(EstadoDominio::CONSOLIDADO, $topico->estado_dominio);

        // 2º erro no mesmo tópico no mesmo dia: regride para REVISADO mantendo intervalo_dias
        $this->motor->registrarErroFlashcard($card2);
        $topico->refresh();

        $this->assertSame(30, $topico->intervalo_dias);
        $this->assertSame(EstadoDominio::REVISADO, $topico->estado_dominio);
    }

    public function test_rn06_redistribuicao_nao_sobrescreve_proxima_revisao_e_ordena_deterministicamente(): void
    {
        $objetivo = Objetivo::create([
            'titulo'     => 'Objetivo Teste RN06',
            'data_prova' => today()->addDays(20),
            'ativo'      => false,
        ]);

        // Tópico A: sem erros, atraso 2d, intervalo 1 (atraso relativo = 2.0), peso 2
        $a = $this->criarTopico([
            'titulo'          => 'Tópico A',
            'estado_dominio'  => EstadoDominio::REVISADO,
            'intervalo_dias'  => 1,
            'proxima_revisao' => today()->subDays(2),
        ]);
        // Tópico B: 1 erro pendente, atraso 1d, intervalo 7 (atraso relativo = 0.14), peso 1
        $b = $this->criarTopico([
            'titulo'          => 'Tópico B',
            'estado_dominio'  => EstadoDominio::CONSOLIDADO,
            'intervalo_dias'  => 7,
            'proxima_revisao' => today()->subDay(),
        ]);
        RegistroErro::create([
            'conhecimento_id' => $b->id,
            'conceito_chave'  => 'Conceito Teste RN06',
            'causa_raiz'      => CausaErro::ATENCAO,
            'superado'        => false,
        ]);
        // Tópico C: sem erros, atraso 2d, intervalo 1 (atraso relativo = 2.0), peso 5 -> vem antes de A (peso maior)
        $c = $this->criarTopico([
            'titulo'          => 'Tópico C',
            'estado_dominio'  => EstadoDominio::REVISADO,
            'intervalo_dias'  => 1,
            'proxima_revisao' => today()->subDays(2),
        ]);
        // Tópico D: sem erros, atraso 2d, intervalo 1 (atraso relativo = 2.0), peso 2 -> empata com A, desempata por id ASC (A < D)
        $d = $this->criarTopico([
            'titulo'          => 'Tópico D',
            'estado_dominio'  => EstadoDominio::REVISADO,
            'intervalo_dias'  => 1,
            'proxima_revisao' => today()->subDays(2),
        ]);

        ObjetivoItem::create(['objetivo_id' => $objetivo->id, 'conhecimento_id' => $a->id, 'texto_edital' => 'A', 'peso' => 2, 'ordem' => 1]);
        ObjetivoItem::create(['objetivo_id' => $objetivo->id, 'conhecimento_id' => $b->id, 'texto_edital' => 'B', 'peso' => 1, 'ordem' => 2]);
        ObjetivoItem::create(['objetivo_id' => $objetivo->id, 'conhecimento_id' => $c->id, 'texto_edital' => 'C', 'peso' => 5, 'ordem' => 3]);
        ObjetivoItem::create(['objetivo_id' => $objetivo->id, 'conhecimento_id' => $d->id, 'texto_edital' => 'D', 'peso' => 2, 'ordem' => 4]);

        $colecao = Conhecimento::withCount([
            'erros as erros_pendentes_count' => fn ($q) => $q->where('superado', false),
        ])->whereIn('id', [$a->id, $b->id, $c->id, $d->id])->get();

        $ordenados = $this->motor->ordenarRevisoesAtrasadas($colecao, $objetivo);
        // O atraso absoluto é a prioridade principal; erros só desempata tópicos
        // com a mesma quantidade de dias em atraso.
        $this->assertSame([$c->id, $a->id, $d->id, $b->id], $ordenados->pluck('id')->all());

        // Redistribuir nunca deve sobrescrever proxima_revisao no banco
        $dataOriginalA = $a->proxima_revisao->toDateString();
        $dataOriginalB = $b->proxima_revisao->toDateString();

        $resultado = $this->motor->redistribuirRevisoesAcumuladas($objetivo, 3, 'dia_trabalho');
        $this->assertGreaterThan(0, $resultado['redistribuidas']);

        $this->assertSame($dataOriginalA, $a->fresh()->proxima_revisao?->toDateString());
        $this->assertSame($dataOriginalB, $b->fresh()->proxima_revisao?->toDateString());

        // DiagnosticoService retorna revisoesPendentes respeitando a ordenação determinística
        $diagnostico = app(DiagnosticoService::class);
        $pendentes = $diagnostico->revisoesPendentes($objetivo, 15);
        $this->assertNotEmpty($pendentes);
    }

    public function test_rn07_arvore_quatro_niveis_calcula_progresso_agregado_e_filtra_apenas_nos_folha(): void
    {
        $area = Conhecimento::create([
            'parent_id'      => null,
            'titulo'         => 'Área Direito',
            'estado_dominio' => EstadoDominio::REVISADO,
            'proxima_revisao'=> today(),
        ]);

        $disciplina = Conhecimento::create([
            'parent_id'      => $area->id,
            'titulo'         => 'Direito Constitucional',
            'estado_dominio' => EstadoDominio::REVISADO,
            'proxima_revisao'=> today(),
        ]);

        $topico = Conhecimento::create([
            'parent_id'      => $disciplina->id,
            'titulo'         => 'Direitos Fundamentais',
            'estado_dominio' => EstadoDominio::REVISADO,
            'proxima_revisao'=> today(),
        ]);

        $subtema1 = Conhecimento::create([
            'parent_id'       => $topico->id,
            'titulo'          => 'Remédios Constitucionais',
            'estado_dominio'  => EstadoDominio::DOMINADO,
            'intervalo_dias'  => 30,
            'proxima_revisao' => today(),
            'total_questoes'  => 20,
            'total_acertos'   => 18,
        ]);

        $subtema2 = Conhecimento::create([
            'parent_id'       => $topico->id,
            'titulo'          => 'Direitos Sociais',
            'estado_dominio'  => EstadoDominio::NAO_INICIADO,
            'intervalo_dias'  => 0,
            'total_questoes'  => 10,
            'total_acertos'   => 6,
        ]);

        $this->assertSame(4, $subtema1->nivelHierarquico());
        $this->assertTrue($subtema1->isFolha());
        $this->assertFalse($topico->isFolha());

        // Progresso agregado na Área (nível 1) a partir apenas dos 2 nós-folha de nível 4
        $agg = $area->progressoAgregado();
        $this->assertSame(2, $agg['total_folhas']);
        $this->assertSame(1, $agg['estudados']);
        $this->assertSame(1, $agg['consolidados_ou_dominados']);
        $this->assertSame(50.0, $agg['pct_estudados']);
        $this->assertSame(50.0, $agg['pct_dominados']);
        $this->assertSame(30, $agg['total_questoes']);
        $this->assertSame(24, $agg['total_acertos']);
        $this->assertSame(80.0, $agg['taxa_acerto']);

        // Apenas nós-folha entram na fila de revisão vencida
        $idsVencidos = Conhecimento::revisaoVencida()->pluck('id')->all();
        $this->assertContains($subtema1->id, $idsVencidos);
        $this->assertNotContains($area->id, $idsVencidos);
        $this->assertNotContains($disciplina->id, $idsVencidos);
        $this->assertNotContains($topico->id, $idsVencidos);
    }

    public function test_rf14_acerto_com_duvida_limita_intervalo_e_sinaliza_revisao(): void
    {
        $topico = $this->criarTopico([
            'estado_dominio'  => EstadoDominio::DOMINADO,
            'intervalo_dias'  => 30,
            'proxima_revisao' => today()->addDays(20),
        ]);

        $this->motor->registrarAcertoComDuvida($topico);
        $topico->refresh();

        $this->assertLessThanOrEqual(3, $topico->intervalo_dias);
        $this->assertSame(today()->addDays(3)->toDateString(), $topico->proxima_revisao?->toDateString());
        $this->assertSame(EstadoDominio::CONSOLIDADO, $topico->estado_dominio);
    }

    public function test_fast_track_validacao_promove_estudado_d1_para_revisado_d7(): void
    {
        // Fast-track: ESTUDADO + intervalo <= 1 + >= 5 questões + >= 80% acerto (sem dúvida) -> REVISADO D7
        $topico = $this->criarTopico([
            'estado_dominio' => EstadoDominio::ESTUDADO,
            'intervalo_dias' => 1,
        ]);

        $sessao = SessaoPratica::create([
            'conhecimento_id'  => $topico->id,
            'tipo'             => 'QUESTOES',
            'total_questoes'   => 5,
            'acertos'          => 4, // 80%
            'minutos_liquidos' => 20,
            'data_pratica'     => today(),
        ]);

        $this->motor->processarSessao($sessao, false);
        $topico->refresh();

        $this->assertSame(EstadoDominio::REVISADO, $topico->estado_dominio);
        $this->assertSame(7, $topico->intervalo_dias);
        $this->assertSame(today()->addDays(7)->toDateString(), $topico->proxima_revisao?->toDateString());

        // Com menos de 5 questões, NÃO aplica fast-track (vai para D3 normal)
        $topicoPoucas = $this->criarTopico([
            'estado_dominio' => EstadoDominio::ESTUDADO,
            'intervalo_dias' => 1,
        ]);

        $sessaoPoucas = SessaoPratica::create([
            'conhecimento_id'  => $topicoPoucas->id,
            'tipo'             => 'QUESTOES',
            'total_questoes'   => 4,
            'acertos'          => 4,
            'minutos_liquidos' => 15,
            'data_pratica'     => today(),
        ]);

        $this->motor->processarSessao($sessaoPoucas, false);
        $this->assertSame(3, $topicoPoucas->fresh()->intervalo_dias);

        // Marcando dúvida, NÃO aplica fast-track para D7
        $topicoDuvida = $this->criarTopico([
            'estado_dominio' => EstadoDominio::ESTUDADO,
            'intervalo_dias' => 1,
        ]);

        $sessaoDuvida = SessaoPratica::create([
            'conhecimento_id'  => $topicoDuvida->id,
            'tipo'             => 'QUESTOES',
            'total_questoes'   => 5,
            'acertos'          => 5,
            'minutos_liquidos' => 20,
            'data_pratica'     => today(),
        ]);

        $this->motor->processarSessao($sessaoDuvida, true);
        $this->assertSame(3, $topicoDuvida->fresh()->intervalo_dias);
    }
}
