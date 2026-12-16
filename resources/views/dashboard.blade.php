@extends('layouts.app')

@section('content')
    @php
        $totalMinMeta = $cicloBlocos->sum('minutos_meta');
        $totalMinFeitos = $cicloBlocos->sum(fn($b) => min($b->minutos_meta, $b->minutos_feitos));
        $cicloPct = $totalMinMeta > 0 ? min(100, (int) round(($totalMinFeitos / $totalMinMeta) * 100)) : 0;

        $horaAtual = now()->hour;
        $saudacao = $horaAtual < 12 ? 'Bom dia' : ($horaAtual < 18 ? 'Boa tarde' : 'Boa noite');
        $coresCobertura = [
            'NAO_INICIADO' => 'bg-slate-300 dark:bg-slate-700',
            'ESTUDADO'     => 'bg-sky-400 dark:bg-sky-500',
            'REVISADO'     => 'bg-amber-400 dark:bg-amber-400',
            'CONSOLIDADO'  => 'bg-violet-400 dark:bg-violet-500',
            'DOMINADO'     => 'bg-emerald-400 dark:bg-emerald-500',
        ];
    @endphp

    <div class="space-y-6">
        <!-- Cabeçalho -->
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs text-slate-500 dark:text-slate-400 capitalize">
                    {{ now()->locale('pt_BR')->translatedFormat('l, d \d\e F') }}
                </p>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 mt-0.5">
                    {{ $saudacao }}, {{ $nomeEstudante ?? 'estudante' }}
                </h1>
            </div>

            <button type="button" onclick="abrirModalNome()"
                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 text-[11px] font-semibold transition">
                <i data-lucide="user-round-cog" class="w-3.5 h-3.5"></i>
                {{ $nomeEstudante ? 'Editar nome' : 'Definir meu nome' }}
            </button>

            <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 dark:text-slate-400">
                @if($objetivo)
                    <form action="{{ route('cronograma.objetivo.update') }}" method="POST" class="flex flex-wrap items-end gap-1.5 rounded-lg border border-slate-200 bg-white px-2 py-1.5 dark:border-slate-700 dark:bg-slate-900">
                        @csrf @method('PATCH')
                        <label class="text-[10px] font-semibold">Prova<input type="date" name="data_prova" value="{{ $objetivo->data_prova?->format('Y-m-d') }}" class="ml-1 rounded border-slate-200 px-1 py-0.5 text-[10px] dark:bg-slate-950"></label>
                        <input type="hidden" name="dias_margem_revisao_final" value="{{ $objetivo->dias_margem_revisao_final ?? 10 }}">
                        <button class="rounded bg-slate-100 px-1.5 py-1 text-[10px] font-semibold hover:bg-blue-50 dark:bg-slate-800">Salvar data</button>
                    </form>
                @endif
                <!-- Seletor de Modo de Carga Diária -->
                <form action="{{ route('dashboard.modo-carga') }}" method="POST"
                    class="inline-flex items-center p-0.5 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700">
                    @csrf
                    <button type="submit" name="modo_carga" value="dia_livre"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold transition {{ ($modoCarga ?? 'dia_livre') === 'dia_livre' ? 'bg-white text-blue-600 shadow-sm dark:bg-slate-900 dark:text-blue-400' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' }}">
                        Manhã + Tarde · Ritmo Intenso
                    </button>
                    <button type="submit" name="modo_carga" value="dia_trabalho"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold transition {{ ($modoCarga ?? 'dia_livre') === 'dia_trabalho' ? 'bg-white text-amber-600 shadow-sm dark:bg-slate-900 dark:text-amber-400' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' }}">
                        Dia de Trabalho · Carga Reduzida
                    </button>
                </form>

                <span>
                    Prova em <strong class="font-mono text-slate-900 dark:text-amber-400">{{ $resumo['dias_para_prova'] ?? '-' }}d</strong>@if ($objetivo?->data_prova) <span class="font-mono text-slate-400">({{ $objetivo->data_prova->format('d/m') }})</span>@endif
                </span>
                <span class="text-slate-300 dark:text-slate-700">·</span>
                <span>Hoje <strong class="font-mono text-emerald-600 dark:text-emerald-400">{{ $resumo['minutos_hoje'] }} min</strong></span>
                @if (($sequenciaDias ?? 0) > 0)
                    <span class="text-slate-300 dark:text-slate-700">·</span>
                    <span><strong class="font-mono text-blue-600 dark:text-blue-400">{{ $sequenciaDias }}d</strong> seguidos</span>
                @endif
            </div>
        </div>

        <section id="sessoes-interrompidas" class="hidden rounded-2xl border border-amber-200 bg-amber-50/80 p-4 shadow-sm dark:border-amber-800/60 dark:bg-amber-950/25">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3 min-w-0">
                    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                        <i data-lucide="pause-circle" class="h-4 w-4"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-amber-900 dark:text-amber-200">Sessão em andamento</p>
                        <p class="text-xs text-amber-800/80 dark:text-amber-300/80">Você pode continuar de onde parou.</p>
                    </div>
                </div>
                <div id="sessoes-interrompidas-lista" class="flex w-full flex-col gap-2 sm:w-auto sm:min-w-[260px]"></div>
            </div>
        </section>

        <!-- Linha do tempo da semana (noção de dias e hoje) -->
        <section
            class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl px-5 py-4 shadow-sm space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-sm font-semibold text-slate-900 dark:text-slate-100">Ritmo da semana</span>
                @if (($atrasadosTotal ?? 0) > 0)
                    <span class="text-[11px] font-medium px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200/80 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30">
                        {{ $atrasadosTotal }} {{ $atrasadosTotal === 1 ? 'tópico atrasado' : 'tópicos atrasados' }} no cronograma
                    </span>
                @else
                    <span class="text-xs text-slate-400 dark:text-slate-500">Cronograma em dia</span>
                @endif
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2">
                @foreach ($semanaDias ?? [] as $dia)
                    <div
                        class="rounded-xl px-3 py-2.5 border transition {{ $dia['is_hoje'] ? 'border-2 border-blue-500 bg-blue-50/50 dark:bg-blue-950/25 dark:border-blue-500/80' : 'border-slate-200/80 bg-slate-50/50 dark:border-slate-800 dark:bg-slate-950/40' }}">
                        <div class="flex items-center justify-between gap-1">
                            <span class="text-[11px] font-semibold {{ $dia['is_hoje'] ? 'text-blue-600 dark:text-blue-400' : 'text-slate-500 dark:text-slate-400' }}">
                                {{ $dia['rotulo'] }}
                            </span>
                            <span class="text-[11px] font-mono {{ $dia['is_hoje'] ? 'text-blue-600 dark:text-blue-300 font-semibold' : 'text-slate-400 dark:text-slate-500' }}">
                                {{ $dia['data_fmt'] }}
                            </span>
                        </div>

                        <div class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] leading-tight">
                            @if ($dia['is_hoje'])
                                @if ($dia['minutos'] > 0)
                                    <span class="font-mono font-semibold text-emerald-600 dark:text-emerald-400">✓ {{ $dia['minutos'] }}m</span>
                                @endif
                                @if ($dia['somente_revisao'] ?? false)
                                    <span class="font-medium text-amber-600 dark:text-amber-400">
                                        {{ $resumo['revisoes_hoje'] > 0 ? $resumo['revisoes_hoje'] . ' rev · ' : '' }}Só rev./prática
                                    </span>
                                @elseif ($dia['pendentes'] > 0 || $resumo['revisoes_hoje'] > 0)
                                    <span class="text-slate-600 dark:text-slate-300 font-medium">
                                        @if ($dia['pendentes'] > 0)
                                            <span class="text-blue-600 dark:text-blue-400">{{ $dia['pendentes'] }} {{ $dia['pendentes'] === 1 ? 'tópico' : 'tópicos' }}</span>
                                        @endif
                                        @if ($dia['pendentes'] > 0 && $resumo['revisoes_hoje'] > 0)
                                            ·
                                        @endif
                                        @if ($resumo['revisoes_hoje'] > 0)
                                            <span class="text-amber-600 dark:text-amber-400">{{ $resumo['revisoes_hoje'] }} rev</span>
                                        @endif
                                    </span>
                                @elseif ($dia['minutos'] === 0)
                                    <span class="text-slate-500 dark:text-slate-400">Dia livre</span>
                                @endif
                            @elseif ($dia['is_passado'])
                                @if ($dia['minutos'] > 0)
                                    <span class="font-mono font-semibold text-emerald-600 dark:text-emerald-400">✓ {{ $dia['minutos'] }}m</span>
                                @elseif ($dia['concluidos'] > 0)
                                    <span class="text-emerald-600 dark:text-emerald-400 font-medium">✓ Feito</span>
                                @endif
                                @if ($dia['pendentes'] > 0)
                                    <span class="font-medium text-rose-600 dark:text-rose-400">{{ $dia['pendentes'] }} pend.</span>
                                @elseif ($dia['minutos'] === 0 && $dia['concluidos'] === 0)
                                    @if ($dia['somente_revisao'] ?? false)
                                        <span class="text-amber-600/80 dark:text-amber-400/80 font-medium">Só rev./prática</span>
                                    @else
                                        <span class="text-slate-400 dark:text-slate-600">—</span>
                                    @endif
                                @endif
                            @else
                                @if ($dia['somente_revisao'] ?? false)
                                    <span class="text-amber-600 dark:text-amber-400 font-medium">
                                        {{ ($dia['revisoes_dia'] ?? 0) > 0 ? $dia['revisoes_dia'] . ' rev · ' : '' }}Só rev./prática
                                    </span>
                                @elseif ($dia['total_dia'] > 0 && ($dia['revisoes_dia'] ?? 0) > 0)
                                    <span class="text-slate-600 dark:text-slate-300 font-medium">{{ $dia['total_dia'] }} tóp · {{ $dia['revisoes_dia'] }} rev</span>
                                @elseif ($dia['total_dia'] > 0)
                                    <span class="text-slate-600 dark:text-slate-300 font-medium">{{ $dia['total_dia'] }} {{ $dia['total_dia'] === 1 ? 'tópico' : 'tópicos' }}</span>
                                @elseif (($dia['revisoes_dia'] ?? 0) > 0)
                                    <span class="text-amber-600 dark:text-amber-400 font-medium">{{ $dia['revisoes_dia'] }} {{ $dia['revisoes_dia'] === 1 ? 'revisão' : 'revisões' }}</span>
                                @else
                                    <span class="text-slate-400 dark:text-slate-500">Livre</span>
                                @endif
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- Cobertura do edital -->
        <section
            class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl px-5 py-4 shadow-sm space-y-3">
            <div class="flex items-center justify-between gap-2">
                <span class="text-sm font-semibold text-slate-900 dark:text-slate-100">Cobertura do edital</span>
                <span class="text-xs font-mono text-slate-500 dark:text-slate-400">
                    {{ $totalTopicos }} {{ $totalTopicos === 1 ? 'tópico' : 'tópicos' }}
                </span>
            </div>

            <div class="w-full h-2.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden flex gap-0.5">
                @foreach ($cobertura as $chave => $item)
                    @if ($item['qtd'] > 0)
                        <div style="width: {{ $item['largura'] }}%"
                            class="{{ $coresCobertura[$chave] ?? 'bg-slate-300' }} h-full transition-all"
                            title="{{ $item['label'] }}: {{ $item['qtd'] }} ({{ $item['pct'] }}%)"></div>
                    @endif
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs text-slate-500 dark:text-slate-400">
                @foreach ($cobertura as $chave => $item)
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full {{ $coresCobertura[$chave] ?? 'bg-slate-300' }} shrink-0"></span>
                        <span>{{ $item['label'] }}</span>
                        <strong class="font-mono font-semibold text-slate-800 dark:text-slate-200">{{ $item['pct'] }}%</strong>
                    </span>
                @endforeach
            </div>
        </section>

        <section class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-xl border border-blue-200 bg-blue-50/60 p-4 dark:border-blue-900 dark:bg-blue-950/20"><p class="text-[11px] font-semibold uppercase tracking-wide text-blue-700 dark:text-blue-300">Cobertura do Edital</p><p class="mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ $metricas['cobertura'] ?? 0 }}</p><p class="text-xs text-slate-500">tópicos iniciados</p></div>
            <div class="rounded-xl border border-amber-200 bg-amber-50/60 p-4 dark:border-amber-900 dark:bg-amber-950/20"><p class="text-[11px] font-semibold uppercase tracking-wide text-amber-700 dark:text-amber-300">Evidência Real de Estudo</p><p class="mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ $metricas['evidencia'] ?? 0 }}</p><p class="text-xs text-slate-500">com interação registrada</p></div>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-4 dark:border-emerald-900 dark:bg-emerald-950/20"><p class="text-[11px] font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-300">Domínio Consolidado</p><p class="mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ $metricas['dominio'] ?? 0 }}</p><p class="text-xs text-slate-500">consolidado ou dominado</p></div>
        </section>

        <!-- Ciclo de Estudos Ativo -->
        @php
            $blocosConcluidos = $cicloBlocos->where('concluido_na_volta', true)->count();
        @endphp
        <section
            class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="space-y-1 flex-1 min-w-[220px]">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h2 class="font-semibold text-base text-slate-900 dark:text-slate-100">Ciclo de Estudos</h2>
                        <span class="text-xs font-mono text-slate-500 dark:text-slate-400">
                            {{ $cicloPct }}% da volta · {{ $blocosConcluidos }}/{{ $cicloBlocos->count() }} {{ $cicloBlocos->count() === 1 ? 'bloco' : 'blocos' }}
                        </span>
                    </div>
                    @if ($cicloBlocos->isNotEmpty())
                        <div class="w-full max-w-md h-1.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                            <div style="width: {{ $cicloPct }}%"
                                class="h-full rounded-full bg-blue-600 dark:bg-blue-500 transition-all"></div>
                        </div>
                    @endif
                </div>

                <button type="button" onclick="abrirModalCiclo()"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-700/80 transition">
                    <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5 text-slate-400"></i>
                    <span>Configurar Ciclo</span>
                </button>
            </div>

            @if ($cicloBlocos->isEmpty())
                <p class="text-sm text-slate-500 dark:text-slate-400 py-2">
                    Nenhum bloco configurado no ciclo. Clique em <strong>Configurar Ciclo</strong> para montar sua sequência.
                </p>
            @else
                @if ($blocoAtual)
                    @php
                        $pctAtual = min(100, (int) round(($blocoAtual->minutos_feitos / max(1, $blocoAtual->minutos_meta)) * 100));
                        $faltamAtual = max(0, $blocoAtual->minutos_meta - $blocoAtual->minutos_feitos);
                        $modoAtual = ($blocoAtual->conhecimento?->intervalo_dias ?? 0) > 0 ? 'revisao' : 'estudo';
                        $minutosAtual = $faltamAtual > 0 ? $faltamAtual : $blocoAtual->minutos_meta;
                        $tipoRapidoAtual = $modoAtual === 'revisao' ? 'REVISAO_ATIVA' : 'TEORIA';
                        $prazoAtual = ($itensCiclo ?? collect())->get($blocoAtual->conhecimento_id)?->prazoBadge();
                    @endphp
                    <div
                        class="rounded-xl border-2 border-blue-500/80 bg-blue-50/40 dark:bg-blue-950/20 dark:border-blue-500/70 p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="space-y-2 min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-blue-600 text-white">
                                    Bloco Atual · #{{ $blocoAtual->ordem }}
                                </span>
                                @if ($blocoAtual->conhecimento?->pai)
                                    <span class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ $blocoAtual->conhecimento->pai->titulo }}
                                    </span>
                                @endif
                                @if ($prazoAtual && $blocoAtual->conhecimento?->estado_dominio === \App\Enums\EstadoDominio::NAO_INICIADO)
                                    <span class="text-[11px] font-mono font-medium px-2 py-0.5 rounded-full {{ $prazoAtual['classes'] }}">
                                        {{ $prazoAtual['texto'] }}
                                    </span>
                                @endif
                                @if ($blocoAtual->conhecimento?->estado_dominio)
                                    <span class="text-[11px] font-medium px-2 py-0.5 rounded-full {{ $blocoAtual->conhecimento->estado_dominio->badgeClasses() }}">
                                        {{ $blocoAtual->conhecimento->estado_dominio->label() }} (D{{ $blocoAtual->conhecimento->intervalo_dias }})
                                    </span>
                                @endif
                            </div>

                            <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 leading-snug">
                                {{ $blocoAtual->conhecimento?->titulo }}
                            </h3>

                            <div class="flex items-center gap-3 max-w-md">
                                <div class="flex-1 h-1.5 bg-blue-100 dark:bg-slate-800 rounded-full overflow-hidden">
                                    <div style="width: {{ $pctAtual }}%"
                                        class="h-full rounded-full bg-blue-600 dark:bg-blue-500"></div>
                                </div>
                                <span class="text-[11px] font-mono text-slate-600 dark:text-slate-300 shrink-0">
                                    {{ $blocoAtual->minutos_feitos }}/{{ $blocoAtual->minutos_meta }} min
                                    @if ($faltamAtual > 0)
                                        · <strong class="text-blue-600 dark:text-blue-400">Faltam {{ $faltamAtual }}m</strong>
                                    @endif
                                </span>
                            </div>
                        </div>

                        <div class="flex flex-wrap md:flex-col items-stretch md:items-end gap-1.5 shrink-0">
                        <a href="{{ route('estudar.show', ['conhecimento' => $blocoAtual->conhecimento?->pai?->id ?? $blocoAtual->conhecimento_id, 'ciclo_bloco_id' => $blocoAtual->id, 'minutos' => $minutosAtual, 'modo' => $modoAtual]) }}"
                                class="py-2.5 px-4 rounded-lg bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white text-xs font-semibold transition shadow-sm flex items-center justify-center gap-1.5">
                                <i data-lucide="play" class="w-3.5 h-3.5"></i>
                                <span>Entrar na Sala do Bloco</span>
                            </a>
                            <button type="button"
                                onclick="abrirModalPratica({{ $blocoAtual->conhecimento_id }}, '{{ $tipoRapidoAtual }}', {{ $blocoAtual->id }})"
                                class="py-1 px-2 text-[11px] text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200 transition text-center">
                                Registro rápido
                            </button>
                            <form action="{{ route('ciclo.pular', $blocoAtual) }}" method="POST" onsubmit="return confirm('Pular este bloco e colocar outro conteúdo no lugar?')">@csrf<button class="py-1 px-2 text-[11px] text-slate-400 hover:text-amber-600">Pular e substituir</button></form>
                        </div>
                    </div>
                @endif

                @php
                    $outrosCiclos = $cicloBlocos->filter(fn ($bloco) => ! $blocoAtual || $bloco->id !== $blocoAtual->id);
                @endphp
                @if ($outrosCiclos->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                    @foreach ($outrosCiclos as $bloco)
                        @php
                            $isAtual = false;
                            $pct = min(100, (int) round(($bloco->minutos_feitos / max(1, $bloco->minutos_meta)) * 100));
                            $faltam = max(0, $bloco->minutos_meta - $bloco->minutos_feitos);
                            $modoBloco = ($bloco->conhecimento?->intervalo_dias ?? 0) > 0 ? 'revisao' : 'estudo';
                            $minutosBloco = $faltam > 0 ? $faltam : $bloco->minutos_meta;
                            $prazoBloco = ($itensCiclo ?? collect())->get($bloco->conhecimento_id)?->prazoBadge();
                        @endphp
                        <div
                            class="flex items-start justify-between gap-3 rounded-xl px-3.5 py-3 transition {{ $isAtual ? 'bg-blue-50/40 border border-blue-300 dark:bg-blue-950/15 dark:border-blue-500/40' : 'bg-slate-50/60 border border-slate-200/80 dark:bg-slate-950/40 dark:border-slate-800' }}">
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                    <span class="font-mono font-semibold {{ $isAtual ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}">
                                        #{{ $bloco->ordem }}
                                    </span>
                                    @if ($bloco->conhecimento?->pai)
                                        <span class="text-slate-400 dark:text-slate-500">· {{ $bloco->conhecimento->pai->titulo }}</span>
                                    @endif
                                    @if ($prazoBloco && $bloco->conhecimento?->estado_dominio === \App\Enums\EstadoDominio::NAO_INICIADO)
                                        <span class="font-mono font-medium px-1.5 py-0.5 rounded-full text-[10px] {{ $prazoBloco['classes'] }}">
                                            {{ $prazoBloco['texto'] }}
                                        </span>
                                    @endif
                                    @if ($bloco->concluido_na_volta)
                                        <span class="inline-flex items-center gap-0.5 text-emerald-600 dark:text-emerald-400 font-medium">
                                            <i data-lucide="check-circle-2" class="w-3 h-3"></i>
                                            <span>Feito</span>
                                        </span>
                                    @elseif ($isAtual)
                                        <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded-full bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300">
                                            Atual
                                        </span>
                                    @endif
                                </div>

                                <p class="text-xs font-semibold text-slate-900 dark:text-slate-100 leading-snug">
                                    {{ $bloco->conhecimento?->titulo }}
                                </p>

                                <div class="flex items-center gap-2 pt-0.5">
                                    <div class="w-20 h-1 bg-slate-200/80 dark:bg-slate-800 rounded-full overflow-hidden">
                                        <div style="width: {{ $pct }}%"
                                            class="h-full rounded-full {{ $bloco->concluido_na_volta ? 'bg-emerald-500' : 'bg-blue-600 dark:bg-blue-500' }}"></div>
                                    </div>
                                    <span class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
                                        {{ $bloco->minutos_feitos }}/{{ $bloco->minutos_meta }}m
                                    </span>
                                </div>
                            </div>

                            <a href="{{ route('estudar.show', ['conhecimento' => $bloco->conhecimento?->pai?->id ?? $bloco->conhecimento_id, 'ciclo_bloco_id' => $bloco->id, 'minutos' => $minutosBloco, 'modo' => $modoBloco]) }}"
                                title="Estudar este bloco"
                                class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-[11px] font-medium border border-slate-200 bg-white text-slate-600 hover:text-blue-600 hover:border-blue-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:text-blue-400 transition">
                                <i data-lucide="play" class="w-3 h-3"></i>
                                <span>Abrir</span>
                            </a>
                        </div>
                    @endforeach
                </div>
                @endif
            @endif
        </section>

        <!-- Duas colunas inferiores: Revisões de hoje + Meta de estudo -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Revisões de hoje -->
            <section class="lg:col-span-7 xl:col-span-8 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 px-0.5">
                    <div class="space-y-0.5">
                        <div class="flex items-center gap-2">
                            <h2 class="font-semibold text-base text-slate-900 dark:text-slate-100">Revisões de hoje</h2>
                            <span class="text-xs font-mono text-slate-500 dark:text-slate-400">
                                {{ $revisoesPendentes->count() }}/{{ $limiteRevisoes ?? 8 }}
                            </span>
                        </div>
                        @php
                            $nomeModo = ($modoCarga ?? 'dia_livre') === 'dia_trabalho' ? 'Dia de Trabalho' : 'Manhã + Tarde';
                            $subtituloRevisoes = $revisoesPendentes->count() . '/' . ($limiteRevisoes ?? 8);
                            if (($resumo['revisoes_redistribuidas'] ?? 0) > 0) {
                                $subtituloRevisoes .= ' · ' . $resumo['revisoes_redistribuidas'] . ' ' . (($modoCarga ?? 'dia_livre') === 'dia_trabalho' ? 'adiadas' : 'redistribuídas') . ' para os próximos dias';
                            }
                            $subtituloRevisoes .= ' · zera em ' . ($diasParaZerar ?? 1) . ' ' . (($diasParaZerar ?? 1) === 1 ? 'dia' : 'dias') . ' no modo ' . $nomeModo;
                        @endphp
                        <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
                            @if (($resumo['revisoes_hoje'] ?? 0) > 0)
                                {{ $subtituloRevisoes }}
                            @else
                                0 subtemas na fila · backlog zerado
                            @endif
                        </p>
                    </div>

                    @if (($resumo['revisoes_redistribuidas'] ?? 0) > 0)
                        <form action="{{ route('revisoes.redistribuir') }}" method="POST">
                            @csrf
                            <button type="submit"
                                title="Espalhar revisões acumuladas nos próximos dias conforme risco de esquecimento, peso e carga diária"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-white border border-slate-200 text-slate-700 hover:text-blue-600 hover:border-blue-300 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-200 dark:hover:text-blue-400 transition">
                                <i data-lucide="calendar-range" class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400"></i>
                                <span>Redistribuir</span>
                            </button>
                        </form>
                    @endif
                </div>

                <div class="space-y-2.5">
                    @forelse ($revisoesPendentes as $topico)
                        @php $revisaoBadge = $topico->revisaoBadge(); @endphp
                        <article
                            class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
                            <div class="space-y-1 min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if(isset($saudeTopicos[$topico->id]))
                                        <span class="text-[11px] font-medium px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">Saúde {{ $saudeTopicos[$topico->id]['score'] }} · {{ $saudeTopicos[$topico->id]['cobertura'] }}</span>
                                    @endif
                                    <span class="text-xs text-slate-500 dark:text-slate-400 truncate">
                                        {{ $topico->pai?->titulo }}
                                    </span>
                                    <span class="text-[11px] font-medium px-2 py-0.5 rounded-full {{ $topico->estado_dominio->badgeClasses() }}">
                                        D{{ $topico->intervalo_dias }}
                                    </span>
                                    @if ($revisaoBadge)
                                        <span class="text-[11px] font-mono font-medium px-2 py-0.5 rounded-full {{ $revisaoBadge['classes'] }}">
                                            {{ $revisaoBadge['texto'] }}
                                        </span>
                                    @endif
                                    @if (($topico->erros_pendentes_count ?? 0) > 0)
                                        <span class="text-[11px] font-medium text-rose-600 dark:text-rose-400">
                                            · {{ $topico->erros_pendentes_count }} {{ $topico->erros_pendentes_count === 1 ? 'erro' : 'erros' }}
                                        </span>
                                    @endif
                                </div>
                                <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100 leading-snug">
                                    {{ $topico->titulo }}
                                </h3>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <a href="{{ route('estudar.show', ['conhecimento' => $topico->id, 'minutos' => 45, 'modo' => 'revisao']) }}"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white text-xs font-semibold transition shadow-sm">
                                    <i data-lucide="play" class="w-3.5 h-3.5"></i>
                                    <span>Revisar</span>
                                </a>
                                <form action="{{ route('dashboard.adiar') }}" method="POST">@csrf<input type="hidden" name="conhecimento_id" value="{{ $topico->id }}"><button class="px-2 py-2 text-xs text-slate-400 hover:text-amber-600" title="Deixar para depois"><i data-lucide="arrow-down-wide-narrow" class="w-3.5 h-3.5"></i></button></form>
                                @if (($topico->flashcards_count ?? 0) > 0)
                                    <a href="{{ route('flashcards.revisar', ['conhecimento_id' => $topico->id]) }}"
                                        class="px-3 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700/80 dark:text-slate-200 dark:border-slate-700 text-xs font-medium transition">
                                        Cards ({{ $topico->flashcards_count }})
                                    </a>
                                @endif
                                <button type="button" onclick="abrirModalPratica({{ $topico->id }}, 'REVISAO_ATIVA')"
                                    class="px-2 py-2 text-xs text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 transition">
                                    Registro rápido
                                </button>
                            </div>
                        </article>
                    @empty
                        <div
                            class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-6 text-center shadow-sm">
                            <p class="text-sm text-slate-500 dark:text-slate-400">Nenhuma revisão pendente para hoje.</p>
                        </div>
                    @endforelse
                </div>
            </section>

            <!-- Próximos tópicos (D0) -->
            <section class="lg:col-span-5 xl:col-span-4 space-y-3">
                <div class="flex items-center justify-between px-0.5">
                    <h2 class="font-semibold text-base text-slate-900 dark:text-slate-100">Próximos tópicos</h2>
                    <span class="text-xs font-mono text-slate-500 dark:text-slate-400">D0</span>
                </div>

                <div class="space-y-2.5">
                    @if (($modoCarga ?? 'dia_livre') === 'dia_trabalho')
                        <div
                            class="bg-amber-50/70 border border-amber-200/80 dark:bg-amber-950/20 dark:border-amber-800/60 rounded-xl p-5 text-center shadow-sm space-y-1">
                            <p class="text-xs font-semibold text-amber-800 dark:text-amber-300">Modo Dia de Trabalho ativo</p>
                            <p class="text-xs text-amber-700/80 dark:text-amber-400/80">
                                Tópicos novos ocultados temporariamente para manter o foco nas 3 revisões críticas de hoje.
                            </p>
                        </div>
                    @elseif ($hojeSomenteRevisao ?? false)
                        <div
                            class="bg-amber-50/70 border border-amber-200/80 dark:bg-amber-950/20 dark:border-amber-800/60 rounded-xl p-5 text-center shadow-sm space-y-1.5">
                            <p class="text-xs font-semibold text-amber-800 dark:text-amber-300">Dia de revisão e prática</p>
                            <p class="text-xs text-amber-700/80 dark:text-amber-400/80">
                                Hoje está configurado para somente revisão e prática.
                                <a href="{{ route('cronograma.index') }}" class="underline font-semibold hover:text-amber-900 dark:hover:text-amber-200">Alterar no Cronograma</a>
                            </p>
                        </div>
                    @else
                        @forelse ($metasHoje as $item)
                            @php $prazoItem = $item->prazoBadge(); @endphp
                            <article
                                class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-4 shadow-sm space-y-3">
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-xs text-slate-500 dark:text-slate-400 truncate">
                                            {{ $item->conhecimento?->pai?->titulo }}
                                        </p>
                                        @if ($prazoItem)
                                            <span class="text-[10px] font-mono font-medium px-2 py-0.5 rounded-full {{ $prazoItem['classes'] }}">
                                                {{ $prazoItem['texto'] }}
                                            </span>
                                        @endif
                                    </div>
                                    <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100 leading-snug">
                                        {{ $item->conhecimento?->titulo }}
                                    </h3>
                                </div>

                                <div class="flex gap-2"><a href="{{ route('estudar.show', ['conhecimento' => $item->conhecimento_id, 'modo' => 'estudo']) }}"
                                    class="block text-center flex-1 py-2 px-3 rounded-lg border border-blue-200 text-blue-600 hover:bg-blue-50 dark:border-blue-500/40 dark:text-blue-400 dark:hover:bg-blue-500/15 text-xs font-semibold transition">Entrar na Sala</a>
                                    <form action="{{ route('dashboard.adiar') }}" method="POST">@csrf<input type="hidden" name="conhecimento_id" value="{{ $item->conhecimento_id }}"><button title="Deixar para depois" class="px-2 rounded-lg border text-slate-400 hover:text-amber-600"><i data-lucide="arrow-down-wide-narrow" class="w-3.5 h-3.5"></i></button></form></div>
                            </article>
                        @empty
                            <div
                                class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-6 text-center shadow-sm">
                                <p class="text-sm text-slate-500 dark:text-slate-400">Todos os tópicos já foram iniciados.</p>
                            </div>
                        @endforelse
                    @endif
                </div>
            </section>
        </div>
    </div>
    @include('partials.modal-ciclo')
    @include('partials.modal-nome', ['nomeEstudante' => $nomeEstudante])

    <script>
        (function () {
            const chave = 'hipomnema_interrupted_sessions';
            const bloco = document.getElementById('sessoes-interrompidas');
            const lista = document.getElementById('sessoes-interrompidas-lista');
            if (!bloco || !lista) return;

            let sessoes = {};
            try {
                sessoes = JSON.parse(localStorage.getItem(chave) || '{}');
            } catch (_) {
                sessoes = {};
            }

            const itens = Object.values(sessoes).filter(sessao => sessao && sessao.url && sessao.titulo);
            if (itens.length === 0) return;

            const formatarTempo = segundos => {
                const total = Math.max(0, Number(segundos) || 0);
                const horas = Math.floor(total / 3600);
                const minutos = Math.floor((total % 3600) / 60);
                const segundosRestantes = total % 60;
                return [horas, minutos, segundosRestantes].map((valor, indice) =>
                    indice === 0 ? String(valor).padStart(2, '0') : String(valor).padStart(2, '0')
                ).join(':');
            };

            itens.forEach(sessao => {
                const link = document.createElement('a');
                link.href = sessao.url;
                link.className = 'flex min-w-0 items-center justify-between gap-3 rounded-xl border border-amber-200 bg-white px-3 py-2 text-xs shadow-sm transition hover:border-amber-400 hover:bg-amber-50 dark:border-amber-800/60 dark:bg-slate-900 dark:hover:bg-amber-950/30';
                link.innerHTML = `<span class="min-w-0 truncate font-semibold text-slate-800 dark:text-slate-100">${String(sessao.titulo).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]))}</span><span class="shrink-0 font-mono text-amber-700 dark:text-amber-300">Continuar · ${formatarTempo(sessao.accumulated_seconds)}</span>`;
                lista.appendChild(link);
            });
            bloco.classList.remove('hidden');
        })();
    </script>
@endsection
