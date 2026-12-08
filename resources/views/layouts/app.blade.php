<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', 'Percetakan Sakinah') — Sistem Cetak Nota, Monitoring & HPP</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-sakinah-mark.png') }}">
    <script>
        try {
            if (localStorage.getItem('sakinah_sidebar_collapsed') === '1') {
                document.documentElement.classList.add('sidebar-collapsed');
            }
            if (localStorage.getItem('sakinah_theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        } catch (_) {}
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white antialiased">
    @include('partials.top-loader')

    @php
        $is = fn (string $pattern) => request()->routeIs($pattern);
        $navClass = fn (bool $active) => $active
            ? 'is-active bg-white/20 text-white font-semibold border-l-3 border-white shadow-xs backdrop-blur-xs'
            : 'text-white/80 hover:bg-white/12 hover:text-white border-l-3 border-transparent';
        $iconClass = fn (bool $active) => $active
            ? 'h-4 w-4 shrink-0 text-white'
            : 'h-4 w-4 shrink-0 text-white/85 group-hover:text-white transition';
        $isOrdersListActive = $is('orders.index') || $is('orders.show') || $is('orders.edit');
        $isMoreSectionActive = $is('hpp.*') || $is('customers.*') || $is('products.*') || $is('stocks.*') || $is('receivables.*') || $is('cashbook.*') || $is('reports.*') || $is('settings.*') || $is('users.*');
        $isAdmin = auth()->user()?->isAdmin() ?? false;
        $canMenu = fn (string $key) => auth()->user()?->hasMenuAccess($key) ?? false;
    @endphp

    <div class="min-h-screen lg:flex">
        {{-- SIDEBAR / HAMBURGER DRAWER GRADASI BIRU - MERAH MUDA SAKINAH --}}
        <aside id="appSidebar" class="no-print fixed inset-y-0 left-0 z-40 flex w-72 max-w-[85vw] -translate-x-full flex-col justify-between bg-[linear-gradient(168deg,#0E82C4_0%,#523285_50%,#B80C6E_100%)] text-white shadow-2xl transition-[transform,width] duration-200 lg:sticky lg:top-0 lg:h-screen lg:w-64 lg:max-w-none lg:translate-x-0 lg:self-start lg:shrink-0 lg:shadow-lg">
            <div class="flex min-h-0 flex-1 flex-col">
                {{-- Brand Card --}}
                <div class="sidebar-brand-wrap flex items-center justify-between gap-2 border-b border-white/15 px-3.5 py-3">
                    <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2.5 group" title="Percetakan Sakinah">
                        <div class="sidebar-logo-box keep-light-logo flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white p-1 shadow-sm ring-1 ring-white/30 transition-all duration-200">
                            <img src="{{ asset('images/logo-sakinah-mark.png') }}" alt="Logo Percetakan Sakinah" class="h-full w-full object-contain">
                        </div>
                        <div class="sidebar-brand-text min-w-0">
                            <div class="truncate text-[13px] font-extrabold tracking-tight text-white">Percetakan Sakinah</div>
                            <div class="mt-0.5 flex items-center gap-1.5 text-[9.5px] font-semibold uppercase tracking-wider text-white/80">
                                <span class="inline-block h-1.5 w-1.5 rounded-full bg-[#7DD3FC]"></span>
                                <span class="inline-block h-1.5 w-1.5 rounded-full bg-[#F9A8D4]"></span>
                                <span class="inline-block h-1.5 w-1.5 rounded-full bg-[#FDE047]"></span>
                                <span class="ml-0.5">Atelier System</span>
                            </div>
                        </div>
                    </a>
                    <button type="button"
                            id="desktopSidebarToggle"
                            onclick="toggleDesktopSidebar()"
                            title="Sembunyikan / Tampilkan Sidebar"
                            aria-label="Toggle Sidebar"
                            class="hidden shrink-0 items-center justify-center p-1 text-white/80 transition hover:text-white lg:inline-flex cursor-pointer">
                        <svg class="h-4.5 w-4.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24">
                            <line x1="4" y1="6.5" x2="20" y2="6.5"/>
                            <line x1="4" y1="12" x2="13" y2="12"/>
                            <line x1="4" y1="17.5" x2="17" y2="17.5"/>
                        </svg>
                    </button>
                    <button type="button"
                            onclick="toggleMobileSidebar(false)"
                            class="rounded-lg border border-white/20 bg-white/10 p-1.5 text-white transition hover:bg-white/20 lg:hidden cursor-pointer"
                            aria-label="Tutup Menu">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </div>

                {{-- Navigation Groups --}}
                <nav class="sidebar-nav sidebar-scroll flex-1 space-y-2.5 overflow-y-auto px-2.5 py-2.5 text-[11.5px] font-medium">
                    @if ($canMenu('dashboard') || $canMenu('orders_create') || $canMenu('orders_index') || $canMenu('monitor') || $canMenu('receivables'))
                        <div>
                            <div class="sidebar-group-label mb-1 px-2.5 text-[9.5px] font-bold uppercase tracking-widest text-white/60">Operasional</div>
                            <div class="space-y-0.5">
                                @if ($canMenu('dashboard'))
                                    <a href="{{ route('dashboard') }}" data-tooltip="Dashboard" title="Dashboard" class="sidebar-link group flex items-center gap-2.5 rounded-r-lg px-2.5 py-1.5 transition {{ $navClass($is('dashboard')) }}">
                                        <svg class="{{ $iconClass($is('dashboard')) }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                                        <span class="sidebar-link-label truncate">Dashboard</span>
                                    </a>
                                @endif
                                @if ($canMenu('orders_create'))
                                    <a href="{{ route('orders.create') }}" data-tooltip="Order & Nota Baru" title="Order & Nota Baru" class="sidebar-link group flex items-center gap-2.5 rounded-r-lg px-2.5 py-1.5 transition {{ $navClass($is('orders.create')) }}">
                                        <svg class="{{ $iconClass($is('orders.create')) }}" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                                        <span class="sidebar-link-label truncate">Order &amp; Nota Baru</span>
                                    </a>
                                @endif
                                @if ($canMenu('orders_index'))
                                    <a href="{{ route('orders.index') }}" data-tooltip="Daftar Pesanan" title="Daftar Pesanan" class="sidebar-link group flex items-center gap-2.5 rounded-r-lg px-2.5 py-1.5 transition {{ $navClass($isOrdersListActive) }}">
                                        <svg class="{{ $iconClass($isOrdersListActive) }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="16" y2="17"/></svg>
                                        <span class="sidebar-link-label truncate">Daftar Pesanan</span>
                                    </a>
                                @endif
                                @if ($canMenu('monitor'))
                                    <a href="{{ route('monitor.index') }}" data-tooltip="Monitor Status" title="Monitor Status" class="sidebar-link group flex items-center gap-2.5 rounded-r-lg px-2.5 py-1.5 transition {{ $navClass($is('monitor.*')) }}">
                                        <svg class="{{ $iconClass($is('monitor.*')) }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                                        <span class="sidebar-link-label truncate">Monitor Status</span>
                                    </a>
                                @endif
                                @if ($canMenu('receivables'))
                                    <a href="{{ route('receivables.index') }}" data-tooltip="Rekap Piutang" title="Rekap Piutang" class="sidebar-link group flex items-center gap-2.5 rounded-r-lg px-2.5 py-1.5 transition {{ $navClass($is('receivables.*')) }}">
                                        <svg class="{{ $iconClass($is('receivables.*')) }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                                        <span class="sidebar-link-label truncate">Rekap Piutang</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif

                    @if ($canMenu('stocks') || $canMenu('products') || $canMenu('customers') || $canMenu('hpp'))
                        <div>
                            <div class="sidebar-group-divider mx-2 mb-2 hidden border-t border-white/15"></div>
                            <div class="sidebar-group-label mb-1 px-2.5 text-[9.5px] font-bold uppercase tracking-widest text-white/60">Stok &amp; Produksi</div>
                            <div class="space-y-0.5">
                                @if ($canMenu('stocks'))
                                    <a href="{{ route('stocks.index') }}" data-tooltip="Stok Barang" title="Stok Barang" class="sidebar-link group flex items-center gap-2.5 rounded-r-lg px-2.5 py-1.5 transition {{ $navClass($is('stocks.*')) }}">
                                        <svg class="{{ $iconClass($is('stocks.*')) }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                                        <span class="sidebar-link-label truncate">Stok Barang</span>
                                    </a>
                                @endif
                                @if ($canMenu('products'))
                                    <a href="{{ route('products.index') }}" data-tooltip="Bahan & Layanan" title="Bahan & Layanan" class="sidebar-link group flex items-center gap-2.5 rounded-r-lg px-2.5 py-1.5 transition {{ $navClass($is('products.*')) }}">
                                        <svg class="{{ $iconClass($is('products.*')) }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                                        <span class="sidebar-link-label truncate">Bahan &amp; Layanan</span>
                                    </a>
                                @endif
                                @if ($canMenu('customers'))
                                    <a href="{{ route('customers.index') }}" data-tooltip="Data Pelanggan" title="Data Pelanggan" class="sidebar-link group flex items-center gap-2.5 rounded-r-lg px-2.5 py-1.5 transition {{ $navClass($is('customers.*')) }}">
                                        <svg class="{{ $iconClass($is('customers.*')) }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                        <span class="sidebar-link-label truncate">Data Pelanggan</span>
                                    </a>
                                @endif
                                @if ($canMenu('hpp'))
                                    <a href="{{ route('hpp.index') }}" data-tooltip="Kalkulator HPP" title="Kalkulator HPP" class="sidebar-link group flex items-center gap-2.5 rounded-r-lg px-2.5 py-1.5 transition {{ $navClass($is('hpp.*')) }}">
                                        <svg class="{{ $iconClass($is('hpp.*')) }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="8" y1="10" x2="10" y2="10"/><line x1="14" y1="10" x2="16" y2="10"/><line x1="8" y1="14" x2="10" y2="14"/><line x1="14" y1="14" x2="16" y2="14"/><line x1="8" y1="18" x2="16" y2="18"/></svg>
                                        <span class="sidebar-link-label truncate">Kalkulator HPP</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif

                    @if ($canMenu('cashbook') || $canMenu('reports') || $isAdmin)
                        <div>
                            <div class="sidebar-group-divider mx-2 mb-2 hidden border-t border-white/15"></div>
                            <div class="sidebar-group-label mb-1 px-2.5 text-[9.5px] font-bold uppercase tracking-widest text-white/60">Keuangan &amp; Toko</div>
                            <div class="space-y-0.5">
                                @if ($canMenu('cashbook'))
                                    <a href="{{ route('cashbook.index') }}" data-tooltip="Kas Harian" title="Kas Harian" class="sidebar-link group flex items-center gap-2.5 rounded-r-lg px-2.5 py-1.5 transition {{ $navClass($is('cashbook.*')) }}">
                                        <svg class="{{ $iconClass($is('cashbook.*')) }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 1v22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                                        <span class="sidebar-link-label truncate">Kas Harian</span>
                                    </a>
                                @endif
                                @if ($canMenu('reports'))
                                    <a href="{{ route('reports.index') }}" data-tooltip="Laporan & Laba" title="Laporan & Laba" class="sidebar-link group flex items-center gap-2.5 rounded-r-lg px-2.5 py-1.5 transition {{ $navClass($is('reports.*')) }}">
                                        <svg class="{{ $iconClass($is('reports.*')) }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                                        <span class="sidebar-link-label truncate">Laporan &amp; Laba</span>
                                    </a>
                                @endif
                                @if ($isAdmin)
                                    <a href="{{ route('finance.index') }}" data-tooltip="Kelola Keuangan" title="Kelola Keuangan" class="sidebar-link group flex items-center gap-2.5 rounded-r-lg px-2.5 py-1.5 transition {{ $navClass($is('finance.*')) }}">
                                        <svg class="{{ $iconClass($is('finance.*')) }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                                        <span class="sidebar-link-label truncate">Kelola Keuangan</span>
                                    </a>
                                    <a href="{{ route('employees.index') }}" data-tooltip="Gaji & Kasbon" title="Gaji & Kasbon" class="sidebar-link group flex items-center gap-2.5 rounded-r-lg px-2.5 py-1.5 transition {{ $navClass($is('employees.*')) }}">
                                        <svg class="{{ $iconClass($is('employees.*')) }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                        <span class="sidebar-link-label truncate">Gaji &amp; Kasbon</span>
                                    </a>
                                    <a href="{{ route('users.index') }}" data-tooltip="Akun Pengguna" title="Akun Pengguna" class="sidebar-link group flex items-center gap-2.5 rounded-r-lg px-2.5 py-1.5 transition {{ $navClass($is('users.*')) }}">
                                        <svg class="{{ $iconClass($is('users.*')) }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                        <span class="sidebar-link-label truncate">Akun Pengguna</span>
                                    </a>
                                    <a href="{{ route('settings.index') }}" data-tooltip="Pengaturan Nota" title="Pengaturan Nota" class="sidebar-link group flex items-center gap-2.5 rounded-r-lg px-2.5 py-1.5 transition {{ $navClass($is('settings.*')) }}">
                                        <svg class="{{ $iconClass($is('settings.*')) }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.77 1 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                                        <span class="sidebar-link-label truncate">Pengaturan Nota</span>
                                    </a>
                                    <a href="{{ route('activity-logs.index') }}" data-tooltip="Log Aktivitas" title="Log Aktivitas" class="sidebar-link group flex items-center gap-2.5 rounded-r-lg px-2.5 py-1.5 transition {{ $navClass($is('activity-logs.*')) }}">
                                        <svg class="{{ $iconClass($is('activity-logs.*')) }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 8v4l3 3"/><circle cx="12" cy="12" r="9"/></svg>
                                        <span class="sidebar-link-label truncate">Log Aktivitas</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif
                </nav>
            </div>

            <div class="sidebar-footer-wrap border-t border-white/15 bg-black/15 px-3 py-2.5 text-[11px] text-white/80">
                <div class="sidebar-footer-text space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex min-w-0 items-center gap-2">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white/20 text-[11px] font-extrabold uppercase text-white ring-1 ring-white/25">
                                {{ strtoupper(substr(auth()->user()->username ?? auth()->user()->name ?? 'A', 0, 1)) }}
                            </span>
                            <div class="min-w-0">
                                <div class="truncate text-xs font-bold text-white">{{ auth()->user()->name ?? 'Admin' }}</div>
                                <div class="truncate text-[10px] text-white/70">&#64;{{ auth()->user()->username ?? 'admin' }}</div>
                            </div>
                        </div>
                        <form method="POST"
                              action="{{ route('logout') }}"
                              data-confirm="Anda akan keluar dari sesi Percetakan Sakinah."
                              data-confirm-title="Keluar dari Aplikasi?"
                              data-confirm-button="Ya, Keluar"
                              data-confirm-tone="warning">
                            @csrf
                            <button type="submit"
                                    title="Keluar (Logout)"
                                    class="inline-flex items-center gap-1 rounded-lg border border-white/25 bg-white/10 px-2.5 py-1.5 text-[11px] font-semibold text-white transition hover:bg-white hover:text-[#B80C6E] cursor-pointer">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
                                </svg>
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                    <a id="sidebarDownloadDesktopBtn"
                       href="{{ asset('downloads/Percetakan-Sakinah-Setup.exe') }}"
                       download="Percetakan-Sakinah-Setup.exe"
                       title="Unduh Installer Aplikasi Desktop Kasir (otomatis buat shortcut Desktop & Start Menu)"
                       class="flex items-center justify-center gap-1.5 rounded-lg border border-white/25 bg-white/15 px-2.5 py-1.5 text-[11px] font-bold text-white transition hover:bg-white hover:text-[#241414]">
                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                        </svg>
                        <span>Unduh Installer Desktop (.EXE)</span>
                    </a>
                    <div class="border-t border-white/15 pt-1.5 text-[10px] text-white/65">
                        Continuous Form 9.5 &times; 11" &middot; Atelier System
                    </div>
                </div>
                <form method="POST"
                      action="{{ route('logout') }}"
                      data-confirm="Anda akan keluar dari sesi Percetakan Sakinah."
                      data-confirm-title="Keluar dari Aplikasi?"
                      data-confirm-button="Ya, Keluar"
                      data-confirm-tone="warning"
                      class="sidebar-footer-compact hidden justify-center">
                    @csrf
                    <button type="submit"
                            title="Keluar ({{ auth()->user()->username ?? 'admin' }})"
                            class="flex h-9 w-9 items-center justify-center rounded-xl text-white/85 transition hover:bg-white hover:text-[#B80C6E] cursor-pointer">
                        <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
                        </svg>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Backdrop Mobile Drawer --}}
        <div id="sidebarBackdrop" class="no-print fixed inset-0 z-30 hidden bg-[#241414]/60 backdrop-blur-xs lg:hidden" onclick="toggleMobileSidebar(false)"></div>

        {{-- MAIN WORKSPACE --}}
        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Top Bar --}}
            <header class="no-print sticky top-0 z-20 flex items-center justify-between gap-3 border-b border-slate-200 bg-white/95 px-3.5 py-2.5 backdrop-blur-md sm:px-4 sm:py-3 lg:px-7">
                <div class="flex min-w-0 flex-1 items-center gap-2.5 sm:gap-3">
                    <button type="button"
                            onclick="toggleMobileSidebar(true)"
                            class="inline-flex shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-slate-50 p-2 text-slate-700 transition hover:bg-slate-100 lg:hidden cursor-pointer"
                            aria-label="Menu Lainnya">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                    </button>
                    <div class="min-w-0">
                        <h1 class="truncate text-sm font-bold text-slate-900 sm:text-base">@yield('heading', 'Dashboard')</h1>
                        @hasSection('subheading')
                            <p class="truncate text-[11px] text-slate-500">@yield('subheading')</p>
                        @endif
                    </div>
                </div>

                {{-- Aksi Header Kanan (Keranjang POS & Toggle Dark/Light Mode) --}}
                <div class="flex shrink-0 items-center gap-2.5">
                    @stack('header_actions')
                    <button type="button"
                            data-theme-toggle
                            onclick="toggleSakinahTheme()"
                            aria-label="Toggle Dark Mode"
                            class="btn-paper shrink-0 rounded-xl px-2.5 py-2 text-xs">
                        <svg data-theme-icon="moon" class="h-4 w-4 text-[#523285]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                        </svg>
                        <svg data-theme-icon="sun" class="hidden h-4 w-4 text-[#E8D400]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="5"/>
                            <line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/>
                            <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/>
                            <line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/>
                            <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>
                        </svg>
                        <span data-theme-label class="hidden sm:inline">Gelap</span>
                    </button>
                </div>
            </header>

            {{-- Page Content --}}
            <main class="print-main mx-auto w-full max-w-[1400px] flex-1 p-3.5 pb-5 sm:p-6 lg:p-7">
                @if (session('success'))
                    <div class="no-print mb-4 flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-medium text-emerald-900 shadow-2xs">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                            </span>
                            <span class="text-xs sm:text-sm">{{ session('success') }}</span>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" class="shrink-0 rounded-lg px-1.5 py-0.5 text-lg leading-none text-emerald-700 hover:bg-emerald-100 hover:text-emerald-950 cursor-pointer">&times;</button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="no-print mb-4 flex items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm font-medium text-rose-900 shadow-2xs">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#B80C6E] text-white">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                            </span>
                            <span class="text-xs sm:text-sm">{{ session('error') }}</span>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" class="shrink-0 rounded-lg px-1.5 py-0.5 text-lg leading-none text-rose-700 hover:bg-rose-100 hover:text-rose-950 cursor-pointer">&times;</button>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="no-print mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900 shadow-2xs">
                        <div class="font-bold">Periksa isian berikut:</div>
                        <ul class="mt-1 list-disc pl-5 text-xs">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="no-print border-t border-slate-200 px-4 py-2.5 pb-22 text-center text-[11px] leading-snug text-slate-500 sm:px-6 lg:px-7 lg:pb-3">
                <div>&copy; {{ date('Y') }} Percetakan Sakinah. All Rights Reserved.</div>
                <div class="mt-0.5 text-[10px] text-slate-400">
                    by <a href="https://spacelive.site" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#0E82C4] transition hover:text-[#B80C6E] hover:underline">spacelive.site</a>
                </div>
            </footer>
        </div>
    </div>

    {{-- MOBILE BOTTOM NAVIGATION BAR (Fitur Utama + Menu Hamburger Lainnya) --}}
    <nav id="mobileBottomNav"
         aria-label="Navigasi Mobile"
         class="no-print fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 backdrop-blur-md shadow-[0_-6px_24px_rgba(15,23,42,0.08)] pb-[max(0.4rem,env(safe-area-inset-bottom))] lg:hidden">
        <div class="mx-auto grid max-w-lg grid-cols-5 items-end px-1.5 pt-1.5">
            {{-- 1. Dashboard --}}
            <a href="{{ route('dashboard') }}"
               class="flex flex-col items-center justify-center gap-0.5 rounded-xl py-1.5 text-[10px] font-bold transition {{ $is('dashboard') ? 'text-[#0E94D4]' : 'text-[#6E5C59] hover:text-[#241414]' }}">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="{{ $is('dashboard') ? '2.3' : '1.9' }}" viewBox="0 0 24 24">
                    <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>
                </svg>
                <span>Beranda</span>
            </a>

            {{-- 2. Daftar Pesanan --}}
            <a href="{{ route('orders.index') }}"
               class="flex flex-col items-center justify-center gap-0.5 rounded-xl py-1.5 text-[10px] font-bold transition {{ $isOrdersListActive ? 'text-[#0E94D4]' : 'text-[#6E5C59] hover:text-[#241414]' }}">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="{{ $isOrdersListActive ? '2.3' : '1.9' }}" viewBox="0 0 24 24">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="16" y2="17"/>
                </svg>
                <span>Pesanan</span>
            </a>

            {{-- 3. Order & Nota Baru (Center CTA) --}}
            <a href="{{ route('orders.create') }}"
               class="flex flex-col items-center justify-center gap-0.5 pb-1 text-[10px] font-extrabold transition {{ $is('orders.create') ? 'text-[#0E94D4]' : 'text-[#3B2322]' }}">
                <span class="-mt-4 flex h-11 w-11 items-center justify-center rounded-2xl shadow-lg ring-4 ring-white transition {{ $is('orders.create') ? 'bg-[#0E94D4] text-white' : 'bg-[#3B2322] text-white' }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                </span>
                <span>Order Baru</span>
            </a>

            {{-- 4. Monitor Status --}}
            <a href="{{ route('monitor.index') }}"
               class="flex flex-col items-center justify-center gap-0.5 rounded-xl py-1.5 text-[10px] font-bold transition {{ $is('monitor.*') ? 'text-[#B80C6E]' : 'text-[#6E5C59] hover:text-[#241414]' }}">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="{{ $is('monitor.*') ? '2.3' : '1.9' }}" viewBox="0 0 24 24">
                    <rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>
                </svg>
                <span>Monitor</span>
            </a>

            {{-- 5. Lainnya (Hamburger Menu untuk HPP, Pelanggan, Bahan, Laporan, Pengaturan) --}}
            <button type="button"
                    onclick="toggleMobileSidebar(true)"
                    class="flex flex-col items-center justify-center gap-0.5 rounded-xl py-1.5 text-[10px] font-bold transition cursor-pointer {{ $isMoreSectionActive ? 'text-[#0E94D4]' : 'text-[#6E5C59] hover:text-[#241414]' }}">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="{{ $isMoreSectionActive ? '2.3' : '1.9' }}" viewBox="0 0 24 24">
                    <line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/>
                </svg>
                <span>Lainnya</span>
            </button>
        </div>
    </nav>

    {{-- Floating Tooltip untuk Sidebar Mode Ikon (Desktop Collapsed) --}}
    <div id="sidebarTooltip"
         class="no-print pointer-events-none fixed z-50 hidden rounded-lg border border-white/15 bg-[#241414] px-2.5 py-1.5 text-xs font-semibold text-white shadow-xl whitespace-nowrap">
    </div>

    {{-- Custom Pop-up Dialog Modal --}}
    @include('partials.dialog-modal')

    <script>
        function toggleMobileSidebar(open) {
            const sb = document.getElementById('appSidebar');
            const bd = document.getElementById('sidebarBackdrop');
            if (!sb || !bd) return;
            sb.classList.toggle('-translate-x-full', !open);
            bd.classList.toggle('hidden', !open);
            document.body.classList.toggle('overflow-hidden', open);
            document.body.classList.toggle('lg:overflow-auto', open);
        }

        function toggleDesktopSidebar(forceState) {
            const root = document.documentElement;
            const collapsed = typeof forceState === 'boolean'
                ? forceState
                : !root.classList.contains('sidebar-collapsed');
            root.classList.toggle('sidebar-collapsed', collapsed);
            try {
                localStorage.setItem('sakinah_sidebar_collapsed', collapsed ? '1' : '0');
            } catch (_) {}
            const tooltip = document.getElementById('sidebarTooltip');
            if (tooltip) tooltip.classList.add('hidden');
        }

        (() => {
            const tooltip = document.getElementById('sidebarTooltip');
            if (tooltip) {
                document.querySelectorAll('#appSidebar .sidebar-link').forEach((link) => {
                    const show = () => {
                        if (!document.documentElement.classList.contains('sidebar-collapsed') || window.innerWidth < 1024) {
                            return;
                        }
                        const label = link.dataset.tooltip;
                        if (!label) return;
                        const rect = link.getBoundingClientRect();
                        tooltip.textContent = label;
                        tooltip.classList.remove('hidden');
                        tooltip.style.left = (rect.right + 10) + 'px';
                        tooltip.style.top = (rect.top + (rect.height - tooltip.offsetHeight) / 2) + 'px';
                    };
                    const hide = () => tooltip.classList.add('hidden');
                    link.addEventListener('mouseenter', show);
                    link.addEventListener('mouseleave', hide);
                    link.addEventListener('focus', show);
                    link.addEventListener('blur', hide);
                });
            }
        })();

        (() => {
            const overlay = document.getElementById('sakinahDialogOverlay');
            const titleEl = document.getElementById('sakinahDialogTitle');
            const msgEl = document.getElementById('sakinahDialogMessage');
            const detailWrap = document.getElementById('sakinahDialogDetailWrap');
            const detailLabel = document.getElementById('sakinahDialogDetailLabel');
            const detailEl = document.getElementById('sakinahDialogDetail');
            const iconWrap = document.getElementById('sakinahDialogIconWrap');
            const cancelBtn = document.getElementById('sakinahDialogCancelBtn');
            const confirmBtn = document.getElementById('sakinahDialogConfirmBtn');
            const closeBtn = document.getElementById('sakinahDialogCloseBtn');

            const TONES = {
                danger: {
                    iconBg: 'border-rose-200 bg-rose-50 text-[#B80C6E]',
                    btnClass: 'btn-magenta w-full sm:w-auto',
                    svg: '<svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>'
                },
                warning: {
                    iconBg: 'border-amber-200 bg-amber-50 text-amber-700',
                    btnClass: 'btn-espresso w-full sm:w-auto',
                    svg: '<svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>'
                },
                info: {
                    iconBg: 'border-sky-200 bg-sky-50 text-[#0E94D4]',
                    btnClass: 'btn-cyan w-full sm:w-auto',
                    svg: '<svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>'
                },
                success: {
                    iconBg: 'border-emerald-200 bg-emerald-50 text-emerald-700',
                    btnClass: 'inline-flex items-center justify-center gap-1.5 rounded-[9px] bg-emerald-600 px-4 py-2 text-[13px] font-semibold text-white transition hover:bg-emerald-700 cursor-pointer w-full sm:w-auto',
                    svg: '<svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>'
                }
            };

            let activeResolver = null;

            function closeDialog(result) {
                if (!overlay) return;
                overlay.classList.add('hidden');
                overlay.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
                if (activeResolver) {
                    const resolve = activeResolver;
                    activeResolver = null;
                    resolve(result);
                }
            }

            window.sakinahDialog = function (opts = {}) {
                if (!overlay) return Promise.resolve(false);
                const tone = TONES[opts.tone] || TONES.warning;
                const isAlert = Boolean(opts.isAlert);

                titleEl.textContent = opts.title || (isAlert ? 'Informasi' : 'Konfirmasi Tindakan');
                msgEl.textContent = opts.message || '';

                if (opts.detail) {
                    detailWrap.classList.remove('hidden');
                    detailLabel.textContent = opts.detailLabel || 'Target Data';
                    detailEl.textContent = opts.detail;
                } else {
                    detailWrap.classList.add('hidden');
                }

                iconWrap.className = 'flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border ' + tone.iconBg;
                iconWrap.innerHTML = tone.svg;

                confirmBtn.className = tone.btnClass;
                confirmBtn.textContent = opts.confirmText || (isAlert ? 'Mengerti' : 'Ya, Lanjutkan');

                if (isAlert) {
                    cancelBtn.classList.add('hidden');
                } else {
                    cancelBtn.classList.remove('hidden');
                    cancelBtn.textContent = opts.cancelText || 'Batal';
                }

                overlay.classList.remove('hidden');
                overlay.classList.add('flex');
                document.body.classList.add('overflow-hidden');

                setTimeout(() => {
                    (isAlert ? confirmBtn : cancelBtn).focus();
                }, 20);

                return new Promise(resolve => {
                    activeResolver = resolve;
                });
            };

            window.sakinahConfirm = function (opts) {
                return window.sakinahDialog({ ...opts, isAlert: false });
            };

            window.sakinahAlert = function (opts) {
                const normalized = typeof opts === 'string' ? { message: opts, tone: 'info' } : (opts || {});
                return window.sakinahDialog({ ...normalized, isAlert: true });
            };

            cancelBtn?.addEventListener('click', () => closeDialog(false));
            closeBtn?.addEventListener('click', () => closeDialog(false));
            confirmBtn?.addEventListener('click', () => closeDialog(true));
            overlay?.addEventListener('click', (e) => {
                if (e.target === overlay) closeDialog(false);
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    if (overlay && !overlay.classList.contains('hidden')) {
                        closeDialog(false);
                    } else {
                        toggleMobileSidebar(false);
                    }
                }
            });

            // Intercept form submissions that use data-confirm for styled Percetakan Sakinah pop-up
            document.addEventListener('submit', async (e) => {
                const form = e.target;
                if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) return;
                if (form.dataset.confirmed === '1') {
                    delete form.dataset.confirmed;
                    return;
                }
                e.preventDefault();
                const ok = await window.sakinahConfirm({
                    title: form.dataset.confirmTitle || 'Konfirmasi',
                    message: form.dataset.confirm,
                    detail: form.dataset.confirmDetail || '',
                    detailLabel: form.dataset.confirmLabel || 'Item Terpilih',
                    confirmText: form.dataset.confirmButton || 'Ya, Lanjutkan',
                    cancelText: form.dataset.confirmCancel || 'Batal',
                    tone: form.dataset.confirmTone || 'danger',
                });
                if (ok) {
                    form.dataset.confirmed = '1';
                    form.requestSubmit ? form.requestSubmit() : form.submit();
                }
            });

            // Auto-submit pencarian (input[name="q"] di form GET) dengan debounce & pemulihan fokus kursor
            const AUTO_SEARCH_KEY = 'sakinah_autosearch_focus';
            if (sessionStorage.getItem(AUTO_SEARCH_KEY) === window.location.pathname) {
                sessionStorage.removeItem(AUTO_SEARCH_KEY);
                const qInput = document.querySelector('form input[name="q"]');
                const qForm = qInput?.closest('form');
                if (qInput && qForm && (qForm.method || 'GET').toUpperCase() === 'GET') {
                    qInput.focus({ preventScroll: true });
                    const len = qInput.value.length;
                    try { qInput.setSelectionRange(len, len); } catch (_) {}
                }
            }

            let autoSearchTimer = null;
            document.addEventListener('input', (e) => {
                const inp = e.target;
                if (!(inp instanceof HTMLInputElement) || inp.name !== 'q' || e.isComposing || inp.dataset.noAutoSearch) return;
                const form = inp.closest('form');
                if (!form || (form.method || 'GET').toUpperCase() !== 'GET') return;

                clearTimeout(autoSearchTimer);
                autoSearchTimer = setTimeout(() => {
                    sessionStorage.setItem(AUTO_SEARCH_KEY, window.location.pathname);
                    form.requestSubmit ? form.requestSubmit() : form.submit();
                }, 420);
            });
        })();
    </script>
    @include('partials.theme-script')
    <script>
        if (window.SakinahDesktop && window.SakinahDesktop.isDesktop) {
            document.getElementById('sidebarDownloadDesktopBtn')?.classList.add('hidden');
        }

        // Auto-submit semua input pencarian GET (name="q") dengan debounce + kembalikan fokus setelah reload
        (() => {
            const FOCUS_KEY = 'sakinah_autosearch_path';
            const getSearchInput = () => document.querySelector('form[method="GET" i] input[name="q"], form:not([method]) input[name="q"]');

            if (sessionStorage.getItem(FOCUS_KEY) === window.location.pathname) {
                sessionStorage.removeItem(FOCUS_KEY);
                const inp = getSearchInput();
                if (inp) {
                    inp.focus({ preventScroll: true });
                    const len = inp.value.length;
                    try { inp.setSelectionRange(len, len); } catch (_) {}
                }
            }

            let timer = null;
            document.addEventListener('input', (e) => {
                const target = e.target;
                if (!(target instanceof HTMLInputElement) || target.name !== 'q' || e.isComposing) return;
                const form = target.form;
                if (!form) return;
                const method = (form.getAttribute('method') || 'GET').toUpperCase();
                if (method !== 'GET') return;

                clearTimeout(timer);
                timer = setTimeout(() => {
                    sessionStorage.setItem(FOCUS_KEY, window.location.pathname);
                    form.requestSubmit ? form.requestSubmit() : form.submit();
                }, 420);
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
