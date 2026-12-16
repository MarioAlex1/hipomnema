@extends('layouts.app')

@section('content')
@php
    $temFiltroAtivo = request()->filled('conhecimento_id')
        || request()->filled('banca_id')
        || request()->filled('ano')
        || request()->filled('dificuldade')
        || request()->filled('busca')
        || request()->filled('status');

    $querySemStatus = collect(request()->query())->except(['status', 'page'])->all();
    $querySemPage = collect(request()->query())->except(['page'])->all();

    $questoesPayload = $questoes->getCollection()->mapWithKeys(fn ($q) => [
        $q->id => [
            'id'                => $q->id,
            'conhecimento_id'   => $q->conhecimento_id,
            'banca_id'          => $q->banca_id,
            'ano'               => $q->ano,
            'orgao'             => $q->orgao,
            'gabarito'          => strtoupper((string) $q->gabarito),
            'dificuldade'       => $q->dificuldade?->value ?? 'MEDIO',
            'causa_erro_padrao' => $q->causa_erro_padrao?->value ?? 'LACUNA_TEORICA',
            'enunciado'         => $q->enunciado,
            'alternativas'      => $q->alternativas,
            'comentario'        => $q->comentario,
            'update_url'        => route('questoes.update', $q),
        ],
    ]);
@endphp

