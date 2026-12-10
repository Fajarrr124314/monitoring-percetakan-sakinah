<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Masuk — Percetakan Sakinah</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-sakinah-mark.png') }}">
    <script>
        try {
            if (localStorage.getItem('sakinah_theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        } catch (_) {}
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @media (max-width: 1023px) {
            [class*="backdrop-blur"] {
                -webkit-backdrop-filter: none !important;
                backdrop-filter: none !important;
            }
        }
    </style>
</head>
<body class="relative min-h-screen bg-white antialiased flex flex-col justify-center px-4 py-8 overflow-x-hidden">
    @include('partials.top-loader')

    {{-- Background Foto Mesin Cetak Banner --}}
    <div aria-hidden="true"
         class="fixed inset-0 -z-20 bg-cover bg-center bg-no-repeat scale-[1.02]"
         style="background-image: url('{{ asset('images/login-bg.jpg') }}');">
    </div>
    <div aria-hidden="true"
         class="fixed inset-0 -z-10 bg-[linear-gradient(135deg,rgba(14,130,196,0.16)_0%,rgba(255,255,255,0.68)_50%,rgba(184,12,110,0.16)_100%)] dark:bg-[linear-gradient(135deg,rgba(20,16,16,0.76)_0%,rgba(36,20,20,0.82)_100%)] backdrop-blur-[3px]">
    </div>

    <button type="button"
            data-theme-toggle
            onclick="toggleSakinahTheme()"
            aria-label="Toggle Dark Mode"
            class="btn-paper fixed top-4 right-4 z-40 rounded-xl px-2.5 py-2 text-xs shadow-sm">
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

    <div class="mx-auto w-full max-w-md">
        <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white/95 backdrop-blur-md shadow-2xl shadow-slate-900/15 ring-1 ring-black/5 dark:ring-white/10">
            {{-- Header Gradasi Biru - Merah Muda Sakinah (Dark Mode: Coklat Espresso) --}}
            <div class="bg-[linear-gradient(135deg,#0E82C4_0%,#523285_50%,#B80C6E_100%)] dark:bg-[linear-gradient(180deg,#241414_0%,#1B0F0F_100%)] px-6 py-6 text-white">
                <div class="flex items-center gap-3.5">
                    <div class="keep-light-logo flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white p-1.5 shadow-sm ring-1 ring-white/30">
                        <img src="{{ asset('images/logo-sakinah-mark.png') }}" alt="Logo Percetakan Sakinah" class="h-full w-full object-contain">
                    </div>
                    <div class="min-w-0">
                        <h1 class="truncate text-lg font-extrabold tracking-tight text-white">Percetakan Sakinah</h1>
                        <div class="mt-0.5 flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-wider text-white/80">
                            <span class="inline-block h-1.5 w-1.5 rounded-full bg-[#7DD3FC]"></span>
                            <span class="inline-block h-1.5 w-1.5 rounded-full bg-[#F9A8D4]"></span>
                            <span class="inline-block h-1.5 w-1.5 rounded-full bg-[#FDE047]"></span>
                            <span class="ml-0.5">Atelier System</span>
                        </div>
                    </div>
                </div>
                <p class="mt-3 text-xs leading-relaxed text-white/85">
                    Silakan masuk untuk mengelola pesanan, cetak nota, monitoring produksi, dan kalkulator HPP.
                </p>
            </div>

            {{-- Login Form --}}
            <div class="p-6 space-y-4">
                @if (session('success'))
                    <div class="flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-900">
                        <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-900">
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-[#B80C6E]" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <div>{{ $errors->first() }}</div>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="usernameInput" class="sakinah-label">Username</label>
                        <div class="group relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 transition group-focus-within:text-[#0E94D4]">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                                </svg>
                            </span>
                            <input type="text"
                                   id="usernameInput"
                                   name="username"
                                   value="{{ old('username') }}"
                                   required
                                   autofocus
                                   autocomplete="username"
                                   placeholder="admin"
                                   class="sakinah-input pl-10 pr-3.5 py-2.5">
                        </div>
                    </div>

                    <div>
                        <label for="passwordInput" class="sakinah-label">Password</label>
                        <div class="group relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 transition group-focus-within:text-[#0E94D4]">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                </svg>
                            </span>
                            <input type="password"
                                   id="passwordInput"
                                   name="password"
                                   required
                                   autocomplete="current-password"
                                   placeholder="Masukkan password"
                                   class="sakinah-input pl-10 pr-10 py-2.5">
                            <button type="button"
                                    onclick="togglePasswordVisibility()"
                                    aria-label="Lihat Password"
                                    class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 transition hover:text-[#0E94D4] cursor-pointer">
                                <svg id="eyeIconOpen" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg id="eyeIconClosed" class="hidden h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs pt-0.5">
                        <label class="inline-flex items-center gap-2 font-medium text-slate-600 cursor-pointer">
                            <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-[#0E94D4] focus:ring-[#0E94D4]">
                            <span>Ingat sesi saya</span>
                        </label>
                    </div>

                    <button type="submit" class="btn-sakinah w-full py-2.5 text-sm">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/>
                        </svg>
                        <span>Masuk ke Aplikasi</span>
                    </button>
                </form>
            </div>
        </div>

        <footer class="mt-4 text-center text-[11px] leading-snug text-slate-700 dark:text-white/80">
            <div class="font-medium">&copy; {{ date('Y') }} Percetakan Sakinah. All Rights Reserved.</div>
            <div class="mt-0.5 text-[10px] text-slate-600 dark:text-white/65">
                by <a href="https://spacelive.site" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#0E82C4] transition hover:text-[#B80C6E] hover:underline">spacelive.site</a>
            </div>
        </footer>
    </div>

    <script>
        function togglePasswordVisibility() {
            const inp = document.getElementById('passwordInput');
            const openIcon = document.getElementById('eyeIconOpen');
            const closedIcon = document.getElementById('eyeIconClosed');
            if (!inp) return;
            const show = inp.type === 'password';
            inp.type = show ? 'text' : 'password';
            if (openIcon && closedIcon) {
                openIcon.classList.toggle('hidden', show);
                closedIcon.classList.toggle('hidden', !show);
            }
        }
    </script>
    @include('partials.theme-script')
</body>
</html>
