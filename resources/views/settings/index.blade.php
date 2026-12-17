@extends('layouts.app')

@section('title', 'Pengaturan Nota & Usaha')
@section('heading', 'Pengaturan Nota & Logo Usaha')
@section('subheading', 'Data kop nota, rekening pembayaran, prefix nomor order & upload logo nota (PNG/JPG)')

@section('content')
<div class="grid grid-cols-1 gap-6 xl:grid-cols-12 items-start">
    {{-- KOLOM KIRI: Form Pengaturan & Upload Logo --}}
    <div class="xl:col-span-5 space-y-6">
    <form method="POST" action="{{ route('settings.update') }}" class="sakinah-card p-5 space-y-4">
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
                <h3 class="text-sm font-bold text-[#241414]">Pengaturan Tata Letak, Font &amp; Posisi (Stick + Input Manual)</h3>
                <p class="text-[11px] text-[#6E5C59]">Geser stick atau ketik angka langsung di kotak kanan untuk melihat perubahan live di pratinjau sebelah kanan.</p>
            </div>

            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="sakinah-label">Jenis Font Cetak</label>
                    <select id="cfgFontFamily" name="nota_font_family" onchange="applyLiveNotaPreview()" class="sakinah-input">
                        <option value="sans" @selected(($notaConfig['font_family'] ?? 'sans') === 'sans')>Arial / Helvetica (Jelas &amp; Rapi)</option>
                        <option value="courier" @selected(($notaConfig['font_family'] ?? '') === 'courier')>Dot-Matrix Monospace (Courier)</option>
                        <option value="serif" @selected(($notaConfig['font_family'] ?? '') === 'serif')>Serif (Times New Roman)</option>
                    </select>
                </div>

                @php
                    $sliders = [
                        ['id' => 'cfgLetterSpacing', 'numId' => 'numLetterSpacing', 'name' => 'nota_letter_spacing', 'label' => 'Jarak Huruf (pt)', 'min' => -0.5, 'max' => 2, 'step' => 0.05, 'val' => old('nota_letter_spacing', $notaConfig['letter_spacing']), 'accent' => '#0E94D4'],
                        ['id' => 'cfgFontScale', 'numId' => 'numFontScale', 'name' => 'nota_font_scale', 'label' => 'Skala Font (0.8 - 1.25)', 'min' => 0.8, 'max' => 1.25, 'step' => 0.05, 'val' => old('nota_font_scale', $notaConfig['font_scale']), 'accent' => '#B80C6E'],
                        ['id' => 'cfgLineHeight', 'numId' => 'numLineHeight', 'name' => 'nota_line_height', 'label' => 'Tinggi Baris', 'min' => 1, 'max' => 1.8, 'step' => 0.05, 'val' => old('nota_line_height', $notaConfig['line_height']), 'accent' => '#0E94D4'],
                        ['id' => 'cfgOffsetX', 'numId' => 'numOffsetX', 'name' => 'nota_offset_x_pt', 'label' => 'Geser Semua Kiri/Kanan (pt)', 'min' => -45, 'max' => 45, 'step' => 1, 'val' => old('nota_offset_x_pt', $notaConfig['offset_x_pt']), 'accent' => '#3B2322'],
                        ['id' => 'cfgOffsetY', 'numId' => 'numOffsetY', 'name' => 'nota_offset_y_pt', 'label' => 'Geser Semua Atas/Bawah (pt)', 'min' => -45, 'max' => 45, 'step' => 1, 'val' => old('nota_offset_y_pt', $notaConfig['offset_y_pt']), 'accent' => '#3B2322'],
                        ['id' => 'cfgLogoOffsetX', 'numId' => 'numLogoOffsetX', 'name' => 'nota_logo_offset_x_pt', 'label' => 'Geser Logo Kiri/Kanan (pt)', 'min' => -80, 'max' => 80, 'step' => 1, 'val' => old('nota_logo_offset_x_pt', $notaConfig['logo_offset_x_pt']), 'accent' => '#0E82C4'],
                        ['id' => 'cfgLogoOffsetY', 'numId' => 'numLogoOffsetY', 'name' => 'nota_logo_offset_y_pt', 'label' => 'Geser Logo Atas/Bawah (pt)', 'min' => -80, 'max' => 80, 'step' => 1, 'val' => old('nota_logo_offset_y_pt', $notaConfig['logo_offset_y_pt']), 'accent' => '#0E82C4'],
                        ['id' => 'cfgHeaderOffsetX', 'numId' => 'numHeaderOffsetX', 'name' => 'nota_header_offset_x_pt', 'label' => 'Geser Header/Kop Kiri/Kanan (pt)', 'min' => -80, 'max' => 80, 'step' => 1, 'val' => old('nota_header_offset_x_pt', $notaConfig['header_offset_x_pt']), 'accent' => '#B80C6E'],
                        ['id' => 'cfgHeaderOffsetY', 'numId' => 'numHeaderOffsetY', 'name' => 'nota_header_offset_y_pt', 'label' => 'Geser Header/Kop Atas/Bawah (pt)', 'min' => -80, 'max' => 80, 'step' => 1, 'val' => old('nota_header_offset_y_pt', $notaConfig['header_offset_y_pt']), 'accent' => '#B80C6E'],
                        ['id' => 'cfgSigScale', 'numId' => 'numSigScale', 'name' => 'nota_signature_scale', 'label' => 'Besar TTD Digital (0.5 - 2.2, Tidak Ubah Nota)', 'min' => 0.5, 'max' => 2.2, 'step' => 0.05, 'val' => old('nota_signature_scale', $notaConfig['signature_scale'] ?? 1.0), 'accent' => '#0E94D4'],
                        ['id' => 'cfgSigOffsetX', 'numId' => 'numSigOffsetX', 'name' => 'nota_signature_offset_x_pt', 'label' => 'Geser TTD Digital Kiri/Kanan (pt)', 'min' => -120, 'max' => 120, 'step' => 1, 'val' => old('nota_signature_offset_x_pt', $notaConfig['signature_offset_x_pt'] ?? 0), 'accent' => '#0E82C4'],
                        ['id' => 'cfgSigOffsetY', 'numId' => 'numSigOffsetY', 'name' => 'nota_signature_offset_y_pt', 'label' => 'Geser TTD Digital Atas/Bawah (pt)', 'min' => -120, 'max' => 120, 'step' => 1, 'val' => old('nota_signature_offset_y_pt', $notaConfig['signature_offset_y_pt'] ?? 0), 'accent' => '#0E82C4'],
                    ];
                @endphp

                @foreach ($sliders as $sl)
                    <div class="sm:col-span-2 rounded-xl border border-slate-100 bg-slate-50/70 px-3 py-2.5 dark:border-[#322422] dark:bg-[#231918]">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label class="sakinah-label mb-0">{{ $sl['label'] }}</label>
                        </div>
                        <div class="flex items-center gap-3">
                            <input type="range"
                                   id="{{ $sl['id'] }}"
                                   step="{{ $sl['step'] }}"
                                   min="{{ $sl['min'] }}"
                                   max="{{ $sl['max'] }}"
                                   value="{{ $sl['val'] }}"
                                   oninput="syncStickFromRange('{{ $sl['id'] }}', '{{ $sl['numId'] }}')"
                                   style="accent-color: {{ $sl['accent'] }};"
                                   class="min-w-0 flex-1 cursor-pointer">
                            <input type="number"
                                   id="{{ $sl['numId'] }}"
                                   name="{{ $sl['name'] }}"
                                   step="{{ $sl['step'] }}"
                                   min="{{ $sl['min'] }}"
                                   max="{{ $sl['max'] }}"
                                   value="{{ $sl['val'] }}"
                                   oninput="syncStickFromNumber('{{ $sl['id'] }}', '{{ $sl['numId'] }}')"
                                   class="sakinah-input w-20 shrink-0 py-1 px-2 text-center font-mono text-xs font-bold">
                        </div>
                    </div>
                @endforeach

                <div class="sm:col-span-2">
                    <label class="sakinah-label">Orientasi Pratinjau Default</label>
                    <select name="nota_default_orientation" onchange="if(typeof setNotaOrientation==='function') setNotaOrientation(this.value)" class="sakinah-input">
                        <option value="landscape" @selected(($notaConfig['default_orientation'] ?? 'landscape') === 'landscape')>Landscape (Continuous Form 9.5 &times; 5.5&quot;)</option>
                        <option value="fanfold11" @selected(($notaConfig['default_orientation'] ?? '') === 'fanfold11')>Continuous Form 9.5 &times; 11&quot; (Penuh)</option>
                        <option value="portrait" @selected(($notaConfig['default_orientation'] ?? '') === 'portrait')>Portrait (A4 Fit)</option>
                    </select>
                </div>
                <div>
                    <label class="sakinah-label">Judul Dokumen Nota</label>
                    <input type="text" name="nota_doc_title" value="{{ old('nota_doc_title', $notaConfig['doc_title']) }}" placeholder="Invoice" class="sakinah-input">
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

            <div class="grid grid-cols-2 gap-2.5 rounded-xl border border-[#EFE9E0] bg-[#FAF7F2] p-3.5 text-xs">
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
                <label class="inline-flex items-center gap-2 font-semibold text-[#0E82C4] cursor-pointer">
                    <input type="checkbox" name="nota_show_digital_signatures" value="1" @checked($notaConfig['show_digital_signatures'] ?? true) class="rounded border-[#DDD5CA]">
                    <span>Sertakan TTD Digital (Default)</span>
                </label>
                <label class="inline-flex items-center gap-2 font-semibold text-[#3B2322] cursor-pointer col-span-2">
                    <input type="checkbox" name="nota_show_footer_notes" value="1" @checked($notaConfig['show_footer_notes']) class="rounded border-[#DDD5CA]">
                    <span>Tampilkan Catatan Bawah &amp; Rekening</span>
                </label>
            </div>

            {{-- Pengaturan Printer Dot-Matrix Epson LX-310 (RAW ESC/P) --}}
            <div class="rounded-xl border border-[#DDD5CA] bg-sky-50/40 p-3.5 space-y-3 dark:border-[#322422] dark:bg-[#231918]">
                <div>
                    <div class="text-xs font-extrabold text-[#241414] dark:text-[#F5EFE8]">Printer Dot-Matrix RAW ESC/P (Epson LX-310)</div>
                    <p class="text-[11px] text-[#6E5C59] dark:text-[#B7A69F]">Mencetak langsung memakai font chip internal printer (setajam program POS lama), via QZ Tray atau Share Printer Windows.</p>
                </div>
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                    <div class="sm:col-span-3">
                        <label class="sakinah-label">Nama Printer di Windows / QZ Tray (atau Nama Share)</label>
                        <input type="text" name="dotmatrix_printer_name" value="{{ old('dotmatrix_printer_name', $notaConfig['dotmatrix_printer_name'] ?? 'EPSON LX-310') }}" placeholder="EPSON LX-310" class="sakinah-input font-mono">
                    </div>
                    <div>
                        <label class="sakinah-label">Ukuran Kertas</label>
                        <select name="dotmatrix_paper" class="sakinah-input">
                            <option value="9.5x11" @selected(($notaConfig['dotmatrix_paper'] ?? '9.5x11') === '9.5x11')>9.5 &times; 11&quot; (66 baris)</option>
                            <option value="9.5x5.5" @selected(($notaConfig['dotmatrix_paper'] ?? '') === '9.5x5.5')>9.5 &times; 5.5&quot; (33 baris)</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="sakinah-label">Kualitas Cetak Chip Printer</label>
                        <select name="dotmatrix_quality" class="sakinah-input">
                            <option value="draft" @selected(($notaConfig['dotmatrix_quality'] ?? 'draft') === 'draft')>Draft (Cepat &amp; Tajam untuk NCR 2-3 ply)</option>
                            <option value="nlq" @selected(($notaConfig['dotmatrix_quality'] ?? '') === 'nlq')>NLQ / Roman (Ketukan Ganda Lebih Pekat)</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <input type="hidden" id="cfgElementOffsets" name="nota_element_offsets" value='@json($notaConfig["element_offsets"] ?? [])'>
        <input type="hidden" id="cfgTextOverrides" name="nota_text_overrides" value='@json($notaConfig["text_overrides"] ?? [])'>
        <input type="hidden" id="cfgHiddenElements" name="nota_hidden_elements" value='@json($notaConfig["hidden_elements"] ?? [])'>
        <input type="hidden" id="cfgCustomTexts" name="nota_custom_texts" value='@json($notaConfig["custom_texts"] ?? [])'>

        <div class="flex flex-wrap items-center gap-2">
            <button type="submit" class="btn-espresso">Simpan Pengaturan Nota &amp; Tata Letak</button>
            <button type="button" onclick="resetNotaDefaults()" class="btn-paper text-xs text-rose-700">Reset Default</button>
        </div>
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
                <label class="sakinah-label">Pilih File Logo (PNG / JPG / WEBP, maks 2 MB)</label>
                <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" required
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

    {{-- Upload TTD Digital (Petugas & Penerima) --}}
    <div class="sakinah-card p-5 space-y-4">
        <div class="border-b border-[#EFE9E0] pb-2">
            <h2 class="text-sm font-bold text-[#241414]">TTD Digital Nota &amp; Surat Jalan (PNG / JPG / WEBP)</h2>
            <p class="text-[11px] text-[#6E5C59] mt-0.5">Upload gambar tanda tangan di sini sekali saja (maks 2 MB), atur posisi &amp; besarnya lewat stick bar atau pratinjau kanan, lalu atur per-nota lewat toggle <strong>Sertakan TTD</strong> (ikut tercetak di Web, PDF, dan LX-310).</p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            @foreach (['left' => ['label' => $notaConfig['signature_left'] ?: 'Petugas', 'url' => $sigLeftUrl ?? null], 'right' => ['label' => $notaConfig['signature_right'] ?: 'Penerima', 'url' => $sigRightUrl ?? null]] as $side => $sigMeta)
                <div class="rounded-xl border border-[#E6DFD5] bg-[#FAF7F2]/60 p-3.5 space-y-3">
                    <div class="text-xs font-extrabold text-[#241414]">TTD {{ $sigMeta['label'] }}</div>
                    <div class="flex h-20 items-center justify-center rounded-lg border border-dashed border-[#D9D0C4] bg-white p-2">
                        @if ($sigMeta['url'])
                            <img id="sigPreview_{{ $side }}" src="{{ $sigMeta['url'] }}" alt="TTD {{ $sigMeta['label'] }}" class="h-full max-w-full object-contain">
                        @else
                            <img id="sigPreview_{{ $side }}" src="" alt="" class="hidden h-full max-w-full object-contain">
                            <span id="sigEmpty_{{ $side }}" class="text-[11px] text-[#94827C]">Belum ada TTD</span>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('settings.signature.upload', $side) }}" enctype="multipart/form-data" class="space-y-2">
                        @csrf
                        <input type="file" name="signature" accept="image/png,image/jpeg,image/webp" required
                               onchange="if(this.files[0]){ const img=document.getElementById('sigPreview_{{ $side }}'); img.src=URL.createObjectURL(this.files[0]); img.classList.remove('hidden'); document.getElementById('sigEmpty_{{ $side }}')?.classList.add('hidden'); }"
                               class="block w-full text-[11px] text-[#5C4B48] file:mr-2 file:cursor-pointer file:rounded-lg file:border-0 file:bg-white file:px-2.5 file:py-1.5 file:font-semibold file:text-[#3B2322]">
                        <button type="submit" class="btn-cyan w-full py-1.5 text-xs">Simpan TTD {{ $sigMeta['label'] }}</button>
                    </form>

                    @if ($sigMeta['url'])
                        <form method="POST" action="{{ route('settings.signature.reset', $side) }}"
                              data-confirm="Gambar TTD Digital {{ $sigMeta['label'] }} akan dihapus."
                              data-confirm-title="Hapus TTD {{ $sigMeta['label'] }}?"
                              data-confirm-button="Ya, Hapus">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-paper w-full py-1 text-[11px] text-rose-700">Hapus TTD</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
    </div>

    {{-- KOLOM KANAN: Live Pratinjau Nota & Surat Jalan (Pas di Kanan + Mode Geser Bebas) --}}
    <div class="xl:col-span-7 xl:sticky xl:top-4 space-y-4">
        @if (!empty($previewPages))
            <div class="sakinah-card p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3 dark:border-[#322422]">
                    <div class="inline-flex rounded-xl bg-slate-100 p-1 text-xs dark:bg-[#231918]">
                        <button type="button" id="btnPrevTabNota" onclick="switchSettingsPreviewTab('nota')" class="rounded-lg bg-white px-3 py-1.5 font-bold text-[#241414] shadow-2xs cursor-pointer dark:bg-[#3B2322] dark:text-white">
                            Preview Nota
                        </button>
                        <button type="button" id="btnPrevTabSj" onclick="switchSettingsPreviewTab('sj')" class="rounded-lg px-3 py-1.5 font-semibold text-slate-600 cursor-pointer dark:text-[#B8A8A0]">
                            Preview Surat Jalan
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button"
                                onclick="openNotaDragModal()"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-[#0E82C4] to-[#B80C6E] px-3 py-1.5 text-xs font-bold text-white shadow-sm transition hover:opacity-95 cursor-pointer">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="M5 9l-3 3 3 3M9 5l3-3 3 3M15 19l-3 3-3-3M19 9l3 3-3 3M2 12h20M12 2v20"/></svg>
                            <span>Custom Geser Nota (Layar Besar)</span>
                        </button>
                        <button type="button" onclick="resetNotaDefaults()" class="btn-paper py-1.5 px-2.5 text-xs text-rose-700" title="Kembalikan semua posisi &amp; font ke bawaan">Reset Default</button>
                        <a href="{{ route('orders.show', $sampleOrder) }}" class="btn-paper py-1.5 px-2.5 text-xs">Buka &rarr;</a>
                    </div>
                </div>

                {{-- Tab Nota (Auto-fit agar pas di kanan) --}}
                <div id="settingsPreviewNotaPane">
                    <div id="notaPreviewFitOuter" class="w-full overflow-hidden rounded-xl bg-[#EAE4DA] p-3">
                        <div id="notaPreviewFitScaler" style="transform-origin: top left;">
                            <div id="notaPreviewNotaInner" style="width: 600pt;">
                                @include('partials.nota-sheets', ['pages' => [$previewPages[0]], 'logoDataUri' => $logoDataUri, 'settings' => $settings])
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Tab Surat Jalan --}}
                <div id="settingsPreviewSjPane" class="hidden">
                    <div id="sjPreviewFitOuter" class="w-full overflow-hidden rounded-xl bg-[#EAE4DA] p-3">
                        <div id="sjPreviewFitScaler" style="transform-origin: top left;">
                            <div id="sjPreviewSjInner" style="width: 720px;">
                                @include('partials.surat-jalan-sheet', [
                                    'settings' => $settings,
                                    'logoDataUri' => $logoDataUri,
                                    'customer' => $sampleOrder->customer,
                                    'contactPhone' => $sampleOrder->contact_phone,
                                    'orders' => collect([$sampleOrder]),
                                    'sjNumber' => 'SJ-' . $sampleOrder->order_no,
                                ])
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>

