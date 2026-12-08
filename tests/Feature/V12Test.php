<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CausaErro;
use App\Enums\EstadoDominio;
use App\Models\Conhecimento;
use App\Models\Flashcard;
use App\Models\Questao;
use App\Models\RegistroErro;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class V12Test extends TestCase
{
    use DatabaseTransactions;

    public function test_alternativas_sao_embaralhadas_sem_perder_a_chave_original(): void
    {
        $questao = Questao::create([
            'conhecimento_id' => Conhecimento::folhas()->firstOrFail()->id,
            'enunciado' => 'Embaralhar',
            'alternativas' => ['A' => 'Alpha', 'B' => 'Beta', 'C' => 'Gamma'],
            'gabarito' => 'B',
        ]);
        $exibicao = $questao->alternativasEmbaralhadas();
        $this->assertCount(3, $exibicao);
        $this->assertSame(['A', 'B', 'C'], collect($exibicao)->pluck('chave')->sort()->values()->all());
        $this->assertSame('B', $questao->fresh()->gabarito);
    }

    public function test_erro_de_flashcard_cria_registro_vinculado_sem_duplicar(): void
    {
        $card = Flashcard::create([
            'conhecimento_id' => Conhecimento::folhas()->firstOrFail()->id,
            'pergunta' => 'Pergunta difícil', 'resposta' => 'Resposta', 'proxima_revisao' => today(),
        ]);
        $this->postJson(route('flashcards.responder', $card), ['acertou' => 0])->assertOk();
        $this->postJson(route('flashcards.responder', $card), ['acertou' => 0])->assertOk();
        $this->assertSame(1, RegistroErro::where('flashcard_id', $card->id)->where('superado', false)->count());
        $this->assertSame(CausaErro::LACUNA_TEORICA, $card->conhecimento->erros()->first()->causa_raiz);
    }

    public function test_filtro_de_questoes_semelhantes_por_causa(): void
    {
        $folha = Conhecimento::folhas()->firstOrFail();
        Questao::create(['conhecimento_id' => $folha->id, 'enunciado' => 'Questão Fácil', 'alternativas' => ['A' => 'x', 'B' => 'y'], 'gabarito' => 'A', 'dificuldade' => 'FACIL']);
        Questao::create(['conhecimento_id' => $folha->id, 'enunciado' => 'Questão Difícil', 'alternativas' => ['A' => 'x', 'B' => 'y'], 'gabarito' => 'A', 'dificuldade' => 'DIFICIL']);
        $this->get(route('pratica.index', ['disciplina_id' => $folha->id, 'semelhantes' => 1, 'dificuldade_minima' => 'MEDIO']))
            ->assertOk()->assertSee('Questão Difícil')->assertDontSee('Questão Fácil');
    }

    public function test_cronograma_carrega_com_filtro(): void
    {
        $this->get(route('cronograma.index'))->assertOk()->assertSee('Cronograma');
    }
}
