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
                    {{ $saudacao }}, Mario
                </h1>
            </div>

            <div class="flex items-center gap-4 text-xs text-slate-500 dark:text-slate-400">
                <span>Prova em <strong class="font-mono text-slate-900 dark:text-amber-400">{{ $resumo['dias_para_prova'] ?? '-' }}d</strong></span>
                <span class="text-slate-300 dark:text-slate-700">·</span>
                <span>Hoje <strong class="font-mono text-emerald-600 dark:text-emerald-400">{{ $resumo['minutos_hoje'] }} min</strong></span>
            </div>
        </div>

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

        <!-- Ciclo de Estudos Ativo -->
        <section
            class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <h2 class="font-semibold text-base text-slate-900 dark:text-slate-100">Ciclo de Estudos</h2>
                    <span class="text-xs font-mono text-slate-500 dark:text-slate-400">{{ $cicloPct }}% da volta</span>
                </div>
                <button type="button" onclick="abrirModalCiclo()"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-700/80 transition">
                    <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5 text-slate-400"></i>
                    <span>Configurar Ciclo</span>
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
                @forelse ($cicloBlocos as $bloco)
                    @php
                        $isAtual = $blocoAtual && $blocoAtual->id === $bloco->id;
                        $pct = min(100, (int) round(($bloco->minutos_feitos / max(1, $bloco->minutos_meta)) * 100));
                        $faltam = max(0, $bloco->minutos_meta - $bloco->minutos_feitos);
                    @endphp
                    <div
                        class="flex flex-col justify-between rounded-xl p-4 transition {{ $isAtual ? 'bg-white border-2 border-blue-500 shadow-sm dark:bg-blue-950/20 dark:border-blue-500/80' : 'bg-slate-50/50 border border-slate-200/80 dark:bg-slate-950/40 dark:border-slate-800' }}">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span
                                    class="text-[11px] font-mono font-semibold {{ $isAtual ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}">
                                    #{{ $bloco->ordem }}
                                </span>
                                @if ($bloco->concluido_na_volta)
                                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500"></i>
                                @elseif ($isAtual)
                                    <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-blue-600 text-white">
                                        Atual
                                    </span>
                                @else
                                    <span class="text-[11px] font-mono text-slate-400 dark:text-slate-500">
                                        {{ $bloco->minutos_feitos }}/{{ $bloco->minutos_meta }}m
                                    </span>
                                @endif
                            </div>

                            <p class="text-sm font-semibold text-slate-900 dark:text-slate-100 leading-snug line-clamp-2">
                                {{ $bloco->conhecimento?->titulo }}
                            </p>
                        </div>

                        <div class="mt-3 space-y-2.5">
                            @if ($isAtual || $bloco->minutos_feitos > 0)
                                <div class="w-full h-1 bg-slate-200/70 dark:bg-slate-800 rounded-full overflow-hidden">
                                    <div style="width: {{ $pct }}%"
                                        class="h-full rounded-full {{ $bloco->concluido_na_volta ? 'bg-emerald-500' : 'bg-blue-600 dark:bg-blue-500' }}">
                                    </div>
                                </div>
                            @endif

                            @if ($isAtual)
                                @php
                                    $modoBloco = ($bloco->conhecimento?->intervalo_dias ?? 0) > 0 ? 'revisao' : 'estudo';
                                    $minutosBloco = $faltam > 0 ? $faltam : $bloco->minutos_meta;
                                    $tipoRapidoBloco = $modoBloco === 'revisao' ? 'REVISAO_ATIVA' : 'TEORIA';
                                @endphp
                                <div class="flex items-center justify-between text-[11px] font-mono text-slate-500 dark:text-slate-400">
                                    <span>{{ $bloco->minutos_feitos }}/{{ $bloco->minutos_meta }} min</span>
                                    @if ($faltam > 0)
                                        <span class="text-blue-600 dark:text-blue-400">Faltam {{ $faltam }}m</span>
                                    @endif
                                </div>
                                <div class="space-y-1">
                                    <a href="{{ route('estudar.show', ['conhecimento' => $bloco->conhecimento_id, 'ciclo_bloco_id' => $bloco->id, 'minutos' => $minutosBloco, 'modo' => $modoBloco]) }}"
                                        class="w-full py-2 px-3 rounded-lg bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white text-xs font-semibold transition shadow-sm flex items-center justify-center gap-1.5">
                                        <i data-lucide="play" class="w-3.5 h-3.5"></i>
                                        <span>Entrar na Sala do Bloco</span>
                                    </a>
                                    <button type="button"
                                        onclick="abrirModalPratica({{ $bloco->conhecimento_id }}, '{{ $tipoRapidoBloco }}', {{ $bloco->id }})"
                                        class="w-full py-1 text-[11px] text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 transition">
                                        Registro rápido
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500 dark:text-slate-400 col-span-full py-2">
                        Nenhum bloco configurado no ciclo.
                    </p>
                @endforelse
            </div>
        </section>

        <!-- Duas colunas inferiores: Revisões de hoje + Meta de estudo -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Revisões de hoje -->
            <section class="lg:col-span-7 xl:col-span-8 space-y-3">
                <div class="flex items-center justify-between px-0.5">
                    <h2 class="font-semibold text-base text-slate-900 dark:text-slate-100">Revisões de hoje</h2>
                    <span class="text-xs font-mono text-slate-500 dark:text-slate-400">
                        {{ $resumo['revisoes_hoje'] }}
                    </span>
                </div>

                <div class="space-y-2.5">
                    @forelse ($revisoesPendentes as $topico)
                        <article
                            class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
                            <div class="space-y-1 min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs text-slate-500 dark:text-slate-400 truncate">
                                        {{ $topico->pai?->titulo }}
                                    </span>
                                    <span class="text-[11px] font-medium px-2 py-0.5 rounded-full {{ $topico->estado_dominio->badgeClasses() }}">
                                        D{{ $topico->intervalo_dias }}
                                    </span>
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
                    @forelse ($metasHoje as $item)
                        <article
                            class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-4 shadow-sm space-y-3">
                            <div class="min-w-0">
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    {{ $item->conhecimento?->pai?->titulo }}@if ($item->data_planejada) · {{ $item->data_planejada->format('d/m') }}@endif
                                </p>
                                <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100 leading-snug mt-0.5">
                                    {{ $item->conhecimento?->titulo }}
                                </h3>
                            </div>

                            <a href="{{ route('estudar.show', ['conhecimento' => $item->conhecimento_id, 'modo' => 'estudo']) }}"
                                class="block text-center w-full py-2 px-3 rounded-lg border border-blue-200 text-blue-600 hover:bg-blue-50 dark:border-blue-500/40 dark:text-blue-400 dark:hover:bg-blue-500/15 text-xs font-semibold transition">
                                Entrar na Sala
                            </a>
                        </article>
                    @empty
                        <div
                            class="bg-white border border-slate-200/90 dark:bg-slate-900 dark:border-slate-800 rounded-xl p-6 text-center shadow-sm">
                            <p class="text-sm text-slate-500 dark:text-slate-400">Todos os tópicos já foram iniciados.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
    @include('partials.modal-ciclo')
@endsection
