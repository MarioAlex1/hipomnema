/**
 * Hipomnema Theme Manager
 * Modos suportados: 'light' e 'dark'.
 * Usa prefers-color-scheme apenas como fallback inicial quando não há preferência salva.
 * Sincroniza [data-theme], color-scheme e a classe .dark (Tailwind).
 */
(function (global) {
  'use strict';

  const STORAGE_KEY = 'hipomnema_theme';
  const DARK_MEDIA_QUERY = '(prefers-color-scheme: dark)';
  const VALID_THEMES = ['light', 'dark'];

  class ThemeManager {
    constructor() {
      this.mediaQuery =
        typeof window !== 'undefined' && window.matchMedia
          ? window.matchMedia(DARK_MEDIA_QUERY)
          : null;
      this.listeners = new Set();

      this.applyTheme(this.getTheme());
      this.bindUI();
    }

    getTheme() {
      try {
        const stored = localStorage.getItem(STORAGE_KEY);
        if (VALID_THEMES.includes(stored)) {
          return stored;
        }
      } catch (_) {
        // Ignora erro caso localStorage esteja bloqueado
      }
      return this.mediaQuery && this.mediaQuery.matches ? 'dark' : 'light';
    }

    setTheme(theme) {
      const next = VALID_THEMES.includes(theme) ? theme : 'light';
      try {
        localStorage.setItem(STORAGE_KEY, next);
      } catch (_) {
        // Ignora erro caso localStorage esteja bloqueado
      }
      this.applyTheme(next);
      return next;
    }

    toggle() {
      const next = this.getTheme() === 'dark' ? 'light' : 'dark';
      return this.setTheme(next);
    }

    applyTheme(theme) {
      if (typeof document === 'undefined') return;
      const resolved = VALID_THEMES.includes(theme) ? theme : 'light';
      const root = document.documentElement;

      root.setAttribute('data-theme', resolved);
      root.style.colorScheme = resolved;
      root.classList.toggle('dark', resolved === 'dark');

      this.syncUI(resolved);
      this.listeners.forEach((listener) => listener(resolved));
    }

    syncUI(resolved) {
      if (typeof document === 'undefined') return;
      const isDark = resolved === 'dark';
      document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
        const label = isDark ? 'Ativar modo claro' : 'Ativar modo escuro';
        btn.setAttribute('title', label);
        btn.setAttribute('aria-label', label);
      });
    }

    bindUI() {
      if (typeof document === 'undefined') return;
      document.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-theme-toggle]');
        if (!btn) return;
        this.toggle();
      });
    }

    subscribe(listener) {
      this.listeners.add(listener);
      listener(this.getTheme());
      return () => this.listeners.delete(listener);
    }
  }

  const manager = new ThemeManager();
  global.hipomnemaTheme = manager;

  global.alternarTema = function () {
    return manager.toggle();
  };
})(window);
