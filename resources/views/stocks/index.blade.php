@php
    use App\Models\StockMovement;
    $canAdjustStock = auth()->user()?->isAdmin() || (auth()->user()?->role === 'desain');
@endphp
@extends('layouts.app')

@section('title', 'Stok Barang & Bahan')
@section('heading', 'Stok Barang & Mutasi Bahan')
@section('subheading', 'Pantau sisa bahan meteran/satuan, input stok masuk, stok opname & pemakaian order otomatis')

@section('content')
<div class="space-y-5">
    {{-- KPI Ringkas --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="sakinah-card p-4 border-t-3 border-t-[#0E94D4]">
            <div class="text-[11px] font-bold uppercase tracking-wider text-[#6E5C59]">Bahan Terpantau Stok</div>
            <div class="mt-1 font-mono text-2xl font-extrabold text-[#241414]">{{ $summary['tracked'] }}</div>
        </div>
        <div class="sakinah-card p-4 border-t-3 border-t-[#E8D400]">
            <div class="text-[11px] font-bold uppercase tracking-wider text-amber-800">Stok Menipis (&le; Min)</div>
            <div class="mt-1 font-mono text-2xl font-extrabold text-amber-700">{{ $summary['low'] }}</div>
        </div>
        <div class="sakinah-card p-4 border-t-3 border-t-[#B80C6E]">
            <div class="text-[11px] font-bold uppercase tracking-wider text-[#B80C6E]">Stok Habis (&le; 0)</div>
            <div class="mt-1 font-mono text-2xl font-extrabold text-[#B80C6E]">{{ $summary['out'] }}</div>
        </div>
    </div>

    {{-- Form Cepat Mutasi Stok (Stok Masuk / Keluar / Opname) --}}
    @if ($canAdjustStock)
    <form method="POST" action="{{ route('stocks.adjust') }}" class="sakinah-card p-5 space-y-3">
        @csrf
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EFE9E0] pb-2.5">
            <div>
                <h2 class="text-sm font-bold text-[#241414]">Input Stok Masuk / Keluar / Opname</h2>
                <p class="text-[11px] text-[#6E5C59]">Stok otomatis berkurang saat order dibuat dan kembali otomatis jika order dibatalkan.</p>
            </div>
            <a href="{{ route('products.index') }}" class="text-xs font-semibold text-[#0E94D4] hover:underline">Atur Bahan &amp; Stok Minimum &rarr;</a>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-12 sm:items-end">
            <div class="sm:col-span-4">
                <label class="sakinah-label">Pilih Bahan / Barang *</label>
                <select name="product_id" required class="sakinah-input">
                    @foreach ($allProducts as $ap)
                        <option value="{{ $ap->id }}">
                            [{{ $ap->code }}] {{ $ap->name }} — Sisa {{ rtrim(rtrim(number_format($ap->stock, 2, ',', '.'), '0'), ',') }} {{ $ap->stock_unit }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-3">
                <label class="sakinah-label">Jenis Mutasi</label>
                <select name="type" class="sakinah-input">
                    <option value="in">+ Stok Masuk (Pembelian / Roll Baru)</option>
                    <option value="out">- Stok Keluar Manual (Rusak / Terpakai)</option>
                    <option value="adjust">= Stok Opname (Set Jumlah Akhir)</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="sakinah-label">Jumlah (m&sup2; / pcs)</label>
                <input type="number" step="0.01" min="0" name="quantity" required placeholder="50" class="sakinah-input font-mono">
            </div>
            <div class="sm:col-span-2">
                <label class="sakinah-label">Catatan</label>
                <input type="text" name="note" placeholder="Beli 1 roll / Opname" class="sakinah-input">
            </div>
            <div class="sm:col-span-1">
                <button type="submit" class="btn-espresso w-full">Simpan</button>
            </div>
        </div>
    </form>
    @else
        <div class="sakinah-card p-3.5 text-xs text-[#6E5C59]">Mode baca stok untuk Kasir. Penyesuaian stok masuk, keluar manual, dan opname hanya dapat dilakukan oleh Admin atau Design Grafis.</div>
    @endif

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
        {{-- Daftar Stok Bahan --}}
        <div class="sakinah-card xl:col-span-2 overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EFE9E0] px-5 py-3">
                <div class="text-sm font-bold text-[#241414]">Daftar Stok Bahan ({{ $products->count() }})</div>
                <form method="GET" action="{{ route('stocks.index') }}" class="flex w-full flex-wrap gap-2 sm:w-auto">
                    <input type="text"
                           id="stockLiveSearch"
                           name="q"
                           value="{{ $q }}"
                           oninput="filterStockTableRows(this.value)"
                           placeholder="Cari kode / bahan / kategori..."
                           class="sakinah-input flex-1 sm:w-52 sm:flex-initial">
                    <select name="filter" onchange="this.form.submit()" class="sakinah-input w-auto">
                        <option value="semua" @selected($filter === 'semua')>Semua Bahan</option>
                        <option value="low" @selected($filter === 'low')>Stok Menipis / Habis</option>
                        <option value="out" @selected($filter === 'out')>Habis Saja</option>
                        <option value="ok" @selected($filter === 'ok')>Stok Aman</option>
                    </select>
                    <button type="submit" class="btn-paper">Cari</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#3B2322] text-[11px] font-bold text-white">
                        <tr>
                            <th class="px-4 py-2.5">Bahan / Barang</th>
                            <th class="px-4 py-2.5">Stok &amp; Status</th>
                            @if ($canAdjustStock)
                                <th class="px-4 py-2.5 text-right">Edit Stok Langsung</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFE9E0]">
                        @forelse ($products as $p)
                            <tr data-stock-row
                                data-search="{{ strtolower($p->code . ' ' . $p->name . ' ' . $p->category) }}"
                                class="hover:bg-[#FAF7F2]">
                                <td class="px-4 py-2.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-600">{{ $p->code }}</span>
                                        <span class="text-[10px] font-semibold text-[#0E82C4]">{{ $p->category }}</span>
                                    </div>
                                    <div class="mt-0.5 font-bold text-[#241414]">{{ $p->name }}</div>
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-sm font-extrabold tabular-nums {{ $p->isOutOfStock() ? 'text-[#B80C6E]' : ($p->isLowStock() ? 'text-amber-700' : 'text-[#241414]') }}">
                                            @if ($p->track_stock)
                                                {{ rtrim(rtrim(number_format($p->stock, 2, ',', '.'), '0'), ',') }} {{ $p->stock_unit }}
                                            @else
                                                <span class="text-xs text-[#6E5C59] font-normal">Non-Stok</span>
                                            @endif
                                        </span>
                                        @if (! $p->track_stock)
                                            <span class="rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-[10px] font-bold text-slate-600">Jasa</span>
                                        @elseif ($p->isOutOfStock())
                                            <span class="rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-[10px] font-bold text-rose-800">Habis</span>
                                        @elseif ($p->isLowStock())
                                            <span class="rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-800">Menipis</span>
                                        @else
                                            <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-800">Aman</span>
                                        @endif
                                    </div>
                                    @if ($p->track_stock)
                                        <div class="font-mono text-[10px] text-[#6E5C59]">
                                            Min: {{ rtrim(rtrim(number_format($p->min_stock, 2, ',', '.'), '0'), ',') }} {{ $p->stock_unit }}
                                        </div>
                                    @endif
                                </td>
                                @if ($canAdjustStock)
                                    <td class="px-4 py-2 text-right whitespace-nowrap">
                                        <form method="POST" action="{{ route('stocks.adjust') }}" class="inline-flex items-center justify-end gap-1.5">
                                            @csrf
                                            <input type="hidden" name="product_id" value="{{ $p->id }}">
                                            <select name="type" class="sakinah-input w-auto py-1 px-1.5 text-[11px] font-semibold">
                                                <option value="adjust">= Set</option>
                                                <option value="in">+ Masuk</option>
                                                <option value="out">- Keluar</option>
                                            </select>
                                            <input type="number"
                                                   step="0.01"
                                                   min="0"
                                                   name="quantity"
                                                   required
                                                   value="{{ (float) $p->stock }}"
                                                   class="sakinah-input w-16 py-1 px-1.5 text-center font-mono text-[11px] font-bold">
                                            <button type="submit" class="btn-cyan py-1 px-2.5 text-[11px]">Simpan</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canAdjustStock ? 3 : 2 }}" class="px-4 py-8 text-center text-[#6E5C59]">Belum ada data bahan yang cocok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Log Riwayat Mutasi Stok --}}
        <div class="sakinah-card overflow-hidden flex flex-col">
            <div class="border-b border-[#EFE9E0] px-5 py-3">
                <h2 class="text-sm font-bold text-[#241414]">Riwayat Mutasi Terbaru</h2>
                <p class="text-[11px] text-[#6E5C59]">40 aktivitas stok masuk, keluar &amp; opname terakhir.</p>
            </div>
            <div class="divide-y divide-[#EFE9E0] flex-1 overflow-y-auto max-h-[600px]">
                @forelse ($movements as $mv)
                    <div class="px-4 py-3 text-xs space-y-1 hover:bg-[#FAF7F2]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-[#241414] truncate">{{ $mv->product?->name ?? '-' }}</span>
                            <span class="shrink-0 font-mono font-extrabold {{ $mv->quantity >= 0 ? 'text-emerald-700' : 'text-[#B80C6E]' }}">
                                {{ $mv->quantity >= 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($mv->quantity, 2, ',', '.'), '0'), ',') }} {{ $mv->product?->stock_unit }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-[10px] text-[#6E5C59]">
                            <span>{{ StockMovement::TYPES[$mv->type] ?? $mv->type }} · {{ $mv->note }}</span>
                            <span class="font-mono">Sisa: {{ rtrim(rtrim(number_format($mv->stock_after, 2, ',', '.'), '0'), ',') }}</span>
                        </div>
                        <div class="text-[10px] text-[#94827C]">
                            {{ $mv->actor_name }} · {{ $mv->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }}
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-xs text-[#6E5C59]">Belum ada riwayat mutasi stok.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function filterStockTableRows(q) {
    const term = String(q || '').trim().toLowerCase();
    document.querySelectorAll('[data-stock-row]').forEach(row => {
        const hay = row.getAttribute('data-search') || '';
        row.classList.toggle('hidden', term !== '' && !hay.includes(term));
    });
}
</script>
@endpush
@endsection
