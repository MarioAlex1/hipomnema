        const CSRF_TOKEN = ESTUDO_CONFIG.csrfToken;
        const CONHECIMENTO_ID = ESTUDO_CONFIG.conhecimentoId;
        const CICLO_BLOCO_ID = ESTUDO_CONFIG.cicloBlocoId;
        const STORAGE_KEY = 'hipomnema_timer_' + (CICLO_BLOCO_ID || CONHECIMENTO_ID);
        const INTERRUPTED_SESSIONS_KEY = 'hipomnema_interrupted_sessions';
        const AUTOSTART_KEY = 'hipomnema_timer_autostart';
        const TAB_STORAGE_KEY = 'hipomnema_tab_' + CONHECIMENTO_ID;
        const MINUTOS_URL = ESTUDO_CONFIG.minutosUrl;

        // Cada painel tem sua própria rolagem e seu próprio atalho para retornar ao topo.
        document.querySelectorAll('[data-voltar-topo]').forEach(botao => {
            const painel = document.getElementById(botao.dataset.voltarTopo);
            if (!painel) return;

            const posicionarBotao = () => {
                const painelRect = painel.getBoundingClientRect();
                const esquerda = botao.dataset.voltarPosicao === 'esquerda'
                    ? painelRect.left + 12
                    : painelRect.right - botao.offsetWidth - 12;
                botao.style.left = `${Math.max(8, esquerda)}px`;
                botao.style.top = `${Math.max(8, painelRect.bottom - botao.offsetHeight - 12)}px`;
            };

            const atualizarBotao = () => {
                const visivel = painel.scrollTop > 80;
                botao.classList.toggle('hidden', !visivel);
                botao.classList.toggle('flex', visivel);
                if (visivel) requestAnimationFrame(posicionarBotao);
            };

            painel.addEventListener('scroll', atualizarBotao, { passive: true });
            window.addEventListener('resize', posicionarBotao, { passive: true });
            botao.addEventListener('click', () => painel.scrollTo({ top: 0, behavior: 'smooth' }));
        });

        // ==============================
        // 1. CRONÔMETRO RESILIENTE (RN08)
        // ==============================
        let rawSavedTimer = null;
        try {
            rawSavedTimer = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
        } catch (_) {
            rawSavedTimer = null;
        }

        let autoStartEnabled = localStorage.getItem(AUTOSTART_KEY) === '1';
        let sessaoIniciada = false;
        let alertaMetaTocado = false;
        let sessaoInterrompida = false;
        let sessaoEncerrada = false;
        const inputMinutosSessao = document.getElementById('input-minutos-sessao');
        let minutosEditadosManualmente = false;
        let ultimaAtividade = Date.now();
        let alertaInatividadeAberto = false;
        let intervaloInatividade = null;
        const INATIVIDADE_SEGUNDOS = 20 * 60;

        if (inputMinutosSessao) {
            inputMinutosSessao.addEventListener('input', () => {
                minutosEditadosManualmente = true;
            });
            inputMinutosSessao.addEventListener('change', () => {
                if (timerState.status === 'running') {
                    sincronizarMinutosManuaisAoTimer();
                    persistirEstadoTimer();
                    atualizarTelaTimer();
                }
            });
        }

        function sincronizarMinutosManuaisAoTimer() {
            if (!inputMinutosSessao || !minutosEditadosManualmente) return;
            const minutosDigitados = Math.max(0, Math.floor(Number(inputMinutosSessao.value) || 0));
            timerState.accumulated_seconds = minutosDigitados * 60;
            minutosEditadosManualmente = false;
        }

        function persistirEstadoTimer() {
            const estado = {
                conhecimento_id: CONHECIMENTO_ID,
                accumulated_seconds: timerState.accumulated_seconds,
                last_tick_timestamp: timerState.last_tick_timestamp,
                status: timerState.status,
                modo: timerState.modo,
                alvoSeg: timerState.alvoSeg
            };
            localStorage.setItem(STORAGE_KEY, JSON.stringify(estado));

            if (timerState.status === 'running' || timerState.accumulated_seconds > 0) {
                registrarSessaoInterrompida(estado);
            }
        }

        function lerSessoesInterrompidas() {
            try {
                const sessoes = JSON.parse(localStorage.getItem(INTERRUPTED_SESSIONS_KEY) || '{}');
                return sessoes && typeof sessoes === 'object' ? sessoes : {};
            } catch (_) {
                return {};
            }
        }

        function registrarSessaoInterrompida(estado) {
            const sessoes = lerSessoesInterrompidas();
            sessoes[String(CONHECIMENTO_ID)] = {
                ...estado,
                titulo: ESTUDO_CONFIG.titulo,
                url: ESTUDO_CONFIG.estudoUrl,
                salvo_em: Date.now()
            };
            localStorage.setItem(INTERRUPTED_SESSIONS_KEY, JSON.stringify(sessoes));
        }

        function removerSessaoInterrompida() {
            const sessoes = lerSessoesInterrompidas();
            delete sessoes[String(CONHECIMENTO_ID)];
            localStorage.setItem(INTERRUPTED_SESSIONS_KEY, JSON.stringify(sessoes));
        }

        const MODO_STORAGE_KEY = 'hipomnema_timer_modo_' + CONHECIMENTO_ID;
        const temSessaoSalva = rawSavedTimer
            && Number(rawSavedTimer.conhecimento_id) === CONHECIMENTO_ID
            && ((Number(rawSavedTimer.accumulated_seconds) || 0) > 0 || rawSavedTimer.status === 'running');
        sessaoIniciada = Boolean(autoStartEnabled || temSessaoSalva);

        function atualizarVisibilidadeSaidaSessao() {
            document.getElementById('btn-sair-sem-concluir')?.classList.toggle('hidden', !sessaoIniciada);
        }

        let timerState;
        if (temSessaoSalva) {
            const foiInterrompida = rawSavedTimer.status === 'running';
            const segundosRestaurados = Math.max(0, Math.floor(Number(rawSavedTimer.accumulated_seconds) || 0));

            // RN08: Não soma o tempo em que a aba esteve fechada; restaura pausado no segundo exato
            timerState = {
                conhecimento_id: CONHECIMENTO_ID,
                accumulated_seconds: segundosRestaurados,
                last_tick_timestamp: Date.now(),
                status: 'paused',
                modo: rawSavedTimer.modo || (MINUTOS_URL ? 'url' : 'livre'),
                alvoSeg: rawSavedTimer.alvoSeg || (MINUTOS_URL ? MINUTOS_URL * 60 : null)
            };

            if (foiInterrompida) {
                sessaoInterrompida = true;
            }

            if (inputMinutosSessao) inputMinutosSessao.value = String(Math.floor(segundosRestaurados / 60));
            persistirEstadoTimer();
        } else {
            const modoPreferido = localStorage.getItem(MODO_STORAGE_KEY);
            const selectModoEl = document.getElementById('timer-modo');
            const modoInicial = (modoPreferido && selectModoEl && [...selectModoEl.options].some(o => o.value === modoPreferido))
                ? modoPreferido
                : (MINUTOS_URL ? 'url' : 'livre');

            timerState = {
                conhecimento_id: CONHECIMENTO_ID,
                accumulated_seconds: 0,
                last_tick_timestamp: autoStartEnabled ? Date.now() : null,
                status: autoStartEnabled ? 'running' : 'paused',
                modo: modoInicial,
                alvoSeg: modoInicial === 'url' && MINUTOS_URL ? MINUTOS_URL * 60 : null
            };
            if (autoStartEnabled) {
                persistirEstadoTimer();
            }
        }

        function atualizarBotaoAutoStart() {
            const btn = document.getElementById('btn-timer-autostart');
            if (!btn) return;
            if (autoStartEnabled) {
                btn.className = 'px-2 py-1.5 rounded-lg border border-blue-200 dark:border-blue-500/40 bg-blue-50 dark:bg-blue-500/15 text-[11px] font-semibold text-blue-600 dark:text-blue-400 transition';
                btn.title = 'Início automático ativado ao entrar na sala (clique para desativar)';
            } else {
                btn.className = 'px-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-[11px] text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition';
                btn.title = 'Início automático desativado (clique para ativar ao entrar na sala)';
            }
        }

        function toggleAutoStartTimer() {
            autoStartEnabled = !autoStartEnabled;
            localStorage.setItem(AUTOSTART_KEY, autoStartEnabled ? '1' : '0');
            atualizarBotaoAutoStart();
        }

        function tocarSinalMeta() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(660, ctx.currentTime);
                gain.gain.setValueAtTime(0.08, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.6);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.6);
            } catch (_) {}
        }

        function registrarAtividadeReal() {
            ultimaAtividade = Date.now();
            if (alertaInatividadeAberto) return;
        }

        function abrirAlertaInatividade() {
            if (alertaInatividadeAberto || timerState.status !== 'running') return;
            alertaInatividadeAberto = true;
            tocarSinalMeta();
            const modal = document.getElementById('modal-inatividade');
            modal.classList.remove('hidden'); modal.classList.add('flex');
            let restante = 60;
            document.getElementById('inatividade-contagem').textContent = restante;
            intervaloInatividade = setInterval(() => {
                restante--;
                document.getElementById('inatividade-contagem').textContent = restante;
                if (restante <= 0) {
                    clearInterval(intervaloInatividade);
                    const ocioso = Math.max(0, Math.floor((Date.now() - ultimaAtividade) / 1000));
                    timerState.accumulated_seconds = Math.max(0, timerState.accumulated_seconds - ocioso);
                    timerState.status = 'paused';
                    alertaInatividadeAberto = false;
                    modal.classList.add('hidden'); modal.classList.remove('flex');
                    if (inputMinutosSessao && !minutosEditadosManualmente && timerState.accumulated_seconds >= 30) inputMinutosSessao.value = String(Math.max(1, Math.round(timerState.accumulated_seconds / 60)));
                    persistirEstadoTimer(); atualizarTelaTimer();
                }
            }, 1000);
        }

        function fecharAlertaInatividade() {
            if (intervaloInatividade) clearInterval(intervaloInatividade);
            alertaInatividadeAberto = false;
            const modal = document.getElementById('modal-inatividade');
            modal.classList.add('hidden'); modal.classList.remove('flex');
        }

        function continuarAposInatividade() {
            fecharAlertaInatividade();
            registrarAtividadeReal();
            timerState.status = 'running';
            timerState.last_tick_timestamp = Date.now();
            persistirEstadoTimer(); atualizarTelaTimer();
        }

        ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'].forEach(evento => window.addEventListener(evento, registrarAtividadeReal, {passive: true}));

        function segundosTotais() {
            return timerState.accumulated_seconds || 0;
        }

        function formatarTempo(seg) {
            const h = String(Math.floor(seg / 3600)).padStart(2, '0');
            const m = String(Math.floor((seg % 3600) / 60)).padStart(2, '0');
            const s = String(seg % 60).padStart(2, '0');
            return `${h}:${m}:${s}`;
        }

        function atualizarTelaTimer() {
            const decorrido = segundosTotais();
            let exibicao = decorrido;
            let alvoSeg = null;
            let exibindoExcedente = false;

            if (timerState.modo === 'url' && (timerState.alvoSeg || MINUTOS_URL)) {
                alvoSeg = timerState.alvoSeg || (MINUTOS_URL * 60);
                exibindoExcedente = decorrido >= alvoSeg;
                exibicao = exibindoExcedente ? decorrido - alvoSeg : alvoSeg - decorrido;
            } else if (timerState.modo === 'pomodoro15') {
                alvoSeg = 15 * 60;
                exibindoExcedente = decorrido >= alvoSeg;
                exibicao = exibindoExcedente ? decorrido - alvoSeg : alvoSeg - decorrido;
            } else if (timerState.modo === 'pomodoro25') {
                alvoSeg = 25 * 60;
                exibindoExcedente = decorrido >= alvoSeg;
                exibicao = exibindoExcedente ? decorrido - alvoSeg : alvoSeg - decorrido;
            } else if (timerState.modo === 'pomodoro30') {
                alvoSeg = 30 * 60;
                exibindoExcedente = decorrido >= alvoSeg;
                exibicao = exibindoExcedente ? decorrido - alvoSeg : alvoSeg - decorrido;
            } else if (timerState.modo === 'pomodoro50') {
                alvoSeg = 50 * 60;
                exibindoExcedente = decorrido >= alvoSeg;
                exibicao = exibindoExcedente ? decorrido - alvoSeg : alvoSeg - decorrido;
            }

            const displayEl = document.getElementById('timer-display');
            displayEl.textContent = `${exibindoExcedente ? '+' : ''}${formatarTempo(exibicao)}`;

            if (alvoSeg !== null && decorrido >= alvoSeg) {
                displayEl.classList.remove('text-blue-600', 'dark:text-blue-400');
                displayEl.classList.add('text-emerald-600', 'dark:text-emerald-400');
                if (timerState.status === 'running' && !alertaMetaTocado) {
                    alertaMetaTocado = true;
                    tocarSinalMeta();
                }
            } else {
                displayEl.classList.add('text-blue-600', 'dark:text-blue-400');
                displayEl.classList.remove('text-emerald-600', 'dark:text-emerald-400');
            }

            const btnRetomar = document.getElementById('btn-timer-retomar');
            if (btnRetomar) {
                btnRetomar.classList.toggle('hidden', !sessaoInterrompida || timerState.status === 'running');
            }

            const toggleBtn = document.getElementById('btn-timer-toggle');
            toggleBtn.textContent = timerState.status === 'running' ? 'Pausar' : (decorrido > 0 ? 'Continuar' : 'Iniciar');

            if (inputMinutosSessao && !minutosEditadosManualmente && timerState.status === 'running' && decorrido > 0) {
                inputMinutosSessao.value = String(Math.floor(decorrido / 60));
            }
        }

        function tickTimer() {
            if (sessaoEncerrada || timerState.status !== 'running') {
                return;
            }
            if (Math.floor((Date.now() - ultimaAtividade) / 1000) >= INATIVIDADE_SEGUNDOS) {
                abrirAlertaInatividade();
                return;
            }
            const agora = Date.now();
            timerState.accumulated_seconds = (timerState.accumulated_seconds || 0) + 1;
            timerState.last_tick_timestamp = agora;
            persistirEstadoTimer();
            atualizarTelaTimer();
        }

        function retomarSessaoInterrompida() {
            sessaoInterrompida = false;
            sessaoIniciada = true;
            atualizarVisibilidadeSaidaSessao();
            sincronizarMinutosManuaisAoTimer();
            timerState.status = 'running';
            timerState.last_tick_timestamp = Date.now();
            persistirEstadoTimer();
            atualizarTelaTimer();
        }

        function toggleTimer() {
            sessaoInterrompida = false;
            sessaoIniciada = true;
            atualizarVisibilidadeSaidaSessao();
            if (timerState.status === 'running') {
                timerState.status = 'paused';
                timerState.last_tick_timestamp = Date.now();
            } else {
                sincronizarMinutosManuaisAoTimer();
                timerState.status = 'running';
                timerState.last_tick_timestamp = Date.now();
            }
            persistirEstadoTimer();
            atualizarTelaTimer();
        }

        window.addEventListener('keydown', evento => {
            const modalDescartarAberto = !document.getElementById('modal-descartar-sessao').classList.contains('hidden');
            if (evento.key === 'Escape' && modalDescartarAberto) {
                evento.preventDefault();
                fecharModalDescartarSessao();
                return;
            }
            if (evento.key.toLowerCase() !== 'p' || evento.ctrlKey || evento.altKey || evento.metaKey) return;
            const alvo = evento.target;
            if (alvo instanceof HTMLElement && (
                alvo.isContentEditable
                || ['INPUT', 'TEXTAREA', 'SELECT', 'BUTTON'].includes(alvo.tagName)
            )) return;
            evento.preventDefault();
            if (alertaInatividadeAberto) fecharAlertaInatividade();
            toggleTimer();
        });

        function resetarTimer() {
            alertaMetaTocado = false;
            sessaoInterrompida = false;
            timerState = {
                conhecimento_id: CONHECIMENTO_ID,
                accumulated_seconds: 0,
                last_tick_timestamp: null,
                status: 'paused',
                modo: timerState.modo,
                alvoSeg: timerState.modo === 'url' && MINUTOS_URL ? MINUTOS_URL * 60 : null
            };
            minutosEditadosManualmente = false;
            localStorage.removeItem(STORAGE_KEY);
            removerSessaoInterrompida();
            sessaoIniciada = false;
            atualizarVisibilidadeSaidaSessao();
            if (inputMinutosSessao) inputMinutosSessao.value = '0';
            atualizarTelaTimer();
        }

        function sairSemConcluirSessao() {
            const modal = document.getElementById('modal-descartar-sessao');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
            document.getElementById('btn-cancelar-descarte').focus();
        }

        function fecharModalDescartarSessao() {
            const modal = document.getElementById('modal-descartar-sessao');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
            document.getElementById('btn-sair-sem-concluir')?.focus();
        }

        function confirmarSaidaSemConcluir() {
            const modal = document.getElementById('modal-descartar-sessao');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');

            sessaoEncerrada = true;
            timerState.status = 'paused';
            timerState.last_tick_timestamp = null;
            timerState.accumulated_seconds = 0;
            fecharAlertaInatividade();
            localStorage.removeItem(STORAGE_KEY);
            removerSessaoInterrompida();
            window.location.assign(ESTUDO_CONFIG.dashboardUrl);
        }

        function mudarModoTimer() {
            alertaMetaTocado = false;
            timerState.modo = document.getElementById('timer-modo').value;
            if (timerState.modo === 'url' && MINUTOS_URL) {
                timerState.alvoSeg = MINUTOS_URL * 60;
            }
            localStorage.setItem(MODO_STORAGE_KEY, timerState.modo);
            persistirEstadoTimer();
            atualizarTelaTimer();
        }

        function aplicarProtocolo(tipo, modo) {
            const tipoEl = document.querySelector('select[name="tipo"]');
            if (tipoEl) tipoEl.value = tipo;
            const modoEl = document.getElementById('timer-modo');
            if (modoEl && [...modoEl.options].some(o => o.value === modo)) { modoEl.value = modo; mudarModoTimer(); }
            if (timerState.status !== 'running') toggleTimer();
        }

        function limparTimerAoSalvar() {
            // Encerrar a sessão encerra também o cronômetro, inclusive o estado
            // restaurável e a fila de sessões interrompidas.
            sessaoEncerrada = true;
            timerState.status = 'paused';
            timerState.last_tick_timestamp = null;
            fecharAlertaInatividade();
            localStorage.removeItem(STORAGE_KEY);
            removerSessaoInterrompida();
        }

        const selectModo = document.getElementById('timer-modo');
        if ([...selectModo.options].some(o => o.value === timerState.modo)) {
            selectModo.value = timerState.modo;
        }
        atualizarBotaoAutoStart();
        atualizarVisibilidadeSaidaSessao();
        atualizarTelaTimer();
        setInterval(tickTimer, 1000);

        function inserirEstruturaGuiada() {
            const textarea = document.getElementById('textarea-resumo');
            if (!textarea) return;
            alternarModoResumo('editar');
            const estrutura = "### Definição em 1 frase\n\n\n### Como a banca cobra\n- \n\n### Pegadinha / Exceção\n> ";
            const atual = textarea.value.trim();
            textarea.value = atual === '' ? estrutura : (atual + "\n\n" + estrutura);
            textarea.focus();
        }

        function aplicarMarkdown(tipo) {
            const textarea = document.getElementById('textarea-resumo');
            if (!textarea) return;
            alternarModoResumo('editar');

            const start = textarea.selectionStart ?? 0;
            const end = textarea.selectionEnd ?? 0;
            const val = textarea.value;
            const selecionado = val.slice(start, end);

            const wrappers = {
                bold: ['**', '**', 'texto em negrito'],
                italic: ['*', '*', 'texto em itálico'],
                code: ['`', '`', 'código'],
            };

            let novoTexto = '';
            let cursorStart = start;
            let cursorEnd = end;

            if (wrappers[tipo]) {
                const [antes, depois, placeholder] = wrappers[tipo];
                const miolo = selecionado || placeholder;
                novoTexto = val.slice(0, start) + antes + miolo + depois + val.slice(end);
                cursorStart = start + antes.length;
                cursorEnd = cursorStart + miolo.length;
            } else {
                const prefixos = {
                    heading: '### ',
                    list: '- ',
                    quote: '> ',
                };
                const prefixo = prefixos[tipo] || '';
                const inicioLinha = val.lastIndexOf('\n', start - 1) + 1;
                const fimLinhaIdx = val.indexOf('\n', end);
                const fimLinha = fimLinhaIdx === -1 ? val.length : fimLinhaIdx;
                const bloco = val.slice(inicioLinha, fimLinha);
                const linhasFormatadas = bloco
                    .split('\n')
                    .map(linha => linha.startsWith(prefixo) ? linha.slice(prefixo.length) : prefixo + linha)
                    .join('\n');

                novoTexto = val.slice(0, inicioLinha) + linhasFormatadas + val.slice(fimLinha);
                cursorStart = inicioLinha;
                cursorEnd = inicioLinha + linhasFormatadas.length;
            }

            textarea.value = novoTexto;
            textarea.focus();
            textarea.setSelectionRange(cursorStart, cursorEnd);
        }

        function renderizarMarkdownSimples(texto) {
            const escapar = s => String(s || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');

            const formatarLinhaInline = s => escapar(s)
                .replace(/`([^`]+)`/g, '<code class="px-1.5 py-0.5 rounded bg-[var(--bg-surface-hover)] font-mono text-xs">$1</code>')
                .replace(/\*\*([^*]+)\*\*/g, '<strong class="font-semibold text-[var(--text-primary)]">$1</strong>')
                .replace(/\*([^*]+)\*/g, '<em class="italic">$1</em>');

            const linhas = String(texto || '').split('\n');
            const html = [];
            let emLista = false;

            for (const linha of linhas) {
                const trimmed = linha.trim();
                if (/^[-*]\s+/.test(trimmed)) {
                    if (!emLista) {
                        html.push('<ul class="list-disc list-inside space-y-1 pl-1">');
                        emLista = true;
                    }
                    html.push('<li>' + formatarLinhaInline(trimmed.replace(/^[-*]\s+/, '')) + '</li>');
                    continue;
                }
                if (emLista) {
                    html.push('</ul>');
                    emLista = false;
                }

                if (trimmed === '') {
                    html.push('<div class="h-2"></div>');
                } else if (trimmed.startsWith('### ')) {
                    html.push('<h4 class="text-sm font-bold text-[var(--text-primary)] pt-1">' + formatarLinhaInline(trimmed.slice(4)) + '</h4>');
                } else if (trimmed.startsWith('## ')) {
                    html.push('<h3 class="text-base font-bold text-[var(--text-primary)] pt-1">' + formatarLinhaInline(trimmed.slice(3)) + '</h3>');
                } else if (trimmed.startsWith('# ')) {
                    html.push('<h2 class="text-lg font-bold text-[var(--text-primary)] pt-1">' + formatarLinhaInline(trimmed.slice(2)) + '</h2>');
                } else if (trimmed.startsWith('> ')) {
                    html.push('<blockquote class="border-l-2 border-[var(--accent-primary)] pl-3 py-0.5 text-[var(--text-secondary)] bg-[var(--accent-bg)] rounded-r-md">' + formatarLinhaInline(trimmed.slice(2)) + '</blockquote>');
                } else {
                    html.push('<p>' + formatarLinhaInline(linha) + '</p>');
                }
            }
            if (emLista) html.push('</ul>');
            return html.join('') || '<p class="text-[var(--text-muted)] italic">Nenhuma anotação ainda.</p>';
        }

        function alternarModoResumo(modo) {
            const textarea = document.getElementById('textarea-resumo');
            const preview = document.getElementById('preview-resumo');
            const btnEditar = document.getElementById('btn-resumo-editar');
            const btnPreview = document.getElementById('btn-resumo-preview');
            if (!textarea || !preview) return;

            const isPreview = modo === 'preview';
            if (isPreview) {
                preview.innerHTML = renderizarMarkdownSimples(textarea.value);
                textarea.classList.add('hidden');
                preview.classList.remove('hidden');
            } else {
                preview.classList.add('hidden');
                textarea.classList.remove('hidden');
            }

            if (btnEditar && btnPreview) {
                btnEditar.className = isPreview
                    ? 'px-2.5 py-1 rounded-md text-[var(--text-secondary)] hover:text-[var(--text-primary)] theme-transition'
                    : 'px-2.5 py-1 rounded-md bg-[var(--bg-surface-hover)] text-[var(--text-primary)] theme-transition';
                btnPreview.className = isPreview
                    ? 'px-2.5 py-1 rounded-md bg-[var(--bg-surface-hover)] text-[var(--text-primary)] theme-transition'
                    : 'px-2.5 py-1 rounded-md text-[var(--text-secondary)] hover:text-[var(--text-primary)] theme-transition';
            }
        }

        document.getElementById('textarea-resumo')?.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b') {
                e.preventDefault();
                aplicarMarkdown('bold');
            } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'i') {
                e.preventDefault();
                aplicarMarkdown('italic');
            }
        });

        // ==============================
        // 2. ABAS COM PERSISTÊNCIA
        // ==============================
        function abrirAba(id) {
            document.querySelectorAll('.aba-conteudo').forEach(el => el.classList.add('hidden'));
            const alvo = document.getElementById(id);
            if (alvo) alvo.classList.remove('hidden');

            document.querySelectorAll('.aba-btn').forEach(btn => {
                btn.classList.remove('bg-blue-600', 'text-white', 'shadow-sm');
                btn.classList.add('bg-white', 'dark:bg-slate-900', 'text-slate-600', 'dark:text-slate-300', 'border', 'border-slate-200', 'dark:border-slate-800');
            });

            const ativo = document.getElementById('tab-' + id);
            if (ativo) {
                ativo.classList.remove('bg-white', 'dark:bg-slate-900', 'text-slate-600', 'dark:text-slate-300', 'border', 'border-slate-200', 'dark:border-slate-800');
                ativo.classList.add('bg-blue-600', 'text-white', 'shadow-sm');
            }

            localStorage.setItem(TAB_STORAGE_KEY, id);
            if (window.lucide) lucide.createIcons();
        }

        const savedTab = localStorage.getItem(TAB_STORAGE_KEY);
        if (savedTab && document.getElementById(savedTab)) {
            abrirAba(savedTab);
        }

        // ==============================
        // 3. ABA 1: LINKS E RESUMO AJAX
        // ==============================
        function renderizarLinksSalvos(links) {
            const container = document.getElementById('lista-links-salvos');
            if (!links || links.length === 0) {
                container.innerHTML = '<p id="links-vazio-msg" class="text-xs text-slate-400 dark:text-slate-500">Nenhum link salvo ainda.</p>';
                return;
            }
            const baseUrl = ESTUDO_CONFIG.linksUrl;
            container.innerHTML = links.sort((a,b) => (a.ordem ?? 999) - (b.ordem ?? 999)).map((link, idx) => `
                <div class="flex items-center justify-between gap-3 px-3 py-2 rounded-lg border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/60">
                    <input type="checkbox" class="link-concluido" data-link-chave="${escapeHtml(link.url)}"> 
                    <a href="${escapeHtml(link.url)}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-2 min-w-0 flex-1 group">
                        <i data-lucide="external-link" class="w-3.5 h-3.5 text-blue-600 dark:text-blue-400 shrink-0"></i>
                        <span class="text-xs font-medium text-slate-800 dark:text-slate-100 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition truncate">${escapeHtml(link.titulo || link.url)}</span>
                    </a>
                    <form action="${baseUrl}/${idx}" method="POST" onsubmit="return removerLinkAjax(event, ${idx})">
                        <button type="submit" title="Remover link" class="p-1 rounded text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 transition">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                    </form>
                </div>
            `).join('');
            if (window.lucide) lucide.createIcons();
            restaurarLinksConcluidos();
        }

        function restaurarLinksConcluidos() {
            document.querySelectorAll('.link-concluido').forEach(el => {
                el.checked = localStorage.getItem('hipomnema_link_' + CONHECIMENTO_ID + '_' + el.dataset.linkChave) === '1';
                el.addEventListener('change', () => localStorage.setItem('hipomnema_link_' + CONHECIMENTO_ID + '_' + el.dataset.linkChave, el.checked ? '1' : '0'));
            });
        }
        restaurarLinksConcluidos();

        async function adicionarLinkAjax(e) {
            e.preventDefault();
            const form = e.target;
            const resp = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({
                    titulo: document.getElementById('novo-link-titulo').value,
                    url: document.getElementById('novo-link-url').value
                    ,etapa: form.querySelector('[name="etapa"]').value
                })
            });
            if (!resp.ok) {
                form.submit();
                return false;
            }
            const data = await resp.json();
            renderizarLinksSalvos(data.links);
            form.reset();
            return false;
        }

        async function removerLinkAjax(e, idx) {
            e.preventDefault();
            const form = e.target;
            const resp = await fetch(form.action, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                }
            });
            if (!resp.ok) {
                form.submit();
                return false;
            }
            const data = await resp.json();
            renderizarLinksSalvos(data.links);
            return false;
        }

        async function salvarResumoAjax(e) {
            e.preventDefault();
            const form = e.target;
            const statusEl = document.getElementById('status-resumo-salvo');
            const resp = await fetch(form.action, {
                method: 'PATCH',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({
                    resumo: document.getElementById('textarea-resumo').value
                })
            });
            if (!resp.ok) {
                form.submit();
                return false;
            }
            statusEl.classList.remove('hidden');
            setTimeout(() => statusEl.classList.add('hidden'), 3000);
            return false;
        }

        // ==============================
        // 4. ABA 2: FLASHCARDS INTERATIVOS
        // ==============================
        let todosFlashcards = ESTUDO_CONFIG.flashcards;
        let flashcardsFeitosNaSessao = ESTUDO_CONFIG.flashcardsFeitosHoje;
        let filtroDeck = todosFlashcards.some(c => c.vencido) ? 'pendentes' : 'todos';
        let indiceDeck = 0;

        function filaAtualDeck() {
            return filtroDeck === 'pendentes'
                ? todosFlashcards.filter(c => c.vencido)
                : todosFlashcards;
        }

        function alternarFiltroDeck(modo) {
            filtroDeck = modo;
            indiceDeck = 0;
            renderizarDeck();
        }

        function renderizarDeck() {
            const pendentesCount = todosFlashcards.filter(c => c.vencido).length;
            document.getElementById('deck-qtd-pendentes').textContent = pendentesCount;
            document.getElementById('deck-qtd-todos').textContent = todosFlashcards.length;
            document.getElementById('count-flashcards-aba').textContent = todosFlashcards.length;

            const btnPend = document.getElementById('btn-deck-pendentes');
            const btnTodos = document.getElementById('btn-deck-todos');
            if (filtroDeck === 'pendentes') {
                btnPend.className = 'px-3 py-1.5 rounded-lg font-semibold bg-blue-600 text-white transition';
                btnTodos.className = 'px-3 py-1.5 rounded-lg font-medium bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 transition';
            } else {
                btnTodos.className = 'px-3 py-1.5 rounded-lg font-semibold bg-blue-600 text-white transition';
                btnPend.className = 'px-3 py-1.5 rounded-lg font-medium bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300 transition';
            }

            const fila = filaAtualDeck();
            const palco = document.getElementById('deck-palco');
            const vazio = document.getElementById('deck-vazio');

            if (fila.length === 0) {
                palco.classList.add('hidden');
                vazio.classList.remove('hidden');
                const btnTodas = document.getElementById('btn-estudar-todas-cartas');
                if (todosFlashcards.length === 0) {
                    document.getElementById('deck-vazio-titulo').textContent = 'Nenhum flashcard neste tópico';
                    document.getElementById('deck-vazio-sub').textContent = 'Crie uma carta acima ou importe um pacote JSON para começar a revisão ativa.';
                    btnTodas.classList.add('hidden');
                } else {
                    document.getElementById('deck-vazio-titulo').textContent = 'Cartas de hoje em dia!';
                    document.getElementById('deck-vazio-sub').textContent = `Você já revisou todas as cartas pendentes deste tópico (${todosFlashcards.length} no total).`;
                    btnTodas.classList.remove('hidden');
                }
                return;
            }

            if (indiceDeck >= fila.length) indiceDeck = 0;
            const carta = fila[indiceDeck];

            vazio.classList.add('hidden');
            palco.classList.remove('hidden');
            document.getElementById('deck-progresso').textContent = `Carta ${indiceDeck + 1} de ${fila.length}`;
            document.getElementById('deck-intervalo').textContent = `D${carta.intervalo_dias}`;
            document.getElementById('deck-pergunta').textContent = carta.pergunta;
            document.getElementById('deck-resposta').textContent = carta.resposta;
            document.getElementById('deck-area-revelar').classList.remove('hidden');
            document.getElementById('deck-area-resposta').classList.add('hidden');
        }

        function virarCartaSala() {
            document.getElementById('deck-area-revelar').classList.add('hidden');
            document.getElementById('deck-area-resposta').classList.remove('hidden');
        }

        function navegarCartaSala(direcao) {
            const fila = filaAtualDeck();
            if (fila.length === 0) return;
            indiceDeck = (indiceDeck + direcao + fila.length) % fila.length;
            renderizarDeck();
        }

        async function responderCartaSala(acertou) {
            const fila = filaAtualDeck();
            const carta = fila[indiceDeck];
            if (!carta) return;

            const resp = await fetch(carta.responder_url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({ acertou: acertou ? 1 : 0 })
            });

            if (resp.ok) {
                const data = await resp.json();
                flashcardsFeitosNaSessao++;
                document.querySelectorAll('input[name="flashcards_feitos"]').forEach(input => {
                    input.value = flashcardsFeitosNaSessao;
                });
                carta.intervalo_dias = data.intervalo_dias;
                carta.proxima_revisao = data.proxima_revisao;
                carta.vencido = false;
                if (filtroDeck === 'todos') {
                    indiceDeck = (indiceDeck + 1) % fila.length;
                }
                renderizarDeck();
            }
        }

        async function criarFlashcardAjax(e) {
            e.preventDefault();
            const form = e.target;
            const pergunta = document.getElementById('novo-card-pergunta').value;
            const resposta = document.getElementById('novo-card-resposta').value;

            const resp = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({
                    conhecimento_id: CONHECIMENTO_ID,
                    pergunta,
                    resposta
                })
            });

            if (!resp.ok) {
                form.submit();
                return false;
            }

            const data = await resp.json();
            const novo = data.card;
            novo.responder_url = ESTUDO_CONFIG.flashcardsUrl + '/' + novo.id + '/responder';
            todosFlashcards.unshift(novo);
            filtroDeck = 'pendentes';
            indiceDeck = 0;
            form.reset();
            document.getElementById('box-novo-flashcard-sala').classList.add('hidden');
            renderizarDeck();
            return false;
        }

        document.addEventListener('keydown', function (e) {
            const abaFlashcards = document.getElementById('aba-flashcards');
            if (!abaFlashcards || abaFlashcards.classList.contains('hidden')) return;
            if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) return;

            const btnArea = document.getElementById('deck-area-revelar');
            if (e.code === 'Space' && btnArea && !btnArea.classList.contains('hidden')) {
                e.preventDefault();
                virarCartaSala();
            } else if (e.key === 'ArrowRight') {
                e.preventDefault();
                navegarCartaSala(1);
            } else if (e.key === 'ArrowLeft') {
                e.preventDefault();
                navegarCartaSala(-1);
            }
        });

        renderizarDeck();

        // ==============================
        // 5. ABA 3: QUESTÕES COM FEEDBACK IMEDIATO
        // ==============================
        let questoesRespondidasSessao = ESTUDO_CONFIG.questoesRespondidasHoje;
        let questoesAcertosSessao = ESTUDO_CONFIG.questoesAcertosHoje;

        async function responderQuestaoAjax(e, questaoId) {
            e.preventDefault();
            const form = e.target;
            const btn = document.getElementById('btn-responder-' + questaoId);

            // Escolher uma alternativa apenas marca o rádio. A resposta só é
            // registrada quando o botão "Responder" é acionado explicitamente.
            // Isso também evita o envio implícito ao pressionar Enter sobre uma
            // alternativa.
            if (e.submitter !== btn) return false;

            const marcadaEl = form.querySelector('input[name="marcada"]:checked');
            if (!marcadaEl) return false;

            const causaEl = form.querySelector('select[name="causa_raiz"]');
            btn.disabled = true;

            const resp = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({
                    marcada: marcadaEl.value,
                    causa_raiz: causaEl ? causaEl.value : null,
                    mapa_visual: JSON.stringify(Object.fromEntries(
                        [...form.querySelectorAll('.alternativa-label')].map(label => [label.dataset.letra, label.dataset.visual])
                    ))
                })
            });

            if (!resp.ok) {
                btn.disabled = false;
                form.submit();
                return false;
            }

            const data = await resp.json();

            const questoesFeitasInput = document.getElementById('input-questoes-feitas-sessao');
            if (questoesFeitasInput) {
                questoesFeitasInput.value = String((Number(questoesFeitasInput.value) || 0) + 1);
            }

            // Destacar alternativas
            form.querySelectorAll('.alternativa-label').forEach(label => {
                const letra = label.dataset.letra;
                label.classList.remove(
                    'border-emerald-500', 'bg-emerald-50', 'dark:bg-emerald-500/15',
                    'border-rose-500', 'bg-rose-50', 'dark:bg-rose-500/15'
                );
                if (letra === data.gabarito) {
                    label.classList.add('border-emerald-500', 'bg-emerald-50', 'dark:bg-emerald-500/15');
                } else if (!data.acertou && letra === data.marcada) {
                    label.classList.add('border-rose-500', 'bg-rose-50', 'dark:bg-rose-500/15');
                }
            });

            // Exibir feedback e comentário
            const fb = document.getElementById('questao-feedback-' + questaoId);
            fb.classList.remove('hidden', 'bg-emerald-50', 'border-emerald-200', 'text-emerald-800', 'dark:bg-emerald-500/15', 'dark:border-emerald-500/30', 'dark:text-emerald-300',
                'bg-rose-50', 'border-rose-200', 'text-rose-800', 'dark:bg-rose-500/15', 'dark:border-rose-500/30', 'dark:text-rose-300');

            if (data.acertou) {
                fb.classList.add('border', 'bg-emerald-50', 'border-emerald-200', 'text-emerald-800', 'dark:bg-emerald-500/15', 'dark:border-emerald-500/30', 'dark:text-emerald-300');
                questoesAcertosSessao++;
            } else {
                fb.classList.add('border', 'bg-rose-50', 'border-rose-200', 'text-rose-800', 'dark:bg-rose-500/15', 'dark:border-rose-500/30', 'dark:text-rose-300');
            }
            questoesRespondidasSessao++;

            let htmlFeedback = '';
            if (data.acertou && data.erro_anterior_superado) {
                htmlFeedback += `<div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-600 text-white text-[11px] font-semibold mb-1.5">✓ Erro superado automaticamente no Caderno de Erros</div>`;
            }
            htmlFeedback += `<p class="font-semibold">${escapeHtml(data.mensagem)}</p>`;
            if (data.comentario) {
                htmlFeedback += `<p class="text-slate-700 dark:text-slate-200 leading-relaxed pt-1 border-t border-current/15"><strong>Comentário:</strong> ${escapeHtml(data.comentario)}</p>`;
            }
            fb.innerHTML = htmlFeedback;
            fb.classList.remove('hidden');

            document.getElementById('questao-stats-' + questaoId).textContent = `Resolvida ${data.vezes_resolvidas}x · Hoje`;

            form.querySelectorAll('input, select').forEach(el => el.disabled = true);
            btn.textContent = 'Respondida hoje';

            const resumoEl = document.getElementById('resumo-questoes-sessao');
            if (resumoEl) {
                resumoEl.textContent = `Hoje: ${questoesRespondidasSessao} respondidas · ${questoesAcertosSessao} acertos`;
            }

            // Atualizar badge de domínio e lista de erros na lateral
            const badge = document.getElementById('badge-estado-topico');
            if (badge && data.estado_classes && (!data.acertou || data.erro_anterior_superado)) {
                badge.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-medium ' + data.estado_classes;
                badge.textContent = `${data.estado_label} (D${data.intervalo_dias})`;
            }

            const listaErros = document.getElementById('lista-erros-sala');
            if (data.acertou && data.erro_anterior_superado && listaErros) {
                listaErros.querySelectorAll(`[data-erro-questao-id="${questaoId}"]`).forEach(el => el.remove());
                if (listaErros.children.length === 0) {
                    listaErros.innerHTML = '<p id="erros-sala-vazio" class="text-xs text-slate-500 dark:text-slate-400">Nenhum erro pendente neste assunto.</p>';
                }
            } else if (!data.acertou && data.erro && listaErros) {
                const vazioErros = document.getElementById('erros-sala-vazio');
                if (vazioErros) vazioErros.remove();
                const novoErro = document.createElement('div');
                novoErro.dataset.erroQuestaoId = String(questaoId);
                novoErro.className = 'p-3 rounded-lg bg-rose-50/70 border border-rose-200/80 dark:bg-rose-950/20 dark:border-rose-900/50 space-y-1 text-xs';
                novoErro.innerHTML = `<span class="font-semibold text-rose-700 dark:text-rose-300 block">${escapeHtml(data.erro.causa_label)}</span><p class="text-slate-700 dark:text-slate-300 leading-snug">${escapeHtml(data.erro.conceito_chave)}</p>`;
                listaErros.prepend(novoErro);
            }

            btn.disabled = true;
            btn.textContent = 'Respondida hoje';
            return false;
        }

        function escapeHtml(str) {
            return String(str ?? '').replace(/[&<>"']/g, m => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
            })[m]);
        }
