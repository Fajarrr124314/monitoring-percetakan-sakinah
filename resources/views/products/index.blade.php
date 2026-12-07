@php
    use App\Services\NotaFormatter;
@endphp
@extends('layouts.app')

@section('title', 'Bahan & Layanan')
@section('heading', 'Master Bahan & Daftar Harga')
@section('subheading', 'Atur kode bahan, harga jual, HPP dasar & batas stok minimum (m² atau pcs)')

@section('content')
<div class="space-y-5">
    @php
        $defaultTier = $priceTiers->firstWhere('is_default', true) ?? $priceTiers->first();
        $extraTiers = $priceTiers->filter(fn ($t) => $defaultTier ? $t->id !== $defaultTier->id : true);
    @endphp

    @if (auth()->user()?->isAdmin())
    {{-- Kelola Kategori Harga (End User, Reseller, dll) --}}
    <div class="sakinah-card p-4 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EFE9E0] pb-2.5">
            <div>
                <h2 class="text-sm font-bold text-[#241414]">Kategori Harga Pelanggan (End User / Reseller / Lainnya)</h2>
                <p class="text-[11px] text-[#6E5C59]">Tambah atau ubah kategori harga di sini, lalu atur nominal harganya pada masing-masing bahan di bawah.</p>
            </div>
            <form method="POST" action="{{ route('price-tiers.store') }}" class="flex items-center gap-2">
                @csrf
                <input type="text" name="name" required placeholder="Tambah kategori (mis: Grosir)" class="sakinah-input w-52 text-xs">
                <button type="submit" class="btn-cyan text-xs shrink-0">+ Kategori Harga</button>
            </form>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach ($priceTiers as $tier)
                <div class="flex items-center gap-1.5 rounded-xl border border-[#E6DFD5] bg-[#FAF7F2] px-2.5 py-1.5 text-xs">
                    <form method="POST" action="{{ route('price-tiers.update', $tier) }}" class="flex items-center gap-1.5">
                        @csrf
                        @method('PUT')
                        <input type="text" name="name" value="{{ $tier->name }}" required class="w-28 rounded border border-[#DDD5CA] bg-white px-2 py-0.5 text-xs font-bold text-[#241414]">
                        @if ($tier->is_default)
                            <span class="rounded bg-sky-100 px-1.5 py-0.5 text-[10px] font-bold text-[#0E82C4]">Utama</span>
                        @endif
                        <button type="submit" class="rounded bg-[#3B2322] px-2 py-0.5 text-[10px] font-bold text-white hover:bg-[#0E94D4] cursor-pointer">Ubah</button>
                    </form>
                    @if (! $tier->is_default)
                        <form method="POST" action="{{ route('price-tiers.destroy', $tier) }}" data-confirm="Kategori harga ini beserta harga khususnya akan dihapus." data-confirm-title="Hapus Kategori Harga?" data-confirm-detail="{{ $tier->name }}" data-confirm-button="Ya, Hapus" data-confirm-tone="danger">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded px-1.5 py-0.5 text-[11px] font-bold text-rose-600 hover:bg-rose-50 cursor-pointer" title="Hapus">&times;</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <form method="POST" action="{{ route('products.store') }}" class="sakinah-card p-5 grid grid-cols-1 gap-3 sm:grid-cols-12 sm:items-end">
        @csrf
        <div class="sm:col-span-2">
            <label class="sakinah-label">Kode Bahan *</label>
            <input type="text" name="code" required placeholder="FLX-340" class="sakinah-input font-mono">
        </div>
        <div class="sm:col-span-3">
            <label class="sakinah-label">Nama Bahan / Layanan *</label>
            <input type="text" name="name" required placeholder="FLEXY KOREA 340GR" class="sakinah-input">
        </div>
        <div class="sm:col-span-2 relative" data-pu-combo>
            <label class="sakinah-label">Kategori</label>
            <input type="text" name="category" value="{{ $cat !== '' ? $cat : 'Banner & Outdoor' }}" autocomplete="off"
                   onfocus="openPuDropdown(this)" onclick="openPuDropdown(this)"
                   oninput="openPuDropdown(this, true)"
                   class="sakinah-input pr-6" placeholder="Pilih atau ketik kategori...">
            <span class="pointer-events-none absolute right-2.5 bottom-2.5 text-[10px] text-[#6E5C59]">&#9662;</span>
            <div data-pu-menu class="hidden absolute left-0 top-full z-40 mt-1 max-h-56 w-full min-w-[11rem] overflow-y-auto rounded-lg border border-[#DDD5CA] bg-white py-1 shadow-lg dark:border-[#3A2C29] dark:bg-[#231918]">
                @foreach ($categories as $catOpt)
                    <button type="button" onclick="pickPuOption(this, @js($catOpt), false)"
                            class="block w-full px-3 py-1.5 text-left text-xs font-semibold text-[#241414] hover:bg-sky-50 hover:text-[#0E94D4] dark:text-[#F5EFE8] dark:hover:bg-sky-950/50">
                        {{ $catOpt }}
                    </button>
                @endforeach
            </div>
        </div>
        <div class="sm:col-span-1 relative" data-pu-combo>
            <label class="sakinah-label">Hitung</label>
            <input type="text" name="pricing_unit" value="m2" required autocomplete="off"
                   onfocus="openPuDropdown(this)" onclick="openPuDropdown(this)"
                   oninput="syncUnitLabelFromPricing(this); openPuDropdown(this, true)"
                   class="sakinah-input lowercase pr-6">
            <span class="pointer-events-none absolute right-2 bottom-2.5 text-[10px] text-[#6E5C59]">&#9662;</span>
            <div data-pu-menu class="hidden absolute left-0 top-full z-40 mt-1 max-h-48 w-28 overflow-y-auto rounded-lg border border-[#DDD5CA] bg-white py-1 shadow-lg dark:border-[#3A2C29] dark:bg-[#231918]">
                @foreach ($pricingUnits ?? ['m2', 'pcs', 'box', 'rim', 'lusin', 'set'] as $puOpt)
                    <button type="button" onclick="pickPuOption(this, @js($puOpt), true)"
                            class="block w-full px-3 py-1.5 text-left text-xs font-semibold text-[#241414] hover:bg-sky-50 hover:text-[#0E94D4] dark:text-[#F5EFE8] dark:hover:bg-sky-950/50">
                        {{ $puOpt }}
                    </button>
                @endforeach
            </div>
        </div>
        <div class="sm:col-span-1 relative" data-pu-combo>
            <label class="sakinah-label">Satuan</label>
            <input type="text" name="unit_label" value="PCS" required autocomplete="off"
                   onfocus="openPuDropdown(this)" onclick="openPuDropdown(this)"
                   oninput="openPuDropdown(this, true)"
                   placeholder="PCS / BOX..." class="sakinah-input uppercase pr-6">
            <span class="pointer-events-none absolute right-2 bottom-2.5 text-[10px] text-[#6E5C59]">&#9662;</span>
            <div data-pu-menu class="hidden absolute left-0 top-full z-40 mt-1 max-h-48 w-28 overflow-y-auto rounded-lg border border-[#DDD5CA] bg-white py-1 shadow-lg dark:border-[#3A2C29] dark:bg-[#231918]">
                @foreach ($unitLabels ?? ['PCS', 'BOX', 'RIM', 'LUSIN', 'SET'] as $unitOpt)
                    <button type="button" onclick="pickPuOption(this, @js($unitOpt), false)"
                            class="block w-full px-3 py-1.5 text-left text-xs font-semibold text-[#241414] hover:bg-sky-50 hover:text-[#0E94D4] dark:text-[#F5EFE8] dark:hover:bg-sky-950/50">
                        {{ $unitOpt }}
                    </button>
                @endforeach
            </div>
        </div>
        <div class="sm:col-span-1">
            <label class="sakinah-label">HPP (Rp)</label>
            <input type="number" min="0" name="cost_price" value="0" required class="sakinah-input font-mono">
        </div>
        <div class="sm:col-span-1">
            <label class="sakinah-label">{{ $defaultTier?->name ?? 'End User' }}</label>
            <input type="number" min="0" name="price" value="20000" required class="sakinah-input font-mono">
        </div>
        <div class="sm:col-span-1">
            <button type="submit" class="btn-espresso w-full">+ Tambah</button>
        </div>

        @foreach ($extraTiers as $tier)
            <div class="sm:col-span-2">
                <label class="sakinah-label">Harga {{ $tier->name }} (Rp)</label>
                <input type="number" min="0" name="prices[{{ $tier->id }}]" placeholder="Opsional" class="sakinah-input font-mono">
            </div>
        @endforeach

        <div class="sm:col-span-2">
            <label class="sakinah-label">Stok Awal</label>
            <input type="number" step="0.01" min="0" name="stock" value="0" class="sakinah-input font-mono">
        </div>
        <div class="sm:col-span-2">
            <label class="sakinah-label">Batas Stok Min</label>
            <input type="number" step="0.01" min="0" name="min_stock" value="10" class="sakinah-input font-mono">
        </div>
        <div class="sm:col-span-8 flex flex-wrap items-center justify-between gap-2 pt-2 text-xs">
            <label class="inline-flex items-center gap-2 font-semibold text-[#3B2322] cursor-pointer">
                <input type="checkbox" name="track_stock" value="1" checked class="rounded border-[#DDD5CA]">
                <span>Pantau &amp; kurangi stok otomatis saat order masuk</span>
            </label>
            <a href="{{ route('stocks.index') }}" class="font-bold text-[#0E94D4] hover:underline">Kelola Stok Masuk &amp; Opname &rarr;</a>
        </div>
    </form>
    @else
        <div class="sakinah-card p-3.5 text-xs text-[#6E5C59]">Daftar harga &amp; stok resmi (mode baca untuk Kasir — penambahan bahan atau ubah harga hanya dapat dilakukan Admin).</div>
    @endif

    <div class="sakinah-card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EFE9E0] px-5 py-3">
            <div class="text-sm font-bold text-[#241414]">Daftar Bahan &amp; Layanan ({{ $products->total() }})</div>
            <div class="flex flex-wrap items-center gap-1.5">
                <a href="{{ route('products.index', $q !== '' ? ['q' => $q] : []) }}"
                   class="rounded-full px-2.5 py-1 text-[11px] font-bold transition {{ $cat === '' ? 'bg-[#3B2322] text-white' : 'bg-[#F3EFE8] text-[#5C4B48] hover:bg-[#E6DFD5]' }}">
                    Semua
                </a>
                @foreach ($categories as $catPill)
                    <a href="{{ route('products.index', array_filter(['cat' => $catPill, 'q' => $q])) }}"
                       class="rounded-full px-2.5 py-1 text-[11px] font-bold transition {{ $cat === $catPill ? 'bg-[#0E94D4] text-white' : 'bg-[#F3EFE8] text-[#5C4B48] hover:bg-[#E6DFD5]' }}">
                        {{ $catPill }}
                    </a>
                @endforeach
            </div>
            <form method="GET" class="flex w-full gap-2 sm:w-auto">
                @if ($cat !== '')
                    <input type="hidden" name="cat" value="{{ $cat }}">
                @endif
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari kode / nama bahan..." class="sakinah-input flex-1 sm:w-56 sm:flex-initial">
                <button type="submit" class="btn-paper shrink-0">Cari</button>
            </form>
        </div>
        <div class="divide-y divide-[#EFE9E0]">
            @foreach ($products as $p)
                <details class="group px-5 py-3">
                    <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="font-mono font-bold text-[#3B2322] bg-[#F3EFE8] px-2 py-0.5 rounded">{{ $p->code }}</span>
                            <span class="font-bold text-[#241414] text-sm">{{ $p->name }}</span>
                            <span class="text-[#6E5C59]">{{ $p->category }}</span>
                            @if ($p->track_stock)
                                <span class="rounded-full px-2 py-0.5 font-mono text-[10px] font-bold {{ $p->isOutOfStock() ? 'bg-rose-100 text-rose-800' : ($p->isLowStock() ? 'bg-amber-100 text-amber-800' : 'bg-emerald-50 text-emerald-700') }}">
                                    Stok: {{ rtrim(rtrim(number_format($p->stock, 2, ',', '.'), '0'), ',') }} {{ $p->stock_unit }}
                                </span>
                            @else
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">Non-Stok</span>
                            @endif
                            @if (!$p->is_active)
                                <span class="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold text-rose-700">Nonaktif</span>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-3 font-mono">
                            @if (auth()->user()?->isAdmin())
                                <span class="text-[#6E5C59]">HPP: {{ NotaFormatter::rupiah($p->cost_price) }}</span>
                            @endif
                            <span class="font-bold text-[#0E94D4]">{{ $defaultTier?->name ?? 'End User' }}: {{ NotaFormatter::rupiah($p->price) }} / {{ $p->pricing_unit === 'm2' ? 'm²' : $p->unit_label }}</span>
                            @foreach ($extraTiers as $tier)
                                @php $tierRow = $p->prices->firstWhere('price_tier_id', $tier->id); @endphp
                                @if ($tierRow && $tierRow->price > 0)
                                    <span class="rounded bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 text-[11px] font-bold text-emerald-800">{{ $tier->name }}: {{ NotaFormatter::rupiah($tierRow->price) }}</span>
                                @endif
                            @endforeach
                            @if (auth()->user()?->isAdmin())
                                <span class="font-sans font-semibold text-[#3B2322] group-open:hidden">Edit</span>
                            @endif
                        </div>
                    </summary>

                    @if (auth()->user()?->isAdmin())
                    <div class="mt-3 rounded-xl border border-[#E6DFD5] bg-[#FAF7F2] p-3.5">
                        <form method="POST" action="{{ route('products.update', $p) }}" class="grid grid-cols-1 gap-2.5 sm:grid-cols-12 sm:items-end">
                            @csrf
                            @method('PUT')
                            <div class="sm:col-span-2">
                                <label class="sakinah-label">Kode</label>
                                <input type="text" name="code" value="{{ $p->code }}" required class="sakinah-input font-mono">
                            </div>
                            <div class="sm:col-span-3">
                                <label class="sakinah-label">Nama Bahan</label>
                                <input type="text" name="name" value="{{ $p->name }}" required class="sakinah-input">
                            </div>
                            <div class="sm:col-span-2 relative" data-pu-combo>
                                <label class="sakinah-label">Kategori</label>
                                <input type="text" name="category" value="{{ $p->category }}" autocomplete="off"
                                       onfocus="openPuDropdown(this)" onclick="openPuDropdown(this)"
                                       oninput="openPuDropdown(this, true)"
                                       class="sakinah-input pr-6">
                                <span class="pointer-events-none absolute right-2.5 bottom-2.5 text-[10px] text-[#6E5C59]">&#9662;</span>
                                <div data-pu-menu class="hidden absolute left-0 top-full z-40 mt-1 max-h-56 w-full min-w-[11rem] overflow-y-auto rounded-lg border border-[#DDD5CA] bg-white py-1 shadow-lg dark:border-[#3A2C29] dark:bg-[#231918]">
                                    @foreach ($categories as $catOpt)
                                        <button type="button" onclick="pickPuOption(this, @js($catOpt), false)"
                                                class="block w-full px-3 py-1.5 text-left text-xs font-semibold text-[#241414] hover:bg-sky-50 hover:text-[#0E94D4] dark:text-[#F5EFE8] dark:hover:bg-sky-950/50">
                                            {{ $catOpt }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                            <div class="sm:col-span-1 relative" data-pu-combo>
                                <label class="sakinah-label">Hitung</label>
                                <input type="text" name="pricing_unit" value="{{ $p->pricing_unit }}" required autocomplete="off"
                                       onfocus="openPuDropdown(this)" onclick="openPuDropdown(this)"
                                       oninput="syncUnitLabelFromPricing(this); openPuDropdown(this, true)"
                                       class="sakinah-input lowercase pr-6">
                                <span class="pointer-events-none absolute right-2 bottom-2.5 text-[10px] text-[#6E5C59]">&#9662;</span>
                                <div data-pu-menu class="hidden absolute left-0 top-full z-40 mt-1 max-h-48 w-28 overflow-y-auto rounded-lg border border-[#DDD5CA] bg-white py-1 shadow-lg dark:border-[#3A2C29] dark:bg-[#231918]">
                                    @foreach ($pricingUnits ?? ['m2', 'pcs', 'box', 'rim', 'lusin', 'set'] as $puOpt)
                                        <button type="button" onclick="pickPuOption(this, @js($puOpt), true)"
                                                class="block w-full px-3 py-1.5 text-left text-xs font-semibold text-[#241414] hover:bg-sky-50 hover:text-[#0E94D4] dark:text-[#F5EFE8] dark:hover:bg-sky-950/50">
                                            {{ $puOpt }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                            <div class="sm:col-span-1 relative" data-pu-combo>
                                <label class="sakinah-label">Satuan</label>
                                <input type="text" name="unit_label" value="{{ $p->unit_label }}" required autocomplete="off"
                                       onfocus="openPuDropdown(this)" onclick="openPuDropdown(this)"
                                       oninput="openPuDropdown(this, true)"
                                       class="sakinah-input uppercase pr-6">
                                <span class="pointer-events-none absolute right-2 bottom-2.5 text-[10px] text-[#6E5C59]">&#9662;</span>
                                <div data-pu-menu class="hidden absolute left-0 top-full z-40 mt-1 max-h-48 w-28 overflow-y-auto rounded-lg border border-[#DDD5CA] bg-white py-1 shadow-lg dark:border-[#3A2C29] dark:bg-[#231918]">
                                    @foreach ($unitLabels ?? ['PCS', 'BOX', 'RIM', 'LUSIN', 'SET'] as $unitOpt)
                                        <button type="button" onclick="pickPuOption(this, @js($unitOpt), false)"
                                                class="block w-full px-3 py-1.5 text-left text-xs font-semibold text-[#241414] hover:bg-sky-50 hover:text-[#0E94D4] dark:text-[#F5EFE8] dark:hover:bg-sky-950/50">
                                            {{ $unitOpt }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                            <div class="sm:col-span-1">
                                <label class="sakinah-label">HPP</label>
                                <input type="number" min="0" name="cost_price" value="{{ $p->cost_price }}" class="sakinah-input font-mono">
                            </div>
                            <div class="sm:col-span-1">
                                <label class="sakinah-label">{{ $defaultTier?->name ?? 'End User' }}</label>
                                <input type="number" min="0" name="price" value="{{ $p->price }}" class="sakinah-input font-mono">
                            </div>
                            <div class="sm:col-span-1 flex items-center gap-2">
                                <label class="inline-flex items-center gap-1 text-[11px] font-semibold" title="Aktif">
                                    <input type="checkbox" name="is_active" value="1" @checked($p->is_active)>
                                    <span>Aktif</span>
                                </label>
                            </div>
                            @foreach ($extraTiers as $tier)
                                @php $tierVal = $p->prices->firstWhere('price_tier_id', $tier->id)?->price; @endphp
                                <div class="sm:col-span-2">
                                    <label class="sakinah-label">Harga {{ $tier->name }}</label>
                                    <input type="number" min="0" name="prices[{{ $tier->id }}]" value="{{ $tierVal }}" placeholder="Sama dg utama" class="sakinah-input font-mono">
                                </div>
                            @endforeach
                            <div class="sm:col-span-2">
                                <label class="sakinah-label">Stok</label>
                                <input type="number" step="0.01" name="stock" value="{{ $p->stock }}" class="sakinah-input font-mono">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="sakinah-label">Stok Min</label>
                                <input type="number" step="0.01" min="0" name="min_stock" value="{{ $p->min_stock }}" class="sakinah-input font-mono">
                            </div>
                            <div class="sm:col-span-6 flex items-center pt-1 text-xs">
                                <label class="inline-flex items-center gap-2 font-semibold text-[#3B2322] cursor-pointer">
                                    <input type="checkbox" name="track_stock" value="1" @checked($p->track_stock)>
                                    <span>Pantau stok otomatis</span>
                                </label>
                            </div>
                            <div class="sm:col-span-2">
                                <button type="submit" class="btn-espresso w-full">Simpan</button>
                            </div>
                        </form>
                        <form method="POST"
                              action="{{ route('products.destroy', $p) }}"
                              class="mt-2 text-right"
                              data-confirm="Bahan / layanan ini akan dihapus dari daftar master harga."
                              data-confirm-title="Hapus Bahan?"
                              data-confirm-label="Bahan / Layanan"
                              data-confirm-detail="{{ $p->code }} — {{ $p->name }}"
                              data-confirm-button="Ya, Hapus"
                              data-confirm-tone="danger">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer">Hapus Bahan</button>
                        </form>
                    </div>
                    @endif
                </details>
            @endforeach
        </div>
        <div class="border-t border-[#EFE9E0] px-5 py-3">{{ $products->links() }}</div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function syncUnitLabelFromPricing(el) {
    const form = el?.closest('form');
    const unitInp = form?.querySelector('input[name="unit_label"]');
    if (!unitInp) return;
    const val = (el.value || '').trim();
    if (val !== '') {
        unitInp.value = val.toUpperCase();
    }
}

function closeAllPuDropdowns(exceptMenu = null) {
    document.querySelectorAll('[data-pu-menu]').forEach(menu => {
        if (menu !== exceptMenu) {
            menu.classList.add('hidden');
        }
    });
}

function openPuDropdown(input, filterByText = false) {
    const wrap = input?.closest('[data-pu-combo]');
    const menu = wrap?.querySelector('[data-pu-menu]');
    if (!menu) return;
    closeAllPuDropdowns(menu);
    const q = filterByText ? (input.value || '').trim().toLowerCase() : '';
    let visibleCount = 0;
    menu.querySelectorAll('button').forEach(btn => {
        const show = q === '' || btn.textContent.trim().toLowerCase().includes(q);
        btn.classList.toggle('hidden', !show);
        if (show) visibleCount++;
    });
    menu.classList.toggle('hidden', visibleCount === 0);
}

function pickPuOption(btn, val, syncUnit = false) {
    const wrap = btn?.closest('[data-pu-combo]');
    const input = wrap?.querySelector('input');
    const menu = wrap?.querySelector('[data-pu-menu]');
    if (input) {
        input.value = val;
        if (syncUnit) {
            syncUnitLabelFromPricing(input);
        }
    }
    if (menu) menu.classList.add('hidden');
}

document.addEventListener('click', (e) => {
    if (!e.target.closest('[data-pu-combo]')) {
        closeAllPuDropdowns();
    }
});
</script>
@endpush
