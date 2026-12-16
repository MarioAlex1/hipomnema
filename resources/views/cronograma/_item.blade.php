@php
    $obj = $entrada['obj'];
    $errosCount = (int) ($entrada['saude']['erros'] ?? 0);
    $mostrarData = $mostrarData ?? false;
@endphp
<article class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900 flex flex-col justify-between gap-3">
    <div class="space-y-1.5">
        <div class="flex items-center justify-between gap-2">
            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ str_contains($entrada['tipo'], 'Revisão') ? 'bg-violet-50 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300' : 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300' }}">
                {{ $entrada['tipo'] }}
            </span>
            @if ($mostrarData)
                <span class="text-xs font-mono text-slate-500 dark:text-slate-400">{{ $entrada['data']->format('d/m/Y') }}</span>
            @else
                <span class="text-[11px] font-mono font-semibold px-2 py-0.5 rounded-full {{ $obj->estado_dominio->badgeClasses() }}">
                    D{{ $obj->intervalo_dias }}
                </span>
            @endif
        </div>

        @if ($obj->pai)
            <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $obj->pai->titulo }}</p>
        @endif

        <a class="block text-sm font-semibold text-slate-900 dark:text-slate-100 hover:text-blue-600 dark:hover:text-blue-400 transition leading-snug"
            href="{{ route('estudar.show', $obj) }}">
            {{ $obj->titulo }}
        </a>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-slate-100 dark:border-slate-800/80">
        <div class="flex flex-wrap gap-1 text-[10px]">
            <span class="rounded-full bg-slate-100 text-slate-600 px-2 py-0.5 dark:bg-slate-800 dark:text-slate-300">
                Questões: {{ $obj->questoes->count() }} cad. / {{ $obj->total_questoes }} res.
            </span>
            <span class="rounded-full px-2 py-0.5 {{ $errosCount > 0 ? 'bg-rose-50 text-rose-700 font-semibold dark:bg-rose-500/15 dark:text-rose-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }}">
                {{ $errosCount }} erro(s)
            </span>
            <span class="rounded-full bg-slate-100 text-slate-600 px-2 py-0.5 font-mono dark:bg-slate-800 dark:text-slate-300">
                Intervalo: D{{ $obj->intervalo_dias }}
            </span>
        </div>

        <a href="{{ route('estudar.show', $obj) }}"
            class="text-[11px] font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 shrink-0 transition">
            Abrir sala →
        </a>
    </div>
</article>
