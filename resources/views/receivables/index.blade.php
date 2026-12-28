@php
    use App\Models\Order;
    use App\Models\OrderPayment;
    use App\Services\NotaFormatter;

    $groupsPayload = $groups->values()->map(function ($grp, $idx) {
        return [
            'key' => (string) ($grp['customer_id'] ?? ('none_' . $idx)),
            'customer_id' => $grp['customer_id'],
            'name' => $grp['name'],
            'phone' => $grp['phone'],
            'count' => (int) $grp['count'],
            'total' => (int) $grp['total'],
            'paid' => (int) $grp['paid'],
            'due' => (int) $grp['due'],
            'orders' => collect($grp['orders'])->map(fn (Order $o) => [
                'id' => $o->id,
                'order_no' => $o->order_no,
                'title' => $o->title ?: '',
                'status' => $o->status,
                'status_label' => Order::STATUSES[$o->status] ?? $o->status,
                'date_label' => NotaFormatter::dateNota($o->order_date),
                'total' => (int) $o->total,
                'paid' => (int) $o->paid,
                'due' => (int) $o->due,
                'pay_url' => route('orders.payment', $o),
                'show_url' => route('orders.show', $o),
                'print_url' => route('receivables.index', ['view' => 'nota', 'order_ids' => $o->id]),
            ])->values()->all(),
        ];
    })->values()->all();

    $printAllUrl = route('receivables.index', array_merge(
        request()->except(['view', 'order_ids', 'autoprint']),
        ['view' => 'nota']
    ));
    $backToCardsUrl = route('receivables.index', request()->except(['view', 'order_ids', 'autoprint']));
@endphp
@extends('layouts.app')

@section('title', 'Rekap Piutang Pelanggan')
@section('heading', 'Rekap Piutang & Cicilan Pelanggan')
@section('subheading', $viewMode === 'nota' ? 'Pratinjau cetak nota piutang (Semua Nota / Nota Tertentu)' : 'Klik kotak pelanggan untuk membuka form pembayaran mengambang atau cetak nota piutang')

