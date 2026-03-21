/* ═══════════════════════════════════════════════
   dark-mode.js — Theme Toggle
   Include in every page:
   <script src="dark-mode.js"></script>
   ═══════════════════════════════════════════════ */

(function () {
    'use strict';

    const STORAGE_KEY = 'app_theme'; // localStorage key

    // ── 1. Apply theme (from localStorage or system preference) ──
    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem(STORAGE_KEY, theme);

        // Update button icon
        const btn = document.getElementById('darkToggleBtn');
        if (btn) {
            btn.textContent = theme === 'dark' ? '☀️' : '🌙';
            btn.title = theme === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode';
        }
    }

    // ── 2. Load saved theme ──
    function loadTheme() {
        const saved = localStorage.getItem(STORAGE_KEY);
        if (saved) return saved;

        // Check system dark mode preference
        if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            return 'dark';
        }
        return 'light';
    }

    // ── 3. Toggle function ──
    function toggleTheme() {
        const current = document.documentElement.getAttribute('data-theme') || 'light';
        applyTheme(current === 'dark' ? 'light' : 'dark');
    }

    // ── 4. Inject button into page ──
    function injectToggleButton() {
        // Skip if already exists
        if (document.getElementById('darkToggleBtn')) return;

        const btn = document.createElement('button');
        btn.id = 'darkToggleBtn';
        btn.className = 'dark-toggle-btn';
        btn.setAttribute('aria-label', 'Toggle dark mode');
        btn.onclick = toggleTheme;

        document.body.appendChild(btn);
    }

    // ── 5. Prevent FOUC (Flash of Unstyled Content) ──
    // Set theme before page renders
    const initialTheme = loadTheme();
    document.documentElement.setAttribute('data-theme', initialTheme);

    // ── 6. Inject button on DOM ready ──
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            injectToggleButton();
            applyTheme(initialTheme); // also set the button icon
        });
    } else {
        // Already ready
        injectToggleButton();
        applyTheme(initialTheme);
    }

    // ── 7. Listen for system theme change ──
    if (window.matchMedia) {
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function (e) {
            // Only auto-switch if user hasn't manually set a preference
            if (!localStorage.getItem(STORAGE_KEY)) {
                applyTheme(e.matches ? 'dark' : 'light');
            }
        });
    }

})();
