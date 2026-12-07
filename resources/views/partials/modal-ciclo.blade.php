@php
    $disciplinasCiclo = \App\Models\Conhecimento::whereNull('parent_id')->orderBy('titulo')->get();
    $topicosCiclo = \App\Models\Conhecimento::with('pai')->whereNotNull('parent_id')->orderBy('titulo')->get();

    $atualCicloId = $cicloBlocos->sortBy('ordem')->firstWhere('concluido_na_volta', false)?->id;
    $blocosIniciaisJson = $cicloBlocos->sortBy('ordem')->values()->map(fn ($b) => [
        'id'                 => $b->id,
        'ordem'              => $b->ordem,
        'conhecimento_id'    => $b->conhecimento_id,
        'titulo'             => $b->conhecimento?->titulo,
        'area'               => $b->conhecimento?->pai?->titulo,
        'minutos_meta'       => $b->minutos_meta,
        'minutos_feitos'     => $b->minutos_feitos,
        'concluido_na_volta' => $b->concluido_na_volta,
        'is_atual'           => $b->id === $atualCicloId,
    ]);

    $opcoesConhecimentoJson = collect()
        ->merge($disciplinasCiclo->map(fn ($d) => [
            'id'    => $d->id,
            'grupo' => 'Disciplinas (Áreas)',
            'label' => $d->titulo,
        ]))
        ->merge($topicosCiclo->map(fn ($t) => [
            'id'    => $t->id,
            'grupo' => $t->pai?->titulo ?? 'Tópicos',
            'label' => ($t->pai?->titulo ? $t->pai->titulo . ' › ' : '') . $t->titulo,
        ]))
        ->values();
@endphp

