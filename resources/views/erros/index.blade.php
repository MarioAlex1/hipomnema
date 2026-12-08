@extends('layouts.app')

@section('content')
@php
    $apenasPendentes = request()->boolean('apenas_pendentes', true);
    $causaAtual = request('causa', '');
    $causaBadgeClasses = [
        'LACUNA_TEORICA'  => 'bg-rose-50 text-rose-700 border border-rose-200/80 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30',
        'PEGADINHA_BANCA' => 'bg-violet-50 text-violet-700 border border-violet-200/80 dark:bg-violet-500/15 dark:text-violet-300 dark:border-violet-500/30',
        'ATENCAO'         => 'bg-amber-50 text-amber-700 border border-amber-200/80 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30',
    ];
@endphp

<div class="space-y-6">
    <!-- Cabeçalho -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Caderno de Erros</h1>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ route('erros.index', array_filter(['apenas_pendentes' => 1, 'causa' => $causaAtual])) }}"
               class="px-3 py-1.5 rounded-lg font-medium border transition {{ $apenasPendentes ? 'bg-rose-600 text-white border-rose-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50 dark:bg-slate-900 dark:text-slate-300 dark:border-slate-800' }}">
                Pendentes
            </a>
            <a href="{{ route('erros.index', array_filter(['apenas_pendentes' => 0, 'causa' => $causaAtual])) }}"
               class="px-3 py-1.5 rounded-lg font-medium border transition {{ !$apenasPendentes ? 'bg-slate-800 text-white border-slate-800 dark:bg-slate-700' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50 dark:bg-slate-900 dark:text-slate-300 dark:border-slate-800' }}">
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
                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg font-semibold bg-blue-600 hover:bg-blue-700 text-white transition">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                <span>Registrar</span>
            </button>
        </div>
    </div>

    <!-- Lista de Erros -->
    <div class="space-y-3">
        <div class="flex flex-wrap gap-2">
            @foreach ($causasErro as $causa)
                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold {{ $causa->badgeClasses() }}">
                    {{ $causa->label() }}: {{ $contadores[$causa->value] ?? 0 }}
                </span>
            @endforeach
        </div>
        @forelse ($erros as $erro)
            <article class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                        <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full {{ $causaBadgeClasses[$erro->causa_raiz->value] ?? $causaBadgeClasses['LACUNA_TEORICA'] }}">
                            {{ $erro->causa_raiz->label() }}
                        </span>
                        <span class="text-xs text-slate-500 dark:text-slate-400 truncate">
                            {{ $erro->conhecimento?->pai?->titulo }} › <strong class="text-slate-700 dark:text-slate-200">{{ $erro->conhecimento?->titulo }}</strong>
                        </span>
                    </div>

                    @if ($erro->alternativa_marcada || $erro->gabarito)
                        <span class="text-xs font-mono text-slate-500 dark:text-slate-400 shrink-0">
                            @if ($erro->alternativa_marcada) Marcada <strong class="text-rose-600 dark:text-rose-400">{{ $erro->alternativa_marcada }}</strong> @endif
                            @if ($erro->alternativa_marcada && $erro->gabarito) → @endif
                            @if ($erro->gabarito) Gab. <strong class="text-emerald-600 dark:text-emerald-400">{{ $erro->gabarito }}</strong> @endif
                        </span>
                    @endif
                </div>

                @if ($erro->enunciado_resumido)
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">{{ $erro->enunciado_resumido }}</p>
                @endif

                <p class="text-sm text-slate-800 dark:text-slate-200 leading-relaxed bg-slate-50 dark:bg-slate-950/60 border border-slate-200/70 dark:border-slate-800 rounded-lg p-3">
                    {{ $erro->conceito_chave }}
                </p>

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <a href="{{ route('estudar.show', ['conhecimento' => $erro->conhecimento_id, 'minutos' => 45, 'modo' => 'revisao']) }}"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                        <i data-lucide="play" class="w-3 h-3"></i>
                        <span>Revisar na Sala</span>
                    </a>
                    <a href="{{ route('pratica.index', ['disciplina_id' => $erro->conhecimento_id, 'semelhantes' => 1, 'dificuldade_minima' => $erro->questao?->dificuldade?->value]) }}"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-violet-600 dark:text-violet-400 hover:underline">
                        <i data-lucide="shuffle" class="w-3 h-3"></i> Praticar semelhantes
                    </a>

                    @if (! $erro->superado)
                        <form action="{{ route('erros.superar', $erro) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white transition">
                                Marcar como Superado
                            </button>
                        </form>
                    @else
                        <span class="text-xs font-medium text-emerald-600 dark:text-emerald-400">Superado</span>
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
