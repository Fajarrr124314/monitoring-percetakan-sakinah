@php
    $badgeMap = [
        'order' => ['Order', 'bg-sky-50 text-sky-800 border-sky-200'],
        'desain' => ['Desain', 'bg-indigo-50 text-indigo-800 border-indigo-200'],
        'produksi' => ['Produksi', 'bg-pink-50 text-[#B80C6E] border-pink-200'],
        'finishing' => ['Finishing', 'bg-amber-50 text-amber-800 border-amber-200'],
        'selesai' => ['Selesai', 'bg-emerald-50 text-emerald-800 border-emerald-200'],
        'batal' => ['Batal', 'bg-rose-50 text-rose-800 border-rose-200'],
    ];
    [$label, $cls] = $badgeMap[$status] ?? [ucfirst($status), 'bg-slate-100 text-slate-700 border-slate-200'];
@endphp
<span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $cls }}">{{ $label }}</span>