{{-- MODAL LAYAR BESAR: CUSTOM GESER NOTA / SURAT JALAN --}}
<div id="notaDragModal"
     role="dialog"
     aria-modal="true"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/75 p-3 backdrop-blur-xs sm:p-5">
    <div class="flex max-h-[94vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-[#3A2B29] dark:bg-[#1E1615]">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-5 py-3.5 dark:border-[#352725] dark:bg-[#241A19]">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-[#F5EFE8]">Custom Geser Logo, TTD &amp; Teks Tambahan (Layar Besar)</h3>
                <p class="text-[11px] text-slate-500 dark:text-[#B8A8A0]">Klik &amp; geser bebas <strong>Logo, TTD Digital, Label TTD, dan Teks Tambahan</strong>. Kolom tabel &amp; komposisi nota dikunci otomatis agar tetap rapi. Tekan <kbd class="rounded border px-1 font-mono text-[10px]">Ctrl+Z</kbd> untuk Undo.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="toggleAddTextBar()" class="btn-cyan py-1.5 px-3 text-xs">
                    + Tambah Teks
                </button>
                <button type="button" id="btnDragUndo" onclick="undoNotaDrag()" disabled class="btn-paper py-1.5 px-3 text-xs disabled:opacity-40">
                    &#8630; Undo (Ctrl+Z)
                </button>
                <button type="button" onclick="resetNotaDefaults()" class="btn-paper py-1.5 px-3 text-xs text-rose-700">
                    Reset Default
                </button>
                <button type="button" onclick="closeNotaDragModal()" class="btn-sakinah py-1.5 px-4 text-xs">
                    Selesai &amp; Terapkan
                </button>
            </div>
        </div>
        <div id="dragAddTextBar" class="hidden flex-wrap items-center gap-2 border-b border-emerald-200 bg-emerald-50/80 px-5 py-2.5 text-xs dark:border-emerald-900/50 dark:bg-emerald-950/30">
            <span class="font-bold text-emerald-800 dark:text-emerald-300">Tambah Teks Baru:</span>
            <select id="addTextFieldSel" onchange="document.getElementById('addTextCustomInp').classList.toggle('hidden', this.value !== 'custom')" class="sakinah-input w-auto py-1 px-2 text-xs font-semibold">
                <option value="custom">Teks Bebas (Ketik Sendiri)</option>
                <option value="order_no">Field: No. Order</option>
                <option value="order_date">Field: Tanggal Order</option>
                <option value="due_at">Field: Estimasi Selesai</option>
                <option value="customer_name">Field: Nama Pelanggan</option>
                <option value="customer_phone">Field: No. HP / WA Pelanggan</option>
                <option value="customer_address">Field: Alamat Pelanggan</option>
                <option value="title">Field: Judul Pekerjaan</option>
                <option value="creator_name">Field: Kasir / Desainer</option>
                <option value="total">Field: Total Tagihan</option>
                <option value="due">Field: Sisa Piutang</option>
                <option value="business_name">Field: Nama Usaha</option>
                <option value="business_phone">Field: Telp Usaha</option>
            </select>
            <input type="text" id="addTextCustomInp" placeholder="Ketik teks bebas..." class="sakinah-input w-56 py-1 px-2.5 text-xs">
            <label class="inline-flex items-center gap-1 font-semibold text-slate-700 dark:text-[#D5C7C0] cursor-pointer">
                <input type="checkbox" id="addTextBoldChk" class="rounded border-slate-300">
                <span>Tebal</span>
            </label>
            <button type="button" onclick="addCustomNotaText()" class="btn-sakinah py-1 px-3 text-xs">+ Tambahkan</button>
        </div>
        <div id="dragSelectedBar" class="hidden flex-wrap items-center justify-between gap-2 border-b border-sky-200 bg-sky-50/90 px-5 py-2 text-xs dark:border-sky-900/50 dark:bg-sky-950/40">
            <div class="flex flex-1 flex-wrap items-center gap-2 min-w-0">
                <span class="font-bold text-[#0E82C4] dark:text-[#67E8F9]">Terpilih (<span id="dragSelectedKeyLbl">-</span>):</span>
                <input type="text" id="dragSelectedTextInp" placeholder="Ketik nama / teks baru..." onkeydown="if(event.key==='Enter'){event.preventDefault();applySelectedNotaText();}" class="sakinah-input max-w-xs py-1 px-2.5 text-xs">
                <button type="button" id="btnApplySelectedText" onclick="applySelectedNotaText()" class="btn-cyan py-1 px-3 text-xs">Ubah Teks</button>
            </div>
            <button type="button" onclick="hideSelectedNotaElement()" class="rounded-lg border border-rose-300 bg-white px-3 py-1 text-xs font-bold text-rose-700 hover:bg-rose-50 cursor-pointer">
                &#10005; Hilangkan / Hapus Baris Ini
            </button>
        </div>
        <div id="notaDragModalCanvas" class="nota-drag-active flex-1 overflow-auto bg-[#EAE4DA] p-6 flex justify-center items-start"></div>
    </div>
</div>

@push('scripts')
<style>
    #settingsPreviewNotaPane .nota-wrap { padding: 0 !important; background: transparent !important; overflow: visible !important; }
    #settingsPreviewNotaPane .no-print { margin-bottom: 8px !important; }
    .nota-drag-active [data-nota-drag="1"] {
        outline: 1pt dashed rgba(14, 148, 212, 0.45);
        outline-offset: 1.5pt;
        cursor: move !important;
    }
    .nota-drag-active [data-nota-drag="1"]:hover {
        outline: 1.5pt dashed #B80C6E;
        background: rgba(184, 12, 110, 0.08);
        z-index: 20;
    }
</style>
@php
    $sampleFieldPreview = [
        'order_no' => $sampleOrder?->order_no ?? 'SO2612-00001',
        'order_date' => $sampleOrder ? \App\Services\NotaFormatter::dateNota($sampleOrder->order_date) : date('d-m-Y'),
        'due_at' => $sampleOrder?->due_at ? \App\Services\NotaFormatter::dateNota($sampleOrder->due_at) : '-',
        'customer_name' => $sampleOrder?->customer?->name ?? 'Nama Pelanggan',
        'customer_phone' => $sampleOrder?->contact_phone ?: ($sampleOrder?->customer?->phone ?? '08123456789'),
        'customer_address' => implode(', ', array_filter([$sampleOrder?->customer?->address, $sampleOrder?->customer?->city, $sampleOrder?->customer?->province])) ?: 'Alamat Pelanggan',
        'title' => $sampleOrder?->title ?: 'Judul Pekerjaan',
        'creator_name' => $sampleOrder?->creator_name ?: 'Designer',
        'total' => $sampleOrder ? \App\Services\NotaFormatter::rupiah($sampleOrder->total) : 'Rp 0',
        'due' => $sampleOrder ? \App\Services\NotaFormatter::rupiah($sampleOrder->due) : 'Rp 0',
        'business_name' => $settings->business_name ?? '',
        'business_phone' => $settings->phone ?? '',
    ];
@endphp
<script>
const __baseScale = {{ (float) $notaConfig['font_scale'] }};
const __baseOx = {{ (int) $notaConfig['offset_x_pt'] }};
const __baseOy = {{ (int) $notaConfig['offset_y_pt'] }};
const __baseLogoOx = {{ (int) $notaConfig['logo_offset_x_pt'] }};
const __baseLogoOy = {{ (int) $notaConfig['logo_offset_y_pt'] }};
const __baseHdrOx = {{ (int) $notaConfig['header_offset_x_pt'] }};
const __baseHdrOy = {{ (int) $notaConfig['header_offset_y_pt'] }};
const __baseSigOx = {{ (int) ($notaConfig['signature_offset_x_pt'] ?? 0) }};
const __baseSigOy = {{ (int) ($notaConfig['signature_offset_y_pt'] ?? 0) }};
const __baseElemOffsets = @json($notaConfig['element_offsets'] ?? []);
const __baseTextOverrides = @json($notaConfig['text_overrides'] ?? []);
const __baseHiddenElements = @json($notaConfig['hidden_elements'] ?? []);
const __baseCustomTexts = @json($notaConfig['custom_texts'] ?? []);
const __sampleFieldPreview = @json($sampleFieldPreview);
let __elemOffsets = JSON.parse(JSON.stringify(__baseElemOffsets && typeof __baseElemOffsets === 'object' && !Array.isArray(__baseElemOffsets) ? __baseElemOffsets : {}));
let __textOverrides = JSON.parse(JSON.stringify(__baseTextOverrides && typeof __baseTextOverrides === 'object' && !Array.isArray(__baseTextOverrides) ? __baseTextOverrides : {}));
let __hiddenElements = Array.isArray(__baseHiddenElements) ? [...__baseHiddenElements] : [];
let __customTexts = Array.isArray(__baseCustomTexts) ? JSON.parse(JSON.stringify(__baseCustomTexts)) : [];
let __selectedNotaKey = null;

function saveElemOffsetsHidden() {
    const h = document.getElementById('cfgElementOffsets');
    if (h) h.value = JSON.stringify(__elemOffsets);
    const to = document.getElementById('cfgTextOverrides');
    if (to) to.value = JSON.stringify(__textOverrides);
    const he = document.getElementById('cfgHiddenElements');
    if (he) he.value = JSON.stringify(__hiddenElements);
    const ct = document.getElementById('cfgCustomTexts');
    if (ct) ct.value = JSON.stringify(__customTexts);
}

function resetNotaDefaults() {
    pushUndoSnapshot(captureNotaSnapshot());
    const defaults = {
        cfgFontFamily: 'sans',
        cfgLetterSpacing: 0, numLetterSpacing: 0,
        cfgFontScale: 1, numFontScale: 1,
        cfgLineHeight: 1.25, numLineHeight: 1.25,
        cfgOffsetX: 0, numOffsetX: 0,
        cfgOffsetY: 0, numOffsetY: 0,
        cfgLogoOffsetX: 0, numLogoOffsetX: 0,
        cfgLogoOffsetY: 0, numLogoOffsetY: 0,
        cfgHeaderOffsetX: 0, numHeaderOffsetX: 0,
        cfgHeaderOffsetY: 0, numHeaderOffsetY: 0,
        cfgSigScale: 1, numSigScale: 1,
        cfgSigOffsetX: 0, numSigOffsetX: 0,
        cfgSigOffsetY: 0, numSigOffsetY: 0,
    };
    Object.entries(defaults).forEach(([id, val]) => {
        const el = document.getElementById(id);
        if (el) el.value = val;
    });
    __elemOffsets = {};
    __textOverrides = {};
    __hiddenElements = [];
    __customTexts = [];
    document.querySelectorAll('[data-custom-dyn="1"]').forEach(el => el.remove());
    clearSelectedNotaKey();
    saveElemOffsetsHidden();
    applyLiveNotaPreview();
}

let __notaDragMode = false;
let __currentPreviewScale = 1;
let __activePreviewTab = 'nota';
const __dragUndoStack = [];

function captureNotaSnapshot() {
    return {
        ox: parseInt(document.getElementById('numOffsetX')?.value ?? 0) || 0,
        oy: parseInt(document.getElementById('numOffsetY')?.value ?? 0) || 0,
        lox: parseInt(document.getElementById('numLogoOffsetX')?.value ?? 0) || 0,
        loy: parseInt(document.getElementById('numLogoOffsetY')?.value ?? 0) || 0,
        hox: parseInt(document.getElementById('numHeaderOffsetX')?.value ?? 0) || 0,
        hoy: parseInt(document.getElementById('numHeaderOffsetY')?.value ?? 0) || 0,
        sigScale: parseFloat(document.getElementById('numSigScale')?.value ?? 1) || 1,
        sox: parseInt(document.getElementById('numSigOffsetX')?.value ?? 0) || 0,
        soy: parseInt(document.getElementById('numSigOffsetY')?.value ?? 0) || 0,
        elemOffsets: JSON.parse(JSON.stringify(__elemOffsets)),
        textOverrides: JSON.parse(JSON.stringify(__textOverrides)),
        hiddenElements: [...__hiddenElements],
        customTexts: JSON.parse(JSON.stringify(__customTexts)),
    };
}

function toggleAddTextBar() {
    const bar = document.getElementById('dragAddTextBar');
    if (!bar) return;
    const isHidden = bar.classList.contains('hidden');
    bar.classList.toggle('hidden', !isHidden);
    bar.classList.toggle('flex', isHidden);
    if (isHidden && document.getElementById('addTextFieldSel')?.value === 'custom') {
        document.getElementById('addTextCustomInp')?.focus();
    }
}

function addCustomNotaText() {
    const field = document.getElementById('addTextFieldSel')?.value || 'custom';
    const customInp = document.getElementById('addTextCustomInp');
    const bold = Boolean(document.getElementById('addTextBoldChk')?.checked);
    const rawText = field === 'custom' ? (customInp?.value || '').trim() : '';
    if (field === 'custom' && rawText === '') {
        customInp?.focus();
        return;
    }

    pushUndoSnapshot(captureNotaSnapshot());
    const id = 'custom_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 5);
    const target = __activePreviewTab === 'sj' ? 'sj' : 'nota';
    const item = {
        id,
        target,
        field,
        text: rawText,
        x: 60,
        y: 80,
        size: 8.5,
        bold,
    };
    __customTexts.push(item);
    if (customInp) customInp.value = '';
    saveElemOffsetsHidden();
    renderDynamicCustomTextNode(item);
    applyLiveNotaPreview();
}

function renderDynamicCustomTextNode(item) {
    const host = item.target === 'sj'
        ? document.querySelector('#sjPreviewSjInner .sj-offset-wrap')
        : document.querySelector('#notaPreviewNotaInner .nota-page');
    if (!host) return;
    if (host.querySelector(`[data-nota-key="${item.id}"]`)) return;

    const display = item.field === 'custom' ? item.text : (__sampleFieldPreview[item.field] || item.field);
    const div = document.createElement('div');
    div.className = 'nota-text-node w-fit';
    div.setAttribute('data-base-size', String(item.size || 8.5));
    div.setAttribute('data-nota-role', 'body');
    div.setAttribute('data-nota-group', 'custom');
    div.setAttribute('data-nota-key', item.id);
    div.setAttribute('data-nota-drag', '1');
    div.setAttribute('data-custom-dyn', '1');
    div.setAttribute('data-orig-text', display);
    div.style.cssText = `position: absolute; left: ${item.x}pt; top: ${item.y}pt; font-size: ${item.size || 8.5}pt; font-weight: ${item.bold ? 700 : 400}; color: #000000; white-space: nowrap; width: fit-content;`;
    div.textContent = display;
    host.appendChild(div);
    selectNotaElement(div);
}

function clearSelectedNotaKey() {
    __selectedNotaKey = null;
    document.getElementById('dragSelectedBar')?.classList.add('hidden');
    document.getElementById('dragSelectedBar')?.classList.remove('flex');
    document.querySelectorAll('.nota-selected-node').forEach(el => el.classList.remove('nota-selected-node'));
}

function selectNotaElement(keyEl) {
    if (!keyEl) return;
    const key = keyEl.getAttribute('data-nota-key');
    if (!key) return;
    __selectedNotaKey = key;
    document.querySelectorAll('.nota-selected-node').forEach(el => el.classList.remove('nota-selected-node'));
    keyEl.classList.add('nota-selected-node');

    const bar = document.getElementById('dragSelectedBar');
    const lbl = document.getElementById('dragSelectedKeyLbl');
    const inp = document.getElementById('dragSelectedTextInp');
    const btn = document.getElementById('btnApplySelectedText');
    if (bar && lbl && inp && btn) {
        bar.classList.remove('hidden');
        bar.classList.add('flex');
        lbl.textContent = key;
        const isText = keyEl.classList.contains('nota-text-node');
        inp.classList.toggle('hidden', !isText);
        btn.classList.toggle('hidden', !isText);
        if (isText) {
            inp.value = keyEl.textContent.trim();
        }
    }
}

function applySelectedNotaText() {
    if (!__selectedNotaKey) return;
    const inp = document.getElementById('dragSelectedTextInp');
    if (!inp) return;
    pushUndoSnapshot(captureNotaSnapshot());
    const val = inp.value;
    if (val.trim() === '') {
        delete __textOverrides[__selectedNotaKey];
    } else {
        __textOverrides[__selectedNotaKey] = val;
    }
    saveElemOffsetsHidden();
    applyLiveNotaPreview();
}

function hideSelectedNotaElement() {
    if (!__selectedNotaKey) return;
    pushUndoSnapshot(captureNotaSnapshot());
    if (!__hiddenElements.includes(__selectedNotaKey)) {
        __hiddenElements.push(__selectedNotaKey);
    }
    clearSelectedNotaKey();
    saveElemOffsetsHidden();
    applyLiveNotaPreview();
}

function pushUndoSnapshot(snap) {
    __dragUndoStack.push(snap);
    if (__dragUndoStack.length > 50) __dragUndoStack.shift();
    updateUndoButtonState();
}

function updateUndoButtonState() {
    const btn = document.getElementById('btnDragUndo');
    if (btn) {
        btn.disabled = __dragUndoStack.length === 0;
        btn.innerHTML = __dragUndoStack.length > 0
            ? `&#8630; Undo (${__dragUndoStack.length}) Ctrl+Z`
            : '&#8630; Undo (Ctrl+Z)';
    }
}

function undoNotaDrag() {
    if (__dragUndoStack.length === 0) return;
    const snap = __dragUndoStack.pop();
    const map = [
        ['numOffsetX', 'cfgOffsetX', snap.ox],
        ['numOffsetY', 'cfgOffsetY', snap.oy],
        ['numLogoOffsetX', 'cfgLogoOffsetX', snap.lox],
        ['numLogoOffsetY', 'cfgLogoOffsetY', snap.loy],
        ['numHeaderOffsetX', 'cfgHeaderOffsetX', snap.hox],
        ['numHeaderOffsetY', 'cfgHeaderOffsetY', snap.hoy],
        ['numSigScale', 'cfgSigScale', snap.sigScale ?? 1],
        ['numSigOffsetX', 'cfgSigOffsetX', snap.sox ?? 0],
        ['numSigOffsetY', 'cfgSigOffsetY', snap.soy ?? 0],
    ];
    map.forEach(([nId, rId, val]) => {
        const n = document.getElementById(nId);
        const r = document.getElementById(rId);
        if (n) n.value = val;
        if (r) r.value = val;
    });
    __elemOffsets = snap.elemOffsets || {};
    __textOverrides = snap.textOverrides || {};
    __hiddenElements = snap.hiddenElements || [];
    __customTexts = snap.customTexts || [];
    const activeIds = new Set(__customTexts.map(c => c.id));
    document.querySelectorAll('[data-custom-dyn="1"]').forEach(el => {
        if (!activeIds.has(el.getAttribute('data-nota-key'))) el.remove();
    });
    __customTexts.forEach(renderDynamicCustomTextNode);
    saveElemOffsetsHidden();
    applyLiveNotaPreview();
    updateUndoButtonState();
}

function openNotaDragModal() {
    const modal = document.getElementById('notaDragModal');
    const canvas = document.getElementById('notaDragModalCanvas');
    if (!modal || !canvas) return;
    const innerId = __activePreviewTab === 'sj' ? 'sjPreviewSjInner' : 'notaPreviewNotaInner';
    const inner = document.getElementById(innerId);
    if (!inner) return;
    canvas.innerHTML = '';
    canvas.appendChild(inner);
    inner.style.transform = 'scale(1.08)';
    inner.style.transformOrigin = 'top center';
    __notaDragMode = true;
    __currentPreviewScale = 1.08;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';
    updateUndoButtonState();
}

function closeNotaDragModal() {
    const modal = document.getElementById('notaDragModal');
    const isSj = __activePreviewTab === 'sj';
    const inner = document.getElementById(isSj ? 'sjPreviewSjInner' : 'notaPreviewNotaInner');
    const scaler = document.getElementById(isSj ? 'sjPreviewFitScaler' : 'notaPreviewFitScaler');
    if (inner && scaler) {
        inner.style.transform = '';
        scaler.appendChild(inner);
    }
    __notaDragMode = false;
    modal?.classList.add('hidden');
    modal?.classList.remove('flex');
    document.body.style.overflow = '';
    setTimeout(fitPreviewFrames, 20);
}

function fitPreviewFrames() {
    const nOuter = document.getElementById('notaPreviewFitOuter');
    const nScaler = document.getElementById('notaPreviewFitScaler');
    if (nOuter && nScaler && !document.getElementById('settingsPreviewNotaPane')?.classList.contains('hidden')) {
        const avail = Math.max(260, nOuter.clientWidth - 24);
        const targetW = 805;
        const sc = Math.min(1, avail / targetW);
        __currentPreviewScale = sc;
        nScaler.style.transform = `scale(${sc})`;
        nScaler.style.width = `${targetW}px`;
        const rectH = nScaler.scrollHeight * sc;
        nOuter.style.height = `${Math.ceil(rectH) + 24}px`;
    }

    const sOuter = document.getElementById('sjPreviewFitOuter');
    const sScaler = document.getElementById('sjPreviewFitScaler');
    if (sOuter && sScaler && !document.getElementById('settingsPreviewSjPane')?.classList.contains('hidden')) {
        const avail = Math.max(260, sOuter.clientWidth - 24);
        const targetW = 720;
        const sc = Math.min(1, avail / targetW);
        __currentPreviewScale = sc;
        sScaler.style.transform = `scale(${sc})`;
        sScaler.style.width = `${targetW}px`;
        const rectH = sScaler.scrollHeight * sc;
        sOuter.style.height = `${Math.ceil(rectH) + 24}px`;
    }
}

function switchSettingsPreviewTab(tab) {
    __activePreviewTab = tab === 'sj' ? 'sj' : 'nota';
    const isSj = __activePreviewTab === 'sj';
    document.getElementById('settingsPreviewNotaPane')?.classList.toggle('hidden', isSj);
    document.getElementById('settingsPreviewSjPane')?.classList.toggle('hidden', !isSj);
    const bN = document.getElementById('btnPrevTabNota');
    const bS = document.getElementById('btnPrevTabSj');
    const act = 'rounded-lg bg-white px-3 py-1.5 font-bold text-[#241414] shadow-2xs cursor-pointer dark:bg-[#3B2322] dark:text-white';
    const inact = 'rounded-lg px-3 py-1.5 font-semibold text-slate-600 cursor-pointer dark:text-[#B8A8A0]';
    if (bN && bS) {
        bN.className = isSj ? inact : act;
        bS.className = isSj ? act : inact;
    }
    setTimeout(fitPreviewFrames, 20);
}

function toggleNotaDragMode() {
    __notaDragMode = !__notaDragMode;
    const btn = document.getElementById('btnToggleDragMode');
    const lbl = document.getElementById('lblDragMode');
    const hint = document.getElementById('dragModeHint');
    if (lbl) lbl.textContent = __notaDragMode ? 'Mode Geser Bebas: ON' : 'Mode Geser Bebas: OFF';
    if (hint) hint.classList.toggle('hidden', !__notaDragMode);
    if (btn) {
        btn.className = __notaDragMode
            ? 'inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-[#0E82C4] to-[#B80C6E] px-3 py-1.5 text-xs font-bold text-white shadow-sm cursor-pointer'
            : 'inline-flex items-center gap-1.5 rounded-xl border border-[#0E94D4]/40 bg-sky-50 px-3 py-1.5 text-xs font-bold text-[#0E82C4] transition hover:bg-sky-100 cursor-pointer dark:bg-sky-950/40 dark:text-[#67E8F9]';
    }
    document.getElementById('settingsPreviewNotaPane')?.classList.toggle('nota-drag-active', __notaDragMode);
    document.getElementById('settingsPreviewSjPane')?.classList.toggle('nota-drag-active', __notaDragMode);
}

function syncStickFromRange(rangeId, numId) {
    const r = document.getElementById(rangeId);
    const n = document.getElementById(numId);
    if (r && n) n.value = r.value;
    applyLiveNotaPreview();
}

function syncStickFromNumber(rangeId, numId) {
    const r = document.getElementById(rangeId);
    const n = document.getElementById(numId);
    if (r && n && n.value !== '') r.value = n.value;
    applyLiveNotaPreview();
}

function applyLiveNotaPreview() {
    const fam = document.getElementById('cfgFontFamily')?.value || 'sans';
    const ls = parseFloat(document.getElementById('numLetterSpacing')?.value ?? 0) || 0;
    const fs = parseFloat(document.getElementById('numFontScale')?.value ?? 1) || 1;
    const lh = parseFloat(document.getElementById('numLineHeight')?.value ?? 1.25) || 1.25;
    const ox = parseInt(document.getElementById('numOffsetX')?.value ?? 0) || 0;
    const oy = parseInt(document.getElementById('numOffsetY')?.value ?? 0) || 0;
    const lox = parseInt(document.getElementById('numLogoOffsetX')?.value ?? 0) || 0;
    const loy = parseInt(document.getElementById('numLogoOffsetY')?.value ?? 0) || 0;
    const hox = parseInt(document.getElementById('numHeaderOffsetX')?.value ?? 0) || 0;
    const hoy = parseInt(document.getElementById('numHeaderOffsetY')?.value ?? 0) || 0;
    const sigScale = Math.max(0.5, Math.min(2.2, parseFloat(document.getElementById('numSigScale')?.value ?? 1) || 1));
    const sox = parseInt(document.getElementById('numSigOffsetX')?.value ?? 0) || 0;
    const soy = parseInt(document.getElementById('numSigOffsetY')?.value ?? 0) || 0;

    const fontMap = {
        sans: 'Arial, Helvetica, sans-serif',
        courier: "'Courier New', Consolas, 'Lucida Console', monospace",
        serif: "'Times New Roman', Times, serif",
    };

    const ratio = fs / (__baseScale || 1);
    const dx = ox - __baseOx;
    const dy = oy - __baseOy;
    const ldx = dx + (lox - __baseLogoOx);
    const ldy = dy + (loy - __baseLogoOy);
    const hdx = dx + (hox - __baseHdrOx);
    const hdy = dy + (hoy - __baseHdrOy);
    const sdx = dx + (sox - __baseSigOx);
    const sdy = dy + (soy - __baseSigOy);

    document.querySelectorAll('.nota-page').forEach(page => {
        page.style.fontFamily = fontMap[fam] || fontMap.sans;
        page.style.letterSpacing = `${ls}pt`;
        page.querySelectorAll('.nota-logo-node').forEach(logo => {
            const key = logo.getAttribute('data-nota-key') || 'logo';
            logo.style.display = __hiddenElements.includes(key) ? 'none' : '';
            const gCur = __elemOffsets[key] || { x: 0, y: 0 };
            const gBase = __baseElemOffsets[key] || { x: 0, y: 0 };
            const gx = (Number(gCur.x) || 0) - (Number(gBase.x) || 0);
            const gy = (Number(gCur.y) || 0) - (Number(gBase.y) || 0);
            logo.style.transform = `translate(${ldx + gx}pt, ${ldy + gy}pt)`;
        });
        page.querySelectorAll('.nota-sig-node').forEach(sig => {
            const key = sig.getAttribute('data-nota-key') || 'sig_left_img';
            sig.style.display = __hiddenElements.includes(key) ? 'none' : '';
            const bw = parseFloat(sig.getAttribute('data-base-w') || '74');
            const bh = parseFloat(sig.getAttribute('data-base-h') || '26');
            sig.style.width = `${(bw * sigScale).toFixed(1)}pt`;
            sig.style.height = `${(bh * sigScale).toFixed(1)}pt`;
            const gCur = __elemOffsets[key] || { x: 0, y: 0 };
            const gBase = __baseElemOffsets[key] || { x: 0, y: 0 };
            const gx = (Number(gCur.x) || 0) - (Number(gBase.x) || 0);
            const gy = (Number(gCur.y) || 0) - (Number(gBase.y) || 0);
            sig.style.transform = `translate(${sdx + gx}pt, ${sdy + gy}pt)`;
        });
        page.querySelectorAll('.nota-line-node').forEach(ln => {
            const key = ln.getAttribute('data-nota-key') || ln.getAttribute('data-nota-group') || 'table';
            ln.style.display = __hiddenElements.includes(key) ? 'none' : '';
            const gCur = __elemOffsets[key] || { x: 0, y: 0 };
            const gBase = __baseElemOffsets[key] || { x: 0, y: 0 };
            const gx = (Number(gCur.x) || 0) - (Number(gBase.x) || 0);
            const gy = (Number(gCur.y) || 0) - (Number(gBase.y) || 0);
            ln.style.transform = `translate(${dx + gx}pt, ${dy + gy}pt)`;
        });
        page.querySelectorAll('.nota-text-node').forEach(node => {
            const base = parseFloat(node.getAttribute('data-base-size') || '8.5');
            const isHeader = node.getAttribute('data-nota-role') === 'header';
            const key = node.getAttribute('data-nota-key') || node.getAttribute('data-nota-group') || 'body';
            if (!node.hasAttribute('data-orig-text')) {
                node.setAttribute('data-orig-text', node.textContent);
            }
            node.textContent = __textOverrides[key] ?? node.getAttribute('data-orig-text');
            node.style.display = __hiddenElements.includes(key) ? 'none' : '';
            const gCur = __elemOffsets[key] || { x: 0, y: 0 };
            const gBase = __baseElemOffsets[key] || { x: 0, y: 0 };
            const gx = (Number(gCur.x) || 0) - (Number(gBase.x) || 0);
            const gy = (Number(gCur.y) || 0) - (Number(gBase.y) || 0);
            node.style.fontSize = `${(base * ratio).toFixed(2)}pt`;
            node.style.lineHeight = String(lh);
            node.style.letterSpacing = `${ls}pt`;
            node.style.transform = isHeader
                ? `translate(${hdx + gx}pt, ${hdy + gy}pt)`
                : `translate(${dx + gx}pt, ${dy + gy}pt)`;
        });
    });

    document.querySelectorAll('.sj-sheet').forEach(sj => {
        sj.style.fontFamily = fontMap[fam] || fontMap.sans;
        sj.style.letterSpacing = `${ls}pt`;
        sj.style.lineHeight = String(lh);
        sj.style.fontSize = `${(9.5 * fs).toFixed(2)}pt`;
        const wrap = sj.querySelector('.sj-offset-wrap');
        if (wrap) wrap.style.transform = `translate(${ox}pt, ${oy}pt)`;
        sj.querySelectorAll('.nota-line-node').forEach(ln => {
            const key = ln.getAttribute('data-nota-key');
            if (!key) return;
            ln.style.display = __hiddenElements.includes(key) ? 'none' : '';
            const gCur = __elemOffsets[key] || { x: 0, y: 0 };
            ln.style.transform = `translate(${Number(gCur.x) || 0}pt, ${Number(gCur.y) || 0}pt)`;
        });
        sj.querySelectorAll('.nota-logo-node').forEach(logo => {
            const key = logo.getAttribute('data-nota-key') || 'sj_logo';
            logo.style.display = __hiddenElements.includes(key) ? 'none' : '';
            const gCur = __elemOffsets[key] || { x: 0, y: 0 };
            logo.style.transform = `translate(${lox + (Number(gCur.x) || 0)}pt, ${loy + (Number(gCur.y) || 0)}pt)`;
        });
        sj.querySelectorAll('.nota-sig-node').forEach(sig => {
            const key = sig.getAttribute('data-nota-key') || 'sj_sig_left_img';
            sig.style.display = __hiddenElements.includes(key) ? 'none' : '';
            sig.style.height = `${Math.round(34 * sigScale)}px`;
            sig.style.maxWidth = `${Math.round(110 * sigScale)}px`;
            const gCur = __elemOffsets[key] || { x: 0, y: 0 };
            sig.style.transform = `translate(${sox + (Number(gCur.x) || 0)}pt, ${soy + (Number(gCur.y) || 0)}pt)`;
        });
        sj.querySelectorAll('.nota-text-node').forEach(node => {
            const key = node.getAttribute('data-nota-key');
            if (!key) return;
            if (!node.hasAttribute('data-orig-text')) {
                node.setAttribute('data-orig-text', node.textContent);
            }
            node.textContent = __textOverrides[key] ?? node.getAttribute('data-orig-text');
            node.style.display = __hiddenElements.includes(key) ? 'none' : '';
            const isHeader = node.getAttribute('data-nota-role') === 'header';
            const gCur = __elemOffsets[key] || { x: 0, y: 0 };
            const gx = Number(gCur.x) || 0;
            const gy = Number(gCur.y) || 0;
            node.style.transform = isHeader
                ? `translate(${hox + gx}pt, ${hoy + gy}pt)`
                : `translate(${gx}pt, ${gy}pt)`;
        });
    });
}

(function initDragPreview() {
    let dragging = null;
    function onPointerDown(e) {
        if (!__notaDragMode) return;
        const keyEl = e.target.closest('[data-nota-drag="1"]');
        const pageEl = e.target.closest('.nota-page, .sj-sheet');
        if (!pageEl || !keyEl) return;
        e.preventDefault();

        if (keyEl) selectNotaElement(keyEl);
        const preSnap = captureNotaSnapshot();
        const key = keyEl ? keyEl.getAttribute('data-nota-key') : null;
        if (key && key !== 'logo') {
            const cur = __elemOffsets[key] || { x: 0, y: 0 };
            dragging = {
                mode: 'group',
                grp: key,
                startX: e.clientX,
                startY: e.clientY,
                origX: Number(cur.x) || 0,
                origY: Number(cur.y) || 0,
                preSnap,
                moved: false,
            };
            return;
        }

        let xNum = document.getElementById('numOffsetX');
        let yNum = document.getElementById('numOffsetY');
        let xRng = document.getElementById('cfgOffsetX');
        let yRng = document.getElementById('cfgOffsetY');

        if (key === 'logo') {
            xNum = document.getElementById('numLogoOffsetX');
            yNum = document.getElementById('numLogoOffsetY');
            xRng = document.getElementById('cfgLogoOffsetX');
            yRng = document.getElementById('cfgLogoOffsetY');
        }

        dragging = {
            mode: 'input',
            startX: e.clientX,
            startY: e.clientY,
            origX: parseInt(xNum?.value ?? 0) || 0,
            origY: parseInt(yNum?.value ?? 0) || 0,
            xNum, yNum, xRng, yRng,
            preSnap,
            moved: false,
        };
    }

    function onPointerMove(e) {
        if (!dragging) return;
        const sc = __currentPreviewScale || 1;
        const dxPt = Math.round(((e.clientX - dragging.startX) / sc) * 0.75);
        const dyPt = Math.round(((e.clientY - dragging.startY) / sc) * 0.75);
        if (dxPt !== 0 || dyPt !== 0) dragging.moved = true;

        if (dragging.mode === 'group') {
            __elemOffsets[dragging.grp] = {
                x: Math.max(-250, Math.min(250, dragging.origX + dxPt)),
                y: Math.max(-250, Math.min(250, dragging.origY + dyPt)),
            };
            saveElemOffsetsHidden();
            applyLiveNotaPreview();
            return;
        }

        const minX = parseInt(dragging.xNum?.min ?? -80);
        const maxX = parseInt(dragging.xNum?.max ?? 80);
        const minY = parseInt(dragging.yNum?.min ?? -80);
        const maxY = parseInt(dragging.yNum?.max ?? 80);
        const nx = Math.max(minX, Math.min(maxX, dragging.origX + dxPt));
        const ny = Math.max(minY, Math.min(maxY, dragging.origY + dyPt));

        if (dragging.xNum) dragging.xNum.value = nx;
        if (dragging.xRng) dragging.xRng.value = nx;
        if (dragging.yNum) dragging.yNum.value = ny;
        if (dragging.yRng) dragging.yRng.value = ny;
        applyLiveNotaPreview();
    }

    function onPointerUp() {
        if (dragging && dragging.moved && dragging.preSnap) {
            pushUndoSnapshot(dragging.preSnap);
        }
        dragging = null;
    }

    document.addEventListener('pointerdown', onPointerDown);
    document.addEventListener('pointermove', onPointerMove);
    document.addEventListener('pointerup', onPointerUp);

    document.addEventListener('dblclick', (e) => {
        if (!__notaDragMode) return;
        const keyEl = e.target.closest('.nota-text-node[data-nota-drag="1"]');
        if (keyEl) {
            selectNotaElement(keyEl);
            const inp = document.getElementById('dragSelectedTextInp');
            inp?.focus();
            inp?.select();
        }
    });

    document.addEventListener('keydown', (e) => {
        const tag = (document.activeElement?.tagName || '').toUpperCase();
        const inInput = tag === 'INPUT' || tag === 'TEXTAREA';
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z' && !inInput) {
            const modalOpen = !document.getElementById('notaDragModal')?.classList.contains('hidden');
            if (modalOpen && __dragUndoStack.length > 0) {
                e.preventDefault();
                undoNotaDrag();
            }
        } else if ((e.key === 'Delete' || e.key === 'Backspace') && !inInput && __notaDragMode && __selectedNotaKey) {
            e.preventDefault();
            hideSelectedNotaElement();
        } else if (e.key === 'Escape') {
            const modalOpen = !document.getElementById('notaDragModal')?.classList.contains('hidden');
            if (modalOpen) closeNotaDragModal();
        }
    });
})();

document.addEventListener('DOMContentLoaded', () => {
    fitPreviewFrames();
    if (window.ResizeObserver) {
        const ro = new ResizeObserver(fitPreviewFrames);
        const nOuter = document.getElementById('notaPreviewFitOuter');
        const sOuter = document.getElementById('sjPreviewFitOuter');
        if (nOuter) ro.observe(nOuter);
        if (sOuter) ro.observe(sOuter);
    }
    window.addEventListener('resize', fitPreviewFrames);
});
</script>
@endpush
@endsection
