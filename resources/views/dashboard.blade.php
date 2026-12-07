@extends('layouts.app')

@section('content')
    @php
        $totalMinMeta = $cicloBlocos->sum('minutos_meta');
        $totalMinFeitos = $cicloBlocos->sum(fn($b) => min($b->minutos_meta, $b->minutos_feitos));
        $cicloPct = $totalMinMeta > 0 ? min(100, (int) round(($totalMinFeitos / $totalMinMeta) * 100)) : 0;
    @endphp

    <div class="space-y-6">
        <!-- Cabeçalho -->
        @php
            $horaAtual = now()->hour;
            $saudacao = $horaAtual < 12 ? 'Bom dia' : ($horaAtual < 18 ? 'Boa tarde' : 'Boa noite');
        @endphp
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 capitalize">
                    {{ now()->locale('pt_BR')->translatedFormat('l, d \d\e F') }}
                </p>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 dark:text-slate-100 mt-0.5">
                    {{ $saudacao }}, Mario
                </h1>
            </div>
            <div class="flex flex-wrap items-center gap-3 text-sm">
                <div
                    class="inline-flex items-center gap-2 bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-lg px-3 py-1.5 shadow-sm">
                    <i data-lucide="calendar" class="w-4 h-4 text-slate-400 dark:text-slate-500"></i>
                    <span class="text-xs text-slate-500 dark:text-slate-400">Prova em</span>
                    <span
                        class="font-mono font-bold text-slate-900 dark:text-amber-400">{{ $resumo['dias_para_prova'] ?? '-' }}
                        dias</span>
                </div>
                <div
                    class="inline-flex items-center gap-2 bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-lg px-3 py-1.5 shadow-sm">
                    <i data-lucide="clock" class="w-4 h-4 text-slate-400 dark:text-slate-500"></i>
                    <span class="text-xs text-slate-500 dark:text-slate-400">Estudado hoje</span>
                    <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ $resumo['minutos_hoje'] }}
                        min</span>
                </div>
            </div>
        </div>

        <!-- Barra de Cobertura do Edital -->
        <section
            class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Cobertura do edital</h2>
                <span class="text-xs font-mono text-slate-500 dark:text-slate-400">{{ $resumo['total_itens'] }}
                    tópicos</span>
            </div>

            <div class="w-full h-2.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden flex gap-0.5">
                @if (($cobertura['NAO_INICIADO'] ?? 0) > 0)
                    <div style="width: {{ $cobertura['NAO_INICIADO'] }}%" class="bg-slate-200 dark:bg-slate-700 h-full">
                    </div>
                @endif
                @if (($cobertura['ESTUDADO'] ?? 0) > 0)
                    <div style="width: {{ $cobertura['ESTUDADO'] }}%" class="bg-sky-400 dark:bg-sky-500 h-full"></div>
                @endif
                @if (($cobertura['REVISADO'] ?? 0) > 0)
                    <div style="width: {{ $cobertura['REVISADO'] }}%" class="bg-amber-400 dark:bg-amber-400 h-full"></div>
                @endif
                @if (($cobertura['CONSOLIDADO'] ?? 0) > 0)
                    <div style="width: {{ $cobertura['CONSOLIDADO'] }}%" class="bg-violet-400 dark:bg-violet-500 h-full">
                    </div>
                @endif
                @if (($cobertura['DOMINADO'] ?? 0) > 0)
                    <div style="width: {{ $cobertura['DOMINADO'] }}%" class="bg-emerald-400 dark:bg-emerald-500 h-full">
                    </div>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs text-slate-500 dark:text-slate-400">
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-slate-300 dark:bg-slate-600"></span>
                    Não Iniciado <strong
                        class="font-mono font-semibold text-slate-800 dark:text-slate-200">{{ $cobertura['NAO_INICIADO'] }}%</strong>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-sky-400 dark:bg-sky-500"></span>
                    Estudado <strong
                        class="font-mono font-semibold text-slate-800 dark:text-sky-400">{{ $cobertura['ESTUDADO'] }}%</strong>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                    Revisado <strong
                        class="font-mono font-semibold text-slate-800 dark:text-amber-400">{{ $cobertura['REVISADO'] }}%</strong>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-violet-400 dark:bg-violet-500"></span>
                    Consolidado <strong
                        class="font-mono font-semibold text-slate-800 dark:text-violet-400">{{ $cobertura['CONSOLIDADO'] }}%</strong>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 dark:bg-emerald-500"></span>
                    Dominado <strong
                        class="font-mono font-semibold text-slate-800 dark:text-emerald-400">{{ $cobertura['DOMINADO'] }}%</strong>
                </span>
            </div>
        </section>

        <!-- Ciclo de Estudos Ativo -->
        <section
            class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-semibold text-base text-slate-900 dark:text-slate-100">Ciclo de Estudos Ativo</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Volta contínua · <strong
                            class="font-semibold text-slate-700 dark:text-slate-200">{{ $cicloPct }}%</strong>
                        concluída
                    </p>
                </div>
                <button type="button" onclick="abrirModalCiclo()"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-700/80 transition">
                    <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5 text-slate-500 dark:text-slate-400"></i>
                    <span>Configurar Ciclo</span>
                </button>
            </div>

            <!-- Barra de progresso geral do ciclo -->
            <div class="w-full h-1.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                <div style="width: {{ $cicloPct }}%"
                    class="h-full bg-blue-600 dark:bg-blue-500 rounded-full transition-all duration-300"></div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
                @forelse ($cicloBlocos as $bloco)
                    @php
                        $isAtual = $blocoAtual && $blocoAtual->id === $bloco->id;
                        $pct = min(100, (int) round(($bloco->minutos_feitos / max(1, $bloco->minutos_meta)) * 100));
                        $faltam = max(0, $bloco->minutos_meta - $bloco->minutos_feitos);
                    @endphp
                    <div
                        class="flex flex-col justify-between rounded-xl p-4 transition {{ $isAtual ? 'bg-white border-2 border-blue-500 shadow-sm dark:bg-blue-950/20 dark:border-blue-500/80' : ($bloco->concluido_na_volta ? 'bg-slate-50/70 border border-slate-200/90 dark:bg-slate-950/50 dark:border-slate-800' : 'bg-white border border-slate-200/90 dark:bg-slate-950/50 dark:border-slate-800') }}">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-2.5">
                                <span
                                    class="text-[11px] font-mono font-semibold uppercase tracking-wider {{ $isAtual ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}">
                                    Bloco {{ $bloco->ordem }}
                                </span>
                                @if ($bloco->concluido_na_volta)
                                    <span
                                        class="inline-flex items-center gap-1 text-[11px] font-medium px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/80 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30">
                                        <span>Concluído</span>
                                        <i data-lucide="check" class="w-3 h-3"></i>
                                    </span>
                                @elseif ($isAtual)
                                    <span
                                        class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-blue-600 text-white">
                                        Bloco Atual
                                    </span>
                                @else
                                    <span
                                        class="text-[11px] font-medium px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                        Na fila
                                    </span>
                                @endif
                            </div>

                            <p class="text-sm font-semibold text-slate-900 dark:text-slate-100 leading-snug line-clamp-2">
                                {{ $bloco->conhecimento?->titulo }}
                            </p>
                        </div>

                        <div class="mt-3.5 space-y-2">
                            <div class="w-full h-1.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                                <div style="width: {{ $pct }}%"
                                    class="h-full rounded-full {{ $bloco->concluido_na_volta ? 'bg-emerald-500' : 'bg-blue-600 dark:bg-blue-500' }}">
                                </div>
                            </div>

                            <div class="flex items-center justify-between text-xs">
                                <span
                                    class="font-mono text-slate-500 dark:text-slate-400">{{ $bloco->minutos_feitos }}/{{ $bloco->minutos_meta }}
                                    min</span>
                                @if ($isAtual && $faltam > 0)
                                    <span class="font-medium text-blue-600 dark:text-blue-400">Faltam {{ $faltam }}
                                        min</span>
                                @endif
                            </div>

                            @if ($isAtual)
                                @php
                                    $modoBloco = ($bloco->conhecimento?->intervalo_dias ?? 0) > 0 ? 'revisao' : 'estudo';
                                    $minutosBloco = $faltam > 0 ? $faltam : $bloco->minutos_meta;
                                    $tipoRapidoBloco = $modoBloco === 'revisao' ? 'REVISAO_ATIVA' : 'TEORIA';
                                @endphp
                                <div class="pt-1 space-y-1.5">
                                    <a href="{{ route('estudar.show', ['conhecimento' => $bloco->conhecimento_id, 'ciclo_bloco_id' => $bloco->id, 'minutos' => $minutosBloco, 'modo' => $modoBloco]) }}"
                                        class="w-full py-2 px-3 rounded-lg bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white text-xs font-semibold transition shadow-sm flex items-center justify-center gap-1.5">
                                        <i data-lucide="play" class="w-3.5 h-3.5"></i>
                                        <span>Entrar na Sala do Bloco</span>
                                    </a>
                                    <button type="button"
                                        onclick="abrirModalPratica({{ $bloco->conhecimento_id }}, '{{ $tipoRapidoBloco }}', {{ $bloco->id }})"
                                        class="w-full py-1.5 px-2.5 rounded-lg text-[11px] font-medium text-slate-500 hover:text-slate-800 hover:bg-slate-100 dark:text-slate-400 dark:hover:text-slate-200 dark:hover:bg-slate-800/70 transition">
                                        Registro rápido
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500 dark:text-slate-400 col-span-full py-2">Nenhum bloco configurado no
                        ciclo.</p>
                @endforelse
            </div>
        </section>

        <!-- Duas colunas inferiores: Revisões de hoje + Meta de estudo -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Revisões de hoje -->
            <section class="lg:col-span-7 xl:col-span-8 space-y-3.5">
                <div class="flex items-center justify-between px-0.5">
                    <h2 class="font-semibold text-base text-slate-900 dark:text-slate-100">Revisões de hoje</h2>
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
                        {{ $resumo['revisoes_hoje'] }} {{ $resumo['revisoes_hoje'] === 1 ? 'pendente' : 'pendentes' }}
                    </span>
                </div>

                <div class="space-y-3">
                    @forelse ($revisoesPendentes as $topico)
                        <article
                            class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-4 shadow-sm space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="space-y-0.5 min-w-0">
                                    <span class="text-xs text-slate-500 dark:text-slate-400 block truncate">
                                        {{ $topico->pai?->titulo }}
                                    </span>
                                    <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100 leading-snug">
                                        {{ $topico->titulo }}
                                    </h3>
                                </div>
                                <span
                                    class="text-[11px] font-medium px-2.5 py-0.5 rounded-full whitespace-nowrap shrink-0 {{ $topico->estado_dominio->badgeClasses() }}">
                                    {{ $topico->estado_dominio->label() }} (D{{ $topico->intervalo_dias }})
                                </span>
                            </div>

                            @if (($topico->total_questoes ?? 0) > 0 || ($topico->erros_pendentes_count ?? 0) > 0)
                                <div class="flex flex-wrap items-center gap-2">
                                    @if (($topico->total_questoes ?? 0) > 0)
                                        <span
                                            class="text-xs px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300 font-mono">
                                            Acerto: {{ $topico->taxaAcerto() }}%
                                        </span>
                                    @endif
                                    @if (($topico->erros_pendentes_count ?? 0) > 0)
                                        <span
                                            class="text-xs font-medium px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200/80 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30">
                                            {{ $topico->erros_pendentes_count }}
                                            {{ $topico->erros_pendentes_count === 1 ? 'erro pendente' : 'erros pendentes' }}
                                        </span>
                                    @endif
                                </div>
                            @endif

                            <div class="flex flex-wrap items-center gap-2 pt-0.5">
                                <a href="{{ route('estudar.show', ['conhecimento' => $topico->id, 'minutos' => 45, 'modo' => 'revisao']) }}"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white text-xs font-semibold transition shadow-sm">
                                    <i data-lucide="play" class="w-3.5 h-3.5"></i>
                                    <span>Entrar na Sala (Revisão)</span>
                                </a>
                                <a href="{{ route('flashcards.revisar', ['conhecimento_id' => $topico->id]) }}"
                                    class="px-3.5 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700/80 dark:text-slate-200 dark:border-slate-700 text-xs font-semibold transition">
                                    Flashcards ({{ $topico->flashcards_count ?? 0 }})
                                </a>
                                <button type="button" onclick="abrirModalPratica({{ $topico->id }}, 'REVISAO_ATIVA')"
                                    class="px-3 py-2 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 dark:text-slate-400 dark:hover:text-slate-200 dark:hover:bg-slate-800 text-xs font-medium transition">
                                    Registro rápido
                                </button>
                            </div>
                        </article>
                    @empty
                        <div
                            class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-6 text-center shadow-sm">
                            <p class="text-sm text-slate-500 dark:text-slate-400">Nenhuma revisão atrasada para hoje.</p>
                        </div>
                    @endforelse
                </div>
            </section>

            <!-- Meta de estudo -->
            <section class="lg:col-span-5 xl:col-span-4 space-y-3.5">
                <div class="flex items-center justify-between px-0.5">
                    <h2 class="font-semibold text-base text-slate-900 dark:text-slate-100">Meta de estudo</h2>
                    <span class="text-xs text-slate-500 dark:text-slate-400">Próximos tópicos</span>
                </div>

                <div class="space-y-3">
                    @forelse ($metasHoje as $item)
                        <article
                            class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-4 shadow-sm space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100 leading-snug">
                                        {{ $item->conhecimento?->titulo }}
                                    </h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                        {{ $item->conhecimento?->pai?->titulo }}@if ($item->data_planejada)
                                            · {{ $item->data_planejada->format('d/m') }}
                                        @endif
                                    </p>
                                </div>
                                <span
                                    class="text-xs font-medium text-amber-600 dark:text-amber-400 whitespace-nowrap shrink-0">
                                    Peso {{ $item->peso }}/5
                                </span>
                            </div>

                            <a href="{{ route('estudar.show', ['conhecimento' => $item->conhecimento_id, 'modo' => 'estudo']) }}"
                                class="block text-center w-full py-2 px-3 rounded-lg border border-blue-200 text-blue-600 hover:bg-blue-50 dark:border-blue-500/40 dark:text-blue-400 dark:hover:bg-blue-500/15 text-xs font-semibold transition">
                                Entrar na Sala (D0)
                            </a>
                        </article>
                    @empty
                        <div
                            class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-6 text-center shadow-sm">
                            <p class="text-sm text-slate-500 dark:text-slate-400">Todos os tópicos do edital já foram
                                iniciados.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
    @include('partials.modal-ciclo')
@endsection
