@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <!-- Cabeçalho -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    Praticar Questões
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Resolva questões em uma sessão de treino. Filtre por banca, ano, assunto e dificuldade; use o modo intercalado para misturar assuntos.
                </p>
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

        <!-- Filtros da Arena -->
        <form action="{{ route('pratica.index') }}" method="GET"
            class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-4 shadow-sm space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Banca</label>
                    <select name="banca_id"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 px-3 py-2 text-xs focus:border-blue-500 outline-none">
                        <option value="">Todas as bancas</option>
                        @foreach ($bancas as $banca)
                            <option value="{{ $banca->id }}" @selected($filtros['banca_id'] === $banca->id)>{{ $banca->nome }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Ano</label>
                    <select name="ano"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 px-3 py-2 text-xs focus:border-blue-500 outline-none">
                        <option value="">Todos os anos</option>
                        @foreach ($anos as $ano)
                            <option value="{{ $ano }}" @selected($filtros['ano'] === (int) $ano)>{{ $ano }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Disciplina / Nó Pai</label>
                    <select name="disciplina_id"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 px-3 py-2 text-xs focus:border-blue-500 outline-none">
                        <option value="">Toda a árvore</option>
                        @foreach ($disciplinasOpcoes as $opt)
                            <option value="{{ $opt['id'] }}" @selected($filtros['disciplina_id'] === $opt['id'])>
                                {{ str_repeat('— ', $opt['nivel'] - 1) }}{{ $opt['titulo'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Status</label>
                    <select name="status"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 px-3 py-2 text-xs focus:border-blue-500 outline-none">
                        <option value="todas" @selected($filtros['status'] === 'todas')>Todas</option>
                        <option value="ineditas" @selected($filtros['status'] === 'ineditas')>Inéditas</option>
                        <option value="erradas" @selected($filtros['status'] === 'erradas')>Erradas</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Dificuldade mínima</label>
                    <select name="dificuldade_minima"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 px-3 py-2 text-xs focus:border-blue-500 outline-none">
                        <option value="">Todas</option>
                        @foreach (\App\Enums\DificuldadeQuestao::cases() as $dificuldade)
                            <option value="{{ $dificuldade->value }}" @selected($filtros['dificuldade_minima'] === $dificuldade->value)>{{ $dificuldade->label() }} ou mais</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-col justify-end gap-2">
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-200 cursor-pointer select-none py-1">
                        <input type="checkbox" name="semelhantes" value="1" @checked($filtros['semelhantes'])
                            class="rounded border-slate-300 dark:border-slate-700 text-blue-600 focus:ring-blue-500">
                        <span>Priorizar semelhantes</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-200 cursor-pointer select-none py-1">
                        <input type="checkbox" name="intercalado" value="1" @checked($filtros['intercalado'])
                            class="rounded border-slate-300 dark:border-slate-700 text-blue-600 focus:ring-blue-500">
                        <span>Modo Intercalado</span>
                    </label>
                    <button type="submit"
                        class="w-full py-2 px-4 rounded-lg bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white text-xs font-semibold transition shadow-sm">
                        Filtrar Simulado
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
                            <img src="{{ asset('storage/' . $questao->imagem_path) }}" alt="Imagem da questão"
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
                                    class="arena-alt-label flex items-start gap-3 p-3 rounded-lg border border-slate-200/90 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/40 cursor-pointer transition text-sm">
                                    <input type="radio" name="marcada" value="{{ $letraUpper }}" required
                                        class="mt-0.5 text-blue-600 focus:ring-blue-500">
                                    <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 shrink-0">
                                        {{ $alternativa['visual'] }}
                                    </span>
                                    <span class="text-slate-800 dark:text-slate-200 leading-snug">{{ $alternativa['texto'] }}</span>
                                </label>
                            @endforeach
                        </div>

                        <div id="arena-feedback-{{ $questao->id }}" class="hidden rounded-xl p-4 text-xs space-y-2"></div>
                        <button type="button" data-arena-next="{{ $questao->id }}" onclick="avancarArena({{ $indiceQ }})"
                            class="hidden w-full sm:w-auto sm:ml-auto px-5 py-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold">
                            {{ $loop->last ? 'Concluir sessão' : 'Próxima questão' }} →
                        </button>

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
                                <span class="text-slate-500 dark:text-slate-400">Se errar:</span>
                                <select name="causa_raiz"
                                    class="rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 px-2.5 py-1.5 text-xs focus:border-blue-500 outline-none">
                                    @foreach ($causasErro as $causa)
                                        <option value="{{ $causa->value }}">{{ $causa->label() }}</option>
                                    @endforeach
                                </select>

                                <button type="submit" id="btn-arena-responder-{{ $questao->id }}"
                                    class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white text-xs font-semibold transition shadow-sm">
                                    Responder
                                </button>
                            </div>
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
        let arenaRespondidas = 0;
        let arenaAcertos = 0;

        async function responderArenaAjax(e, questaoId) {
            e.preventDefault();
            const form = e.target;
            const marcadaEl = form.querySelector('input[name="marcada"]:checked');
            if (!marcadaEl) return false;

            const confiancaEl = form.querySelector('input[name="confianca"]:checked');
            const causaEl = form.querySelector('select[name="causa_raiz"]');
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

            let html = `<p class="font-semibold">${escapeHtmlArena(data.mensagem)}</p>`;
            if (data.comentario) {
                html += `<p class="text-slate-700 dark:text-slate-200 leading-relaxed pt-1 border-t border-current/15"><strong>Comentário:</strong> ${escapeHtmlArena(data.comentario)}</p>`;
            }
            fb.innerHTML = html;
            fb.classList.remove('hidden');

            document.getElementById('arena-stats-' + questaoId).textContent = `Resolvida ${data.vezes_resolvidas}x (${data.vezes_acertadas} acertos)`;
            document.getElementById('arena-placar').textContent = `${arenaRespondidas} respondidas · ${arenaAcertos} acertos`;

            btn.disabled = false;
            btn.classList.add('hidden');
            const nextBtn = form.querySelector('[data-arena-next]');
            if (nextBtn) nextBtn.classList.remove('hidden');
            form.querySelectorAll('input, select').forEach(campo => campo.disabled = true);
            return false;
        }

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
                return;
            }

            document.getElementById('arena-progresso').textContent = 'Sessão concluída';
            document.getElementById('arena-progresso-barra').style.width = '100%';
            atual.innerHTML = `<div class="py-10 text-center space-y-3"><h2 class="text-xl font-bold">Sessão concluída</h2><p class="text-sm text-slate-500">${arenaRespondidas} respondidas · ${arenaAcertos} acertos</p><a href="${location.pathname + location.search}" class="inline-flex px-4 py-2 rounded-lg bg-blue-600 text-white text-sm font-semibold">Recomeçar sessão</a></div>`;
        }

        function escapeHtmlArena(str) {
            return String(str ?? '').replace(/[&<>"']/g, m => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
            })[m]);
        }
    </script>
@endsection
