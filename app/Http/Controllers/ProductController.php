<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $products = Product::when($q !== '', fn ($qry) => $qry->where('name', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%"))
            ->orderBy('category')
            ->orderBy('name')
            ->paginate(40)
            ->withQueryString();

        return view('products.index', compact('products', 'q'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => 'required|string|max:60|unique:products,code',
            'name' => 'required|string|max:180',
            'category' => 'required|string|max:100',
            'pricing_unit' => 'required|in:m2,pcs',
            'unit_label' => 'required|string|max:20',
            'price' => 'required|integer|min:0',
            'cost_price' => 'required|integer|min:0',
            'stock' => 'nullable|numeric|min:0',
            'min_stock' => 'nullable|numeric|min:0',
        ]);

        Product::create([
            'code' => $data['code'],
            'name' => $data['name'],
            'category' => $data['category'],
            'pricing_unit' => $data['pricing_unit'],
            'unit_label' => $data['unit_label'],
            'price' => $data['price'],
            'cost_price' => $data['cost_price'],
            'stock' => (float) ($data['stock'] ?? 0),
            'min_stock' => (float) ($data['min_stock'] ?? 10),
            'track_stock' => $request->has('track_stock') ? $request->boolean('track_stock') : true,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Bahan / layanan berhasil ditambahkan.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'code' => 'required|string|max:60|unique:products,code,'.$product->id,
            'name' => 'required|string|max:180',
            'category' => 'required|string|max:100',
            'pricing_unit' => 'required|in:m2,pcs',
            'unit_label' => 'required|string|max:20',
            'price' => 'required|integer|min:0',
            'cost_price' => 'required|integer|min:0',
            'stock' => 'nullable|numeric',
            'min_stock' => 'nullable|numeric|min:0',
        ]);

        $product->update([
            'code' => $data['code'],
            'name' => $data['name'],
            'category' => $data['category'],
            'pricing_unit' => $data['pricing_unit'],
            'unit_label' => $data['unit_label'],
            'price' => $data['price'],
            'cost_price' => $data['cost_price'],
            'stock' => array_key_exists('stock', $data) && $data['stock'] !== null ? (float) $data['stock'] : $product->stock,
            'min_stock' => array_key_exists('min_stock', $data) && $data['min_stock'] !== null ? (float) $data['min_stock'] : $product->min_stock,
            'track_stock' => $request->boolean('track_stock', $product->track_stock),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Bahan / layanan diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return back()->with('success', 'Bahan / layanan dihapus.');
    }
}
