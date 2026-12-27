<div id="modal-nome" role="dialog" aria-modal="true" aria-label="Definir nome do estudante" tabindex="-1" onclick="if (event.target === this) fecharModalNome()"
    class="fixed inset-0 z-50 {{ $nomeEstudante ? 'hidden' : 'flex' }} items-center justify-center bg-black/55 backdrop-blur-sm p-4">
    <div class="elevated-surface rounded-2xl max-w-md w-full p-6 space-y-4">
        <div>
            <h3 class="font-bold text-base text-[var(--text-primary)]">Como você quer ser chamado?</h3>
            <p class="text-xs text-[var(--text-secondary)] mt-1">Esse nome aparece na saudação da dashboard e fica salvo neste banco.</p>
        </div>
        <form action="{{ route('configuracoes.nome') }}" method="POST" class="space-y-4">
            @csrf
            <input type="text" name="nome" value="{{ old('nome', $nomeEstudante) }}" required minlength="2" maxlength="80" autofocus
                class="input-token w-full rounded-lg px-3 py-2 text-sm"
                placeholder="Ex.: Mario">
            <div class="flex justify-end gap-2">
                @if ($nomeEstudante)
                    <button type="button" onclick="fecharModalNome()" class="px-4 py-2 rounded-lg text-xs font-medium text-[var(--text-secondary)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-surface-hover)] theme-transition">Cancelar</button>
                @endif
                <button type="submit" class="btn-primary-token px-4 py-2 rounded-lg text-xs font-semibold">Salvar nome</button>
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
