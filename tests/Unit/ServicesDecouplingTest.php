<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\CausaErro;
use App\Enums\EstadoDominio;
use App\Models\Conhecimento;
use App\Models\Objetivo;
use App\Models\Questao;
use App\Services\ArenaPraticaService;
use App\Services\DashboardService;
use App\Services\MotorRevisaoService;
use App\Services\PacoteConhecimentoService;
use App\Services\QuestaoService;
use App\Services\ResolverQuestaoService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class ServicesDecouplingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_resolver_questao_registra_erro_e_rebaixa_para_d1(): void
    {
        [$conhecimento, $questao] = $this->criarQuestao();

        $resultado = app(ResolverQuestaoService::class)->executar(
            $questao,
            ['marcada' => 'B', 'causa_raiz' => CausaErro::PEGADINHA_BANCA->value],
            app(MotorRevisaoService::class),
        );

        $this->assertFalse($resultado['acertou']);
        $this->assertNotNull($resultado['erroCriado']);
        $this->assertSame(1, $resultado['questao']->vezes_resolvidas);
        $this->assertSame(1, $resultado['conhecimento']->intervalo_dias);
        $this->assertSame(EstadoDominio::ESTUDADO, $resultado['conhecimento']->estado_dominio);
        $this->assertDatabaseHas('registro_erros', [
            'questao_id' => $questao->id,
            'superado' => false,
            'causa_raiz' => CausaErro::PEGADINHA_BANCA->value,
        ]);
    }

    public function test_questao_service_importa_apenas_itens_validos(): void
    {
        $conhecimento = $this->criarConhecimento();
        $resultado = app(QuestaoService::class)->importar([
            ['enunciado' => 'Questão válida', 'alternativas' => ['A' => 'Sim', 'B' => 'Não'], 'gabarito' => 'a'],
            ['enunciado' => 'Questão inválida', 'alternativas' => ['A' => 'Somente uma'], 'gabarito' => 'A'],
        ], $conhecimento->id);

        $this->assertSame(1, $resultado['importadas']);
        $this->assertSame(1, $resultado['rejeitadas']);
        $this->assertDatabaseHas('questoes', ['conhecimento_id' => $conhecimento->id, 'gabarito' => 'A']);
        $this->assertSame(1, Questao::where('conhecimento_id', $conhecimento->id)->count());
    }

    public function test_pacote_service_importa_resumo_links_flashcards_e_questoes(): void
    {
        $conhecimento = $this->criarConhecimento();
        $resultado = app(PacoteConhecimentoService::class)->importar($conhecimento, [
            'resumo' => 'Resumo importado',
            'links' => [['titulo' => 'Documentação', 'url' => 'https://example.com/docs', 'etapa' => 'CONCEITO']],
            'flashcards' => [['pergunta' => 'O que é?', 'resposta' => 'Um conceito']],
            'questoes' => [['enunciado' => 'Questão do pacote', 'alternativas' => ['A' => 'Certo', 'B' => 'Errado'], 'gabarito' => 'A']],
        ], null, false);

        $this->assertTrue($resultado['contagem']['resumo']);
        $this->assertSame(1, $resultado['contagem']['links']);
        $this->assertSame(1, $resultado['contagem']['flashcards']);
        $this->assertSame(1, $resultado['contagem']['questoes']);
        $this->assertSame('Resumo importado', $conhecimento->fresh()->resumo);
        $this->assertDatabaseHas('flashcards', ['conhecimento_id' => $conhecimento->id, 'pergunta' => 'O que é?']);
        $this->assertDatabaseHas('questoes', ['conhecimento_id' => $conhecimento->id, 'enunciado' => 'Questão do pacote']);
    }

    public function test_arena_service_filtra_questoes_por_status_e_disciplina(): void
    {
        $pai = $this->criarConhecimento('Área de teste');
        $folha = $this->criarConhecimento('Folha de teste', $pai->id);
        Questao::create([
            'conhecimento_id' => $folha->id,
            'enunciado' => 'Questão inédita da arena',
            'alternativas' => ['A' => 'Sim', 'B' => 'Não'],
            'gabarito' => 'A',
            'vezes_resolvidas' => 0,
        ]);

        $questoes = app(ArenaPraticaService::class)->questoes([
            'bancaId' => null, 'ano' => null, 'disciplinaId' => $pai->id,
            'status' => 'ineditas', 'semelhantes' => false, 'dificuldadeMinima' => null,
        ]);

        $this->assertTrue($questoes->contains('enunciado', 'Questão inédita da arena'));
        $this->assertNotNull($questoes->first()->getAttribute('alternativas_exibicao'));
    }

    public function test_dashboard_service_entrega_contrato_completo_de_dados(): void
    {
        $objetivo = Objetivo::where('ativo', true)->first();
        $dados = app(DashboardService::class)->dados('dia_trabalho');

        $this->assertSame($objetivo?->id, $dados['objetivo']?->id);
        $this->assertArrayHasKey('resumo', $dados);
        $this->assertArrayHasKey('semanaDias', $dados);
        $this->assertArrayHasKey('revisoesPendentes', $dados);
        $this->assertArrayHasKey('filaFlashcards', $dados);
        $this->assertArrayHasKey('saudeTopicos', $dados);
        $this->assertCount(7, $dados['semanaDias']);
    }

    private function criarConhecimento(string $titulo = 'Conhecimento de teste', ?int $parentId = null): Conhecimento
    {
        return Conhecimento::create([
            'parent_id' => $parentId,
            'titulo' => $titulo . ' ' . Str::lower(Str::random(8)),
            'estado_dominio' => EstadoDominio::ESTUDADO,
            'intervalo_dias' => 3,
            'proxima_revisao' => today()->addDays(3),
        ]);
    }

    /** @return array{0: Conhecimento, 1: Questao} */
    private function criarQuestao(): array
    {
        $conhecimento = $this->criarConhecimento();
        $questao = Questao::create([
            'conhecimento_id' => $conhecimento->id,
            'enunciado' => 'Questão de teste do resolvedor',
            'alternativas' => ['A' => 'Certo', 'B' => 'Errado'],
            'gabarito' => 'A',
            'dificuldade' => 'MEDIO',
        ]);

        return [$conhecimento, $questao];
    }
}
