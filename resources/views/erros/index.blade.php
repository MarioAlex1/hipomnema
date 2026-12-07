@extends('layouts.app')

@section('content')
@php
    $apenasPendentes = request()->boolean('apenas_pendentes', true);
    $causaAtual = request('causa', '');
    $causaBadgeClasses = [
        'LACUNA_TEORICA'  => 'bg-rose-50 text-rose-700 border border-rose-200/80 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30',
        'INTERPRETACAO'   => 'bg-orange-50 text-orange-700 border border-orange-200/80 dark:bg-orange-500/15 dark:text-orange-300 dark:border-orange-500/30',
        'PEGADINHA_BANCA' => 'bg-violet-50 text-violet-700 border border-violet-200/80 dark:bg-violet-500/15 dark:text-violet-300 dark:border-violet-500/30',
        'ATENCAO'         => 'bg-amber-50 text-amber-700 border border-amber-200/80 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30',
    ];
@endphp

<div class="space-y-6">
    <!-- Cabeçalho -->
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Diagnóstico de lacunas e conceitos-chave</p>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 mt-0.5">Caderno de Erros</h1>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ route('erros.index', array_filter(['apenas_pendentes' => 1, 'causa' => $causaAtual])) }}"
               class="px-3 py-1.5 rounded-lg font-medium border transition {{ $apenasPendentes ? 'bg-rose-600 text-white border-rose-600 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50 dark:bg-slate-900 dark:text-slate-300 dark:border-slate-800' }}">
                Pendentes
            </a>
            <a href="{{ route('erros.index', array_filter(['apenas_pendentes' => 0, 'causa' => $causaAtual])) }}"
               class="px-3 py-1.5 rounded-lg font-medium border transition {{ !$apenasPendentes ? 'bg-slate-800 text-white border-slate-800 dark:bg-slate-700 dark:border-slate-600 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50 dark:bg-slate-900 dark:text-slate-300 dark:border-slate-800' }}">
                Todos
            </a>

            <form method="GET" action="{{ route('erros.index') }}" class="inline-flex">
                <input type="hidden" name="apenas_pendentes" value="{{ $apenasPendentes ? 1 : 0 }}">
                <select name="causa" onchange="this.form.submit()"
                    class="rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 px-3 py-1.5 text-xs focus:border-blue-500 outline-none">
                    <option value="">Todas as causas</option>
                    @foreach ($causasErro as $causa)
                        <option value="{{ $causa->value }}" @selected($causaAtual === $causa->value)>{{ $causa->label() }}</option>
                    @endforeach
                </select>
            </form>

            <button type="button" onclick="abrirModalErro()"
                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg font-semibold bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white transition shadow-sm">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                <span>Registrar Erro</span>
            </button>
        </div>
    </div>

    <!-- Lista de Erros -->
    <div class="space-y-3.5">
        @forelse ($erros as $erro)
            <article class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="space-y-1 min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full {{ $causaBadgeClasses[$erro->causa_raiz->value] ?? $causaBadgeClasses['LACUNA_TEORICA'] }}">
                                {{ $erro->causa_raiz->label() }}
                            </span>
                            <span class="text-xs text-slate-500 dark:text-slate-400">
                                {{ $erro->conhecimento?->pai?->titulo }} › <strong class="text-slate-700 dark:text-slate-200">{{ $erro->conhecimento?->titulo }}</strong>
                            </span>
                        </div>
                        @if ($erro->enunciado_resumido)
                            <p class="text-sm text-slate-700 dark:text-slate-300 pt-1 leading-relaxed">{{ $erro->enunciado_resumido }}</p>
                        @endif
                    </div>

                    @if ($erro->alternativa_marcada || $erro->gabarito)
                        <div class="flex items-center gap-2 text-xs font-mono shrink-0">
                            @if ($erro->alternativa_marcada)
                                <span class="px-2 py-1 rounded bg-rose-50 text-rose-700 border border-rose-200/70 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30">Marcada: {{ $erro->alternativa_marcada }}</span>
                            @endif
                            @if ($erro->gabarito)
                                <span class="px-2 py-1 rounded bg-emerald-50 text-emerald-700 border border-emerald-200/70 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30">Gabarito: {{ $erro->gabarito }}</span>
                            @endif
                        </div>
                    @endif
                </div>

                <!-- Box Conceito-Chave -->
                <div class="p-3.5 rounded-lg bg-slate-50 border border-slate-200/80 dark:bg-slate-950/60 dark:border-slate-800">
                    <span class="text-[10px] uppercase tracking-wider font-semibold text-blue-600 dark:text-blue-400 block mb-1">Conceito-Chave de Fixação</span>
                    <p class="text-sm text-slate-800 dark:text-slate-200 leading-relaxed">{{ $erro->conceito_chave }}</p>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('estudar.show', ['conhecimento' => $erro->conhecimento_id, 'minutos' => 45, 'modo' => 'revisao']) }}"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white transition shadow-sm">
                            <i data-lucide="play" class="w-3 h-3"></i>
                            <span>Entrar na Sala (Revisão)</span>
                        </a>
                        <button type="button" onclick="abrirModalPratica({{ $erro->conhecimento_id }}, 'REVISAO_ATIVA')"
                            class="px-3 py-1.5 rounded-lg text-xs font-medium text-slate-500 hover:text-slate-800 hover:bg-slate-100 dark:text-slate-400 dark:hover:text-slate-200 dark:hover:bg-slate-800 transition">
                            Registro rápido
                        </button>
                    </div>

                    @if (! $erro->superado)
                        <form action="{{ route('erros.superar', $erro) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white transition shadow-sm">
                                ✓ Marcar como Superado
                            </button>
                        </form>
                    @else
                        <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">✓ Erro superado</span>
                    @endif
                </div>
            </article>
        @empty
            <div class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-8 text-center shadow-sm">
                <p class="text-sm text-slate-500 dark:text-slate-400">Nenhum erro encontrado neste filtro.</p>
            </div>
        @endforelse
    </div>

    <div>
        {{ $erros->withQueryString()->links() }}
    </div>
</div>
@endsection
