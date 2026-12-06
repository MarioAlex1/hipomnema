@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <!-- Cabeçalho e Filtros -->
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Mapeamento hierárquico do edital</p>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 mt-0.5">Árvore &amp; Edital
                </h1>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <a href="{{ route('conhecimentos.index') }}"
                    class="px-3 py-1.5 rounded-lg font-medium border transition {{ $filtro === '' ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50 dark:bg-slate-900 dark:text-slate-300 dark:border-slate-800' }}">
                    Todos
                </a>
                <a href="{{ route('conhecimentos.index', ['filtro' => 'revisar']) }}"
                    class="px-3 py-1.5 rounded-lg font-medium border transition {{ $filtro === 'revisar' ? 'bg-amber-500 text-white border-amber-500' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50 dark:bg-slate-900 dark:text-slate-300 dark:border-slate-800' }}">
                    Revisar Hoje
                </a>
                <a href="{{ route('conhecimentos.index', ['filtro' => 'nao_iniciado']) }}"
                    class="px-3 py-1.5 rounded-lg font-medium border transition {{ $filtro === 'nao_iniciado' ? 'bg-slate-800 text-white border-slate-800 dark:bg-slate-700' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50 dark:bg-slate-900 dark:text-slate-300 dark:border-slate-800' }}">
                    Não Iniciados
                </a>
            </div>
        </div>

        <!-- Árvore por Disciplina -->
        <div class="space-y-4">
            @foreach ($areas as $area)
                @if ($area->filhos->isNotEmpty())
                    <section
                        class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl shadow-sm overflow-hidden">
                        <div
                            class="px-5 py-3.5 bg-slate-50/80 dark:bg-slate-950/50 border-b border-slate-200/90 dark:border-slate-800 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <i data-lucide="folder-tree" class="w-4 h-4 text-blue-600 dark:text-blue-400"></i>
                                <h2 class="font-semibold text-sm text-slate-900 dark:text-slate-100">{{ $area->titulo }}
                                </h2>
                            </div>
                            <span class="text-xs font-mono text-slate-500 dark:text-slate-400">{{ $area->filhos->count() }}
                                tópicos</span>
                        </div>

                        <div class="divide-y divide-slate-200/80 dark:divide-slate-800">
                            @foreach ($area->filhos as $topico)
                                <div
                                    class="px-5 py-3.5 flex flex-wrap items-center justify-between gap-4 hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition">
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <a href="{{ route('conhecimentos.show', $topico) }}"
                                            class="text-sm font-medium text-slate-900 dark:text-slate-100 hover:text-blue-600 dark:hover:text-blue-400 transition block">
                                            {{ $topico->titulo }}
                                        </a>
                                        <div
                                            class="flex flex-wrap items-center gap-3 text-[11px] text-slate-500 dark:text-slate-400 font-mono">
                                            <span>Acerto: <strong
                                                    class="text-slate-700 dark:text-slate-200">{{ $topico->taxaAcerto() }}%</strong>
                                                ({{ $topico->total_acertos }}/{{ $topico->total_questoes }})</span>
                                            <span>Próx. revisão: <strong
                                                    class="text-slate-700 dark:text-slate-200">{{ $topico->proxima_revisao?->format('d/m') ?? '—' }}</strong></span>
                                            <span>Cards: {{ $topico->flashcards_count }} · Questões:
                                                {{ $topico->questoes_count }}</span>
                                            @if ($topico->erros_pendentes_count > 0)
                                                <span
                                                    class="text-rose-600 dark:text-rose-400 font-semibold">{{ $topico->erros_pendentes_count }}
                                                    erro(s)</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <span
                                            class="text-[11px] font-medium px-2.5 py-0.5 rounded-full {{ $topico->estado_dominio->badgeClasses() }}">
                                            {{ $topico->estado_dominio->label() }} (D{{ $topico->intervalo_dias }})
                                        </span>
                                        <button type="button"
                                            onclick="abrirModalPratica({{ $topico->id }}, '{{ $topico->intervalo_dias === 0 ? 'TEORIA' : 'REVISAO_ATIVA' }}')"
                                            class="px-3 py-1.5 rounded-lg text-xs font-medium bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 dark:border-slate-700 transition">
                                            Praticar
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif
            @endforeach
        </div>
    </div>
@endsection