@section('content')
<div class="space-y-5">
    {{-- Toolbar Mode Tampilan & Cetak Nota --}}
    <div class="no-print sakinah-card p-3.5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            @if ($viewMode === 'nota')
                <a href="{{ $backToCardsUrl }}" class="btn-paper text-xs">&larr; Kembali ke Kotak Piutang</a>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700 dark:bg-[#2A1F1E] dark:text-[#E5D7CF]">
                    @if (count($selectedOrderIds) > 0)
                        Nota Tertentu: {{ $notaOrdersCount }} nota ({{ count($notaPages) }} lembar)
                    @else
                        Semua Nota Piutang: {{ $notaOrdersCount }} nota ({{ count($notaPages) }} lembar)
                    @endif
                </span>
            @else
                <button type="button" onclick="openPickNotaModal()" class="btn-cyan text-xs">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                    <span>Pilih &amp; Print Nota Tertentu</span>
                </button>
                @if ($summary['order_count'] > 0)
                    <a href="{{ $printAllUrl }}" class="btn-espresso text-xs">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                        <span>Print Semua Nota ({{ $summary['order_count'] }})</span>
                    </a>
                @endif
            @endif
        </div>

        <div class="flex w-full flex-wrap items-center gap-1.5 rounded-xl bg-slate-100 p-1 text-xs sm:w-auto dark:bg-[#271C1B]">
            <a href="{{ $backToCardsUrl }}"
               class="rounded-lg px-3 py-1.5 font-bold transition {{ $viewMode === 'cards' ? 'bg-white text-slate-900 shadow-2xs dark:bg-[#3B2322] dark:text-white' : 'text-slate-600 dark:text-[#C7B8B1]' }}">
                Kotak Piutang
            </a>
            <a href="{{ $printAllUrl }}"
               class="rounded-lg px-3 py-1.5 font-bold transition {{ $viewMode === 'nota' && count($selectedOrderIds) === 0 ? 'bg-white text-slate-900 shadow-2xs dark:bg-[#3B2322] dark:text-white' : 'text-slate-600 dark:text-[#C7B8B1]' }}">
                Print Semua Nota ({{ $summary['order_count'] }})
            </a>
            @if ($viewMode === 'nota')
                <button type="button" onclick="openPickNotaModal()" class="btn-cyan ml-1 py-1.5 px-3 text-xs">
                    Pilih Nota Tertentu
                </button>
                @if (count($notaPages) > 0)
                    <button type="button" onclick="window.print()" class="btn-sakinah py-1.5 px-3 text-xs">
                        Print Sekarang ({{ count($notaPages) }})
                    </button>
                @endif
            @endif
        </div>
    </div>

    @if ($viewMode === 'nota')
        @if (count($notaPages) === 0)
            <div class="sakinah-card p-10 text-center text-sm text-slate-500 dark:text-[#B8A8A0]">
                Tidak ada nota piutang yang cocok untuk dicetak.
                <div class="mt-3">
                    <a href="{{ $backToCardsUrl }}" class="btn-paper text-xs">&larr; Kembali ke Kotak Piutang</a>
                </div>
            </div>
        @else
            @if (!empty($notaPaginator) && $notaPaginator->hasPages())
                <div class="no-print sakinah-card px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="text-slate-600 dark:text-[#C7B8B1]">
                        Menampilkan Nota Piutang <strong>{{ $notaPaginator->firstItem() }}–{{ $notaPaginator->lastItem() }}</strong> dari <strong>{{ $notaPaginator->total() }}</strong> nota (maks. 20 nota per halaman agar cepat &amp; anti-500)
                    </span>
                    <div>{{ $notaPaginator->links() }}</div>
                </div>
            @endif
            @include('partials.nota-sheets', ['pages' => $notaPages, 'logoDataUri' => $logoDataUri])
            @if (!empty($notaPaginator) && $notaPaginator->hasPages())
                <div class="no-print sakinah-card px-4 py-3">{{ $notaPaginator->links() }}</div>
            @endif
        @endif
    @else
        {{-- Notifikasi Mengambang: Pembayaran Berhasil Dicatat --}}
        <div id="recSuccessToast"
             role="status"
             aria-live="polite"
             class="no-print fixed top-4 right-4 z-[60] hidden w-[calc(100%-2rem)] max-w-md rounded-2xl border border-emerald-200 bg-white/95 p-4 shadow-2xl ring-1 ring-emerald-500/20 backdrop-blur-md transition-all dark:border-emerald-800/70 dark:bg-[#1E1615]/95">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-sm">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <polyline points="20 6 9 17 4 12" />
                    </svg>
                </span>
                <div class="min-w-0 flex-1">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-extrabold text-emerald-800 dark:text-emerald-300">Pembayaran Berhasil Dicatat!</h3>
                            <p id="recToastMeta" class="mt-0.5 text-xs font-medium text-slate-600 dark:text-[#D5C7C0]"></p>
                        </div>
                        <button type="button"
                                onclick="hideRecSuccessToast()"
                                class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-[#2F2321] cursor-pointer"
                                aria-label="Tutup notifikasi">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>
                    <div id="recToastSummary" class="mt-2 rounded-xl border border-emerald-100 bg-emerald-50/70 px-3 py-2 text-xs dark:border-emerald-900/50 dark:bg-emerald-950/30"></div>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <a id="recToastShowLink" href="#" class="btn-sakinah py-1.5 px-3 text-xs">Buka &amp; Cetak Nota</a>
                        <button type="button" onclick="hideRecSuccessToast()" class="btn-paper py-1.5 px-3 text-xs">Tutup</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- KPI Ringkas --}}
        <div class="no-print grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="sakinah-card p-4 border-t-3 border-t-[#B80C6E]">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-[#B8A8A0]">Total Piutang Aktif</div>
                <div id="kpiTotalDue" class="mt-1 font-mono text-2xl font-extrabold text-[#B80C6E] tabular-nums dark:text-[#F472B6]">{{ NotaFormatter::rupiah($summary['total_due']) }}</div>
            </div>
            <div class="sakinah-card p-4 border-t-3 border-t-[#0E94D4]">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-[#B8A8A0]">Nota Belum Lunas</div>
                <div id="kpiOrderCount" class="mt-1 font-mono text-2xl font-extrabold text-slate-900 dark:text-[#F5EFE8]">{{ $summary['order_count'] }} Nota</div>
            </div>
            <div class="sakinah-card p-4 border-t-3 border-t-[#E8D400]">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-[#B8A8A0]">Pelanggan Berhutang</div>
                <div id="kpiCustomerCount" class="mt-1 font-mono text-2xl font-extrabold text-slate-900 dark:text-[#F5EFE8]">{{ $summary['customer_count'] }} Pelanggan</div>
            </div>
        </div>

        {{-- Filter & Sortir --}}
        <form method="GET" action="{{ route('receivables.index') }}" class="no-print sakinah-card p-3.5 grid grid-cols-1 gap-3 sm:grid-cols-12 sm:items-end">
            <div class="sm:col-span-4">
                <label class="sakinah-label">CARI PELANGGAN / NO. ORDER</label>
                <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Yogya Karawang, SO..." class="sakinah-input">
            </div>
            <div class="sm:col-span-3">
                <label class="sakinah-label">FILTER PELANGGAN</label>
                <select name="customer_id" onchange="this.form.submit()" class="sakinah-input">
                    <option value="">-- Semua Pelanggan --</option>
                    @foreach ($customers as $c)
                        <option value="{{ $c->id }}" @selected($filters['customer_id'] === (string) $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-3">
                <label class="sakinah-label">URUTKAN</label>
                <select name="sort" onchange="this.form.submit()" class="sakinah-input">
                    <option value="due_desc" @selected($filters['sort'] === 'due_desc')>Piutang Terbesar</option>
                    <option value="count_desc" @selected($filters['sort'] === 'count_desc')>Nota Terbanyak</option>
                    <option value="name_asc" @selected($filters['sort'] === 'name_asc')>Nama Pelanggan A–Z</option>
                </select>
            </div>
            <div class="sm:col-span-2 flex gap-2">
                <button type="submit" class="btn-espresso flex-1">Cari</button>
                <a href="{{ route('receivables.index') }}" class="btn-paper">Reset</a>
            </div>
        </form>

        <div class="no-print grid grid-cols-1 gap-5 xl:grid-cols-3">
            {{-- Kotak-Kotak Piutang Per Pelanggan --}}
            <div class="xl:col-span-2 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 px-1 text-xs text-slate-500 dark:text-[#B8A8A0]">
                    <span>Klik kotak pelanggan untuk melihat daftar nota, mencatat cicilan, atau cetak nota tertentu.</span>
                    <span id="recCardCountLabel" class="font-mono font-semibold">{{ count($groupsPayload) }} pelanggan</span>
                </div>

                <div id="receivablesGrid" class="grid grid-cols-1 gap-3.5 sm:grid-cols-2"></div>

                <div id="receivablesEmptyBox" class="{{ count($groupsPayload) > 0 ? 'hidden' : '' }} sakinah-card p-10 text-center text-sm text-slate-500 dark:text-[#B8A8A0]">
                    Tidak ada piutang yang belum lunas pada filter ini.
                </div>
            </div>

            {{-- Riwayat Pembayaran Bertanggal --}}
            <div class="sakinah-card overflow-hidden flex flex-col self-start">
                <div class="border-b border-slate-100 px-5 py-3 dark:border-[#352725]">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-[#F5EFE8]">Riwayat Pembayaran Terbaru</h2>
                    <p class="text-[11px] text-slate-500 dark:text-[#B8A8A0]">Catatan cicilan &amp; pelunasan masuk bertanggal.</p>
                </div>
                <div id="recentPaymentsList" class="divide-y divide-slate-100 flex-1 overflow-y-auto max-h-[650px] dark:divide-[#322422]">
                    @forelse ($recentPayments as $pay)
                        <div class="px-4 py-3 text-xs space-y-1 transition hover:bg-slate-50 dark:hover:bg-[#271C1B]">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono font-bold text-slate-900 dark:text-[#F5EFE8]">{{ $pay->order?->order_no ?? '-' }}</span>
                                <span class="font-mono font-extrabold text-emerald-700 dark:text-emerald-400">+{{ NotaFormatter::rupiah($pay->amount) }}</span>
                            </div>
                            <div class="font-semibold text-slate-700 dark:text-[#E5D7CF]">{{ $pay->order?->customer?->name ?? '-' }}</div>
                            <div class="flex items-center justify-between text-[10px] text-slate-500 dark:text-[#B8A8A0]">
                                <span>{{ OrderPayment::METHODS[$pay->method] ?? $pay->method }}{{ $pay->reference ? ' · ' . $pay->reference : '' }}</span>
                                <span>{{ $pay->paid_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }}</span>
                            </div>
                        </div>
                    @empty
                        <div id="recentPaymentsEmpty" class="p-8 text-center text-xs text-slate-500 dark:text-[#B8A8A0]">Belum ada pembayaran tercatat.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>

{{-- CONTAINER MENGAMBANG: DETAIL PIUTANG & CATAT PEMBAYARAN --}}
<div id="receivableModal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="recModalCustomerName"
     class="no-print fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/65 p-3 backdrop-blur-xs sm:p-5">
    <div class="flex max-h-[92vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-[#3A2B29] dark:bg-[#1E1615]">
        {{-- Modal Header --}}
        <div class="border-b border-slate-200 bg-slate-50/80 px-4 py-3.5 sm:px-6 dark:border-[#352725] dark:bg-[#241A19]">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-md bg-gradient-to-r from-[#0E82C4] to-[#B80C6E] px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-white">
                            Piutang Pelanggan
                        </span>
                        <span id="recModalPhonePill" class="hidden rounded-full bg-slate-200/80 px-2.5 py-0.5 font-mono text-[10px] font-bold text-slate-700 dark:bg-[#352725] dark:text-[#D5C7C0]"></span>
                        <span id="recModalCountPill" class="rounded-full bg-[#3B2322] px-2.5 py-0.5 font-mono text-[10px] font-bold text-white dark:bg-[#0E94D4]"></span>
                    </div>
                    <h2 id="recModalCustomerName" class="mt-1 truncate text-base font-extrabold text-slate-900 dark:text-[#F5EFE8]">
                        Nama Pelanggan
                    </h2>
                    <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600 dark:text-[#C7B8B1]">
                        <span>Total Order: <strong id="recModalTotalOrder" class="font-mono">Rp 0</strong></span>
                        <span>Sudah Masuk: <strong id="recModalTotalPaid" class="font-mono text-emerald-700 dark:text-emerald-400">Rp 0</strong></span>
                        <span>Sisa Piutang: <strong id="recModalTotalDue" class="font-mono text-[#B80C6E] dark:text-[#F472B6]">Rp 0</strong></span>
                    </div>
                </div>
                <button type="button"
                        onclick="closeReceivableModal()"
                        class="rounded-xl p-1.5 text-slate-400 transition hover:bg-slate-200/70 hover:text-slate-800 dark:hover:bg-[#352725] dark:hover:text-white cursor-pointer"
                        aria-label="Tutup modal piutang">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
        </div>

        {{-- Modal Body --}}
        <div id="recModalBody" class="flex-1 space-y-4 overflow-y-auto p-4 sm:p-6">
            {{-- Error Alert --}}
            <div id="recModalErrorBox" class="hidden rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-900 dark:border-rose-800/60 dark:bg-rose-950/40 dark:text-rose-200">
                <div class="font-bold">Gagal mencatat pembayaran:</div>
                <ul id="recModalErrorList" class="mt-1 list-disc pl-5"></ul>
            </div>

            {{-- Pilihan Nota Belum Lunas --}}
            <div class="space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-xs font-extrabold uppercase tracking-wide text-slate-700 dark:text-[#E5D7CF]">
                        Daftar Nota Belum Lunas (Klik untuk bayar / centang untuk print)
                    </h3>
                    <button type="button" onclick="printCheckedInModal()" id="recModalPrintCheckedBtn" class="hidden text-[11px] font-bold text-[#0E82C4] hover:underline cursor-pointer">
                        Print Nota Tercentang
                    </button>
                </div>
                <div id="recModalOrderList" class="grid grid-cols-1 gap-2 sm:grid-cols-2"></div>
            </div>

            {{-- Form Catat Pembayaran / Cicilan + Kembalian --}}
            <div id="recPayFormWrap" class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-3.5 dark:border-[#352725] dark:bg-[#271C1B]">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2.5 dark:border-[#352725]">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wide text-[#0E82C4] dark:text-[#67E8F9]">Pembayaran Nota Terpilih</div>
                        <div class="flex flex-wrap items-center gap-2 text-sm font-extrabold text-slate-900 dark:text-[#F5EFE8]">
                            <span id="recSelectedOrderNo" class="font-mono">-</span>
                            <span class="text-xs font-semibold text-[#B80C6E] dark:text-[#F472B6]" id="recSelectedOrderDue">Sisa: Rp 0</span>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" onclick="setRecPayPreset('full')" class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300 cursor-pointer">
                            Lunasi Penuh
                        </button>
                        <button type="button" onclick="setRecPayPreset('half')" class="rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1 text-[11px] font-bold text-[#0E82C4] hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-950/40 dark:text-[#67E8F9] cursor-pointer">
                            Bayar 50%
                        </button>
                        <button type="button" onclick="fillRecExactCash()" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-bold text-slate-700 hover:bg-slate-100 dark:border-[#3F2E2B] dark:bg-[#1E1615] dark:text-[#E5D7CF] cursor-pointer">
                            Uang Pas
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="sakinah-label">Nominal Bayar (Rp) *</label>
                        <input type="number" min="1" id="recPayAmount" oninput="recalcRecChange()" class="sakinah-input font-mono font-bold">
                    </div>
                    <div>
                        <label class="sakinah-label">Metode Pembayaran</label>
                        <select id="recPayMethod" onchange="recalcRecChange()" class="sakinah-input">
                            <option value="tunai">Tunai (Cash)</option>
                            <option value="non_tunai">Non Tunai (Transfer / QRIS)</option>
                            <option value="dp">Uang Muka / DP</option>
                        </select>
                    </div>
                    <div>
                        <label class="sakinah-label">Uang Diterima Kasir (Tunai)</label>
                        <input type="number" min="0" id="recCashRecv" placeholder="Opsional untuk hitung kembalian" oninput="recalcRecChange()" class="sakinah-input font-mono">
                        <div id="recChangeLbl" class="mt-1 font-mono text-xs font-extrabold text-emerald-700 dark:text-emerald-400">Kembalian: Rp 0</div>
                    </div>
                    <div>
                        <label class="sakinah-label">Referensi / Bank</label>
                        <input type="text" id="recPayRef" placeholder="Contoh: Cash / BCA / Mandiri" class="sakinah-input">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="sakinah-label">Catatan Pembayaran (Opsional)</label>
                        <input type="text" id="recPayNote" placeholder="Contoh: Cicilan ke-2 atau pelunasan ambil barang" class="sakinah-input">
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Footer --}}
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50/90 px-4 py-3 sm:px-6 dark:border-[#352725] dark:bg-[#241A19]">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="closeReceivableModal()" class="btn-paper text-xs">Tutup</button>
                <a id="recModalShowLink" href="#" class="btn-paper text-xs">Buka Detail</a>
                <a id="recModalPrintAllCustomerLink" href="#" class="btn-cyan text-xs">Print Semua Nota Pelanggan</a>
            </div>
            <button type="button" id="recSubmitBtn" onclick="submitReceivablePayment()" class="btn-sakinah px-5 py-2.5 text-sm">
                Catat Pembayaran
            </button>
        </div>
    </div>
</div>

{{-- CONTAINER MENGAMBANG: PILIH & PRINT NOTA TERTENTU --}}
<div id="pickNotaModal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="pickNotaTitle"
     class="no-print fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/65 p-3 backdrop-blur-xs sm:p-5">
    <div class="flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-[#3A2B29] dark:bg-[#1E1615]">
        <div class="flex items-start justify-between gap-3 border-b border-slate-200 bg-slate-50/80 px-5 py-3.5 dark:border-[#352725] dark:bg-[#241A19]">
            <div>
                <h2 id="pickNotaTitle" class="text-base font-extrabold text-slate-900 dark:text-[#F5EFE8]">
                    Pilih Nota Piutang Tertentu untuk Dicetak
                </h2>
                <p class="text-xs text-slate-500 dark:text-[#B8A8A0]">Centang satu atau beberapa nota yang ingin dicetak sekaligus.</p>
            </div>
            <button type="button" onclick="closePickNotaModal()" class="rounded-xl p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-800 dark:hover:bg-[#352725] cursor-pointer">&times;</button>
        </div>

        <div class="border-b border-slate-100 px-5 py-2.5 flex flex-wrap items-center justify-between gap-2 dark:border-[#352725]">
            <input type="text" id="pickNotaSearch" oninput="renderPickNotaList()" placeholder="Cari pelanggan atau no. order..." class="sakinah-input max-w-xs text-xs">
            <div class="flex items-center gap-2 text-xs">
                <button type="button" onclick="toggleAllPickNota(true)" class="font-bold text-[#0E82C4] hover:underline cursor-pointer">Pilih Semua</button>
                <span class="text-slate-300">|</span>
                <button type="button" onclick="toggleAllPickNota(false)" class="font-bold text-slate-500 hover:underline cursor-pointer">Kosongkan</button>
            </div>
        </div>

        <div id="pickNotaList" class="flex-1 space-y-3 overflow-y-auto p-4 sm:p-5"></div>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50/90 px-5 py-3 dark:border-[#352725] dark:bg-[#241A19]">
            <div class="text-xs font-bold text-slate-700 dark:text-[#E5D7CF]">
                Terpilih: <span id="pickNotaCountLbl" class="font-mono text-[#B80C6E] dark:text-[#F472B6]">0</span> nota
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="closePickNotaModal()" class="btn-paper text-xs">Batal</button>
                <button type="button" onclick="submitPickNota(false)" class="btn-cyan text-xs">Pratinjau Nota Terpilih</button>
                <button type="button" onclick="submitPickNota(true)" class="btn-sakinah text-xs">Print Nota Terpilih</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
let REC_GROUPS = @json($groupsPayload);
const REC_CSRF = @json(csrf_token());
const REC_INDEX_URL = @json(route('receivables.index'));
const REC_VIEW_MODE = @json($viewMode);
const REC_AUTOPRINT = @json($autoprint);
const REC_PRESELECTED_IDS = new Set(@json($selectedOrderIds));

let activeRecGroupKey = null;
let activeRecOrderId = null;
let modalCheckedOrderIds = new Set();
let pickNotaCheckedIds = new Set(REC_PRESELECTED_IDS);

function recFormatRp(n) {
    return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID');
}

function recEscape(s) {
    return String(s ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function buildPrintNotaUrl(orderIds, autoprint = false, customerId = null) {
    const params = new URLSearchParams();
    params.set('view', 'nota');
    if (customerId) params.set('customer_id', String(customerId));
    if (orderIds && orderIds.length > 0) params.set('order_ids', orderIds.join(','));
    if (autoprint) params.set('autoprint', '1');
    return `${REC_INDEX_URL}?${params.toString()}`;
}

function renderReceivableCards() {
    const grid = document.getElementById('receivablesGrid');
    if (!grid) return;

    const empty = document.getElementById('receivablesEmptyBox');
    const countLbl = document.getElementById('recCardCountLabel');

    let totalDueAll = 0;
    let totalOrdersAll = 0;

    REC_GROUPS.forEach(g => {
        totalDueAll += Number(g.due || 0);
        totalOrdersAll += Number(g.count || 0);
    });

    const kpiDue = document.getElementById('kpiTotalDue');
    const kpiOrd = document.getElementById('kpiOrderCount');
    const kpiCust = document.getElementById('kpiCustomerCount');
    if (kpiDue) kpiDue.textContent = recFormatRp(totalDueAll);
    if (kpiOrd) kpiOrd.textContent = `${totalOrdersAll} Nota`;
    if (kpiCust) kpiCust.textContent = `${REC_GROUPS.length} Pelanggan`;
    if (countLbl) countLbl.textContent = `${REC_GROUPS.length} pelanggan`;

    if (REC_GROUPS.length === 0) {
        grid.innerHTML = '';
        empty?.classList.remove('hidden');
        return;
    }

    empty?.classList.add('hidden');
    grid.innerHTML = REC_GROUPS.map(g => {
        const pct = g.total > 0 ? Math.min(100, Math.round((g.paid / g.total) * 100)) : 0;
        const previewOrders = g.orders.slice(0, 2).map(o => `
            <div class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-2.5 py-1.5 text-[11px] dark:bg-[#281E1D]">
                <span class="font-mono font-bold text-slate-800 dark:text-[#F5EFE8]">${recEscape(o.order_no)}</span>
                <span class="font-mono font-bold text-[#B80C6E] dark:text-[#F472B6]">${recFormatRp(o.due)}</span>
            </div>
        `).join('');
        const extraCount = g.orders.length > 2 ? `<div class="text-[10px] font-semibold text-slate-400 dark:text-[#9F8F89]">+ ${g.orders.length - 2} nota lainnya</div>` : '';

        return `
            <button type="button"
                    onclick="openReceivableModal('${recEscape(g.key)}')"
                    data-receivable-card="${recEscape(g.key)}"
                    class="group sakinah-card relative flex flex-col justify-between overflow-hidden p-4 text-left transition duration-150 hover:-translate-y-0.5 hover:border-[#0E94D4] hover:shadow-lg focus:outline-none focus:ring-2 focus:ring-[#0E94D4]/40 cursor-pointer">
                <span class="pointer-events-none absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-[#B80C6E] via-[#523285] to-[#0E94D4] opacity-75 transition group-hover:opacity-100"></span>

                <div class="space-y-3 pt-1">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h3 class="truncate text-sm font-extrabold text-slate-900 group-hover:text-[#0E82C4] dark:text-[#F5EFE8] dark:group-hover:text-[#67E8F9]">
                                ${recEscape(g.name)}
                            </h3>
                            <div class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-[#B8A8A0]">
                                ${g.phone ? recEscape(g.phone) : 'Tanpa no. telepon'}
                            </div>
                        </div>
                        <span class="shrink-0 rounded-full bg-[#3B2322] px-2.5 py-0.5 font-mono text-[10px] font-bold text-white dark:bg-[#0E94D4]">
                            ${g.count} Nota
                        </span>
                    </div>

                    <div class="space-y-1.5">
                        ${previewOrders}
                        ${extraCount}
                    </div>

                    <div>
                        <div class="mb-1 flex items-center justify-between text-[10px] font-semibold text-slate-500 dark:text-[#B8A8A0]">
                            <span>Terbayar ${pct}% (${recFormatRp(g.paid)})</span>
                            <span>Total ${recFormatRp(g.total)}</span>
                        </div>
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-[#322422]">
                            <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-[#0E94D4]" style="width: ${pct}%"></div>
                        </div>
                    </div>
                </div>

                <div class="mt-4 flex items-end justify-between gap-2 border-t border-slate-100 pt-3 dark:border-[#322422]">
                    <div>
                        <div class="text-[10px] font-bold uppercase text-slate-400 dark:text-[#9F8F89]">Sisa Piutang</div>
                        <div class="font-mono text-base font-extrabold text-[#B80C6E] tabular-nums dark:text-[#F472B6]">
                            ${recFormatRp(g.due)}
                        </div>
                    </div>

                    <span class="inline-flex items-center gap-1 rounded-xl bg-sky-50 px-3 py-1.5 text-[11px] font-bold text-[#0E82C4] transition group-hover:bg-gradient-to-r group-hover:from-[#0E82C4] group-hover:to-[#B80C6E] group-hover:text-white dark:bg-[#2A1F1E] dark:text-[#67E8F9]">
                        Bayar / Print &rarr;
                    </span>
                </div>
            </button>
        `;
    }).join('');
}

function getActiveGroup() {
    return REC_GROUPS.find(g => String(g.key) === String(activeRecGroupKey)) || null;
}

function getActiveOrder() {
    const g = getActiveGroup();
    if (!g) return null;
    return g.orders.find(o => Number(o.id) === Number(activeRecOrderId)) || g.orders[0] || null;
}

function openReceivableModal(groupKey, preferredOrderId = null) {
    activeRecGroupKey = String(groupKey);
    const g = getActiveGroup();
    if (!g || g.orders.length === 0) return;

    modalCheckedOrderIds = new Set();
    activeRecOrderId = preferredOrderId ? Number(preferredOrderId) : g.orders[0].id;
    renderRecModalContent();

    const modal = document.getElementById('receivableModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';
    hideRecModalErrors();
}

function closeReceivableModal() {
    const modal = document.getElementById('receivableModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.style.overflow = '';
}

function selectRecOrder(orderId) {
    activeRecOrderId = Number(orderId);
    renderRecModalContent();
}

function toggleModalOrderCheck(orderId, ev) {
    ev.stopPropagation();
    const id = Number(orderId);
    if (modalCheckedOrderIds.has(id)) {
        modalCheckedOrderIds.delete(id);
    } else {
        modalCheckedOrderIds.add(id);
    }
    updateModalPrintCheckedBtn();
}

function updateModalPrintCheckedBtn() {
    const btn = document.getElementById('recModalPrintCheckedBtn');
    if (!btn) return;
    const count = modalCheckedOrderIds.size;
    btn.classList.toggle('hidden', count === 0);
    btn.textContent = `Print ${count} Nota Tercentang →`;
}

function printCheckedInModal() {
    if (modalCheckedOrderIds.size === 0) return;
    window.location.href = buildPrintNotaUrl(Array.from(modalCheckedOrderIds), false);
}

function renderRecModalContent() {
    const g = getActiveGroup();
    if (!g) return;
    const activeOrder = getActiveOrder();
    if (!activeOrder) return;
    activeRecOrderId = activeOrder.id;

    document.getElementById('recModalCustomerName').textContent = g.name;
    document.getElementById('recModalCountPill').textContent = `${g.count} Nota`;
    const phonePill = document.getElementById('recModalPhonePill');
    if (g.phone) {
        phonePill.textContent = g.phone;
        phonePill.classList.remove('hidden');
    } else {
        phonePill.classList.add('hidden');
    }

    document.getElementById('recModalTotalOrder').textContent = recFormatRp(g.total);
    document.getElementById('recModalTotalPaid').textContent = recFormatRp(g.paid);
    document.getElementById('recModalTotalDue').textContent = recFormatRp(g.due);

    const listEl = document.getElementById('recModalOrderList');
    listEl.innerHTML = g.orders.map(o => {
        const selected = Number(o.id) === Number(activeOrder.id);
        const checked = modalCheckedOrderIds.has(Number(o.id));
        return `
            <div onclick="selectRecOrder(${o.id})"
                 class="rounded-xl border p-3 text-left transition cursor-pointer ${selected
                    ? 'border-[#0E94D4] bg-sky-50/70 ring-2 ring-[#0E94D4]/25 dark:border-[#0E94D4] dark:bg-[#0E94D4]/15'
                    : 'border-slate-200 bg-white hover:border-slate-300 dark:border-[#3A2B29] dark:bg-[#271C1B]'}">
                <div class="flex items-center justify-between gap-2">
                    <label onclick="event.stopPropagation()" class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" ${checked ? 'checked' : ''} onchange="toggleModalOrderCheck(${o.id}, event)" class="h-3.5 w-3.5 rounded accent-[#0E94D4]">
                        <span class="font-mono text-xs font-extrabold text-slate-900 dark:text-[#F5EFE8]">${recEscape(o.order_no)}</span>
                    </label>
                    <div class="flex items-center gap-1.5">
                        <a href="${recEscape(o.print_url)}" onclick="event.stopPropagation()" class="rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-[#0E82C4] hover:bg-sky-100 dark:bg-[#352725] dark:text-[#67E8F9]" title="Print nota ini saja">
                            Print Nota
                        </a>
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600 dark:bg-[#352725] dark:text-[#D5C7C0]">
                            ${recEscape(o.status_label)}
                        </span>
                    </div>
                </div>
                <div class="mt-1 truncate text-[11px] font-semibold text-slate-600 dark:text-[#C7B8B1]">
                    ${o.title ? recEscape(o.title) : recEscape(o.date_label)}
                </div>
                <div class="mt-2 flex items-center justify-between text-[11px] font-mono">
                    <span class="text-slate-500 dark:text-[#B8A8A0]">Total ${recFormatRp(o.total)}</span>
                    <span class="font-extrabold text-[#B80C6E] dark:text-[#F472B6]">Sisa ${recFormatRp(o.due)}</span>
                </div>
            </div>
        `;
    }).join('');

    updateModalPrintCheckedBtn();

    document.getElementById('recSelectedOrderNo').textContent = activeOrder.order_no;
    document.getElementById('recSelectedOrderDue').textContent = `Sisa: ${recFormatRp(activeOrder.due)}`;
    document.getElementById('recModalShowLink').href = activeOrder.show_url;
    document.getElementById('recModalPrintAllCustomerLink').href = buildPrintNotaUrl(
        g.orders.map(x => x.id),
        false,
        g.customer_id
    );

    const amtInp = document.getElementById('recPayAmount');
    amtInp.max = activeOrder.due;
    amtInp.value = activeOrder.due;
    document.getElementById('recCashRecv').value = '';
    document.getElementById('recPayRef').value = '';
    document.getElementById('recPayNote').value = '';
    recalcRecChange();
}

function setRecPayPreset(mode) {
    const o = getActiveOrder();
    if (!o) return;
    const amtInp = document.getElementById('recPayAmount');
    amtInp.value = mode === 'half' ? Math.max(1, Math.round(o.due / 2)) : o.due;
    recalcRecChange();
}

function fillRecExactCash() {
    const amt = parseInt(document.getElementById('recPayAmount')?.value) || 0;
    document.getElementById('recPayMethod').value = 'tunai';
    document.getElementById('recCashRecv').value = amt;
    recalcRecChange();
}

function recalcRecChange() {
    const amt = parseInt(document.getElementById('recPayAmount')?.value) || 0;
    const recv = parseInt(document.getElementById('recCashRecv')?.value) || 0;
    const method = document.getElementById('recPayMethod')?.value || 'tunai';
    const lbl = document.getElementById('recChangeLbl');
    if (!lbl) return;
    if (method !== 'tunai') {
        lbl.textContent = 'Non-tunai / DP (tidak ada kembalian tunai)';
        return;
    }
    const chg = Math.max(0, recv - amt);
    lbl.textContent = `Kembalian: ${recFormatRp(chg)}`;
}

function hideRecModalErrors() {
    const box = document.getElementById('recModalErrorBox');
    const list = document.getElementById('recModalErrorList');
    if (box) box.classList.add('hidden');
    if (list) list.innerHTML = '';
}

function showRecModalErrors(messages) {
    const box = document.getElementById('recModalErrorBox');
    const list = document.getElementById('recModalErrorList');
    if (!box || !list) return;
    list.innerHTML = messages.map(m => `<li>${recEscape(m)}</li>`).join('');
    box.classList.remove('hidden');
    document.getElementById('recModalBody')?.scrollTo({ top: 0, behavior: 'smooth' });
}

function prependRecentPayment(data) {
    const list = document.getElementById('recentPaymentsList');
    if (!list) return;
    document.getElementById('recentPaymentsEmpty')?.remove();

    const o = data.order || {};
    const p = data.payment || {};
    const row = document.createElement('div');
    row.className = 'px-4 py-3 text-xs space-y-1 bg-emerald-50/50 transition dark:bg-emerald-950/20';
    row.innerHTML = `
        <div class="flex items-center justify-between gap-2">
            <span class="font-mono font-bold text-slate-900 dark:text-[#F5EFE8]">${recEscape(o.order_no || '-')}</span>
            <span class="font-mono font-extrabold text-emerald-700 dark:text-emerald-400">+${recFormatRp(p.amount || 0)}</span>
        </div>
        <div class="font-semibold text-slate-700 dark:text-[#E5D7CF]">${recEscape(o.customer_name || '-')}</div>
        <div class="flex items-center justify-between text-[10px] text-slate-500 dark:text-[#B8A8A0]">
            <span>${recEscape(p.method_label || p.method || '')}${p.reference ? ` · ${recEscape(p.reference)}` : ''}</span>
            <span>${recEscape(p.paid_at_label || 'Baru saja')}</span>
        </div>
    `;
    list.prepend(row);
}

function showRecSuccessToast(data) {
    const toast = document.getElementById('recSuccessToast');
    const meta = document.getElementById('recToastMeta');
    const summary = document.getElementById('recToastSummary');
    const showLink = document.getElementById('recToastShowLink');

    const o = data.order || {};
    const p = data.payment || {};
    meta.textContent = `${o.order_no || ''} · ${o.customer_name || '-'}`;

    const statusBadge = o.is_paid
        ? '<span class="font-extrabold text-emerald-700 dark:text-emerald-300">LUNAS</span>'
        : `<span class="font-extrabold text-[#B80C6E] dark:text-[#F472B6]">Sisa: ${recFormatRp(o.due || 0)}</span>`;

    const chgRow = (p.change_amount || 0) > 0
        ? `<div class="mt-0.5 flex items-center justify-between gap-2">
               <span class="text-slate-600 dark:text-[#D5C7C0]">Kembalian Tunai:</span>
               <span class="font-mono font-extrabold text-emerald-700 dark:text-emerald-300">${recFormatRp(p.change_amount)}</span>
           </div>`
        : '';

    summary.innerHTML = `
        <div class="flex items-center justify-between gap-2">
            <span class="text-slate-600 dark:text-[#D5C7C0]">Dibayar (${recEscape(p.method_label || '')}):</span>
            <span class="font-mono font-extrabold text-slate-900 dark:text-white">${recFormatRp(p.amount || 0)}</span>
        </div>
        ${chgRow}
        <div class="mt-0.5 flex items-center justify-between gap-2">
            <span class="text-slate-600 dark:text-[#D5C7C0]">Status Nota:</span>
            <span>${statusBadge}</span>
        </div>
    `;

    showLink.href = o.show_url || '#';
    toast.classList.remove('hidden');
}

function hideRecSuccessToast() {
    document.getElementById('recSuccessToast')?.classList.add('hidden');
}

async function submitReceivablePayment() {
    hideRecModalErrors();
    const order = getActiveOrder();
    if (!order) return;

    const amount = parseInt(document.getElementById('recPayAmount').value) || 0;
    if (amount <= 0) {
        showRecModalErrors(['Nominal pembayaran harus lebih dari Rp 0.']);
        return;
    }

    const payload = {
        installment_amount: amount,
        method: document.getElementById('recPayMethod').value,
        cash_received: parseInt(document.getElementById('recCashRecv').value) || 0,
        reference: document.getElementById('recPayRef').value.trim(),
        note: document.getElementById('recPayNote').value.trim(),
    };

    const btn = document.getElementById('recSubmitBtn');
    const origText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = 'Menyimpan...';

    try {
        const res = await fetch(order.pay_url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': REC_CSRF,
            },
            body: JSON.stringify(payload),
        });

        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            const errs = [];
            if (data.errors) {
                Object.values(data.errors).forEach(arr => {
                    if (Array.isArray(arr)) arr.forEach(m => errs.push(m));
                });
            }
            if (errs.length === 0) {
                errs.push(data.message || 'Gagal mencatat pembayaran.');
            }
            showRecModalErrors(errs);
            return;
        }

        const grp = getActiveGroup();
        const paidOrder = data.order || {};
        if (grp) {
            const target = grp.orders.find(x => Number(x.id) === Number(order.id));
            if (target) {
                if (paidOrder.due <= 0) {
                    grp.orders = grp.orders.filter(x => Number(x.id) !== Number(order.id));
                } else {
                    target.paid = Number(paidOrder.paid || target.paid);
                    target.due = Number(paidOrder.due || 0);
                }
            }
            grp.count = grp.orders.length;
            grp.total = grp.orders.reduce((acc, x) => acc + Number(x.total || 0), 0);
            grp.paid = grp.orders.reduce((acc, x) => acc + Number(x.paid || 0), 0);
            grp.due = grp.orders.reduce((acc, x) => acc + Number(x.due || 0), 0);

            if (grp.orders.length === 0) {
                REC_GROUPS = REC_GROUPS.filter(x => String(x.key) !== String(grp.key));
            }
        }

        renderReceivableCards();
        prependRecentPayment(data);
        closeReceivableModal();
        showRecSuccessToast(data);
    } catch (e) {
        showRecModalErrors(['Terjadi gangguan koneksi saat mencatat pembayaran. Silakan coba lagi.']);
    } finally {
        btn.disabled = false;
        btn.innerHTML = origText;
    }
}

// === Modal Pilih Nota Tertentu untuk Dicetak ===
function openPickNotaModal() {
    renderPickNotaList();
    const modal = document.getElementById('pickNotaModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';
}

function closePickNotaModal() {
    const modal = document.getElementById('pickNotaModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.style.overflow = '';
}

function togglePickOrder(id) {
    const num = Number(id);
    if (pickNotaCheckedIds.has(num)) {
        pickNotaCheckedIds.delete(num);
    } else {
        pickNotaCheckedIds.add(num);
    }
    updatePickNotaCount();
}

function togglePickGroup(groupKey, checked) {
    const g = REC_GROUPS.find(x => String(x.key) === String(groupKey));
    if (!g) return;
    g.orders.forEach(o => {
        if (checked) {
            pickNotaCheckedIds.add(Number(o.id));
        } else {
            pickNotaCheckedIds.delete(Number(o.id));
        }
    });
    renderPickNotaList();
}

function toggleAllPickNota(checked) {
    if (checked) {
        REC_GROUPS.forEach(g => g.orders.forEach(o => pickNotaCheckedIds.add(Number(o.id))));
    } else {
        pickNotaCheckedIds.clear();
    }
    renderPickNotaList();
}

function updatePickNotaCount() {
    const lbl = document.getElementById('pickNotaCountLbl');
    if (lbl) lbl.textContent = String(pickNotaCheckedIds.size);
}

function renderPickNotaList() {
    const listEl = document.getElementById('pickNotaList');
    if (!listEl) return;
    const q = (document.getElementById('pickNotaSearch')?.value || '').trim().toLowerCase();

    const filteredGroups = REC_GROUPS.map(g => {
        const custMatch = q === '' || g.name.toLowerCase().includes(q);
        const orders = custMatch
            ? g.orders
            : g.orders.filter(o => o.order_no.toLowerCase().includes(q) || (o.title || '').toLowerCase().includes(q));
        return { ...g, orders };
    }).filter(g => g.orders.length > 0);

    if (filteredGroups.length === 0) {
        listEl.innerHTML = '<div class="py-8 text-center text-xs text-slate-500">Tidak ada nota yang cocok.</div>';
        updatePickNotaCount();
        return;
    }

    listEl.innerHTML = filteredGroups.map(g => {
        const allChecked = g.orders.every(o => pickNotaCheckedIds.has(Number(o.id)));
        return `
            <div class="rounded-xl border border-slate-200 p-3 space-y-2 dark:border-[#352725] dark:bg-[#271C1B]">
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2 dark:border-[#352725]">
                    <label class="inline-flex items-center gap-2 text-xs font-extrabold text-slate-900 dark:text-[#F5EFE8] cursor-pointer">
                        <input type="checkbox" ${allChecked ? 'checked' : ''} onchange="togglePickGroup('${recEscape(g.key)}', this.checked)" class="h-4 w-4 rounded accent-[#0E94D4]">
                        <span>${recEscape(g.name)}</span>
                    </label>
                    <span class="font-mono text-xs font-bold text-[#B80C6E] dark:text-[#F472B6]">${recFormatRp(g.due)}</span>
                </div>
                <div class="space-y-1.5 pl-1">
                    ${g.orders.map(o => {
                        const isChecked = pickNotaCheckedIds.has(Number(o.id));
                        return `
                            <label class="flex items-center justify-between gap-2 rounded-lg px-2 py-1.5 text-xs hover:bg-slate-50 dark:hover:bg-[#1E1615] cursor-pointer">
                                <span class="inline-flex items-center gap-2 min-w-0">
                                    <input type="checkbox" ${isChecked ? 'checked' : ''} onchange="togglePickOrder(${o.id})" class="h-3.5 w-3.5 rounded accent-[#0E94D4]">
                                    <span class="font-mono font-bold text-slate-800 dark:text-[#F5EFE8]">${recEscape(o.order_no)}</span>
                                    <span class="truncate text-slate-500 dark:text-[#B8A8A0]">${recEscape(o.title || o.date_label)}</span>
                                </span>
                                <span class="shrink-0 font-mono font-bold text-[#B80C6E] dark:text-[#F472B6]">${recFormatRp(o.due)}</span>
                            </label>
                        `;
                    }).join('')}
                </div>
            </div>
        `;
    }).join('');

    updatePickNotaCount();
}

function submitPickNota(autoprint) {
    if (pickNotaCheckedIds.size === 0) {
        window.sakinahAlert?.({
            title: 'Belum Ada Nota Dipilih',
            message: 'Centang minimal 1 nota terlebih dahulu untuk dicetak.',
            confirmText: 'Oke',
            tone: 'info',
        });
        return;
    }
    window.location.href = buildPrintNotaUrl(Array.from(pickNotaCheckedIds), autoprint);
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        if (!document.getElementById('pickNotaModal')?.classList.contains('hidden')) {
            closePickNotaModal();
        }
        if (!document.getElementById('receivableModal')?.classList.contains('hidden')) {
            closeReceivableModal();
        }
    }
});

document.getElementById('receivableModal')?.addEventListener('click', (e) => {
    if (e.target === e.currentTarget) closeReceivableModal();
});
document.getElementById('pickNotaModal')?.addEventListener('click', (e) => {
    if (e.target === e.currentTarget) closePickNotaModal();
});

document.addEventListener('DOMContentLoaded', () => {
    if (REC_VIEW_MODE === 'cards') {
        renderReceivableCards();
    } else if (REC_AUTOPRINT) {
        setTimeout(() => window.print(), 350);
    }
});
</script>
@endpush
@endsection
