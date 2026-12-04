@php
    use App\Services\NotaFormatter;
    $isAdmin = auth()->user()?->isAdmin() ?? false;
@endphp
@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Dashboard Percetakan Sakinah')
@section('subheading', 'Ringkasan kasir, stok bahan, piutang, monitoring produksi & performa usaha')

@section('content')
<div class="space-y-6">
    {{-- KPI Strip --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @if ($isAdmin)
            <div class="sakinah-card p-5 border-t-3 border-t-[#0E94D4]">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#6E5C59]">Omzet Bulan Ini</div>
                <div class="mt-1.5 font-mono text-2xl font-extrabold text-[#241414] tabular-nums">{{ NotaFormatter::rupiah($monthRevenue) }}</div>
                <div class="mt-2 flex items-center justify-between text-xs text-[#6E5C59]">
                    <span>Kas Masuk Hari Ini:</span>
                    <a href="{{ route('cashbook.index') }}" class="font-mono font-bold text-[#0E94D4] hover:underline tabular-nums">{{ NotaFormatter::rupiah($todayCashIn) }}</a>
                </div>
            </div>

            <div class="sakinah-card p-5 border-t-3 border-t-[#B80C6E]">
                <div class="flex items-center justify-between gap-2">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#6E5C59]">Estimasi Laba Bersih / Kotor</div>
                    <a href="{{ route('reports.index') }}" class="text-[10px] font-bold text-[#0E94D4] hover:underline">Arsip Bulanan &rarr;</a>
                </div>
                <div class="mt-1.5 font-mono text-2xl font-extrabold text-emerald-700 tabular-nums">{{ NotaFormatter::rupiah($monthProfit) }}</div>
                <div class="mt-2 flex items-center justify-between text-xs text-[#6E5C59]">
                    <span>Modal HPP: <strong class="font-mono text-[#3B2322] tabular-nums">{{ NotaFormatter::rupiah($monthHpp) }}</strong></span>
                    <span class="font-bold text-[#3B2322]">Margin {{ $monthRevenue > 0 ? round(($monthProfit / $monthRevenue) * 100, 1) : 0 }}%</span>
                </div>
            </div>
        @else
            <div class="sakinah-card p-5 border-t-3 border-t-[#0E94D4]">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#6E5C59]">Kas Masuk Hari Ini</div>
                <div class="mt-1.5 font-mono text-2xl font-extrabold text-emerald-700 tabular-nums">{{ NotaFormatter::rupiah($todayCashIn) }}</div>
                <div class="mt-2 flex items-center justify-between text-xs text-[#6E5C59]">
                    <span>Buku Kas Harian:</span>
                    <a href="{{ route('cashbook.index') }}" class="font-bold text-[#0E94D4] hover:underline">Buka &rarr;</a>
                </div>
            </div>

            <div class="sakinah-card p-5 border-t-3 border-t-[#B80C6E]">
                <div class="text-[11px] font-bold uppercase tracking-wider text-[#6E5C59]">Order Hari Ini</div>
                <div class="mt-1.5 font-mono text-2xl font-extrabold text-[#241414] tabular-nums">{{ number_format($todayOrderCount) }} Order</div>
                <div class="mt-2 flex items-center justify-between text-xs text-[#6E5C59]">
                    <span>Buat Order Baru:</span>
                    <a href="{{ route('orders.create') }}" class="font-bold text-[#B80C6E] hover:underline">Kasir POS &rarr;</a>
                </div>
            </div>
        @endif

        <a href="{{ route('receivables.index') }}" class="sakinah-card p-5 border-t-3 border-t-[#E8D400] block transition hover:shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-[#6E5C59]">Sisa Tagihan / Piutang</div>
            <div class="mt-1.5 font-mono text-2xl font-extrabold text-amber-700 tabular-nums">{{ NotaFormatter::rupiah($totalReceivable) }}</div>
            <div class="mt-2 flex items-center justify-between text-xs text-[#6E5C59]">
                <span>Antrian Aktif:</span>
                <span class="font-bold text-[#3B2322]">{{ $counts['order'] + $counts['desain'] + $counts['produksi'] + $counts['finishing'] }} order</span>
            </div>
        </a>

        <a href="{{ route('stocks.index', ['filter' => 'low']) }}" class="sakinah-card p-5 border-t-3 border-t-[#3B2322] block transition hover:shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-[#6E5C59]">Stok Menipis &amp; Deadline</div>
            <div class="mt-1.5 font-mono text-2xl font-extrabold {{ $lowStockCount > 0 ? 'text-[#B80C6E]' : 'text-[#241414]' }} tabular-nums">{{ $lowStockCount }} Bahan</div>
            <div class="mt-2 flex items-center justify-between text-xs text-[#6E5C59]">
                <span>Deadline Hari Ini / Lewat:</span>
                <span class="font-bold {{ $dueSoonCount > 0 ? 'text-[#B80C6E]' : 'text-[#3B2322]' }}">{{ $dueSoonCount }} order</span>
            </div>
        </a>
    </div>

    {{-- Peringatan Stok Menipis --}}
    @if ($lowStockProducts->isNotEmpty())
        <div class="sakinah-card border-l-4 border-l-amber-500 p-4 flex flex-wrap items-center justify-between gap-3">
            <div class="space-y-1">
                <div class="text-xs font-extrabold uppercase tracking-wider text-amber-800">Peringatan Stok Bahan Menipis / Habis</div>
                <div class="flex flex-wrap gap-2 text-xs">
                    @foreach ($lowStockProducts as $lp)
                        <span class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 font-mono text-[11px] font-bold text-amber-900">
                            {{ $lp->name }}: {{ rtrim(rtrim(number_format($lp->stock, 2, ',', '.'), '0'), ',') }} {{ $lp->stock_unit }}
                        </span>
                    @endforeach
                </div>
            </div>
            <a href="{{ route('stocks.index', ['filter' => 'low']) }}" class="btn-paper text-xs">Kelola Stok &rarr;</a>
        </div>
    @endif

    {{-- Pipeline Produksi --}}
    <div class="sakinah-card p-5">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-[#241414]">Status Antrian Produksi</h2>
                <p class="text-xs text-[#6E5C59]">Klik tahap manapun untuk menyaring di Daftar Pesanan atau buka papan Monitor Status.</p>
            </div>
            <a href="{{ route('monitor.index') }}" class="btn-paper text-xs">Buka Monitor Status &rarr;</a>
        </div>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
            @foreach ([
                'order' => ['Order Masuk', 'border-[#0E94D4] bg-sky-50/50 text-sky-900'],
                'desain' => ['Desain / ACC', 'border-indigo-400 bg-indigo-50/50 text-indigo-900'],
                'produksi' => ['Produksi Cetak', 'border-[#B80C6E] bg-pink-50/50 text-pink-900'],
                'finishing' => ['Finishing', 'border-amber-400 bg-amber-50/50 text-amber-900'],
                'selesai' => ['Selesai', 'border-emerald-500 bg-emerald-50/50 text-emerald-900'],
            ] as $st => [$lbl, $cls])
                <a href="{{ route('orders.index', ['status' => $st]) }}" class="rounded-xl border-l-4 border border-[#E6DFD5] p-3.5 transition hover:shadow-xs {{ $cls }}">
                    <div class="text-[11px] font-bold uppercase tracking-wide opacity-80">{{ $lbl }}</div>
                    <div class="mt-1 font-mono text-2xl font-extrabold tabular-nums">{{ $counts[$st] ?? 0 }}</div>
                </a>
            @endforeach
        </div>
    </div>

    {{-- Grafik Perkembangan Bulanan (Multi-Mode: Bar / Line / Area) --}}
    <div class="sakinah-card p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-extrabold text-[#241414] dark:text-[#F5EFE8]">Grafik Perkembangan Bulanan</h2>
                <p class="text-xs text-[#6E5C59] dark:text-[#B8A8A0]">Tren performa 6 bulan terakhir ({{ $isAdmin ? 'Omzet, Laba & Jumlah Order' : 'Jumlah Order per Bulan' }})</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($isAdmin)
                    <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-0.5 text-xs dark:border-[#3A2C29] dark:bg-[#231918]">
                        <button type="button" onclick="setDashChartMetric('finance')" id="btnMetricFinance" class="rounded-lg px-2.5 py-1 font-bold transition bg-[#0E82C4] text-white">Omzet &amp; Laba</button>
                        <button type="button" onclick="setDashChartMetric('count')" id="btnMetricCount" class="rounded-lg px-2.5 py-1 font-semibold text-slate-600 transition dark:text-[#D5C7C0]">Jumlah Order</button>
                    </div>
                @endif
                <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-0.5 text-xs dark:border-[#3A2C29] dark:bg-[#231918]">
                    <button type="button" onclick="setDashChartMode('bar')" id="btnChartBar" class="rounded-lg px-2.5 py-1 font-bold transition bg-[#3B2322] text-white">Batang</button>
                    <button type="button" onclick="setDashChartMode('line')" id="btnChartLine" class="rounded-lg px-2.5 py-1 font-semibold text-slate-600 transition dark:text-[#D5C7C0]">Garis</button>
                    <button type="button" onclick="setDashChartMode('area')" id="btnChartArea" class="rounded-lg px-2.5 py-1 font-semibold text-slate-600 transition dark:text-[#D5C7C0]">Area</button>
                </div>
            </div>
        </div>

        <div class="relative w-full overflow-x-auto">
            <svg id="dashboardMonthlyChart" viewBox="0 0 720 230" class="w-full min-w-[540px] h-56 select-none" aria-label="Grafik Perkembangan Bulanan"></svg>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-xs dark:border-[#322422]">
            <div id="dashChartLegend" class="flex flex-wrap items-center gap-4"></div>
            <div id="dashChartHoverInfo" class="font-mono text-xs font-semibold text-slate-600 dark:text-[#D5C7C0]">Arahkan kursor ke titik/batang untuk rincian bulan</div>
        </div>
    </div>

    <script>
        const DASH_CHART_DATA = @json($monthlyChartData ?? []);
        let dashChartMode = localStorage.getItem('sakinah_dash_chart_mode') || 'bar';
        let dashChartMetric = @json($isAdmin) ? (localStorage.getItem('sakinah_dash_chart_metric') || 'finance') : 'count';

        function fmtRpCompact(n) {
            const v = Number(n || 0);
            if (v >= 1000000) return 'Rp ' + (v / 1000000).toFixed(1).replace(/\.0$/, '') + ' jt';
            if (v >= 1000) return 'Rp ' + Math.round(v / 1000) + ' rb';
            return 'Rp ' + v.toLocaleString('id-ID');
        }

        function fmtRpFull(n) {
            return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
        }

        function setDashChartMode(mode) {
            dashChartMode = mode;
            localStorage.setItem('sakinah_dash_chart_mode', mode);
            ['bar', 'line', 'area'].forEach(m => {
                const b = document.getElementById('btnChart' + m.charAt(0).toUpperCase() + m.slice(1));
                if (!b) return;
                if (m === mode) {
                    b.className = 'rounded-lg px-2.5 py-1 font-bold transition bg-[#3B2322] text-white';
                } else {
                    b.className = 'rounded-lg px-2.5 py-1 font-semibold text-slate-600 transition dark:text-[#D5C7C0]';
                }
            });
            renderDashboardChart();
        }

        function setDashChartMetric(metric) {
            dashChartMetric = metric;
            localStorage.setItem('sakinah_dash_chart_metric', metric);
            const bf = document.getElementById('btnMetricFinance');
            const bc = document.getElementById('btnMetricCount');
            if (bf && bc) {
                bf.className = metric === 'finance' ? 'rounded-lg px-2.5 py-1 font-bold transition bg-[#0E82C4] text-white' : 'rounded-lg px-2.5 py-1 font-semibold text-slate-600 transition dark:text-[#D5C7C0]';
                bc.className = metric === 'count' ? 'rounded-lg px-2.5 py-1 font-bold transition bg-[#0E82C4] text-white' : 'rounded-lg px-2.5 py-1 font-semibold text-slate-600 transition dark:text-[#D5C7C0]';
            }
            renderDashboardChart();
        }

        function renderDashboardChart() {
            const svg = document.getElementById('dashboardMonthlyChart');
            const legend = document.getElementById('dashChartLegend');
            const info = document.getElementById('dashChartHoverInfo');
            if (!svg || !DASH_CHART_DATA.length) return;

            const isFin = dashChartMetric === 'finance';
            const vals1 = DASH_CHART_DATA.map(d => isFin ? d.omzet : d.count);
            const vals2 = isFin ? DASH_CHART_DATA.map(d => Math.max(0, d.profit)) : [];
            const maxVal = Math.max(1, ...vals1, ...vals2);

            const W = 720, H = 230;
            const padL = 68, padR = 20, padT = 18, padB = 34;
            const plotW = W - padL - padR;
            const plotH = H - padT - padB;
            const n = DASH_CHART_DATA.length;
            const stepX = plotW / n;

            let html = '';
            for (let g = 0; g <= 4; g++) {
                const y = padT + (plotH * g / 4);
                const val = maxVal * (1 - g / 4);
                const label = isFin ? fmtRpCompact(val) : Math.round(val) + ' ord';
                html += `<line x1="${padL}" y1="${y}" x2="${W - padR}" y2="${y}" stroke="#E5E7EB" stroke-dasharray="3 3" />`;
                html += `<text x="${padL - 8}" y="${y + 4}" text-anchor="end" font-size="10" fill="#64748B" font-family="monospace">${label}</text>`;
            }

            const pts1 = [];
            const pts2 = [];
            DASH_CHART_DATA.forEach((d, idx) => {
                const cx = padL + stepX * idx + stepX / 2;
                const y1 = padT + plotH - (vals1[idx] / maxVal) * plotH;
                pts1.push({ x: cx, y: y1, d, idx });
                if (isFin) {
                    const y2 = padT + plotH - (vals2[idx] / maxVal) * plotH;
                    pts2.push({ x: cx, y: y2, d, idx });
                }
                html += `<text x="${cx}" y="${H - 12}" text-anchor="middle" font-size="11" font-weight="700" fill="#475569">${d.label}</text>`;
            });

            if (dashChartMode === 'bar') {
                pts1.forEach((p, idx) => {
                    const bw = isFin ? Math.min(24, stepX * 0.3) : Math.min(34, stepX * 0.45);
                    if (isFin) {
                        const x1 = p.x - bw - 2;
                        const h1 = padT + plotH - p.y;
                        const p2 = pts2[idx];
                        const x2 = p.x + 2;
                        const h2 = padT + plotH - p2.y;
                        html += `<rect x="${x1}" y="${p.y}" width="${bw}" height="${Math.max(2, h1)}" rx="4" fill="#0E82C4" class="cursor-pointer opacity-90 hover:opacity-100" data-chart-idx="${idx}" />`;
                        html += `<rect x="${x2}" y="${p2.y}" width="${bw}" height="${Math.max(2, h2)}" rx="4" fill="#10B981" class="cursor-pointer opacity-90 hover:opacity-100" data-chart-idx="${idx}" />`;
                    } else {
                        const x1 = p.x - bw / 2;
                        const h1 = padT + plotH - p.y;
                        html += `<rect x="${x1}" y="${p.y}" width="${bw}" height="${Math.max(2, h1)}" rx="5" fill="#B80C6E" class="cursor-pointer opacity-90 hover:opacity-100" data-chart-idx="${idx}" />`;
                    }
                });
            } else {
                const baseLineY = padT + plotH;
                const poly1 = pts1.map(p => `${p.x},${p.y}`).join(' ');
                if (dashChartMode === 'area') {
                    const area1 = `${pts1[0].x},${baseLineY} ${poly1} ${pts1[pts1.length - 1].x},${baseLineY}`;
                    html += `<polygon points="${area1}" fill="${isFin ? 'rgba(14,130,196,0.18)' : 'rgba(184,12,110,0.18)'}" />`;
                    if (isFin) {
                        const poly2 = pts2.map(p => `${p.x},${p.y}`).join(' ');
                        const area2 = `${pts2[0].x},${baseLineY} ${poly2} ${pts2[pts2.length - 1].x},${baseLineY}`;
                        html += `<polygon points="${area2}" fill="rgba(16,185,129,0.20)" />`;
                    }
                }
                html += `<polyline fill="none" stroke="${isFin ? '#0E82C4' : '#B80C6E'}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" points="${poly1}" />`;
                if (isFin) {
                    const poly2 = pts2.map(p => `${p.x},${p.y}`).join(' ');
                    html += `<polyline fill="none" stroke="#10B981" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" points="${poly2}" />`;
                }
                pts1.forEach((p, idx) => {
                    html += `<circle cx="${p.x}" cy="${p.y}" r="5" fill="#FFFFFF" stroke="${isFin ? '#0E82C4' : '#B80C6E'}" stroke-width="2.5" class="cursor-pointer" data-chart-idx="${idx}" />`;
                    if (isFin) {
                        html += `<circle cx="${pts2[idx].x}" cy="${pts2[idx].y}" r="4.5" fill="#FFFFFF" stroke="#10B981" stroke-width="2.5" class="cursor-pointer" data-chart-idx="${idx}" />`;
                    }
                });
            }

            svg.innerHTML = html;

            svg.querySelectorAll('[data-chart-idx]').forEach(el => {
                el.addEventListener('mouseenter', () => {
                    const d = DASH_CHART_DATA[Number(el.dataset.chartIdx)];
                    if (!d || !info) return;
                    info.textContent = isFin
                        ? `${d.label}: Omzet ${fmtRpFull(d.omzet)} · Laba ${fmtRpFull(d.profit)} · ${d.count} Order`
                        : `${d.label}: ${d.count} Order`;
                });
            });

            if (legend) {
                legend.innerHTML = isFin
                    ? `<span class="inline-flex items-center gap-1.5 font-semibold text-slate-700 dark:text-[#D5C7C0]"><span class="h-2.5 w-2.5 rounded-full bg-[#0E82C4]"></span> Omzet</span>
                       <span class="inline-flex items-center gap-1.5 font-semibold text-slate-700 dark:text-[#D5C7C0]"><span class="h-2.5 w-2.5 rounded-full bg-[#10B981]"></span> Estimasi Laba</span>`
                    : `<span class="inline-flex items-center gap-1.5 font-semibold text-slate-700 dark:text-[#D5C7C0]"><span class="h-2.5 w-2.5 rounded-full bg-[#B80C6E]"></span> Jumlah Order Aktif</span>`;
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            setDashChartMetric(dashChartMetric);
            setDashChartMode(dashChartMode);
        });
    </script>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Order Terbaru --}}
        <div class="sakinah-card xl:col-span-2 overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#E6DFD5] px-5 py-3.5">
                <h2 class="text-sm font-bold text-[#241414]">Daftar Pesanan Terbaru</h2>
                <div class="flex items-center gap-2">
                    @if ($isAdmin)
                        <a href="{{ route('orders.export') }}" class="btn-paper py-1.5 px-3 text-xs">Export Excel</a>
                    @endif
                    <a href="{{ route('orders.index') }}" class="text-xs font-bold text-[#0E94D4] hover:underline">Lihat Semua &rarr;</a>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#FAF7F2] text-[11px] font-bold uppercase text-[#5C4B48]">
                        <tr>
                            <th class="px-4 py-2.5">No.Order</th>
                            <th class="px-4 py-2.5">Pelanggan</th>
                            <th class="px-4 py-2.5">Tgl.Order</th>
                            <th class="px-4 py-2.5 text-right">Jml Total</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5 text-right">Nota</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFE9E0]">
                        @forelse ($recentOrders as $o)
                            <tr class="hover:bg-[#FAF7F2]/80">
                                <td class="px-4 py-2.5 font-mono font-bold text-[#3B2322]">
                                    <a href="{{ route('orders.show', $o) }}" class="hover:text-[#0E94D4] hover:underline">{{ $o->order_no }}</a>
                                </td>
                                <td class="px-4 py-2.5 font-semibold text-[#241414]">{{ $o->customer?->name ?? '-' }}</td>
                                <td class="px-4 py-2.5 text-[#6E5C59]">{{ NotaFormatter::dateNota($o->order_date) }}</td>
                                <td class="px-4 py-2.5 text-right font-mono font-bold tabular-nums">{{ NotaFormatter::money($o->total) }}</td>
                                <td class="px-4 py-2.5">
                                    @include('partials.status-badge', ['status' => $o->status])
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <a href="{{ route('orders.show', $o) }}#nota" class="font-semibold text-[#0E94D4] hover:underline">Cetak</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-[#6E5C59]">Belum ada pesanan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Jadwal Estimasi Selesai --}}
        <div class="sakinah-card overflow-hidden">
            <div class="border-b border-[#E6DFD5] px-5 py-3.5">
                <h2 class="text-sm font-bold text-[#241414]">Antrian Estimasi Terdekat</h2>
            </div>
            <div class="divide-y divide-[#EFE9E0]">
                @forelse ($urgentOrders as $uo)
                    @php
                        $late = $uo->due_at && $uo->due_at->isPast();
                    @endphp
                    <a href="{{ route('orders.show', $uo) }}" class="block px-5 py-3 hover:bg-[#FAF7F2]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-xs font-bold text-[#3B2322]">{{ $uo->order_no }}</span>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $late ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $uo->due_at ? $uo->due_at->format('d M H:i') : '-' }}
                            </span>
                        </div>
                        <div class="mt-0.5 text-xs font-semibold text-[#241414]">{{ $uo->customer?->name }}</div>
                        <div class="text-[11px] text-[#6E5C59] truncate">{{ $uo->status_note }}</div>
                    </a>
                @empty
                    <div class="px-5 py-8 text-center text-xs text-[#6E5C59]">Semua pesanan sudah selesai.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
