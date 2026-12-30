<?php

declare(strict_types=1);

use App\Http\Controllers\ArenaPraticaController;
use App\Http\Controllers\CicloController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ErroController;
use App\Http\Controllers\PraticaController;
use App\Http\Controllers\ConhecimentoController;
use App\Http\Controllers\ConfiguracaoController;
use App\Http\Controllers\CronogramaController;
use App\Http\Controllers\FlashcardController;
use App\Http\Controllers\QuestaoController;
use App\Http\Controllers\EstudoController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::post('/dashboard/modo-carga', [DashboardController::class, 'alterarModoCarga'])->name('dashboard.modo-carga');
Route::post('/dashboard/adiar', [DashboardController::class, 'adiar'])->name('dashboard.adiar');
Route::post('/configuracoes/nome', [ConfiguracaoController::class, 'salvarNome'])->name('configuracoes.nome');
Route::get('/cronograma', [CronogramaController::class, 'index'])->name('cronograma.index');
Route::patch('/cronograma/objetivo', [CronogramaController::class, 'atualizarObjetivo'])->name('cronograma.objetivo.update');
Route::patch('/cronograma/rotina', [CronogramaController::class, 'atualizarRotina'])->name('cronograma.rotina.update');
Route::post('/cronograma/redistribuir', [CronogramaController::class, 'redistribuir'])->name('cronograma.redistribuir');

Route::get('/pratica', [ArenaPraticaController::class, 'index'])->name('pratica.index');
Route::post('/pratica/responder', [ArenaPraticaController::class, 'responder'])->name('pratica.responder');
Route::post('/pratica/sessao/checkpoint', [ArenaPraticaController::class, 'registrarCheckpoint'])->name('pratica.checkpoint');
Route::post('/praticas', [PraticaController::class, 'store'])->name('praticas.store');
Route::post('/revisoes/redistribuir', [DashboardController::class, 'redistribuirRevisoes'])->name('revisoes.redistribuir');
Route::post('/ciclo/{bloco}/registrar', [CicloController::class, 'registrar'])->name('ciclo.registrar');
Route::post('/ciclo/blocos', [CicloController::class, 'store'])->name('ciclo.store');
Route::patch('/ciclo/reordenar', [CicloController::class, 'reordenar'])->name('ciclo.reordenar');
Route::patch('/ciclo/{bloco}', [CicloController::class, 'update'])->name('ciclo.update');
Route::delete('/ciclo/{bloco}', [CicloController::class, 'destroy'])->name('ciclo.destroy');
Route::post('/ciclo/reiniciar-volta', [CicloController::class, 'reiniciarVolta'])->name('ciclo.reiniciar');
Route::post('/ciclo/sincronizar', [CicloController::class, 'sincronizar'])->name('ciclo.sincronizar');
Route::post('/ciclo/{bloco}/pular', [CicloController::class, 'pular'])->name('ciclo.pular');

Route::get('/erros', [ErroController::class, 'index'])->name('erros.index');
Route::post('/erros', [ErroController::class, 'store'])->name('erros.store');
Route::patch('/erros/{erro}/superar', [ErroController::class, 'superar'])->name('erros.superar');
Route::patch('/erros/{erro}/causa', [ErroController::class, 'atualizarCausa'])->name('erros.causa.update');
Route::patch('/erros/{erro}', [ErroController::class, 'update'])->name('erros.update');

Route::get('/conhecimentos', [ConhecimentoController::class, 'index'])->name('conhecimentos.index');
Route::get('/conhecimentos/{conhecimento}', [ConhecimentoController::class, 'show'])->name('conhecimentos.show');
Route::post('/conhecimentos', [ConhecimentoController::class, 'store'])->name('conhecimentos.store');
Route::patch('/conhecimentos/{conhecimento}/mover', [ConhecimentoController::class, 'mover'])->name('conhecimentos.mover');
Route::post('/conhecimentos/importar-pacote', [ConhecimentoController::class, 'importarPacote'])->name('conhecimentos.importar-pacote');

Route::get('/flashcards/revisar', [FlashcardController::class, 'revisar'])->name('flashcards.revisar');
Route::post('/flashcards', [FlashcardController::class, 'store'])->name('flashcards.store');
Route::post('/flashcards/{flashcard}/pular', [FlashcardController::class, 'pular'])->name('flashcards.pular');
Route::post('/flashcards/{flashcard}/voltar', [FlashcardController::class, 'voltar'])->name('flashcards.voltar');
Route::post('/flashcards/{flashcard}/responder', [FlashcardController::class, 'responder'])->name('flashcards.responder');

Route::get('/questoes', [QuestaoController::class, 'index'])->name('questoes.index');
Route::post('/questoes', [QuestaoController::class, 'store'])->name('questoes.store');
Route::put('/questoes/{questao}', [QuestaoController::class, 'update'])->name('questoes.update');
Route::post('/questoes/importar-json', [QuestaoController::class, 'importarJson'])->name('questoes.importar');
Route::post('/questoes/{questao}/responder', [QuestaoController::class, 'responder'])->name('questoes.responder');

Route::get('/estudar/{conhecimento}', [EstudoController::class, 'show'])->name('estudar.show');
Route::patch('/estudar/{conhecimento}/resumo', [EstudoController::class, 'salvarResumo'])->name('estudar.resumo');
Route::post('/estudar/{conhecimento}/links', [EstudoController::class, 'adicionarLink'])->name('estudar.links.store');
Route::delete('/estudar/{conhecimento}/links/{indice}', [EstudoController::class, 'removerLink'])->name('estudar.links.destroy');
