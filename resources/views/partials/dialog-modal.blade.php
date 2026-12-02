{{-- Custom Pop-up Dialog Modal bergaya Percetakan Sakinah (Espresso Atelier + CMYK) --}}
<div id="sakinahDialogOverlay"
     class="no-print fixed inset-0 z-50 hidden items-end justify-center bg-[#241414]/60 p-0 backdrop-blur-xs transition-opacity duration-150 sm:items-center sm:p-4"
     role="dialog"
     aria-modal="true"
     aria-labelledby="sakinahDialogTitle">
    <div id="sakinahDialogCard"
         class="w-full overflow-hidden rounded-t-2xl border border-[#E6DFD5] bg-white shadow-2xl transition-all duration-150 sm:max-w-md sm:rounded-2xl">
        {{-- CMYK Registration Strip --}}
        <div class="cmyk-bar">
            <span></span><span></span><span></span><span></span>
        </div>

        <div class="p-5 sm:p-6">
            <div class="flex items-start gap-3.5">
                <div id="sakinahDialogIconWrap"
                     class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border">
                    {{-- Icon injected by JS --}}
                </div>
                <div class="min-w-0 flex-1">
                    <h3 id="sakinahDialogTitle" class="text-base font-extrabold tracking-tight text-[#241414]">
                        Konfirmasi
                    </h3>
                    <p id="sakinahDialogMessage" class="mt-1 text-xs leading-relaxed text-[#5C4B48]">
                        Apakah Anda yakin ingin melanjutkan?
                    </p>
                </div>
                <button type="button"
                        id="sakinahDialogCloseBtn"
                        class="rounded-lg p-1 text-[#94827C] transition hover:bg-[#FAF7F2] hover:text-[#241414] cursor-pointer"
                        aria-label="Tutup dialog">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>

            <div id="sakinahDialogDetailWrap" class="mt-3.5 hidden rounded-xl border border-[#E6DFD5] bg-[#FAF7F2] px-3.5 py-2.5">
                <div id="sakinahDialogDetailLabel" class="text-[10px] font-bold uppercase tracking-wider text-[#6E5C59]">Target Data</div>
                <div id="sakinahDialogDetail" class="mt-0.5 break-words font-mono text-xs font-bold text-[#3B2322]"></div>
            </div>

            <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" id="sakinahDialogCancelBtn" class="btn-paper w-full sm:w-auto">
                    Batal
                </button>
                <button type="button" id="sakinahDialogConfirmBtn" class="btn-espresso w-full sm:w-auto">
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>
</div>
