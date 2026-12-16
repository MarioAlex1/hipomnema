<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hipomnema</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600;700&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"IBM Plex Sans"', 'ui-sans-serif', 'system-ui', '-apple-system', 'sans-serif'],
                        mono: ['"IBM Plex Mono"', 'ui-monospace', 'SFMono-Regular', 'Menlo', 'monospace'],
                    },
                },
            },
        };

        (function() {
            const saved = localStorage.getItem('hipomnema_theme');
            const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (saved === 'dark' || (!saved && prefersDark)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }

            if (localStorage.getItem('hipomnema_sidebar') === 'compacto') {
                document.documentElement.classList.add('sidebar-is-collapsed', 'sidebar-no-transition');
            }
        })();
    </script>
    <style>
        @media (min-width: 768px) {
            #app-sidebar {
                transition: width 180ms ease, transform 200ms ease;
            }

            html.sidebar-no-transition #app-sidebar {
                transition: none !important;
            }

            html.sidebar-is-collapsed #app-sidebar,
            #app-sidebar.sidebar-collapsed {
                width: 4.75rem !important;
                padding-left: .75rem;
                padding-right: .75rem;
            }

            html.sidebar-is-collapsed #app-sidebar #sidebar-brand-name,
            html.sidebar-is-collapsed #app-sidebar #sidebar-objective-card,
            html.sidebar-is-collapsed #app-sidebar #sidebar-theme-button,
            html.sidebar-is-collapsed #app-sidebar nav a > span:first-child > span,
            html.sidebar-is-collapsed #app-sidebar nav a > span:not(:first-child),
            html.sidebar-is-collapsed #app-sidebar .sidebar-nav-label,
            html.sidebar-is-collapsed #app-sidebar .sidebar-collapse-label,
            #app-sidebar.sidebar-collapsed #sidebar-brand-name,
            #app-sidebar.sidebar-collapsed #sidebar-objective-card,
            #app-sidebar.sidebar-collapsed #sidebar-theme-button,
            #app-sidebar.sidebar-collapsed nav a > span:first-child > span,
            #app-sidebar.sidebar-collapsed nav a > span:not(:first-child),
            #app-sidebar.sidebar-collapsed .sidebar-nav-label,
            #app-sidebar.sidebar-collapsed .sidebar-collapse-label {
                display: none;
            }

            html.sidebar-is-collapsed #app-sidebar > div:first-child > div:first-child,
            #app-sidebar.sidebar-collapsed > div:first-child > div:first-child {
                justify-content: center;
            }

            html.sidebar-is-collapsed #app-sidebar > div:first-child,
            #app-sidebar.sidebar-collapsed > div:first-child {
                gap: 1rem;
            }

            html.sidebar-is-collapsed #app-sidebar nav,
            #app-sidebar.sidebar-collapsed nav {
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: .5rem;
            }

            html.sidebar-is-collapsed #app-sidebar nav a,
            #app-sidebar.sidebar-collapsed nav a {
                width: 2.75rem;
                height: 2.75rem;
                padding: 0;
                justify-content: center;
                gap: 0;
                border-color: transparent;
                border-radius: .85rem;
            }

            html.sidebar-is-collapsed #app-sidebar nav a > span:first-child,
            #app-sidebar.sidebar-collapsed nav a > span:first-child {
                gap: 0;
            }

            html.sidebar-is-collapsed #app-sidebar nav a > i,
            #app-sidebar.sidebar-collapsed nav a > i {
                margin: 0;
            }

            html.sidebar-is-collapsed #app-sidebar nav a:hover,
            #app-sidebar.sidebar-collapsed nav a:hover {
                transform: translateY(-1px);
            }

            html.sidebar-is-collapsed #app-sidebar #sidebar-collapse-button,
            #app-sidebar.sidebar-collapsed #sidebar-collapse-button {
                width: 2.75rem;
                height: 2.75rem;
                padding: 0;
                justify-content: center;
                border-radius: .85rem;
            }
        }
    </style>
</head>

