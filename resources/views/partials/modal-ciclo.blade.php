@php
    $disciplinasCiclo = \App\Models\Conhecimento::whereNull('parent_id')->orderBy('titulo')->get();
    $topicosCiclo = \App\Models\Conhecimento::with('pai')->whereNotNull('parent_id')->orderBy('titulo')->get();

    $blocosIniciaisJson = $cicloBlocos->sortBy('ordem')->values()->map(fn ($b) => [
        'id'                 => $b->id,
        'ordem'              => $b->ordem,
        'conhecimento_id'    => $b->conhecimento_id,
        'titulo'             => $b->conhecimento?->titulo,
        'area'               => $b->conhecimento?->pai?->titulo,
        'minutos_meta'       => $b->minutos_meta,
        'minutos_feitos'     => $b->minutos_feitos,
        'concluido_na_volta' => $b->concluido_na_volta,
    ]);

    $opcoesConhecimentoJson = collect()
        ->merge($disciplinasCiclo->map(fn ($d) => [
            'id'    => $d->id,
            'grupo' => 'Disciplinas',
            'label' => $d->titulo,
        ]))
        ->merge($topicosCiclo->map(fn ($t) => [
            'id'    => $t->id,
            'grupo' => $t->pai?->titulo ?? 'Tópicos',
            'label' => $t->titulo,
        ]))
        ->values();
@endphp

<div id="modal-ciclo" role="dialog" aria-modal="true" aria-label="Configurar ciclo de estudos" tabindex="-1"
    onclick="if (event.target === this) fecharModalCiclo()"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4 overflow-y-auto">
    <div
        class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-2xl w-full p-6 space-y-5 shadow-xl my-8">

        <!-- Cabeçalho -->
        <div class="flex items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2.5">
                    <h3 class="font-bold text-base text-slate-900 dark:text-slate-100">Configurar Ciclo</h3>
                    <span id="ciclo-save-status" class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400 opacity-0 transition-opacity">
                        Salvo
                    </span>
                </div>
                <p id="ciclo-resumo-volta" class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"></p>
            </div>

            <button type="button" onclick="fecharModalCiclo()" aria-label="Fechar"
                class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 transition">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <!-- Lista de Blocos -->
        <div id="ciclo-lista-blocos" class="space-y-2 max-h-[48vh] overflow-y-auto pr-1"></div>

        <!-- Adicionar Bloco -->
        <form onsubmit="return adicionarBlocoCicloAjax(event)"
            class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="relative flex-1 min-w-[180px]">
                    <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="text" id="ciclo-filtro-topico" oninput="filtrarOpcoesAdicionarCiclo()"
                        placeholder="Filtrar disciplina ou tópico para adicionar..."
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 pl-8 pr-3 py-1.5 text-xs focus:border-blue-500 outline-none">
                </div>
                <div class="flex items-center gap-1 text-[11px] font-mono">
                    @foreach ([30, 45, 60, 75, 90] as $preset)
                        <button type="button" onclick="definirMetaPresetCiclo({{ $preset }})"
                            class="px-2 py-1 rounded-md border border-slate-200 dark:border-slate-700 bg-slate-50 hover:bg-blue-50 hover:border-blue-300 hover:text-blue-600 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-blue-500/15 dark:hover:text-blue-400 transition">
                            {{ $preset }}m
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                <select id="ciclo-novo-conhecimento" required
                    class="flex-1 min-w-[200px] rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs focus:border-blue-500 outline-none">
                    <option value="" disabled selected>Selecionar disciplina ou tópico...</option>
                </select>

                <div class="flex items-center gap-1.5 shrink-0">
                    <input type="number" id="ciclo-nova-meta" value="60" min="10" max="600" step="5" required
                        aria-label="Meta em minutos"
                        class="w-16 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-2 py-2 text-xs font-mono text-center focus:border-blue-500 outline-none">
                    <span class="text-xs text-slate-400">min</span>
                </div>

                <button type="submit"
                    class="px-3.5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white text-xs font-semibold transition shrink-0">
                    + Adicionar
                </button>
            </div>
        </form>

        <!-- Rodapé -->
        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-4">
                <div class="inline-flex items-center gap-1.5">
                    <label for="ciclo-limite-sincronizar" class="text-xs text-slate-500 dark:text-slate-400">Montar com</label>
                    <select id="ciclo-limite-sincronizar" class="rounded-md border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs px-1.5 py-1 outline-none">
                        @foreach ([1, 2, 3, 4] as $quantidade)
                            <option value="{{ $quantidade }}">{{ $quantidade }} {{ $quantidade === 1 ? 'bloco' : 'blocos' }}</option>
                        @endforeach
                    </select>
                    <button type="button" onclick="confirmarSincronizarCicloAjax()"
                        title="Substitui os blocos atuais pela quantidade escolhida de conteúdos novos e revisões vencidas"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 transition">
                        <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                        <span id="texto-sincronizar-ciclo">Sincronizar</span>
                    </button>
                </div>

                <button type="button" onclick="confirmarReiniciarVoltaCiclo()"
                    class="text-xs font-medium text-amber-600 hover:text-amber-700 dark:text-amber-400 dark:hover:text-amber-300 transition">
                    <span id="texto-reiniciar-volta">Reiniciar volta atual</span>
                </button>
            </div>

            <button type="button" onclick="fecharModalCiclo()"
                class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 dark:bg-blue-600 dark:hover:bg-blue-500 text-white text-xs font-semibold transition">
                Concluir
            </button>
        </div>
    </div>
