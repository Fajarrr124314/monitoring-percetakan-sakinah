@php
    use App\Models\User;
@endphp
@extends('layouts.app')

@section('title', 'Akun Pengguna')
@section('heading', 'Manajemen Akun & Role Pengguna')
@section('subheading', 'Atur akun Owner/Admin, Kasir/Operator, Design Grafis, serta hak akses fitur per pengguna')

@section('content')
<div class="space-y-5">
    <form method="POST" action="{{ route('users.store') }}" class="sakinah-card p-5 space-y-4">
        @csrf
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-12 sm:items-end">
            <div class="sm:col-span-3">
                <label class="sakinah-label">Nama Lengkap *</label>
                <input type="text" name="name" required placeholder="Contoh: Rina Desain" class="sakinah-input">
            </div>
            <div class="sm:col-span-3">
                <label class="sakinah-label">Username Login *</label>
                <input type="text" name="username" required placeholder="desain1" class="sakinah-input font-mono">
            </div>
            <div class="sm:col-span-2">
                <label class="sakinah-label">Role</label>
                <select name="role" class="sakinah-input">
                    @foreach (User::ROLES as $rKey => $rLbl)
                        <option value="{{ $rKey }}" @selected($rKey === 'kasir')>{{ $rLbl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="sakinah-label">Password *</label>
                <input type="password" name="password" required minlength="6" placeholder="Min 6 karakter" class="sakinah-input">
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="btn-espresso w-full">+ Tambah Akun</button>
            </div>
        </div>
        <div class="text-[11px] text-slate-500 dark:text-[#B8A8A0]">
            Default <strong>Design Grafis</strong> hanya membuka: Dashboard, Order &amp; Nota Baru, Daftar Pesanan, dan Stok Barang. Setelah akun dibuat, Owner/Admin dapat mencentang fitur custom di bawah sesuai kebutuhan.
        </div>
    </form>

    <div class="sakinah-card overflow-hidden">
        <div class="border-b border-[#EFE9E0] px-5 py-3 flex flex-wrap items-center justify-between gap-2 dark:border-[#322422]">
            <div class="text-sm font-bold text-[#241414] dark:text-[#F5EFE8]">Daftar Akun ({{ $users->count() }})</div>
            <div class="text-[11px] text-[#6E5C59] dark:text-[#B8A8A0]">Owner/Admin memiliki akses penuh; role lain dapat dikustomisasi akses menunya per akun.</div>
        </div>
        <div class="divide-y divide-[#EFE9E0] dark:divide-[#322422]">
            @foreach ($users as $u)
                @php $effMenus = $u->effectiveMenus(); @endphp
                <div class="p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <form method="POST" action="{{ route('users.update', $u) }}" class="flex-1 space-y-3">
                            @csrf
                            @method('PUT')
                            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-12 sm:items-end">
                                <div class="sm:col-span-3">
                                    <label class="sakinah-label">Nama</label>
                                    <input type="text" name="name" value="{{ $u->name }}" required class="sakinah-input">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="sakinah-label">Username</label>
                                    <input type="text" value="{{ $u->username }}" disabled class="sakinah-input font-mono opacity-70">
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="sakinah-label">Role</label>
                                    <select name="role" class="sakinah-input">
                                        @foreach (User::ROLES as $rKey => $rLbl)
                                            <option value="{{ $rKey }}" @selected(($u->role ?? 'admin') === $rKey)>{{ $rLbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="sakinah-label">Password Baru</label>
                                    <input type="password" name="password" minlength="6" placeholder="Kosong = tetap" class="sakinah-input">
                                </div>
                                <div class="sm:col-span-2">
                                    <button type="submit" class="btn-paper w-full">Simpan</button>
                                </div>
                            </div>

                            @if (($u->role ?? 'admin') !== 'admin')
                                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-[#322422] dark:bg-[#231918]">
                                    <input type="hidden" name="custom_menus_submitted" value="1">
                                    <div class="mb-2 flex items-center justify-between gap-2">
                                        <span class="text-[11px] font-bold uppercase tracking-wide text-slate-600 dark:text-[#D5C7C0]">
                                            Akses Fitur / Menu Custom ({{ count($effMenus) }} aktif)
                                        </span>
                                        <span class="text-[10px] text-slate-400">Centang fitur yang boleh diakses akun ini lalu klik Simpan</span>
                                    </div>
                                    <div class="grid grid-cols-2 gap-1.5 sm:grid-cols-3 lg:grid-cols-6">
                                        @foreach (User::ALL_MENUS as $mKey => $mLbl)
                                            <label class="flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] font-medium text-slate-700 cursor-pointer hover:border-[#0E82C4] dark:border-[#3A2C29] dark:bg-[#1C1413] dark:text-[#D5C7C0]">
                                                <input type="checkbox"
                                                       name="allowed_menus[]"
                                                       value="{{ $mKey }}"
                                                       @checked(in_array($mKey, $effMenus, true))
                                                       class="rounded border-slate-300 text-[#0E82C4]">
                                                <span class="truncate">{{ $mLbl }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <div class="mt-2.5 flex justify-end">
                                        <button type="submit" class="rounded-lg bg-[#0E94D4] px-3.5 py-1.5 text-xs font-bold text-white shadow-2xs hover:bg-[#0B7AB0] transition cursor-pointer">
                                            Simpan Perubahan Fitur
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </form>

                    @if ($u->id !== auth()->id())
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full border px-2.5 py-1 text-[10px] font-bold {{ $u->isActive() ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-700' }}">
                                {{ $u->isActive() ? 'Aktif' : 'Nonaktif' }}
                            </span>
                            <form method="POST" action="{{ route('users.toggle-active', $u) }}">
                                @csrf
                                <button type="submit" class="rounded-lg border px-3 py-2 text-xs font-semibold cursor-pointer {{ $u->isActive() ? 'border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100' : 'border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-100' }}">
                                    {{ $u->isActive() ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                            <form method="POST"
                                  action="{{ route('users.destroy', $u) }}"
                                  data-confirm="Akun pengguna ini akan dihapus dan tidak dapat login lagi."
                                  data-confirm-title="Hapus Akun?"
                                  data-confirm-label="Username"
                                  data-confirm-detail="{{ $u->username }} ({{ $u->name }})"
                                  data-confirm-button="Ya, Hapus Akun"
                                  data-confirm-tone="danger">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">Hapus</button>
                            </form>
                        </div>
                    @else
                        <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-1 text-[10px] font-bold text-emerald-800">Sedang Aktif</span>
                    @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