<div id="modal-ciclo"
    onclick="if (event.target === this) fecharModalCiclo()"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4 overflow-y-auto">
    <div
        class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-3xl w-full p-6 space-y-5 shadow-xl my-8">

        <!-- Cabeçalho + Resumo da Volta + Status -->
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h3 class="font-bold text-base text-slate-900 dark:text-slate-100">Configurar Ciclo de Estudos</h3>
                    <span id="ciclo-save-status"
                        class="text-[11px] font-medium px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400 transition">
                        Arraste ou use as setas para ordenar
                    </span>
                </div>
                <p id="ciclo-resumo-volta" class="text-xs font-mono text-slate-500 dark:text-slate-400">
                    <!-- preenchido via JS -->
                </p>
            </div>

            <button type="button" onclick="fecharModalCiclo()" aria-label="Fechar"
                class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 transition">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <!-- Lista Interativa de Blocos -->
        <div id="ciclo-lista-blocos" class="space-y-2 max-h-[48vh] overflow-y-auto pr-1">
            <!-- renderizado via JS -->
        </div>

        <!-- Adicionar Novo Bloco à Fila -->
        <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Adicionar Bloco à Fila
                </h4>
                <div class="flex items-center gap-1">
                    <span class="text-[11px] text-slate-400 mr-1">Meta rápida:</span>
                    @foreach ([45, 60, 75, 90, 120] as $preset)
                        <button type="button" onclick="definirPresetMetaCiclo({{ $preset }})"
                            data-preset-meta="{{ $preset }}"
                            class="ciclo-preset-btn px-2 py-0.5 rounded-md text-[11px] font-mono font-medium border transition {{ $preset === 60 ? 'bg-blue-600 text-white border-blue-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700' }}">
                            {{ $preset }}m
                        </button>
                    @endforeach
                </div>
            </div>

            <form id="form-adicionar-bloco-ciclo" onsubmit="return adicionarBlocoCicloAjax(event)"
                class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                <div class="sm:col-span-7 space-y-1.5">
                    <div class="relative">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input type="text" id="ciclo-busca-conhecimento" oninput="filtrarOpcoesNovoBloco()"
                            placeholder="Filtrar disciplina ou tópico..."
                            class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 pl-8 pr-3 py-1.5 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none">
                    </div>
                    <select id="ciclo-novo-conhecimento" required
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs focus:border-blue-500 outline-none">
                        <!-- preenchido via JS -->
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Meta (min)</label>
                    <input type="number" id="ciclo-nova-meta" value="60" min="10" max="600" step="5" required
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs font-mono font-semibold text-center focus:border-blue-500 outline-none">
                </div>

                <div class="sm:col-span-3">
                    <button type="submit" id="btn-adicionar-bloco-ciclo"
                        class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white text-xs font-semibold transition shadow-sm">
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                        <span>Adicionar</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Rodapé -->
        <div
            class="pt-4 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
            <button type="button" id="btn-reiniciar-volta-ciclo" onclick="confirmarReiniciarVoltaCiclo()"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-amber-200 text-amber-700 hover:bg-amber-50 dark:border-amber-500/30 dark:text-amber-300 dark:hover:bg-amber-500/10 text-xs font-medium transition">
                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                <span id="texto-reiniciar-volta">Reiniciar Volta Atual</span>
            </button>

            <button type="button" onclick="fecharModalCiclo()"
                class="px-5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 dark:bg-blue-600 dark:hover:bg-blue-500 text-white text-xs font-semibold transition shadow-sm">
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
        baseBloco: @json(url('/ciclo')),
    };

    let cicloBlocosState = @json($blocosIniciaisJson);
    const cicloOpcoesConhecimento = @json($opcoesConhecimentoJson);
    let cicloModificado = false;
    let cicloDragId = null;
    let cicloMetaTimers = {};
    let reiniciarConfirmando = false;
    let reiniciarTimeout = null;

    function abrirModalCiclo() {
        const modal = document.getElementById('modal-ciclo');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        renderizarBlocosCiclo();
        filtrarOpcoesNovoBloco();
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

    function setCicloStatus(texto, tipo = 'neutro') {
        const el = document.getElementById('ciclo-save-status');
        if (!el) return;
        el.textContent = texto;
        el.className = 'text-[11px] font-medium px-2.5 py-0.5 rounded-full transition ' + (
            tipo === 'salvando'
                ? 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300'
                : tipo === 'sucesso'
                    ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'
                    : tipo === 'erro'
                        ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300'
                        : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400'
        );
    }

    function formatarCargaHoraria(minutos) {
        const h = Math.floor(minutos / 60);
        const m = minutos % 60;
        if (h === 0) return `${m} min`;
        return m === 0 ? `${h}h` : `${h}h${String(m).padStart(2, '0')}`;
    }

    function atualizarResumoVoltaCiclo() {
        const el = document.getElementById('ciclo-resumo-volta');
        if (!el) return;
        const totalBlocos = cicloBlocosState.length;
        const totalMin = cicloBlocosState.reduce((acc, b) => acc + Number(b.minutos_meta || 0), 0);
        const concluidos = cicloBlocosState.filter(b => b.concluido_na_volta).length;

        el.textContent = `${totalBlocos} ${totalBlocos === 1 ? 'bloco' : 'blocos'} · Carga da volta: ${formatarCargaHoraria(totalMin)} (${totalMin} min) · ${concluidos}/${totalBlocos} concluídos`;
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

    function renderizarBlocosCiclo() {
        atualizarResumoVoltaCiclo();
        const container = document.getElementById('ciclo-lista-blocos');
        if (!container) return;

        if (cicloBlocosState.length === 0) {
            container.innerHTML = `
                <div class="rounded-xl border border-dashed border-slate-200 dark:border-slate-800 p-6 text-center text-xs text-slate-500 dark:text-slate-400">
                    Nenhum bloco configurado ainda. Adicione o primeiro bloco abaixo para montar sua fila contínua.
                </div>
            `;
            return;
        }

        container.innerHTML = cicloBlocosState.map((bloco, idx) => {
            const isPrimeiro = idx === 0;
            const isUltimo = idx === cicloBlocosState.length - 1;
            const pct = Math.min(100, Math.round((bloco.minutos_feitos / Math.max(1, bloco.minutos_meta)) * 100));

            let statusBadge = '';
            if (bloco.concluido_na_volta) {
                statusBadge = `<span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/80 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30">Concluído</span>`;
            } else if (bloco.is_atual) {
                statusBadge = `<span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-blue-600 text-white">Atual</span>`;
            } else {
                statusBadge = `<span class="text-[10px] font-mono text-slate-400 dark:text-slate-500">${bloco.minutos_feitos}/${bloco.minutos_meta}m</span>`;
            }

            return `
                <div draggable="true"
                    data-bloco-id="${bloco.id}"
                    ondragstart="cicloOnDragStart(event, ${bloco.id})"
                    ondragover="cicloOnDragOver(event)"
                    ondrop="cicloOnDrop(event, ${bloco.id})"
                    ondragend="cicloOnDragEnd(event)"
                    class="ciclo-row group flex flex-wrap sm:flex-nowrap items-center gap-2.5 p-3 rounded-xl border transition ${
                        bloco.is_atual
                            ? 'border-blue-400/70 bg-blue-50/40 dark:border-blue-500/50 dark:bg-blue-950/20'
                            : 'border-slate-200/90 bg-slate-50/70 dark:border-slate-800 dark:bg-slate-950/50'
                    }">

                    <!-- Alça + Ordem + Setas -->
                    <div class="flex items-center gap-1.5 shrink-0">
                        <span title="Arraste para reordenar"
                            class="cursor-grab active:cursor-grabbing text-slate-300 hover:text-slate-500 dark:text-slate-600 dark:hover:text-slate-400 p-1">
                            <i data-lucide="grip-vertical" class="w-4 h-4"></i>
                        </span>
                        <span class="w-6 text-center font-mono text-xs font-bold ${bloco.is_atual ? 'text-blue-600 dark:text-blue-400' : 'text-slate-500 dark:text-slate-400'}">
                            #${idx + 1}
                        </span>
                        <div class="flex flex-col">
                            <button type="button" onclick="moverBlocoCiclo(${idx}, -1)" ${isPrimeiro ? 'disabled' : ''}
                                title="Subir na fila"
                                class="p-0.5 rounded text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 dark:hover:text-slate-200 dark:hover:bg-slate-800 disabled:opacity-25 disabled:pointer-events-none transition">
                                <i data-lucide="chevron-up" class="w-3 h-3"></i>
                            </button>
                            <button type="button" onclick="moverBlocoCiclo(${idx}, 1)" ${isUltimo ? 'disabled' : ''}
                                title="Descer na fila"
                                class="p-0.5 rounded text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 dark:hover:text-slate-200 dark:hover:bg-slate-800 disabled:opacity-25 disabled:pointer-events-none transition">
                                <i data-lucide="chevron-down" class="w-3 h-3"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Seletor de Disciplina / Tópico + Progresso -->
                    <div class="flex-1 min-w-[200px] space-y-1.5">
                        <div class="flex items-center gap-2">
                            <select onchange="atualizarBlocoCiclo(${bloco.id}, this.value, null)"
                                class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 px-2.5 py-1.5 text-xs font-medium focus:border-blue-500 outline-none">
                                ${montarOptionsSelectBloco(bloco.conhecimento_id)}
                            </select>
                            <div class="shrink-0">${statusBadge}</div>
                        </div>
                        <div class="w-full h-1 bg-slate-200/80 dark:bg-slate-800 rounded-full overflow-hidden">
                            <div style="width: ${pct}%" class="h-full ${bloco.concluido_na_volta ? 'bg-emerald-500' : 'bg-blue-600 dark:bg-blue-500'}"></div>
                        </div>
                    </div>

                    <!-- Controle de Meta (-15 / input / +15) -->
                    <div class="flex items-center gap-1 shrink-0">
                        <button type="button" onclick="ajustarMetaBloco(${bloco.id}, -15)" title="-15 min"
                            class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-mono font-bold transition">
                            -
                        </button>
                        <div class="relative w-16">
                            <input type="number" id="meta-bloco-${bloco.id}" value="${bloco.minutos_meta}" min="10" max="600" step="5"
                                oninput="agendarAtualizacaoMeta(${bloco.id}, this.value)"
                                class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 px-1.5 py-1.5 text-xs font-mono font-semibold text-center focus:border-blue-500 outline-none">
                        </div>
                        <button type="button" onclick="ajustarMetaBloco(${bloco.id}, 15)" title="+15 min"
                            class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-mono font-bold transition">
                            +
                        </button>
                    </div>

                    <!-- Remover -->
                    <button type="button" onclick="removerBlocoCicloAjax(${bloco.id})" title="Remover bloco"
                        class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:text-rose-400 dark:hover:bg-rose-950/40 transition shrink-0">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                    </button>
                </div>
            `;
        }).join('');

        if (window.lucide) lucide.createIcons();
    }

    // Reordenação via setas ou drag & drop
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

    function cicloOnDragOver(e) {
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';
    }

    function cicloOnDrop(e, targetId) {
        e.preventDefault();
        if (!cicloDragId || cicloDragId === targetId) return;
        const fromIdx = cicloBlocosState.findIndex(b => b.id === cicloDragId);
        const toIdx = cicloBlocosState.findIndex(b => b.id === targetId);
        if (fromIdx === -1 || toIdx === -1) return;
        const [item] = cicloBlocosState.splice(fromIdx, 1);
        cicloBlocosState.splice(toIdx, 0, item);
        persistirOrdemCiclo();
    }

    function cicloOnDragEnd(e) {
        e.currentTarget.classList.remove('opacity-50');
        cicloDragId = null;
    }

    async function persistirOrdemCiclo() {
        renderizarBlocosCiclo();
        setCicloStatus('Salvando ordem...', 'salvando');
        const ordemIds = cicloBlocosState.map(b => b.id);

        const resp = await fetch(CICLO_URLS.reordenar, {
            method: 'PATCH',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CICLO_CSRF
            },
            body: JSON.stringify({ ordem: ordemIds })
        });

        if (resp.ok) {
            const data = await resp.json();
            cicloBlocosState = data.blocos;
            cicloModificado = true;
            renderizarBlocosCiclo();
            setCicloStatus('✓ Ordem salva', 'sucesso');
        } else {
            setCicloStatus('Erro ao reordenar', 'erro');
        }
    }

    // Edição de disciplina ou meta
    function ajustarMetaBloco(blocoId, delta) {
        const input = document.getElementById('meta-bloco-' + blocoId);
        if (!input) return;
        const atual = parseInt(input.value || '60', 10);
        const novo = Math.min(600, Math.max(10, atual + delta));
        input.value = novo;
        atualizarBlocoCiclo(blocoId, null, novo);
    }

    function agendarAtualizacaoMeta(blocoId, valor) {
        clearTimeout(cicloMetaTimers[blocoId]);
        const num = parseInt(valor, 10);
        if (isNaN(num) || num < 10 || num > 600) return;
        cicloMetaTimers[blocoId] = setTimeout(() => {
            atualizarBlocoCiclo(blocoId, null, num);
        }, 400);
    }

    async function atualizarBlocoCiclo(blocoId, novoConhecimentoId, novaMeta) {
        const bloco = cicloBlocosState.find(b => b.id === blocoId);
        if (!bloco) return;

        const conhecimentoId = novoConhecimentoId ? Number(novoConhecimentoId) : bloco.conhecimento_id;
        const meta = novaMeta !== null ? Number(novaMeta) : bloco.minutos_meta;

        setCicloStatus('Salvando...', 'salvando');

        const resp = await fetch(`${CICLO_URLS.baseBloco}/${blocoId}`, {
            method: 'PATCH',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CICLO_CSRF
            },
            body: JSON.stringify({
                conhecimento_id: conhecimentoId,
                minutos_meta: meta,
                ordem: bloco.ordem
            })
        });

        if (resp.ok) {
            const data = await resp.json();
            cicloBlocosState = data.blocos;
            cicloModificado = true;
            renderizarBlocosCiclo();
            setCicloStatus('✓ Salvo', 'sucesso');
        } else {
            setCicloStatus('Erro ao salvar', 'erro');
        }
    }

    async function removerBlocoCicloAjax(blocoId) {
        setCicloStatus('Removendo...', 'salvando');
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
            setCicloStatus('✓ Bloco removido', 'sucesso');
        } else {
            setCicloStatus('Erro ao remover', 'erro');
        }
    }

    // Adicionar bloco com filtro de busca + presets
    function definirPresetMetaCiclo(minutos) {
        document.getElementById('ciclo-nova-meta').value = minutos;
        document.querySelectorAll('.ciclo-preset-btn').forEach(btn => {
            const ativo = Number(btn.dataset.presetMeta) === minutos;
            btn.className = 'ciclo-preset-btn px-2 py-0.5 rounded-md text-[11px] font-mono font-medium border transition ' + (
                ativo
                    ? 'bg-blue-600 text-white border-blue-600'
                    : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'
            );
        });
    }

    function filtrarOpcoesNovoBloco() {
        const termo = (document.getElementById('ciclo-busca-conhecimento')?.value || '').trim().toLowerCase();
        const select = document.getElementById('ciclo-novo-conhecimento');
        if (!select) return;

        const filtradas = termo
            ? cicloOpcoesConhecimento.filter(o => o.label.toLowerCase().includes(termo))
            : cicloOpcoesConhecimento;

        if (filtradas.length === 0) {
            select.innerHTML = '<option value="" disabled selected>Nenhum resultado encontrado</option>';
            return;
        }

        let html = termo ? '' : '<option value="" disabled selected>Selecione a disciplina ou tópico...</option>';
        let grupoAtual = null;
        filtradas.forEach((opt, i) => {
            if (opt.grupo !== grupoAtual) {
                if (grupoAtual !== null) html += '</optgroup>';
                grupoAtual = opt.grupo;
                html += `<optgroup label="${escCiclo(grupoAtual)}">`;
            }
            const autoSelect = (termo && i === 0) ? 'selected' : '';
            html += `<option value="${opt.id}" ${autoSelect}>${escCiclo(opt.label)}</option>`;
        });
        if (grupoAtual !== null) html += '</optgroup>';
        select.innerHTML = html;
    }

    async function adicionarBlocoCicloAjax(e) {
        e.preventDefault();
        const select = document.getElementById('ciclo-novo-conhecimento');
        const meta = document.getElementById('ciclo-nova-meta').value;
        if (!select.value) return false;

        setCicloStatus('Adicionando...', 'salvando');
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
            document.getElementById('ciclo-busca-conhecimento').value = '';
            filtrarOpcoesNovoBloco();
            renderizarBlocosCiclo();
            setCicloStatus('✓ Bloco adicionado', 'sucesso');
        } else {
            setCicloStatus('Erro ao adicionar', 'erro');
        }
        return false;
    }

    async function confirmarReiniciarVoltaCiclo() {
        const textoEl = document.getElementById('texto-reiniciar-volta');
        if (!reiniciarConfirmando) {
            reiniciarConfirmando = true;
            textoEl.textContent = 'Clique novamente para confirmar';
            clearTimeout(reiniciarTimeout);
            reiniciarTimeout = setTimeout(() => {
                reiniciarConfirmando = false;
                textoEl.textContent = 'Reiniciar Volta Atual';
            }, 4000);
            return;
        }

        clearTimeout(reiniciarTimeout);
        reiniciarConfirmando = false;
        textoEl.textContent = 'Reiniciar Volta Atual';
        setCicloStatus('Reiniciando volta...', 'salvando');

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
            setCicloStatus('✓ Volta reiniciada', 'sucesso');
        } else {
            setCicloStatus('Erro ao reiniciar', 'erro');
        }
    }

    function escCiclo(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        })[m]);
    }
</script>
