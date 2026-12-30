@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <!-- Cabeçalho -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Arena de Prática
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Resolva questões em uma sessão de treino. Filtre por banca, ano, assunto e dificuldade; use o modo intercalado para misturar assuntos.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="flex flex-wrap items-center gap-2 bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl px-3 py-1.5 text-xs font-mono shadow-sm">
                    <select id="arena-timer-modo" onchange="alterarModoTimerArena()" aria-label="Modo do cronômetro"
                        class="bg-transparent font-sans text-[11px] font-medium text-slate-600 dark:text-slate-300 outline-none cursor-pointer">
                        <option value="livre">Livre</option>
                        <option value="inverso">Prova (inverso)</option>
                    </select>
                    <select id="arena-timer-limite" onchange="alterarLimiteTimerArena()" aria-label="Tempo limite da prova"
                        class="hidden bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-md px-1.5 py-0.5 font-sans text-[11px] text-slate-700 dark:text-slate-200 outline-none">
                        @php $padraoConcursoMin = max(1, $questoes->count() * 3); @endphp
                        <option value="{{ $padraoConcursoMin }}">Padrão ({{ $padraoConcursoMin }}m · 3m/q)</option>
                        <option value="30">30 min</option>
                        <option value="60">1h (60m)</option>
                        <option value="180">3h (180m)</option>
                        <option value="240">4h (240m)</option>
                        <option value="270">4h30 (270m)</option>
                        <option value="300">5h (300m)</option>
                    </select>
                    <span id="arena-timer-display" class="font-semibold text-blue-600 dark:text-blue-400 tabular-nums">00:00</span>
                    <span id="arena-timer-media" class="text-[11px] text-slate-400 dark:text-slate-500 hidden"></span>
                    <button type="button" id="btn-arena-timer-toggle" onclick="toggleArenaTimer()"
                        class="px-2 py-0.5 rounded-md border border-slate-200 dark:border-slate-700 text-[11px] font-sans font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                        Iniciar
                    </button>
                </div>

                <div class="flex items-center gap-3 bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl px-4 py-2 text-xs font-mono shadow-sm">
                    <span class="text-slate-500 dark:text-slate-400">Sessão:</span>
                    <span id="arena-placar" class="font-semibold text-slate-900 dark:text-slate-100">
                        0 respondidas · 0 acertos
                    </span>
                </div>

                <a href="{{ route('questoes.index') }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-900 transition">
                    <i data-lucide="library" class="w-3.5 h-3.5"></i>
                    <span>Gerenciar acervo</span>
                </a>
            </div>
        </div>

        @php
            $filtrosAtivosCount = collect([
                $filtros['banca_id'] ?? null,
                $filtros['ano'] ?? null,
                $filtros['disciplina_id'] ?? null,
                ($filtros['status'] ?? 'todas') !== 'todas' ? $filtros['status'] : null,
                $filtros['dificuldade_minima'] ?? null,
                !empty($filtros['semelhantes']) ? 1 : null,
                !empty($filtros['intercalado']) ? 1 : null,
            ])->filter()->count();
            $filtrosRecolhidosInicial = $filtrosAtivosCount > 0 && $questoes->isNotEmpty();
        @endphp

        <!-- Filtros da Arena (recolhível) -->
        <form action="{{ route('pratica.index') }}" method="GET"
            class="card-surface rounded-xl p-4 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <button type="button" id="btn-toggle-filtros-arena" onclick="toggleFiltrosArena()"
                    class="inline-flex items-center gap-2 text-xs font-semibold text-[var(--text-primary)] hover:text-[var(--accent-primary)] theme-transition">
                    <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5 text-[var(--text-muted)]"></i>
                    <span>{{ $filtrosAtivosCount > 0 ? "Filtros ativos ({$filtrosAtivosCount})" : 'Filtros do simulado' }}</span>
                    <span id="texto-toggle-filtros-arena" class="text-[11px] font-normal text-[var(--text-muted)]">
                        {{ $filtrosRecolhidosInicial ? '· Mostrar' : '· Recolher' }}
                    </span>
                </button>
                @if ($filtrosAtivosCount > 0)
                    <a href="{{ route('pratica.index') }}" class="text-[11px] font-medium text-[var(--text-muted)] hover:text-[var(--text-primary)] theme-transition">
                        Limpar filtros
                    </a>
                @endif
            </div>

            <div id="arena-filtros-body" class="{{ $filtrosRecolhidosInicial ? 'hidden' : '' }} space-y-3 pt-1">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    <div>
                        <label class="block text-[11px] font-medium text-[var(--text-secondary)] mb-1">Banca</label>
                        <select name="banca_id"
                            class="input-token w-full rounded-lg px-3 py-2 text-xs">
                            <option value="">Todas as bancas</option>
                            @foreach ($bancas as $banca)
                                <option value="{{ $banca->id }}" @selected($filtros['banca_id'] === $banca->id)>{{ $banca->nome }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-[var(--text-secondary)] mb-1">Ano</label>
                        <select name="ano"
                            class="input-token w-full rounded-lg px-3 py-2 text-xs">
                            <option value="">Todos os anos</option>
                            @foreach ($anos as $ano)
                                <option value="{{ $ano }}" @selected($filtros['ano'] === (int) $ano)>{{ $ano }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-[var(--text-secondary)] mb-1">Disciplina / Nó Pai</label>
                        <select name="disciplina_id"
                            class="input-token w-full rounded-lg px-3 py-2 text-xs">
                            <option value="">Toda a árvore</option>
                            @foreach ($disciplinasOpcoes as $opt)
                                <option value="{{ $opt['id'] }}" @selected($filtros['disciplina_id'] === $opt['id'])>
                                    {{ str_repeat('— ', $opt['nivel'] - 1) }}{{ $opt['titulo'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-[var(--text-secondary)] mb-1">Status</label>
                        <select name="status"
                            class="input-token w-full rounded-lg px-3 py-2 text-xs">
                            <option value="todas" @selected($filtros['status'] === 'todas')>Todas</option>
                            <option value="ineditas" @selected($filtros['status'] === 'ineditas')>Inéditas</option>
                            <option value="erradas" @selected($filtros['status'] === 'erradas')>Erradas</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-[var(--text-secondary)] mb-1">Dificuldade mínima</label>
                        <select name="dificuldade_minima"
                            class="input-token w-full rounded-lg px-3 py-2 text-xs">
                            <option value="">Todas</option>
                            @foreach (\App\Enums\DificuldadeQuestao::cases() as $dificuldade)
                                <option value="{{ $dificuldade->value }}" @selected($filtros['dificuldade_minima'] === $dificuldade->value)>{{ $dificuldade->label() }} ou mais</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-[var(--border-subtle)]">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <label title="Prioriza questões parecidas com as que você errou recentemente neste tema"
                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-[var(--border-subtle)] bg-[var(--bg-base)] hover:bg-[var(--bg-surface-hover)] has-[:checked]:border-[var(--accent-primary)] has-[:checked]:bg-[var(--accent-bg)] text-xs font-medium text-[var(--text-primary)] cursor-pointer select-none theme-transition">
                            <input type="checkbox" name="semelhantes" value="1" @checked($filtros['semelhantes'])
                                class="w-3.5 h-3.5 rounded accent-[var(--accent-primary)] shrink-0 cursor-pointer">
                            <span>Priorizar semelhantes</span>
                        </label>
                        <label title="Alterna questões entre diferentes subtemas para treinar discriminação de padrões"
                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-[var(--border-subtle)] bg-[var(--bg-base)] hover:bg-[var(--bg-surface-hover)] has-[:checked]:border-[var(--accent-primary)] has-[:checked]:bg-[var(--accent-bg)] text-xs font-medium text-[var(--text-primary)] cursor-pointer select-none theme-transition">
                            <input type="checkbox" name="intercalado" value="1" @checked($filtros['intercalado'])
                                class="w-3.5 h-3.5 rounded accent-[var(--accent-primary)] shrink-0 cursor-pointer">
                            <span>Modo Intercalado</span>
                        </label>
                    </div>

                    <button type="submit"
                        class="btn-primary-token inline-flex items-center justify-center gap-1.5 py-2 px-4 rounded-lg text-xs font-semibold shadow-sm shrink-0">
                        <i data-lucide="filter" class="w-3.5 h-3.5"></i>
                        <span>Filtrar Simulado</span>
                    </button>
                </div>
            </div>
        </form>

        <!-- Sessão: uma questão por vez -->
        <div id="arena-sessao" class="space-y-4">
            <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                <span id="arena-progresso">Questão 1 de {{ $questoes->count() }}</span>
                <span>Responda para liberar a próxima</span>
            </div>
            <div class="h-1.5 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                <div id="arena-progresso-barra" class="h-full bg-blue-600 transition-all" style="width: {{ $questoes->isNotEmpty() ? 100 / $questoes->count() : 0 }}%"></div>
            </div>
            @forelse ($questoes as $indiceQ => $questao)
                <article id="arena-questao-{{ $questao->id }}"
                    data-arena-index="{{ $indiceQ }}" class="{{ $indiceQ > 0 ? 'hidden' : '' }} bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 sm:p-7 shadow-sm space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-mono text-slate-500 dark:text-slate-400">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-slate-800 dark:text-slate-200">
                                Q{{ $indiceQ + 1 }} · {{ $questao->banca?->nome ?? 'Geral' }}@if ($questao->ano) · {{ $questao->ano }}@endif
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-sans bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                {{ $questao->conhecimento?->caminhoCompleto() ?? 'Geral' }}
                            </span>
                            @if ($questao->dificuldade)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-sans font-semibold {{ $questao->dificuldade->badgeClasses() }}">
                                    {{ $questao->dificuldade->label() }}
                                </span>
                            @endif
                            @if ((int) $questao->vezes_resolvidas === 0)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-sans font-semibold bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300">
                                    Inédita
                                </span>
                            @endif
                        </div>
                        <span id="arena-stats-{{ $questao->id }}">
                            Resolvida {{ $questao->vezes_resolvidas }}x ({{ $questao->vezes_acertadas }} acertos)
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

                    <form action="{{ route('pratica.responder') }}" method="POST"
                        onsubmit="return responderArenaAjax(event, {{ $questao->id }})"
                        class="space-y-3">
                        @csrf
                        <input type="hidden" name="questao_id" value="{{ $questao->id }}">
                        <input type="hidden" name="mapa_visual" value="{{ json_encode(collect($questao->alternativas_exibicao ?? [])->mapWithKeys(fn ($item) => [$item['chave'] => $item['visual']])->all()) }}">

                        <div class="space-y-2">
                            @foreach ($questao->alternativas_exibicao ?? [] as $alternativa)
                                @php $letraUpper = $alternativa['chave']; @endphp
                                <label data-questao="{{ $questao->id }}" data-letra="{{ $letraUpper }}" data-visual="{{ $alternativa['visual'] }}"
                                    class="arena-alt-label flex items-start gap-3 p-3 rounded-lg border border-slate-200/90 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/40 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50/50 dark:has-[:checked]:bg-blue-950/30 cursor-pointer transition text-sm">
                                    <input type="radio" name="marcada" value="{{ $letraUpper }}" required
                                        class="mt-0.5 text-blue-600 focus:ring-blue-500">
                                    <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 shrink-0">
                                        {{ $alternativa['visual'] }}
                                    </span>
                                    <span class="text-slate-800 dark:text-slate-200 leading-snug">{{ $alternativa['texto'] }}</span>
                                </label>
                            @endforeach
                        </div>

                        <input type="hidden" name="causa_raiz" value="{{ $questao->causa_erro_padrao?->value ?? \App\Enums\CausaErro::LACUNA_TEORICA->value }}">

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100 dark:border-slate-800">
                            <!-- Calibração Metacognitiva -->
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="text-slate-500 dark:text-slate-400 font-medium">Confiança:</span>
                                <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 cursor-pointer">
                                    <input type="radio" name="confianca" value="certeza" checked class="text-emerald-600 focus:ring-emerald-500">
                                    <span class="text-slate-700 dark:text-slate-200">Certeza</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-amber-200 dark:border-amber-700/60 bg-amber-50/60 dark:bg-amber-950/20 cursor-pointer">
                                    <input type="radio" name="confianca" value="duvida" class="text-amber-600 focus:ring-amber-500">
                                    <span class="text-amber-800 dark:text-amber-300">Na dúvida / Chute</span>
                                </label>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="hidden sm:inline text-[11px] text-slate-400 font-mono">Atalhos: A–E / 1–5 · Enter</span>
                                <button type="submit" id="btn-arena-responder-{{ $questao->id }}"
                                    class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white text-xs font-semibold transition shadow-sm">
                                    Responder
                                </button>
                            </div>
                        </div>

                        <div id="arena-feedback-{{ $questao->id }}" class="hidden rounded-xl p-4 text-xs space-y-2.5"></div>
                        <div class="flex justify-end">
                            <button type="button" data-arena-next="{{ $questao->id }}" onclick="avancarArena({{ $indiceQ }})"
                                class="hidden w-full sm:w-auto px-5 py-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition shadow-sm">
                                {{ $loop->last ? 'Concluir sessão' : 'Próxima questão' }} →
                            </button>
                        </div>
                    </form>
                </article>
            @empty
                <div class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-10 text-center shadow-sm">
                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        Nenhuma questão encontrada para os filtros selecionados.
                    </p>
                </div>
            @endforelse
        </div>
    </div>

    <script>
        const ARENA_CSRF = @json(csrf_token());
        const ARENA_CAUSAS = @json(collect($causasErro)->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])->values());
        const ARENA_CHECKPOINT_URL = @json(route('pratica.checkpoint'));
        const ARENA_SESSION_KEY = 'hipomnema_arena_' + new URLSearchParams(location.search).toString();
        const ARENA_QUESTION_IDS = [...document.querySelectorAll('[data-arena-index]')].map(el => el.id);
        let arenaRespondidas = 0;
        let arenaAcertos = 0;
        let arenaSegundos = 0;
        let arenaTimerRodando = false;
        let arenaTimerModo = 'livre';
        let arenaLimiteSegundos = {{ max(1, $questoes->count() * 3) * 60 }};
        let arenaRespostaIds = [];
        let arenaStoredResponses = {};
        let arenaMinutosCheckpoint = 0;
        let arenaPendingSeconds = 0;
        let arenaCheckpointBusy = false;
        let arenaCheckpointId = null;

        function salvarEstadoArena() {
            localStorage.setItem(ARENA_SESSION_KEY, JSON.stringify({
                questionIds: ARENA_QUESTION_IDS,
                current: [...document.querySelectorAll('[data-arena-index]')].findIndex(el => !el.classList.contains('hidden')),
                answered: arenaRespostaIds,
                correct: arenaAcertos,
                seconds: arenaSegundos,
                mode: arenaTimerModo,
                limit: arenaLimiteSegundos,
                running: arenaTimerRodando,
                savedAt: Date.now(),
                checkpointMinutes: arenaMinutosCheckpoint,
                responses: arenaStoredResponses,
                pendingSeconds: arenaPendingSeconds,
                checkpointId: arenaCheckpointId
            }));
        }

        async function registrarMinutoArena() {
            if (arenaPendingSeconds < 60 || arenaCheckpointBusy) return;
            arenaCheckpointBusy = true;
            const minutos = Math.floor(arenaPendingSeconds / 60);
            arenaCheckpointId ||= crypto.randomUUID();
            try {
                const response = await fetch(ARENA_CHECKPOINT_URL, {
                    method: 'POST', keepalive: true,
                    headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': ARENA_CSRF},
                    body: JSON.stringify({checkpoint_id: arenaCheckpointId, minutos, questoes: 0, acertos: 0})
                });
                if (!response.ok) throw new Error('checkpoint');
                arenaPendingSeconds -= minutos * 60;
                arenaMinutosCheckpoint += minutos;
                arenaCheckpointId = null;
                salvarEstadoArena();
            } catch (_) {
                // O tempo continua salvo localmente para tentar novamente.
            } finally {
                arenaCheckpointBusy = false;
            }
        }

        try {
            const saved = JSON.parse(localStorage.getItem(ARENA_SESSION_KEY) || 'null');
            if (saved && JSON.stringify(saved.questionIds) === JSON.stringify(ARENA_QUESTION_IDS)) {
                arenaSegundos = Number(saved.seconds) || 0;
                arenaTimerModo = saved.mode || 'livre';
                arenaLimiteSegundos = Number(saved.limit) || arenaLimiteSegundos;
                arenaMinutosCheckpoint = Number(saved.checkpointMinutes) || 0;
                arenaPendingSeconds = Math.max(0, arenaSegundos - arenaMinutosCheckpoint * 60);
                arenaPendingSeconds = Number(saved.pendingSeconds ?? arenaPendingSeconds);
                arenaCheckpointId = saved.checkpointId || null;
                arenaStoredResponses = saved.responses || {};
                arenaAcertos = Number(saved.correct) || 0;
                arenaRespostaIds = Array.isArray(saved.answered) ? saved.answered : [];
                arenaRespondidas = arenaRespostaIds.length;
                const artigos = [...document.querySelectorAll('[data-arena-index]')];
                artigos.forEach((article, index) => {
                    const answered = arenaRespostaIds.includes(article.id);
                    article.classList.toggle('hidden', index !== Math.max(0, Math.min(saved.current || 0, artigos.length - 1)));
                    if (answered) {
                        article.querySelectorAll('input, select').forEach(input => input.disabled = true);
                        article.querySelector('#btn-arena-responder-' + article.id.replace('arena-questao-', ''))?.classList.add('hidden');
                        article.querySelector('[data-arena-next]')?.classList.remove('hidden');
                        const savedAnswer = arenaStoredResponses[article.id];
                        if (savedAnswer) {
                            article.querySelectorAll('.arena-alt-label').forEach(label => {
                                if (label.dataset.letra === savedAnswer.gabarito) label.classList.add('border-emerald-500', 'bg-emerald-50', 'dark:bg-emerald-500/15');
                                else if (!savedAnswer.acertou && label.dataset.letra === savedAnswer.marcada) label.classList.add('border-rose-500', 'bg-rose-50', 'dark:bg-rose-500/15');
                            });
                            const feedback = article.querySelector('[id^="arena-feedback-"]');
                            feedback.classList.remove('hidden');
                            feedback.textContent = savedAnswer.mensagem || (savedAnswer.acertou ? 'Resposta correta.' : 'Resposta registrada com erro.');
                        }
                    }
                });
                document.getElementById('arena-placar').textContent = `${arenaRespondidas} respondidas · ${arenaAcertos} acertos`;
                if (artigos.length) {
                    const atual = Math.max(0, Math.min(saved.current || 0, artigos.length - 1));
                    document.getElementById('arena-progresso').textContent = `Questão ${atual + 1} de ${artigos.length}`;
                    document.getElementById('arena-progresso-barra').style.width = `${((atual + 1) / artigos.length) * 100}%`;
                }
                arenaTimerRodando = false;
            }
        } catch (_) { localStorage.removeItem(ARENA_SESSION_KEY); }
        atualizarTimerArena();

        function formatarDuracaoArena(seg) {
            const total = Math.max(0, seg);
            const h = Math.floor(total / 3600);
            const m = Math.floor((total % 3600) / 60);
            const s = total % 60;
            if (h > 0) {
                return `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
            }
            return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
        }

        function atualizarTimerArena() {
            const disp = document.getElementById('arena-timer-display');
            const media = document.getElementById('arena-timer-media');
            const btn = document.getElementById('btn-arena-timer-toggle');

            if (disp) {
                if (arenaTimerModo === 'inverso') {
                    const restante = Math.max(0, arenaLimiteSegundos - arenaSegundos);
                    disp.textContent = formatarDuracaoArena(restante);
                    disp.className = 'font-semibold tabular-nums ' + (
                        restante === 0
                            ? 'text-rose-600 dark:text-rose-400'
                            : (restante <= 300 ? 'text-amber-600 dark:text-amber-400' : 'text-blue-600 dark:text-blue-400')
                    );
                } else {
                    disp.textContent = formatarDuracaoArena(arenaSegundos);
                    disp.className = 'font-semibold text-blue-600 dark:text-blue-400 tabular-nums';
                }
            }

            if (media) {
                if (arenaRespondidas > 0) {
                    const med = Math.round(arenaSegundos / arenaRespondidas);
                    const min = Math.floor(med / 60);
                    const seg = med % 60;
                    media.textContent = `· ~${min > 0 ? min + 'm' : ''}${String(seg).padStart(min > 0 ? 2 : 1, '0')}s/q`;
                    media.classList.remove('hidden');
                } else {
                    media.classList.add('hidden');
                }
            }

            if (btn) {
                if (arenaTimerModo === 'inverso' && arenaSegundos >= arenaLimiteSegundos) {
                    btn.textContent = 'Reiniciar';
                } else {
                    btn.textContent = arenaTimerRodando ? 'Pausar' : (arenaSegundos > 0 ? 'Retomar' : 'Iniciar');
                }
            }
        }

        function alterarModoTimerArena() {
            const modoEl = document.getElementById('arena-timer-modo');
            const limiteEl = document.getElementById('arena-timer-limite');
            if (!modoEl || !limiteEl) return;

            arenaTimerModo = modoEl.value;
            limiteEl.classList.toggle('hidden', arenaTimerModo !== 'inverso');
            arenaTimerRodando = false;
            arenaSegundos = 0;
            arenaLimiteSegundos = (Number(limiteEl.value) || 1) * 60;
            atualizarTimerArena();
        }

        function alterarLimiteTimerArena() {
            const limiteEl = document.getElementById('arena-timer-limite');
            if (!limiteEl) return;
            arenaTimerRodando = false;
            arenaSegundos = 0;
            arenaLimiteSegundos = (Number(limiteEl.value) || 1) * 60;
            atualizarTimerArena();
        }

        function toggleArenaTimer() {
            if (arenaTimerModo === 'inverso' && arenaSegundos >= arenaLimiteSegundos) {
                arenaSegundos = 0;
                arenaTimerRodando = true;
                atualizarTimerArena();
                return;
            }
            arenaTimerRodando = !arenaTimerRodando;
            salvarEstadoArena();
            atualizarTimerArena();
        }

        setInterval(() => {
            if (!arenaTimerRodando) return;
            arenaSegundos++;
            arenaPendingSeconds++;
            salvarEstadoArena();
            if (arenaPendingSeconds >= 60) registrarMinutoArena();
            if (arenaTimerModo === 'inverso' && arenaSegundos >= arenaLimiteSegundos) {
                arenaSegundos = arenaLimiteSegundos;
                arenaTimerRodando = false;
            }
            atualizarTimerArena();
        }, 1000);

        function toggleFiltrosArena() {
            const body = document.getElementById('arena-filtros-body');
            const txt = document.getElementById('texto-toggle-filtros-arena');
            if (!body) return;
            const oculto = body.classList.toggle('hidden');
            if (txt) txt.textContent = oculto ? '· Mostrar' : '· Recolher';
        }

        async function atualizarCausaErroArena(erroId, novaCausa, statusEl) {
            if (statusEl) statusEl.textContent = 'Salvando...';
            const resp = await fetch(`/erros/${erroId}/causa`, {
                method: 'PATCH',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': ARENA_CSRF
                },
                body: JSON.stringify({ causa_raiz: novaCausa })
            });
            if (statusEl) {
                statusEl.textContent = resp.ok ? 'Salvo' : 'Erro';
            }
        }

        async function responderArenaAjax(e, questaoId) {
            e.preventDefault();
            const form = e.target;
            const marcadaEl = form.querySelector('input[name="marcada"]:checked');
            if (!marcadaEl) return false;

            const confiancaEl = form.querySelector('input[name="confianca"]:checked');
            const causaEl = form.querySelector('input[name="causa_raiz"], select[name="causa_raiz"]');
            const btn = document.getElementById('btn-arena-responder-' + questaoId);
            btn.disabled = true;

            const resp = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': ARENA_CSRF
                },
                body: JSON.stringify({
                    questao_id: questaoId,
                    marcada: marcadaEl.value,
                    confianca: confiancaEl ? confiancaEl.value : 'certeza',
                    causa_raiz: causaEl ? causaEl.value : null,
                    mapa_visual: JSON.stringify(Object.fromEntries(
                        [...form.querySelectorAll('.arena-alt-label')].map(label => [label.dataset.letra, label.dataset.visual])
                    ))
                })
            });

            if (!resp.ok) {
                btn.disabled = false;
                form.submit();
                return false;
            }

            const data = await resp.json();
            arenaStoredResponses['arena-questao-' + questaoId] = {
                acertou: data.acertou, marcada: data.marcada, gabarito: data.gabarito,
                mensagem: data.mensagem, comentario: data.comentario,
                checkpointId: crypto.randomUUID()
            };
            fetch(ARENA_CHECKPOINT_URL, {
                method: 'POST', keepalive: true,
                headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': ARENA_CSRF},
                body: JSON.stringify({checkpoint_id: arenaStoredResponses['arena-questao-' + questaoId].checkpointId,
                    minutos: 0, questoes: 1, acertos: data.acertou ? 1 : 0})
            }).catch(() => {});

            form.querySelectorAll('.arena-alt-label').forEach(label => {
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

            const fb = document.getElementById('arena-feedback-' + questaoId);
            fb.className = 'rounded-xl p-4 text-xs space-y-2 border ';
            if (data.acertou && data.revisao_sinalizada) {
                fb.className += 'bg-amber-50 border-amber-200 text-amber-800 dark:bg-amber-500/15 dark:border-amber-500/30 dark:text-amber-300';
                arenaAcertos++;
            } else if (data.acertou) {
                fb.className += 'bg-emerald-50 border-emerald-200 text-emerald-800 dark:bg-emerald-500/15 dark:border-emerald-500/30 dark:text-emerald-300';
                arenaAcertos++;
            } else {
                fb.className += 'bg-rose-50 border-rose-200 text-rose-800 dark:bg-rose-500/15 dark:border-rose-500/30 dark:text-rose-300';
            }
            arenaRespondidas++;
            arenaRespostaIds.push('arena-questao-' + questaoId);

            let html = `<p class="font-semibold">${escapeHtmlArena(data.mensagem)}</p>`;
            if (data.comentario) {
                html += `<p class="text-slate-700 dark:text-slate-200 leading-relaxed pt-1.5 border-t border-current/15"><strong>Comentário:</strong> ${escapeHtmlArena(data.comentario)}</p>`;
            }
            if (!data.acertou && data.erro && data.erro.id) {
                const optsCausa = ARENA_CAUSAS.map(c =>
                    `<option value="${escapeHtmlArena(c.value)}" ${c.value === data.erro.causa_raiz ? 'selected' : ''}>${escapeHtmlArena(c.label)}</option>`
                ).join('');
                html += `
                    <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-current/15">
                        <label class="font-semibold">Causa do erro:</label>
                        <select data-erro-causa-select="${data.erro.id}"
                            class="rounded-lg border border-rose-300 dark:border-rose-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 px-2.5 py-1 text-xs outline-none">
                            ${optsCausa}
                        </select>
                        <span data-erro-causa-status="${data.erro.id}" class="text-[11px] font-mono opacity-80"></span>
                    </div>
                `;
            }
            fb.innerHTML = html;
            fb.classList.remove('hidden');

            const selectCausaFeedback = fb.querySelector('[data-erro-causa-select]');
            if (selectCausaFeedback) {
                selectCausaFeedback.addEventListener('change', () => {
                    const st = fb.querySelector('[data-erro-causa-status]');
                    atualizarCausaErroArena(selectCausaFeedback.dataset.erroCausaSelect, selectCausaFeedback.value, st);
                });
            }

            document.getElementById('arena-stats-' + questaoId).textContent = `Resolvida ${data.vezes_resolvidas}x (${data.vezes_acertadas} acertos)`;
            document.getElementById('arena-placar').textContent = `${arenaRespondidas} respondidas · ${arenaAcertos} acertos`;
            atualizarTimerArena();
            salvarEstadoArena();

            btn.disabled = false;
            btn.classList.add('hidden');
            const nextBtn = form.querySelector('[data-arena-next]');
            if (nextBtn) nextBtn.classList.remove('hidden');
            form.querySelectorAll('input, select').forEach(campo => {
                if (!fb.contains(campo)) campo.disabled = true;
            });
            return false;
        }

        document.addEventListener('keydown', evento => {
            if (evento.ctrlKey || evento.altKey || evento.metaKey) return;
            const alvo = evento.target;
            if (alvo instanceof HTMLElement && (
                alvo.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(alvo.tagName)
            )) {
                if (!(alvo.tagName === 'INPUT' && alvo.type === 'radio')) return;
            }

            const questaoVisivel = document.querySelector('[data-arena-index]:not(.hidden)');
            if (!questaoVisivel) return;

            const tecla = evento.key.toUpperCase();
            const mapaIndice = { '1': 0, '2': 1, '3': 2, '4': 3, '5': 4, 'A': 0, 'B': 1, 'C': 2, 'D': 3, 'E': 4 };
            if (Object.prototype.hasOwnProperty.call(mapaIndice, tecla)) {
                const radios = [...questaoVisivel.querySelectorAll('input[type="radio"][name="marcada"]:not(:disabled)')];
                const radioAlvo = radios[mapaIndice[tecla]];
                if (radioAlvo) {
                    evento.preventDefault();
                    radioAlvo.checked = true;
                }
                return;
            }

            if (evento.key === 'Enter') {
                const nextBtn = questaoVisivel.querySelector('[data-arena-next]:not(.hidden)');
                if (nextBtn) {
                    evento.preventDefault();
                    nextBtn.click();
                    return;
                }
                const respBtn = questaoVisivel.querySelector('button[type="submit"]:not(.hidden)');
                if (respBtn && questaoVisivel.querySelector('input[type="radio"][name="marcada"]:checked')) {
                    evento.preventDefault();
                    respBtn.click();
                }
            }
        });

        function avancarArena(indiceAtual) {
            const artigos = [...document.querySelectorAll('[data-arena-index]')];
            const atual = artigos[indiceAtual];
            const proximo = artigos[indiceAtual + 1];
            if (proximo) {
                atual.classList.add('hidden');
                proximo.classList.remove('hidden');
                document.getElementById('arena-progresso').textContent = `Questão ${indiceAtual + 2} de ${artigos.length}`;
                document.getElementById('arena-progresso-barra').style.width = `${((indiceAtual + 2) / artigos.length) * 100}%`;
                proximo.scrollIntoView({ behavior: 'smooth', block: 'start' });
                salvarEstadoArena();
                return;
            }

            document.getElementById('arena-progresso').textContent = 'Sessão concluída';
            document.getElementById('arena-progresso-barra').style.width = '100%';
            atual.innerHTML = `<div class="py-10 text-center space-y-3"><h2 class="text-xl font-bold">Sessão concluída</h2><p class="text-sm text-slate-500">${arenaRespondidas} respondidas · ${arenaAcertos} acertos</p><a href="${location.pathname + location.search}" class="inline-flex px-4 py-2 rounded-lg bg-blue-600 text-white text-sm font-semibold">Recomeçar sessão</a></div>`;
            localStorage.removeItem(ARENA_SESSION_KEY);
        }

        function escapeHtmlArena(str) {
            return String(str ?? '').replace(/[&<>"']/g, m => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
            })[m]);
        }
    </script>
@endsection
