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

        <div class="border-t border-[#EFE9E0] pt-4 space-y-4">
            <div>
                <h3 class="text-sm font-bold text-[#241414]">Pengaturan Tata Letak, Font &amp; Continuous Form</h3>
                <p class="text-[11px] text-[#6E5C59]">Sesuaikan jenis font, spasi huruf (agar tidak berdempetan saat print dot-matrix/continuous form), margin geser, dan bagian nota yang dicetak.</p>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div>
                    <label class="sakinah-label">Jenis Font Cetak</label>
                    <select name="nota_font_family" class="sakinah-input">
                        <option value="courier" @selected(($notaConfig['font_family'] ?? 'courier') === 'courier')>Dot-Matrix Monospace (Courier — Rapi Continuous Form)</option>
                        <option value="sans" @selected(($notaConfig['font_family'] ?? '') === 'sans')>Sans-Serif (Arial / Helvetica)</option>
                        <option value="serif" @selected(($notaConfig['font_family'] ?? '') === 'serif')>Serif (Times New Roman)</option>
                    </select>
                </div>
                <div>
                    <label class="sakinah-label">Jarak Antar Huruf (pt)</label>
                    <input type="number" step="0.05" min="0" max="2" name="nota_letter_spacing" value="{{ old('nota_letter_spacing', $notaConfig['letter_spacing']) }}" class="sakinah-input font-mono">
                </div>
                <div>
                    <label class="sakinah-label">Skala Ukuran Font (0.8–1.25)</label>
                    <input type="number" step="0.05" min="0.8" max="1.25" name="nota_font_scale" value="{{ old('nota_font_scale', $notaConfig['font_scale']) }}" class="sakinah-input font-mono">
                </div>
                <div>
                    <label class="sakinah-label">Tinggi Baris (Line Height)</label>
                    <input type="number" step="0.05" min="1" max="1.8" name="nota_line_height" value="{{ old('nota_line_height', $notaConfig['line_height']) }}" class="sakinah-input font-mono">
                </div>
                <div>
                    <label class="sakinah-label">Geser Kiri/Kanan (pt)</label>
                    <input type="number" min="-45" max="45" name="nota_offset_x_pt" value="{{ old('nota_offset_x_pt', $notaConfig['offset_x_pt']) }}" class="sakinah-input font-mono">
                </div>
                <div>
                    <label class="sakinah-label">Geser Atas/Bawah (pt)</label>
                    <input type="number" min="-45" max="45" name="nota_offset_y_pt" value="{{ old('nota_offset_y_pt', $notaConfig['offset_y_pt']) }}" class="sakinah-input font-mono">
                </div>
                <div>
                    <label class="sakinah-label">Orientasi Pratinjau Default</label>
                    <select name="nota_default_orientation" class="sakinah-input">
                        <option value="landscape" @selected(($notaConfig['default_orientation'] ?? 'landscape') === 'landscape')>Landscape (Continuous Form 9.5 &times; 5.5&quot;)</option>
                        <option value="portrait" @selected(($notaConfig['default_orientation'] ?? '') === 'portrait')>Portrait (A4 Fit)</option>
                    </select>
                </div>
                <div>
                    <label class="sakinah-label">Judul Dokumen Nota</label>
                    <input type="text" name="nota_doc_title" value="{{ old('nota_doc_title', $notaConfig['doc_title']) }}" placeholder="Faktur" class="sakinah-input">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="sakinah-label">TTD Kiri</label>
                        <input type="text" name="nota_signature_left" value="{{ old('nota_signature_left', $notaConfig['signature_left']) }}" placeholder="Petugas" class="sakinah-input">
                    </div>
                    <div>
                        <label class="sakinah-label">TTD Kanan</label>
                        <input type="text" name="nota_signature_right" value="{{ old('nota_signature_right', $notaConfig['signature_right']) }}" placeholder="Penerima" class="sakinah-input">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2.5 rounded-xl border border-[#EFE9E0] bg-[#FAF7F2] p-3.5 text-xs sm:grid-cols-3">
                <label class="inline-flex items-center gap-2 font-semibold text-[#3B2322] cursor-pointer">
                    <input type="checkbox" name="nota_show_header_kop" value="1" @checked($notaConfig['show_header_kop']) class="rounded border-[#DDD5CA]">
                    <span>Tampilkan Kop Usaha</span>
                </label>
                <label class="inline-flex items-center gap-2 font-semibold text-[#3B2322] cursor-pointer">
                    <input type="checkbox" name="nota_show_logo" value="1" @checked($notaConfig['show_logo']) class="rounded border-[#DDD5CA]">
                    <span>Tampilkan Logo</span>
                </label>
                <label class="inline-flex items-center gap-2 font-semibold text-[#3B2322] cursor-pointer">
                    <input type="checkbox" name="nota_show_tagline" value="1" @checked($notaConfig['show_tagline']) class="rounded border-[#DDD5CA]">
                    <span>Tampilkan Tagline</span>
                </label>
                <label class="inline-flex items-center gap-2 font-semibold text-[#3B2322] cursor-pointer">
                    <input type="checkbox" name="nota_show_customer_address" value="1" @checked($notaConfig['show_customer_address']) class="rounded border-[#DDD5CA]">
                    <span>Alamat Pelanggan</span>
                </label>
                <label class="inline-flex items-center gap-2 font-semibold text-[#3B2322] cursor-pointer">
                    <input type="checkbox" name="nota_show_terbilang" value="1" @checked($notaConfig['show_terbilang']) class="rounded border-[#DDD5CA]">
                    <span>Huruf Terbilang</span>
                </label>
                <label class="inline-flex items-center gap-2 font-semibold text-[#3B2322] cursor-pointer">
                    <input type="checkbox" name="nota_show_signatures" value="1" @checked($notaConfig['show_signatures']) class="rounded border-[#DDD5CA]">
                    <span>Kolom Tanda Tangan</span>
                </label>
                <label class="inline-flex items-center gap-2 font-semibold text-[#3B2322] cursor-pointer sm:col-span-3">
                    <input type="checkbox" name="nota_show_footer_notes" value="1" @checked($notaConfig['show_footer_notes']) class="rounded border-[#DDD5CA]">
                    <span>Tampilkan Catatan Bawah &amp; Rekening</span>
                </label>
            </div>
        </div>

        <button type="submit" class="btn-espresso">Simpan Pengaturan Nota &amp; Tata Letak</button>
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

@if (!empty($previewPages))
    <div class="mt-6 sakinah-card p-5 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-[#241414]">Pratinjau Nota Saat Ini ({{ $sampleOrder?->order_no }})</h2>
                <p class="text-[11px] text-[#6E5C59]">Simpan pengaturan di atas lalu lihat hasilnya di sini atau cetak langsung untuk mengetes jarak huruf pada kertas continuous form.</p>
            </div>
            <a href="{{ route('orders.show', $sampleOrder) }}" class="btn-paper text-xs">Buka Nota Lengkap &rarr;</a>
        </div>
        @include('partials.nota-sheets', ['pages' => $previewPages, 'logoDataUri' => $logoDataUri, 'settings' => $settings])
    </div>
@endif
@endsection
