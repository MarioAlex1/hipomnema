<div id="modal-nome" onclick="if (event.target === this) fecharModalNome()"
    class="fixed inset-0 z-50 {{ $nomeEstudante ? 'hidden' : 'flex' }} items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl">
        <div>
            <h3 class="font-bold text-base text-slate-900 dark:text-slate-100">Como você quer ser chamado?</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Esse nome aparece na saudação da dashboard e fica salvo neste banco.</p>
        </div>
        <form action="{{ route('configuracoes.nome') }}" method="POST" class="space-y-4">
            @csrf
            <input type="text" name="nome" value="{{ old('nome', $nomeEstudante) }}" required minlength="2" maxlength="80" autofocus
                class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                placeholder="Ex.: Mario">
            <div class="flex justify-end gap-2">
                @if ($nomeEstudante)
                    <button type="button" onclick="fecharModalNome()" class="px-4 py-2 rounded-lg text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800">Cancelar</button>
                @endif
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold">Salvar nome</button>
            </div>
        </form>
    </div>
</div>

<script>
    function abrirModalNome() {
        const modal = document.getElementById('modal-nome');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.querySelector('input')?.focus();
    }

    function fecharModalNome() {
        const modal = document.getElementById('modal-nome');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>