<div class="space-y-6">
    <!-- Cabeçalho -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Gerenciar Questões</h1>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Cadastre, importe e organize seu acervo por tópico e banca.</p>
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
            <a href="{{ route('pratica.index') }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg font-semibold bg-emerald-600 hover:bg-emerald-700 text-white transition shadow-sm">
                <i data-lucide="play" class="w-3.5 h-3.5"></i>
                <span>Ir praticar</span>
            </a>
        </div>
    </div>

    @if (session('erro_questao'))
        <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 dark:bg-rose-500/15 dark:border-rose-500/30 dark:text-rose-300 text-sm">
            {{ session('erro_questao') }}
        </div>
    @endif

    <!-- Barra de Filtros -->
    <form id="form-filtro-questoes" method="GET" action="{{ route('questoes.index') }}"
        class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-4 shadow-sm space-y-3 text-xs">
        @if (request('status'))
            <input type="hidden" name="status" value="{{ request('status') }}">
        @endif

        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <div class="md:col-span-5 space-y-1">
                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Buscar</label>
                <div class="relative">
                    <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="text" name="busca" value="{{ request('busca') }}" oninput="agendarBuscaQuestoes()" autocomplete="off"
                        placeholder="Enunciado ou comentário..."
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 pl-8 pr-3 py-2 text-xs focus:border-blue-500 outline-none">
                </div>
            </div>

            <div class="md:col-span-7 space-y-1">
                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Tópico</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <div class="relative">
                        <i data-lucide="search" class="w-3 h-3 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input type="text" id="filtro-barra-topico-busca" oninput="filtrarSelectQuestao('filtro-barra-topico-busca', 'filtro-barra-topico-select')"
                            placeholder="Pesquisar tópico..." autocomplete="off"
                            class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 pl-7 pr-2.5 py-2 text-xs focus:border-blue-500 outline-none">
                    </div>
                    <select name="conhecimento_id" id="filtro-barra-topico-select" onchange="this.form.submit()"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs focus:border-blue-500 outline-none">
                        <option value="">Todos os tópicos</option>
                        @foreach ($topicos ?? [] as $topico)
                            <option value="{{ $topico->id }}" @selected(request('conhecimento_id') == $topico->id)>
                                {{ $topico->pai?->titulo }} › {{ $topico->titulo }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            <div class="space-y-1">
                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Banca</label>
                <select name="banca_id" onchange="this.form.submit()"
                    class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs focus:border-blue-500 outline-none">
                    <option value="">Todas as bancas</option>
                    @foreach ($bancas ?? [] as $banca)
                        <option value="{{ $banca->id }}" @selected(request('banca_id') == $banca->id)>{{ $banca->nome }}</option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-1">
                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Ano</label>
                <select name="ano" onchange="this.form.submit()"
                    class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs font-mono focus:border-blue-500 outline-none">
                    <option value="">Todos os anos</option>
                    @foreach ($anosDisponiveis ?? [] as $anoItem)
                        <option value="{{ $anoItem }}" @selected((string) request('ano') === (string) $anoItem)>{{ $anoItem }}</option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-1">
                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Dificuldade</label>
                <select name="dificuldade" onchange="this.form.submit()"
                    class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs focus:border-blue-500 outline-none">
                    <option value="">Todas as dificuldades</option>
                    @foreach ($dificuldades ?? [] as $dif)
                        <option value="{{ $dif->value }}" @selected(request('dificuldade') === $dif->value)>{{ $dif->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-slate-100 dark:border-slate-800">
            <div class="flex flex-wrap items-center gap-3">
                <span id="questoes-total-count" class="font-mono text-[11px] text-slate-500 dark:text-slate-400">
                    Exibindo <strong class="text-slate-700 dark:text-slate-200">{{ $questoes->total() }}</strong> {{ $questoes->total() === 1 ? 'questão' : 'questões' }}
                </span>
                <button type="submit" class="px-2.5 py-1 rounded-md bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-medium transition">
                    Filtrar
                </button>
                @if ($temFiltroAtivo)
                    <a href="{{ route('questoes.index') }}" class="text-rose-600 dark:text-rose-400 hover:underline font-medium">
                        Limpar filtros
                    </a>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <a href="{{ route('questoes.index', $querySemStatus) }}"
                   class="px-3 py-1.5 rounded-lg border font-medium transition {{ !request('status') ? 'bg-slate-900 text-white border-slate-900 dark:bg-slate-700 dark:border-slate-600' : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                    Todas
                </a>
                <a href="{{ route('questoes.index', array_merge($querySemPage, ['status' => 'nao_resolvidas'])) }}"
                   class="px-3 py-1.5 rounded-lg border font-medium transition {{ request('status') === 'nao_resolvidas' ? 'bg-blue-600 text-white border-blue-600' : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                    Não resolvidas
                </a>
                <a href="{{ route('questoes.index', array_merge($querySemPage, ['status' => 'erradas'])) }}"
                   class="px-3 py-1.5 rounded-lg border font-medium transition {{ request('status') === 'erradas' ? 'bg-rose-600 text-white border-rose-600' : 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                    Erradas
                </a>
            </div>
        </div>
    </form>

    <!-- Lista de Questões -->
    <div id="questoes-resultados-container" class="space-y-3.5">
        <script type="application/json" id="questoes-payload-json">@json($questoesPayload)</script>
        @forelse ($questoes as $questao)
            @php
                $enunciadoLongo = mb_strlen((string) $questao->enunciado) > 220 || substr_count((string) $questao->enunciado, "\n") >= 3;
            @endphp
            <article class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-4 sm:p-5 shadow-sm space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                        <span class="truncate">
                            {{ $questao->conhecimento?->pai?->titulo }} › <strong class="text-slate-700 dark:text-slate-200">{{ $questao->conhecimento?->titulo }}</strong>
                        </span>
                        @if ($questao->dificuldade)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $questao->dificuldade->badgeClasses() }}">
                                {{ $questao->dificuldade->label() }}
                            </span>
                        @endif
                        @if ($questao->causa_erro_padrao)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $questao->causa_erro_padrao->badgeClasses() }}">
                                {{ $questao->causa_erro_padrao->label() }}
                            </span>
                        @endif
                    </div>
                    <span class="font-mono shrink-0">
                        {{ $questao->banca?->nome ?? 'Banca não informada' }}
                        @if($questao->orgao) · {{ $questao->orgao }} @endif
                        @if($questao->ano) ({{ $questao->ano }}) @endif
                    </span>
                </div>

                <div class="space-y-1">
                    <p id="questao-enunciado-{{ $questao->id }}" class="text-sm text-slate-900 dark:text-slate-100 leading-relaxed whitespace-pre-line {{ $enunciadoLongo ? 'line-clamp-3' : '' }}">
                        {{ $questao->enunciado }}
                    </p>
                    @if ($enunciadoLongo)
                        <button type="button" onclick="alternarEnunciadoQuestao({{ $questao->id }}, this)"
                            class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                            Expandir enunciado
                        </button>
                    @endif
                </div>

                @if ($questao->imagem_path)
                    <div class="rounded-lg border border-slate-200 dark:border-slate-800 p-2 bg-slate-50 dark:bg-slate-950 max-w-xl">
                        <img src="{{ asset('storage/' . $questao->imagem_path) }}" alt="Diagrama da questão" class="rounded max-h-72 object-contain">
                    </div>
                @endif

                <details class="group rounded-lg border border-slate-200 dark:border-slate-800">
                    <summary class="cursor-pointer list-none px-3 py-2 flex items-center justify-between text-xs font-semibold text-slate-600 dark:text-slate-300">
                        <span>Pré-visualizar alternativas e gabarito</span>
                        <span class="transition group-open:rotate-180" aria-hidden="true">⌄</span>
                    </summary>
                    <div class="px-3 pb-3 space-y-2 border-t border-slate-100 dark:border-slate-800 pt-2">
                        @foreach ($questao->alternativas as $letra => $texto)
                            <p class="text-xs {{ strtoupper($letra) === strtoupper($questao->gabarito) ? 'font-semibold text-emerald-700 dark:text-emerald-300' : 'text-slate-600 dark:text-slate-300' }}">
                                <span class="font-mono">{{ $letra }}.</span> {{ $texto }}
                                @if (strtoupper($letra) === strtoupper($questao->gabarito)) <span class="ml-1">· gabarito</span> @endif
                            </p>
                        @endforeach

                        @if ($questao->comentario)
                            <div class="pt-2 mt-2 border-t border-slate-100 dark:border-slate-800 text-xs text-slate-700 dark:text-slate-300 leading-relaxed whitespace-pre-line">
                                <span class="font-semibold text-slate-900 dark:text-slate-100">Comentário:</span> {{ $questao->comentario }}
                            </div>
                        @endif
                    </div>
                </details>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <span class="text-xs text-slate-500 dark:text-slate-400">{{ $questao->vezes_resolvidas }} resoluções · {{ $questao->vezes_acertadas }} acertos</span>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" onclick="abrirEditarQuestao({{ $questao->id }})"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-medium transition">
                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i> Editar
                        </button>
                        <a href="{{ route('pratica.index', array_filter(['disciplina_id' => $questao->conhecimento_id, 'banca_id' => $questao->banca_id, 'ano' => $questao->ano])) }}"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition">
                            <i data-lucide="play" class="w-3.5 h-3.5"></i> Montar sessão com estes filtros
                        </a>
                    </div>
                </div>
            </article>
        @empty
            <div class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-10 text-center shadow-sm">
                <p class="text-sm text-slate-500 dark:text-slate-400">Nenhuma questão encontrada para este filtro.</p>
            </div>
        @endforelse

        <div>
            {{ $questoes->withQueryString()->links() }}
        </div>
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
                <div class="space-y-1.5">
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">Conhecimento</label>
                    <input type="text" id="nova-questao-filtro-topico" oninput="filtrarSelectQuestao('nova-questao-filtro-topico', 'nova-questao-conhecimento')"
                        placeholder="Filtrar tópico ou disciplina..." autocomplete="off"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-2.5 py-1.5 text-xs focus:border-blue-500 outline-none">
                    <select name="conhecimento_id" id="nova-questao-conhecimento" required
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 outline-none">
                        <option value="" disabled @selected(!request('conhecimento_id'))>Selecione o tópico...</option>
                        @foreach ($topicos ?? [] as $topico)
                            <option value="{{ $topico->id }}" @selected(request('conhecimento_id') == $topico->id)>
                                {{ $topico->pai?->titulo }} › {{ $topico->titulo }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-3 gap-2 self-end">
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

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Órgão (opcional)</label>
                    <input type="text" name="orgao" placeholder="Ex: Pref. Boa Viagem" maxlength="120"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs focus:border-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Dificuldade</label>
                    <select name="dificuldade"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs focus:border-blue-500 outline-none">
                        @foreach ($dificuldades ?? [] as $dif)
                            <option value="{{ $dif->value }}" @selected($dif->value === 'MEDIO')>{{ $dif->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Causa padrão</label>
                    <select name="causa_erro_padrao"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs focus:border-blue-500 outline-none">
                        @foreach ($causasErro ?? [] as $causa)
                            <option value="{{ $causa->value }}" @selected($causa->value === 'LACUNA_TEORICA')>{{ $causa->label() }}</option>
                        @endforeach
                    </select>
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

<!-- Modal: Editar Questão -->
<div id="modal-editar-questao"
    onclick="if (event.target === this) fecharModaisQuestao()"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4 overflow-y-auto">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-2xl w-full p-6 space-y-4 shadow-xl my-8">
        <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
            <h3 class="font-bold text-base text-slate-900 dark:text-slate-100">Editar Questão</h3>
            <button type="button" onclick="fecharModaisQuestao()" aria-label="Fechar"
                class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 transition">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form id="form-editar-questao" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">Conhecimento</label>
                    <input type="text" id="editar-questao-filtro-topico" oninput="filtrarSelectQuestao('editar-questao-filtro-topico', 'editar-questao-conhecimento')"
                        placeholder="Filtrar tópico ou disciplina..." autocomplete="off"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-2.5 py-1.5 text-xs focus:border-blue-500 outline-none">
                    <select name="conhecimento_id" id="editar-questao-conhecimento" required
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 outline-none">
                        @foreach ($topicos ?? [] as $topico)
                            <option value="{{ $topico->id }}">
                                {{ $topico->pai?->titulo }} › {{ $topico->titulo }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-3 gap-2 self-end">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Banca</label>
                        <select name="banca_id" id="editar-questao-banca"
                            class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-2 py-2 text-sm focus:border-blue-500 outline-none">
                            <option value="">Geral</option>
                            @foreach ($bancas ?? [] as $banca)
                                <option value="{{ $banca->id }}">{{ $banca->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Ano</label>
                        <input type="number" name="ano" id="editar-questao-ano"
                            class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-2.5 py-2 text-sm font-mono focus:border-blue-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Gabarito</label>
                        <select name="gabarito" id="editar-questao-gabarito" required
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

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Órgão (opcional)</label>
                    <input type="text" name="orgao" id="editar-questao-orgao" maxlength="120"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs focus:border-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Dificuldade</label>
                    <select name="dificuldade" id="editar-questao-dificuldade"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs focus:border-blue-500 outline-none">
                        @foreach ($dificuldades ?? [] as $dif)
                            <option value="{{ $dif->value }}">{{ $dif->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Causa padrão</label>
                    <select name="causa_erro_padrao" id="editar-questao-causa"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs focus:border-blue-500 outline-none">
                        @foreach ($causasErro ?? [] as $causa)
                            <option value="{{ $causa->value }}">{{ $causa->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Enunciado</label>
                <textarea name="enunciado" id="editar-questao-enunciado" rows="3" required
                    class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 outline-none"></textarea>
            </div>

            <div class="space-y-2">
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">Alternativas</label>
                @foreach (['A', 'B', 'C', 'D', 'E'] as $letra)
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 flex items-center justify-center font-mono text-xs font-bold shrink-0">{{ $letra }}</span>
                        <input type="text" name="alternativas[{{ $letra }}]" id="editar-questao-alt-{{ $letra }}" {{ in_array($letra, ['A', 'B']) ? 'required' : '' }}
                            class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-1.5 text-sm focus:border-blue-500 outline-none">
                    </div>
                @endforeach
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">Comentário / Conceito-Chave (opcional)</label>
                <textarea name="comentario" id="editar-questao-comentario" rows="2"
                    class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 outline-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                <button type="button" onclick="fecharModaisQuestao()" class="px-4 py-2 rounded-lg text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">Cancelar</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition shadow-sm">Salvar Alterações</button>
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
                <div class="space-y-1.5">
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">Conhecimento de destino</label>
                    <input type="text" id="importar-questao-filtro-topico" oninput="filtrarSelectQuestao('importar-questao-filtro-topico', 'importar-questao-conhecimento')"
                        placeholder="Filtrar tópico ou disciplina..." autocomplete="off"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-2.5 py-1.5 text-xs focus:border-blue-500 outline-none">
                    <select name="conhecimento_id" id="importar-questao-conhecimento" required
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 outline-none">
                        <option value="" disabled @selected(!request('conhecimento_id'))>Selecione o tópico...</option>
                        @foreach ($topicos ?? [] as $topico)
                            <option value="{{ $topico->id }}" @selected(request('conhecimento_id') == $topico->id)>
                                {{ $topico->pai?->titulo }} › {{ $topico->titulo }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="self-end">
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
                <div class="flex items-center justify-between gap-2 mb-1">
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">Payload JSON</label>
                    <span id="json-questoes-status" class="text-[11px] font-mono text-slate-400"></span>
                </div>
                <textarea name="payload_json" id="importar-questoes-json-textarea" oninput="validarJsonQuestoesLote()" rows="7" required
                    placeholder='[{"enunciado": "Qual cláusula filtra grupos?", "alternativas": {"A": "WHERE", "B": "HAVING"}, "gabarito": "B", "comentario": "HAVING filtra após GROUP BY"}]'
                    class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs font-mono focus:border-blue-500 outline-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                <button type="button" onclick="fecharModaisQuestao()" class="px-4 py-2 rounded-lg text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">Cancelar</button>
                <button type="submit" id="btn-importar-questoes-lote" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition shadow-sm">Importar Lote</button>
            </div>
        </form>
    </div>
</div>

<script>
    const QUESTOES_SELECT_CACHE = {};
    let questoesBuscaTimer = null;

    function normalizarTextoQuestao(str) {
        return String(str || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    }

    function obterQuestoesMap() {
        const el = document.getElementById('questoes-payload-json');
        if (!el) return {};
        try {
            return JSON.parse(el.textContent || '{}');
        } catch (e) {
            return {};
        }
    }

    function agendarBuscaQuestoes() {
        clearTimeout(questoesBuscaTimer);
        questoesBuscaTimer = setTimeout(async () => {
            const form = document.getElementById('form-filtro-questoes');
            if (!form) return;
            const params = new URLSearchParams(new FormData(form));
            const url = `${form.action}?${params.toString()}`;
            try {
                const resp = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (!resp.ok) return;
                const html = await resp.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const novo = doc.getElementById('questoes-resultados-container');
                const atual = document.getElementById('questoes-resultados-container');
                if (novo && atual) {
                    atual.innerHTML = novo.innerHTML;
                    const novoCount = doc.getElementById('questoes-total-count');
                    const atualCount = document.getElementById('questoes-total-count');
                    if (novoCount && atualCount) atualCount.innerHTML = novoCount.innerHTML;
                    window.history.replaceState({}, '', url);
                    if (window.lucide) lucide.createIcons();
                }
            } catch (e) {}
        }, 220);
    }

    function filtrarSelectQuestao(inputId, selectId) {
        const select = document.getElementById(selectId);
        if (!select) return;
        if (!QUESTOES_SELECT_CACHE[selectId]) {
            QUESTOES_SELECT_CACHE[selectId] = [...select.options].map(opt => ({
                value: opt.value,
                text: opt.textContent,
                disabled: opt.disabled,
            }));
        }
        const termo = normalizarTextoQuestao(document.getElementById(inputId)?.value).trim();
        const valorAtual = select.value;
        const todas = QUESTOES_SELECT_CACHE[selectId];
        const filtradas = todas.filter(opt => opt.disabled || opt.value === '' || !termo || normalizarTextoQuestao(opt.text).includes(termo));

        select.innerHTML = '';
        for (const opt of filtradas) {
            const optionEl = document.createElement('option');
            optionEl.value = opt.value;
            optionEl.textContent = opt.text;
            optionEl.disabled = opt.disabled;
            select.appendChild(optionEl);
        }
        if ([...select.options].some(opt => opt.value === valorAtual)) {
            select.value = valorAtual;
        }
    }

    function alternarEnunciadoQuestao(id, btn) {
        const p = document.getElementById('questao-enunciado-' + id);
        if (!p) return;
        const recolhido = p.classList.toggle('line-clamp-3');
        btn.textContent = recolhido ? 'Expandir enunciado' : 'Recolher enunciado';
    }

    function abrirModalQuestao(id) {
        fecharModaisQuestao();
        const el = document.getElementById(id);
        el.classList.remove('hidden');
        el.classList.add('flex');
    }

    function abrirEditarQuestao(questaoId) {
        const q = obterQuestoesMap()[questaoId];
        if (!q) return;

        const filtro = document.getElementById('editar-questao-filtro-topico');
        if (filtro) {
            filtro.value = '';
            filtrarSelectQuestao('editar-questao-filtro-topico', 'editar-questao-conhecimento');
        }

        document.getElementById('form-editar-questao').action = q.update_url;
        document.getElementById('editar-questao-conhecimento').value = String(q.conhecimento_id || '');
        document.getElementById('editar-questao-banca').value = q.banca_id ? String(q.banca_id) : '';
        document.getElementById('editar-questao-ano').value = q.ano || '';
        document.getElementById('editar-questao-orgao').value = q.orgao || '';
        document.getElementById('editar-questao-gabarito').value = q.gabarito || 'A';
        document.getElementById('editar-questao-dificuldade').value = q.dificuldade || 'MEDIO';
        document.getElementById('editar-questao-causa').value = q.causa_erro_padrao || 'LACUNA_TEORICA';
        document.getElementById('editar-questao-enunciado').value = q.enunciado || '';
        document.getElementById('editar-questao-comentario').value = q.comentario || '';

        ['A', 'B', 'C', 'D', 'E'].forEach(letra => {
            const input = document.getElementById('editar-questao-alt-' + letra);
            if (input) input.value = (q.alternativas && q.alternativas[letra]) ? q.alternativas[letra] : '';
        });

        abrirModalQuestao('modal-editar-questao');
    }

    function validarJsonQuestoesLote() {
        const textarea = document.getElementById('importar-questoes-json-textarea');
        const status = document.getElementById('json-questoes-status');
        if (!textarea || !status) return;

        const texto = textarea.value.trim();
        if (!texto) {
            status.textContent = '';
            return;
        }

        try {
            const parsed = JSON.parse(texto);
            if (!Array.isArray(parsed)) {
                status.textContent = 'O JSON deve ser um array [...]';
                status.className = 'text-[11px] font-mono text-rose-600 dark:text-rose-400';
                return;
            }
            const validas = parsed.filter(item =>
                item && typeof item === 'object' && item.enunciado && item.alternativas && item.gabarito
            ).length;

            if (validas === 0) {
                status.textContent = 'Nenhuma questão válida detectada';
                status.className = 'text-[11px] font-mono text-amber-600 dark:text-amber-400';
            } else {
                status.textContent = `JSON válido · ${validas} ${validas === 1 ? 'questão válida' : 'questões válidas'}`;
                status.className = 'text-[11px] font-mono text-emerald-600 dark:text-emerald-400';
            }
        } catch (e) {
            status.textContent = 'JSON inválido';
            status.className = 'text-[11px] font-mono text-rose-600 dark:text-rose-400';
        }
    }

    function fecharModaisQuestao() {
        ['modal-nova-questao', 'modal-editar-questao', 'modal-importar-json'].forEach(id => {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.add('hidden');
            el.classList.remove('flex');
        });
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
