{{-- Top Page Loading Bar (Biru ke Merah Muda Sakinah) --}}
<div id="topLoadingBar"
     aria-hidden="true"
     class="no-print pointer-events-none fixed top-0 left-0 right-0 z-[70] h-[3px] opacity-0 transition-opacity duration-200">
    <div id="topLoadingProgress"
         class="h-full w-0 bg-[linear-gradient(90deg,#0E94D4_0%,#523285_50%,#B80C6E_100%)] shadow-[0_0_10px_rgba(14,148,212,0.55)] transition-[width] duration-200 ease-out">
    </div>
</div>

<script>
    (() => {
        const bar = document.getElementById('topLoadingBar');
        const prog = document.getElementById('topLoadingProgress');
        let trickleTimer = null;

        window.startTopLoader = function () {
            if (!bar || !prog) return;
            clearInterval(trickleTimer);
            bar.classList.remove('opacity-0');
            bar.classList.add('opacity-100');
            prog.style.width = '22%';

            let pct = 22;
            trickleTimer = setInterval(() => {
                pct = Math.min(88, pct + (88 - pct) * 0.22);
                prog.style.width = pct.toFixed(1) + '%';
            }, 180);
        };

        window.doneTopLoader = function () {
            if (!bar || !prog) return;
            clearInterval(trickleTimer);
            prog.style.width = '100%';
            setTimeout(() => {
                bar.classList.remove('opacity-100');
                bar.classList.add('opacity-0');
                setTimeout(() => {
                    prog.style.width = '0%';
                }, 220);
            }, 120);
        };

        // Link navigation
        document.addEventListener('click', (e) => {
            if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            const link = e.target.closest('a[href]');
            if (!link) return;
            const href = link.getAttribute('href') || '';
            if (!href || href.startsWith('#') || href.startsWith('javascript:') || link.hasAttribute('download')) return;
            if (link.target && link.target !== '_self') return;
            window.startTopLoader();
        });

        // Native form submit() calls (e.g. onchange="this.form.submit()")
        const origSubmit = HTMLFormElement.prototype.submit;
        HTMLFormElement.prototype.submit = function () {
            window.startTopLoader();
            return origSubmit.apply(this, arguments);
        };

        // Regular form submit (skip if awaiting custom confirm modal)
        document.addEventListener('submit', (e) => {
            const form = e.target;
            if (!(form instanceof HTMLFormElement)) return;
            if (form.dataset.confirm && form.dataset.confirmed !== '1') return;
            if (!e.defaultPrevented) {
                window.startTopLoader();
            }
        });

        window.addEventListener('pageshow', () => window.doneTopLoader());
    })();
</script>
