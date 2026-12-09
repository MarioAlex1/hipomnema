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
            <!-- Status da Fila -->
            <div class="space-y-2">
                <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                    <span>
                        {{ $cartaAtual->conhecimento?->pai?->titulo }} › <strong
                            class="text-slate-700 dark:text-slate-200">{{ $cartaAtual->conhecimento?->titulo }}</strong>
                    </span>
                    <span class="font-mono">{{ $pendentes->count() }}
                        {{ $pendentes->count() === 1 ? 'carta restante' : 'cartas restantes' }}</span>
                </div>
                <div class="w-full h-1.5 bg-slate-200 dark:bg-slate-800 rounded-full overflow-hidden">
                    <div style="width: {{ max(8, (int) round(100 / max(1, $pendentes->count()))) }}%"
                        class="h-full bg-blue-600 rounded-full"></div>
                </div>
            </div>

            <!-- Carta Principal -->
            <div
                class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-2xl p-8 sm:p-10 shadow-sm text-center space-y-6">
                @if ($cartaAtual->conhecimento)
                    <span
                        class="inline-block text-xs font-medium px-3 py-1 rounded-full {{ $cartaAtual->conhecimento->estado_dominio->badgeClasses() }}">
                        {{ $cartaAtual->conhecimento->estado_dominio->label() }}
                        (D{{ $cartaAtual->conhecimento->intervalo_dias }})
                    </span>
                @endif

                <div class="space-y-3 py-4">
                    <span
                        class="text-[11px] font-mono uppercase tracking-widest text-slate-400 dark:text-slate-500 block">Pergunta</span>
                    <p
                        class="text-xl sm:text-2xl font-semibold text-slate-900 dark:text-slate-100 leading-relaxed whitespace-pre-line">
                        {{ $cartaAtual->pergunta }}
                    </p>
                </div>

                <!-- Botão Mostrar Resposta -->
                <div id="area-mostrar-resposta">
                    <div class="flex flex-wrap items-center justify-center gap-3">
                        <form action="{{ route('flashcards.voltar', $cartaAtual) }}" method="POST">
                            @csrf
                            @if ($conhecimentoId)
                                <input type="hidden" name="conhecimento_id" value="{{ $conhecimentoId }}">
                            @endif
                            <button type="submit" @disabled(!$podeVoltar)
                                class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-white hover:bg-slate-50 text-slate-600 border border-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-300 dark:border-slate-700 text-sm font-semibold transition disabled:opacity-40 disabled:cursor-not-allowed">
                                <span aria-hidden="true">←</span>
                                <span>Voltar</span>
                            </button>
                        </form>

                        <button type="button" id="btn-mostrar-resposta" onclick="revelarResposta()"
                            class="inline-flex items-center gap-2.5 px-6 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition shadow-sm">
                            <span>Mostrar Resposta</span>
                            <kbd class="text-[11px] font-mono px-1.5 py-0.5 rounded bg-blue-500/80 text-blue-50">Espaço</kbd>
                        </button>

                        <form action="{{ route('flashcards.pular', $cartaAtual) }}" method="POST">
                            @csrf
                            @if ($conhecimentoId)
                                <input type="hidden" name="conhecimento_id" value="{{ $conhecimentoId }}">
                            @endif
                            <button type="submit"
                                class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-white hover:bg-slate-50 text-slate-600 border border-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-300 dark:border-slate-700 text-sm font-semibold transition">
                                <span>Próximo</span>
                                <span aria-hidden="true">→</span>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Verso da Carta (Oculto inicialmente) -->
                <div id="area-resposta" class="hidden pt-6 border-t border-slate-200 dark:border-slate-800 space-y-6">
                    <div class="space-y-2">
                        <span
                            class="text-[11px] font-mono uppercase tracking-widest text-emerald-600 dark:text-emerald-400 block">Resposta</span>
                        <p
                            class="text-base sm:text-lg text-slate-800 dark:text-slate-200 leading-relaxed whitespace-pre-line">
                            {{ $cartaAtual->resposta }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                        <form action="{{ route('flashcards.responder', $cartaAtual) }}" method="POST">
                            @csrf
                            <input type="hidden" name="acertou" value="0">
                            <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 dark:bg-rose-500/15 dark:hover:bg-rose-500/25 dark:text-rose-300 dark:border-rose-500/30 text-sm font-semibold transition">
                                Errei (Volta D1)
                            </button>
                        </form>

                        <form action="{{ route('flashcards.responder', $cartaAtual) }}" method="POST">
                            @csrf
                            <input type="hidden" name="acertou" value="1">
                            <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition shadow-sm">
                                Acertei (Avança)
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @else
            <!-- Fila Zerada -->
            <div
                class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-2xl p-10 text-center shadow-sm space-y-2.5">
                <div
                    class="w-11 h-11 rounded-full bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400 flex items-center justify-center mx-auto">
                    <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                </div>
                <h2 class="text-base font-bold text-slate-900 dark:text-slate-100">Fila de flashcards em dia!</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ $totalCards }} {{ $totalCards === 1 ? 'carta cadastrada' : 'cartas cadastradas' }} · nenhuma pendente agora.
                </p>
            </div>
        @endif
    </div>

    <script>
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

        document.addEventListener('keydown', function(e) {
            if (e.code === 'Space' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) {
                const btnArea = document.getElementById('area-mostrar-resposta');
                if (btnArea && !btnArea.classList.contains('hidden')) {
                    e.preventDefault();
                    revelarResposta();
                }
            }
        });
    </script>
@endsection
