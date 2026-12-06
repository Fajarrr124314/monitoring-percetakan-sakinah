@extends('layouts.app')

@section('title', 'Log Aktivitas')
@section('heading', 'Log Aktivitas Sistem')
@section('subheading', 'Pantau siapa yang membuat order, mengubah status, mencatat pembayaran, stok, maupun login (khusus Owner/Admin)')

@section('content')
<div class="space-y-5">
    <form method="GET" action="{{ route('activity-logs.index') }}" class="sakinah-card p-4 grid grid-cols-1 gap-3 sm:grid-cols-6 sm:items-end">
        <div class="sm:col-span-2">
            <label class="sakinah-label">Cari Aktivitas / No. Order / Pelaku</label>
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Contoh: SO2612, Kasir, Batal..." class="sakinah-input">
        </div>
        <div>
            <label class="sakinah-label">Modul</label>
            <select name="module" class="sakinah-input">
                <option value="">Semua Modul</option>
                @foreach ($modules as $key => $label)
                    <option value="{{ $key }}" @selected($filters['module'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="sakinah-label">Pelaku / User</label>
            <select name="actor" class="sakinah-input">
                <option value="">Semua User</option>
                @foreach ($actors as $act)
                    <option value="{{ $act }}" @selected($filters['actor'] === $act)>{{ $act }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="sakinah-label">Tanggal</label>
            <input type="date" name="date" value="{{ $filters['date'] }}" class="sakinah-input">
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn-espresso flex-1">Filter</button>
            <a href="{{ route('activity-logs.index') }}" class="btn-paper">Reset</a>
        </div>
    </form>

    <div class="sakinah-card overflow-hidden">
        <div class="flex items-center justify-between border-b border-[#E6DFD5] bg-[#FAF7F2] px-5 py-3 dark:border-[#352725] dark:bg-[#231918]">
            <h3 class="text-sm font-bold text-[#241414] dark:text-[#F5EFE8]">Riwayat Aktivitas Terbaru</h3>
            <span class="font-mono text-xs text-[#6E5C59] dark:text-[#B9AAA2]">Total {{ $logs->total() }} catatan</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-[#E6DFD5] bg-[#F7F3EC] text-[11px] font-bold uppercase tracking-wider text-[#6E5C59] dark:border-[#352725] dark:bg-[#1E1514] dark:text-[#B9AAA2]">
                    <tr>
                        <th class="px-4 py-3 whitespace-nowrap">Waktu (WIB)</th>
                        <th class="px-4 py-3 whitespace-nowrap">Pelaku</th>
                        <th class="px-4 py-3 whitespace-nowrap">Modul</th>
                        <th class="px-4 py-3 whitespace-nowrap">Referensi</th>
                        <th class="px-4 py-3">Keterangan Aktivitas</th>
                        <th class="px-4 py-3 whitespace-nowrap">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EFEAE2] dark:divide-[#2D211F]">
                    @forelse ($logs as $log)
                        @php
                            $moduleLabel = $modules[$log->module] ?? ucfirst($log->module);
                            $badgeCls = match ($log->module) {
                                'order' => 'bg-sky-100 text-[#0E82C4] border-sky-200 dark:bg-sky-950/50 dark:text-[#67E8F9] dark:border-sky-900',
                                'payment' => 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-900',
                                'status' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-900',
                                'stock' => 'bg-violet-100 text-violet-800 border-violet-200 dark:bg-violet-950/50 dark:text-violet-300 dark:border-violet-900',
                                'auth' => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-[#2A1F1E] dark:text-[#D5C7C0] dark:border-[#3A2C29]',
                                default => 'bg-fuchsia-100 text-[#B80C6E] border-fuchsia-200 dark:bg-fuchsia-950/50 dark:text-[#F472B6] dark:border-fuchsia-900',
                            };
                            $roleLabel = $log->actor_role ? ($roles[$log->actor_role] ?? ucfirst($log->actor_role)) : null;
                        @endphp
                        <tr class="hover:bg-[#FAF7F2]/70 dark:hover:bg-[#231918]/70">
                            <td class="px-4 py-2.5 font-mono text-[11px] text-[#6E5C59] whitespace-nowrap dark:text-[#B9AAA2]">
                                {{ $log->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <div class="font-bold text-[#241414] dark:text-[#F5EFE8]">{{ $log->actor_name }}</div>
                                @if ($roleLabel)
                                    <div class="text-[10px] text-[#6E5C59] dark:text-[#B9AAA2]">{{ $roleLabel }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $badgeCls }}">
                                    {{ $moduleLabel }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 font-mono text-[11px] font-semibold whitespace-nowrap">
                                @if ($log->subject_type === 'Order' && $log->subject_id)
                                    <a href="{{ route('orders.show', $log->subject_id) }}" class="text-[#0E94D4] hover:underline">{{ $log->subject_label ?: '#'.$log->subject_id }}</a>
                                @else
                                    <span class="text-[#3B2322] dark:text-[#E5DDD5]">{{ $log->subject_label ?: '-' }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-[#241414] dark:text-[#F5EFE8]">
                                {{ $log->description }}
                            </td>
                            <td class="px-4 py-2.5 font-mono text-[10px] text-[#8E7C78] whitespace-nowrap">
                                {{ $log->ip_address ?: '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-xs text-[#6E5C59] dark:text-[#B9AAA2]">
                                Belum ada catatan aktivitas yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="border-t border-[#E6DFD5] px-5 py-3 dark:border-[#352725]">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
