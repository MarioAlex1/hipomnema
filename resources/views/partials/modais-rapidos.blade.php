<!-- Modal: Registrar Sessão de Prática -->
<div id="modal-pratica" role="dialog" aria-modal="true" aria-label="Registrar sessão de prática" tabindex="-1"
    onclick="if (event.target === this) fecharModais()"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-lg w-full p-6 space-y-4 shadow-xl">
        <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
            <h3 class="font-bold text-base text-slate-900 dark:text-slate-100">Registrar Sessão de Prática</h3>
            <button type="button" onclick="fecharModais()" aria-label="Fechar"
                class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 transition">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form action="{{ route('praticas.store') }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="ciclo_bloco_id" id="pratica-bloco-id">

            <div class="space-y-1.5">
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">Conhecimento</label>
                <div class="relative">
                    <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="text" id="pratica-filtro-topico" oninput="filtrarSelectRapido('pratica-filtro-topico', 'pratica-conhecimento-id')"
                        placeholder="Filtrar tópico ou disciplina..."
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 pl-8 pr-3 py-1.5 text-xs focus:border-blue-500 outline-none">
                </div>
                <select name="conhecimento_id" id="pratica-conhecimento-id" required
                    class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none">
                    <option value="" disabled selected>Selecione o tópico...</option>
                    @foreach ($topicos ?? [] as $topico)
                        <option value="{{ $topico->id }}">{{ $topico->pai?->titulo }} › {{ $topico->titulo }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Tipo</label>
                    <select name="tipo" id="pratica-tipo" onchange="alternarCamposQuestoes()"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none">
                        <option value="QUESTOES">Questões</option>
                        <option value="REVISAO_ATIVA">Revisão Ativa</option>
                        <option value="TEORIA">Teoria (D0 → D1)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Tempo líquido (min)</label>
                    <input type="number" name="minutos_liquidos" value="30" min="1" required
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm font-mono focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none">
                </div>
            </div>

            <div id="campos-questoes" class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Banca</label>
                    <select name="banca_id"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none">
                        <option value="">Geral</option>
                        @foreach ($bancas ?? [] as $banca)
                            <option value="{{ $banca->id }}" @selected(($objetivo?->banca_id ?? null) === $banca->id)>{{ $banca->nome }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Total questões</label>
                    <input type="number" name="total_questoes" id="pratica-total" value="10" min="0" required
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm font-mono focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Acertos</label>
                    <input type="number" name="acertos" id="pratica-acertos" value="8" min="0" required
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm font-mono focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none">
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                <button type="button" onclick="fecharModais()" class="px-4 py-2 rounded-lg text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">Cancelar</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white text-xs font-semibold transition shadow-sm">Salvar prática</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Registrar Erro -->
<div id="modal-erro" role="dialog" aria-modal="true" aria-label="Erro ao registrar resposta" tabindex="-1"
    onclick="if (event.target === this) fecharModais()"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-lg w-full p-6 space-y-4 shadow-xl">
        <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
            <h3 class="font-bold text-base text-slate-900 dark:text-slate-100">Registrar Erro (Agenda Revisão D1)</h3>
            <button type="button" onclick="fecharModais()" aria-label="Fechar"
                class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 transition">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form action="{{ route('erros.store') }}" method="POST" class="space-y-4">
            @csrf
            <div class="space-y-1.5">
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">Conhecimento</label>
                <div class="relative">
                    <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="text" id="erro-filtro-topico" oninput="filtrarSelectRapido('erro-filtro-topico', 'erro-conhecimento-id')"
                        placeholder="Filtrar tópico ou disciplina..."
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 pl-8 pr-3 py-1.5 text-xs focus:border-blue-500 outline-none">
                </div>
                <select name="conhecimento_id" id="erro-conhecimento-id" required
                    class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none">
                    <option value="" disabled selected>Selecione o tópico...</option>
                    @foreach ($topicos ?? [] as $topico)
                        <option value="{{ $topico->id }}">{{ $topico->pai?->titulo }} › {{ $topico->titulo }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Causa Raiz</label>
                    <select name="causa_raiz" required
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none">
                        @foreach ($causasErro ?? [] as $causa)
                            <option value="{{ $causa->value }}">{{ $causa->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Marcada</label>
                    <input type="text" name="alternativa_marcada" placeholder="Ex: B" maxlength="5"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm font-mono uppercase focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Gabarito</label>
                    <input type="text" name="gabarito" placeholder="Ex: D" maxlength="5"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm font-mono uppercase focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Enunciado resumido (opcional)</label>
                <textarea name="enunciado_resumido" rows="2" placeholder="Resumo do que a questão pediu..."
                    class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"></textarea>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Conceito-Chave de Fixação</label>
                <textarea name="conceito_chave" rows="2" required placeholder="Regra ou macete que evita errar de novo..."
                    class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                <button type="button" onclick="fecharModais()" class="px-4 py-2 rounded-lg text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">Cancelar</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-500 text-white text-xs font-semibold transition shadow-sm">Salvar erro</button>
            </div>
        </form>
    </div>
</div>

<script>
    const RAPIDOS_OPCOES_CACHE = {};

    function filtrarSelectRapido(inputId, selectId) {
        const select = document.getElementById(selectId);
        if (!select) return;
        if (!RAPIDOS_OPCOES_CACHE[selectId]) {
            RAPIDOS_OPCOES_CACHE[selectId] = [...select.options].map(opt => ({
                value: opt.value,
                text: opt.textContent,
                disabled: opt.disabled,
            }));
        }
        const normalizar = s => String(s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
        const termo = normalizar(document.getElementById(inputId)?.value).trim();
        const valorAtual = select.value;
        const todas = RAPIDOS_OPCOES_CACHE[selectId];
        const filtradas = todas.filter(opt => opt.disabled || !termo || normalizar(opt.text).includes(termo));

        select.innerHTML = '';
        for (const opt of filtradas) {
            const optionEl = document.createElement('option');
            optionEl.value = opt.value;
            optionEl.textContent = opt.text;
            optionEl.disabled = opt.disabled;
            if (valorAtual && opt.value === valorAtual) optionEl.selected = true;
            else if (!valorAtual && opt.disabled) optionEl.selected = true;
            select.appendChild(optionEl);
        }
    }

    function abrirModalPratica(conhecimentoId = null, tipo = 'QUESTOES', blocoId = null) {
        fecharModais();
        const filtro = document.getElementById('pratica-filtro-topico');
        if (filtro) {
            filtro.value = '';
            filtrarSelectRapido('pratica-filtro-topico', 'pratica-conhecimento-id');
        }
        if (conhecimentoId) document.getElementById('pratica-conhecimento-id').value = conhecimentoId;
        if (tipo) document.getElementById('pratica-tipo').value = tipo;
        document.getElementById('pratica-bloco-id').value = blocoId ?? '';
        alternarCamposQuestoes();

        const modal = document.getElementById('modal-pratica');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function abrirModalErro(conhecimentoId = null) {
        fecharModais();
        const filtro = document.getElementById('erro-filtro-topico');
        if (filtro) {
            filtro.value = '';
            filtrarSelectRapido('erro-filtro-topico', 'erro-conhecimento-id');
        }
        if (conhecimentoId) document.getElementById('erro-conhecimento-id').value = conhecimentoId;

        const modal = document.getElementById('modal-erro');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function fecharModais() {
        ['modal-pratica', 'modal-erro'].forEach(id => {
            const el = document.getElementById(id);
            el.classList.add('hidden');
            el.classList.remove('flex');
        });
    }

    function alternarCamposQuestoes() {
        const tipo = document.getElementById('pratica-tipo').value;
        const bloco = document.getElementById('campos-questoes');
        if (tipo === 'TEORIA') {
            bloco.classList.add('hidden');
            document.getElementById('pratica-total').value = 0;
            document.getElementById('pratica-acertos').value = 0;
        } else {
            bloco.classList.remove('hidden');
            if (document.getElementById('pratica-total').value === '0') {
                document.getElementById('pratica-total').value = 10;
                document.getElementById('pratica-acertos').value = 8;
            }
        }
    }
</script>
