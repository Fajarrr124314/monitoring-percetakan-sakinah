@extends('layouts.app')

@section('title', 'Pengaturan Nota & Usaha')
@section('heading', 'Pengaturan Nota & Logo Usaha')
@section('subheading', 'Data kop nota, rekening pembayaran, prefix nomor order & upload logo nota (PNG/JPG)')

@section('content')
<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    {{-- Form Kop & Pengaturan Nota --}}
    <form method="POST" action="{{ route('settings.update') }}" class="sakinah-card p-5 lg:col-span-2 space-y-4">
        @csrf
        <h2 class="text-sm font-bold text-[#241414] border-b border-[#EFE9E0] pb-2">Identitas Kop &amp; Kaki Nota</h2>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
                <label class="sakinah-label">Nama Usaha (Kop Nota)</label>
                <input type="text" name="business_name" value="{{ old('business_name', $settings->business_name) }}" required class="sakinah-input">
            </div>
            <div>
                <label class="sakinah-label">Tagline (Di bawah logo)</label>
                <input type="text" name="tagline" value="{{ old('tagline', $settings->tagline) }}" class="sakinah-input">
            </div>
            <div class="sm:col-span-2">
                <label class="sakinah-label">Alamat Usaha</label>
                <input type="text" name="address" value="{{ old('address', $settings->address) }}" class="sakinah-input">
            </div>
            <div>
                <label class="sakinah-label">Telepon</label>
                <input type="text" name="phone" value="{{ old('phone', $settings->phone) }}" class="sakinah-input">
            </div>
            <div>
                <label class="sakinah-label">Email</label>
                <input type="text" name="email" value="{{ old('email', $settings->email) }}" class="sakinah-input">
            </div>
            <div>
                <label class="sakinah-label">Prefix Nomor Order (cth: SO / TJ)</label>
                <input type="text" name="order_prefix" value="{{ old('order_prefix', $settings->order_prefix) }}" required class="sakinah-input font-mono uppercase">
            </div>
            <div>
                <label class="sakinah-label">PPN Bawaan (%)</label>
                <input type="number" step="0.01" min="0" max="100" name="default_tax_percent" value="{{ old('default_tax_percent', $settings->default_tax_percent) }}" required class="sakinah-input font-mono">
            </div>
            <div class="sm:col-span-2">
                <label class="sakinah-label">Catatan Bawah (Garansi/Komplain)</label>
                <textarea name="footer_note" rows="2" class="sakinah-input">{{ old('footer_note', $settings->footer_note) }}</textarea>
            </div>
            <div class="sm:col-span-2">
                <label class="sakinah-label">Catatan Terima Kasih &amp; No. Rekening</label>
                <textarea name="thanks_note" rows="2" class="sakinah-input">{{ old('thanks_note', $settings->thanks_note) }}</textarea>
            </div>
        </div>
        <button type="submit" class="btn-espresso">Simpan Pengaturan Nota</button>
    </form>

    {{-- Upload Logo Nota (Choose File) --}}
    <div class="sakinah-card p-5 space-y-4">
        <h2 class="text-sm font-bold text-[#241414] border-b border-[#EFE9E0] pb-2">Logo Nota (Choose File)</h2>
        <div>
            <div class="mb-1 text-[11px] font-semibold text-[#6E5C59]">
                {{ $settings->logo_path ? 'Logo saat ini (hasil upload)' : 'Logo saat ini (bawaan Percetakan Sakinah)' }}
            </div>
            <div class="keep-light-logo flex h-28 w-full max-w-52 items-center justify-start rounded-xl border border-dashed border-[#D9D0C4] bg-white p-2">
                <img id="logoPreviewImg" src="{{ $logoUrl }}" alt="Logo Nota" class="h-full w-full object-contain object-left">
            </div>
        </div>

        <form method="POST" action="{{ route('settings.logo') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <div>
                <label class="sakinah-label">Pilih File Logo (PNG / JPG, maks 1 MB)</label>
                <input type="file" name="logo" accept="image/png,image/jpeg" required
                       onchange="if(this.files[0]) document.getElementById('logoPreviewImg').src = URL.createObjectURL(this.files[0]);"
                       class="block w-full text-xs text-[#5C4B48] file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-[#F3EFE8] file:px-3 file:py-2 file:font-semibold file:text-[#3B2322] hover:file:bg-[#E6DFD5]">
            </div>
            <button type="submit" class="btn-cyan w-full">Simpan Logo Baru</button>
        </form>

        @if ($settings->logo_path)
            <form method="POST"
                  action="{{ route('settings.logo.reset') }}"
                  data-confirm="Logo hasil upload akan dihapus dan nota akan kembali menggunakan logo bawaan Percetakan Sakinah."
                  data-confirm-title="Kembalikan Logo Bawaan?"
                  data-confirm-button="Ya, Kembalikan"
                  data-confirm-tone="warning">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-paper w-full text-xs">Kembalikan ke Logo Bawaan</button>
            </form>
        @endif
    </div>
</div>
@endsection
