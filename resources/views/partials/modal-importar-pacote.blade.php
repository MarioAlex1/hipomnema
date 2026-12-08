<!-- Modal: Importar Pacote de Conteúdo (JSON) -->
<div id="modal-importar-pacote"
    onclick="if (event.target === this) fecharModalImportarPacote()"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4 overflow-y-auto">
    <div
        class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl max-w-2xl w-full p-6 space-y-4 shadow-xl my-8">
        <div class="flex items-start justify-between gap-4 border-b border-slate-200 dark:border-slate-800 pb-3.5">
            <div>
                <h3 class="font-bold text-base text-slate-900 dark:text-slate-100 flex items-center gap-2">
                    <i data-lucide="package-plus" class="w-4 h-4 text-blue-600 dark:text-blue-400"></i>
                    <span>Importar Pacote de Conteúdo (JSON)</span>
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Popule resumo, links de apoio, flashcards e questões de uma só vez em uma única transação.
                </p>
            </div>
            <button type="button" onclick="fecharModalImportarPacote()" aria-label="Fechar"
                class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 transition">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form action="{{ route('conhecimentos.importar-pacote') }}" method="POST" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                        Tópico de destino
                    </label>
                    <select name="conhecimento_id" id="pacote-conhecimento-id" required
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none">
                        <option value="" disabled selected>Selecione o tópico...</option>
                        @foreach ($topicos ?? [] as $topico)
                            <option value="{{ $topico->id }}" data-titulo="{{ $topico->titulo }}" data-area="{{ $topico->pai?->titulo }}">
                                {{ $topico->pai?->titulo }} › {{ $topico->titulo }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                        Banca padrão das questões
                    </label>
                    <select name="banca_id" id="pacote-banca-id"
                        class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 px-3 py-2 text-xs focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none">
                        <option value="">Geral / Sem banca</option>
                        @foreach ($bancas ?? [] as $banca)
                            <option value="{{ $banca->id }}" @selected(($objetivo?->banca_id ?? null) === $banca->id)>
                                {{ $banca->nome }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-50 dark:bg-slate-950/70 border border-slate-200/80 dark:border-slate-800 rounded-xl px-3.5 py-2.5">
                <div class="text-[11px] text-slate-500 dark:text-slate-400">
                    Gere o JSON com IA (<code class="font-mono text-slate-700 dark:text-slate-300">resumo [opcional], links, flashcards, questoes</code>). Sem resumo no JSON, suas anotações atuais são preservadas.
                </div>
                <button type="button" onclick="copiarPromptPacoteIA(this)"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 dark:border-slate-700 text-[11px] font-semibold transition shrink-0">
                    <i data-lucide="copy" class="w-3 h-3"></i>
                    <span>Copiar Prompt IA</span>
                </button>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                        Payload JSON do Pacote
                    </label>
                    <span id="pacote-json-status" class="text-[11px] font-mono text-slate-400"></span>
                </div>
                <textarea name="payload_json" id="pacote-payload-json" rows="9" required
                    oninput="validarJsonPacote()"
                    placeholder='{
  "resumo": "Pontos-chave e regras de prova...",
  "links": [
    { "titulo": "Documentação / Aula", "url": "https://exemplo.com/aula" }
  ],
  "flashcards": [
    { "pergunta": "Qual a diferença entre X e Y?", "resposta": "X faz ..., Y faz ..." }
  ],
  "questoes": [
    {
      "enunciado": "Sobre o tema X, assinale a correta:",
      "alternativas": { "A": "...", "B": "...", "C": "...", "D": "...", "E": "..." },
      "gabarito": "A",
      "comentario": "A alternativa A está correta porque...",
      "dificuldade": "MEDIO"
    }
  ]
}'
                    class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 p-3 text-xs font-mono leading-relaxed focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"></textarea>
            </div>

            <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300 cursor-pointer select-none">
                <input type="checkbox" name="substituir_resumo" value="1"
                    class="rounded border-slate-300 dark:border-slate-700 text-blue-600 focus:ring-blue-500">
                <span>Substituir resumo existente (se desmarcado, anexa ao final do resumo atual)</span>
            </label>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                <button type="button" onclick="fecharModalImportarPacote()"
                    class="px-4 py-2 rounded-lg text-xs font-medium text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800 transition">
                    Cancelar
                </button>
                <button type="submit"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 dark:hover:bg-blue-500 text-white text-xs font-semibold transition shadow-sm">
                    <i data-lucide="upload" class="w-3.5 h-3.5"></i>
                    <span>Importar Pacote Completo</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function abrirModalImportarPacote(conhecimentoId = null) {
        if (typeof fecharModais === 'function') fecharModais();
        const modal = document.getElementById('modal-importar-pacote');
        const select = document.getElementById('pacote-conhecimento-id');
        if (conhecimentoId && select) {
            select.value = String(conhecimentoId);
        }
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        if (window.lucide) lucide.createIcons();
    }

    function fecharModalImportarPacote() {
        const modal = document.getElementById('modal-importar-pacote');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function validarJsonPacote() {
        const textarea = document.getElementById('pacote-payload-json');
        const status = document.getElementById('pacote-json-status');
        if (!textarea || !status) return;
        const val = textarea.value.trim();
        if (!val) {
            status.textContent = '';
            return;
        }
        try {
            const obj = JSON.parse(val);
            if (typeof obj !== 'object' || Array.isArray(obj) || obj === null) {
                status.textContent = 'Deve ser um objeto JSON { ... }';
                status.className = 'text-[11px] font-mono text-rose-500';
                return;
            }
            const l = Array.isArray(obj.links) ? obj.links.length : 0;
            const f = Array.isArray(obj.flashcards) ? obj.flashcards.length : 0;
            const q = Array.isArray(obj.questoes) ? obj.questoes.length : 0;
            const r = obj.resumo ? 'sim' : 'não';
            status.textContent = `JSON válido · resumo: ${r} · ${l} links · ${f} cards · ${q} questões`;
            status.className = 'text-[11px] font-mono text-emerald-600 dark:text-emerald-400';
        } catch (e) {
            status.textContent = 'JSON inválido';
            status.className = 'text-[11px] font-mono text-rose-500';
        }
    }

    function copiarPromptPacoteIA(btn) {
        const select = document.getElementById('pacote-conhecimento-id');
        const option = select && select.selectedOptions ? select.selectedOptions[0] : null;
        const titulo = option && option.dataset.titulo ? option.dataset.titulo : 'Tópico do Edital';
        const area = option && option.dataset.area ? option.dataset.area : 'Concurso Público';
        const banca = @json($objetivo?->banca?->nome ?? 'CETREDE');

        const prompt = `Gere APENAS um objeto JSON puro e válido (sem blocos de código markdown, sem crases e sem texto antes ou depois) para o tópico de concurso:\nDisciplina: ${area}\nTópico: ${titulo}\nBanca de referência: ${banca}\n\nEstrutura esperada (o campo "resumo" é opcional; se omitido, o estudante escreverá seu próprio resumo):\n{\n  "links": [\n    { "titulo": "Documentação ou aula recomendada", "url": "https://..." }\n  ],\n  "flashcards": [\n    { "pergunta": "Pergunta objetiva", "resposta": "Resposta concisa e precisa" }\n  ],\n  "questoes": [\n    {\n      "enunciado": "Enunciado estilo ${banca}",\n      "alternativas": { "A": "...", "B": "...", "C": "...", "D": "...", "E": "..." },\n      "gabarito": "A",\n      "comentario": "Explicação objetiva do gabarito e erro das demais"\n    }\n  ]\n}\nInclua 5 flashcards e 5 questões de múltipla escolha (A a E).`;

        navigator.clipboard.writeText(prompt).then(() => {
            const original = btn.innerHTML;
            btn.innerHTML = '<i data-lucide="check" class="w-3 h-3 text-emerald-500"></i><span>Prompt copiado!</span>';
            if (window.lucide) lucide.createIcons();
            setTimeout(() => {
                btn.innerHTML = original;
                if (window.lucide) lucide.createIcons();
            }, 2000);
        });
    }
</script>
