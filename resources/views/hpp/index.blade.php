@php
    use App\Services\NotaFormatter;
    $initMode = old('mode', $loaded?->mode ?? 'area');
    $initProductId = (string) old('selected_product_id', $loaded?->product_id ?? '');
    $inp = $loaded?->inputs_json ?? [];
@endphp
@extends('layouts.app')

@section('title', 'Kalkulator HPP Percetakan')
@section('heading', 'Kalkulator HPP Percetakan')
@section('subheading', 'Ambil bahan dari Master Bahan, hitung modal produksi & cek rekomendasi harga jual')

@section('content')
<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    {{-- Form Kalkulator HPP --}}
    <div class="xl:col-span-2 space-y-4">
        <form method="POST" action="{{ route('hpp.store') }}" id="hppForm" class="sakinah-card p-4 sm:p-5 space-y-5">
            @csrf
            <input type="hidden" name="mode" id="hppModeInput" value="{{ $initMode }}">

            {{-- Bar Judul Langkah & Tombol Panduan --}}
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EFE9E0] pb-3.5">
                <div>
                    <div class="text-sm font-extrabold text-[#241414]">Hitung Modal &amp; Harga Jual dalam 3 Langkah</div>
                    <p class="text-[11px] text-[#6E5C59]">1. Pilih bahan dari list &rarr; 2. Isi ukuran &amp; biaya &rarr; 3. Lihat rekomendasi harga jual.</p>
                </div>
                <button type="button" onclick="openHppGuide()" class="btn-paper py-1.5 px-3 text-xs">
                    <svg class="h-3.5 w-3.5 text-[#0E94D4]" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    <span>Panduan Singkat</span>
                </button>
            </div>

            {{-- LANGKAH 1: PILIH DARI LIST BAHAN + CONTOH CEPAT --}}
            <div class="rounded-xl border border-[#E6DFD5] bg-[#FAF7F2] p-3.5 sm:p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-[#3B2322]">1. Ambil dari List Bahan &amp; Layanan</span>
                    <a href="{{ route('products.index') }}" class="text-[11px] font-semibold text-[#0E94D4] hover:underline">Kelola List Bahan &rarr;</a>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label class="sakinah-label">Pilih Bahan / Barang yang Sudah Ada</label>
                        <select name="selected_product_id" id="hppProductSelect" onchange="applySelectedProduct(true)" class="sakinah-input">
                            <option value="">-- Hitung Manual (belum pilih dari list bahan) --</option>
                            @foreach ($products as $prod)
                                <option value="{{ $prod->id }}" @selected($initProductId === (string) $prod->id)>
                                    [{{ $prod->code }}] {{ $prod->name }} — Modal {{ NotaFormatter::rupiah($prod->cost_price) }} · Jual {{ NotaFormatter::rupiah($prod->price) }} / {{ $prod->pricing_unit === 'm2' ? 'm²' : $prod->unit_label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="sakinah-label">Jumlah Order (Qty)</label>
                        <input type="number" min="1" name="qty" id="hppQty" required value="{{ old('qty', $loaded?->qty ?? 1) }}" oninput="calcHpp()" class="sakinah-input font-mono">
                    </div>
                </div>

                {{-- Info Bahan Terpilih --}}
                <div id="selectedProductCard" class="hidden rounded-xl border border-[#D9D0C4] bg-white px-3.5 py-2.5 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span id="spCodeBadge" class="rounded bg-[#3B2322] px-2 py-0.5 font-mono text-[10px] font-bold text-white"></span>
                            <span id="spNameText" class="font-bold text-[#241414]"></span>
                            <span id="spUnitBadge" class="rounded-full bg-[#F3EFE8] px-2 py-0.5 text-[10px] font-semibold text-[#5C4B48]"></span>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 font-mono text-[11px]">
                            <span class="text-[#6E5C59]">Modal List: <strong id="spCostText" class="text-[#241414]">Rp 0</strong></span>
                            <span class="text-[#0E94D4]">Harga Jual List: <strong id="spSellText">Rp 0</strong></span>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="sakinah-label">Nama Pekerjaan / Catatan Order</label>
                    <input type="text" name="title" id="hppTitle" required value="{{ old('title', $loaded?->title ?? 'Spanduk Flexy China') }}" placeholder="Contoh: Spanduk Promo / Stiker A3+ Vinyl" oninput="markTitleEdited()" class="sakinah-input">
                </div>

                {{-- Template Cepat --}}
                <div class="flex flex-wrap items-center gap-1.5 pt-0.5 text-[11px]">
                    <span class="font-bold text-[#5C4B48] mr-1">Contoh Cepat:</span>
                    <button type="button" onclick="applyQuickPreset('banner')" class="btn-paper py-1 px-2.5 text-[11px]">Spanduk 3&times;1 m</button>
                    <button type="button" onclick="applyQuickPreset('sticker')" class="btn-paper py-1 px-2.5 text-[11px]">Stiker Vinyl 1&times;1 m</button>
                    <button type="button" onclick="applyQuickPreset('card')" class="btn-paper py-1 px-2.5 text-[11px]">Kartu Nama (100 pcs)</button>
                    <button type="button" onclick="applyQuickPreset('brochure')" class="btn-paper py-1 px-2.5 text-[11px]">Brosur A4 (500 lmbr)</button>
                </div>
            </div>

            {{-- LANGKAH 2: MODE HITUNG --}}
            <div class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#EFE9E0] pb-3">
                    <div>
                        <div class="text-xs font-extrabold uppercase tracking-wider text-[#3B2322]">2. Jenis Mesin &amp; Rincian Biaya</div>
                        <p class="text-[11px] text-[#6E5C59]">Otomatis menyesuaikan saat memilih bahan, atau ganti manual sesuai kebutuhan.</p>
                    </div>
                    <div class="flex w-full rounded-xl bg-[#F3EFE8] p-1 text-xs sm:inline-flex sm:w-auto">
                        <button type="button" id="tabArea" onclick="switchHppMode('area')" class="flex-1 rounded-lg px-3.5 py-2 font-bold cursor-pointer transition sm:flex-initial">
                            Mode 1: Meteran (m&sup2;)
                        </button>
                        <button type="button" id="tabSheet" onclick="switchHppMode('sheet')" class="flex-1 rounded-lg px-3.5 py-2 font-bold cursor-pointer transition sm:flex-initial">
                            Mode 2: Lembaran / Satuan
                        </button>
                    </div>
                </div>

                {{-- MODE 1: AREA / METERAN --}}
                <div id="panelArea" class="space-y-4">
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div>
                            <label class="sakinah-label">Lebar</label>
                            <input type="number" step="any" min="0.01" name="width" id="aWidth" value="{{ old('width', $inp['width'] ?? 300) }}" oninput="calcHpp()" class="sakinah-input font-mono">
                        </div>
                        <div>
                            <label class="sakinah-label">Tinggi</label>
                            <input type="number" step="any" min="0.01" name="height" id="aHeight" value="{{ old('height', $inp['height'] ?? 100) }}" oninput="calcHpp()" class="sakinah-input font-mono">
                        </div>
                        <div>
                            <label class="sakinah-label">Satuan Ukuran</label>
                            <select name="dim_unit" id="aUnit" onchange="calcHpp()" class="sakinah-input">
                                @foreach (['cm', 'm', 'mm'] as $u)
                                    <option value="{{ $u }}" @selected(old('dim_unit', $inp['dim_unit'] ?? 'cm') === $u)>{{ $u }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="sakinah-label flex items-center justify-between">
                                <span>Sisa Bahan / Waste</span>
                                <span class="rounded bg-[#F3EFE8] px-1.5 py-0.5 text-[9px] font-bold text-[#3B2322]">%</span>
                            </label>
                            <input type="number" step="1" min="0" name="waste_percent" id="aWaste" value="{{ old('waste_percent', $inp['waste_percent'] ?? 10) }}" oninput="calcHpp()" class="sakinah-input font-mono">
                            <p class="mt-1 text-[10px] text-[#6E5C59]">Cadangan potongan pinggir (umumnya 5–15%).</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label class="sakinah-label flex items-center justify-between">
                                <span>Modal Bahan</span>
                                <span class="rounded bg-sky-50 px-1.5 py-0.5 text-[9px] font-bold text-[#0E94D4]">per m&sup2;</span>
                            </label>
                            <input type="number" min="0" name="material_cost_m2" id="aMat" value="{{ old('material_cost_m2', $inp['material_cost_m2'] ?? 11500) }}" oninput="calcHpp()" class="sakinah-input font-mono">
                            <p class="mt-1 text-[10px] text-[#6E5C59]">Terisi otomatis jika memilih bahan m&sup2; di atas.</p>
                        </div>
                        <div>
                            <label class="sakinah-label flex items-center justify-between">
                                <span>Biaya Tinta</span>
                                <span class="rounded bg-sky-50 px-1.5 py-0.5 text-[9px] font-bold text-[#0E94D4]">per m&sup2;</span>
                            </label>
                            <input type="number" min="0" name="ink_cost_m2" id="aInk" value="{{ old('ink_cost_m2', $inp['ink_cost_m2'] ?? 2200) }}" oninput="calcHpp()" class="sakinah-input font-mono">
                            <p class="mt-1 text-[10px] text-[#6E5C59]">Estimasi pemakaian tinta tiap 1 m&sup2; cetak.</p>
                        </div>
                        <div>
                            <label class="sakinah-label flex items-center justify-between">
                                <span>Finishing</span>
                                <span class="rounded bg-amber-50 px-1.5 py-0.5 text-[9px] font-bold text-amber-800">per pcs</span>
                            </label>
                            <input type="number" min="0" name="finishing_per_pcs" id="aFin" value="{{ old('finishing_per_pcs', $inp['finishing_per_pcs'] ?? 3000) }}" oninput="calcHpp()" class="sakinah-input font-mono">
                            <p class="mt-1 text-[10px] text-[#6E5C59]">Contoh: mata ayam / lem / selongsong per lembar.</p>
                        </div>
                        <div>
                            <label class="sakinah-label flex items-center justify-between">
                                <span>Listrik, Mesin &amp; Operator</span>
                                <span class="rounded bg-[#F3EFE8] px-1.5 py-0.5 text-[9px] font-bold text-[#3B2322]">Total Order</span>
                            </label>
                            <input type="number" min="0" name="labor_machine_total" id="aLabor" value="{{ old('labor_machine_total', $inp['labor_machine_total'] ?? 5000) }}" oninput="calcHpp()" class="sakinah-input font-mono">
                        </div>
                        <div>
                            <label class="sakinah-label flex items-center justify-between">
                                <span>Biaya Desain</span>
                                <span class="rounded bg-[#F3EFE8] px-1.5 py-0.5 text-[9px] font-bold text-[#3B2322]">Total Order</span>
                            </label>
                            <input type="number" min="0" name="design_fee" id="aDesign" value="{{ old('design_fee', $inp['design_fee'] ?? 0) }}" oninput="calcHpp()" class="sakinah-input font-mono">
                        </div>
                    </div>
                </div>

                {{-- MODE 2: LEMBARAN / A3+ & SATUAN --}}
                <div id="panelSheet" class="hidden space-y-4">
                    <div class="rounded-xl border border-[#E6DFD5] bg-[#FAF7F2] p-3 text-xs flex flex-wrap items-center justify-between gap-2">
                        <span class="font-bold text-[#3B2322]">Ukuran Kertas / Media Cetak:</span>
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" onclick="setMedia(32, 48)" class="btn-paper py-1 px-2.5 text-[11px]">A3+ (32&times;48 cm)</button>
                            <button type="button" onclick="setMedia(31, 47)" class="btn-paper py-1 px-2.5 text-[11px]">Area Cetak A3+ (31&times;47)</button>
                            <button type="button" onclick="setMedia(65, 100)" class="btn-paper py-1 px-2.5 text-[11px]">Plano (65&times;100)</button>
                            <button type="button" onclick="setMedia(79, 109)" class="btn-paper py-1 px-2.5 text-[11px]">Plano Besar (79&times;109)</button>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-6">
                        <div>
                            <label class="sakinah-label">Lebar Kertas (cm)</label>
                            <input type="number" step="any" min="1" name="sheet_width_cm" id="sSheetW" value="{{ old('sheet_width_cm', $inp['sheet_width_cm'] ?? 31) }}" oninput="calcHpp()" class="sakinah-input font-mono">
                        </div>
                        <div>
                            <label class="sakinah-label">Tinggi Kertas (cm)</label>
                            <input type="number" step="any" min="1" name="sheet_height_cm" id="sSheetH" value="{{ old('sheet_height_cm', $inp['sheet_height_cm'] ?? 47) }}" oninput="calcHpp()" class="sakinah-input font-mono">
                        </div>
                        <div>
                            <label class="sakinah-label">Lebar Jadi (cm)</label>
                            <input type="number" step="any" min="0.5" name="item_width_cm" id="sItemW" value="{{ old('item_width_cm', $inp['item_width_cm'] ?? 9) }}" oninput="calcHpp()" class="sakinah-input font-mono">
                        </div>
                        <div>
                            <label class="sakinah-label">Tinggi Jadi (cm)</label>
                            <input type="number" step="any" min="0.5" name="item_height_cm" id="sItemH" value="{{ old('item_height_cm', $inp['item_height_cm'] ?? 5.5) }}" oninput="calcHpp()" class="sakinah-input font-mono">
                        </div>
                        <div>
                            <label class="sakinah-label">Spasi Potong (mm)</label>
                            <input type="number" step="any" min="0" name="bleed_mm" id="sBleed" value="{{ old('bleed_mm', $inp['bleed_mm'] ?? 3) }}" oninput="calcHpp()" class="sakinah-input font-mono">
                            <p class="mt-1 text-[10px] text-[#6E5C59]">Bleed antar desain.</p>
                        </div>
                        <div>
                            <label class="sakinah-label">Muat / Lembar</label>
                            <input type="number" min="0" name="fit_per_sheet" id="sFit" value="{{ old('fit_per_sheet', $inp['fit_per_sheet'] ?? 0) }}" oninput="calcHpp()" class="sakinah-input font-mono">
                            <p class="mt-1 text-[10px] text-[#6E5C59]">0 = hitung otomatis.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label class="sakinah-label flex items-center justify-between">
                                <span>Kertas Cadangan (Insheet)</span>
                                <span class="rounded bg-[#F3EFE8] px-1.5 py-0.5 text-[9px] font-bold text-[#3B2322]">Lembar</span>
                            </label>
                            <input type="number" min="0" name="insheet_sheets" id="sInsheet" value="{{ old('insheet_sheets', $inp['insheet_sheets'] ?? 5) }}" oninput="calcHpp()" class="sakinah-input font-mono">
                            <p class="mt-1 text-[10px] text-[#6E5C59]">Cadangan kertas untuk test warna / setting.</p>
                        </div>
                        <div>
                            <label class="sakinah-label flex items-center justify-between">
                                <span>Modal Kertas / Bahan</span>
                                <span class="rounded bg-sky-50 px-1.5 py-0.5 text-[9px] font-bold text-[#0E94D4]">per Lembar</span>
                            </label>
                            <input type="number" min="0" name="paper_cost_sheet" id="sPaper" value="{{ old('paper_cost_sheet', $inp['paper_cost_sheet'] ?? 2600) }}" oninput="calcHpp()" class="sakinah-input font-mono">
                            <p class="mt-1 text-[10px] text-[#6E5C59]">Terisi otomatis jika pilih bahan pcs/lembaran.</p>
                        </div>
                        <div>
                            <label class="sakinah-label flex items-center justify-between">
                                <span>Ongkos Cetak / Klik</span>
                                <span class="rounded bg-sky-50 px-1.5 py-0.5 text-[9px] font-bold text-[#0E94D4]">per Lmbr/Sisi</span>
                            </label>
                            <input type="number" min="0" name="print_cost_sheet" id="sClick" value="{{ old('print_cost_sheet', $inp['print_cost_sheet'] ?? 1500) }}" oninput="calcHpp()" class="sakinah-input font-mono">
                            <p class="mt-1 text-[10px] text-[#6E5C59]">Biaya cetak mesin per 1 lembar per sisi.</p>
                        </div>
                        <div>
                            <label class="sakinah-label">Sisi Cetak</label>
                            <select name="print_sides" id="sSides" onchange="calcHpp()" class="sakinah-input">
                                <option value="1" @selected(old('print_sides', $inp['print_sides'] ?? 1) == 1)>1 Sisi</option>
                                <option value="2" @selected(old('print_sides', $inp['print_sides'] ?? 1) == 2)>2 Sisi (Bolak-balik)</option>
                            </select>
                        </div>
                        <div>
                            <label class="sakinah-label flex items-center justify-between">
                                <span>Biaya Plat / Setup</span>
                                <span class="rounded bg-[#F3EFE8] px-1.5 py-0.5 text-[9px] font-bold text-[#3B2322]">Total Order</span>
                            </label>
                            <input type="number" min="0" name="setup_plate_cost" id="sPlate" value="{{ old('setup_plate_cost', $inp['setup_plate_cost'] ?? 0) }}" oninput="calcHpp()" class="sakinah-input font-mono">
                        </div>
                        <div>
                            <label class="sakinah-label flex items-center justify-between">
                                <span>Finishing / Potong / Laminasi</span>
                                <span class="rounded bg-[#F3EFE8] px-1.5 py-0.5 text-[9px] font-bold text-[#3B2322]">Total Order</span>
                            </label>
                            <input type="number" min="0" name="finishing_total" id="sFin" value="{{ old('finishing_total', $inp['finishing_total'] ?? 15000) }}" oninput="calcHpp()" class="sakinah-input font-mono">
                        </div>
                    </div>
                </div>
            </div>

            {{-- LANGKAH 3: TARGET LABA & OPSI SIMPAN --}}
            <div class="rounded-xl border border-[#E6DFD5] bg-[#FAF7F2] p-4 space-y-3">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div class="space-y-1.5 w-full sm:w-auto">
                        <label class="sakinah-label">3. Target Laba (Margin % dari Harga Jual)</label>
                        <div class="flex flex-wrap items-center gap-2">
                            <input type="number" step="0.5" min="0" max="95" name="margin_percent" id="hppMargin" value="{{ old('margin_percent', $loaded?->margin_percent ?? 35) }}" oninput="calcHpp()" class="sakinah-input font-mono w-28">
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ([25, 35, 40, 50] as $m)
                                    <button type="button" onclick="setMargin({{ $m }})" class="btn-paper py-1.5 px-2.5 text-[11px]">{{ $m }}%</button>
                                @endforeach
                            </div>
                        </div>
                        <p class="text-[11px] text-[#6E5C59]">Contoh: Margin <strong>35%</strong> berarti 35% dari harga jual adalah laba kotor Anda.</p>
                    </div>

                    <div class="text-xs space-y-1.5">
                        <label id="optSaveNewWrap" class="inline-flex items-center gap-2 cursor-pointer font-semibold text-[#3B2322]">
                            <input type="checkbox" name="save_as_product" id="chkSaveAsProduct" value="1" class="rounded border-[#DDD5CA]">
                            <span>Sekalian simpan sebagai bahan baru di Master Bahan</span>
                        </label>
                        <label id="optUpdateExistingWrap" class="hidden items-center gap-2 cursor-pointer font-semibold text-[#0E94D4]">
                            <input type="checkbox" name="update_selected_product" id="chkUpdateProduct" value="1" class="rounded border-[#DDD5CA]">
                            <span>Perbarui harga modal &amp; harga jual bahan terpilih di Master Bahan</span>
                        </label>
                    </div>
                </div>
            </div>

            {{-- Hasil Kalkulasi Real-time --}}
            <div class="rounded-2xl bg-[#241414] p-5 text-white space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-[#C7B8B1]">Total Modal (HPP)</div>
                        <div id="outTotalHpp" class="mt-1 font-mono text-2xl font-extrabold text-white tabular-nums">Rp 0</div>
                        <div id="outHppPerUnit" class="mt-0.5 text-xs text-[#C7B8B1] font-mono">Rp 0 / pcs</div>
                        <div id="outHppPerM2" class="mt-0.5 text-[11px] text-[#94827C] font-mono"></div>
                    </div>
                    <div>
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-[#0E94D4]">Rekomendasi Harga Jual</div>
                        <div id="outRecTotal" class="mt-1 font-mono text-2xl font-extrabold text-[#0E94D4] tabular-nums">Rp 0</div>
                        <div id="outRecUnit" class="mt-0.5 text-xs text-sky-200 font-mono">Rp 0 / pcs</div>
                        <div id="outRecM2" class="mt-0.5 text-[11px] text-sky-300/90 font-mono"></div>
                    </div>
                    <div>
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-[#E8D400]">Estimasi Laba Kotor</div>
                        <div id="outProfit" class="mt-1 font-mono text-2xl font-extrabold text-[#E8D400] tabular-nums">Rp 0</div>
                        <div id="outSpecMeta" class="mt-0.5 text-xs text-[#C7B8B1]">-</div>
                    </div>
                </div>

                {{-- Perbandingan dengan Harga List Bahan --}}
                <div id="catalogCompareBar" class="hidden rounded-xl border border-white/15 bg-white/6 px-3.5 py-2.5 text-xs">
                    <span id="catalogCompareText"></span>
                </div>

                <div id="outBreakdown" class="border-t border-white/10 pt-3 flex flex-wrap gap-4 text-xs text-[#D6CAC3]"></div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2">
                <button type="submit" class="btn-paper">Simpan ke Riwayat HPP</button>
                <button type="submit" name="create_order" value="1" class="btn-magenta">Simpan &amp; Buat Order dari Hitungan Ini &rarr;</button>
            </div>
        </form>
    </div>

    {{-- Riwayat Perhitungan Tersimpan --}}
    <div class="sakinah-card overflow-hidden flex flex-col">
        <div class="border-b border-[#E6DFD5] px-5 py-3.5">
            <h2 class="text-sm font-bold text-[#241414]">Riwayat Hitungan HPP</h2>
            <p class="text-[11px] text-[#6E5C59]">Klik untuk memuat kembali parameter atau buat order langsung.</p>
        </div>
        <div class="divide-y divide-[#EFE9E0] flex-1 overflow-y-auto max-h-[750px]">
            @forelse ($history as $h)
                <div class="p-4 space-y-2 hover:bg-[#FAF7F2]">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-[#241414]">{{ $h->title }}</div>
                            <div class="text-[11px] text-[#6E5C59]">
                                {{ $h->mode === 'area' ? 'Mode Meteran (m²)' : 'Mode Lembaran' }} · Qty {{ $h->qty }} · Margin {{ $h->margin_percent }}%
                            </div>
                            @if ($h->product)
                                <div class="mt-1 inline-flex items-center gap-1 rounded bg-[#F3EFE8] px-1.5 py-0.5 text-[10px] font-semibold text-[#3B2322]">
                                    <span class="font-mono">[{{ $h->product->code }}]</span>
                                    <span>{{ $h->product->name }}</span>
                                </div>
                            @endif
                        </div>
                        <span class="shrink-0 rounded bg-[#F3EFE8] px-2 py-0.5 font-mono text-[10px] font-bold text-[#3B2322]">
                            HPP {{ NotaFormatter::rupiah($h->total_hpp) }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-semibold text-[#0E94D4]">Jual: {{ NotaFormatter::rupiah($h->recommended_price_total) }}</span>
                        <span class="font-semibold text-emerald-700">Laba: {{ NotaFormatter::rupiah($h->estimated_profit) }}</span>
                    </div>
                    <div class="flex items-center justify-between pt-1 text-[11px]">
                        <div class="flex gap-2">
                            <a href="{{ route('hpp.index', ['load' => $h->id]) }}" class="font-bold text-[#3B2322] hover:underline">Muat</a>
                            <a href="{{ route('orders.create', ['hpp_id' => $h->id]) }}" class="font-bold text-[#B80C6E] hover:underline">Buat Order</a>
                        </div>
                        <form method="POST"
                              action="{{ route('hpp.destroy', $h) }}"
                              data-confirm="Riwayat perhitungan HPP ini akan dihapus."
                              data-confirm-title="Hapus Hitungan HPP?"
                              data-confirm-label="Judul Hitungan"
                              data-confirm-detail="{{ $h->title }}"
                              data-confirm-button="Ya, Hapus"
                              data-confirm-tone="danger">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-rose-600 hover:underline cursor-pointer">Hapus</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-[#6E5C59]">Belum ada hitungan HPP tersimpan.</div>
            @endforelse
        </div>
    </div>
</div>

@push('scripts')
<script>
const HPP_PRODUCTS = @json($products->values());
const HPP_PRODUCT_MAP = {};
HPP_PRODUCTS.forEach(p => { HPP_PRODUCT_MAP[String(p.id)] = p; });

let currentMode = '{{ $initMode }}';
let titleManuallyEdited = {{ $loaded ? 'true' : 'false' }};

function rp(n) {
    return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID');
}

function markTitleEdited() {
    titleManuallyEdited = true;
}

function openHppGuide() {
    window.sakinahAlert({
        title: 'Cara Mudah Pakai Kalkulator HPP',
        message: '1) Pilih barang dari List Bahan agar modal bahan terisi otomatis. 2) Pilih Meteran (spanduk/stiker meteran) atau Lembaran (A3+/brosur/kartu nama), lalu isi ukuran, jumlah, dan biaya lain. 3) Atur Target Margin (misal 35% berarti 35% dari harga jual adalah laba Anda). Klik "Buat Order" jika ingin langsung jadi nota.',
        detailLabel: 'Tips Cepat',
        detail: 'Perhatikan badge satuan di tiap kolom: [per m²], [per Lembar], [per pcs], atau [Total Order].',
        confirmText: 'Siap, Mengerti',
        tone: 'info',
    });
}

function applySelectedProduct(fillCosts = true) {
    const sel = document.getElementById('hppProductSelect');
    const p = HPP_PRODUCT_MAP[String(sel?.value || '')] || null;
    const card = document.getElementById('selectedProductCard');
    const optNew = document.getElementById('optSaveNewWrap');
    const optUpd = document.getElementById('optUpdateExistingWrap');
    const chkNew = document.getElementById('chkSaveAsProduct');
    const chkUpd = document.getElementById('chkUpdateProduct');

    if (!p) {
        if (card) card.classList.add('hidden');
        if (optNew) optNew.classList.remove('hidden');
        if (optUpd) {
            optUpd.classList.add('hidden');
            optUpd.classList.remove('inline-flex');
        }
        if (chkUpd) chkUpd.checked = false;
        calcHpp();
        return;
    }

    if (card) {
        card.classList.remove('hidden');
        document.getElementById('spCodeBadge').textContent = p.code;
        document.getElementById('spNameText').textContent = p.name;
        document.getElementById('spUnitBadge').textContent = p.pricing_unit === 'm2' ? 'Hitung per m²' : 'Hitung per ' + p.unit_label;
        document.getElementById('spCostText').textContent = rp(p.cost_price) + (p.pricing_unit === 'm2' ? '/m²' : '/' + p.unit_label);
        document.getElementById('spSellText').textContent = rp(p.price) + (p.pricing_unit === 'm2' ? '/m²' : '/' + p.unit_label);
    }

    if (optNew) optNew.classList.add('hidden');
    if (chkNew) chkNew.checked = false;
    if (optUpd) {
        optUpd.classList.remove('hidden');
        optUpd.classList.add('inline-flex');
    }

    if (fillCosts) {
        const titleEl = document.getElementById('hppTitle');
        if (titleEl && (!titleManuallyEdited || !titleEl.value.trim())) {
            titleEl.value = p.name;
            titleManuallyEdited = false;
        }
        if (p.pricing_unit === 'm2') {
            document.getElementById('aMat').value = p.cost_price || 0;
            switchHppMode('area');
        } else {
            document.getElementById('sPaper').value = p.cost_price || 0;
            switchHppMode('sheet');
        }
    } else {
        calcHpp();
    }
}

function findProductByCodeOrUnit(code, unit) {
    return HPP_PRODUCTS.find(p => p.code === code) || HPP_PRODUCTS.find(p => p.pricing_unit === unit) || null;
}

function applyQuickPreset(type) {
    const sel = document.getElementById('hppProductSelect');
    const titleEl = document.getElementById('hppTitle');
    titleManuallyEdited = false;

    if (type === 'banner') {
        const p = findProductByCodeOrUnit('0200200003', 'm2');
        if (sel) sel.value = p ? String(p.id) : '';
        titleEl.value = p ? `${p.name} 3x1 m` : 'Spanduk Flexy China 3x1 m';
        document.getElementById('hppQty').value = 1;
        document.getElementById('aWidth').value = 300;
        document.getElementById('aHeight').value = 100;
        document.getElementById('aUnit').value = 'cm';
        document.getElementById('aWaste').value = 10;
        document.getElementById('aMat').value = p ? p.cost_price : 11500;
        document.getElementById('aInk').value = 2200;
        document.getElementById('aFin').value = 3000;
        document.getElementById('aLabor').value = 5000;
        document.getElementById('aDesign').value = 0;
        switchHppMode('area');
    } else if (type === 'sticker') {
        const p = findProductByCodeOrUnit('STIK-VINYL', 'm2');
        if (sel) sel.value = p ? String(p.id) : '';
        titleEl.value = p ? `${p.name} 1x1 m` : 'Stiker Vinyl 1x1 m';
        document.getElementById('hppQty').value = 1;
        document.getElementById('aWidth').value = 100;
        document.getElementById('aHeight').value = 100;
        document.getElementById('aUnit').value = 'cm';
        document.getElementById('aWaste').value = 10;
        document.getElementById('aMat').value = p ? p.cost_price : 36000;
        document.getElementById('aInk').value = 3500;
        document.getElementById('aFin').value = 0;
        document.getElementById('aLabor').value = 5000;
        document.getElementById('aDesign').value = 0;
        switchHppMode('area');
    } else if (type === 'card') {
        const p = findProductByCodeOrUnit('AP260-A3', 'pcs');
        if (sel) sel.value = p ? String(p.id) : '';
        titleEl.value = 'Kartu Nama Art Carton 260gr';
        document.getElementById('hppQty').value = 100;
        document.getElementById('sSheetW').value = 31;
        document.getElementById('sSheetH').value = 47;
        document.getElementById('sItemW').value = 9;
        document.getElementById('sItemH').value = 5.5;
        document.getElementById('sBleed').value = 3;
        document.getElementById('sFit').value = 0;
        document.getElementById('sInsheet').value = 2;
        document.getElementById('sPaper').value = p ? p.cost_price : 2600;
        document.getElementById('sClick').value = 1500;
        document.getElementById('sSides').value = 1;
        document.getElementById('sPlate').value = 0;
        document.getElementById('sFin').value = 6000;
        switchHppMode('sheet');
    } else if (type === 'brochure') {
        const p = findProductByCodeOrUnit('BROSUR-A4', 'pcs');
        if (sel) sel.value = p ? String(p.id) : '';
        titleEl.value = 'Brosur A4 Art Paper 150gr';
        document.getElementById('hppQty').value = 500;
        document.getElementById('sSheetW').value = 31;
        document.getElementById('sSheetH').value = 47;
        document.getElementById('sItemW').value = 21;
        document.getElementById('sItemH').value = 29.7;
        document.getElementById('sBleed').value = 3;
        document.getElementById('sFit').value = 0;
        document.getElementById('sInsheet').value = 10;
        document.getElementById('sPaper').value = p ? p.cost_price : 1300;
        document.getElementById('sClick').value = 1500;
        document.getElementById('sSides').value = 2;
        document.getElementById('sPlate').value = 0;
        document.getElementById('sFin').value = 15000;
        switchHppMode('sheet');
    }

    applySelectedProduct(false);
}

function switchHppMode(mode) {
    currentMode = mode;
    document.getElementById('hppModeInput').value = mode;
    document.getElementById('panelArea').classList.toggle('hidden', mode !== 'area');
    document.getElementById('panelSheet').classList.toggle('hidden', mode !== 'sheet');

    const tA = document.getElementById('tabArea');
    const tS = document.getElementById('tabSheet');
    tA.className = mode === 'area'
        ? 'flex-1 rounded-lg px-3.5 py-2 font-bold bg-white text-[#3B2322] shadow-2xs cursor-pointer transition sm:flex-initial'
        : 'flex-1 rounded-lg px-3.5 py-2 font-bold text-[#6E5C59] cursor-pointer transition sm:flex-initial';
    tS.className = mode === 'sheet'
        ? 'flex-1 rounded-lg px-3.5 py-2 font-bold bg-white text-[#3B2322] shadow-2xs cursor-pointer transition sm:flex-initial'
        : 'flex-1 rounded-lg px-3.5 py-2 font-bold text-[#6E5C59] cursor-pointer transition sm:flex-initial';
    calcHpp();
}

function setMedia(w, h) {
    document.getElementById('sSheetW').value = w;
    document.getElementById('sSheetH').value = h;
    calcHpp();
}

function setMargin(m) {
    document.getElementById('hppMargin').value = m;
    calcHpp();
}

function toCm(val, u) {
    const n = parseFloat(val) || 0;
    if (u === 'm') return n * 100;
    if (u === 'mm') return n / 10;
    return n;
}

function calcHpp() {
    const qty = Math.max(1, parseInt(document.getElementById('hppQty').value) || 1);
    const marginPct = Math.min(95, Math.max(0, parseFloat(document.getElementById('hppMargin').value) || 0));

    let totalHpp = 0;
    let totalArea = 0;
    let breakdown = [];
    let meta = '';

    if (currentMode === 'area') {
        const wCm = toCm(document.getElementById('aWidth').value, document.getElementById('aUnit').value);
        const hCm = toCm(document.getElementById('aHeight').value, document.getElementById('aUnit').value);
        const areaPerUnit = Math.max(0.0001, (wCm / 100) * (hCm / 100));
        totalArea = areaPerUnit * qty;
        const wastePct = Math.max(0, parseFloat(document.getElementById('aWaste').value) || 0);
        const billArea = totalArea * (1 + wastePct / 100);

        const matCost = Math.round(billArea * (parseFloat(document.getElementById('aMat').value) || 0));
        const inkCost = Math.round(totalArea * (parseFloat(document.getElementById('aInk').value) || 0));
        const finCost = Math.round(qty * (parseFloat(document.getElementById('aFin').value) || 0));
        const otherCost = Math.round((parseFloat(document.getElementById('aLabor').value) || 0) + (parseFloat(document.getElementById('aDesign').value) || 0));

        totalHpp = matCost + inkCost + finCost + otherCost;
        breakdown = [
            `Bahan (+Waste): ${rp(matCost)}`,
            `Tinta: ${rp(inkCost)}`,
            `Finishing: ${rp(finCost)}`,
            `Mesin/Desain: ${rp(otherCost)}`,
        ];
        meta = `Luas: ${totalArea.toFixed(2)} m² · +Waste: ${billArea.toFixed(2)} m²`;
    } else {
        const sw = Math.max(1, parseFloat(document.getElementById('sSheetW').value) || 31);
        const sh = Math.max(1, parseFloat(document.getElementById('sSheetH').value) || 47);
        const iw = Math.max(0.5, parseFloat(document.getElementById('sItemW').value) || 9);
        const ih = Math.max(0.5, parseFloat(document.getElementById('sItemH').value) || 5.5);
        const b = Math.max(0, parseFloat(document.getElementById('sBleed').value) || 0) / 10;

        const manualFit = parseInt(document.getElementById('sFit').value) || 0;
        const fitNormal = Math.floor(sw / (iw + b)) * Math.floor(sh / (ih + b));
        const fitRot = Math.floor(sw / (ih + b)) * Math.floor(sh / (iw + b));
        const fit = manualFit > 0 ? manualFit : Math.max(1, fitNormal, fitRot);

        const netSheets = Math.ceil(qty / fit);
        const insheet = Math.max(0, parseInt(document.getElementById('sInsheet').value) || 0);
        const totalSheets = netSheets + insheet;

        const paperCost = Math.round(totalSheets * (parseFloat(document.getElementById('sPaper').value) || 0));
        const sides = parseInt(document.getElementById('sSides').value) === 2 ? 2 : 1;
        const clickCost = Math.round(totalSheets * (parseFloat(document.getElementById('sClick').value) || 0) * sides);
        const otherCost = Math.round((parseFloat(document.getElementById('sPlate').value) || 0) + (parseFloat(document.getElementById('sFin').value) || 0));

        totalHpp = paperCost + clickCost + otherCost;
        breakdown = [
            `Kertas: ${rp(paperCost)}`,
            `Cetak (${sides} sisi): ${rp(clickCost)}`,
            `Setup & Finishing: ${rp(otherCost)}`,
        ];
        meta = `Muat ${fit} pcs/lmbr · Butuh ${netSheets} + ${insheet} cadangan = ${totalSheets} lmbr`;
    }

    const hppUnit = Math.round(totalHpp / qty);
    const recTotal = marginPct >= 95 ? totalHpp : Math.round(totalHpp / (1 - marginPct / 100));
    const recUnit = Math.round(recTotal / qty);
    const profit = recTotal - totalHpp;

    document.getElementById('outTotalHpp').textContent = rp(totalHpp);
    document.getElementById('outHppPerUnit').textContent = `${rp(hppUnit)} / pcs`;
    document.getElementById('outRecTotal').textContent = rp(recTotal);
    document.getElementById('outRecUnit').textContent = `${rp(recUnit)} / pcs`;
    document.getElementById('outProfit').textContent = rp(profit);
    document.getElementById('outSpecMeta').textContent = meta;
    document.getElementById('outBreakdown').innerHTML = breakdown.map(x => `<span>${x}</span>`).join('');

    const hppM2El = document.getElementById('outHppPerM2');
    const recM2El = document.getElementById('outRecM2');
    const hppM2 = currentMode === 'area' && totalArea > 0 ? Math.round(totalHpp / totalArea) : 0;
    const recM2 = currentMode === 'area' && totalArea > 0 ? Math.round(recTotal / totalArea) : 0;
    if (hppM2El && recM2El) {
        if (currentMode === 'area') {
            hppM2El.textContent = `${rp(hppM2)} / m²`;
            recM2El.textContent = `${rp(recM2)} / m²`;
        } else {
            hppM2El.textContent = '';
            recM2El.textContent = '';
        }
    }

    // Compare with selected catalog product
    const sel = document.getElementById('hppProductSelect');
    const selectedProd = HPP_PRODUCT_MAP[String(sel?.value || '')] || null;
    const compareBar = document.getElementById('catalogCompareBar');
    const compareText = document.getElementById('catalogCompareText');
    if (compareBar && compareText) {
        if (selectedProd) {
            const recCompare = selectedProd.pricing_unit === 'm2' && currentMode === 'area' ? recM2 : recUnit;
            const unitTxt = selectedProd.pricing_unit === 'm2' ? 'm²' : selectedProd.unit_label;
            const diff = selectedProd.price - recCompare;
            compareBar.classList.remove('hidden');
            if (diff >= 0) {
                compareText.innerHTML = `<span class="font-bold text-emerald-300">Harga List Bahan aman:</span> Harga jual di list (<strong>${rp(selectedProd.price)}/${unitTxt}</strong>) lebih tinggi ${rp(diff)} dari rekomendasi (${rp(recCompare)}/${unitTxt}).`;
            } else {
                compareText.innerHTML = `<span class="font-bold text-amber-300">Perhatian harga list:</span> Harga jual di list (<strong>${rp(selectedProd.price)}/${unitTxt}</strong>) lebih rendah ${rp(Math.abs(diff))} dari rekomendasi margin ${marginPct}% (${rp(recCompare)}/${unitTxt}).`;
            }
        } else {
            compareBar.classList.add('hidden');
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    switchHppMode(currentMode);
    applySelectedProduct(false);
});
</script>
@endpush
@endsection
