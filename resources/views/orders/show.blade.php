@php
    use App\Models\Order;
    use App\Services\NotaFormatter;
@endphp
@extends('layouts.app')

@section('title', "Nota {$order->order_no}")
@section('heading', "Detail & Nota {$order->order_no}")
@section('subheading', ($order->customer?->name ?? '-') . ' · Dibuat ' . NotaFormatter::dateNota($order->order_date))

@section('content')
<div class="space-y-5">
    {{-- Action Bar --}}
    <div class="no-print sakinah-card p-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('orders.index') }}" class="btn-paper">&larr; Daftar Pesanan</a>
            @include('partials.status-badge', ['status' => $order->status])
            @if ($order->due <= 0 && $order->total > 0)
                <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">LUNAS</span>
            @else
                <span class="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                    Sisa: {{ NotaFormatter::rupiah($order->due) }}
                </span>
            @endif
        </div>

        @php
            $ttdActive = $withTtd ?? (bool) ($settings->notaConfig()['show_digital_signatures'] ?? true);
            $ttdParam = ['ttd' => $ttdActive ? '1' : '0'];
            $hasSigImage = $settings->signaturePath('left') || $settings->signaturePath('right');
        @endphp
        <div class="flex flex-wrap items-center gap-2">
            @if ($hasSigImage)
                <a href="{{ route('orders.show', ['order' => $order, 'ttd' => $ttdActive ? '0' : '1']) }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-2 text-xs font-bold transition {{ $ttdActive ? 'border-[#0E94D4] bg-sky-50 text-[#0E82C4]' : 'border-[#DDD5CA] bg-white text-[#6E5C59]' }}"
                   title="Klik untuk menyalakan / mematikan TTD Digital pada nota, PDF, dan LX-310 ini">
                    <span>{{ $ttdActive ? '✓ Sertakan TTD' : 'Tanpa TTD' }}</span>
                </a>
            @endif
            @if ($orderWa = NotaFormatter::orderWhatsappUrl($order, $settings))
                <a href="{{ $orderWa }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-[#25D366] px-3 py-2 text-xs font-bold text-white shadow-2xs hover:bg-[#1EBE5D] transition">
                    @include('partials.whatsapp-icon', ['class' => 'h-3.5 w-3.5'])
                    <span>{{ $order->status === 'selesai' ? 'WA Pesanan Selesai' : 'WhatsApp Konsumen' }}</span>
                </a>
            @endif
            @if (auth()->user()?->isAdmin())
                <a href="{{ route('orders.edit', $order) }}" class="btn-paper">Edit Order</a>
            @endif
            <button type="button" onclick="window.print()" class="btn-espresso">Cetak Browser (Print)</button>
            <a href="{{ route('orders.raw-preview', array_merge(['order' => $order], $ttdParam)) }}" target="_blank" rel="noopener" class="btn-sakinah" title="Buka tab pratinjau logo 1-bit & teks 80 kolom lalu cetak lewat QZ Tray">
                Cetak RAW LX-310 (QZ Tray)
            </a>
            <button type="button" onclick="DotMatrixPrint.printViaQz('{{ route('orders.raw-escp', array_merge(['order' => $order], $ttdParam)) }}', this)" class="btn-paper" title="Langsung kirim ESC/P ke Epson LX-310 lewat QZ Tray tanpa buka tab pratinjau">
                Cetak Langsung QZ
            </button>
            <button type="button" onclick="DotMatrixPrint.openPreviewModal('{{ route('orders.raw-escp', array_merge(['order' => $order], $ttdParam)) }}')" class="btn-paper" title="Lihat pratinjau modal atau unduh file .prn">
                Unduh .PRN
            </button>
            <form method="POST" action="{{ route('orders.raw-windows', array_merge(['order' => $order], $ttdParam)) }}" class="inline">
                @csrf
                <button type="submit" class="btn-paper" title="Kirim ESC/P langsung ke share printer Windows ({{ $settings->notaConfig()['dotmatrix_printer_name'] }})">
                    Kirim Share Windows
                </button>
            </form>
            <a href="{{ route('orders.surat-jalan', array_merge(['order' => $order], $ttdParam)) }}" class="btn-paper">Surat Jalan</a>
            <a href="{{ route('orders.pdf', array_merge(['order' => $order, 'orientation' => 'landscape'], $ttdParam)) }}" target="_blank" class="btn-cyan">PDF Landscape</a>
            <a href="{{ route('orders.pdf', array_merge(['order' => $order, 'orientation' => 'portrait'], $ttdParam)) }}" target="_blank" class="btn-magenta">PDF Portrait A4</a>
        </div>
    </div>

    {{-- Kontrol Produksi & Pembayaran --}}
    <div class="no-print grid grid-cols-1 gap-5 lg:grid-cols-3">
        {{-- Update Status Produksi --}}
        <div class="sakinah-card p-4 space-y-3">
            <h2 class="text-xs font-bold uppercase tracking-wider text-[#5C4B48]">Update Status Produksi</h2>
            <form method="POST" action="{{ route('orders.status', $order) }}" class="space-y-2.5">
                @csrf
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="sakinah-label">Tahap Baru</label>
                        <select name="status" class="sakinah-input">
                            @foreach (Order::STATUSES as $k => $lbl)
                                <option value="{{ $k }}" @selected($order->status === $k)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="sakinah-label">Petugas</label>
                        <input type="text" name="actor_name" value="Admin" class="sakinah-input">
                    </div>
                </div>
                <div>
                    <label class="sakinah-label">Keterangan (tampil di tabel &amp; Excel)</label>
                    <input type="text" name="note" placeholder="Contoh: Update status order / Naik mesin 3.2m" class="sakinah-input">
                </div>
                <button type="submit" class="btn-espresso w-full">Simpan Status</button>
            </form>
        </div>

        {{-- Pembayaran --}}
        <div class="sakinah-card p-4 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-bold uppercase tracking-wider text-[#5C4B48]">Pembayaran &amp; Pelunasan</h2>
                @if ($order->status !== 'batal' && $order->due > 0)
                    <form method="POST"
                          action="{{ route('orders.payment', $order) }}"
                          data-confirm="Catat pelunasan penuh secara tunai untuk pesanan ini?"
                          data-confirm-title="Tandai Order Lunas?"
                          data-confirm-label="Sisa Tagihan"
                          data-confirm-detail="{{ $order->order_no }} · {{ NotaFormatter::rupiah($order->due) }}"
                          data-confirm-button="Ya, Tandai Lunas"
                          data-confirm-tone="success">
                        @csrf
                        <input type="hidden" name="quick_settle" value="1">
                        <button type="submit" class="rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-emerald-700 cursor-pointer">
                            Tandai Lunas
                        </button>
                    </form>
                @endif
            </div>
            @if ($order->status === 'batal')
                <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-semibold text-rose-800">
                    Order berstatus <strong>Batal</strong>. Pencatatan atau pelunasan pembayaran dinonaktifkan.
                </div>
            @elseif (auth()->user()?->isAdmin())
                <form method="POST" action="{{ route('orders.payment', $order) }}" class="space-y-2.5">
                    @csrf
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="sakinah-label">Uang Muka / DP</label>
                            <input type="number" min="0" name="down_payment" value="{{ $order->down_payment }}" class="sakinah-input font-mono">
                        </div>
                        <div>
                            <label class="sakinah-label">Tunai</label>
                            <input type="number" min="0" name="cash_paid" id="showCashPaid" value="{{ $order->cash_paid }}" oninput="calcShowChange()" class="sakinah-input font-mono">
                        </div>
                        <div>
                            <label class="sakinah-label">Non Tunai</label>
                            <input type="number" min="0" name="noncash_paid" value="{{ $order->noncash_paid }}" class="sakinah-input font-mono">
                        </div>
                        <div>
                            <label class="sakinah-label">Ref</label>
                            <input type="text" name="payment_ref" value="{{ $order->payment_ref }}" class="sakinah-input">
                        </div>
                    </div>
                    <div class="rounded-lg border border-[#E6DFD5] bg-[#FAF7F2] px-2.5 py-2 space-y-1">
                        <div class="flex items-center justify-between gap-2 text-[11px]">
                            <span class="font-bold text-[#5C4B48]">Hitung Kembalian Tunai</span>
                            <span id="showCashChange" class="font-mono font-extrabold text-emerald-700">Rp 0</span>
                        </div>
                        <input type="number" min="0" id="showCashReceived" placeholder="Uang tunai diterima dari pelanggan..." oninput="calcShowChange()" class="sakinah-input font-mono text-xs">
                    </div>
                    <button type="submit" class="btn-paper w-full">Update Pembayaran</button>
                </form>
            @else
                <div class="space-y-2 text-xs">
                    <div class="grid grid-cols-2 gap-2 rounded-lg border border-[#E6DFD5] bg-[#FAF7F2] p-2.5">
                        <div>
                            <div class="text-[10px] font-bold uppercase text-[#6E5C59]">Total Tagihan</div>
                            <div class="font-mono font-bold text-[#241414]">{{ NotaFormatter::rupiah($order->total) }}</div>
                        </div>
                        <div>
                            <div class="text-[10px] font-bold uppercase text-[#6E5C59]">Sudah Dibayar</div>
                            <div class="font-mono font-bold text-emerald-700">{{ NotaFormatter::rupiah($order->paid) }}</div>
                        </div>
                    </div>
                    @if ($order->due > 0)
                        <div class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] font-semibold text-amber-900">
                            Sisa tagihan: <span class="font-mono font-bold">{{ NotaFormatter::rupiah($order->due) }}</span>. Klik <strong>Tandai Lunas</strong> di atas saat pelanggan melunasi.
                        </div>
                    @else
                        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] font-semibold text-emerald-800">
                            Pesanan sudah lunas ({{ $order->payment_ref ?: 'Tunai' }}). Koreksi nominal pembayaran hanya dapat dilakukan Admin.
                        </div>
                    @endif
                </div>
            @endif
        </div>

        {{-- Riwayat Timeline & Profit --}}
        <div class="sakinah-card p-4 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-bold uppercase tracking-wider text-[#5C4B48]">Riwayat Order</h2>
                @if (auth()->user()?->isAdmin())
                    <span class="font-mono text-xs font-bold text-emerald-700">Laba: {{ NotaFormatter::rupiah($order->estimated_profit) }}</span>
                @endif
            </div>
            <div class="max-h-40 space-y-2 overflow-y-auto pr-1 text-xs">
                @forelse ($order->logs as $log)
                    <div class="border-l-2 border-[#0E94D4] pl-2.5">
                        <div class="font-semibold text-[#241414]">{{ $log->note }}</div>
                        <div class="text-[10px] text-[#6E5C59]">{{ $log->actor_name }} · {{ $log->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }}</div>
                    </div>
                @empty
                    <div class="text-[#6E5C59]">Belum ada log.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Nota Continuous Form --}}
    <div id="nota">
        @include('partials.nota-sheets', ['pages' => $pages, 'logoDataUri' => $logoDataUri])
    </div>
</div>

@push('scripts')
<script defer src="{{ asset('js/qz-tray.js') }}"></script>
<script defer src="{{ asset('js/dotmatrix-qz.js') }}?v={{ filemtime(public_path('js/dotmatrix-qz.js')) }}"></script>
<script>
function calcShowChange() {
    const paid = parseInt(document.getElementById('showCashPaid')?.value) || 0;
    const recv = parseInt(document.getElementById('showCashReceived')?.value) || 0;
    const lbl = document.getElementById('showCashChange');
    if (lbl) {
        lbl.textContent = 'Rp ' + Math.max(0, recv - paid).toLocaleString('id-ID');
    }
}
</script>
@endpush
@endsection
