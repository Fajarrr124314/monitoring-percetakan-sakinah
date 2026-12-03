@php
    use App\Models\User;
@endphp
@extends('layouts.app')

@section('title', 'Akun Pengguna')
@section('heading', 'Manajemen Akun & Role Pengguna')
@section('subheading', 'Atur akun Owner/Admin dan akun Kasir/Operator')

@section('content')
<div class="space-y-5">
    <form method="POST" action="{{ route('users.store') }}" class="sakinah-card p-5 grid grid-cols-1 gap-3 sm:grid-cols-12 sm:items-end">
        @csrf
        <div class="sm:col-span-3">
            <label class="sakinah-label">Nama Lengkap *</label>
            <input type="text" name="name" required placeholder="Contoh: Kasir Pagi" class="sakinah-input">
        </div>
        <div class="sm:col-span-3">
            <label class="sakinah-label">Username Login *</label>
            <input type="text" name="username" required placeholder="kasir2" class="sakinah-input font-mono">
        </div>
        <div class="sm:col-span-2">
            <label class="sakinah-label">Role</label>
            <select name="role" class="sakinah-input">
                <option value="kasir">Kasir / Operator</option>
                <option value="admin">Owner / Admin</option>
            </select>
        </div>
        <div class="sm:col-span-2">
            <label class="sakinah-label">Password *</label>
            <input type="password" name="password" required minlength="6" placeholder="Min 6 karakter" class="sakinah-input">
        </div>
        <div class="sm:col-span-2">
            <button type="submit" class="btn-espresso w-full">+ Tambah Akun</button>
        </div>
    </form>

    <div class="sakinah-card overflow-hidden">
        <div class="border-b border-[#EFE9E0] px-5 py-3 flex items-center justify-between">
            <div class="text-sm font-bold text-[#241414]">Daftar Akun ({{ $users->count() }})</div>
            <div class="text-[11px] text-[#6E5C59]">Kasir hanya dapat akses operasional, stok &amp; kas; Admin dapat akses HPP, Laba &amp; Pengaturan.</div>
        </div>
        <div class="divide-y divide-[#EFE9E0]">
            @foreach ($users as $u)
                <div class="p-4 flex flex-wrap items-center justify-between gap-3">
                    <form method="POST" action="{{ route('users.update', $u) }}" class="flex-1 grid grid-cols-1 gap-2.5 sm:grid-cols-12 sm:items-end">
                        @csrf
                        @method('PUT')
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
            @endforeach
        </div>
    </div>
</div>
@endsection
