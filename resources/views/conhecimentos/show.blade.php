@extends('layouts.app')

@section('content')
    @php
        $modoTopico = $conhecimento->intervalo_dias > 0 ? 'revisao' : 'estudo';
        $minutosTopico = $conhecimento->intervalo_dias > 0 ? 45 : null;
    @endphp

    <div class="space-y-6">
        <!-- Breadcrumb e Cabeçalho -->
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="space-y-1">
                <a href="{{ route('conhecimentos.index') }}"
                    class="inline-flex items-center gap-1 text-xs font-medium text-blue-600 dark:text-blue-400 hover:underline">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    <span>Árvore &amp; Edital</span>
                </a>
                @if ($conhecimento->pai)
                    <p class="text-xs text-slate-500 dark:text-slate-400 pt-1">{{ $conhecimento->pai->titulo }}</p>
                @endif
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    {{ $conhecimento->titulo }}
                </h1>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('estudar.show', array_filter(['conhecimento' => $conhecimento->id, 'minutos' => $minutosTopico, 'modo' => $modoTopico])) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white transition shadow-sm">
                    <i data-lucide="play" class="w-3.5 h-3.5"></i>
                    <span>Entrar na Sala de Estudo</span>
                </a>
                <a href="{{ route('flashcards.revisar', ['conhecimento_id' => $conhecimento->id]) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-medium bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 dark:border-slate-700 transition">
                    <i data-lucide="layers" class="w-3.5 h-3.5 text-amber-500"></i>
                    <span>Revisar Flashcards ({{ $conhecimento->flashcards->count() }})</span>
                </a>
                <a href="{{ route('pratica.index', ['disciplina_id' => $conhecimento->id]) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-medium bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 dark:border-slate-700 transition">
                    <i data-lucide="circle-help" class="w-3.5 h-3.5 text-emerald-500"></i>
                    <span>Praticar Questões do Tópico ({{ $conhecimento->questoes->count() }})</span>
                </a>
                <button type="button" onclick="abrirModalImportarPacote({{ $conhecimento->id }})"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-medium bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 dark:border-slate-700 transition">
                    <i data-lucide="package-plus" class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400"></i>
                    <span>Importar JSON</span>
                </button>
            </div>
        </div>

        <!-- Métricas do Tópico -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
            <div class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-4 shadow-sm">
                <span class="text-xs text-slate-500 dark:text-slate-400 block">Estado Atual</span>
                <span
                    class="inline-block mt-1.5 text-xs font-semibold px-2.5 py-0.5 rounded-full {{ $conhecimento->estado_dominio->badgeClasses() }}">
                    {{ $conhecimento->estado_dominio->label() }} (D{{ $conhecimento->intervalo_dias }})
                </span>
            </div>
            <div class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-4 shadow-sm">
                <span class="text-xs text-slate-500 dark:text-slate-400 block">Próxima Revisão</span>
                <p class="text-base font-mono font-bold text-slate-900 dark:text-slate-100 mt-1">
                    {{ $conhecimento->proxima_revisao?->format('d/m/Y') ?? 'Não agendada' }}</p>
            </div>
            <div class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-4 shadow-sm">
                <span class="text-xs text-slate-500 dark:text-slate-400 block">Taxa de Acerto</span>
                <p class="text-base font-mono font-bold text-emerald-600 dark:text-emerald-400 mt-1">
                    {{ $conhecimento->taxaAcerto() }}%</p>
            </div>
            <div class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-4 shadow-sm">
                <span class="text-xs text-slate-500 dark:text-slate-400 block">Questões Feitas</span>
                <p class="text-base font-mono font-bold text-slate-900 dark:text-slate-100 mt-1">
                    {{ $conhecimento->total_acertos }}/{{ $conhecimento->total_questoes }}</p>
            </div>
        </div>

        <!-- Resumo / Links se houver -->
        @if (filled($conhecimento->resumo) || !empty($conhecimento->links_estudo))
            <section
                class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
                <h2 class="font-semibold text-sm text-slate-900 dark:text-slate-100">Resumo &amp; Materiais Salvos</h2>
                @if (filled($conhecimento->resumo))
                    <div class="space-y-1.5">
                        <p id="detalhe-resumo-texto" class="text-sm text-slate-700 dark:text-slate-300 whitespace-pre-line leading-relaxed line-clamp-6">
                            {{ $conhecimento->resumo }}
                        </p>
                        @if (mb_strlen($conhecimento->resumo) > 280 || substr_count($conhecimento->resumo, "\n") > 5)
                            <button type="button" id="btn-toggle-resumo" onclick="alternarResumoCompleto()"
                                class="text-xs font-semibold text-blue-600 hover:underline dark:text-blue-400">
                                Mostrar tudo
                            </button>
                        @endif
                    </div>
                @endif
                @if (!empty($conhecimento->links_estudo))
                    <div class="flex flex-wrap gap-2 pt-1">
                        @foreach ($conhecimento->links_estudo as $link)
                            <a href="{{ $link['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-slate-50 border border-slate-200 text-slate-700 hover:text-blue-600 dark:bg-slate-950 dark:border-slate-800 dark:text-slate-300 dark:hover:text-blue-400 transition">
                                <i data-lucide="external-link" class="w-3 h-3"></i>
                                <span>{{ $link['titulo'] ?? $link['url'] }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        <!-- Histórico de Sessões e Erros -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <section
                class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
                <h2 class="font-semibold text-sm text-slate-900 dark:text-slate-100">Últimas Sessões</h2>
                <div class="divide-y divide-slate-200/80 dark:divide-slate-800 text-xs">
                    @forelse ($conhecimento->sessoes as $sessao)
                        <div class="py-2.5 flex items-center justify-between">
                            <div>
                                <span
                                    class="font-mono text-slate-500 dark:text-slate-400">{{ $sessao->data_pratica?->format('d/m/Y') }}</span>
                                <span class="ml-2 px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $sessao->tipo->badgeClasses() }}">{{ $sessao->tipo->label() }}</span>
                            </div>
                            <span class="font-mono text-slate-700 dark:text-slate-300">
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
                class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
                <h2 class="font-semibold text-sm text-slate-900 dark:text-slate-100">Erros Catalogados</h2>
                <div class="space-y-2.5 text-xs">
                    @forelse ($conhecimento->erros as $erro)
                        <div
                            class="p-3 rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/50 space-y-1">
                            <div class="flex items-center justify-between">
                                <span
                                    class="font-semibold text-rose-600 dark:text-rose-400">{{ $erro->causa_raiz->label() }}</span>
                                <span class="font-mono {{ $erro->superado ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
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

    @include('partials.modal-importar-pacote')

    <script>
        function alternarResumoCompleto() {
            const p = document.getElementById('detalhe-resumo-texto');
            const btn = document.getElementById('btn-toggle-resumo');
            if (!p || !btn) return;
            const recolhido = p.classList.toggle('line-clamp-6');
            btn.textContent = recolhido ? 'Mostrar tudo' : 'Recolher';
        }
    </script>
@endsection
