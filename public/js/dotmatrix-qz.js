/**
 * Helper Cetak RAW Dot-Matrix (Epson LX-310 ESC/P) via QZ Tray, Windows Share, atau Download .prn
 */
window.DotMatrixPrint = (function () {
    async function fetchPayload(rawUrl) {
        const res = await fetch(rawUrl, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });
        if (!res.ok) throw new Error('Gagal mengambil data ESC/P dari server.');
        return await res.json();
    }

    function ensureQzConfig() {
        if (typeof window.qz === 'undefined') {
            throw new Error('Library QZ Tray belum dimuat.');
        }
        // Gunakan mode unsigned standar (di PC kasir cukup centang "Remember this decision" -> Allow sekali saja)
        window.qz.security.setCertificatePromise(function (resolve) { resolve(''); });
        window.qz.security.setSignaturePromise(function () { return function (resolve) { resolve(); }; });
    }

    async function printViaQz(rawUrl, btn) {
        const prevText = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = 'Mengirim ke LX-310...';
        }
        try {
            const payload = await fetchPayload(rawUrl);

            // Jalur 1: Aplikasi Desktop Percetakan Sakinah (langsung ke Windows Spooler RAW tanpa QZ Tray / popup)
            if (window.SakinahDesktop && typeof window.SakinahDesktop.printRawEscp === 'function') {
                const desktopRes = await window.SakinahDesktop.printRawEscp({
                    printer: payload.printer || 'EPSON LX-310',
                    base64: payload.base64,
                });
                if (!desktopRes || !desktopRes.ok) {
                    throw new Error((desktopRes && desktopRes.message) ? desktopRes.message : 'Gagal cetak dari aplikasi desktop.');
                }
                showStatus('Berhasil dikirim ke printer: ' + (desktopRes.printer || payload.printer) + ' (' + payload.paper + ', ' + payload.quality.toUpperCase() + ')', 'ok');
                return;
            }

            // Jalur 2: Browser Web biasa -> pakai QZ Tray
            ensureQzConfig();

            if (!window.qz.websocket.isActive()) {
                await window.qz.websocket.connect({ retries: 1, delay: 0.5 });
            }

            const target = payload.printer || 'EPSON LX-310';
            let printerName = null;
            try {
                printerName = await window.qz.printers.find(target);
            } catch (_) {
                const list = await window.qz.printers.find();
                if (Array.isArray(list) && list.length > 0) {
                    printerName = list.find(n => /lx-?310|epson|dot/i.test(n)) || list[0];
                }
            }
            if (!printerName) {
                throw new Error('Printer "' + target + '" tidak ditemukan di QZ Tray.');
            }

            const config = window.qz.configs.create(printerName);
            await window.qz.print(config, [{
                type: 'raw',
                format: 'command',
                flavor: 'base64',
                data: payload.base64,
            }]);

            showStatus('Berhasil dikirim ke printer: ' + printerName + ' (' + payload.paper + ', ' + payload.quality.toUpperCase() + ')', 'ok');
        } catch (err) {
            const msg = (err && err.message) ? err.message : String(err);
            if (/Unable to establish connection|WebSocket/i.test(msg)) {
                showStatus('QZ Tray belum berjalan di PC ini. Install & jalankan QZ Tray, atau klik "Pratinjau / Unduh .PRN" / "Kirim ke Share Windows".', 'err');
            } else {
                showStatus('Gagal cetak QZ Tray: ' + msg, 'err');
            }
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = prevText;
            }
        }
    }

    async function openPreviewModal(rawUrl) {
        try {
            const payload = await fetchPayload(rawUrl);
            let modal = document.getElementById('dotMatrixModal');
            if (!modal) {
                modal = document.createElement('div');
                modal.id = 'dotMatrixModal';
                modal.className = 'no-print fixed inset-0 z-50 flex items-center justify-center bg-black/55 p-4';
                modal.innerHTML = `
                    <div class="w-full max-w-5xl rounded-2xl border border-[#DDD5CA] bg-white shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EFE9E0] bg-[#FAF7F2] px-5 py-3">
                            <div>
                                <div class="text-sm font-extrabold text-[#241414]">Pratinjau Teks RAW Dot-Matrix (80 Kolom ESC/P · 10 CPI Pica)</div>
                                <div id="dmMeta" class="text-[11px] text-[#6E5C59]"></div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" id="dmDownloadBtn" class="btn-cyan text-xs">Unduh File .PRN</button>
                                <button type="button" onclick="document.getElementById('dotMatrixModal').remove()" class="btn-paper text-xs">Tutup</button>
                            </div>
                        </div>
                        <div class="overflow-auto bg-[#1E1918] p-4">
                            <pre id="dmPre" class="font-mono text-[11px] leading-[1.35] text-[#F5EFE8] whitespace-pre"></pre>
                        </div>
                    </div>`;
                document.body.appendChild(modal);
            }
            document.getElementById('dmMeta').textContent = 'Target: ' + payload.printer + ' · Kertas: ' + payload.paper + ' · Mode: ' + payload.quality.toUpperCase() + ' (10 CPI Pica · 80 Kolom)';
            document.getElementById('dmPre').textContent = payload.preview;
            document.getElementById('dmDownloadBtn').onclick = function () {
                const binStr = atob(payload.base64);
                const bytes = new Uint8Array(binStr.length);
                for (let i = 0; i < binStr.length; i++) bytes[i] = binStr.charCodeAt(i);
                const blob = new Blob([bytes], { type: 'application/octet-stream' });
                const a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = (payload.filename || 'nota-lx310') + '.prn';
                a.click();
                setTimeout(() => URL.revokeObjectURL(a.href), 1500);
            };
        } catch (err) {
            showStatus((err && err.message) ? err.message : 'Gagal memuat pratinjau RAW.', 'err');
        }
    }

    function showStatus(msg, tone) {
        let box = document.getElementById('dmStatusBanner');
        if (!box) {
            box = document.createElement('div');
            box.id = 'dmStatusBanner';
            const anchor = document.getElementById('nota') || document.querySelector('main');
            if (anchor && anchor.parentNode) {
                anchor.parentNode.insertBefore(box, anchor);
            } else {
                document.body.prepend(box);
            }
        }
        box.className = tone === 'ok'
            ? 'no-print mb-4 flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-semibold text-emerald-900'
            : 'no-print mb-4 flex items-center justify-between rounded-xl border border-amber-300 bg-amber-50 px-4 py-2.5 text-xs font-semibold text-amber-950';
        box.innerHTML = '<span></span><button type="button" class="ml-3 font-bold cursor-pointer" onclick="this.parentElement.remove()">&times;</button>';
        box.firstChild.textContent = msg;
    }

    function updateDesktopButtonLabels() {
        if (!window.SakinahDesktop || !window.SakinahDesktop.isDesktop) return;
        document.querySelectorAll('a, button').forEach(function (el) {
            if (!el.textContent) return;
            const txt = el.textContent.trim();
            if (txt === 'Cetak RAW LX-310 (QZ Tray)') {
                el.textContent = 'Cetak RAW LX-310';
            } else if (txt === 'Cetak Langsung QZ') {
                el.textContent = 'Cetak Langsung LX-310';
            } else if (txt === 'Cetak Sekarang (QZ Tray)') {
                el.textContent = 'Cetak Sekarang (LX-310)';
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', updateDesktopButtonLabels);
    } else {
        updateDesktopButtonLabels();
    }

    return { printViaQz, openPreviewModal };
})();
