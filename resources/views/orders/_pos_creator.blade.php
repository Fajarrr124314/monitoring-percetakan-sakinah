@php
    use App\Models\Order;
    use App\Models\PriceTier;
    use App\Services\NotaFormatter;

    $isAdmin = auth()->user()?->isAdmin() ?? false;
    $categories = $products->pluck('category')->filter()->unique()->values();
    $priceTiers = $priceTiers ?? PriceTier::orderBy('sort_order')->orderBy('id')->get();
    $defaultTier = $priceTiers->firstWhere('is_default', true) ?? $priceTiers->first();
    $posProductsPayload = $products->map(function ($p) {
        return array_merge($p->toArray(), ['tier_prices' => $p->tierPriceMap()]);
    })->values();
@endphp

<div id="posOrderApp" class="space-y-4">
    {{-- Notifikasi Mengambang: Order Berhasil Dibuat --}}
    <div id="posSuccessToast"
         role="status"
         aria-live="polite"
         class="fixed top-4 right-4 z-[60] hidden w-[calc(100%-2rem)] max-w-md rounded-2xl border border-emerald-200 bg-white/95 p-4 shadow-2xl ring-1 ring-emerald-500/20 backdrop-blur-md transition-all dark:border-emerald-800/70 dark:bg-[#1E1615]/95">
        <div class="flex items-start gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-sm">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <polyline points="20 6 9 17 4 12" />
                </svg>
            </span>
            <div class="min-w-0 flex-1">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-extrabold text-emerald-800 dark:text-emerald-300">Order Berhasil Dibuat!</h3>
                        <p id="toastOrderMeta" class="mt-0.5 text-xs font-medium text-slate-600 dark:text-[#D5C7C0]"></p>
                    </div>
                    <button type="button"
                            onclick="hidePosSuccessToast()"
                            class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-[#2F2321] cursor-pointer"
                            aria-label="Tutup notifikasi">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
                <div id="toastOrderSummary" class="mt-2 rounded-xl border border-emerald-100 bg-emerald-50/70 px-3 py-2 text-xs dark:border-emerald-900/50 dark:bg-emerald-950/30"></div>
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <a id="toastShowLink" href="#" class="btn-sakinah py-1.5 px-3 text-xs">
                        Buka &amp; Cetak Nota
                    </a>
                    <button type="button" onclick="hidePosSuccessToast()" class="btn-paper py-1.5 px-3 text-xs">
                        Order Lagi
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Mini Toast Keranjang --}}
    <div id="posCartMiniToast"
         class="fixed bottom-20 right-4 z-40 hidden items-center gap-2 rounded-xl bg-[#241414] px-3.5 py-2.5 text-xs font-bold text-white shadow-xl lg:bottom-5 dark:bg-[#0E94D4]">
        <svg class="h-4 w-4 text-emerald-400 dark:text-white" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
        <span id="posCartMiniToastText">Item ditambahkan</span>
    </div>

    {{-- Toolbar Pencarian, Filter Kategori & Keranjang --}}
    <div class="sakinah-card p-3.5 space-y-3">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="relative flex-1 max-w-xl">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                </span>
                <input type="text"
                       id="posSearchInput"
                       oninput="filterPosCards()"
                       placeholder="Cari bahan atau layanan percetakan (Flexy, Stiker, X-Banner, Brosur...)..."
                       class="sakinah-input pl-9">
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($priceTiers->isNotEmpty())
                    <div class="flex items-center gap-1.5 rounded-xl border border-[#0E94D4]/30 bg-sky-50/70 px-2.5 py-1 dark:border-[#0E94D4]/40 dark:bg-sky-950/30">
                        <span class="text-[11px] font-bold text-[#0E82C4] dark:text-[#67E8F9]">Harga:</span>
                        <select id="posPriceTierId" onchange="onPosPriceTierChange(this.value)" class="bg-transparent text-xs font-extrabold text-[#241414] focus:outline-none cursor-pointer dark:text-white">
                            @foreach ($priceTiers as $tier)
                                <option value="{{ $tier->id }}" @selected($defaultTier && $tier->id === $defaultTier->id)>{{ $tier->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <button type="button"
                        id="posCartBadgeBtn"
                        onclick="openCartCheckoutModal()"
                        class="hidden btn-sakinah text-xs">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                    <span id="posCartBadgeLabel">Keranjang (0)</span>
                </button>
                <a href="{{ route('orders.create', array_merge(request()->query(), ['mode' => 'classic'])) }}" class="btn-paper text-xs">
                    Mode Form Lengkap
                </a>
                <a href="{{ route('orders.index') }}" class="btn-paper text-xs">
                    Daftar Pesanan
                </a>
            </div>
        </div>

        {{-- Filter Pill Kategori --}}
        <div class="flex flex-wrap items-center gap-1.5 border-t border-slate-100 pt-2.5 dark:border-[#322422]">
            <button type="button"
                    data-cat-pill="all"
                    onclick="selectPosCategory('all')"
                    class="pos-cat-pill rounded-full border px-3 py-1 text-xs font-bold transition cursor-pointer bg-[#3B2322] border-[#3B2322] text-white dark:bg-[#0E94D4] dark:border-[#0E94D4]">
                Semua ({{ $products->count() }})
            </button>
            @foreach ($categories as $cat)
                <button type="button"
                        data-cat-pill="{{ $cat }}"
                        onclick="selectPosCategory(@js($cat))"
                        class="pos-cat-pill rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-semibold text-slate-600 transition hover:border-[#0E94D4] hover:text-[#0E94D4] dark:border-[#3F2E2B] dark:bg-[#271C1B] dark:text-[#D5C7C0] cursor-pointer">
                    {{ $cat }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Petunjuk Singkat --}}
    <div class="flex flex-wrap items-center justify-between gap-2 px-1 text-xs text-slate-500 dark:text-[#B8A8A0]">
        <span>Klik salah satu kotak bahan/layanan di bawah untuk membuka form mengambang &amp; input pesanan.</span>
        <span id="posVisibleCount" class="font-mono font-semibold">{{ $products->count() }} produk tersedia</span>
    </div>

    {{-- Grid Kotak-Kotak Layanan / Bahan --}}
    <div id="posProductGrid" class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4">
        @foreach ($products as $p)
            @php
                $isLow = $p->isLowStock();
                $isOut = $p->isOutOfStock();
                $stockBadgeClass = ! $p->track_stock
                    ? 'bg-slate-100 text-slate-600 dark:bg-[#2B201E] dark:text-[#B8A8A0]'
                    : ($isOut
                        ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300'
                        : ($isLow
                            ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300'
                            : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300'));
                $stockLabel = ! $p->track_stock
                    ? 'Non-Stok'
                    : ($isOut
                        ? 'Stok Habis'
                        : 'Stok: ' . rtrim(rtrim(number_format((float) $p->stock, 2, '.', ''), '0'), '.') . ' ' . $p->stock_unit);
            @endphp
            <button type="button"
                    onclick="openPosModalForProduct({{ $p->id }})"
                    data-product-card
                    data-product-id="{{ $p->id }}"
                    data-product-name="{{ strtolower($p->name) }}"
                    data-product-code="{{ strtolower($p->code) }}"
                    data-product-category="{{ $p->category }}"
                    class="group sakinah-card relative flex flex-col justify-between overflow-hidden p-4 text-left transition duration-150 hover:-translate-y-0.5 hover:border-[#0E94D4] hover:shadow-lg focus:outline-none focus:ring-2 focus:ring-[#0E94D4]/40 cursor-pointer">
                <span class="pointer-events-none absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-[#0E94D4] via-[#523285] to-[#B80C6E] opacity-70 transition group-hover:opacity-100"></span>

                <div class="space-y-2.5 pt-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[10px] font-bold text-slate-600 dark:bg-[#2A1F1E] dark:text-[#D5C7C0]">
                            {{ $p->code }}
                        </span>
                        <span data-stock-badge="{{ $p->id }}" class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $stockBadgeClass }}">
                            {{ $stockLabel }}
                        </span>
                    </div>

                    <div>
                        <div class="text-[11px] font-semibold uppercase tracking-wide text-[#0E82C4] dark:text-[#67E8F9]">
                            {{ $p->category }}
                        </div>
                        <h3 class="mt-0.5 line-clamp-2 text-sm font-extrabold leading-snug text-slate-900 group-hover:text-[#0E82C4] dark:text-[#F5EFE8] dark:group-hover:text-[#67E8F9]">
                            {{ $p->name }}
                        </h3>
                    </div>
                </div>

                <div class="mt-4 flex items-end justify-between gap-2 border-t border-slate-100 pt-3 dark:border-[#322422]">
                    <div>
                        <div class="text-[10px] font-semibold text-slate-400 dark:text-[#9F8F89]">
                            Harga {{ $p->pricing_unit === 'm2' ? 'per m²' : 'per ' . $p->unit_label }}
                        </div>
                        <div data-card-price="{{ $p->id }}" class="font-mono text-base font-extrabold text-[#B80C6E] tabular-nums dark:text-[#F472B6]">
                            {{ NotaFormatter::rupiah($p->price) }}
                        </div>
                    </div>

                    <span class="inline-flex items-center gap-1 rounded-xl bg-sky-50 px-2.5 py-1.5 text-[11px] font-bold text-[#0E82C4] transition group-hover:bg-gradient-to-r group-hover:from-[#0E82C4] group-hover:to-[#B80C6E] group-hover:text-white dark:bg-[#2A1F1E] dark:text-[#67E8F9]">
                        <span>+ Pilih</span>
                    </span>
                </div>
            </button>
        @endforeach
    </div>

    <div id="posEmptyState" class="hidden sakinah-card p-10 text-center text-sm text-slate-500 dark:text-[#B8A8A0]">
        Tidak ada bahan atau layanan yang cocok dengan pencarian Anda.
    </div>

    {{-- Floating Sticky Cart Bar (muncul di bawah jika ada >= 1 item di keranjang) --}}
    <div id="posFloatingCartBar"
         class="fixed inset-x-3 bottom-20 z-30 mx-auto hidden max-w-3xl items-center justify-between gap-3 rounded-2xl border border-[#0E94D4]/40 bg-white/95 px-4 py-3 shadow-2xl backdrop-blur-md lg:bottom-5 dark:border-[#0E94D4]/50 dark:bg-[#241817]/95">
        <div class="min-w-0">
            <div class="text-xs font-extrabold text-slate-900 dark:text-[#F5EFE8]" id="posCartBarTitle">Keranjang Order (0 item)</div>
            <div class="truncate text-[11px] text-slate-500 dark:text-[#C7B8B1]" id="posCartBarSubtitle">Klik kotak lain untuk tambah item, atau lanjut bayar.</div>
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <button type="button" onclick="clearPosCart()" class="btn-paper py-1.5 px-3 text-xs">Kosongkan</button>
            <button type="button" onclick="openCartCheckoutModal()" class="btn-sakinah py-2 px-4 text-xs">
                Lanjut Selesaikan &rarr;
            </button>
        </div>
    </div>
</div>

{{-- CONTAINER MENGAMBANG (FLOATING ORDER MODAL) --}}
<div id="posOrderModal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="posModalTitle"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/65 p-3 backdrop-blur-xs sm:p-5">
    <div class="flex max-h-[92vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-[#3A2B29] dark:bg-[#1E1615]">
        {{-- Modal Header --}}
        <div class="border-b border-slate-200 bg-slate-50/80 px-4 py-3.5 sm:px-6 dark:border-[#352725] dark:bg-[#241A19]">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="posModalBadge" class="rounded-md bg-gradient-to-r from-[#0E82C4] to-[#B80C6E] px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-white">
                            Order Baru
                        </span>
                        <span id="posModalStockPill" class="hidden rounded-full px-2 py-0.5 text-[10px] font-bold"></span>
                    </div>
                    <h2 id="posModalTitle" class="mt-1 truncate text-base font-extrabold text-slate-900 dark:text-[#F5EFE8]">
                        Isi Detail Pesanan
                    </h2>
                </div>
                <button type="button"
                        onclick="closePosModal()"
                        class="rounded-xl p-1.5 text-slate-400 transition hover:bg-slate-200/70 hover:text-slate-800 dark:hover:bg-[#352725] dark:hover:text-white cursor-pointer"
                        aria-label="Tutup form">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            {{-- Step Switcher --}}
            <div class="mt-3 grid grid-cols-2 gap-2">
                <button type="button"
                        id="tabStep1Btn"
                        onclick="switchPosStep(1)"
                        class="flex items-center justify-center gap-2 rounded-xl border px-3 py-2 text-xs font-bold transition cursor-pointer">
                    <span class="flex h-5 w-5 items-center justify-center rounded-full text-[11px] font-extrabold">1</span>
                    <span>Detail Cetakan &amp; Ukuran</span>
                </button>
                <button type="button"
                        id="tabStep2Btn"
                        onclick="goToPosStep2()"
                        class="flex items-center justify-center gap-2 rounded-xl border px-3 py-2 text-xs font-bold transition cursor-pointer">
                    <span class="flex h-5 w-5 items-center justify-center rounded-full text-[11px] font-extrabold">2</span>
                    <span>Pelanggan, Pembayaran &amp; Selesai</span>
                </button>
            </div>
        </div>

        {{-- Modal Body (Scrollable) --}}
        <div id="posModalBody" class="flex-1 space-y-4 overflow-y-auto p-4 sm:p-6">
            {{-- Validation Errors --}}
            <div id="posModalErrorBox" class="hidden rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-900 dark:border-rose-800/60 dark:bg-rose-950/40 dark:text-rose-200">
                <div class="font-bold">Periksa isian berikut:</div>
                <ul id="posModalErrorList" class="mt-1 list-disc pl-5"></ul>
            </div>

            {{-- STEP 1: DETAIL ITEM --}}
            <div id="posStep1Pane" class="space-y-4">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="sakinah-label">Bahan / Layanan Terpilih</label>
                        <select id="mItemProductId" onchange="onModalProductChange()" class="sakinah-input font-semibold">
                            @foreach ($products as $p)
                                <option value="{{ $p->id }}">
                                    {{ $p->code }} — {{ $p->name }} ({{ $p->pricing_unit === 'm2' ? 'per m²' : 'per ' . $p->unit_label }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="sakinah-label">Nama Pekerjaan / File</label>
                        <input type="text" id="mItemDesc" placeholder="Misal: SPANDUK TOKO BERKAH" class="sakinah-input">
                    </div>

                    <div>
                        <label class="sakinah-label">Finishing / Catatan Item</label>
                        <input type="text" id="mItemNotes" placeholder="Mata ayam / Laminasi / Potong pas" class="sakinah-input">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div>
                        <label class="sakinah-label">Jumlah (Qty)</label>
                        <input type="number" min="1" id="mItemQty" value="1" oninput="recalcModalItem()" class="sakinah-input font-mono">
                    </div>
                    <div>
                        <label class="sakinah-label">Lebar</label>
                        <input type="number" step="any" min="0.01" id="mItemWidth" value="100" oninput="recalcModalItem()" class="sakinah-input font-mono">
                    </div>
                    <div>
                        <label class="sakinah-label">Tinggi</label>
                        <input type="number" step="any" min="0.01" id="mItemHeight" value="100" oninput="recalcModalItem()" class="sakinah-input font-mono">
                    </div>
                    <div>
                        <label class="sakinah-label">Satuan Ukuran</label>
                        <select id="mItemUnit" onchange="recalcModalItem()" class="sakinah-input">
                            <option value="cm">cm</option>
                            <option value="m">m</option>
                            <option value="mm">mm</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label class="sakinah-label">Harga Satuan (Rp) @if (! $isAdmin) <span class="text-[10px] font-normal text-[#6E5C59]">(Terkunci)</span> @endif</label>
                        <input type="number" min="0" id="mItemPrice" value="0" oninput="recalcModalItem()" @if (! $isAdmin) readonly @endif class="sakinah-input font-mono @if (! $isAdmin) bg-slate-100/80 text-slate-600 cursor-not-allowed dark:bg-[#2F2321]/60 @endif">
                        <input type="hidden" id="mItemHpp" value="0">
                    </div>
                    <div>
                        <label class="sakinah-label">Biaya Desain (Rp)</label>
                        <input type="number" min="0" id="mItemDesign" value="0" oninput="recalcModalItem()" class="sakinah-input font-mono">
                    </div>
                    <div>
                        <label class="sakinah-label">Biaya Lain Item (Rp)</label>
                        <input type="number" min="0" id="mItemOther" value="0" oninput="recalcModalItem()" class="sakinah-input font-mono">
                    </div>
                </div>

                {{-- Preview Hitungan Item --}}
                <div class="rounded-xl border border-sky-200 bg-sky-50/70 p-3.5 dark:border-sky-900/60 dark:bg-sky-950/30">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wide text-[#0E82C4] dark:text-[#67E8F9]" id="mItemDimPreview">1.00 x 1.00 m</div>
                            <div class="text-[11px] text-slate-500 dark:text-[#B8A8A0]" id="mItemFormulaPreview">Harga dihitung otomatis sesuai ukuran &amp; jumlah</div>
                        </div>
                        <div class="text-right">
                            <div class="text-[11px] font-semibold text-slate-500 dark:text-[#B8A8A0]">Subtotal Item Ini</div>
                            <div id="mItemSubPreview" class="font-mono text-lg font-extrabold text-[#B80C6E] tabular-nums dark:text-[#F472B6]">Rp 0</div>
                        </div>
                    </div>
                </div>

                {{-- Daftar Item Lain di Keranjang (jika sudah ada) --}}
                <div id="posStep1CartWrap" class="hidden rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-[#352725] dark:bg-[#271C1B]">
                    <div class="mb-2 flex items-center justify-between text-xs font-bold text-slate-700 dark:text-[#E5D7CF]">
                        <span>Item yang sudah masuk keranjang:</span>
                        <button type="button" onclick="goToPosStep2()" class="text-[#0E82C4] hover:underline cursor-pointer">Lihat Semua &rarr;</button>
                    </div>
                    <div id="posStep1CartList" class="space-y-1.5 text-xs"></div>
                </div>
            </div>

            {{-- STEP 2: PELANGGAN, JADWAL & PEMBAYARAN --}}
            <div id="posStep2Pane" class="hidden space-y-4">
                {{-- Ringkasan Item Order --}}
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-2.5 dark:border-[#352725] dark:bg-[#271C1B]">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-xs font-extrabold uppercase tracking-wide text-slate-700 dark:text-[#E5D7CF]">
                            Daftar Item Pesanan (<span id="mOrderItemCount">0</span>)
                        </h3>
                        <button type="button" onclick="addAnotherProductFromModal()" class="btn-cyan py-1 px-2.5 text-[11px]">
                            + Tambah Kotak Produk Lain
                        </button>
                    </div>
                    <div id="mCartSummaryList" class="divide-y divide-slate-200/80 dark:divide-[#352725]"></div>
                </div>

                {{-- Informasi Pelanggan & Order --}}
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="sakinah-label">Pelanggan *</label>
                        <select id="mCustomerId" onchange="toggleModalNewCustomer(true)" class="sakinah-input">
                            @foreach ($customers as $c)
                                <option value="{{ $c->id }}">
                                    {{ $c->name }}{{ $c->phone ? " ({$c->phone})" : '' }}
                                </option>
                            @endforeach
                            <option value="new">+ Tambah Pelanggan Baru...</option>
                        </select>
                    </div>
                    <div id="mCustomerPhoneWrap">
                        <label class="sakinah-label">No. HP / WhatsApp <span class="text-[10px] font-normal text-emerald-700 dark:text-emerald-300">(untuk WA Selesai)</span></label>
                        <input type="text" id="mCustomerPhone" placeholder="Contoh: 081234567890" class="sakinah-input font-mono">
                    </div>

                    {{-- Inline Pelanggan Baru --}}
                    <div id="mNewCustomerBox" class="sm:col-span-2 hidden grid grid-cols-1 gap-3 rounded-xl border border-dashed border-[#0E94D4] bg-sky-50/50 p-3.5 sm:grid-cols-3 dark:bg-sky-950/20">
                        <div>
                            <label class="sakinah-label">Nama Pelanggan Baru *</label>
                            <input type="text" id="mNcName" placeholder="Contoh: TOKO BERKAH" class="sakinah-input">
                        </div>
                        <div>
                            <label class="sakinah-label">No. Telepon / WA</label>
                            <input type="text" id="mNcPhone" placeholder="08..." class="sakinah-input">
                        </div>
                        <div>
                            <label class="sakinah-label">Kota</label>
                            <input type="text" id="mNcCity" value="Karawang" class="sakinah-input">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="sakinah-label">Alamat</label>
                            <input type="text" id="mNcAddress" class="sakinah-input">
                        </div>
                        <div>
                            <label class="sakinah-label">Provinsi</label>
                            <input type="text" id="mNcProvince" value="Jawa Barat" class="sakinah-input">
                        </div>
                    </div>

                    <div>
                        <label class="sakinah-label">Judul / Nama Pekerjaan Order</label>
                        <input type="text" id="mOrderTitle" placeholder="Misal: Spanduk Promo Akhir Tahun" class="sakinah-input">
                    </div>
                    <div>
                        <label class="sakinah-label">Karyawan / Kasir / Designer</label>
                        <input type="text" id="mCreatorName" value="{{ auth()->user()?->name ?? 'Designer' }}" class="sakinah-input">
                    </div>
                    <div>
                        <label class="sakinah-label">Tgl. Order</label>
                        <input type="datetime-local" id="mOrderDate" value="{{ now('Asia/Jakarta')->format('Y-m-d\TH:i') }}" class="sakinah-input">
                    </div>
                    <div>
                        <label class="sakinah-label">Estimasi Selesai</label>
                        <input type="datetime-local" id="mDueAt" class="sakinah-input">
                    </div>
                    <div>
                        <label class="sakinah-label">Status Awal</label>
                        <select id="mOrderStatus" class="sakinah-input">
                            @foreach (Order::STATUSES as $k => $lbl)
                                <option value="{{ $k }}" @selected($k === 'order')>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if ($priceTiers->isNotEmpty())
                        <div>
                            <label class="sakinah-label">Kategori Harga Dipakai</label>
                            <select id="mPriceTierId" onchange="onPosPriceTierChange(this.value)" class="sakinah-input font-semibold">
                                @foreach ($priceTiers as $tier)
                                    <option value="{{ $tier->id }}" @selected($defaultTier && $tier->id === $defaultTier->id)>{{ $tier->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div>
                        <label class="sakinah-label">Keterangan Status (opsional)</label>
                        <input type="text" id="mStatusNote" placeholder="Kosong = otomatis sesuai status" class="sakinah-input">
                    </div>
                </div>

                {{-- Ringkasan Biaya & Pembayaran --}}
                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 space-y-3 dark:border-[#352725] dark:bg-[#271C1B]">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div class="space-y-2.5 text-xs">
                            <div class="text-[11px] font-extrabold uppercase tracking-wide text-slate-600 dark:text-[#C7B8B1]">Ringkasan Tagihan</div>
                            <div class="flex justify-between">
                                <span class="text-slate-500 dark:text-[#B8A8A0]">Subtotal Item:</span>
                                <span id="mSumSubtotal" class="font-mono font-bold tabular-nums">Rp 0</span>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <div>
                                    <label class="sakinah-label">Diskon (Rp) @if (! $isAdmin) <span class="text-[10px] font-normal text-[#6E5C59]">(Terkunci)</span> @endif</label>
                                    <input type="number" min="0" id="mDiscount" value="0" oninput="recalcModalTotals()" @if (! $isAdmin) readonly @endif class="sakinah-input font-mono @if (! $isAdmin) bg-slate-100/80 text-slate-500 cursor-not-allowed dark:bg-[#2F2321]/60 @endif">
                                </div>
                                <div>
                                    <label class="sakinah-label">PPN (%)</label>
                                    <input type="number" min="0" max="100" step="0.01" id="mTaxPct" value="{{ $settings->default_tax_percent }}" oninput="recalcModalTotals()" class="sakinah-input font-mono">
                                </div>
                                <div>
                                    <label class="sakinah-label">Biaya Lain</label>
                                    <input type="number" min="0" id="mOtherCost" value="0" oninput="recalcModalTotals()" class="sakinah-input font-mono">
                                </div>
                            </div>
                            <div class="flex justify-between border-t border-slate-200 pt-2 text-sm font-extrabold text-slate-900 dark:border-[#3A2B29] dark:text-[#F5EFE8]">
                                <span>Total Tagihan:</span>
                                <span id="mSumTotal" class="font-mono text-[#B80C6E] tabular-nums dark:text-[#F472B6]">Rp 0</span>
                            </div>
                            @if ($isAdmin)
                                <div class="flex justify-between text-[11px] text-slate-500 dark:text-[#B8A8A0]">
                                    <span>Estimasi HPP Bahan:</span>
                                    <span id="mSumHpp" class="font-mono tabular-nums">Rp 0</span>
                                </div>
                                <div class="flex justify-between text-[11px] font-bold text-emerald-700 dark:text-emerald-400">
                                    <span>Estimasi Laba Kotor:</span>
                                    <span id="mSumProfit" class="font-mono tabular-nums">Rp 0</span>
                                </div>
                            @endif
                        </div>

                        <div class="space-y-3 text-xs">
                            <div class="text-[11px] font-extrabold uppercase tracking-wide text-slate-600 dark:text-[#C7B8B1]">Pembayaran Kasir</div>

                            <div>
                                <label class="sakinah-label">Metode Pembayaran</label>
                                <select id="mPayMethod" onchange="onModalPayMethodChange()" class="sakinah-input font-semibold">
                                    <option value="cash">Cash (Tunai)</option>
                                    <option value="transfer">Transfer / QRIS</option>
                                    <option value="unpaid">Belum Bayar (Piutang)</option>
                                </select>
                            </div>

                            <div id="mMoneyInputGroup" class="space-y-2">
                                <div class="flex flex-wrap items-center justify-between gap-1.5">
                                    <label id="mMoneyLabel" class="sakinah-label mb-0">Uang Cash dari Konsumen (Rp)</label>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" onclick="fillModalExactMoney()" class="rounded-md bg-sky-50 px-2 py-0.5 text-[10px] font-bold text-[#0E82C4] hover:bg-sky-100 dark:bg-sky-950/40 dark:text-[#67E8F9] cursor-pointer">
                                            Uang Pas
                                        </button>
                                        <button type="button" id="mBtnHalfDp" onclick="fillModalHalfMoney()" class="rounded-md bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-800 hover:bg-amber-100 dark:bg-amber-950/40 dark:text-amber-300 cursor-pointer">
                                            DP 50%
                                        </button>
                                    </div>
                                </div>
                                <input type="number"
                                       min="0"
                                       id="mCustomerMoney"
                                       placeholder="Masukkan uang dari konsumen..."
                                       oninput="recalcModalChange()"
                                       class="sakinah-input font-mono text-sm font-bold">
                                <p class="text-[10px] text-slate-500 dark:text-[#B8A8A0]">
                                    Isi sesuai/lebih dari Total Tagihan untuk <strong>Lunas</strong>, atau isi sebagian untuk <strong>DP (Belum Lunas)</strong>.
                                </p>
                            </div>

                            <div id="mTransferRefGroup" class="hidden">
                                <label class="sakinah-label">Bank / Catatan Transfer (Opsional)</label>
                                <input type="text" id="mPaymentRef" placeholder="Contoh: BCA / BRI / QRIS" class="sakinah-input">
                            </div>

                            {{-- Ringkasan Status & Kembalian Live --}}
                            <div class="rounded-xl border border-slate-200 bg-white p-3 space-y-1.5 dark:border-[#3A2B29] dark:bg-[#1E1615]">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-semibold text-slate-500 dark:text-[#B8A8A0]">Status Pembayaran:</span>
                                    <span id="mPayStatusBadge" class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[10px] font-extrabold text-amber-800 dark:bg-amber-950/50 dark:text-amber-300">
                                        BELUM LUNAS
                                    </span>
                                </div>
                                <div id="mPayDueRow" class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] text-slate-500 dark:text-[#B8A8A0]">Sisa Tagihan (Piutang):</span>
                                    <span id="mPayDueLbl" class="font-mono text-xs font-extrabold text-[#B80C6E] tabular-nums dark:text-[#F472B6]">Rp 0</span>
                                </div>
                                <div id="mPayChangeRow" class="flex items-center justify-between gap-2 border-t border-slate-100 pt-1.5 dark:border-[#322422]">
                                    <span class="text-xs font-bold text-slate-700 dark:text-[#E5D7CF]">Kembalian Konsumen:</span>
                                    <span id="mCashChangeLbl" class="font-mono text-sm font-extrabold text-emerald-700 tabular-nums dark:text-emerald-400">Rp 0</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Footer --}}
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50/90 px-4 py-3 sm:px-6 dark:border-[#352725] dark:bg-[#241A19]">
            <div id="posFooterStep1" class="flex w-full flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between">
                <button type="button" onclick="closePosModal()" class="btn-paper w-full sm:w-auto">Batal</button>
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <button type="button" onclick="commitItemAndPickAnother()" class="btn-cyan w-full sm:w-auto text-xs">
                        + Masuk Keranjang &amp; Pilih Kotak Lain
                    </button>
                    <button type="button" onclick="goToPosStep2()" class="btn-sakinah w-full sm:w-auto text-xs">
                        Lanjut ke Pelanggan &amp; Bayar &rarr;
                    </button>
                </div>
            </div>

            <div id="posFooterStep2" class="hidden w-full flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" onclick="switchPosStep(1)" class="btn-paper text-xs">&larr; Kembali ke Item</button>
                    <button type="button" onclick="addAnotherProductFromModal()" class="btn-paper text-xs">+ Pilih Produk Lain</button>
                </div>
                <button type="button" id="posSubmitOrderBtn" onclick="submitPosOrder()" class="btn-sakinah w-full sm:w-auto px-5 py-2.5 text-sm">
                    Simpan &amp; Buat Order
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
let POS_PRODUCTS = @json($posProductsPayload);
let POS_CUSTOMERS = @json($customers->map(fn($c) => ['id' => $c->id, 'name' => $c->name, 'phone' => $c->phone])->values());
const POS_INITIAL_ITEMS = @json($initialItems ?? []);
const POS_INITIAL_TITLE = @json($initialTitle ?? '');
const POS_FROM_HPP = @json($fromHpp ?? false);
const POS_STORE_URL = @json(route('orders.store'));
const POS_CSRF = @json(csrf_token());
const POS_IS_ADMIN = @json($isAdmin);

let posActiveCategory = 'all';
let posCart = [];
let posEditingIndex = null;
let posCurrentStep = 1;
let posCurrentOrderTotal = 0;

function posPmap() {
    const map = {};
    POS_PRODUCTS.forEach(p => { map[String(p.id)] = p; });
    return map;
}

function posFormatRp(n) {
    return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID');
}

function posToCm(val, unit) {
    const v = parseFloat(val) || 0;
    if (unit === 'm') return v * 100;
    if (unit === 'mm') return v / 10;
    return v;
}

function posEscape(s) {
    return String(s ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function selectPosCategory(cat) {
    posActiveCategory = cat;
    document.querySelectorAll('.pos-cat-pill').forEach(btn => {
        const active = btn.getAttribute('data-cat-pill') === cat;
        btn.className = active
            ? 'pos-cat-pill rounded-full border px-3 py-1 text-xs font-bold transition cursor-pointer bg-[#3B2322] border-[#3B2322] text-white dark:bg-[#0E94D4] dark:border-[#0E94D4]'
            : 'pos-cat-pill rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-semibold text-slate-600 transition hover:border-[#0E94D4] hover:text-[#0E94D4] dark:border-[#3F2E2B] dark:bg-[#271C1B] dark:text-[#D5C7C0] cursor-pointer';
    });
    filterPosCards();
}

function filterPosCards() {
    const q = (document.getElementById('posSearchInput')?.value || '').trim().toLowerCase();
    let visible = 0;

    document.querySelectorAll('[data-product-card]').forEach(card => {
        const name = card.getAttribute('data-product-name') || '';
        const code = card.getAttribute('data-product-code') || '';
        const cat = card.getAttribute('data-product-category') || '';
        const catMatch = posActiveCategory === 'all' || cat === posActiveCategory;
        const qMatch = q === '' || name.includes(q) || code.includes(q) || cat.toLowerCase().includes(q);
        const show = catMatch && qMatch;
        card.classList.toggle('hidden', !show);
        if (show) visible++;
    });

    const empty = document.getElementById('posEmptyState');
    if (empty) empty.classList.toggle('hidden', visible > 0);

    const lbl = document.getElementById('posVisibleCount');
    if (lbl) lbl.textContent = `${visible} produk tersedia`;
}

function showPosModal() {
    const modal = document.getElementById('posOrderModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';
    hidePosModalErrors();
}

function closePosModal() {
    const modal = document.getElementById('posOrderModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.style.overflow = '';
    posEditingIndex = null;
}

function getPosProductPrice(p) {
    if (!p) return 0;
    const tierId = document.getElementById('posPriceTierId')?.value || document.getElementById('mPriceTierId')?.value || '';
    if (tierId && p.tier_prices && p.tier_prices[String(tierId)] !== undefined) {
        return Number(p.tier_prices[String(tierId)]) || 0;
    }
    return Number(p.price) || 0;
}

function onPosPriceTierChange(newTierId) {
    const selTop = document.getElementById('posPriceTierId');
    const selModal = document.getElementById('mPriceTierId');
    if (selTop && selTop.value !== String(newTierId)) selTop.value = String(newTierId);
    if (selModal && selModal.value !== String(newTierId)) selModal.value = String(newTierId);

    const pmap = posPmap();
    document.querySelectorAll('[data-card-price]').forEach(el => {
        const pid = el.getAttribute('data-card-price');
        const prod = pmap[String(pid)];
        if (prod) {
            el.textContent = posFormatRp(getPosProductPrice(prod));
        }
    });

    posCart.forEach(item => {
        const prod = pmap[String(item.product_id)];
        if (prod) {
            item.unit_price = getPosProductPrice(prod);
        }
    });

    const mPid = document.getElementById('mItemProductId')?.value;
    if (mPid && pmap[String(mPid)]) {
        document.getElementById('mItemPrice').value = getPosProductPrice(pmap[String(mPid)]);
        recalcModalItem();
    }

    updateCartIndicators();
    if (posCurrentStep === 2) {
        renderCartSummaryStep2();
        recalcModalTotals();
    }
}

function openPosModalForProduct(productId, cartIndex = null) {
    const pmap = posPmap();
    const p = pmap[String(productId)] || POS_PRODUCTS[0];
    if (!p) return;

    posEditingIndex = cartIndex;
    const activePrice = getPosProductPrice(p);
    const item = cartIndex !== null && posCart[cartIndex]
        ? posCart[cartIndex]
        : {
            product_id: p.id,
            description: '',
            notes: '',
            qty: 1,
            width: 100,
            height: 100,
            dimension_unit: 'cm',
            unit_price: activePrice,
            unit_hpp: p.cost_price || 0,
            design_fee: 0,
            other_fee: 0,
        };

    document.getElementById('mItemProductId').value = item.product_id;
    document.getElementById('mItemDesc').value = item.description || '';
    document.getElementById('mItemNotes').value = item.notes || '';
    document.getElementById('mItemQty').value = item.qty || 1;
    document.getElementById('mItemWidth').value = item.width || 100;
    document.getElementById('mItemHeight').value = item.height || 100;
    document.getElementById('mItemUnit').value = item.dimension_unit || 'cm';
    document.getElementById('mItemPrice').value = item.unit_price ?? activePrice;
    document.getElementById('mItemHpp').value = item.unit_hpp ?? p.cost_price ?? 0;
    document.getElementById('mItemDesign').value = item.design_fee || 0;
    document.getElementById('mItemOther').value = item.other_fee || 0;

    updateModalHeaderProduct(p);
    recalcModalItem();
    renderStep1CartPreview();
    switchPosStep(1);
    showPosModal();

    setTimeout(() => {
        document.getElementById('mItemDesc')?.focus();
    }, 50);
}

function openCartCheckoutModal() {
    if (posCart.length === 0) {
        if (POS_PRODUCTS.length > 0) {
            openPosModalForProduct(POS_PRODUCTS[0].id);
        }
        return;
    }
    posEditingIndex = null;
    renderCartSummaryStep2();
    recalcModalTotals();
    toggleModalNewCustomer(false);
    switchPosStep(2);
    showPosModal();
}

function updateModalHeaderProduct(p) {
    const title = document.getElementById('posModalTitle');
    const stockPill = document.getElementById('posModalStockPill');
    const badge = document.getElementById('posModalBadge');

    if (posCurrentStep === 2 && !p) {
        badge.textContent = 'Checkout Order';
        title.textContent = `Selesaikan Pesanan (${posCart.length} Item)`;
        stockPill.classList.add('hidden');
        return;
    }

    if (!p) return;
    badge.textContent = p.category || 'Produk';
    title.textContent = p.name;

    if (p.track_stock) {
        const stockVal = Number(p.stock || 0);
        const minVal = Number(p.min_stock || 0);
        const unit = p.pricing_unit === 'm2' ? 'm²' : (p.unit_label || 'PCS');
        stockPill.classList.remove('hidden', 'bg-emerald-100', 'text-emerald-800', 'bg-amber-100', 'text-amber-800', 'bg-rose-100', 'text-rose-700');
        if (stockVal <= 0) {
            stockPill.classList.add('bg-rose-100', 'text-rose-700');
            stockPill.textContent = 'Stok Habis';
        } else if (stockVal <= minVal) {
            stockPill.classList.add('bg-amber-100', 'text-amber-800');
            stockPill.textContent = `Stok Menipis: ${stockVal} ${unit}`;
        } else {
            stockPill.classList.add('bg-emerald-100', 'text-emerald-800');
            stockPill.textContent = `Stok: ${stockVal} ${unit}`;
        }
    } else {
        stockPill.classList.add('hidden');
    }
}

function onModalProductChange() {
    const pid = document.getElementById('mItemProductId').value;
    const p = posPmap()[String(pid)];
    if (!p) return;
    document.getElementById('mItemPrice').value = getPosProductPrice(p);
    document.getElementById('mItemHpp').value = p.cost_price || 0;
    updateModalHeaderProduct(p);
    recalcModalItem();
}

function calcItemMetrics(item) {
    const p = posPmap()[String(item.product_id)] || { pricing_unit: 'm2', unit_label: 'PCS', name: 'Produk' };
    const qty = Math.max(1, parseInt(item.qty) || 1);
    const unit = item.dimension_unit || 'cm';
    const wCm = posToCm(item.width, unit);
    const hCm = posToCm(item.height, unit);
    const area = (wCm / 100) * (hCm / 100);
    const price = parseInt(item.unit_price) || 0;
    const hppUnit = parseInt(item.unit_hpp) || 0;
    const design = parseInt(item.design_fee) || 0;
    const other = parseInt(item.other_fee) || 0;

    const base = p.pricing_unit === 'm2' ? Math.round(qty * area * price) : (qty * price);
    const rowHpp = p.pricing_unit === 'm2' ? Math.round(qty * area * hppUnit) : (qty * hppUnit);
    const subtotal = base + design + other;
    const dimText = p.pricing_unit === 'm2'
        ? `${(wCm / 100).toFixed(2)} x ${(hCm / 100).toFixed(2)} m (${area.toFixed(2)} m² × ${qty})`
        : `${qty} ${p.unit_label || 'PCS'} (${(wCm / 100).toFixed(2)} x ${(hCm / 100).toFixed(2)} m)`;

    return { product: p, qty, wCm, hCm, area, base, rowHpp, subtotal, dimText };
}

function readModalItemForm() {
    return {
        product_id: document.getElementById('mItemProductId').value,
        description: (document.getElementById('mItemDesc').value || '').trim(),
        notes: (document.getElementById('mItemNotes').value || '').trim(),
        qty: Math.max(1, parseInt(document.getElementById('mItemQty').value) || 1),
        width: Math.max(0.01, parseFloat(document.getElementById('mItemWidth').value) || 1),
        height: Math.max(0.01, parseFloat(document.getElementById('mItemHeight').value) || 1),
        dimension_unit: document.getElementById('mItemUnit').value || 'cm',
        unit_price: Math.max(0, parseInt(document.getElementById('mItemPrice').value) || 0),
        unit_hpp: Math.max(0, parseInt(document.getElementById('mItemHpp').value) || 0),
        design_fee: Math.max(0, parseInt(document.getElementById('mItemDesign').value) || 0),
        other_fee: Math.max(0, parseInt(document.getElementById('mItemOther').value) || 0),
    };
}

function recalcModalItem() {
    const item = readModalItemForm();
    const m = calcItemMetrics(item);
    document.getElementById('mItemDimPreview').textContent = m.dimText;
    document.getElementById('mItemFormulaPreview').textContent = m.product.pricing_unit === 'm2'
        ? `${posFormatRp(item.unit_price)} / m² + Desain ${posFormatRp(item.design_fee)} + Lain ${posFormatRp(item.other_fee)}`
        : `${item.qty} × ${posFormatRp(item.unit_price)} + Desain ${posFormatRp(item.design_fee)} + Lain ${posFormatRp(item.other_fee)}`;
    document.getElementById('mItemSubPreview').textContent = posFormatRp(m.subtotal);
}

function commitCurrentModalItem() {
    const item = readModalItemForm();
    if (!item.product_id) return false;
    if (posEditingIndex !== null && posCart[posEditingIndex]) {
        posCart[posEditingIndex] = item;
    } else {
        posCart.push(item);
        posEditingIndex = posCart.length - 1;
    }
    updateCartIndicators();
    return true;
}

function commitItemAndPickAnother() {
    if (!commitCurrentModalItem()) return;
    const p = posPmap()[String(posCart[posEditingIndex].product_id)];
    posEditingIndex = null;
    closePosModal();
    showMiniCartToast(`${p ? p.name : 'Item'} ditambahkan ke keranjang`);
}

function addAnotherProductFromModal() {
    if (posCurrentStep === 1) {
        commitCurrentModalItem();
    }
    posEditingIndex = null;
    closePosModal();
}

function goToPosStep2() {
    if (posCurrentStep === 1) {
        commitCurrentModalItem();
    }
    if (posCart.length === 0) return;

    const titleInp = document.getElementById('mOrderTitle');
    if (titleInp && titleInp.value.trim() === '') {
        const first = posCart[0];
        const p = posPmap()[String(first.product_id)];
        titleInp.value = first.description || (p ? p.name : '');
    }

    renderCartSummaryStep2();
    recalcModalTotals();
    toggleModalNewCustomer(false);
    switchPosStep(2);
}

function switchPosStep(step) {
    posCurrentStep = step;
    const pane1 = document.getElementById('posStep1Pane');
    const pane2 = document.getElementById('posStep2Pane');
    const foot1 = document.getElementById('posFooterStep1');
    const foot2 = document.getElementById('posFooterStep2');
    const tab1 = document.getElementById('tabStep1Btn');
    const tab2 = document.getElementById('tabStep2Btn');

    pane1.classList.toggle('hidden', step !== 1);
    pane2.classList.toggle('hidden', step !== 2);
    foot1.classList.toggle('hidden', step !== 1);
    foot1.classList.toggle('flex', step === 1);
    foot2.classList.toggle('hidden', step !== 2);
    foot2.classList.toggle('flex', step === 2);

    const activeCls = 'flex items-center justify-center gap-2 rounded-xl border border-[#0E94D4] bg-sky-50 px-3 py-2 text-xs font-extrabold text-[#0E82C4] transition cursor-pointer dark:bg-[#0E94D4]/20 dark:text-[#67E8F9]';
    const inactiveCls = 'flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-500 transition hover:text-slate-800 cursor-pointer dark:border-[#3A2B29] dark:bg-[#1E1615] dark:text-[#B8A8A0]';

    tab1.className = step === 1 ? activeCls : inactiveCls;
    tab2.className = step === 2 ? activeCls : inactiveCls;

    if (step === 1) {
        const pid = document.getElementById('mItemProductId').value;
        updateModalHeaderProduct(posPmap()[String(pid)]);
        if (posEditingIndex === null && posCart.length > 0) {
            openPosModalForProduct(posCart[posCart.length - 1].product_id, posCart.length - 1);
        }
    } else {
        updateModalHeaderProduct(null);
    }
}

function renderStep1CartPreview() {
    const wrap = document.getElementById('posStep1CartWrap');
    const list = document.getElementById('posStep1CartList');
    const otherItems = posCart.filter((_, idx) => idx !== posEditingIndex);
    if (otherItems.length === 0) {
        wrap.classList.add('hidden');
        list.innerHTML = '';
        return;
    }
    wrap.classList.remove('hidden');
    list.innerHTML = posCart.map((it, idx) => {
        if (idx === posEditingIndex) return '';
        const m = calcItemMetrics(it);
        return `
            <div class="flex items-center justify-between gap-2 rounded-lg bg-white px-2.5 py-1.5 border border-slate-200 dark:bg-[#1E1615] dark:border-[#352725]">
                <div class="min-w-0 truncate">
                    <span class="font-bold text-slate-800 dark:text-[#F5EFE8]">${posEscape(m.product.name)}</span>
                    ${it.description ? `<span class="text-slate-500"> · ${posEscape(it.description)}</span>` : ''}
                    <span class="text-slate-400"> (${posEscape(m.dimText)})</span>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <span class="font-mono font-bold text-[#B80C6E] dark:text-[#F472B6]">${posFormatRp(m.subtotal)}</span>
                    <button type="button" onclick="removeCartItem(${idx})" class="text-rose-600 font-bold hover:underline cursor-pointer">&times;</button>
                </div>
            </div>
        `;
    }).join('');
}

function renderCartSummaryStep2() {
    const countEl = document.getElementById('mOrderItemCount');
    const listEl = document.getElementById('mCartSummaryList');
    countEl.textContent = String(posCart.length);

    if (posCart.length === 0) {
        listEl.innerHTML = '<div class="py-3 text-center text-xs text-slate-500">Belum ada item di keranjang.</div>';
        return;
    }

    listEl.innerHTML = posCart.map((it, idx) => {
        const m = calcItemMetrics(it);
        return `
            <div class="flex items-center justify-between gap-3 py-2 text-xs">
                <div class="min-w-0 flex-1">
                    <div class="font-bold text-slate-900 dark:text-[#F5EFE8]">
                        ${posEscape(m.product.name)}
                        ${it.description ? `<span class="font-normal text-slate-600 dark:text-[#C7B8B1]"> — ${posEscape(it.description)}</span>` : ''}
                    </div>
                    <div class="text-[11px] text-slate-500 dark:text-[#B8A8A0]">
                        ${posEscape(m.dimText)}${it.notes ? ` · ${posEscape(it.notes)}` : ''}
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-2.5">
                    <span class="font-mono font-extrabold text-slate-900 tabular-nums dark:text-[#F5EFE8]">${posFormatRp(m.subtotal)}</span>
                    <button type="button" onclick="openPosModalForProduct('${it.product_id}', ${idx})" class="rounded-lg border border-slate-200 px-2 py-1 text-[11px] font-bold text-[#0E82C4] hover:bg-sky-50 dark:border-[#3A2B29] dark:hover:bg-[#352725] cursor-pointer">Edit</button>
                    <button type="button" onclick="removeCartItem(${idx})" class="rounded-lg border border-rose-200 px-2 py-1 text-[11px] font-bold text-rose-600 hover:bg-rose-50 dark:border-rose-900/50 cursor-pointer">&times;</button>
                </div>
            </div>
        `;
    }).join('');
}

function removeCartItem(idx) {
    posCart.splice(idx, 1);
    if (posEditingIndex === idx) {
        posEditingIndex = null;
    } else if (posEditingIndex !== null && posEditingIndex > idx) {
        posEditingIndex--;
    }
    updateCartIndicators();
    if (posCurrentStep === 2) {
        if (posCart.length === 0) {
            closePosModal();
        } else {
            renderCartSummaryStep2();
            recalcModalTotals();
            updateModalHeaderProduct(null);
        }
    } else {
        renderStep1CartPreview();
    }
}

function clearPosCart() {
    posCart = [];
    posEditingIndex = null;
    updateCartIndicators();
}

function updateCartIndicators() {
    const count = posCart.length;
    const total = posCart.reduce((acc, it) => acc + calcItemMetrics(it).subtotal, 0);

    const badgeBtn = document.getElementById('posCartBadgeBtn');
    const badgeLbl = document.getElementById('posCartBadgeLabel');
    const bar = document.getElementById('posFloatingCartBar');
    const barTitle = document.getElementById('posCartBarTitle');

    if (badgeBtn && badgeLbl) {
        badgeBtn.classList.toggle('hidden', count === 0);
        badgeLbl.textContent = `Keranjang (${count} · ${posFormatRp(total)})`;
    }
    if (bar && barTitle) {
        bar.classList.toggle('hidden', count === 0);
        bar.classList.toggle('flex', count > 0);
        barTitle.textContent = `Keranjang Order (${count} item · ${posFormatRp(total)})`;
    }
}

function toggleModalNewCustomer(syncPhone = false) {
    const sel = document.getElementById('mCustomerId');
    const box = document.getElementById('mNewCustomerBox');
    const phoneWrap = document.getElementById('mCustomerPhoneWrap');
    const phoneInp = document.getElementById('mCustomerPhone');
    if (!sel) return;

    const isNew = sel.value === 'new';
    if (box) box.classList.toggle('hidden', !isNew);
    if (phoneWrap) phoneWrap.classList.toggle('hidden', isNew);

    if (!isNew && phoneInp && (syncPhone || phoneInp.value === '')) {
        const cust = POS_CUSTOMERS.find(c => String(c.id) === String(sel.value));
        phoneInp.value = cust?.phone || '';
    }
}

function recalcModalTotals() {
    let subtotal = 0;
    let totalHpp = 0;
    posCart.forEach(it => {
        const m = calcItemMetrics(it);
        subtotal += m.subtotal;
        totalHpp += m.rowHpp;
    });

    const discount = parseInt(document.getElementById('mDiscount')?.value) || 0;
    const taxPct = parseFloat(document.getElementById('mTaxPct')?.value) || 0;
    const otherCost = parseInt(document.getElementById('mOtherCost')?.value) || 0;
    const dpp = Math.max(0, subtotal - discount);
    const tax = Math.round(dpp * taxPct / 100);
    const total = dpp + tax + otherCost;

    posCurrentOrderTotal = total;
    document.getElementById('mSumSubtotal').textContent = posFormatRp(subtotal);
    document.getElementById('mSumTotal').textContent = posFormatRp(total);
    if (POS_IS_ADMIN) {
        const hppEl = document.getElementById('mSumHpp');
        const profitEl = document.getElementById('mSumProfit');
        if (hppEl) hppEl.textContent = posFormatRp(totalHpp);
        if (profitEl) profitEl.textContent = posFormatRp(total - totalHpp);
    }
    recalcModalChange();
}

function onModalPayMethodChange() {
    const method = document.getElementById('mPayMethod')?.value || 'cash';
    const moneyGroup = document.getElementById('mMoneyInputGroup');
    const refGroup = document.getElementById('mTransferRefGroup');
    const moneyLabel = document.getElementById('mMoneyLabel');
    const moneyInp = document.getElementById('mCustomerMoney');

    if (method === 'unpaid') {
        moneyGroup?.classList.add('hidden');
        refGroup?.classList.add('hidden');
        if (moneyInp) moneyInp.value = '';
    } else if (method === 'transfer') {
        moneyGroup?.classList.remove('hidden');
        refGroup?.classList.remove('hidden');
        if (moneyLabel) moneyLabel.textContent = 'Nominal Transfer dari Konsumen (Rp)';
        if (moneyInp && (moneyInp.value === '' || Number(moneyInp.value) === 0) && posCurrentOrderTotal > 0) {
            moneyInp.value = posCurrentOrderTotal;
        }
    } else {
        moneyGroup?.classList.remove('hidden');
        refGroup?.classList.add('hidden');
        if (moneyLabel) moneyLabel.textContent = 'Uang Cash dari Konsumen (Rp)';
    }
    recalcModalChange();
}

function fillModalExactMoney() {
    const inp = document.getElementById('mCustomerMoney');
    if (inp) inp.value = posCurrentOrderTotal || 0;
    recalcModalChange();
}

function fillModalHalfMoney() {
    const inp = document.getElementById('mCustomerMoney');
    const half = Math.max(0, Math.round((posCurrentOrderTotal || 0) / 2));
    if (inp) inp.value = half;
    recalcModalChange();
}

function computeSimplePaymentBreakdown() {
    const total = Math.max(0, posCurrentOrderTotal || 0);
    const method = document.getElementById('mPayMethod')?.value || 'cash';
    const moneyRaw = parseInt(document.getElementById('mCustomerMoney')?.value) || 0;
    const customRef = (document.getElementById('mPaymentRef')?.value || '').trim();

    if (method === 'unpaid' || moneyRaw <= 0) {
        return {
            method,
            money: 0,
            down_payment: 0,
            cash_paid: 0,
            noncash_paid: 0,
            payment_ref: '',
            paid: 0,
            due: total,
            change: 0,
            statusKind: 'unpaid',
        };
    }

    if (method === 'transfer') {
        const paid = Math.min(moneyRaw, total);
        const isLunas = total > 0 && paid >= total;
        return {
            method,
            money: moneyRaw,
            down_payment: isLunas ? 0 : paid,
            cash_paid: 0,
            noncash_paid: isLunas ? paid : 0,
            payment_ref: customRef || (isLunas ? 'Transfer' : 'DP Transfer'),
            paid,
            due: Math.max(0, total - paid),
            change: 0,
            statusKind: isLunas ? 'lunas_transfer' : 'dp_transfer',
        };
    }

    // Cash (Tunai)
    const isLunas = total === 0 || moneyRaw >= total;
    const paid = isLunas ? total : moneyRaw;
    const change = isLunas ? Math.max(0, moneyRaw - total) : 0;

    return {
        method: 'cash',
        money: moneyRaw,
        down_payment: isLunas ? 0 : paid,
        cash_paid: isLunas ? paid : 0,
        noncash_paid: 0,
        payment_ref: isLunas ? 'Cash' : 'DP Cash',
        paid,
        due: Math.max(0, total - paid),
        change,
        statusKind: isLunas ? 'lunas_cash' : 'dp_cash',
    };
}

function recalcModalChange() {
    const pay = computeSimplePaymentBreakdown();
    const badge = document.getElementById('mPayStatusBadge');
    const dueRow = document.getElementById('mPayDueRow');
    const dueLbl = document.getElementById('mPayDueLbl');
    const chgRow = document.getElementById('mPayChangeRow');
    const chgLbl = document.getElementById('mCashChangeLbl');

    if (badge) {
        badge.className = 'rounded-full px-2.5 py-0.5 text-[10px] font-extrabold ';
        if (pay.statusKind === 'lunas_cash' || pay.statusKind === 'lunas_transfer') {
            badge.className += 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300';
            badge.textContent = pay.statusKind === 'lunas_cash' ? 'LUNAS (CASH)' : 'LUNAS (TRANSFER)';
        } else if (pay.statusKind === 'dp_cash' || pay.statusKind === 'dp_transfer') {
            badge.className += 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300';
            badge.textContent = pay.statusKind === 'dp_cash' ? 'DP CASH · BELUM LUNAS' : 'DP TRANSFER · BELUM LUNAS';
        } else {
            badge.className += 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300';
            badge.textContent = 'BELUM LUNAS (PIUTANG)';
        }
    }

    if (dueRow && dueLbl) {
        dueRow.classList.toggle('hidden', pay.due <= 0);
        dueLbl.textContent = posFormatRp(pay.due);
    }

    if (chgRow && chgLbl) {
        chgRow.classList.toggle('hidden', pay.method !== 'cash');
        chgLbl.textContent = posFormatRp(pay.change);
    }
}

function hidePosModalErrors() {
    const box = document.getElementById('posModalErrorBox');
    const list = document.getElementById('posModalErrorList');
    if (box) box.classList.add('hidden');
    if (list) list.innerHTML = '';
}

function showPosModalErrors(messages) {
    const box = document.getElementById('posModalErrorBox');
    const list = document.getElementById('posModalErrorList');
    if (!box || !list) return;
    list.innerHTML = messages.map(msg => `<li>${posEscape(msg)}</li>`).join('');
    box.classList.remove('hidden');
    document.getElementById('posModalBody')?.scrollTo({ top: 0, behavior: 'smooth' });
}

function showMiniCartToast(text) {
    const el = document.getElementById('posCartMiniToast');
    const txt = document.getElementById('posCartMiniToastText');
    if (!el || !txt) return;
    txt.textContent = text;
    el.classList.remove('hidden');
    el.classList.add('flex');
    clearTimeout(window.__posMiniTimer);
    window.__posMiniTimer = setTimeout(() => {
        el.classList.add('hidden');
        el.classList.remove('flex');
    }, 2400);
}

function showPosSuccessToast(data) {
    const toast = document.getElementById('posSuccessToast');
    const meta = document.getElementById('toastOrderMeta');
    const summary = document.getElementById('toastOrderSummary');
    const showLink = document.getElementById('toastShowLink');

    const o = data.order || {};
    const cashChange = Number(window.__lastPosCashChange || 0);
    meta.textContent = `${o.order_no || ''} · ${o.customer_name || '-'}`;

    let statusBayar = '<span class="font-extrabold text-emerald-700 dark:text-emerald-300">LUNAS</span>';
    if ((o.due || 0) > 0 && (o.paid || 0) > 0) {
        statusBayar = `<span class="font-extrabold text-amber-700 dark:text-amber-300">DP / BELUM LUNAS (Sisa: ${posFormatRp(o.due)})</span>`;
    } else if ((o.due || 0) > 0) {
        statusBayar = `<span class="font-extrabold text-[#B80C6E] dark:text-[#F472B6]">BELUM LUNAS (Sisa: ${posFormatRp(o.due)})</span>`;
    }

    const changeRow = cashChange > 0
        ? `<div class="mt-0.5 flex items-center justify-between gap-2">
               <span class="text-slate-600 dark:text-[#D5C7C0]">Kembalian Cash:</span>
               <span class="font-mono font-extrabold text-emerald-700 dark:text-emerald-300">${posFormatRp(cashChange)}</span>
           </div>`
        : '';

    summary.innerHTML = `
        <div class="flex items-center justify-between gap-2">
            <span class="text-slate-600 dark:text-[#D5C7C0]">Total Order:</span>
            <span class="font-mono font-extrabold text-slate-900 dark:text-white">${posFormatRp(o.total || 0)}</span>
        </div>
        ${(o.paid || 0) > 0 ? `
        <div class="mt-0.5 flex items-center justify-between gap-2">
            <span class="text-slate-600 dark:text-[#D5C7C0]">Sudah Dibayar:</span>
            <span class="font-mono font-bold text-slate-800 dark:text-[#E5D7CF]">${posFormatRp(o.paid || 0)}</span>
        </div>` : ''}
        ${changeRow}
        <div class="mt-0.5 flex items-center justify-between gap-2">
            <span class="text-slate-600 dark:text-[#D5C7C0]">Status Pembayaran:</span>
            <span>${statusBayar}</span>
        </div>
    `;
    showLink.href = o.show_url || '#';

    toast.classList.remove('hidden');
}

function hidePosSuccessToast() {
    document.getElementById('posSuccessToast')?.classList.add('hidden');
}

function refreshStockBadges(freshProducts) {
    if (!Array.isArray(freshProducts)) return;
    freshProducts.forEach(fp => {
        const local = POS_PRODUCTS.find(p => Number(p.id) === Number(fp.id));
        if (local) {
            local.stock = fp.stock;
            local.min_stock = fp.min_stock;
            local.track_stock = fp.track_stock;
        }
        const badge = document.querySelector(`[data-stock-badge="${fp.id}"]`);
        if (!badge) return;
        badge.className = 'rounded-full px-2 py-0.5 text-[10px] font-bold ';
        if (!fp.track_stock) {
            badge.className += 'bg-slate-100 text-slate-600 dark:bg-[#2B201E] dark:text-[#B8A8A0]';
            badge.textContent = 'Non-Stok';
        } else if (Number(fp.stock) <= 0) {
            badge.className += 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300';
            badge.textContent = 'Stok Habis';
        } else if (Number(fp.stock) <= Number(fp.min_stock)) {
            badge.className += 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300';
            badge.textContent = `Stok: ${Number(fp.stock)} ${fp.pricing_unit === 'm2' ? 'm²' : (fp.unit_label || 'PCS')}`;
        } else {
            badge.className += 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300';
            badge.textContent = `Stok: ${Number(fp.stock)} ${fp.pricing_unit === 'm2' ? 'm²' : (fp.unit_label || 'PCS')}`;
        }
    });
}

function refreshCustomerDropdown(freshCustomers) {
    if (!Array.isArray(freshCustomers)) return;
    POS_CUSTOMERS = freshCustomers;
    const sel = document.getElementById('mCustomerId');
    if (!sel) return;
    sel.innerHTML = freshCustomers.map(c =>
        `<option value="${c.id}">${posEscape(c.name)}${c.phone ? ` (${posEscape(c.phone)})` : ''}</option>`
    ).join('') + '<option value="new">+ Tambah Pelanggan Baru...</option>';
}

function resetStep2Fields() {
    document.getElementById('mOrderTitle').value = '';
    document.getElementById('mStatusNote').value = '';
    document.getElementById('mDueAt').value = '';
    document.getElementById('mDiscount').value = 0;
    document.getElementById('mOtherCost').value = 0;
    document.getElementById('mPayMethod').value = 'cash';
    document.getElementById('mCustomerMoney').value = '';
    document.getElementById('mPaymentRef').value = '';
    document.getElementById('mNcName').value = '';
    document.getElementById('mNcPhone').value = '';
    document.getElementById('mNcAddress').value = '';
    const sel = document.getElementById('mCustomerId');
    if (sel && sel.options.length > 0 && sel.value === 'new') {
        sel.selectedIndex = 0;
    }
    const phoneInp = document.getElementById('mCustomerPhone');
    if (phoneInp) phoneInp.value = '';
    toggleModalNewCustomer(true);
    onModalPayMethodChange();
}

async function submitPosOrder() {
    hidePosModalErrors();
    if (posCart.length === 0) {
        showPosModalErrors(['Minimal harus ada 1 item pesanan.']);
        return;
    }

    const customerVal = document.getElementById('mCustomerId').value;
    if (customerVal === 'new' && document.getElementById('mNcName').value.trim() === '') {
        showPosModalErrors(['Nama pelanggan baru wajib diisi.']);
        return;
    }

    const pay = computeSimplePaymentBreakdown();
    window.__lastPosCashChange = pay.change;

    const payload = {
        customer_id: customerVal,
        customer_phone: document.getElementById('mCustomerPhone')?.value.trim() || '',
        price_tier_id: document.getElementById('mPriceTierId')?.value || document.getElementById('posPriceTierId')?.value || null,
        nc_name: document.getElementById('mNcName').value.trim(),
        nc_phone: document.getElementById('mNcPhone').value.trim(),
        nc_city: document.getElementById('mNcCity').value.trim(),
        nc_address: document.getElementById('mNcAddress').value.trim(),
        nc_province: document.getElementById('mNcProvince').value.trim(),
        title: document.getElementById('mOrderTitle').value.trim(),
        creator_name: document.getElementById('mCreatorName').value.trim() || 'Kasir',
        order_date: document.getElementById('mOrderDate').value,
        due_at: document.getElementById('mDueAt').value || null,
        status: document.getElementById('mOrderStatus').value,
        status_note: document.getElementById('mStatusNote').value.trim(),
        discount: parseInt(document.getElementById('mDiscount').value) || 0,
        tax_percent: parseFloat(document.getElementById('mTaxPct').value) || 0,
        other_cost: parseInt(document.getElementById('mOtherCost').value) || 0,
        down_payment: pay.down_payment,
        cash_paid: pay.cash_paid,
        noncash_paid: pay.noncash_paid,
        cash_received: pay.method === 'cash' ? pay.money : 0,
        payment_ref: pay.payment_ref,
        items: posCart.map(it => ({
            product_id: it.product_id,
            description: it.description,
            notes: it.notes,
            qty: it.qty,
            width: it.width,
            height: it.height,
            dimension_unit: it.dimension_unit,
            unit_price: it.unit_price,
            unit_hpp: it.unit_hpp,
            design_fee: it.design_fee,
            other_fee: it.other_fee,
        })),
    };

    const btn = document.getElementById('posSubmitOrderBtn');
    const origText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = 'Menyimpan Order...';

    try {
        const res = await fetch(POS_STORE_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': POS_CSRF,
            },
            body: JSON.stringify(payload),
        });

        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            const errs = [];
            if (data.errors) {
                Object.values(data.errors).forEach(arr => {
                    if (Array.isArray(arr)) arr.forEach(m => errs.push(m));
                });
            }
            if (errs.length === 0) {
                errs.push(data.message || 'Gagal menyimpan order. Periksa kembali isian Anda.');
            }
            showPosModalErrors(errs);
            return;
        }

        refreshStockBadges(data.products);
        refreshCustomerDropdown(data.customers);
        clearPosCart();
        resetStep2Fields();
        closePosModal();
        showPosSuccessToast(data);
    } catch (e) {
        showPosModalErrors(['Terjadi gangguan koneksi saat mengirim data order. Silakan coba lagi.']);
    } finally {
        btn.disabled = false;
        btn.innerHTML = origText;
    }
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        const modal = document.getElementById('posOrderModal');
        if (modal && !modal.classList.contains('hidden')) {
            closePosModal();
        }
    }
});

document.getElementById('posOrderModal')?.addEventListener('click', (e) => {
    if (e.target === e.currentTarget) {
        closePosModal();
    }
});

document.addEventListener('DOMContentLoaded', () => {
    if (POS_FROM_HPP && POS_INITIAL_ITEMS.length > 0) {
        posCart = POS_INITIAL_ITEMS.map(it => ({ ...it }));
        updateCartIndicators();
        if (POS_INITIAL_TITLE) {
            document.getElementById('mOrderTitle').value = POS_INITIAL_TITLE;
        }
        openPosModalForProduct(posCart[0].product_id, 0);
    }
});
</script>
@endpush
