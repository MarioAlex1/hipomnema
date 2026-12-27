@extends('layouts.app')

@section('content')
@php
    $apenasPendentes = request()->boolean('apenas_pendentes', true);
    $causaAtual = request('causa', '');
    $conhecimentoAtual = request('conhecimento_id', '');
    $buscaAtual = request('busca', '');
    $temFiltroAtivo = filled($causaAtual) || filled($conhecimentoAtual) || filled($buscaAtual) || !$apenasPendentes;

    $baseQuery = array_filter([
        'apenas_pendentes' => $apenasPendentes ? 1 : 0,
        'conhecimento_id'  => $conhecimentoAtual,
        'busca'            => $buscaAtual,
    ], fn ($v) => $v !== '' && $v !== null);

    $errosPayload = $erros->getCollection()->mapWithKeys(fn ($e) => [
        $e->id => [
            'id'             => $e->id,
            'causa_raiz'     => $e->causa_raiz->value,
            'conceito_chave' => $e->conceito_chave,
            'update_url'     => route('erros.update', $e),
        ],
    ]);
@endphp

<div class="space-y-6">
    <!-- Cabeçalho -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Caderno de Erros</h1>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Analise causas raiz, revise conceitos-chave e acompanhe erros superados.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ route('erros.index', array_merge($baseQuery, array_filter(['apenas_pendentes' => 1, 'causa' => $causaAtual]))) }}"
               class="px-3 py-1.5 rounded-lg font-medium border transition {{ $apenasPendentes ? 'bg-rose-600 text-white border-rose-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50 dark:bg-slate-900 dark:text-slate-300 dark:border-slate-800' }}">
                Pendentes
            </a>
            <a href="{{ route('erros.index', array_merge($baseQuery, array_filter(['apenas_pendentes' => 0, 'causa' => $causaAtual]))) }}"
               class="px-3 py-1.5 rounded-lg font-medium border transition {{ !$apenasPendentes ? 'bg-slate-800 text-white border-slate-800 dark:bg-slate-700' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50 dark:bg-slate-900 dark:text-slate-300 dark:border-slate-800' }}">
                Todos
            </a>

            <button type="button" onclick="abrirModalErro()"
                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg font-semibold bg-blue-600 hover:bg-blue-700 text-white transition">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                <span>Registrar</span>
            </button>
        </div>
    </div>

    <!-- Barra de Busca, Filtro por Tópico e Resumo Clicável dos Erros Pendentes -->
    <div class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-4 shadow-sm space-y-3">
        <form id="form-filtro-erros" method="GET" action="{{ route('erros.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end text-xs">
            <input type="hidden" name="apenas_pendentes" value="{{ $apenasPendentes ? 1 : 0 }}">
            @if ($causaAtual)
                <input type="hidden" name="causa" value="{{ $causaAtual }}">
            @endif

            <div class="md:col-span-6 space-y-1">
                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Pesquisar</label>
                <div class="relative">
                    <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="text" name="busca" id="erros-busca-input" value="{{ $buscaAtual }}"
                        oninput="agendarBuscaErros()" autocomplete="off"
                        placeholder="Conceito-chave, enunciado ou disciplina..."
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 pl-8 pr-3 py-2 text-xs focus:border-blue-500 outline-none">
                </div>
            </div>

            <div class="md:col-span-4 space-y-1">
                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Disciplina / Tópico</label>
                <select name="conhecimento_id" onchange="this.form.submit()"
                    class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs focus:border-blue-500 outline-none">
                    <option value="">Todas as disciplinas / tópicos</option>
                    @foreach ($topicos as $topico)
                        <option value="{{ $topico->id }}" @selected((string) $conhecimentoAtual === (string) $topico->id)>
                            {{ $topico->pai?->titulo }} › {{ $topico->titulo }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 px-3 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-semibold transition">
                    Filtrar
                </button>
                @if ($temFiltroAtivo)
                    <a href="{{ route('erros.index') }}" class="text-rose-600 dark:text-rose-400 hover:underline font-medium shrink-0">
                        Limpar
                    </a>
                @endif
            </div>
        </form>

        <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
            <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 mr-1">Resumo dos erros pendentes:</span>
            @foreach ($causasErro as $causa)
                @php
                    $ativa = $causaAtual === $causa->value;
                    $urlCausa = route('erros.index', array_filter(array_merge($baseQuery, ['causa' => $ativa ? null : $causa->value]), fn ($v) => $v !== null && $v !== ''));
                @endphp
                <a href="{{ $urlCausa }}"
                    class="px-2.5 py-1 rounded-full text-[11px] font-semibold transition {{ $causa->badgeClasses() }} {{ $ativa ? 'ring-2 ring-offset-1 ring-slate-900 dark:ring-white dark:ring-offset-slate-900' : 'opacity-85 hover:opacity-100' }}">
                    {{ $causa->label() }}: <span data-contador-causa="{{ $causa->value }}">{{ $contadores[$causa->value] ?? 0 }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <!-- Lista de Erros -->
    <div id="erros-resultados-container" class="space-y-3">
        <script type="application/json" id="erros-payload-json">@json($errosPayload)</script>
        @forelse ($erros as $erro)
            @php
                $falhasTopico = (int) ($falhasPorTopico[$erro->conhecimento_id] ?? 0);
            @endphp
            <article data-causa="{{ $erro->causa_raiz->value }}" data-conhecimento-id="{{ $erro->conhecimento_id }}" class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                        <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full {{ $erro->causa_raiz->badgeClasses() }}">
                            {{ $erro->causa_raiz->label() }}
                        </span>
                        <span class="text-xs text-slate-500 dark:text-slate-400 truncate">
                            {{ $erro->conhecimento?->pai?->titulo }} › <strong class="text-slate-700 dark:text-slate-200">{{ $erro->conhecimento?->titulo }}</strong>
                        </span>
                        @if ($falhasTopico > 1)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-semibold bg-rose-50 text-rose-700 border border-rose-200/80 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30">
                                <span data-falhas-topico>{{ $falhasTopico }} falhas no tópico</span>
                            </span>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-3 text-[11px] font-mono text-slate-500 dark:text-slate-400 shrink-0">
                        <span>Registrado em {{ $erro->created_at?->format('d/m') ?? '—' }}</span>
                        @if (($erro->vezes_erradas ?? 1) > 1)
                            <span>Errada {{ $erro->vezes_erradas }}x</span>
                        @endif
                        @if ($erro->conhecimento)
                            <span>
                                Próx. revisão: {{ $erro->conhecimento->proxima_revisao?->format('d/m') ?? '—' }} (D{{ $erro->conhecimento->intervalo_dias }})
                            </span>
                        @endif
                        @if ($erro->alternativa_marcada || $erro->gabarito)
                            <span>
                                @if ($erro->alternativa_marcada) Marcada <strong class="text-rose-600 dark:text-rose-400">{{ $erro->alternativa_marcada }}</strong> @endif
                                @if ($erro->alternativa_marcada && $erro->gabarito) → @endif
                                @if ($erro->gabarito) Gab. <strong class="text-emerald-600 dark:text-emerald-400">{{ $erro->gabarito }}</strong> @endif
                            </span>
                        @endif
                    </div>
                </div>

                @if ($erro->enunciado_resumido)
                    <div class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        <span class="font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider text-[10px] mr-1">Enunciado:</span>
                        <span>{{ $erro->enunciado_resumido }}</span>
                    </div>
                @endif

                <div class="bg-slate-50 dark:bg-slate-950/60 border border-slate-200/70 dark:border-slate-800 rounded-lg p-3 space-y-1">
                    <span class="block text-[10px] font-semibold uppercase tracking-wider text-blue-600 dark:text-blue-400">Conceito-chave:</span>
                    <p class="text-sm font-medium text-slate-800 dark:text-slate-100 leading-relaxed">{{ $erro->conceito_chave }}</p>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <div class="flex flex-wrap items-center gap-4">
                        <a href="{{ route('estudar.show', ['conhecimento' => $erro->conhecimento_id, 'minutos' => 45, 'modo' => 'revisao']) }}"
                            class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                            <i data-lucide="play" class="w-3 h-3"></i>
                            <span>Revisar na Sala</span>
                        </a>
                        <a href="{{ route('pratica.index', ['disciplina_id' => $erro->conhecimento_id, 'semelhantes' => 1, 'dificuldade_minima' => $erro->questao?->dificuldade?->value]) }}"
                            class="inline-flex items-center gap-1.5 text-xs font-semibold text-violet-600 dark:text-violet-400 hover:underline">
                            <i data-lucide="shuffle" class="w-3 h-3"></i> Praticar semelhantes
                        </a>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" onclick="abrirEditarNotaErro({{ $erro->id }})"
                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-medium border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                            <i data-lucide="pencil" class="w-3 h-3"></i>
                            <span>Editar nota</span>
                        </button>

                        @if (! $erro->superado)
                            <form action="{{ route('erros.superar', $erro) }}" method="POST" onsubmit="return superarErroAjax(event, this)">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white transition">
                                    Marcar como Superado
                                </button>
                            </form>
                        @else
                            <span class="text-xs font-medium text-emerald-600 dark:text-emerald-400 px-2">Superado</span>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-8 text-center shadow-sm">
                <p class="text-sm text-slate-500 dark:text-slate-400">Nenhum erro encontrado neste filtro.</p>
            </div>
        @endforelse

        <div>
            {{ $erros->withQueryString()->links() }}
        </div>
    </div>
</div>

<!-- Modal: Editar Nota do Erro -->
<div id="modal-editar-nota-erro"
    onclick="if (event.target === this) fecharModalEditarNotaErro()"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-lg w-full p-6 space-y-4 shadow-xl">
        <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
            <h3 class="font-bold text-base text-slate-900 dark:text-slate-100">Editar Nota do Erro</h3>
            <button type="button" onclick="fecharModalEditarNotaErro()" aria-label="Fechar"
                class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 transition">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form id="form-editar-nota-erro" method="POST" class="space-y-4">
            @csrf
            @method('PATCH')

            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Causa Raiz</label>
                <select name="causa_raiz" id="editar-erro-causa" required
                    class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 outline-none">
                    @foreach ($causasErro as $causa)
                        <option value="{{ $causa->value }}">{{ $causa->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Conceito-Chave de Fixação</label>
                <textarea name="conceito_chave" id="editar-erro-conceito" rows="3" required
                    class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 outline-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                <button type="button" onclick="fecharModalEditarNotaErro()"
                    class="px-4 py-2 rounded-lg text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                    Cancelar
                </button>
                <button type="submit"
                    class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition shadow-sm">
                    Salvar alterações
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    let errosBuscaTimer = null;
    const errosApenasPendentes = @json($apenasPendentes);

    async function superarErroAjax(event, form) {
        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        if (!button || button.disabled) return false;

        button.disabled = true;
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(form),
            });
            if (!response.ok || !(await response.json()).sucesso) throw new Error('Falha ao atualizar erro');

            const article = form.closest('article');
            if (errosApenasPendentes && article) {
                const container = document.getElementById('erros-resultados-container');
                const causa = article.dataset.causa;
                const contador = Array.from(document.querySelectorAll('[data-contador-causa]'))
                    .find(element => element.dataset.contadorCausa === causa);
                if (contador) contador.textContent = Math.max(0, Number(contador.textContent) - 1);

                const topicoId = article.dataset.conhecimentoId;
                article.remove();
                const restantesDoTopico = Array.from(container.querySelectorAll('article'))
                    .filter(element => element.dataset.conhecimentoId === topicoId);
                restantesDoTopico.forEach(element => {
                    const badge = element.querySelector('[data-falhas-topico]');
                    if (!badge) return;
                    if (restantesDoTopico.length < 2) badge.remove();
                    else badge.textContent = `${restantesDoTopico.length} falhas no tópico`;
                });

                if (!container.querySelector('article')) {
                    container.innerHTML = '<div class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-8 text-center shadow-sm"><p class="text-sm text-slate-500 dark:text-slate-400">Nenhum erro encontrado neste filtro.</p></div>';
                }
            } else {
                form.outerHTML = '<span class="text-xs font-medium text-emerald-600 dark:text-emerald-400 px-2">Superado</span>';
            }
        } catch (error) {
            button.disabled = false;
            button.textContent = 'Tente novamente';
        }

        return false;
    }

    function obterErrosEditarMap() {
        const el = document.getElementById('erros-payload-json');
        if (!el) return {};
        try {
            return JSON.parse(el.textContent || '{}');
        } catch (e) {
            return {};
        }
    }

    function agendarBuscaErros() {
        clearTimeout(errosBuscaTimer);
        errosBuscaTimer = setTimeout(async () => {
            const form = document.getElementById('form-filtro-erros');
            if (!form) return;
            const params = new URLSearchParams(new FormData(form));
            const url = `${form.action}?${params.toString()}`;
            try {
                const resp = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (!resp.ok) return;
                const html = await resp.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const novo = doc.getElementById('erros-resultados-container');
                const atual = document.getElementById('erros-resultados-container');
                if (novo && atual) {
                    atual.innerHTML = novo.innerHTML;
                    window.history.replaceState({}, '', url);
                    if (window.lucide) lucide.createIcons();
                }
            } catch (e) {}
        }, 220);
    }

    function abrirEditarNotaErro(erroId) {
        const erro = obterErrosEditarMap()[erroId];
        if (!erro) return;
        document.getElementById('form-editar-nota-erro').action = erro.update_url;
        document.getElementById('editar-erro-causa').value = erro.causa_raiz || 'LACUNA_TEORICA';
        document.getElementById('editar-erro-conceito').value = erro.conceito_chave || '';

        const modal = document.getElementById('modal-editar-nota-erro');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function fecharModalEditarNotaErro() {
        const modal = document.getElementById('modal-editar-nota-erro');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') fecharModalEditarNotaErro();
    });
</script>
@endsection
