@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Barra Superior da Sala de Estudos -->
    <div class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-1 min-w-0">
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" class="hover:text-blue-600 dark:hover:text-blue-400">Hoje</a>
                <span>›</span>
                <span>{{ $conhecimento->pai?->titulo ?? 'Disciplina' }}</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-medium {{ $conhecimento->estado_dominio->badgeClasses() }}">
                    {{ $conhecimento->estado_dominio->label() }} (D{{ $conhecimento->intervalo_dias }})
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-slate-100 truncate">
                {{ $conhecimento->titulo }}
            </h1>
        </div>

        <!-- Cronômetro Integrado -->
        <div class="flex flex-wrap items-center gap-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl px-4 py-2.5">
            <select id="timer-modo" onchange="mudarModoTimer()"
                class="text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1.5 font-medium">
                <option value="livre">Cronômetro Livre</option>
                <option value="pomodoro25">Pomodoro 25 min</option>
                <option value="pomodoro50">Bloco 50 min</option>
            </select>

            <div id="timer-display" class="font-mono text-2xl font-bold tracking-wider text-blue-600 dark:text-blue-400 px-2">
                00:00:00
            </div>

            <div class="flex items-center gap-1.5">
                <button type="button" id="btn-timer-toggle" onclick="toggleTimer()"
                    class="px-3.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition">
                    Iniciar
                </button>
                <button type="button" onclick="resetarTimer()" title="Zerar cronômetro"
                    class="px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800">
                    Zerar
                </button>
            </div>
        </div>
    </div>

    @if (session('erro_questao'))
        <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 dark:bg-rose-500/15 dark:border-rose-500/30 dark:text-rose-300 text-sm">
            {{ session('erro_questao') }}
        </div>
    @endif

    <!-- Grid Principal: Área de Estudo (Esquerda) + Fechamento da Sessão (Direita) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Coluna Esquerda (8 colunas): Abas de Conteúdo -->
        <div class="lg:col-span-8 space-y-4">
            <!-- Navegação das Abas -->
            <div class="flex flex-wrap gap-2 border-b border-slate-200 dark:border-slate-800 pb-2">
                <button type="button" onclick="abrirAba('aba-material')" id="tab-aba-material"
                    class="aba-btn px-4 py-2 rounded-lg text-xs font-semibold bg-blue-600 text-white transition">
                    Material &amp; Anotações
                </button>
                <button type="button" onclick="abrirAba('aba-flashcards')" id="tab-aba-flashcards"
                    class="aba-btn px-4 py-2 rounded-lg text-xs font-semibold bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800 transition">
                    Flashcards ({{ $conhecimento->flashcards->count() }})
                </button>
                <button type="button" onclick="abrirAba('aba-questoes')" id="tab-aba-questoes"
                    class="aba-btn px-4 py-2 rounded-lg text-xs font-semibold bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-800 transition">
                    Questões ({{ $conhecimento->questoes->count() }})
                </button>
            </div>

            <!-- ABA 1: Material & Anotações -->
            <section id="aba-material" class="aba-conteudo bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold text-sm text-slate-900 dark:text-slate-100">Resumo Teórico, Comandos &amp; Regras de Prova</h2>
                    <span class="text-[11px] text-slate-400">Salvo direto no nó canônico</span>
                </div>

                <form action="{{ route('estudar.resumo', $conhecimento) }}" method="POST" class="space-y-3">
                    @csrf
                    @method('PATCH')
                    <textarea name="resumo" rows="14"
                        placeholder="Escreva aqui seu resumo do tópico, sintaxe SQL, conceitos de Engenharia de Software, macetes da CETREDE ou links de referência..."
                        class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-950 p-4 text-sm leading-relaxed font-sans focus:border-blue-500 outline-none">{{ $conhecimento->resumo }}</textarea>

                    <div class="flex justify-end">
                        <button type="submit"
                            class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 dark:bg-blue-600 dark:hover:bg-blue-500 text-white text-xs font-semibold transition">
                            Salvar Anotações
                        </button>
                    </div>
                </form>
            </section>

            <!-- ABA 2: Flashcards do Tópico -->
            <section id="aba-flashcards" class="aba-conteudo hidden space-y-4">
                <div class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
                    <h2 class="font-semibold text-sm text-slate-900 dark:text-slate-100">Criar Flashcard Rápido deste Tópico</h2>
                    <form action="{{ route('flashcards.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @csrf
                        <input type="hidden" name="conhecimento_id" value="{{ $conhecimento->id }}">
                        <textarea name="pergunta" rows="2" required placeholder="Frente (Pergunta)..."
                            class="rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 p-2.5 text-xs"></textarea>
                        <textarea name="resposta" rows="2" required placeholder="Verso (Resposta)..."
                            class="rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 p-2.5 text-xs"></textarea>
                        <div class="sm:col-span-2 flex justify-end">
                            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-blue-600 text-white text-xs font-semibold">
                                + Adicionar Carta
                            </button>
                        </div>
                    </form>
                </div>

                @forelse ($conhecimento->flashcards as $card)
                    <div class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
                        <div class="flex items-center justify-between text-[11px] font-mono text-slate-400">
                            <span>Intervalo: D{{ $card->intervalo_dias }}</span>
                            <span>Próx: {{ $card->proxima_revisao?->format('d/m/Y') }}</span>
                        </div>
                        <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $card->pergunta }}</p>
                        <details class="text-xs">
                            <summary class="cursor-pointer text-blue-600 dark:text-blue-400 font-semibold select-none">Revelar resposta</summary>
                            <div class="mt-3 pt-3 border-t border-slate-200 dark:border-slate-800 space-y-3">
                                <p class="text-sm text-slate-700 dark:text-slate-300 whitespace-pre-line">{{ $card->resposta }}</p>
                                <div class="flex gap-2">
                                    <form action="{{ route('flashcards.responder', $card) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="acertou" value="0">
                                        <button type="submit" class="px-3 py-1 rounded bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300 font-semibold">Errei (D1)</button>
                                    </form>
                                    <form action="{{ route('flashcards.responder', $card) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="acertou" value="1">
                                        <button type="submit" class="px-3 py-1 rounded bg-emerald-600 text-white font-semibold">Acertei</button>
                                    </form>
                                </div>
                            </div>
                        </details>
                    </div>
                @empty
                    <div class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-6 text-center text-xs text-slate-500">
                        Nenhum flashcard cadastrado neste tópico ainda.
                    </div>
                @endforelse
            </section>

            <!-- ABA 3: Questões do Tópico -->
            <section id="aba-questoes" class="aba-conteudo hidden space-y-4">
                @forelse ($conhecimento->questoes as $questao)
                    <article class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
                        <div class="flex justify-between text-[11px] font-mono text-slate-400">
                            <span>{{ $questao->banca?->nome ?? 'Geral' }} @if($questao->ano) · {{ $questao->ano }} @endif</span>
                            <span>Resolvida {{ $questao->vezes_resolvidas }}x</span>
                        </div>
                        <p class="text-sm text-slate-900 dark:text-slate-100 whitespace-pre-line">{{ $questao->enunciado }}</p>

                        @if ($questao->imagem_path)
                            <img src="{{ asset('storage/' . $questao->imagem_path) }}" alt="Imagem da questão" class="rounded max-h-60 border border-slate-200 dark:border-slate-800">
                        @endif

                        <form action="{{ route('questoes.responder', $questao) }}" method="POST" class="space-y-2.5">
                            @csrf
                            @foreach ($questao->alternativas ?? [] as $letra => $texto)
                                <label class="flex items-start gap-2.5 p-2.5 rounded-lg border border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/40 cursor-pointer text-xs">
                                    <input type="radio" name="marcada" value="{{ $letra }}" required class="mt-0.5">
                                    <strong class="font-mono">{{ $letra }})</strong>
                                    <span>{{ $texto }}</span>
                                </label>
                            @endforeach
                            <div class="flex items-center justify-between pt-1">
                                <select name="causa_raiz" class="rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-2 py-1 text-xs">
                                    @foreach ($causasErro as $causa)
                                        <option value="{{ $causa->value }}">{{ $causa->label() }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-blue-600 text-white text-xs font-semibold">
                                    Responder
                                </button>
                            </div>
                        </form>
                    </article>
                @empty
                    <div class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-6 text-center space-y-2">
                        <p class="text-xs text-slate-500">Nenhuma questão vinculada a este tópico ainda.</p>
                        <a href="{{ route('questoes.index') }}" class="inline-block text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                            Cadastrar ou importar JSON no Banco de Questões →
                        </a>
                    </div>
                @endforelse
            </section>
        </div>

        <!-- Coluna Direita (4 colunas): Pontos de Atenção + Concluir Sessão -->
        <aside class="lg:col-span-4 space-y-4">
            <!-- Card Concluir Sessão (Sincronizado com o Cronômetro) -->
            <section class="bg-white border-2 border-blue-500/40 dark:bg-slate-900 dark:border-blue-500/40 rounded-xl p-5 shadow-sm space-y-4">
                <div>
                    <h2 class="font-bold text-sm text-slate-900 dark:text-slate-100">Concluir Sessão de Estudo</h2>
                    @if ($blocoCiclo)
                        <p class="text-[11px] text-blue-600 dark:text-blue-400 mt-0.5">
                            Abate automaticamente no Bloco {{ $blocoCiclo->ordem }} ({{ $blocoCiclo->conhecimento?->titulo }})
                        </p>
                    @endif
                </div>

                <form action="{{ route('praticas.store') }}" method="POST" onsubmit="limparTimerAoSalvar()" class="space-y-3">
                    @csrf
                    <input type="hidden" name="conhecimento_id" value="{{ $conhecimento->id }}">
                    @if ($blocoCiclo)
                        <input type="hidden" name="ciclo_bloco_id" value="{{ $blocoCiclo->id }}">
                    @endif

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Tipo da Sessão</label>
                            <select name="tipo" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-2.5 py-1.5 text-xs">
                                <option value="TEORIA" @selected($conhecimento->intervalo_dias === 0)>Teoria (D0 → D1)</option>
                                <option value="REVISAO_ATIVA" @selected($conhecimento->intervalo_dias > 0)>Revisão Ativa</option>
                                <option value="QUESTOES">Bateria de Questões</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Minutos Líquidos</label>
                            <input type="number" name="minutos_liquidos" id="input-minutos-sessao" value="25" min="1" required
                                class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-2.5 py-1.5 text-xs font-mono font-bold">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Questões (opcional)</label>
                            <input type="number" name="total_questoes" value="0" min="0"
                                class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-2.5 py-1.5 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Acertos</label>
                            <input type="number" name="acertos" value="0" min="0"
                                class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-2.5 py-1.5 text-xs font-mono">
                        </div>
                    </div>

                    <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-sm">
                        ✓ Finalizar &amp; Atualizar Revisão
                    </button>
                </form>
            </section>

            <!-- Card Erros Pendentes deste Tópico -->
            <section class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400">Armadilhas &amp; Erros Pendentes</h2>
                    <button type="button" onclick="abrirModalErro({{ $conhecimento->id }})" class="text-xs font-semibold text-rose-600 dark:text-rose-400 hover:underline">
                        + Erro
                    </button>
                </div>

                @forelse ($conhecimento->erros as $erro)
                    <div class="p-3 rounded-lg bg-rose-50/60 border border-rose-200/80 dark:bg-rose-950/20 dark:border-rose-900/50 space-y-1 text-xs">
                        <span class="font-semibold text-rose-700 dark:text-rose-300 block">{{ $erro->causa_raiz->label() }}</span>
                        <p class="text-slate-700 dark:text-slate-300">{{ $erro->conceito_chave }}</p>
                    </div>
                @empty
                    <p class="text-xs text-slate-500 dark:text-slate-400">Nenhum erro pendente neste assunto.</p>
                @endforelse
            </section>
        </aside>
    </div>
</div>

<script>
    const STORAGE_KEY = 'hipomnema_timer_{{ $conhecimento->id }}';
    let timerState = JSON.parse(localStorage.getItem(STORAGE_KEY)) || {
        acumuladoSeg: 0,
        rodando: false,
        inicioTimestamp: null,
        modo: 'livre'
    };

    function segundosTotais() {
        if (!timerState.rodando || !timerState.inicioTimestamp) {
            return timerState.acumuladoSeg;
        }
        return timerState.acumuladoSeg + Math.floor((Date.now() - timerState.inicioTimestamp) / 1000);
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

        if (timerState.modo === 'pomodoro25') {
            exibicao = Math.max(0, 25 * 60 - decorrido);
        } else if (timerState.modo === 'pomodoro50') {
            exibicao = Math.max(0, 50 * 60 - decorrido);
        }

        document.getElementById('timer-display').textContent = formatarTempo(exibicao);
        document.getElementById('btn-timer-toggle').textContent = timerState.rodando ? 'Pausar' : 'Iniciar';

        const minutosReais = Math.max(1, Math.round(decorrido / 60));
        if (decorrido >= 60) {
            document.getElementById('input-minutos-sessao').value = minutosReais;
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
        timerState = { acumuladoSeg: 0, rodando: false, inicioTimestamp: null, modo: timerState.modo };
        localStorage.setItem(STORAGE_KEY, JSON.stringify(timerState));
        atualizarTelaTimer();
    }

    function mudarModoTimer() {
        timerState.modo = document.getElementById('timer-modo').value;
        localStorage.setItem(STORAGE_KEY, JSON.stringify(timerState));
        atualizarTelaTimer();
    }

    function limparTimerAoSalvar() {
        localStorage.removeItem(STORAGE_KEY);
    }

    function abrirAba(id) {
        document.querySelectorAll('.aba-conteudo').forEach(el => el.classList.add('hidden'));
        document.getElementById(id).classList.remove('hidden');

        document.querySelectorAll('.aba-btn').forEach(btn => {
            btn.classList.remove('bg-blue-600', 'text-white');
            btn.classList.add('bg-white', 'dark:bg-slate-900', 'text-slate-600', 'dark:text-slate-300');
        });
        const ativo = document.getElementById('tab-' + id);
        ativo.classList.remove('bg-white', 'dark:bg-slate-900', 'text-slate-600', 'dark:text-slate-300');
        ativo.classList.add('bg-blue-600', 'text-white');
    }

    document.getElementById('timer-modo').value = timerState.modo || 'livre';
    atualizarTelaTimer();
    setInterval(atualizarTelaTimer, 1000);
</script>
@endsection