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
        $questoesRespondidasHoje = $conhecimento->questoes->filter(fn ($questao) => $questao->ultima_resposta_em?->isToday());
        $qtdQuestoesRespondidasHoje = $questoesRespondidasHoje->count();
        $qtdQuestoesAcertosHoje = $questoesRespondidasHoje->where('ultima_resposta_acertou', true)->count();
        $qtdFlashcardsRespondidosHoje = $conhecimento->flashcards->filter(
            fn ($card) => $card->updated_at?->isToday() && ($card->revisoes_certas + $card->revisoes_erradas) > 0
        )->count();
        $respostaFlash = session('questao_respondida');
        $bancaNomeBusca = $objetivo?->banca?->nome ?? 'concurso';
        $termoBusca = $conhecimento->titulo;
    @endphp

    <div class="space-y-6">
        <!-- Barra Superior da Sala de Estudos -->
        <div
            class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1 min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                    <a href="{{ route('dashboard') }}" class="hover:text-blue-600 dark:hover:text-blue-400 transition">Hoje</a>
                    @if ($conhecimento->pai)
                        <span>›</span>
                        <a href="{{ route('estudar.show', $conhecimento->pai) }}"
                            class="truncate max-w-[220px] hover:text-blue-600 dark:hover:text-blue-400 transition"
                            title="Ver visão geral do tema">
                            Ver visão geral do tema
                        </a>
                    @endif
                    <span id="badge-estado-topico"
                        class="px-2 py-0.5 rounded-full text-[11px] font-medium {{ $conhecimento->estado_dominio->badgeClasses() }}">
                        {{ $conhecimento->estado_dominio->label() }} (D{{ $conhecimento->intervalo_dias }})
                    </span>
                    @if ($blocoCiclo)
                        <span
                            class="px-2 py-0.5 rounded-full text-[11px] font-mono font-medium bg-blue-50 text-blue-700 border border-blue-200/80 dark:bg-blue-500/15 dark:text-blue-300 dark:border-blue-500/30">
                            Ciclo #{{ $blocoCiclo->ordem }} · {{ $blocoCiclo->minutos_feitos }}/{{ $blocoCiclo->minutos_meta }}m
                        </span>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                        {{ $conhecimento->titulo }}
                    </h1>
                    <button type="button" onclick="abrirModalImportarPacote({{ $conhecimento->id }})"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 hover:bg-slate-100 text-slate-600 border border-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-300 dark:border-slate-700 text-xs font-medium transition">
                        <i data-lucide="package-plus" class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400"></i>
                        <span>Importar JSON</span>
                    </button>
                </div>
            </div>

        </div>

        @if ($ehContexto)
            <section class="rounded-xl border border-blue-200 bg-blue-50/70 dark:border-blue-900/60 dark:bg-blue-950/20 p-4 shadow-sm">
                <p class="text-[11px] font-bold uppercase tracking-wider text-blue-700 dark:text-blue-300">Contexto antes do aprofundamento</p>
                <p class="mt-1 text-sm text-slate-700 dark:text-slate-200">Este é o tema geral. Leia o resumo e entenda a estrutura antes de escolher um subtema para estudar em profundidade.</p>
            </section>
        @endif

        <!-- Grid Principal: Área de Estudo (Esquerda) + Fechamento da Sessão (Direita) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- Coluna Esquerda (8 colunas): Abas de Conteúdo -->
            <div id="painel-questoes" class="relative min-h-0 lg:col-span-9 space-y-4 h-[calc(100vh-10rem)] overflow-y-auto overscroll-contain lg:pr-2">
                <button type="button" data-voltar-topo="painel-questoes"
                    class="hidden fixed z-40 items-center gap-1.5 px-3 py-2 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-semibold shadow-lg transition"
                    aria-label="Voltar ao início das questões">
                    <i data-lucide="arrow-up" class="w-3.5 h-3.5"></i>
                    Início
                </button>
                <!-- Navegação das Abas -->
                <div class="flex items-center gap-2 border-b border-slate-200 dark:border-slate-800 pb-3 overflow-x-auto">
                    <button type="button" onclick="abrirAba('aba-material')" id="tab-aba-material"
                        class="aba-btn shrink-0 inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold bg-blue-600 text-white transition shadow-sm">
                        <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                        <span>Roteiro, Links &amp; Resumo</span>
                    </button>
                    <button type="button" onclick="abrirAba('aba-flashcards')" id="tab-aba-flashcards"
                        class="aba-btn shrink-0 inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                        <i data-lucide="layers" class="w-3.5 h-3.5"></i>
                        <span>Flashcards (<span id="count-flashcards-aba">{{ $conhecimento->flashcards->count() }}</span>)</span>
                    </button>
                    <button type="button" onclick="abrirAba('aba-questoes')" id="tab-aba-questoes"
                        class="aba-btn shrink-0 inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                        <i data-lucide="circle-help" class="w-3.5 h-3.5"></i>
                        <span>Questões ({{ $conhecimento->questoes->count() }})</span>
                    </button>
                </div>

                <!-- ABA 1: Roteiro, Links & Resumo -->
                <section id="aba-material" class="aba-conteudo space-y-4">
                    @if ($conhecimento->filhos->isNotEmpty())
                        <div
                            class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
                            <div class="flex items-center justify-between">
                                <h2 class="font-semibold text-sm text-slate-900 dark:text-slate-100">Subitens de {{ $conhecimento->titulo }}</h2>
                                <span class="text-xs font-mono text-slate-400">{{ $conhecimento->filhos->count() }} itens</span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @foreach ($conhecimento->filhos as $filho)
                                    <a href="{{ route('estudar.show', array_filter(['conhecimento' => $filho->id, 'ciclo_bloco_id' => $blocoCiclo?->id, 'minutos' => $ehContexto && $blocoCiclo ? $minutosSubtema : $minutosUrl, 'modo' => $modoUrl, 'grupo_id' => $ehContexto ? $conhecimento->id : $grupoId, 'subtema_indice' => $ehContexto ? $loop->index : $subtemaIndice, 'subtemas_total' => $subtemasTotal])) }}"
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

                    <!-- Resumo Teórico & Guia de Autoexplicação (Efeito Geração) -->
                    <div
                        class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="font-semibold text-sm text-slate-900 dark:text-slate-100">
                                    Resumo &amp; Guia de Autoexplicação
                                </h2>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500">
                                    Escreva com suas palavras para fixar pelo Efeito Geração.
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span id="status-resumo-salvo" class="text-xs font-medium text-emerald-600 dark:text-emerald-400 hidden">
                                    ✓ Salvo
                                </span>
                                <button type="button" onclick="inserirEstruturaGuiada()"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200/80 text-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 text-[11px] font-semibold transition">
                                    <i data-lucide="sparkles" class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400"></i>
                                    <span>Inserir Estrutura Guiada</span>
                                </button>
                            </div>
                        </div>

                        <form action="{{ route('estudar.resumo', $conhecimento) }}" method="POST"
                            onsubmit="return salvarResumoAjax(event)" class="space-y-3">
                            @csrf
                            @method('PATCH')

                            <!-- Barra de formatação Markdown -->
                            <div class="flex flex-wrap items-center justify-between gap-2 px-2.5 py-1.5 rounded-xl bg-[var(--bg-base)] border border-[var(--border-subtle)]">
                                <div class="flex flex-wrap items-center gap-1" role="toolbar" aria-label="Formatação Markdown">
                                    <button type="button" onclick="aplicarMarkdown('bold')" title="Negrito (Ctrl+B)"
                                        class="px-2 py-1 rounded-md text-xs font-bold text-[var(--text-secondary)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-surface-hover)] theme-transition">B</button>
                                    <button type="button" onclick="aplicarMarkdown('italic')" title="Itálico (Ctrl+I)"
                                        class="px-2 py-1 rounded-md text-xs italic font-serif text-[var(--text-secondary)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-surface-hover)] theme-transition">I</button>
                                    <button type="button" onclick="aplicarMarkdown('heading')" title="Título (### )"
                                        class="px-2 py-1 rounded-md text-xs font-mono font-semibold text-[var(--text-secondary)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-surface-hover)] theme-transition">H</button>
                                    <button type="button" onclick="aplicarMarkdown('list')" title="Lista (- item)"
                                        class="px-2 py-1 rounded-md text-xs text-[var(--text-secondary)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-surface-hover)] theme-transition">• Lista</button>
                                    <button type="button" onclick="aplicarMarkdown('code')" title="Código (`código`)"
                                        class="px-2 py-1 rounded-md text-[11px] font-mono text-[var(--text-secondary)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-surface-hover)] theme-transition">&lt;/&gt;</button>
                                    <button type="button" onclick="aplicarMarkdown('quote')" title="Destaque / Regra (> )"
                                        class="px-2 py-1 rounded-md text-xs font-serif text-[var(--text-secondary)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-surface-hover)] theme-transition">”</button>
                                </div>

                                <div class="inline-flex items-center p-0.5 rounded-lg bg-[var(--bg-surface)] border border-[var(--border-subtle)] text-[11px] font-medium">
                                    <button type="button" id="btn-resumo-editar" onclick="alternarModoResumo('editar')"
                                        class="px-2.5 py-1 rounded-md bg-[var(--bg-surface-hover)] text-[var(--text-primary)] theme-transition">Editar</button>
                                    <button type="button" id="btn-resumo-preview" onclick="alternarModoResumo('preview')"
                                        class="px-2.5 py-1 rounded-md text-[var(--text-secondary)] hover:text-[var(--text-primary)] theme-transition">Visualizar</button>
                                </div>
                            </div>

                            <textarea name="resumo" id="textarea-resumo" rows="12"
                                placeholder="Anote aqui definições, macetes, sintaxes e regras de prova... (suporta Markdown: **negrito**, *itálico*, ### título, - lista, `código`)"
                                class="input-token w-full rounded-xl p-4 text-sm leading-relaxed font-sans">{{ $conhecimento->resumo }}</textarea>

                            <div id="preview-resumo"
                                class="hidden min-h-[260px] w-full rounded-xl border border-[var(--border-subtle)] bg-[var(--bg-base)] text-[var(--text-primary)] p-4 text-sm leading-relaxed space-y-2"></div>

                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] text-[var(--text-muted)] font-mono">Suporta Markdown simples · Ctrl+B / Ctrl+I</span>
                                <button type="submit" id="btn-salvar-resumo"
                                    class="btn-primary-token inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold shadow-sm">
                                    <span>Salvar Anotações</span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Links & Materiais de Apoio -->
                    <div
                        class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="font-semibold text-sm text-slate-900 dark:text-slate-100">Links &amp; Materiais de Apoio</h2>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <a href="https://www.youtube.com/results?search_query={{ urlencode($termoBusca . ' concurso aula') }}"
                                    target="_blank" rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-medium bg-rose-50 text-rose-700 hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300 dark:hover:bg-rose-500/20 transition">
                                    <i data-lucide="video" class="w-3 h-3"></i>
                                    <span>Vídeo-aulas</span>
                                </a>
                                <a href="https://www.google.com/search?q={{ urlencode('questoes ' . $bancaNomeBusca . ' ' . $termoBusca) }}"
                                    target="_blank" rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-medium bg-blue-50 text-blue-700 hover:bg-blue-100 dark:bg-blue-500/10 dark:text-blue-300 dark:hover:bg-blue-500/20 transition">
                                    <i data-lucide="search" class="w-3 h-3"></i>
                                    <span>Questões</span>
                                </a>
                                <a href="https://www.google.com/search?q={{ urlencode($termoBusca . ' resumo concurso') }}"
                                    target="_blank" rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-medium bg-slate-100 text-slate-700 hover:bg-slate-200/70 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 transition">
                                    <i data-lucide="book-open" class="w-3 h-3"></i>
                                    <span>Teoria</span>
                                </a>
                            </div>
                        </div>

                        <!-- Lista de Links Salvos -->
                        <div id="lista-links-salvos" class="space-y-2">
                            @forelse ($linksSalvos->sortBy('ordem')->values() as $idx => $link)
                                <div
                                    class="flex items-center justify-between gap-3 px-3 py-2 rounded-lg border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/60">
                                    <a href="{{ $link['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer"
                                        class="flex items-center gap-2 min-w-0 flex-1 group">
                                        <i data-lucide="external-link"
                                            class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400 shrink-0"></i>
                                        <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-200 text-slate-600 dark:bg-slate-800 dark:text-slate-300 shrink-0">
                                            {{ ($link['ordem'] ?? $idx + 1) }} · {{ match($link['etapa'] ?? 'CONCEITO') { 'APROFUNDAMENTO' => 'Aprofundamento', 'EXERCICIOS' => 'Questões', default => 'Conceito' } }}
                                        </span>
                                        <span
                                            class="text-xs font-medium text-slate-800 dark:text-slate-100 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition truncate">
                                            {{ $link['titulo'] ?? $link['url'] }}
                                        </span>
                                    </a>
                                    <label class="inline-flex items-center gap-1 text-[10px] text-slate-500"><input type="checkbox" class="link-concluido" data-link-chave="{{ $link['url'] ?? $idx }}"> Feito</label>
                                    <form action="{{ route('estudar.links.destroy', [$conhecimento, $idx]) }}" method="POST"
                                        onsubmit="return removerLinkAjax(event, {{ $idx }})">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Remover link"
                                            class="p-1 rounded text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 transition">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>
                                </div>
                            @empty
                                <p id="links-vazio-msg" class="text-xs text-slate-400 dark:text-slate-500">
                                    Nenhum link salvo ainda.
                                </p>
                            @endforelse
                        </div>

                        <!-- Adicionar Link -->
                        <form id="form-adicionar-link" action="{{ route('estudar.links.store', $conhecimento) }}" method="POST"
                            onsubmit="return adicionarLinkAjax(event)"
                            class="pt-2 border-t border-slate-200/70 dark:border-slate-800 flex flex-wrap sm:flex-nowrap gap-2">
                            @csrf
                            <input type="text" name="titulo" id="novo-link-titulo" required maxlength="140"
                                placeholder="Título do link"
                                class="flex-1 min-w-[140px] rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-1.5 text-xs focus:border-blue-500 outline-none">
                            <input type="url" name="url" id="novo-link-url" required maxlength="500"
                                placeholder="https://..."
                                class="flex-1 min-w-[180px] rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-1.5 text-xs font-mono focus:border-blue-500 outline-none">
                            <select name="etapa" class="rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-2 py-1.5 text-xs"><option value="CONCEITO">1 · Conceito</option><option value="APROFUNDAMENTO">2 · Aprofundamento</option><option value="EXERCICIOS">3 · Questões</option></select>
                            <button type="submit"
                                class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 dark:bg-blue-600 dark:hover:bg-blue-500 text-white text-xs font-semibold transition shrink-0">
                                + Salvar
                            </button>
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
                            <div class="flex flex-wrap items-center justify-center gap-3">
                                <button type="button" onclick="navegarCartaSala(-1)"
                                    class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-white hover:bg-slate-50 text-slate-600 border border-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-300 dark:border-slate-700 text-sm font-semibold transition">
                                    <span aria-hidden="true">←</span>
                                    <span>Voltar</span>
                                </button>
                                <button type="button" onclick="virarCartaSala()"
                                    class="inline-flex items-center gap-2.5 px-6 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white text-sm font-semibold transition shadow-sm">
                                    <span>Mostrar Resposta</span>
                                    <kbd class="text-[11px] font-mono px-1.5 py-0.5 rounded bg-blue-500/80 text-blue-50">Espaço</kbd>
                                </button>
                                <button type="button" onclick="navegarCartaSala(1)"
                                    class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-white hover:bg-slate-50 text-slate-600 border border-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-300 dark:border-slate-700 text-sm font-semibold transition">
                                    <span>Próximo</span>
                                    <span aria-hidden="true">→</span>
                                </button>
                            </div>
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
                        <div class="pt-1 flex justify-center">
                            <button type="button" id="btn-estudar-todas-cartas" onclick="alternarFiltroDeck('todos')"
                                class="px-4 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 dark:border-slate-700 text-xs font-semibold transition">
                                Praticar todas as cartas do tópico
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
                                Hoje: {{ $qtdQuestoesRespondidasHoje }} respondidas · {{ $qtdQuestoesAcertosHoje }} acertos
                            </span>
                        </div>
                    @endif

                    @forelse ($conhecimento->questoes as $indiceQ => $questao)
                        @php
                            $respondidaHoje = $questao->ultima_resposta_em?->isToday() ?? false;
                            $marcadaHoje = strtoupper((string) $questao->ultima_resposta_marcada);
                            $gabaritoHoje = strtoupper((string) $questao->gabarito);
                            $temFeedbackFlash = is_array($respostaFlash) && (int) ($respostaFlash['id'] ?? 0) === $questao->id;
                        @endphp
                        <article id="questao-card-{{ $questao->id }}"
                            class="bg-white border {{ $respondidaHoje ? ($questao->ultima_resposta_acertou ? 'border-emerald-300 dark:border-emerald-700' : 'border-rose-300 dark:border-rose-700') : 'border-slate-200/90 dark:border-slate-800' }} dark:bg-slate-900 rounded-xl p-4 sm:p-5 shadow-sm space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-mono text-slate-500 dark:text-slate-400">
                                <span class="font-semibold text-slate-700 dark:text-slate-200">
                                    Q{{ $indiceQ + 1 }} · {{ $questao->banca?->nome ?? 'Geral' }}@if ($questao->ano) · {{ $questao->ano }}@endif
                                </span>
                                <span id="questao-stats-{{ $questao->id }}">
                                    Resolvida {{ $questao->vezes_resolvidas }}x{{ $respondidaHoje ? ' · Hoje' : '' }}
                                </span>
                            </div>

                            <p class="text-sm text-slate-900 dark:text-slate-100 leading-relaxed whitespace-pre-line">
                                {{ $questao->enunciado }}
                            </p>

                            @if ($questao->imagem_path)
                                <div class="rounded-lg border border-slate-200 dark:border-slate-800 p-2 bg-slate-50 dark:bg-slate-950 max-w-xl">
                                    <img loading="lazy" decoding="async" src="{{ asset('storage/' . $questao->imagem_path) }}" alt="Imagem da questão"
                                        class="rounded max-h-64 object-contain">
                                </div>
                            @endif

                            <form action="{{ route('questoes.responder', $questao) }}" method="POST"
                                onsubmit="return responderQuestaoAjax(event, {{ $questao->id }})"
                                class="space-y-3">
                                @csrf
                                <input type="hidden" name="mapa_visual" value="{{ json_encode(collect($questao->alternativas_exibicao ?? [])->mapWithKeys(fn ($item) => [$item['chave'] => $item['visual']])->all()) }}">
                                <div class="space-y-2">
                                    @foreach ($questao->alternativas_exibicao ?? [] as $alternativa)
                                        @php $letraUpper = $alternativa['chave']; @endphp
                                        <label data-questao="{{ $questao->id }}" data-letra="{{ $letraUpper }}" data-visual="{{ $alternativa['visual'] }}"
                                            class="alternativa-label flex items-start gap-3 p-3 rounded-lg border {{ $respondidaHoje && $letraUpper === $gabaritoHoje ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-500/15' : ($respondidaHoje && $letraUpper === $marcadaHoje ? 'border-rose-500 bg-rose-50 dark:bg-rose-500/15' : 'border-slate-200/90 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/40') }} {{ $respondidaHoje ? 'cursor-default' : 'cursor-pointer' }} transition text-sm">
                                            <input type="radio" name="marcada" value="{{ $letraUpper }}" required @checked($respondidaHoje && $letraUpper === $marcadaHoje) @disabled($respondidaHoje)
                                                class="mt-0.5 text-blue-600 focus:ring-blue-500">
                                            <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 shrink-0">
                                                {{ $alternativa['visual'] }}
                                            </span>
                                            <span class="text-slate-800 dark:text-slate-200 leading-snug">{{ $alternativa['texto'] }}</span>
                                        </label>
                                    @endforeach
                                </div>

                                <!-- Feedback imediato da questão -->
                                <div id="questao-feedback-{{ $questao->id }}"
                                    class="{{ $temFeedbackFlash ? '' : 'hidden' }} rounded-xl p-4 text-xs space-y-2 {{ $temFeedbackFlash && ($respostaFlash['acertou'] ?? false) ? 'border bg-emerald-50 border-emerald-200 text-emerald-800 dark:bg-emerald-500/15 dark:border-emerald-500/30 dark:text-emerald-300' : 'border bg-rose-50 border-rose-200 text-rose-800 dark:bg-rose-500/15 dark:border-rose-500/30 dark:text-rose-300' }}">
                                    @if ($temFeedbackFlash)
                                        <p class="font-semibold">{{ $respostaFlash['mensagem'] ?? (($respostaFlash['acertou'] ?? false) ? 'Resposta registrada.' : 'Resposta registrada com erro.') }}</p>
                                        @if (! empty($respostaFlash['comentario']))
                                            <p class="text-slate-700 dark:text-slate-200 leading-relaxed pt-1 border-t border-current/15"><strong>Comentário:</strong> {{ $respostaFlash['comentario'] }}</p>
                                        @endif
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                    <div class="flex items-center gap-2 text-xs">
                                        <span class="text-slate-500 dark:text-slate-400">Se errar:</span>
                                            <select name="causa_raiz" @disabled($respondidaHoje)
                                            class="rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 px-2.5 py-1.5 text-xs focus:border-blue-500 outline-none">
                                            @foreach ($causasErro as $causa)
                                                <option value="{{ $causa->value }}" @selected($causa->value === ($questao->causa_erro_padrao?->value ?? 'LACUNA_TEORICA'))>{{ $causa->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <button type="submit" id="btn-responder-{{ $questao->id }}" @disabled($respondidaHoje)
                                        class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white text-xs font-semibold transition shadow-sm">
                                        {{ $respondidaHoje ? 'Respondida hoje' : 'Responder' }}
                                    </button>
                                </div>
                            </form>
                        </article>
                    @empty
                        <div
                            class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-8 text-center shadow-sm">
                            <p class="text-sm text-slate-500 dark:text-slate-400">
                                Nenhuma questão cadastrada neste tópico ainda.
                            </p>
                        </div>
                    @endforelse
                </section>
            </div>

            <!-- Coluna Direita (4 colunas): Concluir Sessão + Erros Pendentes + Histórico -->
            <aside id="painel-lateral-estudo" class="relative min-h-0 order-first lg:order-none lg:col-span-3 space-y-4 h-[calc(100vh-10rem)] overflow-y-auto overscroll-contain lg:pr-2">
                <button type="button" data-voltar-topo="painel-lateral-estudo"
                    class="hidden fixed z-40 items-center gap-1.5 px-3 py-2 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-semibold shadow-lg transition"
                    aria-label="Voltar ao início da lateral">
                    <i data-lucide="arrow-up" class="w-3.5 h-3.5"></i>
                    Início
                </button>
                <!-- Cronômetro acompanha somente a coluna lateral -->
                <div class="sticky top-0 z-20 self-start shrink-0 -mx-1 px-1 pb-2 bg-slate-50/95 dark:bg-slate-950/95 backdrop-blur-sm">
                    <div class="rounded-2xl border border-blue-200/80 bg-gradient-to-br from-white via-blue-50/70 to-slate-50 dark:border-blue-900/60 dark:from-slate-900 dark:via-blue-950/30 dark:to-slate-950 p-3 shadow-md">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <div class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-blue-700 dark:text-blue-300">
                                <i data-lucide="timer" class="w-3.5 h-3.5"></i>
                                Cronômetro
                            </div>
                            <span class="text-[10px] font-medium text-slate-400 dark:text-slate-500">Sessão atual</span>
                        </div>

                        <div class="flex items-center justify-between gap-2 mb-2.5">
                            <div id="timer-display" class="font-mono text-2xl font-bold tracking-wider text-blue-600 dark:text-blue-400 tabular-nums">
                                00:00:00
                            </div>
                            <select id="timer-modo" onchange="mudarModoTimer()"
                                class="max-w-[8rem] text-[10px] rounded-lg border border-slate-200 dark:border-slate-700 bg-white/80 dark:bg-slate-900/80 text-slate-700 dark:text-slate-200 px-1.5 py-1.5 font-medium focus:border-blue-500 outline-none">
                            @if ($minutosUrl)
                                <option value="url">Contagem {{ $minutosUrl }} min</option>
                            @endif
                            <option value="livre">Livre</option>
                            @if ($minutosUrl !== 15)
                                <option value="pomodoro15">15 min</option>
                            @endif
                            <option value="pomodoro25">25 min</option>
                            @if ($minutosUrl !== 30)
                                <option value="pomodoro30">30 min</option>
                            @endif
                            <option value="pomodoro50">50 min</option>
                            </select>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            <button type="button" id="btn-timer-retomar" onclick="retomarSessaoInterrompida()"
                                class="hidden px-2.5 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-[11px] font-semibold transition shadow-sm">
                                Retomar
                            </button>
                            <button type="button" id="btn-timer-toggle" onclick="toggleTimer()"
                                class="px-2.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white text-[11px] font-semibold transition shadow-sm">
                                Iniciar
                            </button>
                            <button type="button" onclick="resetarTimer()" title="Zerar cronômetro"
                                class="px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white/80 dark:bg-slate-900/80 text-[11px] text-slate-500 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                                Zerar
                            </button>
                            <button type="button" id="btn-sair-sem-concluir" onclick="sairSemConcluirSessao()" title="Sair sem registrar esta sessão"
                                class="hidden px-2.5 py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 dark:border-rose-900/70 dark:bg-rose-950/30 dark:text-rose-300 dark:hover:bg-rose-950/50 text-[11px] font-medium transition">
                                <i data-lucide="log-out" class="inline-block w-3.5 h-3.5 mr-1 align-[-2px]"></i>
                                Sair sem concluir
                            </button>
                            <button type="button" id="btn-timer-autostart" onclick="toggleAutoStartTimer()"
                                title="Iniciar cronômetro automaticamente ao entrar na sala"
                                class="ml-auto px-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white/70 dark:bg-slate-900/70 text-[10px] text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition">
                                Auto
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Card Concluir Sessão -->
                @if (! $ehContexto)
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
                        <input type="hidden" name="questoes_feitas" id="input-questoes-feitas-sessao" value="{{ $qtdQuestoesRespondidasHoje }}">
                        <input type="hidden" name="flashcards_feitos" value="{{ $qtdFlashcardsRespondidosHoje }}">
                        @if ($blocoCiclo)
                            <input type="hidden" name="ciclo_bloco_id" value="{{ $blocoCiclo->id }}">
                        @endif
                        @if ($grupoId)
                            <input type="hidden" name="grupo_id" value="{{ $grupoId }}">
                            <input type="hidden" name="subtema_indice" value="{{ $subtemaIndice }}">
                            <input type="hidden" name="subtemas_total" value="{{ $subtemasTotal }}">
                        @endif

                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">
                                    Tipo da Sessão
                                </label>
                                <input type="hidden" name="tipo" value="{{ $tipoSessaoPadrao }}">
                                <div class="rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-2.5 py-2 text-xs font-semibold text-slate-800 dark:text-slate-100">
                                    {{ match ($tipoSessaoPadrao) { 'TEORIA' => 'Teoria (D0 → D1)', 'REVISAO_ATIVA' => 'Revisão ativa', default => 'Bateria de questões' } }}
                                </div>
                            </div>
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                        Minutos Líquidos
                                    </label>
                                </div>
                                <input type="number" name="minutos_liquidos" id="input-minutos-sessao"
                                    value="0" min="0" required
                                    class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-2.5 py-2 text-xs font-mono font-bold focus:border-blue-500 outline-none">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">
                                    Questões (opcional)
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

                        @if ($grupoId && $subtemaIndice !== null && ($subtemaIndice + 1) < $subtemasTotal)
                            <div class="space-y-2">
                                <button type="submit" name="acao_apos_concluir" value="proximo"
                                    class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-sm flex items-center justify-center gap-1.5">
                                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                                    <span>Concluir e ir para o próximo subtema</span>
                                </button>
                                <button type="submit" name="acao_apos_concluir" value="permanecer"
                                    class="w-full py-2 px-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/70 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-semibold transition flex items-center justify-center gap-1.5">
                                    <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                    <span>Concluir somente (sem redirecionar)</span>
                                </button>
                            </div>
                        @else
                            <button type="submit"
                                class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-sm flex items-center justify-center gap-1.5">
                                <i data-lucide="check" class="w-4 h-4"></i>
                                <span>Concluir Sessão</span>
                            </button>
                        @endif
                    </form>
                </section>
                @else
                    <section class="rounded-xl border border-slate-200/90 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm">
                        <h2 class="font-bold text-sm text-slate-900 dark:text-slate-100">Concluir contexto</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Sugestão de {{ $minutosContexto }} min para entender o tema geral (tempo flexível). O restante é redistribuído entre os subtemas.</p>
                        <form action="{{ route('praticas.store') }}" method="POST" onsubmit="limparTimerAoSalvar()" class="mt-4 space-y-3">
                            @csrf
                            <input type="hidden" name="conhecimento_id" value="{{ $conhecimento->id }}">
                            @if ($blocoCiclo)<input type="hidden" name="ciclo_bloco_id" value="{{ $blocoCiclo->id }}">@endif
                            <input type="hidden" name="tipo" value="TEORIA">
                            <input type="hidden" name="contexto" value="1">
                            <input type="hidden" name="grupo_id" value="{{ $conhecimento->id }}">
                            <input type="hidden" name="subtemas_total" value="{{ $subtemasTotal }}">
                            <input type="hidden" name="questoes_feitas" id="input-questoes-feitas-sessao" value="{{ $qtdQuestoesRespondidasHoje }}">
                            <input type="hidden" name="total_questoes" value="0">
                            <input type="hidden" name="acertos" id="input-acertos-sessao" value="0">
                            <input type="hidden" name="flashcards_feitos" value="{{ $qtdFlashcardsRespondidosHoje }}">
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400">Minutos de contexto
                                <input type="number" name="minutos_liquidos" id="input-minutos-sessao" value="0" min="0" required
                                    class="mt-1 w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-2.5 py-2 text-xs font-mono font-bold">
                            </label>
                            <div class="space-y-2">
                                <button type="submit" name="acao_apos_concluir" value="proximo"
                                    class="w-full rounded-xl bg-blue-600 hover:bg-blue-700 text-white py-2.5 text-xs font-bold transition">
                                    Concluir contexto e ir para o subtema
                                </button>
                                <button type="submit" name="acao_apos_concluir" value="permanecer"
                                    class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/70 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 py-2 text-xs font-semibold transition">
                                    Concluir somente (sem redirecionar)
                                </button>
                            </div>
                        </form>
                    </section>
                @endif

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
                            <div data-erro-questao-id="{{ $erro->questao_id ?? '' }}"
                                class="p-3 rounded-lg bg-rose-50/70 border border-rose-200/80 dark:bg-rose-950/20 dark:border-rose-900/50 space-y-1 text-xs">
                                <span class="font-semibold text-rose-700 dark:text-rose-300 block">
                                    {{ $erro->causa_raiz->label() }}
                                </span>
                                <p class="text-slate-700 dark:text-slate-300 leading-snug">{{ $erro->conceito_chave }}</p>
                                @if (($erro->vezes_erradas ?? 1) > 1)
                                    <p class="text-xs text-rose-600 dark:text-rose-400">Esta questão foi errada {{ $erro->vezes_erradas }} vezes.</p>
                                @endif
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
                                        <span class="ml-1.5 px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $sessao->tipo->badgeClasses() }}">
                                            {{ $sessao->tipo->label() }}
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

    <div id="modal-inatividade" role="dialog" aria-modal="true" aria-label="Sessão de estudo pausada" tabindex="-1" class="fixed inset-0 z-[60] hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">
        <div class="max-w-md w-full rounded-2xl bg-white dark:bg-slate-900 border border-amber-300 dark:border-amber-700 p-6 shadow-xl text-center space-y-4">
            <i data-lucide="coffee" class="w-8 h-8 mx-auto text-amber-500"></i>
            <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">Você ainda está estudando?</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400">O cronômetro será pausado em <strong id="inatividade-contagem">60</strong>s.</p>
            <button type="button" onclick="continuarAposInatividade()" class="w-full rounded-xl bg-blue-600 hover:bg-blue-700 text-white py-3 text-sm font-semibold">Sim, continuar estudando</button>
        </div>
    </div>

    <div id="modal-descartar-sessao" onclick="if (event.target === this) fecharModalDescartarSessao()"
        class="fixed inset-0 z-[70] hidden items-center justify-center bg-slate-950/70 backdrop-blur-sm p-4">
        <section role="dialog" aria-modal="true" aria-labelledby="titulo-descartar-sessao" aria-describedby="descricao-descartar-sessao"
            class="w-full max-w-md rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-6 shadow-2xl">
            <div class="flex items-start gap-4">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">
                    <i data-lucide="log-out" class="h-5 w-5"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 id="titulo-descartar-sessao" class="text-base font-bold text-slate-900 dark:text-slate-100">Sair sem concluir?</h2>
                    <p id="descricao-descartar-sessao" class="mt-1.5 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                        O tempo desta sessão não será registrado. Você pode voltar para a sala ou descartar a sessão agora.
                    </p>
                </div>
            </div>
            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" id="btn-cancelar-descarte" onclick="fecharModalDescartarSessao()"
                    class="inline-flex items-center justify-center rounded-lg border border-slate-300 dark:border-slate-600 px-4 py-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                    Continuar estudando
                </button>
                <button type="button" onclick="confirmarSaidaSemConcluir()"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-rose-700 transition">
                    <i data-lucide="log-out" class="h-4 w-4"></i>
                    Sair sem concluir
                </button>
            </div>
        </section>
    </div>

    <script>
        window.ESTUDO_CONFIG = {
            csrfToken: @json(csrf_token()),
            conhecimentoId: {{ $conhecimento->id }},
            cicloBlocoId: @json($blocoCiclo?->id),
            minutosUrl: @json($minutosUrl),
            titulo: @json($conhecimento->titulo),
            estudoUrl: @json(route('estudar.show', $conhecimento)),
            dashboardUrl: @json(route('dashboard')),
            linksUrl: @json(url('/estudar/' . $conhecimento->id . '/links')),
            flashcardsUrl: @json(url('/flashcards')),
            flashcards: @json($flashcardsJson),
            flashcardsFeitosHoje: {{ $qtdFlashcardsRespondidosHoje }},
            questoesRespondidasHoje: {{ $qtdQuestoesRespondidasHoje }},
            questoesAcertosHoje: {{ $qtdQuestoesAcertosHoje }}
        };
    </script>
    <script src="{{ asset('js/estudo.js') }}?v={{ filemtime(public_path('js/estudo.js')) }}" defer></script>
@endsection
