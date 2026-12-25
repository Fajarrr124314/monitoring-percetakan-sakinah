<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 Akses Dibatasi — {{ config('app.name', 'Percetakan Sakinah') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-sakinah-mark.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FAF7F2] text-[#241414] antialiased flex items-center justify-center p-4">
    <div class="w-full max-w-md rounded-2xl border border-[#E6DFD5] bg-white p-6 shadow-xl space-y-5 text-center">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-rose-50 text-rose-600 ring-1 ring-rose-200">
            <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
            </svg>
        </div>

        <div class="space-y-1.5">
            <div class="text-xs font-extrabold uppercase tracking-widest text-rose-600">Error 403</div>
            <h1 class="text-lg font-extrabold text-[#241414]">Akses Fitur Dibatasi</h1>
            <p class="text-xs leading-relaxed text-[#6E5C59]">
                {{ ($exception ?? null)?->getMessage() ?: 'Akun Anda tidak memiliki akses ke fitur ini.' }}
            </p>
            @auth
                <p class="text-[11px] text-[#94827C]">
                    Masuk sebagai <span class="font-bold text-[#3B2322]">{{ auth()->user()->name }}</span> ({{ '@' . auth()->user()->username }})
                </p>
            @endauth
        </div>

        @auth
            @php
                $homeRoute = auth()->user()->preferredHomeRouteName();
            @endphp
            <div class="flex flex-col gap-2 pt-1">
                @if ($homeRoute)
                    <a href="{{ route($homeRoute) }}"
                       class="inline-flex w-full items-center justify-center rounded-xl bg-gradient-to-r from-[#0E82C4] to-[#0E94D4] px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:opacity-95">
                        Buka Menu yang Tersedia &rarr;
                    </a>
                @else
                    <div class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] text-amber-800">
                        Belum ada menu yang diaktifkan untuk akun ini. Hubungi Owner/Admin melalui menu <strong>Akun Pengguna</strong>.
                    </div>
                @endif

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="w-full cursor-pointer rounded-xl border border-[#DDD5CA] bg-[#FAF7F2] px-4 py-2.5 text-xs font-bold text-[#3B2322] transition hover:bg-[#EFE9E0]">
                        Keluar / Ganti Akun
                    </button>
                </form>
            </div>
        @else
            <a href="{{ route('login') }}"
               class="inline-flex w-full items-center justify-center rounded-xl bg-[#3B2322] px-4 py-2.5 text-xs font-bold text-white transition hover:opacity-90">
                Ke Halaman Login
            </a>
        @endauth
    </div>
</body>
</html>
