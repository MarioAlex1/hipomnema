@extends('layouts.app')
@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-slate-100">Cronograma</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">Conteúdo novo e revisão espaçada na mesma linha do tempo.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="alternarTodosBlocosCronograma()"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 dark:border-slate-700 transition">
                <i data-lucide="fold-horizontal" class="w-3.5 h-3.5"></i>
                <span id="cronograma-toggle-all-label">Recolher tudo</span>
            </button>
            <form method="GET">
                <select name="disciplina_id" onchange="this.form.submit()" class="rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 px-3 py-2 text-xs font-medium focus:border-blue-500 outline-none">
                    <option value="">Todas as disciplinas</option>
                    @foreach($disciplinas as $disciplina)
                        <option value="{{ $disciplina->id }}" @selected($disciplinaId === $disciplina->id)>{{ $disciplina->titulo }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>
    @if($objetivo)
        <form method="POST" action="{{ route('cronograma.objetivo.update') }}" class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900 space-y-3">
            @csrf @method('PATCH')
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Prova e distribuição</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Defina a data da prova, a margem final só para revisões e a estratégia da agenda.</p>
                </div>
                <button class="rounded-lg bg-blue-600 hover:bg-blue-700 px-3.5 py-2 text-xs font-semibold text-white transition">Salvar prova</button>
            </div>
            <div class="flex flex-wrap items-end gap-3">
                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Data da prova
                    <input type="date" name="data_prova" value="{{ $objetivo->data_prova?->format('Y-m-d') }}"
                        class="mt-1 block rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs font-mono focus:border-blue-500 outline-none">
                </label>
                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Margem final (dias)
                    <input type="number" min="0" max="90" name="dias_margem_revisao_final" value="{{ $objetivo->dias_margem_revisao_final ?? 10 }}"
                        class="mt-1 block w-28 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs font-mono focus:border-blue-500 outline-none">
                </label>
                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                    Distribuição
                    <select name="estrategia"
                        class="mt-1 block rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs font-medium focus:border-blue-500 outline-none">
                        <option value="equilibrada">Equilibrada por peso e ordem</option>
                        <option value="alternar_disciplinas">Alternar disciplinas</option>
                    </select>
                </label>
            </div>
            @php
                $ultimoDiaNovo = $objetivo->data_prova?->copy()->subDays(max(0, (int) ($objetivo->dias_margem_revisao_final ?? 10)) + 1);
                $naMargemFinal = $ultimoDiaNovo && today()->gt($ultimoDiaNovo);
            @endphp
            @if ($naMargemFinal)
                <div class="rounded-lg border border-amber-200 bg-amber-50/80 px-3.5 py-2.5 text-xs text-amber-800 dark:border-amber-800/70 dark:bg-amber-950/30 dark:text-amber-300">
                    Você já está na margem final de revisão antes da prova ({{ $objetivo->data_prova->format('d/m/Y') }}). Conteúdos novos ficam pausados na agenda automática para priorizar revisões.
                </div>
            @endif
        </form>
    @endif

    @php
        $nomesDiasSemana = [0 => 'Dom', 1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb'];
    @endphp
    <form method="POST" action="{{ route('cronograma.rotina.update') }}" class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900 space-y-3">
        @csrf @method('PATCH')
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Rotina semanal (flexível)</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Escolha entre conteúdo novo, revisão e prática ou dia livre para cada dia da semana.</p>
            </div>
            <button class="rounded-lg bg-slate-800 hover:bg-slate-900 dark:bg-slate-700 dark:hover:bg-slate-600 px-3.5 py-2 text-xs font-semibold text-white transition">Salvar rotina</button>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2">
            @foreach ($nomesDiasSemana as $diaNumero => $diaNome)
                @php $modoDia = ($rotinaSemanal[$diaNumero] ?? 'novo_e_revisao'); @endphp
                <label class="rounded-lg border p-2.5 text-xs space-y-1.5 {{ $modoDia === 'dia_livre' ? 'border-emerald-300 bg-emerald-50/50 dark:border-emerald-800/70 dark:bg-emerald-950/20' : ($modoDia === 'somente_revisao' ? 'border-amber-300 bg-amber-50/50 dark:border-amber-800/70 dark:bg-amber-950/20' : 'border-slate-200 bg-slate-50/60 dark:border-slate-800 dark:bg-slate-950/50') }}">
                    <span class="block font-semibold text-slate-800 dark:text-slate-200">{{ $diaNome }}</span>
                    <select name="dias[{{ $diaNumero }}]" class="w-full rounded-md border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1 text-[11px] text-slate-700 dark:text-slate-200">
                        <option value="novo_e_revisao" @selected($modoDia === 'novo_e_revisao')>Novo + Revisão</option>
                        <option value="somente_revisao" @selected($modoDia === 'somente_revisao')>Só revisão e prática</option>
                        <option value="dia_livre" @selected($modoDia === 'dia_livre')>Dia livre</option>
                    </select>
                </label>
            @endforeach
        </div>
    </form>

    @if($atrasadas->isNotEmpty())
        <section class="rounded-xl border border-rose-200 bg-rose-50/70 p-4 dark:border-rose-900 dark:bg-rose-950/20" data-cronograma-sec="atrasadas">
            <button type="button" onclick="toggleBlocoCronograma('atrasadas')"
                class="w-full flex items-center justify-between gap-2 text-left">
                <h2 class="font-semibold text-rose-700 dark:text-rose-300 flex items-center gap-2">
                    <i data-lucide="chevron-down" data-cronograma-chevron="atrasadas" class="w-4 h-4 shrink-0 transition-transform duration-150"></i>
                    <span>Revisões atrasadas ({{ $atrasadas->count() }})</span>
                </h2>
            </button>
            <div data-cronograma-body="atrasadas" class="mt-3 grid gap-2 md:grid-cols-2">
                @foreach($atrasadas as $entrada) @include('cronograma._item', ['entrada' => $entrada, 'mostrarData' => true]) @endforeach
            </div>
        </section>
    @endif
    @foreach($porDia as $data => $entradas)
        @php
            $carbonDia = \Illuminate\Support\Carbon::parse($data);
            $nomeDiaSemana = ucfirst($carbonDia->locale('pt_BR')->dayName);
            $modoRotinaDia = $rotinaSemanal[$carbonDia->dayOfWeek] ?? 'novo_e_revisao';
            $ehSomenteRevisaoDia = $modoRotinaDia === 'somente_revisao';
            $ehDiaLivre = $modoRotinaDia === 'dia_livre';
            $tituloDia = $carbonDia->isToday()
                ? "Hoje · {$nomeDiaSemana}"
                : ($carbonDia->isTomorrow()
                    ? "Amanhã · {$nomeDiaSemana}"
                    : $nomeDiaSemana);
            $dataFormatada = $carbonDia->format('d/m/Y');
            $chaveDia = "dia-{$data}";
        @endphp
        <section class="space-y-2 rounded-xl border border-slate-200/80 dark:border-slate-800/80 bg-white/70 dark:bg-slate-900/50 p-3.5" data-cronograma-sec="{{ $chaveDia }}">
            <button type="button" onclick="toggleBlocoCronograma('{{ $chaveDia }}')"
                class="w-full flex items-center justify-between gap-3 text-left">
                <div class="flex flex-wrap items-center gap-2 min-w-0">
                    <i data-lucide="chevron-down" data-cronograma-chevron="{{ $chaveDia }}" class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-150"></i>
                    <h2 class="font-semibold text-slate-800 dark:text-slate-200">{{ $tituloDia }}</h2>
                    <span class="rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 px-2 py-0.5 text-[10px] font-mono">{{ count($entradas) }}</span>
                    @if ($ehSomenteRevisaoDia)
                        <span class="rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 px-2 py-0.5 text-[10px] font-semibold">Só revisão e prática</span>
                    @elseif ($ehDiaLivre)
                        <span class="rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 px-2 py-0.5 text-[10px] font-semibold">Dia livre</span>
                    @endif
                </div>
                <span class="text-xs font-mono text-slate-500 dark:text-slate-400 shrink-0">{{ $dataFormatada }}</span>
            </button>
            <div data-cronograma-body="{{ $chaveDia }}" class="grid gap-2 md:grid-cols-2">
                @foreach($entradas as $entrada) @include('cronograma._item', ['entrada' => $entrada, 'mostrarData' => false]) @endforeach
            </div>
        </section>
    @endforeach
    @if($porDia->isEmpty() && $atrasadas->isEmpty())<p class="rounded-xl border border-slate-200 p-5 text-sm text-slate-500">Nenhum conteúdo ou revisão para os filtros selecionados.</p>@endif
</div>

<script>
    const CRONOGRAMA_STORAGE_KEY = 'hipomnema_cronograma_recolhidos_v1';

    function carregarRecolhidosCronograma() {
        try {
            const raw = localStorage.getItem(CRONOGRAMA_STORAGE_KEY);
            if (raw !== null) {
                const arr = JSON.parse(raw);
                if (Array.isArray(arr)) return new Set(arr.map(String));
            }
        } catch (e) {}
        return new Set();
    }

    function salvarRecolhidosCronograma(set) {
        try {
            localStorage.setItem(CRONOGRAMA_STORAGE_KEY, JSON.stringify(Array.from(set)));
        } catch (e) {}
    }

    const cronogramaRecolhidos = carregarRecolhidosCronograma();

    function aplicarEstadoCronograma() {
        const secoes = document.querySelectorAll('[data-cronograma-sec]');
        let total = 0;
        let recolhidosVisiveis = 0;

        secoes.forEach(sec => {
            const chave = sec.dataset.cronogramaSec;
            total++;
            const recolhido = cronogramaRecolhidos.has(chave);
            if (recolhido) recolhidosVisiveis++;

            const body = sec.querySelector(`[data-cronograma-body="${chave}"]`);
            const chevron = sec.querySelector(`[data-cronograma-chevron="${chave}"]`);

            if (body) body.classList.toggle('hidden', recolhido);
            if (chevron) chevron.classList.toggle('-rotate-90', recolhido);
        });

        const labelAll = document.getElementById('cronograma-toggle-all-label');
        if (labelAll) {
            labelAll.textContent = total > 0 && recolhidosVisiveis === total ? 'Expandir tudo' : 'Recolher tudo';
        }
    }

    function toggleBlocoCronograma(chave) {
        if (cronogramaRecolhidos.has(chave)) {
            cronogramaRecolhidos.delete(chave);
        } else {
            cronogramaRecolhidos.add(chave);
        }
        salvarRecolhidosCronograma(cronogramaRecolhidos);
        aplicarEstadoCronograma();
    }

    function alternarTodosBlocosCronograma() {
        const secoes = Array.from(document.querySelectorAll('[data-cronograma-sec]')).map(el => el.dataset.cronogramaSec);
        const todosRecolhidos = secoes.length > 0 && secoes.every(chave => cronogramaRecolhidos.has(chave));

        if (todosRecolhidos) {
            secoes.forEach(chave => cronogramaRecolhidos.delete(chave));
        } else {
            secoes.forEach(chave => cronogramaRecolhidos.add(chave));
        }
        salvarRecolhidosCronograma(cronogramaRecolhidos);
        aplicarEstadoCronograma();
    }

    aplicarEstadoCronograma();
</script>
@endsection
