@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Cabeçalho -->
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Diagnóstico de lacunas e conceitos-chave</p>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 mt-0.5">Caderno de Erros</h1>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ route('erros.index', ['apenas_pendentes' => 1]) }}"
               class="px-3 py-1.5 rounded-lg font-medium border transition {{ request()->boolean('apenas_pendentes', true) ? 'bg-rose-600 text-white border-rose-600' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:border-slate-800' }}">
                Pendentes
            </a>
            <a href="{{ route('erros.index', ['apenas_pendentes' => 0]) }}"
               class="px-3 py-1.5 rounded-lg font-medium border transition {{ !request()->boolean('apenas_pendentes', true) ? 'bg-slate-800 text-white border-slate-800 dark:bg-slate-700' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:border-slate-800' }}">
                Todos
            </a>
            <button type="button" onclick="abrirModalErro()"
                class="px-3.5 py-1.5 rounded-lg font-semibold bg-blue-600 hover:bg-blue-700 text-white transition">
                + Registrar Erro
            </button>
        </div>
    </div>

    <!-- Lista de Erros -->
    <div class="space-y-3.5">
        @forelse ($erros as $erro)
            <article class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200/80 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30">
                                {{ $erro->causa_raiz->label() }}
                            </span>
                            <span class="text-xs text-slate-500 dark:text-slate-400">
                                {{ $erro->conhecimento?->pai?->titulo }} › <strong class="text-slate-700 dark:text-slate-200">{{ $erro->conhecimento?->titulo }}</strong>
                            </span>
                        </div>
                        @if ($erro->enunciado_resumido)
                            <p class="text-sm text-slate-700 dark:text-slate-300 pt-1">{{ $erro->enunciado_resumido }}</p>
                        @endif
                    </div>

                    @if ($erro->alternativa_marcada || $erro->gabarito)
                        <div class="flex items-center gap-2 text-xs font-mono shrink-0">
                            @if ($erro->alternativa_marcada)
                                <span class="px-2 py-1 rounded bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">Marcada: {{ $erro->alternativa_marcada }}</span>
                            @endif
                            @if ($erro->gabarito)
                                <span class="px-2 py-1 rounded bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">Gabarito: {{ $erro->gabarito }}</span>
                            @endif
                        </div>
                    @endif
                </div>

                <!-- Box Conceito-Chave -->
                <div class="p-3.5 rounded-lg bg-slate-50 border border-slate-200/80 dark:bg-slate-950/60 dark:border-slate-800">
                    <span class="text-[10px] uppercase tracking-wider font-semibold text-blue-600 dark:text-blue-400 block mb-1">Conceito-Chave de Fixação</span>
                    <p class="text-sm text-slate-800 dark:text-slate-200">{{ $erro->conceito_chave }}</p>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <button type="button" onclick="abrirModalPratica({{ $erro->conhecimento_id }}, 'REVISAO_ATIVA')"
                        class="px-3 py-1.5 rounded-lg text-xs font-medium bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 dark:border-slate-700 transition">
                        Revisar Assunto Agora
                    </button>

                    @if (! $erro->superado)
                        <form action="{{ route('erros.superar', $erro) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white transition">
                                ✓ Marcar como Superado
                            </button>
                        </form>
                    @else
                        <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">✓ Erro superado</span>
                    @endif
                </div>
            </article>
        @empty
            <div class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-8 text-center">
                <p class="text-sm text-slate-500 dark:text-slate-400">Nenhum erro encontrado neste filtro.</p>
            </div>
        @endforelse
    </div>

    <div>
        {{ $erros->withQueryString()->links() }}
    </div>
</div>
@endsection