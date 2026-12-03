@php
    use App\Services\NotaFormatter;
    $late = $o->status !== 'selesai' && $o->due_at && $o->due_at->isPast();
    $todayDue = $o->status !== 'selesai' && $o->due_at && $o->due_at->isToday() && !$late;
    $next = $nextMap[$o->status] ?? null;
    $waUrl = NotaFormatter::orderWhatsappUrl($o, $businessName ?? null);
@endphp

<div class="rounded-xl border {{ $late ? 'border-rose-300 bg-rose-50/40' : 'border-[#E6DFD5] bg-white' }} p-3 shadow-2xs space-y-2">
    <div class="flex items-center justify-between gap-2">
        <a href="{{ route('orders.show', $o) }}" class="font-mono text-xs font-extrabold text-[#3B2322] hover:text-[#0E94D4] hover:underline">
            {{ $o->order_no }}
        </a>
        @if ($o->due_at)
            <span class="rounded px-1.5 py-0.5 text-[10px] font-bold {{ $late ? 'bg-rose-600 text-white' : ($todayDue ? 'bg-amber-100 text-amber-900' : 'bg-[#F3EFE8] text-[#5C4B48]') }}">
                {{ $o->due_at->format('d M H:i') }}
            </span>
        @endif
    </div>

    <div>
        <div class="flex flex-wrap items-center justify-between gap-1">
            <span class="text-xs font-bold text-[#241414]">{{ $o->customer?->name ?? '-' }}</span>
            @if (!empty($showStatusBadge))
                @include('partials.status-badge', ['status' => $o->status])
            @endif
        </div>
        @if ($o->contact_phone !== '')
            <div class="text-[10px] font-mono text-[#6E5C59]">{{ $o->contact_phone }}</div>
        @endif
        @if ($o->title)
            <div class="text-[11px] font-medium text-[#5C4B48] truncate">{{ $o->title }}</div>
        @endif
        <div class="mt-1 flex flex-wrap items-center justify-between gap-1 text-[10px] text-[#6E5C59]">
            <span>{{ $o->items->count() }} item · {{ NotaFormatter::rupiah($o->total) }}</span>
            @if ($o->due <= 0 && $o->total > 0)
                <span class="rounded bg-emerald-50 px-1.5 py-0.5 font-bold text-emerald-700">Lunas</span>
            @else
                <span class="rounded bg-amber-50 px-1.5 py-0.5 font-bold text-amber-800">Belum Lunas</span>
            @endif
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-1.5 border-t border-[#F1ECE4] pt-2">
        <div class="flex items-center gap-2">
            <a href="{{ route('orders.show', $o) }}#nota" class="text-[11px] font-bold text-[#0E94D4] hover:underline">Nota</a>
            @if ($waUrl)
                <a href="{{ $waUrl }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   title="{{ $o->status === 'selesai' ? 'Hubungi via WhatsApp bahwa pesanan sudah selesai' : 'WhatsApp pelanggan (' . $o->contact_phone . ')' }}"
                   class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-[10px] font-bold transition {{ $o->status === 'selesai' ? 'bg-[#25D366] text-white shadow-2xs hover:bg-[#1EBE5D]' : 'border border-emerald-300 bg-emerald-50 text-emerald-700 hover:bg-[#25D366] hover:text-white hover:border-[#25D366]' }}">
                    @include('partials.whatsapp-icon', ['class' => 'h-3 w-3 shrink-0'])
                    <span>{{ $o->status === 'selesai' ? 'WA Selesai' : 'WA' }}</span>
                </a>
            @endif
        </div>
        @if ($next)
            <form method="POST" action="{{ route('orders.status', $o) }}">
                @csrf
                <input type="hidden" name="status" value="{{ $next }}">
                <input type="hidden" name="note" value="Update status order">
                <button type="submit" class="rounded-lg bg-[#3B2322] px-2.5 py-1 text-[10px] font-bold text-white hover:bg-[#241414] cursor-pointer">
                    Lanjut &rarr; {{ $stages[$next] }}
                </button>
            </form>
        @endif
    </div>
</div>
