@php
    use App\Models\Order;
    use App\Services\NotaFormatter;
    $offset = method_exists($rows, 'firstItem') ? (($rows->firstItem() ?? 1) - 1) : 0;
@endphp

<div class="overflow-x-auto">
    <table class="w-full text-left text-[11px]">
        <thead class="bg-[#3B2322] text-[10.5px] font-bold tracking-wide text-white">
            <tr>
                <th class="px-1.5 py-2 text-center w-8">No</th>
                <th class="px-2 py-2">No.Order</th>
                <th class="px-2 py-2">Tgl.Order</th>
                <th class="px-2 py-2">Estimasi</th>
                <th class="px-2 py-2">Pelanggan</th>
                <th class="px-2 py-2">NoTelp</th>
                <th class="px-2 py-2 text-right">Jml Total</th>
                <th class="px-2 py-2">Pembayaran</th>
                <th class="px-2 py-2">Status</th>
                <th class="px-2 py-2">Keterangan</th>
                <th class="px-2 py-2 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[#EFE9E0]">
            @forelse ($rows as $idx => $o)
                <tr class="hover:bg-[#FAF7F2]">
                    <td class="px-1.5 py-2 text-center font-mono text-[#6E5C59]">{{ $offset + $idx + 1 }}</td>
                    <td class="px-2 py-2 font-mono font-bold text-[#241414] whitespace-nowrap">
                        <a href="{{ route('orders.show', $o) }}" class="hover:text-[#0E94D4] hover:underline">{{ $o->order_no }}</a>
                    </td>
                    <td class="px-2 py-2 whitespace-nowrap text-[#4B3B38]">{{ NotaFormatter::dateNota($o->order_date) }}</td>
                    <td class="px-2 py-2 whitespace-nowrap text-[#4B3B38]">{{ $o->due_at ? NotaFormatter::dateNota($o->due_at) : '-' }}</td>
                    <td class="px-2 py-2 font-semibold text-[#241414] max-w-[125px]">
                        @if ($o->customer)
                            <a href="{{ route('orders.index', array_merge(request()->query(), ['customer_id' => $o->customer_id, 'page' => null])) }}"
                               title="Saring semua pesanan {{ $o->customer->name }}"
                               class="hover:text-[#0E94D4] hover:underline">
                                {{ $o->customer->name }}
                            </a>
                        @else
                            -
                        @endif
                    </td>
                    <td class="px-2 py-2 font-mono text-[#6E5C59] whitespace-nowrap">
                        @if ($o->contact_phone !== '')
                            <div class="inline-flex items-center gap-1">
                                <span>{{ $o->contact_phone }}</span>
                                @if ($rowWa = NotaFormatter::orderWhatsappUrl($o))
                                    <a href="{{ $rowWa }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       title="WhatsApp {{ $o->customer?->name ?? 'Konsumen' }} ({{ $o->contact_phone }})"
                                       class="inline-flex items-center justify-center rounded-md bg-[#25D366] p-1 text-white hover:bg-[#1EBE5D] transition">
                                        @include('partials.whatsapp-icon', ['class' => 'h-2.5 w-2.5'])
                                    </a>
                                @endif
                            </div>
                        @else
                            -
                        @endif
                    </td>
                    <td class="px-2 py-2 text-right font-mono font-bold text-[#241414] tabular-nums whitespace-nowrap">{{ NotaFormatter::money($o->total) }}</td>
                    <td class="px-2 py-2 whitespace-nowrap">
                        @if ($o->status === 'batal')
                            <span class="rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-[10px] font-bold text-rose-700">Batal</span>
                        @else
                            @php
                                $isLunas = $o->due <= 0 && $o->total > 0;
                                $canTogglePayment = (auth()->user()?->isAdmin() ?? false) || ! $isLunas;
                            @endphp
                            @if ($canTogglePayment)
                                <form method="POST" action="{{ route('orders.payment', $o) }}" class="inline-block">
                                    @csrf
                                    <select name="payment_status"
                                            onchange="this.form.submit()"
                                            aria-label="Status Pembayaran {{ $o->order_no }}"
                                            class="cursor-pointer rounded-md border px-1.5 py-0.5 text-[10.5px] font-bold transition focus:outline-none {{ $isLunas ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-amber-300 bg-amber-50 text-amber-900' }}">
                                        <option value="belum" @selected(! $isLunas)>Belum Lunas</option>
                                        <option value="lunas" @selected($isLunas)>Lunas</option>
                                    </select>
                                </form>
                            @else
                                <span class="inline-flex rounded-md border border-emerald-300 bg-emerald-50 px-1.5 py-0.5 text-[10.5px] font-bold text-emerald-800">Lunas</span>
                            @endif
                            @if ($o->due > 0)
                                <div class="mt-0.5 font-mono text-[9.5px] font-semibold text-[#B80C6E]">
                                    Sisa {{ NotaFormatter::money($o->due) }}
                                </div>
                            @endif
                        @endif
                    </td>
                    <td class="px-2 py-2 whitespace-nowrap">
                        @php
                            $statusSelectClasses = [
                                'order' => 'border-sky-300 bg-sky-50 text-sky-900',
                                'desain' => 'border-indigo-300 bg-indigo-50 text-indigo-900',
                                'produksi' => 'border-pink-300 bg-pink-50 text-[#B80C6E]',
                                'finishing' => 'border-amber-300 bg-amber-50 text-amber-900',
                                'selesai' => 'border-emerald-300 bg-emerald-50 text-emerald-800',
                                'batal' => 'border-rose-300 bg-rose-50 text-rose-800',
                            ];
                        @endphp
                        <form method="POST" action="{{ route('orders.status', $o) }}" class="inline-block">
                            @csrf
                            <input type="hidden" name="actor_name" value="{{ auth()->user()->name ?? 'Admin' }}">
                            <select name="status"
                                    onchange="this.form.submit()"
                                    aria-label="Status Produksi {{ $o->order_no }}"
                                    class="cursor-pointer rounded-md border px-1.5 py-0.5 text-[10.5px] font-bold transition focus:outline-none {{ $statusSelectClasses[$o->status] ?? 'border-[#DDD5CA] bg-white text-[#241414]' }}">
                                @foreach (Order::STATUSES as $stKey => $stLbl)
                                    <option value="{{ $stKey }}" @selected($o->status === $stKey)>{{ $stLbl }}</option>
                                @endforeach
                            </select>
                        </form>
                    </td>
                    <td class="px-2 py-2 text-[#5C4B48] max-w-[140px] truncate" title="{{ $o->status_note ?: Order::defaultStatusNote($o->status) }}">{{ $o->status_note ?: Order::defaultStatusNote($o->status) }}</td>
                    <td class="px-2 py-2 text-right whitespace-nowrap">
                        <div class="inline-flex items-center gap-1">
                            <a href="{{ route('orders.show', $o) }}" class="rounded border border-[#DDD5CA] bg-white px-1.5 py-0.5 text-[10.5px] font-semibold text-[#3B2322] hover:bg-[#FAF7F2]">Nota</a>
                            <a href="{{ route('orders.surat-jalan', $o) }}" class="rounded border border-sky-200 bg-sky-50 px-1.5 py-0.5 text-[10.5px] font-semibold text-[#0E82C4] hover:bg-sky-100">SJ</a>
                            @if (auth()->user()?->isAdmin())
                                <a href="{{ route('orders.edit', $o) }}" class="rounded border border-[#DDD5CA] bg-white px-1.5 py-0.5 text-[10.5px] font-semibold text-[#0E94D4] hover:bg-sky-50">Edit</a>
                                <form method="POST"
                                      action="{{ route('orders.destroy', $o) }}"
                                      class="inline"
                                      data-confirm="Order beserta seluruh rincian item dan riwayatnya akan dihapus permanen."
                                      data-confirm-title="Hapus Pesanan?"
                                      data-confirm-label="Nomor Order"
                                      data-confirm-detail="{{ $o->order_no }} · {{ $o->customer?->name ?? '-' }}"
                                      data-confirm-button="Ya, Hapus Order"
                                      data-confirm-tone="danger">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded border border-rose-200 bg-white px-1.5 py-0.5 text-[10.5px] font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="px-4 py-10 text-center text-[#6E5C59]">Belum ada data pesanan yang cocok.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
