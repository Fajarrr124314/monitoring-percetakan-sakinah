<?php

namespace App\Http\Controllers;

use App\Models\HppCalculation;
use App\Models\Product;
use App\Services\HppCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HppController extends Controller
{
    public function __construct(private readonly HppCalculatorService $calc) {}

    public function index(Request $request): View
    {
        $history = HppCalculation::with('product')->latest()->limit(30)->get();
        $products = Product::where('is_active', true)->orderBy('name')->get();
        $loaded = $request->filled('load') ? HppCalculation::find($request->query('load')) : null;

        return view('hpp.index', [
            'history' => $history,
            'products' => $products,
            'loaded' => $loaded,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $mode = $request->input('mode') === 'sheet' ? 'sheet' : 'area';
        $data = $request->validate([
            'title' => 'required|string|max:180',
            'mode' => 'required|in:area,sheet',
            'qty' => 'required|integer|min:1',
            'margin_percent' => 'required|numeric|min:0|max:95',
            'selected_product_id' => 'nullable|exists:products,id',
        ]);

        if ($mode === 'area') {
            $inputs = $request->validate([
                'width' => 'required|numeric|min:0.01',
                'height' => 'required|numeric|min:0.01',
                'dim_unit' => 'required|in:cm,m,mm',
                'material_cost_m2' => 'required|numeric|min:0',
                'waste_percent' => 'required|numeric|min:0|max:200',
                'ink_cost_m2' => 'required|numeric|min:0',
                'finishing_per_pcs' => 'required|numeric|min:0',
                'labor_machine_total' => 'required|numeric|min:0',
                'design_fee' => 'required|numeric|min:0',
            ]);
            $result = $this->calc->calculateArea(array_merge($inputs, $data));
        } else {
            $inputs = $request->validate([
                'sheet_width_cm' => 'required|numeric|min:1',
                'sheet_height_cm' => 'required|numeric|min:1',
                'item_width_cm' => 'required|numeric|min:0.5',
                'item_height_cm' => 'required|numeric|min:0.5',
                'bleed_mm' => 'required|numeric|min:0',
                'fit_per_sheet' => 'nullable|integer|min:0',
                'insheet_sheets' => 'required|integer|min:0',
                'paper_cost_sheet' => 'required|numeric|min:0',
                'print_cost_sheet' => 'required|numeric|min:0',
                'print_sides' => 'required|in:1,2',
                'setup_plate_cost' => 'required|numeric|min:0',
                'finishing_total' => 'required|numeric|min:0',
            ]);
            $result = $this->calc->calculateSheet(array_merge($inputs, $data));
        }

        $productId = ! empty($data['selected_product_id']) ? (int) $data['selected_product_id'] : null;
        $unitCost = $mode === 'area' ? $result['hpp_per_m2'] : $result['hpp_per_unit'];
        $unitSell = $mode === 'area' ? $result['recommended_price_m2'] : $result['recommended_price_unit'];

        if ($productId !== null && $request->boolean('update_selected_product')) {
            $selectedProduct = Product::find($productId);
            if ($selectedProduct) {
                $selectedProduct->update([
                    'price' => $unitSell,
                    'cost_price' => $unitCost,
                ]);
            }
        } elseif ($productId === null && $request->boolean('save_as_product')) {
            $pricingUnit = $mode === 'area' ? 'm2' : 'pcs';

            $product = Product::create([
                'code' => 'HPP-'.strtoupper(substr(uniqid(), -5)),
                'name' => strtoupper($data['title']),
                'category' => $mode === 'area' ? 'Banner & Outdoor' : 'Digital A3+',
                'pricing_unit' => $pricingUnit,
                'unit_label' => 'PCS',
                'price' => $unitSell,
                'cost_price' => $unitCost,
                'is_active' => true,
            ]);
            $productId = $product->id;
        }

        $saved = HppCalculation::create([
            'title' => $data['title'],
            'mode' => $mode,
            'inputs_json' => $inputs,
            'qty' => $result['qty'],
            'total_hpp' => $result['total_hpp'],
            'hpp_per_unit' => $result['hpp_per_unit'],
            'margin_percent' => $result['margin_percent'],
            'recommended_price_total' => $result['recommended_price_total'],
            'recommended_price_unit' => $result['recommended_price_unit'],
            'estimated_profit' => $result['estimated_profit'],
            'product_id' => $productId,
        ]);

        if ($request->boolean('create_order')) {
            return redirect()->route('orders.create', ['hpp_id' => $saved->id]);
        }

        $msg = 'Perhitungan HPP berhasil disimpan.';
        if ($request->boolean('update_selected_product') && $productId !== null) {
            $msg = 'Perhitungan HPP disimpan dan harga Master Bahan diperbarui.';
        } elseif ($request->boolean('save_as_product') && $productId !== null) {
            $msg = 'Perhitungan HPP berhasil disimpan dan ditambahkan ke Master Bahan.';
        }

        return redirect()
            ->route('hpp.index', ['load' => $saved->id])
            ->with('success', $msg);
    }

    public function destroy(HppCalculation $hpp): RedirectResponse
    {
        $hpp->delete();

        return redirect()->route('hpp.index')->with('success', 'Riwayat HPP dihapus.');
    }
}