</div>

<script>
    const CICLO_CSRF = @json(csrf_token());
    const CICLO_URLS = {
        store: @json(route('ciclo.store')),
        reordenar: @json(route('ciclo.reordenar')),
        reiniciar: @json(route('ciclo.reiniciar')),
        sincronizar: @json(route('ciclo.sincronizar')),
        pular: @json(url('/ciclo')),
        baseBloco: @json(url('/ciclo')),
    };

    let cicloBlocosState = @json($blocosIniciaisJson);
    const cicloOpcoesConhecimento = @json($opcoesConhecimentoJson);
    let cicloModificado = false;
    let cicloDragId = null;
    let cicloEditandoId = null;
    let cicloMetaTimers = {};
    let cicloStatusTimer = null;
    let reiniciarConfirmando = false;
    let reiniciarTimeout = null;
    let sincronizarConfirmando = false;
    let sincronizarTimeout = null;

    function abrirModalCiclo() {
        const modal = document.getElementById('modal-ciclo');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        filtrarOpcoesAdicionarCiclo();
        renderizarBlocosCiclo();
    }

    function fecharModalCiclo() {
        const modal = document.getElementById('modal-ciclo');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');

        if (cicloModificado) {
            window.location.reload();
        }
    }

    function mostrarStatusCiclo(texto, erro = false) {
        const el = document.getElementById('ciclo-save-status');
        if (!el) return;
        el.textContent = texto;
        el.className = 'text-[11px] font-medium transition-opacity opacity-100 ' +
            (erro ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400');
        clearTimeout(cicloStatusTimer);
        if (!texto.endsWith('...')) {
            cicloStatusTimer = setTimeout(() => el.classList.add('opacity-0'), 1800);
        }
    }

    function atualizarResumoVoltaCiclo() {
        const el = document.getElementById('ciclo-resumo-volta');
        if (!el) return;
        const total = cicloBlocosState.length;
        const minutos = cicloBlocosState.reduce((acc, b) => acc + Number(b.minutos_meta || 0), 0);
        const h = Math.floor(minutos / 60);
        const m = minutos % 60;
        const tempo = h === 0 ? `${m} min` : (m === 0 ? `${h}h` : `${h}h${String(m).padStart(2, '0')}`);

        el.textContent = `${total} ${total === 1 ? 'bloco' : 'blocos'} · ${tempo} na volta`;
    }

    function montarOptionsSelectBloco(selecionadoId) {
        let html = '';
        let grupoAtual = null;
        for (const opt of cicloOpcoesConhecimento) {
            if (opt.grupo !== grupoAtual) {
                if (grupoAtual !== null) html += '</optgroup>';
                grupoAtual = opt.grupo;
                html += `<optgroup label="${escCiclo(grupoAtual)}">`;
            }
            const sel = Number(opt.id) === Number(selecionadoId) ? 'selected' : '';
            html += `<option value="${opt.id}" ${sel}>${escCiclo(opt.label)}</option>`;
        }
        if (grupoAtual !== null) html += '</optgroup>';
        return html;
    }

    function definirMetaPresetCiclo(minutos) {
        const input = document.getElementById('ciclo-nova-meta');
        if (input) input.value = minutos;
    }

    function filtrarOpcoesAdicionarCiclo() {
        const select = document.getElementById('ciclo-novo-conhecimento');
        if (!select) return;
        const termo = (document.getElementById('ciclo-filtro-topico')?.value || '').trim().toLowerCase();
        const valorAtual = select.value;

        const filtradas = cicloOpcoesConhecimento.filter(opt =>
            !termo ||
            opt.label.toLowerCase().includes(termo) ||
            opt.grupo.toLowerCase().includes(termo)
        );

        const idsNoCiclo = new Set(cicloBlocosState.map(b => Number(b.conhecimento_id)));
        let html = '<option value="" disabled selected>Selecionar disciplina ou tópico...</option>';
        let grupoAtual = null;
        for (const opt of filtradas) {
            if (opt.grupo !== grupoAtual) {
                if (grupoAtual !== null) html += '</optgroup>';
                grupoAtual = opt.grupo;
                html += `<optgroup label="${escCiclo(grupoAtual)}">`;
            }
            const sel = valorAtual && Number(opt.id) === Number(valorAtual) ? 'selected' : '';
            const sufixo = idsNoCiclo.has(Number(opt.id)) ? ' (no ciclo)' : '';
            html += `<option value="${opt.id}" ${sel}>${escCiclo(opt.label)}${sufixo}</option>`;
        }
        if (grupoAtual !== null) html += '</optgroup>';

        if (filtradas.length === 0) {
            html = '<option value="" disabled selected>Nenhum tópico encontrado...</option>';
        }
        select.innerHTML = html;
    }

    function alternarEdicaoBlocoCiclo(blocoId) {
        cicloEditandoId = cicloEditandoId === blocoId ? null : blocoId;
        renderizarBlocosCiclo();
    }

    function renderizarBlocosCiclo() {
        atualizarResumoVoltaCiclo();
        const container = document.getElementById('ciclo-lista-blocos');
        if (!container) return;

        if (cicloBlocosState.length === 0) {
            container.innerHTML = '<p class="text-xs text-slate-500 dark:text-slate-400 py-4 text-center">Nenhum bloco no ciclo ainda.</p>';
            return;
        }

        const atualBloco = cicloBlocosState.find(b => !b.concluido_na_volta);

        container.innerHTML = cicloBlocosState.map((bloco, idx) => {
            const isAtual = atualBloco && atualBloco.id === bloco.id;
            const editando = Number(cicloEditandoId) === Number(bloco.id);
            const optInfo = cicloOpcoesConhecimento.find(o => Number(o.id) === Number(bloco.conhecimento_id));
            const titulo = bloco.titulo || optInfo?.label || 'Tópico';
            const area = bloco.area || (optInfo && optInfo.grupo !== 'Disciplinas' ? optInfo.grupo : '');

            return `
                <div draggable="true"
                    ondragstart="cicloOnDragStart(event, ${bloco.id})"
                    ondragover="event.preventDefault()"
                    ondrop="cicloOnDrop(event, ${bloco.id})"
                    ondragend="event.currentTarget.classList.remove('opacity-50')"
                    class="group flex items-start gap-2.5 px-3 py-2.5 rounded-xl border ${isAtual ? 'border-blue-300 bg-blue-50/40 dark:border-blue-500/40 dark:bg-blue-950/20' : 'border-slate-200/90 bg-slate-50/60 dark:border-slate-800 dark:bg-slate-950/50'} hover:border-slate-300 dark:hover:border-slate-700 transition cursor-grab active:cursor-grabbing">

                    <div class="flex items-center gap-1 shrink-0 pt-0.5">
                        <span class="w-5 text-center font-mono text-xs ${isAtual ? 'font-bold text-blue-600 dark:text-blue-400' : 'text-slate-400 dark:text-slate-500'}">${idx + 1}</span>
                        <div class="flex flex-col">
                            <button type="button" onclick="moverBlocoCiclo(${idx}, -1)" ${idx === 0 ? 'disabled' : ''}
                                class="p-0.5 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 disabled:opacity-20 disabled:pointer-events-none">
                                <i data-lucide="chevron-up" class="w-3 h-3"></i>
                            </button>
                            <button type="button" onclick="moverBlocoCiclo(${idx}, 1)" ${idx === cicloBlocosState.length - 1 ? 'disabled' : ''}
                                class="p-0.5 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 disabled:opacity-20 disabled:pointer-events-none">
                                <i data-lucide="chevron-down" class="w-3 h-3"></i>
                            </button>
                        </div>
                    </div>

                    <div class="flex-1 min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                            ${area ? `<span class="text-slate-400 dark:text-slate-500">${escCiclo(area)}</span>` : ''}
                            ${bloco.concluido_na_volta
                                ? '<span class="text-emerald-600 dark:text-emerald-400 font-medium">· Concluído</span>'
                                : (isAtual ? '<span class="px-1.5 py-0.5 rounded-full bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300 font-semibold text-[10px]">Atual</span>' : '')}
                        </div>

                        ${editando ? `
                            <select onchange="atualizarBlocoCiclo(${bloco.id}, this.value, null); cicloEditandoId = null;"
                                class="w-full rounded-lg border border-blue-400 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 px-2 py-1.5 text-xs font-medium outline-none">
                                ${montarOptionsSelectBloco(bloco.conhecimento_id)}
                            </select>
                        ` : `
                            <p class="text-xs font-semibold text-slate-900 dark:text-slate-100 leading-snug">
                                ${escCiclo(titulo)}
                            </p>
                        `}
                    </div>

                    <div class="flex items-center gap-1 shrink-0 pt-0.5">
                        <button type="button" onclick="alternarEdicaoBlocoCiclo(${bloco.id})" title="${editando ? 'Fechar edição' : 'Trocar tópico'}"
                            class="p-1.5 rounded-lg text-slate-400 hover:text-blue-600 dark:hover:text-blue-400 transition">
                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                        </button>
                        <input type="number" value="${bloco.minutos_meta}" min="10" max="600" step="5"
                            oninput="agendarAtualizacaoMeta(${bloco.id}, this.value)"
                            class="w-14 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 px-1.5 py-1 text-xs font-mono text-center focus:border-blue-500 outline-none">
                        <span class="text-[11px] text-slate-400">min</span>
                        <button type="button" onclick="removerBlocoCicloAjax(${bloco.id})" title="Remover"
                            class="p-1.5 rounded-lg text-slate-300 group-hover:text-slate-400 hover:!text-rose-600 dark:text-slate-600 dark:hover:!text-rose-400 transition">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                        ${!bloco.concluido_na_volta ? `<button type="button" onclick="pularBlocoCiclo(${bloco.id})" title="Pular e substituir"
                            class="p-1.5 rounded-lg text-slate-300 group-hover:text-slate-400 hover:!text-amber-600 dark:text-slate-600 dark:hover:!text-amber-400 transition">
                            <i data-lucide="skip-forward" class="w-3.5 h-3.5"></i>
                        </button>` : ''}
                    </div>
                </div>
            `;
        }).join('');

        if (window.lucide) lucide.createIcons();
    }

    function moverBlocoCiclo(indice, delta) {
        const novoIndice = indice + delta;
        if (novoIndice < 0 || novoIndice >= cicloBlocosState.length) return;
        const [item] = cicloBlocosState.splice(indice, 1);
        cicloBlocosState.splice(novoIndice, 0, item);
        persistirOrdemCiclo();
    }

    function cicloOnDragStart(e, id) {
        cicloDragId = id;
        e.dataTransfer.effectAllowed = 'move';
        e.currentTarget.classList.add('opacity-50');
    }

    function cicloOnDrop(e, targetId) {
        e.preventDefault();
        if (!cicloDragId || cicloDragId === targetId) return;
        const fromIdx = cicloBlocosState.findIndex(b => b.id === cicloDragId);
        const toIdx = cicloBlocosState.findIndex(b => b.id === targetId);
        if (fromIdx === -1 || toIdx === -1) return;
        const [item] = cicloBlocosState.splice(fromIdx, 1);
        cicloBlocosState.splice(toIdx, 0, item);
        cicloDragId = null;
        persistirOrdemCiclo();
    }

    async function persistirOrdemCiclo() {
        renderizarBlocosCiclo();
        mostrarStatusCiclo('Salvando...');
        const resp = await fetch(CICLO_URLS.reordenar, {
            method: 'PATCH',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CICLO_CSRF
            },
            body: JSON.stringify({ ordem: cicloBlocosState.map(b => b.id) })
        });
        if (resp.ok) {
            const data = await resp.json();
            cicloBlocosState = data.blocos;
            cicloModificado = true;
            renderizarBlocosCiclo();
            mostrarStatusCiclo('Salvo');
        } else {
            mostrarStatusCiclo('Erro ao salvar', true);
        }
    }

    function agendarAtualizacaoMeta(blocoId, valor) {
        clearTimeout(cicloMetaTimers[blocoId]);
        const num = parseInt(valor, 10);
        if (isNaN(num) || num < 10 || num > 600) return;
        cicloMetaTimers[blocoId] = setTimeout(() => atualizarBlocoCiclo(blocoId, null, num), 400);
    }

    async function atualizarBlocoCiclo(blocoId, novoConhecimentoId, novaMeta) {
        const bloco = cicloBlocosState.find(b => b.id === blocoId);
        if (!bloco) return;

        mostrarStatusCiclo('Salvando...');
        const resp = await fetch(`${CICLO_URLS.baseBloco}/${blocoId}`, {
            method: 'PATCH',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CICLO_CSRF
            },
            body: JSON.stringify({
                conhecimento_id: novoConhecimentoId ? Number(novoConhecimentoId) : bloco.conhecimento_id,
                minutos_meta: novaMeta !== null ? Number(novaMeta) : bloco.minutos_meta,
                ordem: bloco.ordem
            })
        });

        if (resp.ok) {
            const data = await resp.json();
            cicloBlocosState = data.blocos;
            cicloModificado = true;
            renderizarBlocosCiclo();
            mostrarStatusCiclo('Salvo');
        } else {
            mostrarStatusCiclo('Erro ao salvar', true);
        }
    }

    async function removerBlocoCicloAjax(blocoId) {
        mostrarStatusCiclo('Removendo...');
        const resp = await fetch(`${CICLO_URLS.baseBloco}/${blocoId}`, {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CICLO_CSRF
            }
        });
        if (resp.ok) {
            const data = await resp.json();
            cicloBlocosState = data.blocos;
            cicloModificado = true;
            renderizarBlocosCiclo();
            mostrarStatusCiclo('Salvo');
        } else {
            mostrarStatusCiclo('Erro ao remover', true);
        }
    }

    async function pularBlocoCiclo(blocoId) {
        if (!confirm('Pular este bloco e substituí-lo por outro conteúdo?')) return;
        mostrarStatusCiclo('Substituindo...');
        const resp = await fetch(`${CICLO_URLS.pular}/${blocoId}/pular`, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CICLO_CSRF }
        });
        if (resp.ok) {
            const data = await resp.json();
            cicloBlocosState = data.blocos;
            cicloModificado = true;
            renderizarBlocosCiclo();
            mostrarStatusCiclo(data.substituido ? 'Bloco substituído' : 'Bloco removido');
        } else {
            mostrarStatusCiclo('Erro ao substituir', true);
        }
    }

    async function adicionarBlocoCicloAjax(e) {
        e.preventDefault();
        const select = document.getElementById('ciclo-novo-conhecimento');
        const meta = document.getElementById('ciclo-nova-meta').value;
        if (!select.value) return false;

        mostrarStatusCiclo('Adicionando...');
        const resp = await fetch(CICLO_URLS.store, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CICLO_CSRF
            },
            body: JSON.stringify({
                conhecimento_id: Number(select.value),
                minutos_meta: Number(meta)
            })
        });

        if (resp.ok) {
            const data = await resp.json();
            cicloBlocosState = data.blocos;
            cicloModificado = true;
            const filtro = document.getElementById('ciclo-filtro-topico');
            if (filtro) filtro.value = '';
            filtrarOpcoesAdicionarCiclo();
            renderizarBlocosCiclo();
            mostrarStatusCiclo('Salvo');
        } else {
            mostrarStatusCiclo('Erro ao adicionar', true);
        }
        return false;
    }

    async function confirmarSincronizarCicloAjax() {
        const textoEl = document.getElementById('texto-sincronizar-ciclo');
        if (!sincronizarConfirmando) {
            sincronizarConfirmando = true;
            if (textoEl) textoEl.textContent = 'Confirmar sincronização? (substitui blocos atuais)';
            clearTimeout(sincronizarTimeout);
            sincronizarTimeout = setTimeout(() => {
                sincronizarConfirmando = false;
                if (textoEl) textoEl.textContent = 'Sincronizar';
            }, 3500);
            return;
        }

        clearTimeout(sincronizarTimeout);
        sincronizarConfirmando = false;
        if (textoEl) textoEl.textContent = 'Sincronizar';
        await sincronizarCicloAjax();
    }

    async function sincronizarCicloAjax() {
        mostrarStatusCiclo('Sincronizando...');
        const resp = await fetch(CICLO_URLS.sincronizar, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CICLO_CSRF
            },
            body: JSON.stringify({ limite: Number(document.getElementById('ciclo-limite-sincronizar')?.value || 4) })
        });

        if (resp.ok) {
            const data = await resp.json();
            cicloBlocosState = data.blocos;
            cicloModificado = true;
            cicloEditandoId = null;
            filtrarOpcoesAdicionarCiclo();
            renderizarBlocosCiclo();
            mostrarStatusCiclo(data.mensagem || `Sincronizado (${data.blocos.length} blocos)`);
        } else {
            mostrarStatusCiclo('Erro ao sincronizar', true);
        }
    }

    async function confirmarReiniciarVoltaCiclo() {
        const textoEl = document.getElementById('texto-reiniciar-volta');
        if (!reiniciarConfirmando) {
            reiniciarConfirmando = true;
            textoEl.textContent = 'Confirmar reinício da volta?';
            clearTimeout(reiniciarTimeout);
            reiniciarTimeout = setTimeout(() => {
                reiniciarConfirmando = false;
                textoEl.textContent = 'Reiniciar volta atual';
            }, 3500);
            return;
        }

        clearTimeout(reiniciarTimeout);
        reiniciarConfirmando = false;
        textoEl.textContent = 'Reiniciar volta atual';
        mostrarStatusCiclo('Reiniciando...');

        const resp = await fetch(CICLO_URLS.reiniciar, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CICLO_CSRF
            }
        });

        if (resp.ok) {
            const data = await resp.json();
            cicloBlocosState = data.blocos;
            cicloModificado = true;
            renderizarBlocosCiclo();
            mostrarStatusCiclo('Volta reiniciada');
        } else {
            mostrarStatusCiclo('Erro ao reiniciar', true);
        }
    }

    function escCiclo(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        })[m]);
    }
</script>
