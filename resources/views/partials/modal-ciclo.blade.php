@php
    $disciplinasCiclo = \App\Models\Conhecimento::whereNull('parent_id')->orderBy('titulo')->get();
    $topicosCiclo = \App\Models\Conhecimento::with('pai')->whereNotNull('parent_id')->orderBy('titulo')->get();
@endphp

<div id="modal-ciclo"
    onclick="if (event.target === this) fecharModalCiclo()"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4 overflow-y-auto">
    <div
        class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-3xl w-full p-6 space-y-5 shadow-xl my-8">
        <!-- Cabeçalho -->
        <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
            <div>
                <h3 class="font-bold text-base text-slate-900 dark:text-slate-100">Configurar Ciclo de Estudos</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">Defina a ordem da fila circular e a meta em minutos
                    de cada bloco</p>
            </div>
            <button type="button" onclick="fecharModalCiclo()" aria-label="Fechar"
                class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 transition">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <!-- Blocos Existentes -->
        <!-- Blocos Existentes -->
        <div class="space-y-2.5 max-h-[55vh] overflow-y-auto pr-1">
            @forelse ($cicloBlocos->sortBy('ordem') as $bloco)
                <div
                    class="flex flex-wrap sm:flex-nowrap items-center gap-2 p-3 rounded-xl border border-slate-200/90 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/50">
                    <form action="{{ route('ciclo.update', $bloco->id) }}" method="POST"
                        class="flex flex-wrap sm:flex-nowrap items-center gap-2 flex-1 min-w-0">
                        @csrf
                        @method('PATCH')

                        <div class="w-16 shrink-0">
                            <label class="block text-[10px] uppercase font-mono text-slate-400 mb-0.5">Ordem</label>
                            <input type="number" name="ordem" value="{{ $bloco->ordem }}" min="1" required
                                class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 px-2 py-1.5 text-xs font-mono text-center focus:border-blue-500 outline-none">
                        </div>

                        <div class="flex-1 min-w-[180px]">
                            <label class="block text-[10px] uppercase font-mono text-slate-400 mb-0.5">Disciplina /
                                Tópico</label>
                            <select name="conhecimento_id" required
                                class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 px-2.5 py-1.5 text-xs focus:border-blue-500 outline-none">
                                <optgroup label="Disciplinas (Áreas)">
                                    @foreach ($disciplinasCiclo as $disc)
                                        <option value="{{ $disc->id }}" @selected($bloco->conhecimento_id == $disc->id)>
                                            {{ $disc->titulo }}</option>
                                    @endforeach
                                </optgroup>
                                <optgroup label="Tópicos Específicos">
                                    @foreach ($topicosCiclo as $top)
                                        <option value="{{ $top->id }}" @selected($bloco->conhecimento_id == $top->id)>
                                            {{ $top->pai?->titulo }} › {{ $top->titulo }}</option>
                                    @endforeach
                                </optgroup>
                            </select>
                        </div>

                        <div class="w-24 shrink-0">
                            <label class="block text-[10px] uppercase font-mono text-slate-400 mb-0.5">Meta
                                (min)</label>
                            <input type="number" name="minutos_meta" value="{{ $bloco->minutos_meta }}" min="10"
                                max="600" step="5" required
                                class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 px-2 py-1.5 text-xs font-mono focus:border-blue-500 outline-none">
                        </div>

                        <div class="pt-4 shrink-0">
                            <button type="submit"
                                class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 dark:bg-blue-600 dark:hover:bg-blue-500 text-white text-xs font-semibold transition">
                                Salvar
                            </button>
                        </div>
                    </form>

                    <form action="{{ route('ciclo.destroy', $bloco->id) }}" method="POST" class="pt-4 shrink-0">
                        @csrf
                        @method('DELETE')
                        <button type="submit" title="Remover bloco"
                            class="p-1.5 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 dark:border-rose-900/50 dark:text-rose-400 dark:hover:bg-rose-950/40 transition">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                    </form>
                </div>
            @empty
                <p class="text-xs text-slate-500 dark:text-slate-400 py-2">Nenhum bloco cadastrado ainda.</p>
            @endforelse
        </div>

        <!-- Adicionar Novo Bloco -->
        <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-3">
            <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Adicionar Novo
                Bloco à Fila</h4>
            <form action="{{ route('ciclo.store') }}" method="POST"
                class="flex flex-wrap sm:flex-nowrap items-end gap-2.5">
                @csrf
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Disciplina ou
                        Tópico</label>
                    <select name="conhecimento_id" required
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs focus:border-blue-500 outline-none">
                        <option value="" disabled selected>Selecione a disciplina ou tópico...</option>
                        <optgroup label="Disciplinas (Áreas)">
                            @foreach ($disciplinasCiclo as $disc)
                                <option value="{{ $disc->id }}">{{ $disc->titulo }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Tópicos Específicos">
                            @foreach ($topicosCiclo as $top)
                                <option value="{{ $top->id }}">{{ $top->pai?->titulo }} › {{ $top->titulo }}
                                </option>
                            @endforeach
                        </optgroup>
                    </select>
                </div>

                <div class="w-28 shrink-0">
                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Meta (min)</label>
                    <input type="number" name="minutos_meta" value="60" min="10" max="600"
                        step="5" required
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs font-mono focus:border-blue-500 outline-none">
                </div>

                <button type="submit"
                    class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition shrink-0">
                    + Adicionar
                </button>
            </form>
        </div>

        <!-- Rodapé: Reiniciar Volta + Fechar -->
        <div
            class="pt-4 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
            <form action="{{ route('ciclo.reiniciar') }}" method="POST"
                onsubmit="return confirm('Zerar os minutos feitos de todos os blocos da volta atual?')">
                @csrf
                <button type="submit"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-amber-200 text-amber-700 hover:bg-amber-50 dark:border-amber-500/30 dark:text-amber-300 dark:hover:bg-amber-500/10 text-xs font-medium transition">
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    <span>Reiniciar Volta Atual</span>
                </button>
            </form>

            <button type="button" onclick="fecharModalCiclo()"
                class="px-4 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 text-xs font-medium transition">
                Concluir
            </button>
        </div>
    </div>
</div>

<script>
    function abrirModalCiclo() {
        const modal = document.getElementById('modal-ciclo');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function fecharModalCiclo() {
        const modal = document.getElementById('modal-ciclo');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>
