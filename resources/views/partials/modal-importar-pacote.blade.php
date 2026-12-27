<!-- Modal: Importar Pacote de Conteúdo (JSON) -->
<div id="modal-importar-pacote" role="dialog" aria-modal="true" aria-label="Importar pacote de conteúdo" tabindex="-1"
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
                <div class="space-y-1.5">
                    <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                        Tópico de destino
                    </label>
                    <div class="relative">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input type="text" id="pacote-filtro-topico" oninput="filtrarTopicoPacote()"
                            placeholder="Filtrar tópico de destino..."
                            class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 pl-8 pr-3 py-1.5 text-xs focus:border-blue-500 outline-none">
                    </div>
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

            <div class="bg-slate-50 dark:bg-slate-950/70 border border-slate-200/80 dark:border-slate-800 rounded-xl px-3.5 py-2.5">
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    O campo abaixo já contém o modelo correto do pacote. Preencha ou substitua os valores mantendo a estrutura JSON. O resumo é opcional; se for omitido, suas anotações atuais serão preservadas.
                </p>
            </div>

            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                    <div class="flex items-center gap-2.5">
                        <label class="block text-xs font-medium text-slate-700 dark:text-slate-300">
                            Payload JSON do Pacote
                        </label>
                        <button type="button" id="btn-copiar-modelo-pacote" onclick="copiarModeloJsonPacote()"
                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-[11px] font-medium text-slate-600 dark:text-slate-300 hover:text-blue-600 hover:border-blue-300 dark:hover:text-blue-400 transition">
                            <i data-lucide="copy" class="w-3 h-3"></i>
                            <span id="texto-copiar-modelo-pacote">Copiar modelo JSON</span>
                        </button>
                    </div>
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
      "dificuldade": "MEDIO",
      "causa_erro_padrao": "PEGADINHA_BANCA"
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
    let PACOTE_TOPICOS_CACHE = null;

    function filtrarTopicoPacote() {
        const select = document.getElementById('pacote-conhecimento-id');
        if (!select) return;
        if (!PACOTE_TOPICOS_CACHE) {
            PACOTE_TOPICOS_CACHE = [...select.options].map(opt => ({
                value: opt.value,
                text: opt.textContent,
                disabled: opt.disabled,
                titulo: opt.dataset.titulo || '',
                area: opt.dataset.area || '',
            }));
        }
        const normalizar = s => String(s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
        const termo = normalizar(document.getElementById('pacote-filtro-topico')?.value).trim();
        const valorAtual = select.value;
        const filtradas = PACOTE_TOPICOS_CACHE.filter(opt =>
            opt.disabled || !termo || normalizar(opt.text).includes(termo)
        );
        select.innerHTML = '';
        for (const opt of filtradas) {
            const o = document.createElement('option');
            o.value = opt.value;
            o.textContent = opt.text;
            o.disabled = opt.disabled;
            if (opt.titulo) o.dataset.titulo = opt.titulo;
            if (opt.area) o.dataset.area = opt.area;
            if (valorAtual && opt.value === valorAtual) o.selected = true;
            else if (!valorAtual && opt.disabled) o.selected = true;
            select.appendChild(o);
        }
    }

    function copiarModeloJsonPacote() {
        const modelo = {
            resumo: 'Pontos-chave e regras de prova...',
            links: [
                { titulo: 'Documentação / Aula', url: 'https://exemplo.com/aula' }
            ],
            flashcards: [
                { pergunta: 'Qual a diferença entre X e Y?', resposta: 'X faz ..., Y faz ...' }
            ],
            questoes: [
                {
                    enunciado: 'Sobre o tema X, assinale a correta:',
                    alternativas: { A: '...', B: '...', C: '...', D: '...', E: '...' },
                    gabarito: 'A',
                    comentario: 'A alternativa A está correta porque...',
                    dificuldade: 'MEDIO',
                    causa_erro_padrao: 'PEGADINHA_BANCA'
                }
            ]
        };
        const texto = JSON.stringify(modelo, null, 2);
        const btnTexto = document.getElementById('texto-copiar-modelo-pacote');
        const marcarCopiado = () => {
            if (!btnTexto) return;
            btnTexto.textContent = 'Copiado!';
            setTimeout(() => { btnTexto.textContent = 'Copiar modelo JSON'; }, 2000);
        };

        if (navigator.clipboard?.writeText) {
            navigator.clipboard.writeText(texto).then(marcarCopiado).catch(() => {});
        } else {
            const textarea = document.getElementById('pacote-payload-json');
            if (textarea) {
                textarea.value = texto;
                validarJsonPacote();
                marcarCopiado();
            }
        }
    }

    function abrirModalImportarPacote(conhecimentoId = null) {
        if (typeof fecharModais === 'function') fecharModais();
        const modal = document.getElementById('modal-importar-pacote');
        const filtro = document.getElementById('pacote-filtro-topico');
        if (filtro) {
            filtro.value = '';
            filtrarTopicoPacote();
        }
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
            const r = typeof obj.resumo === 'string' && obj.resumo.trim().length > 0 ? 1 : 0;
            status.textContent = `JSON válido · ${r} resumo · ${l} ${l === 1 ? 'link' : 'links'} · ${f} ${f === 1 ? 'flashcard' : 'flashcards'} · ${q} ${q === 1 ? 'questão' : 'questões'}`;
            status.className = 'text-[11px] font-mono text-emerald-600 dark:text-emerald-400';
        } catch (e) {
            status.textContent = 'JSON inválido';
            status.className = 'text-[11px] font-mono text-rose-500';
        }
    }

</script>
