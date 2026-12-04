@extends('layouts.app')

@section('title', 'Data Pelanggan')
@section('heading', 'Master Data Pelanggan')
@section('subheading', 'Daftar pelanggan, perusahaan & kontak untuk dicetak pada kolom "Kepada" di nota')

@section('content')
<div class="space-y-5">
    <form method="POST" action="{{ route('customers.store') }}" class="sakinah-card p-5 grid grid-cols-1 gap-3 sm:grid-cols-6 sm:items-end">
        @csrf
        <div class="sm:col-span-2">
            <label class="sakinah-label">Nama Pelanggan / Perusahaan *</label>
            <input type="text" name="name" required placeholder="Contoh: YOGYA KARAWANG" class="sakinah-input">
        </div>
        <div>
            <label class="sakinah-label">No. Telepon / WA</label>
            <input type="text" name="phone" placeholder="+62 8..." class="sakinah-input">
        </div>
        <div>
            <label class="sakinah-label">Kategori Harga</label>
            <select name="price_tier_id" class="sakinah-input">
                <option value="">Otomatis (Default)</option>
                @foreach ($priceTiers as $tier)
                    <option value="{{ $tier->id }}">{{ $tier->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="sakinah-label">Kota</label>
            <input type="text" name="city" value="Karawang" class="sakinah-input">
        </div>
        <div>
            <button type="submit" class="btn-espresso w-full">+ Tambah</button>
        </div>
        <div class="sm:col-span-4">
            <label class="sakinah-label">Alamat Lengkap (tampil di nota &amp; surat jalan)</label>
            <input type="text" name="address" placeholder="Alamat pelanggan..." class="sakinah-input">
        </div>
        <div class="sm:col-span-2">
            <label class="sakinah-label">Provinsi</label>
            <input type="text" name="province" value="Jawa Barat" class="sakinah-input">
        </div>
    </form>

    <div class="sakinah-card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EFE9E0] px-5 py-3">
            <div class="text-sm font-bold text-[#241414]">Daftar Pelanggan ({{ $customers->total() }})</div>
            <form method="GET" class="flex w-full gap-2 sm:w-auto">
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama / telp..." class="sakinah-input flex-1 sm:w-56 sm:flex-initial">
                <button type="submit" class="btn-paper shrink-0">Cari</button>
            </form>
        </div>
        <div class="divide-y divide-[#EFE9E0]">
            @forelse ($customers as $c)
                <details class="group px-5 py-3">
                    <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-2 text-xs">
                        <div>
                            <span class="font-bold text-[#241414] text-sm">{{ $c->name }}</span>
                            <span class="ml-2 font-mono text-[#6E5C59]">{{ $c->phone ?: 'Tanpa NoTelp' }}</span>
                            <span class="ml-2 text-[#6E5C59]">{{ implode(', ', array_filter([$c->address, $c->city, $c->province])) }}</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            @php
                                $tierName = $c->priceTier?->name ?? 'Default';
                                $tierLower = strtolower($tierName);
                                $tierBadgeCls = str_contains($tierLower, 'reseller')
                                    ? 'bg-fuchsia-100 border-fuchsia-300 text-[#B80C6E] dark:bg-fuchsia-950/50 dark:border-fuchsia-800 dark:text-[#F472B6]'
                                    : (str_contains($tierLower, 'end')
                                        ? 'bg-sky-100 border-sky-300 text-[#0E82C4] dark:bg-sky-950/50 dark:border-sky-800 dark:text-[#67E8F9]'
                                        : ($c->priceTier
                                            ? 'bg-amber-100 border-amber-300 text-amber-800 dark:bg-amber-950/50 dark:border-amber-800 dark:text-amber-300'
                                            : 'bg-slate-100 border-slate-300 text-slate-700 dark:bg-[#2A1F1E] dark:border-[#3A2C29] dark:text-[#D5C7C0]'));
                            @endphp
                            <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-[11px] font-extrabold {{ $tierBadgeCls }}">
                                <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                {{ $tierName }}
                            </span>
                            @if ($custWa = \App\Services\NotaFormatter::whatsappUrl($c->phone, "Halo {$c->name}, dari " . ($businessName ?? 'Percetakan Sakinah') . '.'))
                                <a href="{{ $custWa }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   onclick="event.stopPropagation();"
                                   title="Hubungi {{ $c->name }} via WhatsApp ({{ $c->phone }})"
                                   class="inline-flex items-center gap-1 rounded-full bg-[#25D366] px-2.5 py-1 text-[11px] font-bold text-white shadow-2xs hover:bg-[#1EBE5D] transition">
                                    @include('partials.whatsapp-icon', ['class' => 'h-3 w-3 shrink-0'])
                                    <span>WA</span>
                                </a>
                            @endif
                            @if ($c->orders_count > 0)
                                <a href="{{ route('orders.index', ['customer_id' => $c->id, 'view' => 'nota']) }}"
                                   onclick="event.stopPropagation();"
                                   class="rounded-lg border border-[#DDD5CA] bg-white px-2.5 py-1 text-[11px] font-bold text-[#3B2322] hover:bg-[#FAF7F2]">
                                    Nota
                                </a>
                                <a href="{{ route('customers.surat-jalan', $c) }}"
                                   onclick="event.stopPropagation();"
                                   class="rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1 text-[11px] font-bold text-[#0E82C4] hover:bg-sky-100">
                                    Surat Jalan
                                </a>
                            @endif
                            <span class="rounded-full bg-[#F3EFE8] px-2.5 py-0.5 font-mono text-[11px] font-bold text-[#3B2322]">{{ $c->orders_count }} order</span>
                            <span class="font-semibold text-[#0E94D4] group-open:hidden">Edit</span>
                        </div>
                    </summary>

                    <div class="mt-3 rounded-xl border border-[#E6DFD5] bg-[#FAF7F2] p-3.5">
                        <form method="POST" action="{{ route('customers.update', $c) }}" class="grid grid-cols-1 gap-2.5 sm:grid-cols-6 sm:items-end">
                            @csrf
                            @method('PUT')
                            <div class="sm:col-span-2">
                                <label class="sakinah-label">Nama</label>
                                <input type="text" name="name" value="{{ $c->name }}" required class="sakinah-input">
                            </div>
                            <div>
                                <label class="sakinah-label">No. Telp</label>
                                <input type="text" name="phone" value="{{ $c->phone }}" class="sakinah-input">
                            </div>
                            <div>
                                <label class="sakinah-label">Kategori Harga</label>
                                <select name="price_tier_id" class="sakinah-input">
                                    <option value="">Default</option>
                                    @foreach ($priceTiers as $tier)
                                        <option value="{{ $tier->id }}" @selected((int) $c->price_tier_id === $tier->id)>{{ $tier->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="sakinah-label">Kota</label>
                                <input type="text" name="city" value="{{ $c->city }}" class="sakinah-input">
                            </div>
                            <div class="flex gap-2">
                                <button type="submit" class="btn-espresso flex-1">Simpan</button>
                            </div>
                            <div class="sm:col-span-4">
                                <label class="sakinah-label">Alamat</label>
                                <input type="text" name="address" value="{{ $c->address }}" class="sakinah-input">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="sakinah-label">Provinsi</label>
                                <input type="text" name="province" value="{{ $c->province }}" class="sakinah-input">
                            </div>
                        </form>
                        @if ($c->orders_count === 0 && auth()->user()?->isAdmin())
                            <form method="POST"
                                  action="{{ route('customers.destroy', $c) }}"
                                  class="mt-2 text-right"
                                  data-confirm="Data pelanggan ini akan dihapus permanen dari master pelanggan."
                                  data-confirm-title="Hapus Pelanggan?"
                                  data-confirm-label="Pelanggan"
                                  data-confirm-detail="{{ $c->name }}"
                                  data-confirm-button="Ya, Hapus"
                                  data-confirm-tone="danger">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer">Hapus Pelanggan</button>
                            </form>
                        @endif
                    </div>
                </details>
            @empty
                <div class="p-8 text-center text-xs text-[#6E5C59]">Belum ada data pelanggan.</div>
            @endforelse
        </div>
        <div class="border-t border-[#EFE9E0] px-5 py-3">{{ $customers->links() }}</div>
    </div>
</div>
@endsection
