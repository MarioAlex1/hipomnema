@extends('layouts.app')

@section('content')
    <div class="max-w-3xl mx-auto space-y-6">
        <!-- Cabeçalho -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Flashcards</h1>

            <div class="flex items-center gap-2">
                @if ($conhecimentoId)
                    <a href="{{ route('flashcards.revisar') }}"
                        class="px-3 py-2 rounded-lg text-xs font-medium bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 dark:bg-slate-900 dark:border-slate-800 dark:text-slate-300">
                        Todas as disciplinas
                    </a>
                @endif
                <button type="button" onclick="toggleFormCard()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold bg-blue-600 hover:bg-blue-700 text-white transition shadow-sm">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>Novo Flashcard</span>
                </button>
            </div>
        </div>

        <!-- Formulário expansível de criação rápida -->
        <section id="form-novo-flashcard"
            class="hidden bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-semibold text-sm text-slate-900 dark:text-slate-100">Criar Novo Flashcard</h2>
                <button type="button" onclick="toggleFormCard()" aria-label="Fechar"
                    class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 transition">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="{{ route('flashcards.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Conhecimento</label>
                    <select name="conhecimento_id" required
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none">
                        <option value="" disabled @selected(!$conhecimentoId)>Selecione o tópico...</option>
                        @foreach ($topicos ?? [] as $topico)
                            <option value="{{ $topico->id }}" @selected($conhecimentoId === $topico->id)>
                                {{ $topico->pai?->titulo }} › {{ $topico->titulo }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Pergunta
                        (Frente)</label>
                    <textarea name="pergunta" rows="2" required placeholder="Ex: Qual a diferença entre INNER JOIN e LEFT JOIN?"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Resposta
                        (Verso)</label>
                    <textarea name="resposta" rows="3" required
                        placeholder="Ex: INNER JOIN retorna apenas correspondências; LEFT JOIN preserva todas as linhas da tabela à esquerda..."
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"></textarea>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                        class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white text-xs font-semibold transition shadow-sm">Salvar
                        Flashcard</button>
                </div>
            </form>
        </section>

        @if ($cartaAtual)
            @php
                $cardsPayload = $pendentes->map(function ($card) {
                    return [
                        'id' => $card->id,
                        'disciplina' => $card->conhecimento?->pai?->titulo ?? '',
                        'topico' => $card->conhecimento?->titulo ?? 'Geral',
                        'dominioLabel' => $card->conhecimento?->estado_dominio?->label(),
                        'dominioClasses' => $card->conhecimento?->estado_dominio?->badgeClasses(),
                        'intervaloDias' => $card->conhecimento?->intervalo_dias,
                        'pergunta' => $card->pergunta,
                        'resposta' => $card->resposta,
                        'responderUrl' => route('flashcards.responder', $card),
                    ];
                })->values();
            @endphp

            <!-- Status da Fila -->
            <div id="fc-status-wrapper" class="space-y-2">
                <div class="flex items-center justify-between text-xs text-[var(--text-secondary)]">
                    <span>
                        <span id="fc-disciplina">{{ $cartaAtual->conhecimento?->pai?->titulo }}</span>
                        <span id="fc-sep" class="{{ $cartaAtual->conhecimento?->pai?->titulo ? '' : 'hidden' }}"> › </span>
                        <strong id="fc-topico" class="text-[var(--text-primary)]">{{ $cartaAtual->conhecimento?->titulo }}</strong>
                    </span>
                    <span id="fc-contador" class="font-mono">1/{{ $pendentes->count() }} · {{ $pendentes->count() }}
                        {{ $pendentes->count() === 1 ? 'carta restante' : 'cartas restantes' }}</span>
                </div>
                <div class="w-full h-1.5 bg-[var(--bg-surface-hover)] rounded-full overflow-hidden">
                    <div id="fc-progresso" style="width: {{ max(8, (int) round(100 / max(1, $pendentes->count()))) }}%"
                        class="h-full bg-[var(--accent-primary)] rounded-full transition-all duration-150"></div>
                </div>
            </div>

            <!-- Carta Principal -->
            <div id="fc-card-container"
                class="card-surface rounded-2xl p-6 sm:p-10 text-center min-h-[360px] sm:min-h-[400px] flex flex-col justify-between gap-6">
                <div class="min-h-[28px] flex items-center justify-center shrink-0">
                    <span id="fc-badge"
                        class="{{ $cartaAtual->conhecimento ? 'inline-block' : 'hidden' }} text-xs font-medium px-3 py-1 rounded-full {{ $cartaAtual->conhecimento?->estado_dominio->badgeClasses() ?? '' }}">
                        @if ($cartaAtual->conhecimento)
                            {{ $cartaAtual->conhecimento->estado_dominio->label() }}
                            (D{{ $cartaAtual->conhecimento->intervalo_dias }})
                        @endif
                    </span>
                </div>

                <div class="flex-1 flex flex-col items-center justify-center space-y-3 py-2 max-h-[220px] overflow-y-auto">
                    <span
                        class="text-[11px] font-mono uppercase tracking-widest text-[var(--text-muted)] block shrink-0">Pergunta</span>
                    <p id="fc-pergunta"
                        class="text-xl sm:text-2xl font-semibold text-[var(--text-primary)] leading-relaxed whitespace-pre-line">
                        {{ $cartaAtual->pergunta }}
                    </p>
                </div>

                <!-- Botão Mostrar Resposta -->
                <div id="area-mostrar-resposta" class="shrink-0">
                    <div class="flex flex-wrap items-center justify-center gap-3">
                        <button type="button" id="btn-fc-voltar" onclick="navegarFlashcard(-1)" @disabled($pendentes->count() <= 1)
                            title="Carta anterior (←)"
                            class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-[var(--bg-base)] hover:bg-[var(--bg-surface-hover)] text-[var(--text-secondary)] hover:text-[var(--text-primary)] border border-[var(--border-subtle)] text-sm font-semibold theme-transition disabled:opacity-40 disabled:cursor-not-allowed">
                            <span aria-hidden="true">←</span>
                            <span>Voltar</span>
                        </button>

                        <button type="button" id="btn-mostrar-resposta" onclick="revelarResposta()"
                            class="btn-primary-token inline-flex items-center gap-2.5 px-6 py-3 rounded-xl text-sm font-semibold shadow-sm">
                            <span>Mostrar Resposta</span>
                            <kbd class="text-[11px] font-mono px-1.5 py-0.5 rounded bg-black/15 dark:bg-black/25">Espaço</kbd>
                        </button>

                        <button type="button" id="btn-fc-proximo" onclick="navegarFlashcard(1)" @disabled($pendentes->count() <= 1)
                            title="Próxima carta (→)"
                            class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-[var(--bg-base)] hover:bg-[var(--bg-surface-hover)] text-[var(--text-secondary)] hover:text-[var(--text-primary)] border border-[var(--border-subtle)] text-sm font-semibold theme-transition disabled:opacity-40 disabled:cursor-not-allowed">
                            <span>Próximo</span>
                            <span aria-hidden="true">→</span>
                        </button>
                    </div>
                </div>

                <!-- Verso da Carta (Oculto inicialmente) -->
                <div id="area-resposta" class="hidden pt-6 border-t border-[var(--border-subtle)] space-y-6 shrink-0">
                    <div class="space-y-2">
                        <span
                            class="text-[11px] font-mono uppercase tracking-widest text-[var(--status-success)] block">Resposta</span>
                        <p id="fc-resposta"
                            class="text-base sm:text-lg text-[var(--text-primary)] leading-relaxed whitespace-pre-line">
                            {{ $cartaAtual->resposta }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                        <button type="button" id="btn-fc-errei" onclick="responderFlashcard(0)"
                            class="px-5 py-2.5 rounded-xl bg-[var(--status-error-bg)] hover:opacity-90 text-[var(--status-error)] border border-[var(--status-error-border)] text-sm font-semibold theme-transition disabled:opacity-50">
                            Errei (Volta D1)
                        </button>

                        <button type="button" id="btn-fc-acertei" onclick="responderFlashcard(1)"
                            class="px-5 py-2.5 rounded-xl bg-[var(--status-success)] hover:opacity-90 text-white dark:text-[#0f172a] text-sm font-semibold theme-transition shadow-sm disabled:opacity-50">
                            Acertei (Avança)
                        </button>
                    </div>
                </div>
            </div>

            <!-- Fila Zerada (exibida dinamicamente ao concluir todas) -->
            <div id="fc-fila-zerada"
                class="hidden card-surface rounded-2xl p-10 text-center space-y-2.5">
                <div
                    class="w-11 h-11 rounded-full bg-[var(--status-success-bg)] text-[var(--status-success)] flex items-center justify-center mx-auto">
                    <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                </div>
                <h2 class="text-base font-bold text-[var(--text-primary)]">Fila de flashcards em dia!</h2>
                <p class="text-xs text-[var(--text-secondary)]">
                    {{ $totalCards }} {{ $totalCards === 1 ? 'carta cadastrada' : 'cartas cadastradas' }} · nenhuma pendente agora.
                </p>
            </div>
        @else
            <!-- Fila Zerada -->
            <div
                class="card-surface rounded-2xl p-10 text-center space-y-2.5">
                <div
                    class="w-11 h-11 rounded-full bg-[var(--status-success-bg)] text-[var(--status-success)] flex items-center justify-center mx-auto">
                    <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                </div>
                <h2 class="text-base font-bold text-[var(--text-primary)]">Fila de flashcards em dia!</h2>
                <p class="text-xs text-[var(--text-secondary)]">
                    {{ $totalCards }} {{ $totalCards === 1 ? 'carta cadastrada' : 'cartas cadastradas' }} · nenhuma pendente agora.
                </p>
            </div>
        @endif
    </div>

    <script>
        const FC_CSRF = '{{ csrf_token() }}';
        const fcCards = @json($cardsPayload ?? []);
        let fcIndice = 0;
        let fcEnviando = false;

        function toggleFormCard() {
            document.getElementById('form-novo-flashcard').classList.toggle('hidden');
        }

        function revelarResposta() {
            const btnArea = document.getElementById('area-mostrar-resposta');
            const ansArea = document.getElementById('area-resposta');
            if (btnArea && ansArea) {
                btnArea.classList.add('hidden');
                ansArea.classList.remove('hidden');
            }
        }

        function renderizarFlashcardAtual() {
            const statusWrapper = document.getElementById('fc-status-wrapper');
            const cardContainer = document.getElementById('fc-card-container');
            const filaZerada = document.getElementById('fc-fila-zerada');

            if (!fcCards.length) {
                statusWrapper?.classList.add('hidden');
                cardContainer?.classList.add('hidden');
                filaZerada?.classList.remove('hidden');
                return;
            }

            if (fcIndice < 0) fcIndice = fcCards.length - 1;
            if (fcIndice >= fcCards.length) fcIndice = 0;

            const card = fcCards[fcIndice];
            const total = fcCards.length;

            const discEl = document.getElementById('fc-disciplina');
            const sepEl = document.getElementById('fc-sep');
            const topEl = document.getElementById('fc-topico');
            const contEl = document.getElementById('fc-contador');
            const progEl = document.getElementById('fc-progresso');
            const badgeEl = document.getElementById('fc-badge');
            const pergEl = document.getElementById('fc-pergunta');
            const respEl = document.getElementById('fc-resposta');

            if (discEl) discEl.textContent = card.disciplina || '';
            if (sepEl) sepEl.classList.toggle('hidden', !card.disciplina);
            if (topEl) topEl.textContent = card.topico || '';
            if (contEl) {
                const sufixo = total === 1 ? 'carta restante' : 'cartas restantes';
                contEl.textContent = `${fcIndice + 1}/${total} · ${total} ${sufixo}`;
            }
            if (progEl) {
                const pct = Math.max(8, Math.round(((fcIndice + 1) / total) * 100));
                progEl.style.width = `${pct}%`;
            }

            if (badgeEl) {
                if (card.dominioLabel) {
                    badgeEl.className = `inline-block text-xs font-medium px-3 py-1 rounded-full ${card.dominioClasses || ''}`;
                    badgeEl.textContent = `${card.dominioLabel} (D${card.intervaloDias ?? 1})`;
                } else {
                    badgeEl.className = 'hidden';
                }
            }

            if (pergEl) pergEl.textContent = card.pergunta;
            if (respEl) respEl.textContent = card.resposta;

            document.getElementById('area-mostrar-resposta')?.classList.remove('hidden');
            document.getElementById('area-resposta')?.classList.add('hidden');

            const btnVoltar = document.getElementById('btn-fc-voltar');
            const btnProximo = document.getElementById('btn-fc-proximo');
            if (btnVoltar) btnVoltar.disabled = total <= 1;
            if (btnProximo) btnProximo.disabled = total <= 1;
        }

        function navegarFlashcard(delta) {
            if (fcCards.length <= 1 || fcEnviando) return;
            fcIndice = (fcIndice + delta + fcCards.length) % fcCards.length;
            renderizarFlashcardAtual();
        }

        async function responderFlashcard(acertou) {
            if (!fcCards.length || fcEnviando) return;
            const card = fcCards[fcIndice];
            fcEnviando = true;

            const btnErrei = document.getElementById('btn-fc-errei');
            const btnAcertei = document.getElementById('btn-fc-acertei');
            if (btnErrei) btnErrei.disabled = true;
            if (btnAcertei) btnAcertei.disabled = true;

            try {
                const res = await fetch(card.responderUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': FC_CSRF,
                    },
                    body: JSON.stringify({ acertou: Boolean(acertou) }),
                });

                if (res.ok) {
                    fcCards.splice(fcIndice, 1);
                    if (fcIndice >= fcCards.length) fcIndice = 0;
                    renderizarFlashcardAtual();
                } else {
                    window.location.reload();
                }
            } catch (_) {
                window.location.reload();
            } finally {
                fcEnviando = false;
                if (btnErrei) btnErrei.disabled = false;
                if (btnAcertei) btnAcertei.disabled = false;
            }
        }

        document.addEventListener('keydown', function(e) {
            if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) return;

            if (e.code === 'Space') {
                const btnArea = document.getElementById('area-mostrar-resposta');
                if (btnArea && !btnArea.classList.contains('hidden')) {
                    e.preventDefault();
                    revelarResposta();
                }
            } else if (e.key === 'ArrowRight') {
                e.preventDefault();
                navegarFlashcard(1);
            } else if (e.key === 'ArrowLeft') {
                e.preventDefault();
                navegarFlashcard(-1);
            }
        });
    </script>
@endsection
