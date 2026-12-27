<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Enums\CausaErro;
use App\Models\Banca;
use App\Models\Conhecimento;
use App\Models\Flashcard;
use App\Models\Objetivo;
use App\Models\RegistroErro;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // O layout precisa apenas de indicadores de navegação. Não execute o
        // diagnóstico completo aqui: ele recalcula a agenda e pode redistribuir
        // revisões durante o carregamento de qualquer página.
        View::composer('layouts.app', function ($view): void {
            $objetivo = Objetivo::with('banca')->where('ativo', true)->first();
            $resumo = [
                'tarefas_hoje' => Conhecimento::revisaoVencida()->count(),
                'flashcards_hoje' => Flashcard::whereDate('proxima_revisao', '<=', today())->count(),
                'erros_pendentes' => RegistroErro::where('superado', false)->count(),
            ];

            $view->with(compact('objetivo', 'resumo'));
        });

        View::composer(['flashcards.*', 'questoes.*', 'conhecimentos.*', 'estudar.*', 'erros.*'], function ($view): void {
            $objetivo = Objetivo::with('banca')->where('ativo', true)->first();

            $view->with([
                'objetivo'   => $objetivo,
                'topicos'    => Conhecimento::with('pai')->whereNotNull('parent_id')->orderBy('titulo')->get(),
                'bancas'     => Banca::orderBy('nome')->get(),
                'causasErro' => CausaErro::cases(),
            ]);
        });
    }
}
