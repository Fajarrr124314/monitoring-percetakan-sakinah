@php
    $isEdit = $order !== null;
    $isAdmin = auth()->user()?->isAdmin() ?? false;
    $usePosGrid = ! $isEdit && request()->query('mode') !== 'classic';
    $action = $isEdit ? route('orders.update', $order) : route('orders.store');
    $priceTiers = $priceTiers ?? \App\Models\PriceTier::orderBy('sort_order')->orderBy('id')->get();
    $defaultTier = $priceTiers->firstWhere('is_default', true) ?? $priceTiers->first();
    $selectedTierId = old('price_tier_id', $order?->price_tier_id ?? $defaultTier?->id);
    $classicProductsPayload = $products->map(function ($p) {
        return array_merge($p->toArray(), ['tier_prices' => $p->tierPriceMap()]);
    })->values();
@endphp
@extends('layouts.app')

@section('title', $isEdit ? "Edit {$order->order_no}" : 'Order & Nota Baru')
@section('heading', $isEdit ? "Edit Order {$order->order_no}" : 'Buat Order & Nota Baru')
@section('subheading', $usePosGrid ? 'Pilih kotak layanan/bahan percetakan, isi data di form mengambang & terbitkan nota' : 'Hitung harga otomatis dari ukuran (cm / m / mm) & terbitkan nota Sakinah')

@section('content')
@if ($usePosGrid)
    @include('orders._pos_creator')
@else
@if (! $isEdit)
    <div class="mb-3 flex justify-end">
        <a href="{{ route('orders.create') }}" class="btn-cyan text-xs">
            &larr; Kembali ke Mode Kotak-Kotak (POS)
        </a>
    </div>
