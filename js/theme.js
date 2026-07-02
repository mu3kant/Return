/* =========================================
   JS/THEME.JS — Переключение темы сайта (светлая/тёмная)
   ========================================= */

(function() {
    'use strict';

    const STORAGE_KEY = 'site_theme';
    const DARK_CLASS = 'site-dark';

    function getSavedTheme() {
        try {
            return localStorage.getItem(STORAGE_KEY);
        } catch(e) {
            return null;
        }
    }

    function setTheme(isDark) {
        const body = document.body;
        if (isDark) {
            body.classList.add(DARK_CLASS);
        } else {
            body.classList.remove(DARK_CLASS);
        }
        try {
            localStorage.setItem(STORAGE_KEY, isDark ? 'dark' : 'light');
        } catch(e) {}
        updateToggleIcon(isDark);
    }

    function updateToggleIcon(isDark) {
        document.querySelectorAll('.site-theme-toggle').forEach(btn => {
            if (isDark) {
                btn.innerHTML = `
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="5"/>
                        <line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/>
                        <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/>
                        <line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/>
                        <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>
                    </svg>`;
            } else {
                btn.innerHTML = `
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                    </svg>`;
            }
        });
    }

    function initTheme() {
        const saved = getSavedTheme();
        if (saved === 'dark') {
            setTheme(true);
        } else {
            setTheme(false);
        }

        // Обработчики кликов по переключателям
        document.addEventListener('click', function(e) {
            const btn = e.target.closest('.site-theme-toggle');
            if (!btn) return;
            e.preventDefault();
            const isDark = !document.body.classList.contains(DARK_CLASS);
            setTheme(isDark);
        });
    }

    // Ждём загрузки DOM
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTheme);
    } else {
        initTheme();
    }
})();