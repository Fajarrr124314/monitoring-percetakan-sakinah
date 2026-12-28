@extends('layouts.app')

@section('title', 'Arsip Print Nota — ' . $periodLabel)
@section('heading', 'Arsip Print Nota')
@section('subheading', $periodLabel . ' (' . $start . ' s/d ' . $end . ')')

@section('content')
<div class="no-print mx-auto mb-5 flex max-w-[920px] flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
    <div>
        <div class="text-sm font-extrabold text-slate-900">Arsip Print Nota: {{ $periodLabel }}</div>
        <div class="text-xs text-slate-500">
            @if (method_exists($orders, 'total'))
                Menampilkan {{ $orders->firstItem() ?? 0 }}–{{ $orders->lastItem() ?? 0 }} dari {{ $orders->total() }} order
            @else
                {{ $orders->count() }} order
            @endif
            · {{ count($sheets) }} lembar nota halaman ini ({{ $start }} s/d {{ $end }}{{ $q !== '' ? ' · Filter: "' . $q . '"' : '' }})
        </div>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <button type="button" onclick="window.print()" class="btn-sakinah text-xs">
            Print Halaman Ini ({{ count($sheets) }} Lembar)
        </button>
        <a href="{{ route('reports.index', $selectedMonth !== '' ? ['month' => $selectedMonth] : ['start' => $start, 'end' => $end]) }}" class="btn-paper text-xs">
            Kembali ke Laporan
        </a>
    </div>
</div>

@if (method_exists($orders, 'hasPages') && $orders->hasPages())
    <div class="no-print mx-auto mb-4 max-w-[920px] rounded-xl border border-slate-200 bg-white px-4 py-2.5 shadow-sm">
        {{ $orders->links() }}
    </div>
@endif

@if (count($sheets) > 0)
    @include('partials.nota-sheets', ['pages' => $sheets, 'settings' => $settings, 'logoDataUri' => $logoDataUri ?? $settings->logoPublicUrl()])
@else
    <div class="mx-auto max-w-[600px] rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
        Tidak ada nota yang ditemukan pada periode / filter ini.
    </div>
@endif

@if (method_exists($orders, 'hasPages') && $orders->hasPages())
    <div class="no-print mx-auto mt-4 max-w-[920px] rounded-xl border border-slate-200 bg-white px-4 py-2.5 shadow-sm">
        {{ $orders->links() }}
    </div>
@endif
@endsection
