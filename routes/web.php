<?php

declare(strict_types=1);

use App\Http\Controllers\CicloController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ErroController;
use App\Http\Controllers\PraticaController;
use App\Http\Controllers\ConhecimentoController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::post('/praticas', [PraticaController::class, 'store'])->name('praticas.store');
Route::post('/ciclo/{bloco}/registrar', [CicloController::class, 'registrar'])->name('ciclo.registrar');

Route::get('/erros', [ErroController::class, 'index'])->name('erros.index');
Route::post('/erros', [ErroController::class, 'store'])->name('erros.store');
Route::patch('/erros/{erro}/superar', [ErroController::class, 'superar'])->name('erros.superar');

Route::get('/conhecimentos', [ConhecimentoController::class, 'index'])->name('conhecimentos.index');
Route::get('/conhecimentos/{conhecimento}', [ConhecimentoController::class, 'show'])->name('conhecimentos.show');
Route::post('/conhecimentos', [ConhecimentoController::class, 'store'])->name('conhecimentos.store');
