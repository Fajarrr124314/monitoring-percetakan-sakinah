<script>
    (() => {
        function syncThemeButtons() {
            const isDark = document.documentElement.classList.contains('dark');
            document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
                btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
                btn.title = isDark ? 'Pindah ke Mode Terang' : 'Pindah ke Mode Gelap';
                const sun = btn.querySelector('[data-theme-icon="sun"]');
                const moon = btn.querySelector('[data-theme-icon="moon"]');
                const label = btn.querySelector('[data-theme-label]');
                if (sun) sun.classList.toggle('hidden', !isDark);
                if (moon) moon.classList.toggle('hidden', isDark);
                if (label) label.textContent = isDark ? 'Terang' : 'Gelap';
            });
        }

        window.toggleSakinahTheme = function () {
            const root = document.documentElement;
            const nextDark = !root.classList.contains('dark');
            const apply = () => {
                root.classList.toggle('dark', nextDark);
                try {
                    localStorage.setItem('sakinah_theme', nextDark ? 'dark' : 'light');
                } catch (_) {}
                syncThemeButtons();
            };

            const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (!reducedMotion && typeof document.startViewTransition === 'function') {
                root.classList.add('theme-transitioning');
                const vt = document.startViewTransition(() => {
                    apply();
                });
                vt.finished.finally(() => {
                    root.classList.remove('theme-transitioning');
                });
            } else {
                apply();
            }
        };

        document.addEventListener('DOMContentLoaded', syncThemeButtons);
        syncThemeButtons();
    })();
</script>
