@extends('layouts.app')

@section('content')
    @php
        $flashcardsJson = $conhecimento->flashcards->map(fn ($card) => [
            'id'              => $card->id,
            'pergunta'        => $card->pergunta,
            'resposta'        => $card->resposta,
            'intervalo_dias'  => $card->intervalo_dias,
            'proxima_revisao' => $card->proxima_revisao?->format('d/m/Y'),
            'vencido'         => $card->proxima_revisao === null || $card->proxima_revisao->lte(today()),
            'responder_url'   => route('flashcards.responder', $card),
        ])->values();

        $linksSalvos = collect($conhecimento->links_estudo ?? [])->values();
        $bancaNomeBusca = $objetivo?->banca?->nome ?? 'concurso';
        $termoBusca = $conhecimento->titulo;
    @endphp

    <div class="space-y-6">
        <!-- Barra Superior da Sala de Estudos -->
        <div
            class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1.5 min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                    <a href="{{ route('dashboard') }}"
                        class="hover:text-blue-600 dark:hover:text-blue-400 transition">Hoje</a>
                    <span>›</span>
                    @if ($conhecimento->pai)
                        <a href="{{ route('conhecimentos.index') }}"
                            class="hover:text-blue-600 dark:hover:text-blue-400 transition truncate max-w-[220px]">
                            {{ $conhecimento->pai->titulo }}
                        </a>
                        <span>›</span>
                    @endif
                    <span id="badge-estado-topico"
                        class="px-2.5 py-0.5 rounded-full text-[11px] font-medium {{ $conhecimento->estado_dominio->badgeClasses() }}">
                        {{ $conhecimento->estado_dominio->label() }} (D{{ $conhecimento->intervalo_dias }})
                    </span>
                    @if ($blocoCiclo)
                        <span
                            class="px-2 py-0.5 rounded-full text-[11px] font-mono font-medium bg-blue-50 text-blue-700 border border-blue-200/80 dark:bg-blue-500/15 dark:text-blue-300 dark:border-blue-500/30">
                            Bloco {{ $blocoCiclo->ordem }}
                        </span>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                        {{ $conhecimento->titulo }}
                    </h1>
                    <button type="button" onclick="abrirModalImportarPacote({{ $conhecimento->id }})"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 dark:border-slate-700 text-xs font-semibold transition">
                        <i data-lucide="package-plus" class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400"></i>
                        <span>Importar Pacote (JSON)</span>
                    </button>
                </div>
            </div>

            <!-- Cronômetro Integrado -->
            <div
                class="flex flex-wrap items-center gap-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-4 py-2.5 shrink-0">
                <div class="space-y-0.5">
                    <select id="timer-modo" onchange="mudarModoTimer()"
                        class="text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 px-2.5 py-1.5 font-medium focus:border-blue-500 outline-none">
                        @if ($minutosUrl)
                            <option value="url">Contagem {{ $minutosUrl }} min</option>
                        @endif
                        <option value="livre">Cronômetro Livre</option>
                        <option value="pomodoro25">Pomodoro 25 min</option>
                        <option value="pomodoro50">Bloco 50 min</option>
                    </select>
                    <p id="timer-sublabel" class="text-[10px] font-mono text-slate-400 dark:text-slate-500 pl-0.5">
                        Pronto para iniciar
                    </p>
                </div>

                <div id="timer-display"
                    class="font-mono text-2xl font-bold tracking-wider text-blue-600 dark:text-blue-400 px-2 tabular-nums">
                    00:00:00
                </div>

                <div class="flex items-center gap-1.5">
                    <button type="button" id="btn-timer-toggle" onclick="toggleTimer()"
                        class="px-3.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white text-xs font-semibold transition shadow-sm">
                        Iniciar
                    </button>
                    <button type="button" onclick="resetarTimer()" title="Zerar cronômetro"
                        class="px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                        Zerar
                    </button>
                </div>
            </div>
        </div>

        @if (session('erro_questao'))
            <div
                class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 dark:bg-rose-500/15 dark:border-rose-500/30 dark:text-rose-300 text-sm">
                {{ session('erro_questao') }}
            </div>
        @endif

        <!-- Grid Principal: Área de Estudo (Esquerda) + Fechamento da Sessão (Direita) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- Coluna Esquerda (8 colunas): Abas de Conteúdo -->
            <div class="lg:col-span-8 space-y-4">
                <!-- Navegação das Abas -->
                <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 dark:border-slate-800 pb-3">
                    <button type="button" onclick="abrirAba('aba-material')" id="tab-aba-material"
                        class="aba-btn inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold bg-blue-600 text-white transition shadow-sm">
                        <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                        <span>Roteiro, Links &amp; Resumo</span>
                    </button>
                    <button type="button" onclick="abrirAba('aba-flashcards')" id="tab-aba-flashcards"
                        class="aba-btn inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                        <i data-lucide="layers" class="w-3.5 h-3.5"></i>
                        <span>Flashcards (<span id="count-flashcards-aba">{{ $conhecimento->flashcards->count() }}</span>)</span>
                    </button>
                    <button type="button" onclick="abrirAba('aba-questoes')" id="tab-aba-questoes"
                        class="aba-btn inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                        <i data-lucide="circle-help" class="w-3.5 h-3.5"></i>
                        <span>Questões ({{ $conhecimento->questoes->count() }})</span>
                    </button>
                </div>

                <!-- ABA 1: Roteiro, Links & Resumo -->
                <section id="aba-material" class="aba-conteudo space-y-4">
                    @if ($conhecimento->parent_id === null && $conhecimento->filhos->isNotEmpty())
                        <div
                            class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
                            <div class="flex items-center justify-between">
                                <h2 class="font-semibold text-sm text-slate-900 dark:text-slate-100">Tópicos desta Disciplina</h2>
                                <span class="text-xs font-mono text-slate-400">{{ $conhecimento->filhos->count() }} tópicos</span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @foreach ($conhecimento->filhos as $filho)
                                    <a href="{{ route('estudar.show', array_filter(['conhecimento' => $filho->id, 'ciclo_bloco_id' => $blocoCiclo?->id, 'minutos' => $minutosUrl, 'modo' => $modoUrl])) }}"
                                        class="flex items-center justify-between gap-2 p-2.5 rounded-lg border border-slate-200/80 dark:border-slate-800 hover:border-blue-400 dark:hover:border-blue-500/60 bg-slate-50/70 dark:bg-slate-950/60 transition text-xs">
                                        <span class="font-medium text-slate-800 dark:text-slate-200 truncate">{{ $filho->titulo }}</span>
                                        <span class="shrink-0 font-mono text-[10px] px-2 py-0.5 rounded-full {{ $filho->estado_dominio->badgeClasses() }}">
                                            D{{ $filho->intervalo_dias }}
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Links & Materiais de Apoio -->
                    <div
                        class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="font-semibold text-sm text-slate-900 dark:text-slate-100">Links &amp; Materiais de Apoio</h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                    Salve vídeo-aulas, artigos e documentações do tópico ou pesquise direto.
                                </p>
                            </div>
                        </div>

                        <!-- Pesquisa Direta Dinâmica -->
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[11px] font-mono uppercase tracking-wider text-slate-400 dark:text-slate-500 mr-1">
                                Pesquisa rápida:
                            </span>
                            <a href="https://www.youtube.com/results?search_query={{ urlencode($termoBusca . ' concurso aula') }}"
                                target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-rose-50 text-rose-700 border border-rose-200/80 hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300 dark:border-rose-500/30 dark:hover:bg-rose-500/20 transition">
                                <i data-lucide="youtube" class="w-3.5 h-3.5"></i>
                                <span>Vídeo-aulas</span>
                            </a>
                            <a href="https://www.google.com/search?q={{ urlencode('questoes ' . $bancaNomeBusca . ' ' . $termoBusca) }}"
                                target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200/80 hover:bg-blue-100 dark:bg-blue-500/10 dark:text-blue-300 dark:border-blue-500/30 dark:hover:bg-blue-500/20 transition">
                                <i data-lucide="search" class="w-3.5 h-3.5"></i>
                                <span>Questões {{ $bancaNomeBusca }}</span>
                            </a>
                            <a href="https://www.google.com/search?q={{ urlencode($termoBusca . ' resumo concurso') }}"
                                target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200 hover:bg-slate-200/70 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700 dark:hover:bg-slate-700 transition">
                                <i data-lucide="book-open" class="w-3.5 h-3.5"></i>
                                <span>Resumo / Teoria</span>
                            </a>
                        </div>

                        <!-- Lista de Links Salvos -->
                        <div id="lista-links-salvos" class="space-y-2">
                            @forelse ($linksSalvos as $idx => $link)
                                <div
                                    class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-lg border border-slate-200/90 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/60">
                                    <a href="{{ $link['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer"
                                        class="flex items-center gap-2.5 min-w-0 flex-1 group">
                                        <i data-lucide="external-link"
                                            class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400 shrink-0"></i>
                                        <div class="min-w-0">
                                            <span
                                                class="text-xs font-semibold text-slate-800 dark:text-slate-100 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition block truncate">
                                                {{ $link['titulo'] ?? $link['url'] }}
                                            </span>
                                            <span class="text-[11px] font-mono text-slate-400 dark:text-slate-500 block truncate">
                                                {{ $link['url'] ?? '' }}
                                            </span>
                                        </div>
                                    </a>
                                    <form action="{{ route('estudar.links.destroy', [$conhecimento, $idx]) }}" method="POST"
                                        onsubmit="return removerLinkAjax(event, {{ $idx }})">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Remover link"
                                            class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:text-rose-400 dark:hover:bg-rose-950/40 transition">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>
                                </div>
                            @empty
                                <p id="links-vazio-msg" class="text-xs text-slate-400 dark:text-slate-500 italic">
                                    Nenhum link salvo neste tópico ainda.
                                </p>
                            @endforelse
                        </div>

                        <!-- Adicionar Link -->
                        <form id="form-adicionar-link" action="{{ route('estudar.links.store', $conhecimento) }}" method="POST"
                            onsubmit="return adicionarLinkAjax(event)"
                            class="pt-3 border-t border-slate-200/80 dark:border-slate-800 grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                            @csrf
                            <input type="text" name="titulo" id="novo-link-titulo" required maxlength="140"
                                placeholder="Título (ex.: Aula Joins PostgreSQL)"
                                class="sm:col-span-5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none">
                            <input type="url" name="url" id="novo-link-url" required maxlength="500"
                                placeholder="https://..."
                                class="sm:col-span-5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs font-mono focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none">
                            <button type="submit"
                                class="sm:col-span-2 inline-flex items-center justify-center gap-1 px-3 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 dark:bg-blue-600 dark:hover:bg-blue-500 text-white text-xs font-semibold transition">
                                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                                <span>Salvar</span>
                            </button>
                        </form>
                    </div>

                    <!-- Resumo Teórico & Anotações -->
                    <div
                        class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="font-semibold text-sm text-slate-900 dark:text-slate-100">
                                    Resumo Teórico, Comandos &amp; Regras de Prova
                                </h2>
                                <span class="text-[11px] text-slate-400 dark:text-slate-500">Salvo direto no nó canônico</span>
                            </div>
                            <span id="status-resumo-salvo" class="text-xs font-medium text-emerald-600 dark:text-emerald-400 hidden">
                                ✓ Anotações salvas
                            </span>
                        </div>

                        <form action="{{ route('estudar.resumo', $conhecimento) }}" method="POST"
                            onsubmit="return salvarResumoAjax(event)" class="space-y-3">
                            @csrf
                            @method('PATCH')
                            <textarea name="resumo" id="textarea-resumo" rows="13"
                                placeholder="Escreva aqui seu resumo do tópico, sintaxe SQL, conceitos de Engenharia de Software, macetes da banca..."
                                class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-950 text-slate-900 dark:text-slate-100 p-4 text-sm leading-relaxed font-sans focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none">{{ $conhecimento->resumo }}</textarea>

                            <div class="flex justify-end">
                                <button type="submit" id="btn-salvar-resumo"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 dark:bg-blue-600 dark:hover:bg-blue-500 text-white text-xs font-semibold transition shadow-sm">
                                    <i data-lucide="save" class="w-3.5 h-3.5"></i>
                                    <span>Salvar Anotações</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </section>

                <!-- ABA 2: Flashcards do Tópico (Interface de virar carta com Espaço + Errei/Acertei) -->
                <section id="aba-flashcards" class="aba-conteudo hidden space-y-4">
                    <!-- Controles do Deck -->
                    <div class="flex flex-wrap items-center justify-between gap-2 bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl px-4 py-3 shadow-sm">
                        <div class="flex items-center gap-2 text-xs">
                            <button type="button" id="btn-deck-pendentes" onclick="alternarFiltroDeck('pendentes')"
                                class="px-3 py-1.5 rounded-lg font-semibold bg-blue-600 text-white transition">
                                Pendentes Hoje (<span id="deck-qtd-pendentes">0</span>)
                            </button>
                            <button type="button" id="btn-deck-todos" onclick="alternarFiltroDeck('todos')"
                                class="px-3 py-1.5 rounded-lg font-medium bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 transition">
                                Todos do Tópico (<span id="deck-qtd-todos">{{ $conhecimento->flashcards->count() }}</span>)
                            </button>
                        </div>

                        <button type="button" onclick="document.getElementById('box-novo-flashcard-sala').classList.toggle('hidden')"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            <span>Novo Flashcard</span>
                        </button>
                    </div>

                    <!-- Criar Flashcard Rápido (expansível) -->
                    <div id="box-novo-flashcard-sala"
                        class="hidden bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
                        <h3 class="font-semibold text-sm text-slate-900 dark:text-slate-100">Criar Flashcard neste Tópico</h3>
                        <form action="{{ route('flashcards.store') }}" method="POST"
                            onsubmit="return criarFlashcardAjax(event)" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @csrf
                            <input type="hidden" name="conhecimento_id" value="{{ $conhecimento->id }}">
                            <textarea name="pergunta" id="novo-card-pergunta" rows="2" required placeholder="Frente (Pergunta)..."
                                class="rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 p-2.5 text-xs focus:border-blue-500 outline-none"></textarea>
                            <textarea name="resposta" id="novo-card-resposta" rows="2" required placeholder="Verso (Resposta)..."
                                class="rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 p-2.5 text-xs focus:border-blue-500 outline-none"></textarea>
                            <div class="sm:col-span-2 flex justify-end gap-2">
                                <button type="button" onclick="document.getElementById('box-novo-flashcard-sala').classList.add('hidden')"
                                    class="px-3 py-1.5 rounded-lg text-xs text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">
                                    Cancelar
                                </button>
                                <button type="submit"
                                    class="px-3.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition">
                                    + Adicionar Carta
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Palco da Carta Ativa -->
                    <div id="deck-palco"
                        class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-2xl p-6 sm:p-8 shadow-sm text-center space-y-6">
                        <div class="flex items-center justify-between text-xs font-mono text-slate-400 dark:text-slate-500">
                            <span id="deck-progresso">Carta 1 de 1</span>
                            <span id="deck-intervalo" class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">D1</span>
                        </div>

                        <div class="space-y-3 py-4">
                            <span class="text-[11px] font-mono uppercase tracking-widest text-slate-400 dark:text-slate-500 block">
                                Pergunta
                            </span>
                            <p id="deck-pergunta"
                                class="text-lg sm:text-xl font-semibold text-slate-900 dark:text-slate-100 leading-relaxed whitespace-pre-line"></p>
                        </div>

                        <div id="deck-area-revelar">
                            <button type="button" onclick="virarCartaSala()"
                                class="inline-flex items-center gap-2.5 px-6 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white text-sm font-semibold transition shadow-sm">
                                <span>Mostrar Resposta</span>
                                <kbd class="text-[11px] font-mono px-1.5 py-0.5 rounded bg-blue-500/80 text-blue-50">Espaço</kbd>
                            </button>
                        </div>

                        <div id="deck-area-resposta" class="hidden pt-6 border-t border-slate-200 dark:border-slate-800 space-y-6">
                            <div class="space-y-2">
                                <span class="text-[11px] font-mono uppercase tracking-widest text-emerald-600 dark:text-emerald-400 block">
                                    Resposta
                                </span>
                                <p id="deck-resposta"
                                    class="text-base text-slate-800 dark:text-slate-200 leading-relaxed whitespace-pre-line"></p>
                            </div>

                            <div class="flex flex-wrap items-center justify-center gap-3">
                                <button type="button" onclick="responderCartaSala(false)"
                                    class="px-5 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-500/15 dark:hover:bg-rose-500/25 dark:text-rose-300 dark:border-rose-500/30 text-sm font-semibold transition">
                                    Errei (Volta D1)
                                </button>
                                <button type="button" onclick="responderCartaSala(true)"
                                    class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition shadow-sm">
                                    Acertei (Avança)
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Estado Fila Zerada / Concluída -->
                    <div id="deck-vazio"
                        class="hidden bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-2xl p-8 text-center shadow-sm space-y-3">
                        <div class="w-11 h-11 rounded-full bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400 flex items-center justify-center mx-auto">
                            <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                        </div>
                        <h3 id="deck-vazio-titulo" class="text-base font-bold text-slate-900 dark:text-slate-100">
                            Cartas em dia!
                        </h3>
                        <p id="deck-vazio-sub" class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                            Nenhuma carta vencida para este tópico agora.
                        </p>
                        <div class="pt-1 flex flex-wrap justify-center gap-2">
                            <button type="button" id="btn-estudar-todas-cartas" onclick="alternarFiltroDeck('todos')"
                                class="px-4 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 dark:border-slate-700 text-xs font-semibold transition">
                                Praticar todas as cartas do tópico
                            </button>
                            <button type="button" onclick="abrirModalImportarPacote({{ $conhecimento->id }})"
                                class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition">
                                Importar Pacote (JSON)
                            </button>
                        </div>
                    </div>
                </section>

                <!-- ABA 3: Questões do Tópico -->
                <section id="aba-questoes" class="aba-conteudo hidden space-y-4">
                    @if ($conhecimento->questoes->isNotEmpty())
                        <div class="flex flex-wrap items-center justify-between gap-2 bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl px-4 py-3 shadow-sm text-xs">
                            <span class="text-slate-600 dark:text-slate-300 font-medium">
                                {{ $conhecimento->questoes->count() }} {{ $conhecimento->questoes->count() === 1 ? 'questão disponível' : 'questões disponíveis' }}
                            </span>
                            <span id="resumo-questoes-sessao" class="font-mono text-slate-500 dark:text-slate-400">
                                Nesta sessão: 0 respondidas · 0 acertos
                            </span>
                        </div>
                    @endif

                    @forelse ($conhecimento->questoes as $indiceQ => $questao)
                        <article id="questao-card-{{ $questao->id }}"
                            class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-mono text-slate-500 dark:text-slate-400">
                                <span class="font-semibold text-slate-700 dark:text-slate-200">
                                    Q{{ $indiceQ + 1 }} · {{ $questao->banca?->nome ?? 'Geral' }}@if ($questao->ano) · {{ $questao->ano }}@endif
                                </span>
                                <span id="questao-stats-{{ $questao->id }}">
                                    Resolvida {{ $questao->vezes_resolvidas }}x
                                </span>
                            </div>

                            <p class="text-sm text-slate-900 dark:text-slate-100 leading-relaxed whitespace-pre-line">
                                {{ $questao->enunciado }}
                            </p>

                            @if ($questao->imagem_path)
                                <div class="rounded-lg border border-slate-200 dark:border-slate-800 p-2 bg-slate-50 dark:bg-slate-950 max-w-xl">
                                    <img src="{{ asset('storage/' . $questao->imagem_path) }}" alt="Imagem da questão"
                                        class="rounded max-h-64 object-contain">
                                </div>
                            @endif

                            <form action="{{ route('questoes.responder', $questao) }}" method="POST"
                                onsubmit="return responderQuestaoAjax(event, {{ $questao->id }})"
                                class="space-y-3">
                                @csrf
                                <div class="space-y-2">
                                    @foreach ($questao->alternativas ?? [] as $letra => $texto)
                                        @php $letraUpper = strtoupper(trim((string) $letra)); @endphp
                                        <label data-questao="{{ $questao->id }}" data-letra="{{ $letraUpper }}"
                                            class="alternativa-label flex items-start gap-3 p-3 rounded-lg border border-slate-200/90 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/40 cursor-pointer transition text-sm">
                                            <input type="radio" name="marcada" value="{{ $letraUpper }}" required
                                                class="mt-0.5 text-blue-600 focus:ring-blue-500">
                                            <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 shrink-0">
                                                {{ $letraUpper }}
                                            </span>
                                            <span class="text-slate-800 dark:text-slate-200 leading-snug">{{ $texto }}</span>
                                        </label>
                                    @endforeach
                                </div>

                                <!-- Feedback imediato da questão -->
                                <div id="questao-feedback-{{ $questao->id }}" class="hidden rounded-xl p-4 text-xs space-y-2"></div>

                                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                    <div class="flex items-center gap-2 text-xs">
                                        <span class="text-slate-500 dark:text-slate-400">Se errar:</span>
                                        <select name="causa_raiz"
                                            class="rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 px-2.5 py-1.5 text-xs focus:border-blue-500 outline-none">
                                            @foreach ($causasErro as $causa)
                                                <option value="{{ $causa->value }}">{{ $causa->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <button type="submit" id="btn-responder-{{ $questao->id }}"
                                        class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white text-xs font-semibold transition shadow-sm">
                                        Responder
                                    </button>
                                </div>
                            </form>
                        </article>
                    @empty
                        <div
                            class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-8 text-center space-y-3 shadow-sm">
                            <p class="text-sm text-slate-500 dark:text-slate-400">
                                Nenhuma questão vinculada a este tópico ainda.
                            </p>
                            <div class="flex flex-wrap justify-center gap-2">
                                <button type="button" onclick="abrirModalImportarPacote({{ $conhecimento->id }})"
                                    class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition">
                                    Importar Pacote (JSON)
                                </button>
                                <a href="{{ route('questoes.index', ['conhecimento_id' => $conhecimento->id]) }}"
                                    class="px-4 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                                    Ir para Banco de Questões →
                                </a>
                            </div>
                        </div>
                    @endforelse
                </section>
            </div>

            <!-- Coluna Direita (4 colunas): Concluir Sessão + Erros Pendentes + Histórico -->
            <aside class="lg:col-span-4 space-y-4 lg:sticky lg:top-6">
                <!-- Card Concluir Sessão -->
                <section
                    class="bg-white border-2 border-blue-500/40 dark:bg-slate-900 dark:border-blue-500/40 rounded-xl p-5 shadow-sm space-y-4">
                    <div>
                        <h2 class="font-bold text-sm text-slate-900 dark:text-slate-100">Concluir Sessão de Estudo</h2>
                        @if ($blocoCiclo)
                            <p class="text-[11px] text-blue-600 dark:text-blue-400 mt-0.5">
                                Abate automaticamente no Bloco {{ $blocoCiclo->ordem }} ({{ $blocoCiclo->conhecimento?->titulo }})
                            </p>
                        @endif
                    </div>

                    <form action="{{ route('praticas.store') }}" method="POST" onsubmit="limparTimerAoSalvar()"
                        class="space-y-3">
                        @csrf
                        <input type="hidden" name="conhecimento_id" value="{{ $conhecimento->id }}">
                        @if ($blocoCiclo)
                            <input type="hidden" name="ciclo_bloco_id" value="{{ $blocoCiclo->id }}">
                        @endif

                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">
                                    Tipo da Sessão
                                </label>
                                <select name="tipo"
                                    class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-2.5 py-2 text-xs focus:border-blue-500 outline-none">
                                    <option value="TEORIA" @selected($tipoSessaoPadrao === 'TEORIA')>Teoria (D0 → D1)</option>
                                    <option value="REVISAO_ATIVA" @selected($tipoSessaoPadrao === 'REVISAO_ATIVA')>Revisão Ativa</option>
                                    <option value="QUESTOES" @selected($tipoSessaoPadrao === 'QUESTOES')>Bateria de Questões</option>
                                </select>
                            </div>
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                        Minutos Líquidos
                                    </label>
                                </div>
                                <input type="number" name="minutos_liquidos" id="input-minutos-sessao"
                                    value="{{ $minutosUrl ?? 25 }}" min="1" max="600" required
                                    class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-2.5 py-2 text-xs font-mono font-bold focus:border-blue-500 outline-none">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">
                                    Questões extras
                                </label>
                                <input type="number" name="total_questoes" value="0" min="0"
                                    class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-2.5 py-2 text-xs font-mono focus:border-blue-500 outline-none">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">
                                    Acertos
                                </label>
                                <input type="number" name="acertos" value="0" min="0"
                                    class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-2.5 py-2 text-xs font-mono focus:border-blue-500 outline-none">
                            </div>
                        </div>
                        <p class="text-[11px] text-slate-400 dark:text-slate-500 leading-snug">
                            Questões da aba ao lado já são contabilizadas ao responder; preencha acima apenas baterias externas.
                        </p>

                        <button type="submit"
                            class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-sm flex items-center justify-center gap-1.5">
                            <i data-lucide="check" class="w-4 h-4"></i>
                            <span>Finalizar &amp; Atualizar Revisão</span>
                        </button>
                    </form>
                </section>

                <!-- Card Erros Pendentes deste Tópico -->
                <section
                    class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="font-semibold text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Armadilhas &amp; Erros Pendentes
                        </h2>
                        <button type="button" onclick="abrirModalErro({{ $conhecimento->id }})"
                            class="text-xs font-semibold text-rose-600 dark:text-rose-400 hover:underline">
                            + Erro
                        </button>
                    </div>

                    <div id="lista-erros-sala" class="space-y-2.5">
                        @forelse ($conhecimento->erros as $erro)
                            <div
                                class="p-3 rounded-lg bg-rose-50/70 border border-rose-200/80 dark:bg-rose-950/20 dark:border-rose-900/50 space-y-1 text-xs">
                                <span class="font-semibold text-rose-700 dark:text-rose-300 block">
                                    {{ $erro->causa_raiz->label() }}
                                </span>
                                <p class="text-slate-700 dark:text-slate-300 leading-snug">{{ $erro->conceito_chave }}</p>
                            </div>
                        @empty
                            <p id="erros-sala-vazio" class="text-xs text-slate-500 dark:text-slate-400">
                                Nenhum erro pendente neste assunto.
                            </p>
                        @endforelse
                    </div>
                </section>

                <!-- Histórico Recente do Tópico -->
                @if ($conhecimento->sessoes->isNotEmpty())
                    <section
                        class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
                        <h2 class="font-semibold text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Últimas Sessões
                        </h2>
                        <div class="divide-y divide-slate-200/80 dark:divide-slate-800 text-xs">
                            @foreach ($conhecimento->sessoes as $sessao)
                                <div class="py-2 flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <span class="font-mono text-slate-500 dark:text-slate-400">
                                            {{ $sessao->data_pratica?->format('d/m') }}
                                        </span>
                                        <span class="ml-1.5 font-medium text-slate-800 dark:text-slate-200">
                                            {{ $sessao->tipo }}
                                        </span>
                                    </div>
                                    <span class="font-mono text-slate-600 dark:text-slate-300 shrink-0">
                                        {{ $sessao->minutos_liquidos }} min
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif
            </aside>
        </div>
    </div>

    @include('partials.modal-importar-pacote')

    <script>
        const CSRF_TOKEN = @json(csrf_token());
        const CONHECIMENTO_ID = {{ $conhecimento->id }};
        const STORAGE_KEY = 'hipomnema_timer_' + CONHECIMENTO_ID;
        const TAB_STORAGE_KEY = 'hipomnema_tab_' + CONHECIMENTO_ID;
        const MINUTOS_URL = @json($minutosUrl);

        // ==============================
        // 1. CRONÔMETRO PERSISTENTE
        // ==============================
        let timerState = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
        const inputMinutosSessao = document.getElementById('input-minutos-sessao');
        let minutosEditadosManualmente = false;

        inputMinutosSessao.addEventListener('input', () => {
            minutosEditadosManualmente = true;
        });

        if (MINUTOS_URL && (!timerState || (!timerState.rodando && (timerState.acumuladoSeg || 0) === 0))) {
            timerState = {
                acumuladoSeg: 0,
                rodando: true,
                inicioTimestamp: Date.now(),
                modo: 'url',
                alvoSeg: MINUTOS_URL * 60
            };
            localStorage.setItem(STORAGE_KEY, JSON.stringify(timerState));
        } else if (!timerState) {
            timerState = {
                acumuladoSeg: 0,
                rodando: false,
                inicioTimestamp: null,
                modo: MINUTOS_URL ? 'url' : 'livre',
                alvoSeg: MINUTOS_URL ? MINUTOS_URL * 60 : null
            };
        } else if (timerState.modo === 'url' && !timerState.alvoSeg && MINUTOS_URL) {
            timerState.alvoSeg = MINUTOS_URL * 60;
        }

        function segundosTotais() {
            if (!timerState.rodando || !timerState.inicioTimestamp) {
                return timerState.acumuladoSeg || 0;
            }
            return (timerState.acumuladoSeg || 0) + Math.floor((Date.now() - timerState.inicioTimestamp) / 1000);
        }

        function formatarTempo(seg) {
            const h = String(Math.floor(seg / 3600)).padStart(2, '0');
            const m = String(Math.floor((seg % 3600) / 60)).padStart(2, '0');
            const s = String(seg % 60).padStart(2, '0');
            return `${h}:${m}:${s}`;
        }

        function atualizarTelaTimer() {
            const decorrido = segundosTotais();
            let exibicao = decorrido;
            let alvoSeg = null;

            if (timerState.modo === 'url' && (timerState.alvoSeg || MINUTOS_URL)) {
                alvoSeg = timerState.alvoSeg || (MINUTOS_URL * 60);
                exibicao = Math.max(0, alvoSeg - decorrido);
            } else if (timerState.modo === 'pomodoro25') {
                alvoSeg = 25 * 60;
                exibicao = Math.max(0, alvoSeg - decorrido);
            } else if (timerState.modo === 'pomodoro50') {
                alvoSeg = 50 * 60;
                exibicao = Math.max(0, alvoSeg - decorrido);
            }

            const displayEl = document.getElementById('timer-display');
            const sublabelEl = document.getElementById('timer-sublabel');
            displayEl.textContent = formatarTempo(exibicao);

            if (alvoSeg !== null && decorrido >= alvoSeg) {
                displayEl.classList.remove('text-blue-600', 'dark:text-blue-400');
                displayEl.classList.add('text-emerald-600', 'dark:text-emerald-400');
                sublabelEl.textContent = `Meta concluída · ${Math.round(decorrido / 60)} min decorridos`;
            } else {
                displayEl.classList.add('text-blue-600', 'dark:text-blue-400');
                displayEl.classList.remove('text-emerald-600', 'dark:text-emerald-400');
                const minDec = Math.floor(decorrido / 60);
                sublabelEl.textContent = timerState.rodando
                    ? `Rodando · ${minDec} min decorrido(s)`
                    : (decorrido > 0 ? `Pausado · ${minDec} min decorrido(s)` : 'Pronto para iniciar');
            }

            document.getElementById('btn-timer-toggle').textContent = timerState.rodando ? 'Pausar' : 'Iniciar';

            if (!minutosEditadosManualmente && (timerState.rodando || decorrido > 0)) {
                inputMinutosSessao.value = Math.max(1, Math.round(decorrido / 60));
            }
        }

        function toggleTimer() {
            if (timerState.rodando) {
                timerState.acumuladoSeg = segundosTotais();
                timerState.rodando = false;
                timerState.inicioTimestamp = null;
            } else {
                timerState.rodando = true;
                timerState.inicioTimestamp = Date.now();
            }
            localStorage.setItem(STORAGE_KEY, JSON.stringify(timerState));
            atualizarTelaTimer();
        }

        function resetarTimer() {
            timerState = {
                acumuladoSeg: 0,
                rodando: false,
                inicioTimestamp: null,
                modo: timerState.modo,
                alvoSeg: timerState.modo === 'url' && MINUTOS_URL ? MINUTOS_URL * 60 : null
            };
            minutosEditadosManualmente = false;
            localStorage.setItem(STORAGE_KEY, JSON.stringify(timerState));
            atualizarTelaTimer();
        }

        function mudarModoTimer() {
            timerState.modo = document.getElementById('timer-modo').value;
            if (timerState.modo === 'url' && MINUTOS_URL) {
                timerState.alvoSeg = MINUTOS_URL * 60;
            }
            localStorage.setItem(STORAGE_KEY, JSON.stringify(timerState));
            atualizarTelaTimer();
        }

        function limparTimerAoSalvar() {
            localStorage.removeItem(STORAGE_KEY);
        }

        const selectModo = document.getElementById('timer-modo');
        if ([...selectModo.options].some(o => o.value === timerState.modo)) {
            selectModo.value = timerState.modo;
        }
        atualizarTelaTimer();
        setInterval(atualizarTelaTimer, 1000);

        // ==============================
        // 2. ABAS COM PERSISTÊNCIA
        // ==============================
        function abrirAba(id) {
            document.querySelectorAll('.aba-conteudo').forEach(el => el.classList.add('hidden'));
            const alvo = document.getElementById(id);
            if (alvo) alvo.classList.remove('hidden');

            document.querySelectorAll('.aba-btn').forEach(btn => {
                btn.classList.remove('bg-blue-600', 'text-white', 'shadow-sm');
                btn.classList.add('bg-white', 'dark:bg-slate-900', 'text-slate-600', 'dark:text-slate-300', 'border', 'border-slate-200', 'dark:border-slate-800');
            });

            const ativo = document.getElementById('tab-' + id);
            if (ativo) {
                ativo.classList.remove('bg-white', 'dark:bg-slate-900', 'text-slate-600', 'dark:text-slate-300', 'border', 'border-slate-200', 'dark:border-slate-800');
                ativo.classList.add('bg-blue-600', 'text-white', 'shadow-sm');
            }

            localStorage.setItem(TAB_STORAGE_KEY, id);
            if (window.lucide) lucide.createIcons();
        }

        const savedTab = localStorage.getItem(TAB_STORAGE_KEY);
        if (savedTab && document.getElementById(savedTab)) {
            abrirAba(savedTab);
        }

        // ==============================
        // 3. ABA 1: LINKS E RESUMO AJAX
        // ==============================
        function renderizarLinksSalvos(links) {
            const container = document.getElementById('lista-links-salvos');
            if (!links || links.length === 0) {
                container.innerHTML = '<p id="links-vazio-msg" class="text-xs text-slate-400 dark:text-slate-500 italic">Nenhum link salvo neste tópico ainda.</p>';
                return;
            }
            const baseUrl = @json(url('/estudar/' . $conhecimento->id . '/links'));
            container.innerHTML = links.map((link, idx) => `
                <div class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-lg border border-slate-200/90 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/60">
                    <a href="${escapeHtml(link.url)}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-2.5 min-w-0 flex-1 group">
                        <i data-lucide="external-link" class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400 shrink-0"></i>
                        <div class="min-w-0">
                            <span class="text-xs font-semibold text-slate-800 dark:text-slate-100 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition block truncate">${escapeHtml(link.titulo || link.url)}</span>
                            <span class="text-[11px] font-mono text-slate-400 dark:text-slate-500 block truncate">${escapeHtml(link.url)}</span>
                        </div>
                    </a>
                    <form action="${baseUrl}/${idx}" method="POST" onsubmit="return removerLinkAjax(event, ${idx})">
                        <button type="submit" title="Remover link" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:text-rose-400 dark:hover:bg-rose-950/40 transition">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                    </form>
                </div>
            `).join('');
            if (window.lucide) lucide.createIcons();
        }

        async function adicionarLinkAjax(e) {
            e.preventDefault();
            const form = e.target;
            const resp = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({
                    titulo: document.getElementById('novo-link-titulo').value,
                    url: document.getElementById('novo-link-url').value
                })
            });
            if (!resp.ok) {
                form.submit();
                return false;
            }
            const data = await resp.json();
            renderizarLinksSalvos(data.links);
            form.reset();
            return false;
        }

        async function removerLinkAjax(e, idx) {
            e.preventDefault();
            const form = e.target;
            const resp = await fetch(form.action, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                }
            });
            if (!resp.ok) {
                form.submit();
                return false;
            }
            const data = await resp.json();
            renderizarLinksSalvos(data.links);
            return false;
        }

        async function salvarResumoAjax(e) {
            e.preventDefault();
            const form = e.target;
            const statusEl = document.getElementById('status-resumo-salvo');
            const resp = await fetch(form.action, {
                method: 'PATCH',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({
                    resumo: document.getElementById('textarea-resumo').value
                })
            });
            if (!resp.ok) {
                form.submit();
                return false;
            }
            statusEl.classList.remove('hidden');
            setTimeout(() => statusEl.classList.add('hidden'), 3000);
            return false;
        }

        // ==============================
        // 4. ABA 2: FLASHCARDS INTERATIVOS
        // ==============================
        let todosFlashcards = @json($flashcardsJson);
        let filtroDeck = todosFlashcards.some(c => c.vencido) ? 'pendentes' : 'todos';
        let indiceDeck = 0;

        function filaAtualDeck() {
            return filtroDeck === 'pendentes'
                ? todosFlashcards.filter(c => c.vencido)
                : todosFlashcards;
        }

        function alternarFiltroDeck(modo) {
            filtroDeck = modo;
            indiceDeck = 0;
            renderizarDeck();
        }

        function renderizarDeck() {
            const pendentesCount = todosFlashcards.filter(c => c.vencido).length;
            document.getElementById('deck-qtd-pendentes').textContent = pendentesCount;
            document.getElementById('deck-qtd-todos').textContent = todosFlashcards.length;
            document.getElementById('count-flashcards-aba').textContent = todosFlashcards.length;

            const btnPend = document.getElementById('btn-deck-pendentes');
            const btnTodos = document.getElementById('btn-deck-todos');
            if (filtroDeck === 'pendentes') {
                btnPend.className = 'px-3 py-1.5 rounded-lg font-semibold bg-blue-600 text-white transition';
                btnTodos.className = 'px-3 py-1.5 rounded-lg font-medium bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 transition';
            } else {
                btnTodos.className = 'px-3 py-1.5 rounded-lg font-semibold bg-blue-600 text-white transition';
                btnPend.className = 'px-3 py-1.5 rounded-lg font-medium bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 transition';
            }

            const fila = filaAtualDeck();
            const palco = document.getElementById('deck-palco');
            const vazio = document.getElementById('deck-vazio');

            if (fila.length === 0) {
                palco.classList.add('hidden');
                vazio.classList.remove('hidden');
                const btnTodas = document.getElementById('btn-estudar-todas-cartas');
                if (todosFlashcards.length === 0) {
                    document.getElementById('deck-vazio-titulo').textContent = 'Nenhum flashcard neste tópico';
                    document.getElementById('deck-vazio-sub').textContent = 'Crie uma carta acima ou importe um pacote JSON para começar a revisão ativa.';
                    btnTodas.classList.add('hidden');
                } else {
                    document.getElementById('deck-vazio-titulo').textContent = 'Cartas de hoje em dia!';
                    document.getElementById('deck-vazio-sub').textContent = `Você já revisou todas as cartas pendentes deste tópico (${todosFlashcards.length} no total).`;
                    btnTodas.classList.remove('hidden');
                }
                return;
            }

            if (indiceDeck >= fila.length) indiceDeck = 0;
            const carta = fila[indiceDeck];

            vazio.classList.add('hidden');
            palco.classList.remove('hidden');
            document.getElementById('deck-progresso').textContent = `Carta ${indiceDeck + 1} de ${fila.length}`;
            document.getElementById('deck-intervalo').textContent = `D${carta.intervalo_dias}`;
            document.getElementById('deck-pergunta').textContent = carta.pergunta;
            document.getElementById('deck-resposta').textContent = carta.resposta;
            document.getElementById('deck-area-revelar').classList.remove('hidden');
            document.getElementById('deck-area-resposta').classList.add('hidden');
        }

        function virarCartaSala() {
            document.getElementById('deck-area-revelar').classList.add('hidden');
            document.getElementById('deck-area-resposta').classList.remove('hidden');
        }

        async function responderCartaSala(acertou) {
            const fila = filaAtualDeck();
            const carta = fila[indiceDeck];
            if (!carta) return;

            const resp = await fetch(carta.responder_url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({ acertou: acertou ? 1 : 0 })
            });

            if (resp.ok) {
                const data = await resp.json();
                carta.intervalo_dias = data.intervalo_dias;
                carta.proxima_revisao = data.proxima_revisao;
                carta.vencido = false;
                if (filtroDeck === 'todos') {
                    indiceDeck = (indiceDeck + 1) % fila.length;
                }
                renderizarDeck();
            }
        }

        async function criarFlashcardAjax(e) {
            e.preventDefault();
            const form = e.target;
            const pergunta = document.getElementById('novo-card-pergunta').value;
            const resposta = document.getElementById('novo-card-resposta').value;

            const resp = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({
                    conhecimento_id: CONHECIMENTO_ID,
                    pergunta,
                    resposta
                })
            });

            if (!resp.ok) {
                form.submit();
                return false;
            }

            const data = await resp.json();
            const novo = data.card;
            novo.responder_url = @json(url('/flashcards')) + '/' + novo.id + '/responder';
            todosFlashcards.unshift(novo);
            filtroDeck = 'pendentes';
            indiceDeck = 0;
            form.reset();
            document.getElementById('box-novo-flashcard-sala').classList.add('hidden');
            renderizarDeck();
            return false;
        }

        document.addEventListener('keydown', function (e) {
            const abaFlashcards = document.getElementById('aba-flashcards');
            if (!abaFlashcards || abaFlashcards.classList.contains('hidden')) return;
            if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) return;

            const btnArea = document.getElementById('deck-area-revelar');
            if (e.code === 'Space' && btnArea && !btnArea.classList.contains('hidden')) {
                e.preventDefault();
                virarCartaSala();
            }
        });

        renderizarDeck();

        // ==============================
        // 5. ABA 3: QUESTÕES COM FEEDBACK IMEDIATO
        // ==============================
        let questoesRespondidasSessao = 0;
        let questoesAcertosSessao = 0;

        async function responderQuestaoAjax(e, questaoId) {
            e.preventDefault();
            const form = e.target;
            const marcadaEl = form.querySelector('input[name="marcada"]:checked');
            if (!marcadaEl) return false;

            const causaEl = form.querySelector('select[name="causa_raiz"]');
            const btn = document.getElementById('btn-responder-' + questaoId);
            btn.disabled = true;

            const resp = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({
                    marcada: marcadaEl.value,
                    causa_raiz: causaEl ? causaEl.value : null
                })
            });

            if (!resp.ok) {
                btn.disabled = false;
                form.submit();
                return false;
            }

            const data = await resp.json();

            // Destacar alternativas
            form.querySelectorAll('.alternativa-label').forEach(label => {
                const letra = label.dataset.letra;
                label.classList.remove(
                    'border-emerald-500', 'bg-emerald-50', 'dark:bg-emerald-500/15',
                    'border-rose-500', 'bg-rose-50', 'dark:bg-rose-500/15'
                );
                if (letra === data.gabarito) {
                    label.classList.add('border-emerald-500', 'bg-emerald-50', 'dark:bg-emerald-500/15');
                } else if (!data.acertou && letra === data.marcada) {
                    label.classList.add('border-rose-500', 'bg-rose-50', 'dark:bg-rose-500/15');
                }
            });

            // Exibir feedback e comentário
            const fb = document.getElementById('questao-feedback-' + questaoId);
            fb.classList.remove('hidden', 'bg-emerald-50', 'border-emerald-200', 'text-emerald-800', 'dark:bg-emerald-500/15', 'dark:border-emerald-500/30', 'dark:text-emerald-300',
                'bg-rose-50', 'border-rose-200', 'text-rose-800', 'dark:bg-rose-500/15', 'dark:border-rose-500/30', 'dark:text-rose-300');

            if (data.acertou) {
                fb.classList.add('border', 'bg-emerald-50', 'border-emerald-200', 'text-emerald-800', 'dark:bg-emerald-500/15', 'dark:border-emerald-500/30', 'dark:text-emerald-300');
                questoesAcertosSessao++;
            } else {
                fb.classList.add('border', 'bg-rose-50', 'border-rose-200', 'text-rose-800', 'dark:bg-rose-500/15', 'dark:border-rose-500/30', 'dark:text-rose-300');
            }
            questoesRespondidasSessao++;

            let htmlFeedback = `<p class="font-semibold">${escapeHtml(data.mensagem)}</p>`;
            if (data.comentario) {
                htmlFeedback += `<p class="text-slate-700 dark:text-slate-200 leading-relaxed pt-1 border-t border-current/15"><strong>Comentário:</strong> ${escapeHtml(data.comentario)}</p>`;
            }
            fb.innerHTML = htmlFeedback;
            fb.classList.remove('hidden');

            document.getElementById('questao-stats-' + questaoId).textContent = `Resolvida ${data.vezes_resolvidas}x`;

            const resumoEl = document.getElementById('resumo-questoes-sessao');
            if (resumoEl) {
                resumoEl.textContent = `Nesta sessão: ${questoesRespondidasSessao} respondidas · ${questoesAcertosSessao} acertos`;
            }

            // Atualizar badge de domínio e lista de erros na lateral se errou
            if (!data.acertou) {
                const badge = document.getElementById('badge-estado-topico');
                if (badge && data.estado_classes) {
                    badge.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-medium ' + data.estado_classes;
                    badge.textContent = `${data.estado_label} (D${data.intervalo_dias})`;
                }
                if (data.erro) {
                    const listaErros = document.getElementById('lista-erros-sala');
                    const vazioErros = document.getElementById('erros-sala-vazio');
                    if (vazioErros) vazioErros.remove();
                    const novoErro = document.createElement('div');
                    novoErro.className = 'p-3 rounded-lg bg-rose-50/70 border border-rose-200/80 dark:bg-rose-950/20 dark:border-rose-900/50 space-y-1 text-xs';
                    novoErro.innerHTML = `<span class="font-semibold text-rose-700 dark:text-rose-300 block">${escapeHtml(data.erro.causa_label)}</span><p class="text-slate-700 dark:text-slate-300 leading-snug">${escapeHtml(data.erro.conceito_chave)}</p>`;
                    listaErros.prepend(novoErro);
                }
            }

            btn.disabled = false;
            btn.textContent = 'Responder novamente';
            return false;
        }

        function escapeHtml(str) {
            return String(str ?? '').replace(/[&<>"']/g, m => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
            })[m]);
        }
    </script>
@endsection