@endif
<form method="POST" action="{{ $action }}" id="orderForm" class="space-y-5">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        {{-- Pelanggan & Jadwal --}}
        <div class="sakinah-card p-5 lg:col-span-2 space-y-4">
            <h2 class="text-sm font-bold text-[#241414] border-b border-[#EFE9E0] pb-2">Informasi Pelanggan &amp; Order</h2>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="sakinah-label">Pelanggan</label>
                    <select name="customer_id" id="customerSelect" class="sakinah-input" required onchange="toggleNewCustomer(true)">
                        @foreach ($customers as $c)
                            <option value="{{ $c->id }}" data-phone="{{ $c->phone }}" data-price-tier-id="{{ $c->price_tier_id }}" @selected(old('customer_id', $order?->customer_id) == $c->id)>
                                {{ $c->name }}{{ $c->phone ? " ({$c->phone})" : '' }}{{ $c->priceTier ? " [{$c->priceTier->name}]" : '' }}
                            </option>
                        @endforeach
                        <option value="new" @selected(old('customer_id') === 'new')>+ Tambah Pelanggan Baru...</option>
                    </select>
                </div>
                <div id="customerPhoneWrap">
                    <label class="sakinah-label">No. HP / WhatsApp Pelanggan</label>
                    <input type="text" name="customer_phone" id="customerPhoneInput" value="{{ old('customer_phone', $order?->contact_phone ?? '') }}" placeholder="Contoh: 081234567890" class="sakinah-input font-mono">
                </div>

                {{-- Pelanggan Baru Inline --}}
                <div id="newCustomerBox" class="sm:col-span-2 hidden rounded-xl border border-dashed border-[#0E94D4] bg-sky-50/40 p-3.5 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label class="sakinah-label">Nama Pelanggan Baru *</label>
                        <input type="text" name="nc_name" id="ncName" value="{{ old('nc_name') }}" placeholder="Contoh: TOKO BERKAH" class="sakinah-input">
                    </div>
                    <div>
                        <label class="sakinah-label">No. Telepon / WA</label>
                        <input type="text" name="nc_phone" value="{{ old('nc_phone') }}" placeholder="08..." class="sakinah-input">
                    </div>
                    @if ($priceTiers->isNotEmpty())
                        <div>
                            <label class="sakinah-label">Kategori Harga Default</label>
                            <select name="nc_price_tier_id" class="sakinah-input">
                                @foreach ($priceTiers as $tier)
                                    <option value="{{ $tier->id }}" @selected((string) old('nc_price_tier_id', $defaultTier?->id) === (string) $tier->id)>{{ $tier->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div>
                        <label class="sakinah-label">Kota</label>
                        <input type="text" name="nc_city" value="{{ old('nc_city', 'Karawang') }}" class="sakinah-input">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="sakinah-label">Alamat</label>
                        <input type="text" name="nc_address" value="{{ old('nc_address') }}" class="sakinah-input">
                    </div>
                    <div>
                        <label class="sakinah-label">Provinsi</label>
                        <input type="text" name="nc_province" value="{{ old('nc_province', 'Jawa Barat') }}" class="sakinah-input">
                    </div>
                </div>

                <div>
                    <label class="sakinah-label">Judul / Pekerjaan</label>
                    <input type="text" name="title" value="{{ old('title', $initialTitle) }}" placeholder="Misal: Spanduk Promo Akhir Tahun" class="sakinah-input">
                </div>
                <div>
                    <label class="sakinah-label">Karyawan / Designer (tampil di nota)</label>
                    <input type="text" name="creator_name" value="{{ old('creator_name', $order?->creator_name ?? 'Designer') }}" class="sakinah-input">
                </div>
                <div>
                    <label class="sakinah-label">Tgl. Order</label>
                    <input type="datetime-local" name="order_date" value="{{ old('order_date', ($order?->order_date ?? now('Asia/Jakarta'))->format('Y-m-d\TH:i')) }}" class="sakinah-input">
                </div>
                <div>
                    <label class="sakinah-label">Estimasi Selesai</label>
                    <input type="datetime-local" name="due_at" value="{{ old('due_at', $order?->due_at?->format('Y-m-d\TH:i') ?? '') }}" class="sakinah-input">
                </div>
                <div>
                    <label class="sakinah-label">Status Awal</label>
                    <select name="status" class="sakinah-input">
                        @foreach (\App\Models\Order::STATUSES as $k => $lbl)
                            <option value="{{ $k }}" @selected(old('status', $order?->status ?? 'order') === $k)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($priceTiers->isNotEmpty())
                    <div>
                        <label class="sakinah-label">Kategori Harga</label>
                        <select name="price_tier_id" id="priceTierSelect" onchange="onClassicPriceTierChange()" class="sakinah-input font-semibold">
                            @foreach ($priceTiers as $tier)
                                <option value="{{ $tier->id }}" @selected((string) $selectedTierId === (string) $tier->id)>{{ $tier->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label class="sakinah-label">Keterangan Status (kolom Excel)</label>
                    <input type="text" name="status_note" value="{{ old('status_note', $order?->status_note ?? '') }}" placeholder="Kosong = otomatis sesuai status" class="sakinah-input">
                </div>
            </div>
        </div>

        {{-- Ringkasan Total & Pembayaran --}}
        <div class="sakinah-card p-5 space-y-3 bg-[#FFFDF9]">
            <h2 class="text-sm font-bold text-[#241414] border-b border-[#EFE9E0] pb-2">Ringkasan Biaya &amp; Pembayaran</h2>

            <div class="space-y-2 text-xs">
                <div class="flex justify-between">
                    <span class="text-[#6E5C59]">Total Transaksi (Subtotal):</span>
                    <span id="sumSubtotal" class="font-mono font-bold tabular-nums">Rp 0</span>
                </div>
                <div class="grid grid-cols-3 gap-2 pt-1">
                    <div>
                        <label class="sakinah-label">Diskon (Rp) @if (! $isAdmin) <span class="text-[10px] font-normal text-[#6E5C59]">(Terkunci)</span> @endif</label>
                        <input type="number" min="0" name="discount" id="inpDiscount" value="{{ $isAdmin ? old('discount', $order?->discount ?? 0) : 0 }}" oninput="recalcTotals()" @if (! $isAdmin) readonly @endif class="sakinah-input font-mono @if (! $isAdmin) bg-slate-100/80 text-slate-500 cursor-not-allowed @endif">
                    </div>
                    <div>
                        <label class="sakinah-label">PPN (%)</label>
                        <input type="number" min="0" max="100" step="0.01" name="tax_percent" id="inpTaxPct" value="{{ old('tax_percent', $order?->tax_percent ?? $settings->default_tax_percent) }}" oninput="recalcTotals()" class="sakinah-input font-mono">
                    </div>
                    <div>
                        <label class="sakinah-label">Biaya Lain (Rp)</label>
                        <input type="number" min="0" name="other_cost" id="inpOtherCost" value="{{ old('other_cost', $order?->other_cost ?? 0) }}" oninput="recalcTotals()" class="sakinah-input font-mono">
                    </div>
                </div>
                <div class="flex justify-between pt-2 border-t border-[#EFE9E0] text-sm font-extrabold text-[#241414]">
                    <span>Total Tagihan:</span>
                    <span id="sumTotal" class="font-mono text-[#B80C6E] tabular-nums">Rp 0</span>
                </div>
                @if (auth()->user()?->isAdmin())
                    <div class="flex justify-between text-[11px] text-[#6E5C59]">
                        <span>Estimasi HPP Bahan:</span>
                        <span id="sumHpp" class="font-mono tabular-nums">Rp 0</span>
                    </div>
                    <div class="flex justify-between text-[11px] font-semibold text-emerald-700">
                        <span>Estimasi Laba Kotor:</span>
                        <span id="sumProfit" class="font-mono tabular-nums">Rp 0</span>
                    </div>
                @endif
            </div>

            <div class="border-t border-[#EFE9E0] pt-3 space-y-2">
                <div class="text-[11px] font-bold uppercase tracking-wide text-[#5C4B48]">Pembayaran Awal (Opsional)</div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="sakinah-label">Uang Muka / DP</label>
                        <input type="number" min="0" name="down_payment" value="{{ old('down_payment', $order?->down_payment ?? 0) }}" class="sakinah-input font-mono">
                    </div>
                    <div>
                        <label class="sakinah-label">Tunai</label>
                        <input type="number" min="0" name="cash_paid" id="inpCashPaid" value="{{ old('cash_paid', $order?->cash_paid ?? 0) }}" oninput="recalcChange()" class="sakinah-input font-mono">
                    </div>
                    <div>
                        <label class="sakinah-label">Non Tunai (Transfer)</label>
                        <input type="number" min="0" name="noncash_paid" value="{{ old('noncash_paid', $order?->noncash_paid ?? 0) }}" class="sakinah-input font-mono">
                    </div>
                    <div>
                        <label class="sakinah-label">Ref Pembayaran</label>
                        <input type="text" name="payment_ref" value="{{ old('payment_ref', $order?->payment_ref ?? '') }}" placeholder="BCA / Cash" class="sakinah-input">
                    </div>
                </div>
                <div class="rounded-lg border border-[#E6DFD5] bg-[#FAF7F2] p-2.5 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <label class="text-[11px] font-bold text-[#5C4B48]">Uang Diterima Kasir</label>
                        <button type="button" onclick="fillExactCash()" class="text-[10px] font-bold text-[#0E94D4] hover:underline cursor-pointer">Uang Pas Tagihan</button>
                    </div>
                    <input type="number" min="0" id="inpCashReceived" placeholder="Masukkan uang tunai diterima..." oninput="recalcChange()" class="sakinah-input font-mono text-xs">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-[#6E5C59]">Kembalian Tunai:</span>
                        <span id="lblCashChange" class="font-mono font-extrabold text-emerald-700 tabular-nums">Rp 0</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Daftar Item Pesanan --}}
    <div class="sakinah-card p-5 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EFE9E0] pb-2.5">
            <div>
                <h2 class="text-sm font-bold text-[#241414]">Rincian Item Pesanan (Ukuran Otomatis: cm / m / mm)</h2>
                <p class="text-[11px] text-[#6E5C59]">Maksimal 5 item per lembar nota. Harga otomatis dihitung dari luas (untuk bahan m&sup2;) atau jumlah pcs.</p>
            </div>
            <button type="button" onclick="addItemRow()" class="btn-cyan text-xs">+ Tambah Item</button>
        </div>

        <div id="itemsContainer" class="space-y-3"></div>
    </div>

    <div class="flex flex-col-reverse gap-2.5 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
        <a href="{{ route('orders.index') }}" class="btn-paper w-full sm:w-auto">Batal</a>
        <button type="submit" class="btn-espresso w-full sm:w-auto px-6 py-2.5 text-sm">
            {{ $isEdit ? 'Simpan Perubahan Order' : 'Simpan Order & Terbitkan Nota' }}
        </button>
    </div>
</form>

@push('scripts')
<script>
const PRODUCTS = @json($classicProductsPayload);
const INITIAL_ITEMS = @json($initialItems);
const IS_CLASSIC_ADMIN = @json($isAdmin);
let rowIdx = 0;

function productMap() {
    const m = {};
    PRODUCTS.forEach(p => m[String(p.id)] = p);
    return m;
}
const PMAP = productMap();

function formatRp(n) {
    return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID');
}

function toCm(val, unit) {
    const v = parseFloat(val) || 0;
    if (unit === 'm') return v * 100;
    if (unit === 'mm') return v / 10;
    return v;
}

function toggleNewCustomer(syncPhone = false) {
    const sel = document.getElementById('customerSelect');
    const box = document.getElementById('newCustomerBox');
    const phoneWrap = document.getElementById('customerPhoneWrap');
    const phoneInp = document.getElementById('customerPhoneInput');
    const nameInput = document.getElementById('ncName');
    const isNew = sel.value === 'new';
    box.classList.toggle('hidden', !isNew);
    if (phoneWrap) phoneWrap.classList.toggle('hidden', isNew);
    if (nameInput) nameInput.required = isNew;
    if (!isNew && phoneInp && (syncPhone || phoneInp.value === '')) {
        const opt = sel.options[sel.selectedIndex];
        phoneInp.value = opt?.dataset?.phone || '';
    }
    if (syncPhone) {
        const opt = sel.options[sel.selectedIndex];
        const targetTierId = isNew
            ? (document.querySelector('select[name="nc_price_tier_id"]')?.value || @json($defaultTier?->id ? (string) $defaultTier->id : ''))
            : (opt?.dataset?.priceTierId || @json($defaultTier?->id ? (string) $defaultTier->id : ''));
        const tierSel = document.getElementById('priceTierSelect');
        if (tierSel && targetTierId && tierSel.value !== String(targetTierId)) {
            tierSel.value = String(targetTierId);
            onClassicPriceTierChange();
        }
    }
}

function addItemRow(preset = null) {
    const first = PRODUCTS[0] || { id: '', price: 0, cost_price: 0, pricing_unit: 'm2', unit_label: 'PCS' };
    const it = preset || {
        product_id: first.id,
        description: '',
        notes: '',
        qty: 1,
        width: 100,
        height: 100,
        dimension_unit: 'cm',
        unit_price: first.price,
        unit_hpp: first.cost_price,
        design_fee: 0,
        other_fee: 0,
    };

    const i = rowIdx++;
    const optionsHtml = PRODUCTS.map(p =>
        `<option value="${p.id}" ${String(p.id) === String(it.product_id) ? 'selected' : ''}>${p.code} — ${p.name} (${p.pricing_unit === 'm2' ? 'per m²' : 'per ' + p.unit_label})</option>`
    ).join('');

    const div = document.createElement('div');
    div.className = 'item-row rounded-xl border border-[#E6DFD5] bg-[#FAF7F2]/60 p-3.5 space-y-3';
    div.innerHTML = `
        <div class="grid grid-cols-1 gap-2.5 md:grid-cols-12 md:items-end">
            <div class="md:col-span-4">
                <label class="sakinah-label">Bahan / Layanan</label>
                <select name="items[${i}][product_id]" class="sakinah-input prod-sel" onchange="onProductChange(this)">${optionsHtml}</select>
            </div>
            <div class="md:col-span-4">
                <label class="sakinah-label">Nama Pesanan / Pekerjaan (tampil di nota)</label>
                <input type="text" name="items[${i}][description]" value="${escapeHtml(it.description)}" placeholder="Otomatis pakai judul order jika kosong" class="sakinah-input">
            </div>
            <div class="md:col-span-3">
                <label class="sakinah-label">Finishing / Catatan</label>
                <input type="text" name="items[${i}][notes]" value="${escapeHtml(it.notes)}" placeholder="Mata ayam / Laminasi" class="sakinah-input">
            </div>
            <div class="md:col-span-1 flex justify-end">
                <button type="button" onclick="removeItemRow(this)" class="rounded-lg border border-rose-200 bg-white px-2.5 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50 cursor-pointer" title="Hapus baris">&times;</button>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4 md:grid-cols-12 md:items-end">
            <div class="md:col-span-1">
                <label class="sakinah-label">Jml</label>
                <input type="number" min="1" name="items[${i}][qty]" value="${it.qty}" oninput="recalcTotals()" class="sakinah-input font-mono inp-qty">
            </div>
            <div class="md:col-span-2">
                <label class="sakinah-label">Lebar</label>
                <input type="number" step="any" min="0.01" name="items[${i}][width]" value="${it.width}" oninput="recalcTotals()" class="sakinah-input font-mono inp-w">
            </div>
            <div class="md:col-span-2">
                <label class="sakinah-label">Tinggi</label>
                <input type="number" step="any" min="0.01" name="items[${i}][height]" value="${it.height}" oninput="recalcTotals()" class="sakinah-input font-mono inp-h">
            </div>
            <div class="md:col-span-1">
                <label class="sakinah-label">Satuan</label>
                <select name="items[${i}][dimension_unit]" onchange="recalcTotals()" class="sakinah-input inp-unit">
                    <option value="cm" ${it.dimension_unit === 'cm' ? 'selected' : ''}>cm</option>
                    <option value="m" ${it.dimension_unit === 'm' ? 'selected' : ''}>m</option>
                    <option value="mm" ${it.dimension_unit === 'mm' ? 'selected' : ''}>mm</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="sakinah-label">Harga Satuan (Rp)${IS_CLASSIC_ADMIN ? '' : ' <span class="text-[10px] font-normal text-[#6E5C59]">(Terkunci)</span>'}</label>
                <input type="number" min="0" name="items[${i}][unit_price]" value="${it.unit_price}" oninput="recalcTotals()" ${IS_CLASSIC_ADMIN ? '' : 'readonly'} class="sakinah-input font-mono inp-price${IS_CLASSIC_ADMIN ? '' : ' bg-slate-100/80 text-slate-600 cursor-not-allowed'}">
                <input type="hidden" name="items[${i}][unit_hpp]" value="${it.unit_hpp}" class="inp-hpp">
            </div>
            <div class="md:col-span-1">
                <label class="sakinah-label">Desain</label>
                <input type="number" min="0" name="items[${i}][design_fee]" value="${it.design_fee}" oninput="recalcTotals()" class="sakinah-input font-mono inp-design">
            </div>
            <div class="md:col-span-1">
                <label class="sakinah-label">Lain2</label>
                <input type="number" min="0" name="items[${i}][other_fee]" value="${it.other_fee}" oninput="recalcTotals()" class="sakinah-input font-mono inp-other">
            </div>
            <div class="md:col-span-2 text-right">
                <div class="text-[10px] font-bold uppercase text-[#6E5C59] lbl-nota-dim">1.00x1.00 PCS</div>
                <div class="font-mono text-sm font-extrabold text-[#3B2322] lbl-row-sub">Rp 0</div>
            </div>
        </div>
    `;
    document.getElementById('itemsContainer').appendChild(div);
    recalcTotals();
}

function escapeHtml(s) {
    return String(s || '').replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

function getClassicProductPrice(p) {
    if (!p) return 0;
    const tierId = document.getElementById('priceTierSelect')?.value || '';
    if (tierId && p.tier_prices && p.tier_prices[String(tierId)] !== undefined) {
        return Number(p.tier_prices[String(tierId)]) || 0;
    }
    return Number(p.price) || 0;
}

function onClassicPriceTierChange() {
    document.querySelectorAll('.item-row').forEach(row => {
        const pid = row.querySelector('.prod-sel')?.value;
        const p = PMAP[String(pid)];
        if (p) {
            row.querySelector('.inp-price').value = getClassicProductPrice(p);
        }
    });
    recalcTotals();
}

function onProductChange(sel) {
    const row = sel.closest('.item-row');
    const p = PMAP[String(sel.value)];
    if (!p || !row) return;
    row.querySelector('.inp-price').value = getClassicProductPrice(p);
    row.querySelector('.inp-hpp').value = p.cost_price;
    recalcTotals();
}

function removeItemRow(btn) {
    const rows = document.querySelectorAll('.item-row');
    if (rows.length <= 1) {
        window.sakinahAlert({
            title: 'Item Tidak Bisa Dihapus',
            message: 'Minimal harus ada 1 item pesanan di dalam nota.',
            confirmText: 'Mengerti',
            tone: 'info',
        });
        return;
    }
    btn.closest('.item-row').remove();
    recalcTotals();
}

function recalcTotals() {
    let subtotal = 0;
    let totalHpp = 0;
    document.querySelectorAll('.item-row').forEach(row => {
        const pid = row.querySelector('.prod-sel').value;
        const p = PMAP[String(pid)] || { pricing_unit: 'm2', unit_label: 'PCS' };
        const qty = Math.max(1, parseInt(row.querySelector('.inp-qty').value) || 1);
        const unit = row.querySelector('.inp-unit').value;
        const wCm = toCm(row.querySelector('.inp-w').value, unit);
        const hCm = toCm(row.querySelector('.inp-h').value, unit);
        const price = parseInt(row.querySelector('.inp-price').value) || 0;
        const hppUnit = parseInt(row.querySelector('.inp-hpp').value) || 0;
        const design = parseInt(row.querySelector('.inp-design').value) || 0;
        const other = parseInt(row.querySelector('.inp-other').value) || 0;

        const area = (wCm / 100) * (hCm / 100);
        const base = p.pricing_unit === 'm2' ? Math.round(qty * area * price) : (qty * price);
        const rowHpp = p.pricing_unit === 'm2' ? Math.round(qty * area * hppUnit) : (qty * hppUnit);
        const rowSub = base + design + other;

        subtotal += rowSub;
        totalHpp += rowHpp;

        const dimStr = p.pricing_unit === 'm2'
            ? `${(wCm/100).toFixed(2)}x${(hCm/100).toFixed(2)} m (${p.unit_label})`
            : p.unit_label;
        row.querySelector('.lbl-nota-dim').textContent = dimStr;
        row.querySelector('.lbl-row-sub').textContent = formatRp(rowSub);
    });

    const discount = parseInt(document.getElementById('inpDiscount').value) || 0;
    const taxPct = parseFloat(document.getElementById('inpTaxPct').value) || 0;
    const otherCost = parseInt(document.getElementById('inpOtherCost').value) || 0;
    const dpp = Math.max(0, subtotal - discount);
    const tax = Math.round(dpp * taxPct / 100);
    const total = dpp + tax + otherCost;

    document.getElementById('sumSubtotal').textContent = formatRp(subtotal);
    document.getElementById('sumTotal').textContent = formatRp(total);
    const hppEl = document.getElementById('sumHpp');
    const profitEl = document.getElementById('sumProfit');
    if (hppEl) hppEl.textContent = formatRp(totalHpp);
    if (profitEl) profitEl.textContent = formatRp(total - totalHpp);
    window.__currentOrderTotal = total;
    recalcChange();
}

function fillExactCash() {
    const t = window.__currentOrderTotal || 0;
    const cashInp = document.getElementById('inpCashPaid');
    const recvInp = document.getElementById('inpCashReceived');
    if (cashInp) cashInp.value = t;
    if (recvInp) recvInp.value = t;
    recalcChange();
}

function recalcChange() {
    const cashInp = document.getElementById('inpCashPaid');
    const recvInp = document.getElementById('inpCashReceived');
    const lbl = document.getElementById('lblCashChange');
    if (!lbl) return;
    const paid = parseInt(cashInp?.value) || 0;
    const recv = parseInt(recvInp?.value) || 0;
    const change = Math.max(0, recv - paid);
    lbl.textContent = formatRp(change);
}

document.addEventListener('DOMContentLoaded', () => {
    toggleNewCustomer();
    if (INITIAL_ITEMS && INITIAL_ITEMS.length > 0) {
        INITIAL_ITEMS.forEach(it => addItemRow(it));
    } else {
        addItemRow();
    }
});
</script>
@endpush
@endif
@endsection
