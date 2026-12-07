@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Cabeçalho -->
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Prática direcionada e acervo próprio</p>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 mt-0.5">Banco de Questões</h1>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <button type="button" onclick="abrirModalQuestao('modal-importar-json')"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg font-semibold bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 dark:border-slate-700 transition">
                <i data-lucide="file-json" class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400"></i>
                <span>Importar JSON</span>
            </button>
            <button type="button" onclick="abrirModalQuestao('modal-nova-questao')"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg font-semibold bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white transition shadow-sm">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                <span>Nova Questão</span>
            </button>
        </div>
    </div>

    @if (session('erro_questao'))
        <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 dark:bg-rose-500/15 dark:border-rose-500/30 dark:text-rose-300 text-sm">
            {{ session('erro_questao') }}
        </div>
    @endif

    <!-- Barra de Filtros -->
    <form method="GET" action="{{ route('questoes.index') }}"
        class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-4 shadow-sm flex flex-wrap items-center gap-3 text-xs">
        <select name="conhecimento_id" onchange="this.form.submit()"
            class="rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs max-w-xs focus:border-blue-500 outline-none">
            <option value="">Todos os tópicos</option>
            @foreach ($topicos ?? [] as $topico)
                <option value="{{ $topico->id }}" @selected(request('conhecimento_id') == $topico->id)>
                    {{ $topico->pai?->titulo }} › {{ $topico->titulo }}
                </option>
            @endforeach
        </select>

        <select name="banca_id" onchange="this.form.submit()"
            class="rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs focus:border-blue-500 outline-none">
            <option value="">Todas as bancas</option>
            @foreach ($bancas ?? [] as $banca)
                <option value="{{ $banca->id }}" @selected(request('banca_id') == $banca->id)>{{ $banca->nome }}</option>
            @endforeach
        </select>

        <div class="flex flex-wrap items-center gap-1.5 ml-auto">
            <a href="{{ route('questoes.index') }}"
               class="px-3 py-1.5 rounded-lg border font-medium transition {{ !request('status') ? 'bg-slate-900 text-white border-slate-900 dark:bg-slate-700 dark:border-slate-600' : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                Todas
            </a>
            <a href="{{ route('questoes.index', array_merge(request()->query(), ['status' => 'nao_resolvidas'])) }}"
               class="px-3 py-1.5 rounded-lg border font-medium transition {{ request('status') === 'nao_resolvidas' ? 'bg-blue-600 text-white border-blue-600' : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                Não resolvidas
            </a>
            <a href="{{ route('questoes.index', array_merge(request()->query(), ['status' => 'erradas'])) }}"
               class="px-3 py-1.5 rounded-lg border font-medium transition {{ request('status') === 'erradas' ? 'bg-rose-600 text-white border-rose-600' : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                Erradas
            </a>
        </div>
    </form>

    <!-- Lista de Questões -->
    <div class="space-y-4">
        @forelse ($questoes as $questao)
            <article class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
                    <span>
                        {{ $questao->conhecimento?->pai?->titulo }} › <strong class="text-slate-700 dark:text-slate-200">{{ $questao->conhecimento?->titulo }}</strong>
                    </span>
                    <span class="font-mono">
                        {{ $questao->banca?->nome ?? 'Banca não informada' }}
                        @if($questao->orgao) · {{ $questao->orgao }} @endif
                        @if($questao->ano) ({{ $questao->ano }}) @endif
                    </span>
                </div>

                <p class="text-sm text-slate-900 dark:text-slate-100 leading-relaxed whitespace-pre-line">
                    {{ $questao->enunciado }}
                </p>

                @if ($questao->imagem_path)
                    <div class="rounded-lg border border-slate-200 dark:border-slate-800 p-2 bg-slate-50 dark:bg-slate-950 max-w-xl">
                        <img src="{{ asset('storage/' . $questao->imagem_path) }}" alt="Diagrama da questão" class="rounded max-h-72 object-contain">
                    </div>
                @endif

                <form action="{{ route('questoes.responder', $questao) }}" method="POST"
                    onsubmit="return responderQuestaoBancoAjax(event, {{ $questao->id }})" class="space-y-3">
                    @csrf
                    <div class="space-y-2">
                        @foreach ($questao->alternativas ?? [] as $letra => $texto)
                            @php $letraUpper = strtoupper(trim((string) $letra)); @endphp
                            <label data-banco-questao="{{ $questao->id }}" data-letra="{{ $letraUpper }}"
                                class="banco-alternativa-label flex items-start gap-3 p-3 rounded-lg border border-slate-200/90 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/40 cursor-pointer transition">
                                <input type="radio" name="marcada" value="{{ $letraUpper }}" required class="mt-0.5 text-blue-600 focus:ring-blue-500">
                                <span class="text-xs font-mono font-bold px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 shrink-0">
                                    {{ $letraUpper }}
                                </span>
                                <span class="text-sm text-slate-800 dark:text-slate-200">{{ $texto }}</span>
                            </label>
                        @endforeach
                    </div>

                    <div id="banco-questao-feedback-{{ $questao->id }}" class="hidden rounded-xl p-4 text-xs space-y-2"></div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                        <div class="flex items-center gap-2 text-xs">
                            <span class="text-slate-500 dark:text-slate-400">Se errar, classificar como:</span>
                            <select name="causa_raiz"
                                class="rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-2.5 py-1.5 text-xs focus:border-blue-500 outline-none">
                                @foreach ($causasErro ?? [] as $causa)
                                    <option value="{{ $causa->value }}">{{ $causa->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <button type="submit" id="btn-banco-responder-{{ $questao->id }}"
                            class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white text-xs font-semibold transition shadow-sm">
                            Responder Questão
                        </button>
                    </div>
                </form>
            </article>
        @empty
            <div class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-10 text-center space-y-3 shadow-sm">
                <p class="text-sm text-slate-500 dark:text-slate-400">Nenhuma questão encontrada para este filtro.</p>
                <div class="flex justify-center gap-2">
                    <button type="button" onclick="abrirModalQuestao('modal-importar-json')"
                        class="px-3.5 py-2 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-200">
                        Importar JSON
                    </button>
                    <button type="button" onclick="abrirModalQuestao('modal-nova-questao')"
                        class="px-3.5 py-2 rounded-lg text-xs font-semibold bg-blue-600 hover:bg-blue-700 text-white">
                        + Nova Questão
                    </button>
                </div>
            </div>
        @endforelse
    </div>

    <div>
        {{ $questoes->withQueryString()->links() }}
    </div>
</div>

<!-- Modal: Nova Questão (com Ctrl+V de imagem) -->
<div id="modal-nova-questao"
    onclick="if (event.target === this) fecharModaisQuestao()"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4 overflow-y-auto">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-2xl w-full p-6 space-y-4 shadow-xl my-8">
        <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
            <h3 class="font-bold text-base text-slate-900 dark:text-slate-100">Nova Questão</h3>
            <button type="button" onclick="fecharModaisQuestao()" aria-label="Fechar"
                class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 transition">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form action="{{ route('questoes.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <input type="hidden" name="imagem_base64" id="questao-imagem-base64">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Conhecimento</label>
                    <select name="conhecimento_id" required
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 outline-none">
                        <option value="" disabled @selected(!request('conhecimento_id'))>Selecione o tópico...</option>
                        @foreach ($topicos ?? [] as $topico)
                            <option value="{{ $topico->id }}" @selected(request('conhecimento_id') == $topico->id)>
                                {{ $topico->pai?->titulo }} › {{ $topico->titulo }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Banca</label>
                        <select name="banca_id"
                            class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-2 py-2 text-sm focus:border-blue-500 outline-none">
                            <option value="">Geral</option>
                            @foreach ($bancas ?? [] as $banca)
                                <option value="{{ $banca->id }}" @selected(($objetivo?->banca_id ?? null) === $banca->id)>{{ $banca->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Ano</label>
                        <input type="number" name="ano" placeholder="2025"
                            class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-2.5 py-2 text-sm font-mono focus:border-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Gabarito</label>
                        <select name="gabarito" required
                            class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-2.5 py-2 text-sm font-mono font-bold focus:border-blue-500 outline-none">
                            <option value="A">A</option>
                            <option value="B">B</option>
                            <option value="C">C</option>
                            <option value="D">D</option>
                            <option value="E">E</option>
                        </select>
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Enunciado</label>
                <textarea name="enunciado" rows="3" required placeholder="Cole o enunciado da questão..."
                    class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 outline-none"></textarea>
            </div>

            <!-- Área Ctrl+V de imagem -->
            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Imagem / Diagrama (opcional — cole com Ctrl+V aqui)</label>
                <div id="zona-paste-imagem" tabindex="0"
                    class="border-2 border-dashed border-slate-300 dark:border-slate-700 rounded-xl p-4 text-center text-xs text-slate-500 dark:text-slate-400 focus:border-blue-500 outline-none">
                    <p id="texto-paste">Clique aqui e pressione <strong>Ctrl+V</strong> para colar um print ou selecione um arquivo:</p>
                    <input type="file" name="imagem_arquivo" accept="image/*" class="mt-2 text-xs">
                    <img id="preview-paste" class="hidden mt-3 max-h-40 mx-auto rounded border border-slate-300 dark:border-slate-700">
                </div>
            </div>

            <div class="space-y-2">
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">Alternativas</label>
                @foreach (['A', 'B', 'C', 'D', 'E'] as $letra)
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 flex items-center justify-center font-mono text-xs font-bold shrink-0">{{ $letra }}</span>
                        <input type="text" name="alternativas[{{ $letra }}]" {{ in_array($letra, ['A', 'B']) ? 'required' : '' }}
                            placeholder="Texto da alternativa {{ $letra }}"
                            class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-1.5 text-sm focus:border-blue-500 outline-none">
                    </div>
                @endforeach
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Comentário / Conceito-Chave (opcional)</label>
                <textarea name="comentario" rows="2" placeholder="Por que o gabarito está correto..."
                    class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 outline-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                <button type="button" onclick="fecharModaisQuestao()" class="px-4 py-2 rounded-lg text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">Cancelar</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition shadow-sm">Salvar Questão</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Importar Questões em Lote (JSON) -->
<div id="modal-importar-json"
    onclick="if (event.target === this) fecharModaisQuestao()"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-xl w-full p-6 space-y-4 shadow-xl">
        <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
            <h3 class="font-bold text-base text-slate-900 dark:text-slate-100">Importar Questões em Lote (JSON)</h3>
            <button type="button" onclick="fecharModaisQuestao()" aria-label="Fechar"
                class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 transition">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form action="{{ route('questoes.importar') }}" method="POST" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Conhecimento de destino</label>
                    <select name="conhecimento_id" required
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 outline-none">
                        <option value="" disabled @selected(!request('conhecimento_id'))>Selecione o tópico...</option>
                        @foreach ($topicos ?? [] as $topico)
                            <option value="{{ $topico->id }}" @selected(request('conhecimento_id') == $topico->id)>
                                {{ $topico->pai?->titulo }} › {{ $topico->titulo }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Banca de destino</label>
                    <select name="banca_id"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 outline-none">
                        <option value="">Geral / Sem banca</option>
                        @foreach ($bancas ?? [] as $banca)
                            <option value="{{ $banca->id }}" @selected(($objetivo?->banca_id ?? null) === $banca->id)>{{ $banca->nome }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Payload JSON</label>
                <textarea name="payload_json" rows="7" required
                    placeholder='[{"enunciado": "Qual cláusula filtra grupos?", "alternativas": {"A": "WHERE", "B": "HAVING"}, "gabarito": "B", "comentario": "HAVING filtra após GROUP BY"}]'
                    class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs font-mono focus:border-blue-500 outline-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                <button type="button" onclick="fecharModaisQuestao()" class="px-4 py-2 rounded-lg text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">Cancelar</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition shadow-sm">Importar Lote</button>
            </div>
        </form>
    </div>
</div>

<script>
    function abrirModalQuestao(id) {
        fecharModaisQuestao();
        const el = document.getElementById(id);
        el.classList.remove('hidden');
        el.classList.add('flex');
    }

    function fecharModaisQuestao() {
        ['modal-nova-questao', 'modal-importar-json'].forEach(id => {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.add('hidden');
            el.classList.remove('flex');
        });
    }

    async function responderQuestaoBancoAjax(e, questaoId) {
        e.preventDefault();
        const form = e.target;
        const marcadaEl = form.querySelector('input[name="marcada"]:checked');
        if (!marcadaEl) return false;

        const causaEl = form.querySelector('select[name="causa_raiz"]');
        const btn = document.getElementById('btn-banco-responder-' + questaoId);
        btn.disabled = true;

        const resp = await fetch(form.action, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': @json(csrf_token())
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

        form.querySelectorAll('.banco-alternativa-label').forEach(label => {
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

        const fb = document.getElementById('banco-questao-feedback-' + questaoId);
        fb.className = 'rounded-xl p-4 text-xs space-y-2 border ' + (data.acertou
            ? 'bg-emerald-50 border-emerald-200 text-emerald-800 dark:bg-emerald-500/15 dark:border-emerald-500/30 dark:text-emerald-300'
            : 'bg-rose-50 border-rose-200 text-rose-800 dark:bg-rose-500/15 dark:border-rose-500/30 dark:text-rose-300');

        const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'})[m]);
        fb.innerHTML = `<p class="font-semibold">${esc(data.mensagem)}</p>` +
            (data.comentario ? `<p class="text-slate-700 dark:text-slate-200 leading-relaxed pt-1 border-t border-current/15"><strong>Comentário:</strong> ${esc(data.comentario)}</p>` : '');
        fb.classList.remove('hidden');

        btn.disabled = false;
        btn.textContent = 'Responder novamente';
        return false;
    }

    document.addEventListener('paste', function (event) {
        const modal = document.getElementById('modal-nova-questao');
        if (modal.classList.contains('hidden')) return;

        const items = (event.clipboardData || window.clipboardData).items;
        for (const item of items) {
            if (item.type.indexOf('image') === 0) {
                const blob = item.getAsFile();
                const reader = new FileReader();
                reader.onload = function (e) {
                    document.getElementById('questao-imagem-base64').value = e.target.result;
                    const preview = document.getElementById('preview-paste');
                    preview.src = e.target.result;
                    preview.classList.remove('hidden');
                    document.getElementById('texto-paste').textContent = 'Imagem colada da área de transferência!';
                };
                reader.readAsDataURL(blob);
            }
        }
    });
</script>
@endsection
