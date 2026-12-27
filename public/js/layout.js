(function () {
    'use strict';

    function inicializarIcones() {
        if (window.lucide) window.lucide.createIcons();
    }

    window.toggleMobileSidebar = function () {
        const sidebar = document.getElementById('app-sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        if (!sidebar || !backdrop) return;
        const aberto = sidebar.classList.toggle('-translate-x-full') === false;
        backdrop.classList.toggle('hidden');
        document.querySelector('[aria-controls="app-sidebar"]')?.setAttribute('aria-expanded', aberto ? 'true' : 'false');
    };

    window.aplicarEstadoSidebar = function (compacto) {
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
            botao.setAttribute('aria-expanded', compacto ? 'false' : 'true');
        }
        sidebar.querySelectorAll('nav a').forEach((link) => {
            const label = link.querySelector('.sidebar-nav-label, span:first-child > span');
            if (label) link.title = label.textContent.trim();
        });
        if (icone) {
            icone.setAttribute('data-lucide', compacto ? 'panel-left-open' : 'panel-left-close');
            inicializarIcones();
        }
    };

    window.alternarSidebar = function () {
        const sidebar = document.getElementById('app-sidebar');
        window.aplicarEstadoSidebar(!sidebar?.classList.contains('sidebar-collapsed'));
    };

    window.fecharFlashSucesso = function () {
        const el = document.getElementById('flash-sucesso');
        if (!el) return;
        el.classList.add('opacity-0');
        setTimeout(() => el.remove(), 300);
    };

    inicializarIcones();
    window.aplicarEstadoSidebar(localStorage.getItem('hipomnema_sidebar') === 'compacto');
    requestAnimationFrame(() => document.documentElement.classList.remove('sidebar-no-transition'));

    if (document.getElementById('flash-sucesso')) setTimeout(window.fecharFlashSucesso, 4000);

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        if (typeof window.fecharModais === 'function') window.fecharModais();
        if (typeof window.fecharModalCiclo === 'function') window.fecharModalCiclo();
        if (typeof window.fecharModalImportarPacote === 'function') window.fecharModalImportarPacote();
        if (typeof window.fecharModaisQuestao === 'function') window.fecharModaisQuestao();
    });
})();
