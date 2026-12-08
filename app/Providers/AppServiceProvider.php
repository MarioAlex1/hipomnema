<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Enums\CausaErro;
use App\Models\Banca;
use App\Models\Conhecimento;
use App\Models\Objetivo;
use App\Services\DiagnosticoService;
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
        View::composer(['layouts.app', 'flashcards.*', 'questoes.*', 'conhecimentos.*', 'estudar.*', 'erros.*'], function ($view): void {
            $objetivo = Objetivo::with('banca')->where('ativo', true)->first();
            $resumo = app(DiagnosticoService::class)->resumoDashboard($objetivo);

            $view->with([
                'objetivo'   => $objetivo,
                'resumo'     => $resumo,
                'topicos'    => Conhecimento::with('pai')->whereNotNull('parent_id')->orderBy('titulo')->get(),
                'bancas'     => Banca::orderBy('nome')->get(),
                'causasErro' => CausaErro::cases(),
            ]);
        });
    }
}
