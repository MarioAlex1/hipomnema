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

            <!-- Cronômetro Integrado -->
            <div
                class="w-full lg:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-3 sm:px-3.5 py-2 shrink-0">
                <select id="timer-modo" onchange="mudarModoTimer()"
                    class="w-full sm:w-auto text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 px-2.5 py-1.5 font-medium focus:border-blue-500 outline-none">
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

                <div id="timer-display"
                    class="text-center font-mono text-xl sm:text-2xl font-bold tracking-wider text-blue-600 dark:text-blue-400 px-1.5 tabular-nums">
                    00:00:00
                </div>

                <div class="w-full sm:w-auto flex flex-wrap items-center justify-center gap-1.5">
                    <button type="button" id="btn-timer-retomar" onclick="retomarSessaoInterrompida()"
                        class="hidden flex-1 sm:flex-none px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold transition shadow-sm">
                        Retomar
                    </button>
                    <button type="button" id="btn-timer-toggle" onclick="toggleTimer()"
                        class="flex-1 sm:flex-none px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white text-xs font-semibold transition">
                        Iniciar
                    </button>
                    <button type="button" onclick="resetarTimer()" title="Zerar cronômetro"
                        class="flex-1 sm:flex-none px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-500 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                        Zerar
                    </button>
                    <button type="button" id="btn-sair-sem-concluir" onclick="sairSemConcluirSessao()" title="Sair sem registrar esta sessão"
                        class="hidden flex-1 sm:flex-none px-2.5 py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 dark:border-rose-900/70 dark:bg-rose-950/30 dark:text-rose-300 dark:hover:bg-rose-950/50 text-xs font-medium transition">
                        <i data-lucide="log-out" class="inline-block w-3.5 h-3.5 mr-1 align-[-2px]"></i>
                        Sair sem concluir
                    </button>
                    <button type="button" id="btn-timer-autostart" onclick="toggleAutoStartTimer()"
                        title="Iniciar cronômetro automaticamente ao entrar na sala"
                        class="flex-1 sm:flex-none px-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-[11px] text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition">
                        Auto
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
            <div class="lg:col-span-8 space-y-4">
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
            <aside class="lg:col-span-4 space-y-4 lg:sticky lg:top-6">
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

    <div id="modal-inatividade" class="fixed inset-0 z-[60] hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">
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
        const CSRF_TOKEN = @json(csrf_token());
        const CONHECIMENTO_ID = {{ $conhecimento->id }};
        const CICLO_BLOCO_ID = @json($blocoCiclo?->id);
        const STORAGE_KEY = 'hipomnema_timer_' + (CICLO_BLOCO_ID || CONHECIMENTO_ID);
        const INTERRUPTED_SESSIONS_KEY = 'hipomnema_interrupted_sessions';
        const AUTOSTART_KEY = 'hipomnema_timer_autostart';
        const TAB_STORAGE_KEY = 'hipomnema_tab_' + CONHECIMENTO_ID;
        const MINUTOS_URL = @json($minutosUrl);

        // ==============================
        // 1. CRONÔMETRO RESILIENTE (RN08)
        // ==============================
        let rawSavedTimer = null;
        try {
            rawSavedTimer = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
        } catch (_) {
            rawSavedTimer = null;
        }

        let autoStartEnabled = localStorage.getItem(AUTOSTART_KEY) === '1';
        let sessaoIniciada = false;
        let alertaMetaTocado = false;
        let sessaoInterrompida = false;
        let sessaoEncerrada = false;
        const inputMinutosSessao = document.getElementById('input-minutos-sessao');
        let minutosEditadosManualmente = false;
        let ultimaAtividade = Date.now();
        let alertaInatividadeAberto = false;
        let intervaloInatividade = null;
        const INATIVIDADE_SEGUNDOS = 20 * 60;

        if (inputMinutosSessao) {
            inputMinutosSessao.addEventListener('input', () => {
                minutosEditadosManualmente = true;
            });
            inputMinutosSessao.addEventListener('change', () => {
                if (timerState.status === 'running') {
                    sincronizarMinutosManuaisAoTimer();
                    persistirEstadoTimer();
                    atualizarTelaTimer();
                }
            });
        }

        function sincronizarMinutosManuaisAoTimer() {
            if (!inputMinutosSessao || !minutosEditadosManualmente) return;
            const minutosDigitados = Math.max(0, Math.floor(Number(inputMinutosSessao.value) || 0));
            timerState.accumulated_seconds = minutosDigitados * 60;
            minutosEditadosManualmente = false;
        }

        function persistirEstadoTimer() {
            const estado = {
                conhecimento_id: CONHECIMENTO_ID,
                accumulated_seconds: timerState.accumulated_seconds,
                last_tick_timestamp: timerState.last_tick_timestamp,
                status: timerState.status,
                modo: timerState.modo,
                alvoSeg: timerState.alvoSeg
            };
            localStorage.setItem(STORAGE_KEY, JSON.stringify(estado));

            if (timerState.status === 'running' || timerState.accumulated_seconds > 0) {
                registrarSessaoInterrompida(estado);
            }
        }

        function lerSessoesInterrompidas() {
            try {
                const sessoes = JSON.parse(localStorage.getItem(INTERRUPTED_SESSIONS_KEY) || '{}');
                return sessoes && typeof sessoes === 'object' ? sessoes : {};
            } catch (_) {
                return {};
            }
        }

        function registrarSessaoInterrompida(estado) {
            const sessoes = lerSessoesInterrompidas();
            sessoes[String(CONHECIMENTO_ID)] = {
                ...estado,
                titulo: @json($conhecimento->titulo),
                url: @json(route('estudar.show', $conhecimento)),
                salvo_em: Date.now()
            };
            localStorage.setItem(INTERRUPTED_SESSIONS_KEY, JSON.stringify(sessoes));
        }

        function removerSessaoInterrompida() {
            const sessoes = lerSessoesInterrompidas();
            delete sessoes[String(CONHECIMENTO_ID)];
            localStorage.setItem(INTERRUPTED_SESSIONS_KEY, JSON.stringify(sessoes));
        }

        const MODO_STORAGE_KEY = 'hipomnema_timer_modo_' + CONHECIMENTO_ID;
        const temSessaoSalva = rawSavedTimer
            && Number(rawSavedTimer.conhecimento_id) === CONHECIMENTO_ID
            && ((Number(rawSavedTimer.accumulated_seconds) || 0) > 0 || rawSavedTimer.status === 'running');
        sessaoIniciada = Boolean(autoStartEnabled || temSessaoSalva);

        function atualizarVisibilidadeSaidaSessao() {
            document.getElementById('btn-sair-sem-concluir')?.classList.toggle('hidden', !sessaoIniciada);
        }

        let timerState;
        if (temSessaoSalva) {
            const foiInterrompida = rawSavedTimer.status === 'running';
            const segundosRestaurados = Math.max(0, Math.floor(Number(rawSavedTimer.accumulated_seconds) || 0));

            // RN08: Não soma o tempo em que a aba esteve fechada; restaura pausado no segundo exato
            timerState = {
                conhecimento_id: CONHECIMENTO_ID,
                accumulated_seconds: segundosRestaurados,
                last_tick_timestamp: Date.now(),
                status: 'paused',
                modo: rawSavedTimer.modo || (MINUTOS_URL ? 'url' : 'livre'),
                alvoSeg: rawSavedTimer.alvoSeg || (MINUTOS_URL ? MINUTOS_URL * 60 : null)
            };

            if (foiInterrompida) {
                sessaoInterrompida = true;
            }

            if (inputMinutosSessao) inputMinutosSessao.value = String(Math.floor(segundosRestaurados / 60));
            persistirEstadoTimer();
        } else {
            const modoPreferido = localStorage.getItem(MODO_STORAGE_KEY);
            const selectModoEl = document.getElementById('timer-modo');
            const modoInicial = (modoPreferido && selectModoEl && [...selectModoEl.options].some(o => o.value === modoPreferido))
                ? modoPreferido
                : (MINUTOS_URL ? 'url' : 'livre');

            timerState = {
                conhecimento_id: CONHECIMENTO_ID,
                accumulated_seconds: 0,
                last_tick_timestamp: autoStartEnabled ? Date.now() : null,
                status: autoStartEnabled ? 'running' : 'paused',
                modo: modoInicial,
                alvoSeg: modoInicial === 'url' && MINUTOS_URL ? MINUTOS_URL * 60 : null
            };
            if (autoStartEnabled) {
                persistirEstadoTimer();
            }
        }

        function atualizarBotaoAutoStart() {
            const btn = document.getElementById('btn-timer-autostart');
            if (!btn) return;
            if (autoStartEnabled) {
                btn.className = 'px-2 py-1.5 rounded-lg border border-blue-200 dark:border-blue-500/40 bg-blue-50 dark:bg-blue-500/15 text-[11px] font-semibold text-blue-600 dark:text-blue-400 transition';
                btn.title = 'Início automático ativado ao entrar na sala (clique para desativar)';
            } else {
                btn.className = 'px-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-[11px] text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition';
                btn.title = 'Início automático desativado (clique para ativar ao entrar na sala)';
            }
        }

        function toggleAutoStartTimer() {
            autoStartEnabled = !autoStartEnabled;
            localStorage.setItem(AUTOSTART_KEY, autoStartEnabled ? '1' : '0');
            atualizarBotaoAutoStart();
        }

        function tocarSinalMeta() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(660, ctx.currentTime);
                gain.gain.setValueAtTime(0.08, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.6);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.6);
            } catch (_) {}
        }

        function registrarAtividadeReal() {
            ultimaAtividade = Date.now();
            if (alertaInatividadeAberto) return;
        }

        function abrirAlertaInatividade() {
            if (alertaInatividadeAberto || timerState.status !== 'running') return;
            alertaInatividadeAberto = true;
            tocarSinalMeta();
            const modal = document.getElementById('modal-inatividade');
            modal.classList.remove('hidden'); modal.classList.add('flex');
            let restante = 60;
            document.getElementById('inatividade-contagem').textContent = restante;
            intervaloInatividade = setInterval(() => {
                restante--;
                document.getElementById('inatividade-contagem').textContent = restante;
                if (restante <= 0) {
                    clearInterval(intervaloInatividade);
                    const ocioso = Math.max(0, Math.floor((Date.now() - ultimaAtividade) / 1000));
                    timerState.accumulated_seconds = Math.max(0, timerState.accumulated_seconds - ocioso);
                    timerState.status = 'paused';
                    alertaInatividadeAberto = false;
                    modal.classList.add('hidden'); modal.classList.remove('flex');
                    if (inputMinutosSessao && !minutosEditadosManualmente && timerState.accumulated_seconds >= 30) inputMinutosSessao.value = String(Math.max(1, Math.round(timerState.accumulated_seconds / 60)));
                    persistirEstadoTimer(); atualizarTelaTimer();
                }
            }, 1000);
        }

        function fecharAlertaInatividade() {
            if (intervaloInatividade) clearInterval(intervaloInatividade);
            alertaInatividadeAberto = false;
            const modal = document.getElementById('modal-inatividade');
            modal.classList.add('hidden'); modal.classList.remove('flex');
        }

        function continuarAposInatividade() {
            fecharAlertaInatividade();
            registrarAtividadeReal();
            timerState.status = 'running';
            timerState.last_tick_timestamp = Date.now();
            persistirEstadoTimer(); atualizarTelaTimer();
        }

        ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'].forEach(evento => window.addEventListener(evento, registrarAtividadeReal, {passive: true}));

        function segundosTotais() {
            return timerState.accumulated_seconds || 0;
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
            let exibindoExcedente = false;

            if (timerState.modo === 'url' && (timerState.alvoSeg || MINUTOS_URL)) {
                alvoSeg = timerState.alvoSeg || (MINUTOS_URL * 60);
                exibindoExcedente = decorrido >= alvoSeg;
                exibicao = exibindoExcedente ? decorrido - alvoSeg : alvoSeg - decorrido;
            } else if (timerState.modo === 'pomodoro15') {
                alvoSeg = 15 * 60;
                exibindoExcedente = decorrido >= alvoSeg;
                exibicao = exibindoExcedente ? decorrido - alvoSeg : alvoSeg - decorrido;
            } else if (timerState.modo === 'pomodoro25') {
                alvoSeg = 25 * 60;
                exibindoExcedente = decorrido >= alvoSeg;
                exibicao = exibindoExcedente ? decorrido - alvoSeg : alvoSeg - decorrido;
            } else if (timerState.modo === 'pomodoro30') {
                alvoSeg = 30 * 60;
                exibindoExcedente = decorrido >= alvoSeg;
                exibicao = exibindoExcedente ? decorrido - alvoSeg : alvoSeg - decorrido;
            } else if (timerState.modo === 'pomodoro50') {
                alvoSeg = 50 * 60;
                exibindoExcedente = decorrido >= alvoSeg;
                exibicao = exibindoExcedente ? decorrido - alvoSeg : alvoSeg - decorrido;
            }

            const displayEl = document.getElementById('timer-display');
            displayEl.textContent = `${exibindoExcedente ? '+' : ''}${formatarTempo(exibicao)}`;

            if (alvoSeg !== null && decorrido >= alvoSeg) {
                displayEl.classList.remove('text-blue-600', 'dark:text-blue-400');
                displayEl.classList.add('text-emerald-600', 'dark:text-emerald-400');
                if (timerState.status === 'running' && !alertaMetaTocado) {
                    alertaMetaTocado = true;
                    tocarSinalMeta();
                }
            } else {
                displayEl.classList.add('text-blue-600', 'dark:text-blue-400');
                displayEl.classList.remove('text-emerald-600', 'dark:text-emerald-400');
            }

            const btnRetomar = document.getElementById('btn-timer-retomar');
            if (btnRetomar) {
                btnRetomar.classList.toggle('hidden', !sessaoInterrompida || timerState.status === 'running');
            }

            const toggleBtn = document.getElementById('btn-timer-toggle');
            toggleBtn.textContent = timerState.status === 'running' ? 'Pausar' : (decorrido > 0 ? 'Continuar' : 'Iniciar');

            if (inputMinutosSessao && !minutosEditadosManualmente && timerState.status === 'running' && decorrido > 0) {
                inputMinutosSessao.value = String(Math.floor(decorrido / 60));
            }
        }

        function tickTimer() {
            if (sessaoEncerrada || timerState.status !== 'running') {
                return;
            }
            if (Math.floor((Date.now() - ultimaAtividade) / 1000) >= INATIVIDADE_SEGUNDOS) {
                abrirAlertaInatividade();
                return;
            }
            const agora = Date.now();
            timerState.accumulated_seconds = (timerState.accumulated_seconds || 0) + 1;
            timerState.last_tick_timestamp = agora;
            persistirEstadoTimer();
            atualizarTelaTimer();
        }

        function retomarSessaoInterrompida() {
            sessaoInterrompida = false;
            sessaoIniciada = true;
            atualizarVisibilidadeSaidaSessao();
            sincronizarMinutosManuaisAoTimer();
            timerState.status = 'running';
            timerState.last_tick_timestamp = Date.now();
            persistirEstadoTimer();
            atualizarTelaTimer();
        }

        function toggleTimer() {
            sessaoInterrompida = false;
            sessaoIniciada = true;
            atualizarVisibilidadeSaidaSessao();
            if (timerState.status === 'running') {
                timerState.status = 'paused';
                timerState.last_tick_timestamp = Date.now();
            } else {
                sincronizarMinutosManuaisAoTimer();
                timerState.status = 'running';
                timerState.last_tick_timestamp = Date.now();
            }
            persistirEstadoTimer();
            atualizarTelaTimer();
        }

        window.addEventListener('keydown', evento => {
            const modalDescartarAberto = !document.getElementById('modal-descartar-sessao').classList.contains('hidden');
            if (evento.key === 'Escape' && modalDescartarAberto) {
                evento.preventDefault();
                fecharModalDescartarSessao();
                return;
            }
            if (evento.key.toLowerCase() !== 'p' || evento.ctrlKey || evento.altKey || evento.metaKey) return;
            const alvo = evento.target;
            if (alvo instanceof HTMLElement && (
                alvo.isContentEditable
                || ['INPUT', 'TEXTAREA', 'SELECT', 'BUTTON'].includes(alvo.tagName)
            )) return;
            evento.preventDefault();
            if (alertaInatividadeAberto) fecharAlertaInatividade();
            toggleTimer();
        });

        function resetarTimer() {
            alertaMetaTocado = false;
            sessaoInterrompida = false;
            timerState = {
                conhecimento_id: CONHECIMENTO_ID,
                accumulated_seconds: 0,
                last_tick_timestamp: null,
                status: 'paused',
                modo: timerState.modo,
                alvoSeg: timerState.modo === 'url' && MINUTOS_URL ? MINUTOS_URL * 60 : null
            };
            minutosEditadosManualmente = false;
            localStorage.removeItem(STORAGE_KEY);
            removerSessaoInterrompida();
            sessaoIniciada = false;
            atualizarVisibilidadeSaidaSessao();
            if (inputMinutosSessao) inputMinutosSessao.value = '0';
            atualizarTelaTimer();
        }

        function sairSemConcluirSessao() {
            const modal = document.getElementById('modal-descartar-sessao');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
            document.getElementById('btn-cancelar-descarte').focus();
        }

        function fecharModalDescartarSessao() {
            const modal = document.getElementById('modal-descartar-sessao');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
            document.getElementById('btn-sair-sem-concluir')?.focus();
        }

        function confirmarSaidaSemConcluir() {
            const modal = document.getElementById('modal-descartar-sessao');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');

            sessaoEncerrada = true;
            timerState.status = 'paused';
            timerState.last_tick_timestamp = null;
            timerState.accumulated_seconds = 0;
            fecharAlertaInatividade();
            localStorage.removeItem(STORAGE_KEY);
            removerSessaoInterrompida();
            window.location.assign(@json(route('dashboard')));
        }

        function mudarModoTimer() {
            alertaMetaTocado = false;
            timerState.modo = document.getElementById('timer-modo').value;
            if (timerState.modo === 'url' && MINUTOS_URL) {
                timerState.alvoSeg = MINUTOS_URL * 60;
            }
            localStorage.setItem(MODO_STORAGE_KEY, timerState.modo);
            persistirEstadoTimer();
            atualizarTelaTimer();
        }

        function aplicarProtocolo(tipo, modo) {
            const tipoEl = document.querySelector('select[name="tipo"]');
            if (tipoEl) tipoEl.value = tipo;
            const modoEl = document.getElementById('timer-modo');
            if (modoEl && [...modoEl.options].some(o => o.value === modo)) { modoEl.value = modo; mudarModoTimer(); }
            if (timerState.status !== 'running') toggleTimer();
        }

        function limparTimerAoSalvar() {
            // Encerrar a sessão encerra também o cronômetro, inclusive o estado
            // restaurável e a fila de sessões interrompidas.
            sessaoEncerrada = true;
            timerState.status = 'paused';
            timerState.last_tick_timestamp = null;
            fecharAlertaInatividade();
            localStorage.removeItem(STORAGE_KEY);
            removerSessaoInterrompida();
        }

        const selectModo = document.getElementById('timer-modo');
        if ([...selectModo.options].some(o => o.value === timerState.modo)) {
            selectModo.value = timerState.modo;
        }
        atualizarBotaoAutoStart();
        atualizarVisibilidadeSaidaSessao();
        atualizarTelaTimer();
        setInterval(tickTimer, 1000);

        function inserirEstruturaGuiada() {
            const textarea = document.getElementById('textarea-resumo');
            if (!textarea) return;
            alternarModoResumo('editar');
            const estrutura = "### Definição em 1 frase\n\n\n### Como a banca cobra\n- \n\n### Pegadinha / Exceção\n> ";
            const atual = textarea.value.trim();
            textarea.value = atual === '' ? estrutura : (atual + "\n\n" + estrutura);
            textarea.focus();
        }

        function aplicarMarkdown(tipo) {
            const textarea = document.getElementById('textarea-resumo');
            if (!textarea) return;
            alternarModoResumo('editar');

            const start = textarea.selectionStart ?? 0;
            const end = textarea.selectionEnd ?? 0;
            const val = textarea.value;
            const selecionado = val.slice(start, end);

            const wrappers = {
                bold: ['**', '**', 'texto em negrito'],
                italic: ['*', '*', 'texto em itálico'],
                code: ['`', '`', 'código'],
            };

            let novoTexto = '';
            let cursorStart = start;
            let cursorEnd = end;

            if (wrappers[tipo]) {
                const [antes, depois, placeholder] = wrappers[tipo];
                const miolo = selecionado || placeholder;
                novoTexto = val.slice(0, start) + antes + miolo + depois + val.slice(end);
                cursorStart = start + antes.length;
                cursorEnd = cursorStart + miolo.length;
            } else {
                const prefixos = {
                    heading: '### ',
                    list: '- ',
                    quote: '> ',
                };
                const prefixo = prefixos[tipo] || '';
                const inicioLinha = val.lastIndexOf('\n', start - 1) + 1;
                const fimLinhaIdx = val.indexOf('\n', end);
                const fimLinha = fimLinhaIdx === -1 ? val.length : fimLinhaIdx;
                const bloco = val.slice(inicioLinha, fimLinha);
                const linhasFormatadas = bloco
                    .split('\n')
                    .map(linha => linha.startsWith(prefixo) ? linha.slice(prefixo.length) : prefixo + linha)
                    .join('\n');

                novoTexto = val.slice(0, inicioLinha) + linhasFormatadas + val.slice(fimLinha);
                cursorStart = inicioLinha;
                cursorEnd = inicioLinha + linhasFormatadas.length;
            }

            textarea.value = novoTexto;
            textarea.focus();
            textarea.setSelectionRange(cursorStart, cursorEnd);
        }

        function renderizarMarkdownSimples(texto) {
            const escapar = s => String(s || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');

            const formatarLinhaInline = s => escapar(s)
                .replace(/`([^`]+)`/g, '<code class="px-1.5 py-0.5 rounded bg-[var(--bg-surface-hover)] font-mono text-xs">$1</code>')
                .replace(/\*\*([^*]+)\*\*/g, '<strong class="font-semibold text-[var(--text-primary)]">$1</strong>')
                .replace(/\*([^*]+)\*/g, '<em class="italic">$1</em>');

            const linhas = String(texto || '').split('\n');
            const html = [];
            let emLista = false;

            for (const linha of linhas) {
                const trimmed = linha.trim();
                if (/^[-*]\s+/.test(trimmed)) {
                    if (!emLista) {
                        html.push('<ul class="list-disc list-inside space-y-1 pl-1">');
                        emLista = true;
                    }
                    html.push('<li>' + formatarLinhaInline(trimmed.replace(/^[-*]\s+/, '')) + '</li>');
                    continue;
                }
                if (emLista) {
                    html.push('</ul>');
                    emLista = false;
                }

                if (trimmed === '') {
                    html.push('<div class="h-2"></div>');
                } else if (trimmed.startsWith('### ')) {
                    html.push('<h4 class="text-sm font-bold text-[var(--text-primary)] pt-1">' + formatarLinhaInline(trimmed.slice(4)) + '</h4>');
                } else if (trimmed.startsWith('## ')) {
                    html.push('<h3 class="text-base font-bold text-[var(--text-primary)] pt-1">' + formatarLinhaInline(trimmed.slice(3)) + '</h3>');
                } else if (trimmed.startsWith('# ')) {
                    html.push('<h2 class="text-lg font-bold text-[var(--text-primary)] pt-1">' + formatarLinhaInline(trimmed.slice(2)) + '</h2>');
                } else if (trimmed.startsWith('> ')) {
                    html.push('<blockquote class="border-l-2 border-[var(--accent-primary)] pl-3 py-0.5 text-[var(--text-secondary)] bg-[var(--accent-bg)] rounded-r-md">' + formatarLinhaInline(trimmed.slice(2)) + '</blockquote>');
                } else {
                    html.push('<p>' + formatarLinhaInline(linha) + '</p>');
                }
            }
            if (emLista) html.push('</ul>');
            return html.join('') || '<p class="text-[var(--text-muted)] italic">Nenhuma anotação ainda.</p>';
        }

        function alternarModoResumo(modo) {
            const textarea = document.getElementById('textarea-resumo');
            const preview = document.getElementById('preview-resumo');
            const btnEditar = document.getElementById('btn-resumo-editar');
            const btnPreview = document.getElementById('btn-resumo-preview');
            if (!textarea || !preview) return;

            const isPreview = modo === 'preview';
            if (isPreview) {
                preview.innerHTML = renderizarMarkdownSimples(textarea.value);
                textarea.classList.add('hidden');
                preview.classList.remove('hidden');
            } else {
                preview.classList.add('hidden');
                textarea.classList.remove('hidden');
            }

            if (btnEditar && btnPreview) {
                btnEditar.className = isPreview
                    ? 'px-2.5 py-1 rounded-md text-[var(--text-secondary)] hover:text-[var(--text-primary)] theme-transition'
                    : 'px-2.5 py-1 rounded-md bg-[var(--bg-surface-hover)] text-[var(--text-primary)] theme-transition';
                btnPreview.className = isPreview
                    ? 'px-2.5 py-1 rounded-md bg-[var(--bg-surface-hover)] text-[var(--text-primary)] theme-transition'
                    : 'px-2.5 py-1 rounded-md text-[var(--text-secondary)] hover:text-[var(--text-primary)] theme-transition';
            }
        }

        document.getElementById('textarea-resumo')?.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b') {
                e.preventDefault();
                aplicarMarkdown('bold');
            } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'i') {
                e.preventDefault();
                aplicarMarkdown('italic');
            }
        });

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
                container.innerHTML = '<p id="links-vazio-msg" class="text-xs text-slate-400 dark:text-slate-500">Nenhum link salvo ainda.</p>';
                return;
            }
            const baseUrl = @json(url('/estudar/' . $conhecimento->id . '/links'));
            container.innerHTML = links.sort((a,b) => (a.ordem ?? 999) - (b.ordem ?? 999)).map((link, idx) => `
                <div class="flex items-center justify-between gap-3 px-3 py-2 rounded-lg border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/60">
                    <input type="checkbox" class="link-concluido" data-link-chave="${escapeHtml(link.url)}"> 
                    <a href="${escapeHtml(link.url)}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-2 min-w-0 flex-1 group">
                        <i data-lucide="external-link" class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400 shrink-0"></i>
                        <span class="text-xs font-medium text-slate-800 dark:text-slate-100 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition truncate">${escapeHtml(link.titulo || link.url)}</span>
                    </a>
                    <form action="${baseUrl}/${idx}" method="POST" onsubmit="return removerLinkAjax(event, ${idx})">
                        <button type="submit" title="Remover link" class="p-1 rounded text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 transition">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                    </form>
                </div>
            `).join('');
            if (window.lucide) lucide.createIcons();
            restaurarLinksConcluidos();
        }

        function restaurarLinksConcluidos() {
            document.querySelectorAll('.link-concluido').forEach(el => {
                el.checked = localStorage.getItem('hipomnema_link_' + CONHECIMENTO_ID + '_' + el.dataset.linkChave) === '1';
                el.addEventListener('change', () => localStorage.setItem('hipomnema_link_' + CONHECIMENTO_ID + '_' + el.dataset.linkChave, el.checked ? '1' : '0'));
            });
        }
        restaurarLinksConcluidos();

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
                    ,etapa: form.querySelector('[name="etapa"]').value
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
        let flashcardsFeitosNaSessao = {{ $qtdFlashcardsRespondidosHoje }};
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

        function navegarCartaSala(direcao) {
            const fila = filaAtualDeck();
            if (fila.length === 0) return;
            indiceDeck = (indiceDeck + direcao + fila.length) % fila.length;
            renderizarDeck();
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
                flashcardsFeitosNaSessao++;
                document.querySelectorAll('input[name="flashcards_feitos"]').forEach(input => {
                    input.value = flashcardsFeitosNaSessao;
                });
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
            } else if (e.key === 'ArrowRight') {
                e.preventDefault();
                navegarCartaSala(1);
            } else if (e.key === 'ArrowLeft') {
                e.preventDefault();
                navegarCartaSala(-1);
            }
        });

        renderizarDeck();

        // ==============================
        // 5. ABA 3: QUESTÕES COM FEEDBACK IMEDIATO
        // ==============================
        let questoesRespondidasSessao = {{ $qtdQuestoesRespondidasHoje }};
        let questoesAcertosSessao = {{ $qtdQuestoesAcertosHoje }};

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
                    causa_raiz: causaEl ? causaEl.value : null,
                    mapa_visual: JSON.stringify(Object.fromEntries(
                        [...form.querySelectorAll('.alternativa-label')].map(label => [label.dataset.letra, label.dataset.visual])
                    ))
                })
            });

            if (!resp.ok) {
                btn.disabled = false;
                form.submit();
                return false;
            }

            const data = await resp.json();

            const questoesFeitasInput = document.getElementById('input-questoes-feitas-sessao');
            if (questoesFeitasInput) {
                questoesFeitasInput.value = String((Number(questoesFeitasInput.value) || 0) + 1);
            }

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

            let htmlFeedback = '';
            if (data.acertou && data.erro_anterior_superado) {
                htmlFeedback += `<div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-600 text-white text-[11px] font-semibold mb-1.5">✓ Erro superado automaticamente no Caderno de Erros</div>`;
            }
            htmlFeedback += `<p class="font-semibold">${escapeHtml(data.mensagem)}</p>`;
            if (data.comentario) {
                htmlFeedback += `<p class="text-slate-700 dark:text-slate-200 leading-relaxed pt-1 border-t border-current/15"><strong>Comentário:</strong> ${escapeHtml(data.comentario)}</p>`;
            }
            fb.innerHTML = htmlFeedback;
            fb.classList.remove('hidden');

            document.getElementById('questao-stats-' + questaoId).textContent = `Resolvida ${data.vezes_resolvidas}x · Hoje`;

            form.querySelectorAll('input, select').forEach(el => el.disabled = true);
            btn.textContent = 'Respondida hoje';

            const resumoEl = document.getElementById('resumo-questoes-sessao');
            if (resumoEl) {
                resumoEl.textContent = `Hoje: ${questoesRespondidasSessao} respondidas · ${questoesAcertosSessao} acertos`;
            }

            // Atualizar badge de domínio e lista de erros na lateral
            const badge = document.getElementById('badge-estado-topico');
            if (badge && data.estado_classes && (!data.acertou || data.erro_anterior_superado)) {
                badge.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-medium ' + data.estado_classes;
                badge.textContent = `${data.estado_label} (D${data.intervalo_dias})`;
            }

            const listaErros = document.getElementById('lista-erros-sala');
            if (data.acertou && data.erro_anterior_superado && listaErros) {
                listaErros.querySelectorAll(`[data-erro-questao-id="${questaoId}"]`).forEach(el => el.remove());
                if (listaErros.children.length === 0) {
                    listaErros.innerHTML = '<p id="erros-sala-vazio" class="text-xs text-slate-500 dark:text-slate-400">Nenhum erro pendente neste assunto.</p>';
                }
            } else if (!data.acertou && data.erro && listaErros) {
                const vazioErros = document.getElementById('erros-sala-vazio');
                if (vazioErros) vazioErros.remove();
                const novoErro = document.createElement('div');
                novoErro.dataset.erroQuestaoId = String(questaoId);
                novoErro.className = 'p-3 rounded-lg bg-rose-50/70 border border-rose-200/80 dark:bg-rose-950/20 dark:border-rose-900/50 space-y-1 text-xs';
                novoErro.innerHTML = `<span class="font-semibold text-rose-700 dark:text-rose-300 block">${escapeHtml(data.erro.causa_label)}</span><p class="text-slate-700 dark:text-slate-300 leading-snug">${escapeHtml(data.erro.conceito_chave)}</p>`;
                listaErros.prepend(novoErro);
            }

            btn.disabled = true;
            btn.textContent = 'Respondida hoje';
            return false;
        }

        function escapeHtml(str) {
            return String(str ?? '').replace(/[&<>"']/g, m => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
            })[m]);
        }
    </script>
@endsection