<body
    class="bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 min-h-screen flex flex-col md:flex-row antialiased transition-colors duration-150">

    <!-- Barra superior mobile -->
    <header
        class="md:hidden flex items-center justify-between px-4 py-3 bg-white border-b border-slate-200 dark:bg-slate-900 dark:border-slate-800 sticky top-0 z-30">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-blue-600 flex items-center justify-center text-white shadow-sm">
                <i data-lucide="brain-circuit" class="w-4 h-4"></i>
            </div>
            <span class="font-bold text-base tracking-tight text-slate-900 dark:text-slate-100">Hipomnema</span>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="alternarTema()" title="Alternar modo claro/escuro"
                aria-label="Alternar modo claro/escuro"
                class="p-2 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 transition">
                <i data-lucide="sun" class="w-4 h-4 hidden dark:block text-amber-400"></i>
                <i data-lucide="moon" class="w-4 h-4 block dark:hidden text-slate-600"></i>
            </button>
            <button type="button" onclick="toggleMobileSidebar()" aria-label="Abrir menu"
                class="p-2 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 transition">
                <i data-lucide="menu" class="w-4 h-4"></i>
            </button>
        </div>
    </header>

    <!-- Backdrop mobile -->
    <div id="sidebar-backdrop" onclick="toggleMobileSidebar()"
        class="fixed inset-0 bg-slate-950/40 backdrop-blur-sm z-30 hidden md:hidden"></div>

    <!-- Sidebar esquerda -->
    <aside id="app-sidebar"
        class="fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-slate-200 dark:bg-slate-900 dark:border-slate-800 flex flex-col justify-between gap-4 p-4 shrink-0 overflow-y-auto transform -translate-x-full md:translate-x-0 md:sticky md:top-0 md:h-screen transition-transform duration-200 ease-out">
        <div class="space-y-5">
            <!-- Marca + Botão de Tema -->
            <div class="flex items-center justify-between px-1">
                <div class="flex items-center gap-2.5">
                    <div
                        class="w-9 h-9 rounded-xl bg-blue-600 flex items-center justify-center text-white shadow-sm shrink-0">
                        <i data-lucide="brain-circuit" class="w-5 h-5"></i>
                    </div>
                    <span id="sidebar-brand-name" class="font-bold text-base tracking-tight text-slate-900 dark:text-slate-100">Hipomnema</span>
                </div>
                <button id="sidebar-theme-button" type="button" onclick="alternarTema()" title="Alternar modo claro/escuro"
                        aria-label="Alternar modo claro/escuro"
                        class="p-2 rounded-lg border border-slate-200 bg-slate-50/70 text-slate-600 hover:bg-slate-100 dark:border-slate-700/80 dark:bg-slate-800/80 dark:text-slate-300 dark:hover:bg-slate-800 transition">
                        <i data-lucide="sun" class="w-4 h-4 hidden dark:block text-amber-400"></i>
                        <i data-lucide="moon" class="w-4 h-4 block dark:hidden text-slate-600"></i>
                </button>
            </div>

            <!-- Card Objetivo Ativo -->
            <div id="sidebar-objective-card"
                class="bg-slate-50/90 border border-slate-200/90 dark:bg-slate-950/60 dark:border-slate-800 rounded-xl p-3 space-y-1">
                <div class="flex items-center justify-between">
                    <span
                        class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-slate-500 font-semibold">Objetivo
                        ativo</span>
                    <i data-lucide="target" class="w-3.5 h-3.5 text-blue-500/80 dark:text-blue-400/80"></i>
                </div>
                <p class="text-xs font-semibold text-slate-900 dark:text-slate-100 leading-snug line-clamp-2">
                    {{ $objetivo?->titulo ?? 'Nenhum objetivo ativo' }}
                </p>
                <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
                    {{ $objetivo?->banca?->nome ?? 'Geral' }} · Prova: {{ $objetivo?->data_prova?->format('d/m/Y') ?? '—' }}
                </p>
            </div>

            <!-- Navegação principal -->
            <nav class="space-y-1 text-sm">
                @php
                    $isDashboard = request()->routeIs('dashboard');
                    $isConhecimentos = request()->routeIs('conhecimentos.*', 'estudar.*');
                    $isFlashcards = request()->routeIs('flashcards.*');
                    $isQuestoes = request()->routeIs('questoes.*');
                    $isPratica = request()->routeIs('pratica.*');
                    $isErros = request()->routeIs('erros.*');
                    $isCronograma = request()->routeIs('cronograma.*');
                @endphp
                <a href="{{ route('dashboard') }}"
                    class="flex items-center justify-between px-3 py-2 rounded-lg transition {{ $isDashboard ? 'bg-white text-slate-900 font-medium border border-slate-200/90 shadow-sm dark:bg-blue-600/15 dark:text-blue-400 dark:border-blue-500/25 dark:shadow-none' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/80 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-slate-200' }}">
                    <span class="flex items-center gap-2.5">
                        <i data-lucide="sun"
                            class="w-4 h-4 shrink-0 {{ $isDashboard ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                        <span>Hoje</span>
                    </span>
                    @if (($resumo['tarefas_hoje'] ?? 0) > 0)
                        <span
                            class="text-[11px] font-mono font-medium bg-amber-50 text-amber-700 border border-amber-200/80 dark:bg-amber-500/20 dark:text-amber-300 dark:border-amber-500/30 px-2 py-0.5 rounded-full">{{ $resumo['tarefas_hoje'] }}</span>
                    @endif
                </a>

                <a href="{{ route('conhecimentos.index') }}"
                    class="flex items-center justify-between px-3 py-2 rounded-lg transition {{ $isConhecimentos ? 'bg-white text-slate-900 font-medium border border-slate-200/90 shadow-sm dark:bg-blue-600/15 dark:text-blue-400 dark:border-blue-500/25 dark:shadow-none' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/80 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-slate-200' }}">
                    <span class="flex items-center gap-2.5">
                        <i data-lucide="network"
                            class="w-4 h-4 shrink-0 {{ $isConhecimentos ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                        <span>Árvore &amp; Edital</span>
                    </span>
                </a>

                <a href="{{ route('flashcards.revisar') }}"
                    class="flex items-center justify-between px-3 py-2 rounded-lg transition {{ $isFlashcards ? 'bg-white text-slate-900 font-medium border border-slate-200/90 shadow-sm dark:bg-blue-600/15 dark:text-blue-400 dark:border-blue-500/25 dark:shadow-none' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/80 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-slate-200' }}">
                    <span class="flex items-center gap-2.5">
                        <i data-lucide="layers"
                            class="w-4 h-4 shrink-0 {{ $isFlashcards ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                        <span>Flashcards</span>
                    </span>
                    @if (($resumo['flashcards_hoje'] ?? 0) > 0)
                        <span
                            class="text-[11px] font-mono font-medium bg-blue-50 text-blue-700 border border-blue-200/80 dark:bg-blue-500/20 dark:text-blue-300 dark:border-blue-500/30 px-2 py-0.5 rounded-full">{{ $resumo['flashcards_hoje'] }}</span>
                    @endif
                </a>

                <a href="{{ route('pratica.index') }}"
                    class="flex items-center justify-between px-3 py-2 rounded-lg transition {{ $isPratica ? 'bg-white text-slate-900 font-medium border border-slate-200/90 shadow-sm dark:bg-blue-600/15 dark:text-blue-400 dark:border-blue-500/25 dark:shadow-none' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/80 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-slate-200' }}">
                    <span class="flex items-center gap-2.5">
                        <i data-lucide="shuffle"
                            class="w-4 h-4 shrink-0 {{ $isPratica ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                        <span>Praticar Questões</span>
                    </span>
                </a>

                <a href="{{ route('questoes.index') }}"
                    class="flex items-center justify-between px-3 py-2 rounded-lg transition {{ $isQuestoes ? 'bg-white text-slate-900 font-medium border border-slate-200/90 shadow-sm dark:bg-blue-600/15 dark:text-blue-400 dark:border-blue-500/25 dark:shadow-none' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/80 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-slate-200' }}">
                    <span class="flex items-center gap-2.5">
                        <i data-lucide="circle-help"
                            class="w-4 h-4 shrink-0 {{ $isQuestoes ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                        <span>Gerenciar Questões</span>
                    </span>
                </a>

                <a href="{{ route('erros.index') }}"
                    class="flex items-center justify-between px-3 py-2 rounded-lg transition {{ $isErros ? 'bg-white text-slate-900 font-medium border border-slate-200/90 shadow-sm dark:bg-blue-600/15 dark:text-blue-400 dark:border-blue-500/25 dark:shadow-none' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/80 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-slate-200' }}">
                    <span class="flex items-center gap-2.5">
                        <i data-lucide="circle-x"
                            class="w-4 h-4 shrink-0 {{ $isErros ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                        <span>Caderno de Erros</span>
                    </span>
                    @if (($resumo['erros_pendentes'] ?? 0) > 0)
                        <span
                            class="text-[11px] font-mono font-medium bg-rose-50 text-rose-700 border border-rose-200/80 dark:bg-rose-500/20 dark:text-rose-300 dark:border-rose-500/30 px-2 py-0.5 rounded-full shrink-0">{{ $resumo['erros_pendentes'] }}</span>
                    @endif
                </a>
                <a href="{{ route('cronograma.index') }}"
                    class="flex items-center justify-between px-3 py-2 rounded-lg transition {{ $isCronograma ? 'bg-white text-slate-900 font-medium border border-slate-200/90 shadow-sm dark:bg-blue-600/15 dark:text-blue-400 dark:border-blue-500/25 dark:shadow-none' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/80 dark:hover:bg-slate-800/60 hover:text-slate-900 dark:hover:text-slate-200' }}">
                    <span class="flex items-center gap-2.5">
                        <i data-lucide="calendar-days"
                            class="w-4 h-4 shrink-0 {{ $isCronograma ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 dark:text-slate-500' }}"></i>
                        <span>Cronograma</span>
                    </span>
                </a>
            </nav>
        </div>

        <div class="hidden md:block pt-3 border-t border-slate-200 dark:border-slate-800">
            <button id="sidebar-collapse-button" type="button" onclick="alternarSidebar()" title="Comprimir menu" aria-label="Comprimir menu"
                class="w-full inline-flex items-center justify-center gap-2 py-2 px-3 rounded-lg border border-slate-200 bg-slate-50/70 text-slate-600 hover:bg-slate-100 dark:border-slate-700/80 dark:bg-slate-800/80 dark:text-slate-300 dark:hover:bg-slate-800 transition text-xs font-medium">
                <i id="sidebar-collapse-icon" data-lucide="panel-left-close" class="w-4 h-4 shrink-0"></i>
                <span class="sidebar-collapse-label">Comprimir menu</span>
            </button>
        </div>
    </aside>

    <!-- Área de conteúdo -->
    <main class="flex-1 min-w-0 p-5 sm:p-6 md:p-8">
        <div class="max-w-6xl mx-auto">
            @if (session('sucesso') && !request()->routeIs('estudar.show'))
                <div id="flash-sucesso"
                    class="mb-5 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 dark:bg-emerald-500/15 dark:border-emerald-500/30 dark:text-emerald-300 text-sm flex items-center justify-between gap-3 transition-opacity duration-300">
                    <span>{{ session('sucesso') }}</span>
                    <button type="button" onclick="fecharFlashSucesso()" aria-label="Fechar aviso"
                        class="text-emerald-600 hover:text-emerald-900 dark:text-emerald-300 dark:hover:text-emerald-100 shrink-0 transition">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            @endif

            @if ($errors->any() && !request()->routeIs('estudar.show'))
                <div
                    class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 dark:bg-rose-500/15 dark:border-rose-500/30 dark:text-rose-300 text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $erro)
                            <li>{{ $erro }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        if (window.lucide) {
            lucide.createIcons();
        }

        function alternarTema() {
            const html = document.documentElement;
            html.classList.toggle('dark');
            localStorage.setItem('hipomnema_theme', html.classList.contains('dark') ? 'dark' : 'light');
        }

        function toggleMobileSidebar() {
            const sidebar = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            sidebar.classList.toggle('-translate-x-full');
            backdrop.classList.toggle('hidden');
        }

        function aplicarEstadoSidebar(compacto) {
            const sidebar = document.getElementById('app-sidebar');
            const botao = sidebar?.querySelector('[onclick="alternarSidebar()"]');
            const icone = document.getElementById('sidebar-collapse-icon');
            if (!sidebar) return;

            document.documentElement.classList.toggle('sidebar-is-collapsed', compacto);
            sidebar.classList.toggle('sidebar-collapsed', compacto);
            localStorage.setItem('hipomnema_sidebar', compacto ? 'compacto' : 'expandido');
            if (botao) {
                botao.title = compacto ? 'Expandir menu' : 'Comprimir menu';
                botao.setAttribute('aria-label', botao.title);
            }
            sidebar.querySelectorAll('nav a').forEach(link => {
                const label = link.querySelector('.sidebar-nav-label, span:first-child > span');
                if (label) link.title = label.textContent.trim();
            });
            if (icone) {
                icone.setAttribute('data-lucide', compacto ? 'panel-left-open' : 'panel-left-close');
                if (window.lucide) lucide.createIcons();
            }
        }

        function alternarSidebar() {
            const sidebar = document.getElementById('app-sidebar');
            aplicarEstadoSidebar(!sidebar?.classList.contains('sidebar-collapsed'));
        }

        aplicarEstadoSidebar(localStorage.getItem('hipomnema_sidebar') === 'compacto');
        requestAnimationFrame(() => {
            document.documentElement.classList.remove('sidebar-no-transition');
        });

        function fecharFlashSucesso() {
            const el = document.getElementById('flash-sucesso');
            if (!el) return;
            el.classList.add('opacity-0');
            setTimeout(() => el.remove(), 300);
        }

        if (document.getElementById('flash-sucesso')) {
            setTimeout(fecharFlashSucesso, 4000);
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                if (typeof fecharModais === 'function') fecharModais();
                if (typeof fecharModalCiclo === 'function') fecharModalCiclo();
                if (typeof fecharModalImportarPacote === 'function') fecharModalImportarPacote();
                if (typeof fecharModaisQuestao === 'function') fecharModaisQuestao();
            }
        });
    </script>

    @include('partials.modais-rapidos')
</body>

</html>
