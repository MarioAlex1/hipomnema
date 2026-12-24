@extends('layouts.app')

@section('content')
    @php
        $topicosMap = [];
        $nosMap = [];
        $primeiroTopicoId = null;

        $montarNo = function (\App\Models\Conhecimento $no, int $nivel, ?string $caminhoPai = null) use (&$montarNo, &$topicosMap, &$nosMap, &$primeiroTopicoId, $itensPorConhecimento): array {
            $temFilhos = $no->filhos->isNotEmpty();
            $caminho = $caminhoPai ? ($caminhoPai . ' › ' . $no->titulo) : $no->titulo;

            $filhosPayload = [];
            foreach ($no->filhos as $filho) {
                $filhosPayload[] = $montarNo($filho, $nivel + 1, $caminho);
            }

            if ($temFilhos) {
                $agg = $no->progressoAgregado();
                $folhas = $no->nosFolhaDescendentes();
                $cardsAgg = (int) $folhas->sum('flashcards_count');
                $proxAgg = $folhas->pluck('proxima_revisao')->filter()->sort()->first()?->format('d/m') ?? '—';

                $nodeData = [
                    'id'              => $no->id,
                    'parent_id'       => $no->parent_id,
                    'nivel'           => $nivel,
                    'has_children'    => true,
                    'titulo'          => $no->titulo,
                    'caminho'         => $caminho,
                    'pct_estudados'   => $agg['pct_estudados'],
                    'pct_dominados'   => $agg['pct_dominados'],
                    'estudados'       => $agg['estudados'],
                    'dominados'       => $agg['consolidados_ou_dominados'],
                    'total_folhas'    => $agg['total_folhas'],
                    'acerto'          => $agg['total_questoes'] > 0 ? $agg['taxa_acerto'] . '%' : '—',
                    'proxima_revisao' => $proxAgg,
                    'cards'           => $cardsAgg,
                    'questoes'        => $agg['total_questoes'],
                    'url_sala'        => route('estudar.show', ['conhecimento' => $no->id]),
                    'url_detalhe'     => route('conhecimentos.show', $no),
                    'filhos'          => $filhosPayload,
                ];
            } else {
                $primeiroTopicoId ??= $no->id;
                $itemEdital = $itensPorConhecimento->get($no->id);
                $modoTopico = $no->intervalo_dias > 0 ? 'revisao' : 'estudo';
                $minutosTopico = $no->intervalo_dias > 0 ? 45 : null;
                $revisaoVencida = $no->proxima_revisao && $no->proxima_revisao->lte(today()) && $no->estado_dominio !== \App\Enums\EstadoDominio::NAO_INICIADO;

                $topicoData = [
                    'id'              => $no->id,
                    'parent_id'       => $no->parent_id,
                    'area_id'         => $no->parent_id,
                    'area_titulo'     => $caminhoPai ?? 'Raiz',
                    'titulo'          => $no->titulo,
                    'estado_value'    => $no->estado_dominio->value,
                    'estado_label'    => $no->estado_dominio->label(),
                    'estado_classes'  => $no->estado_dominio->badgeClasses(),
                    'intervalo_dias'  => $no->intervalo_dias,
                    'revisao_vencida' => $revisaoVencida,
                    'acerto'          => $no->total_questoes > 0 ? $no->taxaAcerto() . '%' : '—',
                    'proxima_revisao' => $no->proxima_revisao?->format('d/m') ?? '—',
                    'cards'           => $no->flashcards_count,
                    'questoes'        => $no->questoes_count,
                    'resumo'          => $no->resumo,
                    'texto_edital'    => $itemEdital?->texto_edital,
                    'peso'            => $itemEdital?->peso,
                    'data_planejada'  => $itemEdital?->data_planejada?->format('d/m'),
                    'sessoes'         => $no->sessoes->map(fn ($s) => [
                        'data'         => $s->data_pratica?->format('d/m'),
                        'tipo'         => $s->tipo?->label() ?? 'Sessão',
                        'tipo_classes' => $s->tipo?->badgeClasses() ?? 'bg-slate-100 text-slate-600 border border-slate-200',
                        'resultado'    => $s->total_questoes > 0
                            ? "{$s->acertos}/{$s->total_questoes}"
                            : ($s->minutos_liquidos > 0 ? $s->minutos_liquidos . ' min' : '—'),
                    ])->values()->all(),
                    'url_sala'        => route('estudar.show', array_filter([
                        'conhecimento' => $no->id,
                        'minutos'      => $minutosTopico,
                        'modo'         => $modoTopico,
                    ])),
                    'url_flashcards'  => route('flashcards.revisar', ['conhecimento_id' => $no->id]),
                    'url_detalhe'     => route('conhecimentos.show', $no),
                ];

                $topicosMap[$no->id] = $topicoData;
                $nodeData = array_merge($topicoData, [
                    'nivel'        => $nivel,
                    'has_children' => false,
                    'caminho'      => $caminho,
                    'filhos'       => [],
                ]);
            }

            $nosMap[$no->id] = $nodeData;
            return $nodeData;
        };

        $areasPayload = [];
        foreach ($areas as $area) {
            $areasPayload[] = $montarNo($area, 1, null);
        }
    @endphp

    <div class="space-y-5">
        <!-- Cabeçalho -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                Árvore &amp; Edital
            </h1>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <button type="button" onclick="alternarTodosNos()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 dark:border-slate-700 transition">
                    <i data-lucide="fold-horizontal" class="w-3.5 h-3.5"></i>
                    <span id="texto-expandir-tudo">Expandir tudo</span>
                </button>
                <button type="button" onclick="abrirModalImportarPacote()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg font-medium bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 dark:border-slate-700 transition">
                    <i data-lucide="package-plus" class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400"></i>
                    <span>Importar Pacote (JSON)</span>
                </button>
                <button type="button" onclick="abrirModalNovoConhecimento()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg font-semibold bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white transition shadow-sm">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>Novo Conhecimento</span>
                </button>
            </div>
        </div>

        <!-- Abas de Visão -->
        <div class="flex items-center gap-6 border-b border-slate-200 dark:border-slate-800 text-xs font-medium">
            <button type="button" id="tab-visao-arvore" onclick="trocarVisaoArvore('arvore')"
                class="pb-3 border-b-2 border-blue-600 text-slate-900 dark:text-slate-100 font-semibold transition">
                Visão Hierárquica (Árvore)
            </button>
            <button type="button" id="tab-visao-edital" onclick="trocarVisaoArvore('edital')"
                class="pb-3 border-b-2 border-transparent text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200 transition">
                Mapeamento do Edital ({{ $objetivo?->banca?->nome ?? 'Edital' }})
            </button>
        </div>

        <!-- Barra de Busca e Filtro -->
        <div class="flex flex-wrap items-center gap-3">
            <div class="relative flex-1 min-w-[220px]">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text" id="arvore-busca" oninput="filtrarArvore()" autocomplete="off"
                    placeholder="Buscar conhecimento..."
                    class="w-full rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 pl-10 pr-4 py-2 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none shadow-sm">
            </div>

            <select id="arvore-filtro-estado" onchange="filtrarArvore()" autocomplete="off"
                class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 px-3.5 py-2 text-xs focus:border-blue-500 outline-none shadow-sm">
                <option value="">Estado de domínio</option>
                <option value="REVISAR" @selected($filtro === 'revisar')>Revisar hoje</option>
                @foreach ($estados as $estado)
                    <option value="{{ $estado->value }}" @selected($filtro === 'nao_iniciado' && $estado->value === 'NAO_INICIADO')>
                        {{ $estado->label() }}
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Grid Master-Detail -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- Coluna Esquerda (8 cols): Tabela Recolhível ou Mapeamento do Edital -->
            <div class="lg:col-span-8">
                <!-- VISÃO 1: ÁRVORE HIERÁRQUICA -->
                <div id="visao-arvore"
                    class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-200/80 dark:border-slate-800 text-[10px] font-mono uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                    <th class="py-3 pl-5 pr-3 font-semibold">Nó</th>
                                    <th class="py-3 px-3 font-semibold">Estado</th>
                                    <th class="py-3 px-3 font-semibold text-right">Acerto</th>
                                    <th class="py-3 px-3 font-semibold text-right">Próx. Revisão</th>
                                    <th class="py-3 pl-3 pr-5 font-semibold text-right">Cards</th>
                                </tr>
                            </thead>
                            <tbody id="arvore-tbody" class="divide-y divide-slate-100 dark:divide-slate-800/80 text-xs">
                                <!-- renderizado via JS -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- VISÃO 2: MAPEAMENTO DO EDITAL -->
                <div id="visao-edital"
                    class="hidden bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl shadow-sm overflow-hidden">
                    <div class="flex items-center justify-between px-5 py-2.5 border-b border-slate-100 dark:border-slate-800 text-[11px] font-mono text-slate-500 dark:text-slate-400">
                        <span id="edital-contador">{{ $itensEdital->count() }} de {{ $itensEdital->count() }} itens</span>
                        <span>Clique em Peso ou Planejado para ordenar</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-200/80 dark:border-slate-800 text-[10px] font-mono uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                    <th class="py-3 pl-5 pr-3 font-semibold">Item do Edital</th>
                                    <th class="py-3 px-3 font-semibold">Estado</th>
                                    <th class="py-3 px-3 font-semibold text-right">
                                        <button type="button" onclick="ordenarEdital('peso')" class="inline-flex items-center gap-1 hover:text-slate-700 dark:hover:text-slate-200 transition">
                                            <span>Peso</span><span id="edital-sort-peso" class="text-[9px]">↕</span>
                                        </button>
                                    </th>
                                    <th class="py-3 pl-3 pr-5 font-semibold text-right">
                                        <button type="button" onclick="ordenarEdital('planejado')" class="inline-flex items-center gap-1 hover:text-slate-700 dark:hover:text-slate-200 transition">
                                            <span>Planejado</span><span id="edital-sort-planejado" class="text-[9px]">↕</span>
                                        </button>
                                    </th>
                                </tr>
                            </thead>
                            <tbody id="edital-tbody" class="divide-y divide-slate-100 dark:divide-slate-800/80 text-xs">
                                @forelse ($itensEdital as $item)
                                    @php $topico = $item->conhecimento; @endphp
                                    @if ($topico)
                                        <tr data-edital-row="{{ $topico->id }}"
                                            data-busca="{{ mb_strtolower($topico->titulo . ' ' . ($topico->pai?->titulo ?? '') . ' ' . ($item->texto_edital ?? '')) }}"
                                            data-estado="{{ $topico->estado_dominio->value }}"
                                            data-peso="{{ (int) $item->peso }}"
                                            data-planejado="{{ $item->data_planejada?->format('Y-m-d') ?? '9999-12-31' }}"
                                            onclick="selecionarTopico({{ $topico->id }})"
                                            class="edital-row cursor-pointer hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                                            <td class="py-3 pl-5 pr-3">
                                                <span class="block font-medium text-slate-800 dark:text-slate-100">{{ $topico->titulo }}</span>
                                                <span class="text-[11px] text-slate-400 dark:text-slate-500">{{ $topico->pai?->titulo }}</span>
                                            </td>
                                            <td class="py-3 px-3 whitespace-nowrap">
                                                <span class="text-[11px] font-medium px-2.5 py-0.5 rounded-full {{ $topico->estado_dominio->badgeClasses() }}">
                                                    {{ $topico->estado_dominio->label() }}
                                                </span>
                                            </td>
                                            <td class="py-3 px-3 text-right font-mono text-slate-600 dark:text-slate-300 whitespace-nowrap">
                                                {{ $item->peso }}/5
                                            </td>
                                            <td class="py-3 pl-3 pr-5 text-right font-mono text-slate-500 dark:text-slate-400 whitespace-nowrap">
                                                {{ $item->data_planejada?->format('d/m') ?? '—' }}
                                            </td>
                                        </tr>
                                    @endif
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-8 text-center text-slate-400">
                                            Nenhum item mapeado no objetivo ativo.
                                        </td>
                                    </tr>
                                @endforelse
                                <tr id="edital-vazio" class="hidden">
                                    <td colspan="4" class="py-10 text-center text-slate-400 dark:text-slate-500">
                                        Nenhum item do edital encontrado para este filtro.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Coluna Direita (4 cols): Painel de Inspeção do Tópico -->
            <aside id="painel-detalhe"
                class="lg:col-span-4 lg:sticky lg:top-6 bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
                <div id="detalhe-conteudo" class="space-y-4">
                    <!-- preenchido via JS -->
                </div>
                <div id="detalhe-vazio" class="hidden py-10 text-center text-xs text-slate-400 dark:text-slate-500">
                    Selecione um tópico na árvore para visualizar o resumo, edital e sessões.
                </div>
            </aside>
        </div>
    </div>

    <!-- Modal: Novo Conhecimento -->
    <div id="modal-novo-conhecimento"
        onclick="if (event.target === this) fecharModalNovoConhecimento()"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
                <h3 class="font-bold text-base text-slate-900 dark:text-slate-100">Novo Conhecimento</h3>
                <button type="button" onclick="fecharModalNovoConhecimento()" aria-label="Fechar"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 transition">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="{{ route('conhecimentos.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                        Nó pai (opcional — até 4 níveis: Área › Disciplina › Tópico › Subtema)
                    </label>
                    <select name="parent_id"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 outline-none">
                        <option value="">Nova Área (Nó raiz - Nível 1)</option>
                        @foreach ($paisDisponiveis ?? [] as $paiOpt)
                            <option value="{{ $paiOpt['id'] }}">
                                {{ str_repeat('— ', $paiOpt['nivel'] - 1) }}{{ $paiOpt['titulo'] }} (Nível {{ $paiOpt['nivel'] }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Título</label>
                    <input type="text" name="titulo" required maxlength="180" placeholder="Ex.: Padrões de Projeto"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Resumo (opcional)</label>
                    <textarea name="resumo" rows="3" placeholder="Anotações iniciais..."
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 outline-none"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                    <button type="button" onclick="fecharModalNovoConhecimento()"
                        class="px-4 py-2 rounded-lg text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800">
                        Cancelar
                    </button>
                    <button type="submit"
                        class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition">
                        Salvar
                    </button>
                </div>
            </form>
        </div>
    </div>

    @include('partials.modal-importar-pacote')

    <script>
        const AREAS_DATA = @json($areasPayload);
        const TOPICOS_MAP = @json($topicosMap);
        const NOS_MAP = @json($nosMap);
        const PAIS_DISPONIVEIS = @json($paisDisponiveis);
        const CSRF_TOKEN = @json(csrf_token());
        const ARVORE_STORAGE_KEY = 'hipomnema_arvore_nos_abertos_v1';
        let topicoSelecionadoId = @json($primeiroTopicoId);
        const todosIdsAgrupadores = new Set();
        const idsNivel1 = new Set();
        (function coletarAgrupadores(lista) {
            for (const no of lista) {
                if (no.has_children) {
                    todosIdsAgrupadores.add(Number(no.id));
                    if (Number(no.nivel) === 1) {
                        idsNivel1.add(Number(no.id));
                    }
                    coletarAgrupadores(no.filhos || []);
                }
            }
        })(AREAS_DATA);

        function carregarNosAbertos() {
            try {
                const salvo = localStorage.getItem(ARVORE_STORAGE_KEY);
                if (salvo !== null) {
                    const ids = JSON.parse(salvo);
                    if (Array.isArray(ids)) {
                        return new Set(ids.map(Number).filter(id => todosIdsAgrupadores.has(id)));
                    }
                }
            } catch (e) {}
            // Inicia expandida até o Nível 2 (Área → Disciplina), mantendo subníveis recolhidos.
            return new Set(idsNivel1);
        }

        function salvarNosAbertos() {
            try {
                localStorage.setItem(ARVORE_STORAGE_KEY, JSON.stringify(Array.from(nosAbertos)));
            } catch (e) {}
        }

        function atualizarTextoExpandirTudo() {
            const el = document.getElementById('texto-expandir-tudo');
            if (!el) return;
            const todosAbertos = todosIdsAgrupadores.size > 0 && nosAbertos.size === todosIdsAgrupadores.size;
            el.textContent = todosAbertos ? 'Recolher tudo' : 'Expandir tudo';
        }

        let nosAbertos = carregarNosAbertos();
        atualizarTextoExpandirTudo();

        function alternarTodosNos() {
            const todosAbertos = todosIdsAgrupadores.size > 0 && nosAbertos.size === todosIdsAgrupadores.size;
            nosAbertos = todosAbertos ? new Set() : new Set(todosIdsAgrupadores);
            salvarNosAbertos();
            atualizarTextoExpandirTudo();
            renderizarArvore();
        }

        function toggleNo(noId) {
            if (nosAbertos.has(noId)) {
                nosAbertos.delete(noId);
            } else {
                nosAbertos.add(noId);
            }
            salvarNosAbertos();
            atualizarTextoExpandirTudo();
            renderizarArvore();
            renderizarDetalhe(noId);
        }

        function selecionarTopico(topicoId) {
            topicoSelecionadoId = topicoId;
            let cursor = NOS_MAP[topicoId];
            while (cursor && cursor.parent_id) {
                nosAbertos.add(Number(cursor.parent_id));
                cursor = NOS_MAP[cursor.parent_id];
            }
            salvarNosAbertos();
            atualizarTextoExpandirTudo();
            renderizarArvore();
            renderizarDetalhe(topicoId);

            if (window.innerWidth < 1024) {
                document.getElementById('painel-detalhe')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }

        function limparSelecao() {
            topicoSelecionadoId = null;
            renderizarArvore();
            renderizarDetalhe(null);
        }

        function filtrarArvore() {
            renderizarArvore({ ajustarSelecao: true });
            filtrarTabelaEdital();
        }

        function normalizarBusca(str) {
            return String(str || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
        }

        function filtrarTabelaEdital() {
            const termo = normalizarBusca(document.getElementById('arvore-busca')?.value).trim();
            const estadoFiltro = document.getElementById('arvore-filtro-estado')?.value || '';
            const rows = document.querySelectorAll('.edital-row');
            let visiveis = 0;

            rows.forEach(tr => {
                const matchTexto = !termo || normalizarBusca(tr.dataset.busca).includes(termo);
                const topico = TOPICOS_MAP[Number(tr.dataset.editalRow)];
                const matchEstado = !estadoFiltro ||
                    (estadoFiltro === 'REVISAR' ? Boolean(topico?.revisao_vencida) : tr.dataset.estado === estadoFiltro);

                const visivel = matchTexto && matchEstado;
                tr.classList.toggle('hidden', !visivel);
                if (visivel) visiveis++;
            });

            const vazio = document.getElementById('edital-vazio');
            if (vazio) {
                vazio.classList.toggle('hidden', rows.length === 0 || visiveis > 0);
            }
            const contador = document.getElementById('edital-contador');
            if (contador) {
                contador.textContent = `${visiveis} de ${rows.length} ${rows.length === 1 ? 'item' : 'itens'}`;
            }
        }

        let editalSortState = { campo: null, asc: true };

        function ordenarEdital(campo) {
            const tbody = document.getElementById('edital-tbody');
            if (!tbody) return;
            if (editalSortState.campo === campo) {
                editalSortState.asc = !editalSortState.asc;
            } else {
                editalSortState.campo = campo;
                editalSortState.asc = campo === 'planejado';
            }

            const rows = [...tbody.querySelectorAll('.edital-row')];
            const vazio = document.getElementById('edital-vazio');
            rows.sort((a, b) => {
                const valA = campo === 'peso' ? Number(a.dataset.peso || 0) : (a.dataset.planejado || '9999-12-31');
                const valB = campo === 'peso' ? Number(b.dataset.peso || 0) : (b.dataset.planejado || '9999-12-31');
                if (valA < valB) return editalSortState.asc ? -1 : 1;
                if (valA > valB) return editalSortState.asc ? 1 : -1;
                return 0;
            });

            rows.forEach(r => tbody.appendChild(r));
            if (vazio) tbody.appendChild(vazio);

            const indPeso = document.getElementById('edital-sort-peso');
            const indPlan = document.getElementById('edital-sort-planejado');
            if (indPeso) indPeso.textContent = campo === 'peso' ? (editalSortState.asc ? '↑' : '↓') : '↕';
            if (indPlan) indPlan.textContent = campo === 'planejado' ? (editalSortState.asc ? '↑' : '↓') : '↕';
        }

        function filtrarNoRecursivo(no, termo, estadoFiltro) {
            if (!no.has_children) {
                const matchTexto = !termo ||
                    normalizarBusca(no.titulo).includes(termo) ||
                    normalizarBusca(no.caminho).includes(termo) ||
                    (no.texto_edital && normalizarBusca(no.texto_edital).includes(termo));
                const matchEstado = !estadoFiltro ||
                    (estadoFiltro === 'REVISAR' ? no.revisao_vencida : no.estado_value === estadoFiltro);
                return (matchTexto && matchEstado) ? { ...no, filhosFiltrados: [] } : null;
            }

            const filhosFiltrados = [];
            for (const filho of (no.filhos || [])) {
                const res = filtrarNoRecursivo(filho, termo, estadoFiltro);
                if (res) filhosFiltrados.push(res);
            }

            const selfMatch = !estadoFiltro && (!termo || normalizarBusca(no.titulo).includes(termo));
            if (filhosFiltrados.length > 0 || (no.filhos.length === 0 && selfMatch)) {
                return { ...no, filhosFiltrados };
            }
            return null;
        }

        function renderizarNoHtml(no, filtrando, visiveisIds) {
            const padPl = 16 + (no.nivel - 1) * 20;

            if (no.has_children) {
                const aberta = filtrando || nosAbertos.has(no.id);
                const corGuia = document.documentElement.classList.contains('dark')
                    ? 'rgba(100, 116, 139, .5)'
                    : 'rgba(148, 163, 184, .45)';
                const guias = Array.from({ length: Math.max(0, no.nivel - 1) }, (_, index) => {
                    const posicao = 20 + index * 20;
                    return `linear-gradient(to right, transparent ${posicao - 1}px, ${corGuia} ${posicao}px, transparent ${posicao + 1}px)`;
                }).join(',');
                const estiloNivel = no.nivel === 1
                    ? 'bg-sky-50/80 dark:bg-sky-950/30 border-l-4 border-l-sky-500 dark:border-l-sky-400'
                    : no.nivel === 2
                        ? 'bg-slate-50/80 dark:bg-slate-800/65 border-l-4 border-l-teal-500 dark:border-l-teal-400'
                        : 'bg-white dark:bg-slate-900/70 border-l-4 border-l-slate-300 dark:border-l-slate-600';
                let out = `
                    <tr onclick="toggleNo(${no.id})"
                        class="cursor-pointer hover:bg-slate-100/80 dark:hover:bg-slate-700/50 transition ${estiloNivel}">
                        <td style="padding-left: ${padPl}px; ${guias ? `background-image: ${guias};` : ''}" class="py-3 pr-3 font-semibold text-slate-900 dark:text-slate-100">
                            <div class="flex items-start gap-2 min-w-0">
                                <i data-lucide="${aberta ? 'chevron-down' : 'chevron-right'}" class="w-3.5 h-3.5 text-slate-500 dark:text-slate-300 shrink-0 mt-0.5"></i>
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 min-w-0">
                                    <span class="min-w-0 break-words">${esc(no.titulo)}</span>
                                    <span class="shrink-0 whitespace-nowrap text-[10px] font-mono font-medium px-2 py-0.5 rounded-full bg-white/80 text-slate-600 border border-slate-200 dark:bg-slate-950/70 dark:text-slate-300 dark:border-slate-700">Nível ${no.nivel} · ${no.total_folhas} subtemas</span>
                                </div>
                            </div>
                        </td>
                        <td class="py-3 px-3 whitespace-nowrap">
                            <div class="flex items-center gap-2 min-w-[140px]">
                                <div class="flex-1 h-2 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden flex">
                                    <div style="width: ${no.pct_dominados}%" class="bg-emerald-500 h-full" title="Consolidado/Dominado: ${no.pct_dominados}%"></div>
                                    <div style="width: ${Math.max(0, no.pct_estudados - no.pct_dominados)}%" class="bg-sky-400 h-full" title="Estudado: ${no.pct_estudados}%"></div>
                                </div>
                                <span class="text-[10px] font-mono text-slate-500 dark:text-slate-400 shrink-0">${no.pct_estudados}% · ${no.pct_dominados}% dom.</span>
                            </div>
                        </td>
                        <td class="py-3 px-3 text-right font-mono text-slate-700 dark:text-slate-300 whitespace-nowrap">${esc(no.acerto)}</td>
                        <td class="py-3 px-3 text-right font-mono text-slate-500 dark:text-slate-400 whitespace-nowrap">${esc(no.proxima_revisao)}</td>
                        <td class="py-3 pl-3 pr-5 text-right font-mono text-slate-500 dark:text-slate-400 whitespace-nowrap">${no.cards}</td>
                    </tr>
                `;

                if (aberta) {
                    for (const filho of no.filhosFiltrados) {
                        out += renderizarNoHtml(filho, filtrando, visiveisIds);
                    }
                }
                return out;
            }

            visiveisIds.push(Number(no.id));
            const selecionado = Number(no.id) === Number(topicoSelecionadoId);
            return `
                <tr onclick="selecionarTopico(${no.id})"
                    class="cursor-pointer transition ${
                        selecionado
                            ? 'bg-blue-50/70 dark:bg-blue-950/30 border-l-2 border-l-blue-600'
                            : 'hover:bg-slate-50/70 dark:hover:bg-slate-800/30'
                    }">
                    <td style="padding-left: ${padPl + 16}px" class="py-2.5 pr-3 text-slate-700 dark:text-slate-200 border-l-2 border-l-slate-200 dark:border-l-slate-700 ${selecionado ? 'font-semibold text-slate-900 dark:text-white' : ''}">
                        <span class="flex items-start gap-2 min-w-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-400 shrink-0 mt-1.5"></span>
                            <span class="min-w-0 break-words">${esc(no.titulo)}</span>
                        </span>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <span class="text-[11px] font-medium px-2.5 py-0.5 rounded-full ${no.estado_classes}">
                            ${esc(no.estado_label)}
                        </span>
                    </td>
                    <td class="py-2.5 px-3 text-right font-mono text-slate-700 dark:text-slate-300 whitespace-nowrap">${esc(no.acerto)}</td>
                    <td class="py-2.5 px-3 text-right font-mono text-slate-500 dark:text-slate-400 whitespace-nowrap">${esc(no.proxima_revisao)}</td>
                    <td class="py-2.5 pl-3 pr-5 text-right font-mono text-slate-500 dark:text-slate-400 whitespace-nowrap">${no.cards}</td>
                </tr>
            `;
        }

        function renderizarArvore(opcoes = {}) {
            const termo = normalizarBusca(document.getElementById('arvore-busca')?.value).trim();
            const estadoFiltro = document.getElementById('arvore-filtro-estado')?.value || '';
            const filtrando = Boolean(termo || estadoFiltro);
            const tbody = document.getElementById('arvore-tbody');

            let html = '';
            let exibidos = 0;
            const visiveisIds = [];

            for (const area of AREAS_DATA) {
                const arvoreFiltrada = filtrarNoRecursivo(area, termo, estadoFiltro);
                if (!arvoreFiltrada) continue;
                exibidos++;
                html += renderizarNoHtml(arvoreFiltrada, filtrando, visiveisIds);
            }

            if (exibidos === 0) {
                html = `
                    <tr>
                        <td colspan="5" class="py-10 text-center text-slate-400 dark:text-slate-500">
                            Nenhum conhecimento encontrado para este filtro.
                        </td>
                    </tr>
                `;
            }

            if (opcoes.ajustarSelecao && topicoSelecionadoId !== null && !visiveisIds.includes(Number(topicoSelecionadoId))) {
                topicoSelecionadoId = visiveisIds.length > 0 ? visiveisIds[0] : null;
                renderizarDetalhe(topicoSelecionadoId);
                if (topicoSelecionadoId !== null) {
                    return renderizarArvore({ ajustarSelecao: false });
                }
            }

            tbody.innerHTML = html;

            document.querySelectorAll('.edital-row').forEach(tr => {
                const selecionado = Number(tr.dataset.editalRow) === Number(topicoSelecionadoId);
                tr.classList.toggle('bg-blue-50/70', selecionado);
                tr.classList.toggle('dark:bg-blue-950/30', selecionado);
            });

            if (window.lucide) lucide.createIcons();
        }

        function coletarIdsBloqueadosMover(no) {
            const bloqueados = new Set([Number(no.id)]);
            const pilha = [...(no.filhos || [])];
            while (pilha.length > 0) {
                const atual = pilha.pop();
                bloqueados.add(Number(atual.id));
                if (atual.filhos && atual.filhos.length > 0) {
                    pilha.push(...atual.filhos);
                }
            }
            return bloqueados;
        }

        function renderizarMoverPastaHtml(no) {
            const bloqueados = coletarIdsBloqueadosMover(no);
            const opcoes = PAIS_DISPONIVEIS
                .filter(p => !bloqueados.has(Number(p.id)))
                .map(p => {
                    const indent = '— '.repeat(Math.max(0, Number(p.nivel) - 1));
                    const selected = Number(no.parent_id) === Number(p.id) ? 'selected' : '';
                    return `<option value="${p.id}" ${selected}>${indent}${esc(p.titulo)}</option>`;
                })
                .join('');

            return `
                <details class="pt-2 border-t border-slate-100 dark:border-slate-800/80">
                    <summary class="text-[11px] font-medium text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200 cursor-pointer select-none">
                        Mover pasta pai...
                    </summary>
                    <form method="POST" action="/conhecimentos/${no.id}/mover" class="mt-2 flex items-center gap-2">
                        <input type="hidden" name="_token" value="${esc(CSRF_TOKEN)}">
                        <input type="hidden" name="_method" value="PATCH">
                        <select name="parent_id" class="flex-1 min-w-0 bg-slate-50 border border-slate-200 dark:bg-slate-950 dark:border-slate-800 rounded-lg px-2.5 py-1.5 text-xs text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="" ${!no.parent_id ? 'selected' : ''}>Raiz (Nível 1)</option>
                            ${opcoes}
                        </select>
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 dark:bg-slate-700 dark:hover:bg-slate-600 text-white text-xs font-medium shrink-0 transition">
                            Mover
                        </button>
                    </form>
                </details>
            `;
        }

        function renderizarDetalhe(topicoId) {
            const no = NOS_MAP[topicoId];
            const conteudo = document.getElementById('detalhe-conteudo');
            const vazio = document.getElementById('detalhe-vazio');

            if (!no) {
                conteudo.classList.add('hidden');
                vazio.classList.remove('hidden');
                return;
            }

            vazio.classList.add('hidden');
            conteudo.classList.remove('hidden');

            if (no.has_children) {
                conteudo.innerHTML = `
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-mono uppercase tracking-wider text-violet-600 dark:text-violet-400">Agrupador · Nível ${no.nivel}</span>
                            <button type="button" onclick="limparSelecao()" title="Fechar painel" aria-label="Fechar painel"
                                class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition">
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </button>
                        </div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-slate-100 leading-snug">
                            ${esc(no.titulo)}
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">${no.total_folhas} subtemas atômicos</p>
                    </div>

                    <div class="space-y-2">
                        <div class="flex justify-between text-xs font-mono">
                            <span class="text-slate-500 dark:text-slate-400">Estudados</span>
                            <span class="font-semibold text-slate-800 dark:text-slate-200">${no.estudados}/${no.total_folhas} (${no.pct_estudados}%)</span>
                        </div>
                        <div class="w-full h-2 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden flex">
                            <div style="width: ${no.pct_dominados}%" class="bg-emerald-500 h-full"></div>
                            <div style="width: ${Math.max(0, no.pct_estudados - no.pct_dominados)}%" class="bg-sky-400 h-full"></div>
                        </div>
                        <div class="grid grid-cols-3 gap-2 pt-2 text-center">
                            <div class="rounded-lg bg-slate-50 dark:bg-slate-950/60 border border-slate-200/80 dark:border-slate-800 p-2">
                                <span class="block text-[10px] text-slate-400">Dominados</span>
                                <span class="font-mono text-xs font-bold text-emerald-600 dark:text-emerald-400">${no.pct_dominados}%</span>
                            </div>
                            <div class="rounded-lg bg-slate-50 dark:bg-slate-950/60 border border-slate-200/80 dark:border-slate-800 p-2">
                                <span class="block text-[10px] text-slate-400">Questões</span>
                                <span class="font-mono text-xs font-bold text-slate-800 dark:text-slate-200">${no.questoes}</span>
                            </div>
                            <div class="rounded-lg bg-slate-50 dark:bg-slate-950/60 border border-slate-200/80 dark:border-slate-800 p-2">
                                <span class="block text-[10px] text-slate-400">Flashcards</span>
                                <span class="font-mono text-xs font-bold text-slate-800 dark:text-slate-200">${no.cards}</span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2 space-y-2">
                        <a href="${no.url_sala}"
                            class="w-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white text-xs font-semibold transition shadow-sm flex items-center justify-center gap-1.5">
                            <i data-lucide="play" class="w-3.5 h-3.5"></i>
                            <span>Estudar tema geral (Contexto)</span>
                        </a>
                        <div class="flex items-center justify-between text-[11px] pt-0.5">
                            <a href="${no.url_detalhe}" class="text-slate-500 hover:text-blue-600 dark:text-slate-400 dark:hover:text-blue-400 transition">
                                Ver histórico completo
                            </a>
                        </div>
                        ${renderizarMoverPastaHtml(no)}
                    </div>
                `;
                if (window.lucide) lucide.createIcons();
                return;
            }

            const t = TOPICOS_MAP[topicoId] || no;

            const editalHtml = t.texto_edital ? `
                <div class="rounded-lg bg-slate-50 dark:bg-slate-950/70 border border-slate-200/80 dark:border-slate-800 p-3 space-y-1">
                    <span class="text-[11px] font-medium text-slate-400 dark:text-slate-500 block">Texto do edital</span>
                    <p class="text-xs italic text-slate-600 dark:text-slate-300 leading-relaxed">“${esc(t.texto_edital)}”</p>
                </div>
            ` : '';

            const pesoDataHtml = (t.peso || t.data_planejada) ? `
                <div class="grid grid-cols-2 gap-3 text-xs pt-1">
                    ${t.peso ? `
                        <div>
                            <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Peso</span>
                            <span class="font-mono font-semibold text-slate-800 dark:text-slate-200">${t.peso}/5</span>
                        </div>
                    ` : ''}
                    ${t.data_planejada ? `
                        <div>
                            <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Planejado</span>
                            <span class="font-mono font-semibold text-slate-800 dark:text-slate-200">${esc(t.data_planejada)}</span>
                        </div>
                    ` : ''}
                </div>
            ` : '';

            const sessoesHtml = t.sessoes && t.sessoes.length > 0 ? `
                <div class="space-y-2 pt-1">
                    <span class="text-[11px] font-medium text-slate-400 dark:text-slate-500 block">Últimas sessões</span>
                    <div class="space-y-1.5 text-xs">
                        ${t.sessoes.map(s => `
                            <div class="flex items-center justify-between gap-2 text-slate-600 dark:text-slate-300">
                                <span class="flex items-center gap-1.5 min-w-0">
                                    <span class="font-mono text-slate-400 shrink-0">${esc(s.data)}</span>
                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-medium truncate ${esc(s.tipo_classes || '')}">${esc(s.tipo)}</span>
                                </span>
                                <span class="font-mono text-slate-700 dark:text-slate-200 shrink-0">${esc(s.resultado)}</span>
                            </div>
                        `).join('')}
                    </div>
                </div>
            ` : '';

            conteudo.innerHTML = `
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] text-slate-400 dark:text-slate-500 truncate">${esc(t.area_titulo)}</span>
                        <button type="button" onclick="limparSelecao()" title="Fechar painel" aria-label="Fechar painel"
                            class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition shrink-0">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-slate-100 leading-snug">
                        ${esc(t.titulo)}
                    </h2>
                    <div>
                        <span class="inline-block text-[11px] font-medium px-2.5 py-0.5 rounded-full ${t.estado_classes}">
                            ${esc(t.estado_label)} (D${t.intervalo_dias})
                        </span>
                    </div>
                </div>

                <div class="space-y-1">
                    <span class="text-[11px] font-medium text-slate-400 dark:text-slate-500 block">Resumo</span>
                    <p class="text-xs text-slate-700 dark:text-slate-300 leading-relaxed whitespace-pre-line line-clamp-5">${t.resumo ? esc(t.resumo) : '<span class="text-slate-400 italic">Nenhum resumo cadastrado ainda.</span>'}</p>
                    ${t.resumo && (t.resumo.length > 240 || t.resumo.split('\n').length > 5) ? `
                        <a href="${t.url_sala}" class="inline-block text-[11px] font-medium text-blue-600 hover:underline dark:text-blue-400 pt-0.5">
                            Ler completo na Sala →
                        </a>
                    ` : ''}
                </div>

                ${editalHtml}
                ${pesoDataHtml}
                ${sessoesHtml}

                <div class="pt-2 space-y-2">
                    <a href="${t.url_sala}"
                        class="w-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white text-xs font-semibold transition shadow-sm flex items-center justify-center gap-1.5">
                        <i data-lucide="play" class="w-3.5 h-3.5"></i>
                        <span>Entrar na Sala</span>
                    </a>
                    <div class="flex items-center justify-between text-[11px] pt-0.5">
                        <a href="${t.url_detalhe}"
                            class="font-medium text-slate-600 hover:text-blue-600 dark:text-slate-300 dark:hover:text-blue-400 transition">
                            Ver histórico completo
                        </a>
                    </div>
                    ${renderizarMoverPastaHtml(no)}
                </div>
            `;

            if (window.lucide) lucide.createIcons();
        }

        function trocarVisaoArvore(visao) {
            const tabArvore = document.getElementById('tab-visao-arvore');
            const tabEdital = document.getElementById('tab-visao-edital');
            const painelArvore = document.getElementById('visao-arvore');
            const painelEdital = document.getElementById('visao-edital');

            if (visao === 'arvore') {
                painelArvore.classList.remove('hidden');
                painelEdital.classList.add('hidden');
                tabArvore.className = 'pb-3 border-b-2 border-blue-600 text-slate-900 dark:text-slate-100 font-semibold transition';
                tabEdital.className = 'pb-3 border-b-2 border-transparent text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200 transition';
            } else {
                painelArvore.classList.add('hidden');
                painelEdital.classList.remove('hidden');
                tabEdital.className = 'pb-3 border-b-2 border-blue-600 text-slate-900 dark:text-slate-100 font-semibold transition';
                tabArvore.className = 'pb-3 border-b-2 border-transparent text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200 transition';
            }
        }

        function abrirModalNovoConhecimento() {
            const modal = document.getElementById('modal-novo-conhecimento');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function fecharModalNovoConhecimento() {
            const modal = document.getElementById('modal-novo-conhecimento');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function esc(str) {
            return String(str ?? '').replace(/[&<>"']/g, m => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
            })[m]);
        }

        filtrarArvore();
        if (topicoSelecionadoId) {
            renderizarDetalhe(topicoSelecionadoId);
        } else {
            renderizarDetalhe(null);
        }
    </script>
@endsection
