@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <!-- Breadcrumb e Cabeçalho -->
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="space-y-1">
                <a href="{{ route('conhecimentos.index') }}"
                    class="inline-flex items-center gap-1 text-xs font-medium text-blue-600 dark:text-blue-400 hover:underline">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    <span>Voltar para Árvore &amp; Edital</span>
                </a>
                <p class="text-xs text-slate-500 dark:text-slate-400 pt-1">{{ $conhecimento->pai?->titulo }}</p>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-slate-100">{{ $conhecimento->titulo }}</h1>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" onclick="abrirModalErro({{ $conhecimento->id }})"
                    class="px-3.5 py-2 rounded-lg text-xs font-semibold bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 dark:border-slate-700 transition">
                    + Registrar Erro
                </button>
                <button type="button" onclick="abrirModalPratica({{ $conhecimento->id }}, 'REVISAO_ATIVA')"
                    class="px-3.5 py-2 rounded-lg text-xs font-semibold bg-blue-600 hover:bg-blue-700 text-white transition shadow-sm">
                    + Registrar Prática
                </button>
            </div>
        </div>

        <!-- Métricas do Tópico -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
            <div class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-4">
                <span class="text-xs text-slate-500 dark:text-slate-400 block">Estado Atual</span>
                <span
                    class="inline-block mt-1.5 text-xs font-semibold px-2.5 py-0.5 rounded-full {{ $conhecimento->estado_dominio->badgeClasses() }}">
                    {{ $conhecimento->estado_dominio->label() }}
                </span>
            </div>
            <div class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-4">
                <span class="text-xs text-slate-500 dark:text-slate-400 block">Próxima Revisão</span>
                <p class="text-base font-mono font-bold mt-1">
                    {{ $conhecimento->proxima_revisao?->format('d/m/Y') ?? 'Não agendada' }}</p>
            </div>
            <div class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-4">
                <span class="text-xs text-slate-500 dark:text-slate-400 block">Taxa de Acerto</span>
                <p class="text-base font-mono font-bold text-emerald-600 dark:text-emerald-400 mt-1">
                    {{ $conhecimento->taxaAcerto() }}%</p>
            </div>
            <div class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-4">
                <span class="text-xs text-slate-500 dark:text-slate-400 block">Questões Feitas</span>
                <p class="text-base font-mono font-bold mt-1">
                    {{ $conhecimento->total_acertos }}/{{ $conhecimento->total_questoes }}</p>
            </div>
        </div>

        <!-- Histórico de Sessões e Erros -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <section
                class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 space-y-3">
                <h2 class="font-semibold text-sm text-slate-900 dark:text-slate-100">Últimas Sessões</h2>
                <div class="divide-y divide-slate-200/80 dark:divide-slate-800 text-xs">
                    @forelse ($conhecimento->sessoes as $sessao)
                        <div class="py-2.5 flex items-center justify-between">
                            <div>
                                <span
                                    class="font-mono text-slate-500 dark:text-slate-400">{{ $sessao->data_pratica?->format('d/m/Y') }}</span>
                                <span class="ml-2 font-semibold">{{ $sessao->tipo }}</span>
                            </div>
                            <span class="font-mono">
                                @if ($sessao->total_questoes > 0)
                                    {{ $sessao->acertos }}/{{ $sessao->total_questoes }} acertos ·
                                @endif
                                {{ $sessao->minutos_liquidos }} min
                            </span>
                        </div>
                    @empty
                        <p class="py-4 text-slate-500 dark:text-slate-400">Nenhuma sessão registrada neste tópico.</p>
                    @endforelse
                </div>
            </section>

            <section
                class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 space-y-3">
                <h2 class="font-semibold text-sm text-slate-900 dark:text-slate-100">Erros Catalogados</h2>
                <div class="space-y-2.5 text-xs">
                    @forelse ($conhecimento->erros as $erro)
                        <div
                            class="p-3 rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/50 space-y-1">
                            <div class="flex items-center justify-between">
                                <span
                                    class="font-semibold text-rose-600 dark:text-rose-400">{{ $erro->causa_raiz->label() }}</span>
                                <span class="font-mono {{ $erro->superado ? 'text-emerald-600' : 'text-amber-600' }}">
                                    {{ $erro->superado ? 'Superado' : 'Pendente' }}
                                </span>
                            </div>
                            <p class="text-slate-700 dark:text-slate-300">{{ $erro->conceito_chave }}</p>
                        </div>
                    @empty
                        <p class="py-4 text-slate-500 dark:text-slate-400">Nenhum erro registrado neste tópico.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
@endsection
