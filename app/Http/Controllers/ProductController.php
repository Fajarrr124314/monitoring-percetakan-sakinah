<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\OrderItem;
use App\Models\PriceTier;
use App\Models\Product;
use App\Models\ProductPrice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $cat = trim((string) $request->query('cat', ''));
        $priceTiers = PriceTier::orderBy('sort_order')->orderBy('id')->get();
        $categories = Product::query()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->push('Lain-lain')
            ->unique()
            ->values();

        $unitLabels = Product::query()
            ->whereNotNull('unit_label')
            ->where('unit_label', '!=', '')
            ->distinct()
            ->pluck('unit_label')
            ->merge(['PCS', 'BOX', 'RIM', 'LUSIN', 'SET'])
            ->map(fn ($u) => strtoupper(trim((string) $u)))
            ->filter()
            ->unique()
            ->values();

        $pricingUnits = Product::query()
            ->whereNotNull('pricing_unit')
            ->where('pricing_unit', '!=', '')
            ->distinct()
            ->pluck('pricing_unit')
            ->merge(['m2', 'pcs', 'box', 'rim', 'lusin', 'set'])
            ->map(fn ($u) => strtolower(trim((string) $u)))
            ->filter()
            ->unique()
            ->values();

        $products = Product::with('prices')
            ->when($q !== '', fn ($qry) => $qry->where(fn ($sub) => $sub->where('name', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%")))
            ->when($cat !== '', fn ($qry) => $qry->where('category', $cat))
            ->orderBy('category')
            ->orderBy('name')
            ->paginate(40)
            ->withQueryString();

        return view('products.index', compact('products', 'q', 'cat', 'categories', 'unitLabels', 'pricingUnits', 'priceTiers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => 'required|string|max:60|unique:products,code',
            'name' => 'required|string|max:180',
            'category' => 'required|string|max:100',
            'pricing_unit' => 'required|string|max:10',
            'unit_label' => 'required|string|max:20',
            'price' => 'required|integer|min:0',
            'cost_price' => 'required|integer|min:0',
            'stock' => 'nullable|numeric|min:0',
            'min_stock' => 'nullable|numeric|min:0',
            'prices' => 'nullable|array',
            'prices.*' => 'nullable|integer|min:0',
        ]);

        $product = Product::create([
            'code' => $data['code'],
            'name' => $data['name'],
            'category' => $data['category'],
            'pricing_unit' => str_replace('m²', 'm2', strtolower(trim($data['pricing_unit']))),
            'unit_label' => strtoupper(trim($data['unit_label'])),
            'price' => $data['price'],
            'cost_price' => $data['cost_price'],
            'stock' => (float) ($data['stock'] ?? 0),
            'min_stock' => (float) ($data['min_stock'] ?? 10),
            'track_stock' => $request->has('track_stock') ? $request->boolean('track_stock') : true,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->syncTierPrices($product, (int) $data['price'], $data['prices'] ?? []);
        ActivityLog::record('product', 'create', "Menambahkan bahan/layanan {$product->name} ({$product->code})", $product, $product->code);

        return back()->with('success', 'Bahan / layanan berhasil ditambahkan.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'code' => 'required|string|max:60|unique:products,code,'.$product->id,
            'name' => 'required|string|max:180',
            'category' => 'required|string|max:100',
            'pricing_unit' => 'required|string|max:10',
            'unit_label' => 'required|string|max:20',
            'price' => 'required|integer|min:0',
            'cost_price' => 'required|integer|min:0',
            'stock' => 'nullable|numeric',
            'min_stock' => 'nullable|numeric|min:0',
            'prices' => 'nullable|array',
            'prices.*' => 'nullable|integer|min:0',
        ]);

        $product->update([
            'code' => $data['code'],
            'name' => $data['name'],
            'category' => $data['category'],
            'pricing_unit' => str_replace('m²', 'm2', strtolower(trim($data['pricing_unit']))),
            'unit_label' => strtoupper(trim($data['unit_label'])),
            'price' => $data['price'],
            'cost_price' => $data['cost_price'],
            'stock' => array_key_exists('stock', $data) && $data['stock'] !== null ? (float) $data['stock'] : $product->stock,
            'min_stock' => array_key_exists('min_stock', $data) && $data['min_stock'] !== null ? (float) $data['min_stock'] : $product->min_stock,
            'track_stock' => $request->boolean('track_stock', $product->track_stock),
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->syncTierPrices($product, (int) $data['price'], $data['prices'] ?? []);
        ActivityLog::record('product', 'update', "Memperbarui bahan/layanan {$product->name} ({$product->code})", $product, $product->code);

        return back()->with('success', 'Bahan / layanan diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if (OrderItem::where('product_id', $product->id)->exists() || $product->stockMovements()->exists()) {
            return back()->with('error', 'Bahan / layanan tidak dapat dihapus karena sudah dipakai pada transaksi atau mutasi stok. Nonaktifkan saja status Aktif-nya.');
        }

        $code = $product->code;
        $name = $product->name;
        $product->delete();
        ActivityLog::record('product', 'delete', "Menghapus bahan/layanan {$name} ({$code})", null, $code);

        return back()->with('success', 'Bahan / layanan dihapus.');
    }

    public function storeTier(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
        ], [
            'name.required' => 'Nama kategori harga wajib diisi.',
        ]);

        $name = trim($data['name']);
        $maxSort = (int) PriceTier::max('sort_order');

        PriceTier::create([
            'name' => $name,
            'slug' => PriceTier::uniqueSlug($name),
            'is_default' => ! PriceTier::where('is_default', true)->exists(),
            'sort_order' => $maxSort + 1,
        ]);

        return back()->with('success', "Kategori harga \"{$name}\" berhasil ditambahkan.");
    }

    public function updateTier(Request $request, PriceTier $tier): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
        ]);

        $name = trim($data['name']);
        $tier->update([
            'name' => $name,
            'slug' => PriceTier::uniqueSlug($name, $tier->id),
        ]);

        return back()->with('success', "Kategori harga diperbarui menjadi \"{$name}\".");
    }

    public function destroyTier(PriceTier $tier): RedirectResponse
    {
        if ($tier->is_default) {
            return back()->with('error', 'Kategori harga utama (default) tidak dapat dihapus.');
        }

        $name = $tier->name;
        $tier->delete();

        return back()->with('success', "Kategori harga \"{$name}\" dihapus.");
    }

    /**
     * @param  array<int|string, int|string|null>  $tierPrices
     */
    private function syncTierPrices(Product $product, int $defaultPrice, array $tierPrices): void
    {
        $defaultTier = PriceTier::defaultTier();
        if ($defaultTier) {
            ProductPrice::updateOrCreate(
                ['product_id' => $product->id, 'price_tier_id' => $defaultTier->id],
                ['price' => $defaultPrice]
            );
        }

        foreach ($tierPrices as $tierId => $rawPrice) {
            if (! ctype_digit((string) $tierId)) {
                continue;
            }
            $tid = (int) $tierId;
            if ($defaultTier && $tid === $defaultTier->id) {
                continue;
            }
            if ($rawPrice === null || $rawPrice === '') {
                ProductPrice::where('product_id', $product->id)
                    ->where('price_tier_id', $tid)
                    ->delete();

                continue;
            }
            ProductPrice::updateOrCreate(
                ['product_id' => $product->id, 'price_tier_id' => $tid],
                ['price' => max(0, (int) $rawPrice)]
            );
        }
    }
}
