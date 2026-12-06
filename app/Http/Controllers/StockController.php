<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockController extends Controller
{
    public function __construct(private readonly StockService $stocks) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'semua');

        $allActive = Product::where('is_active', true)->orderBy('name')->get();
        $lowCount = $allActive->filter(fn (Product $p) => $p->isLowStock() && ! $p->isOutOfStock())->count();
        $outCount = $allActive->filter(fn (Product $p) => $p->isOutOfStock())->count();
        $trackedCount = $allActive->where('track_stock', true)->count();

        $query = Product::query()->orderBy('category')->orderBy('name');

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%")
                    ->orWhere('category', 'like', "%{$q}%");
            });
        }

        if ($filter === 'low') {
            $query->where('track_stock', true)->whereColumn('stock', '<=', 'min_stock');
        } elseif ($filter === 'out') {
            $query->where('track_stock', true)->where('stock', '<=', 0);
        } elseif ($filter === 'ok') {
            $query->where('track_stock', true)->whereColumn('stock', '>', 'min_stock');
        }

        $products = $query->get();
        $movements = StockMovement::with(['product', 'order'])
            ->latest()
            ->limit(40)
            ->get();

        return view('stocks.index', [
            'products' => $products,
            'allProducts' => $allActive,
            'movements' => $movements,
            'q' => $q,
            'filter' => $filter,
            'summary' => [
                'tracked' => $trackedCount,
                'low' => $lowCount,
                'out' => $outCount,
            ],
        ]);
    }

    public function adjust(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user || (! $user->isAdmin() && $user->role !== 'desain')) {
            abort(403, 'Penyesuaian stok hanya untuk Admin / Design Grafis.');
        }

        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'type' => 'required|in:in,out,adjust',
            'quantity' => 'required|numeric|min:0|max:1000000',
            'note' => 'nullable|string|max:255',
        ], [
            'product_id.required' => 'Bahan wajib dipilih.',
            'quantity.required' => 'Jumlah stok wajib diisi.',
        ]);

        if ($data['type'] !== 'adjust' && (float) $data['quantity'] <= 0) {
            return back()->withErrors(['quantity' => 'Jumlah stok masuk/keluar harus lebih dari 0.']);
        }

        $product = Product::findOrFail($data['product_id']);
        $actor = $request->user()?->name ?? 'Admin';

        $this->stocks->adjust(
            $product,
            $data['type'],
            (float) $data['quantity'],
            (string) ($data['note'] ?? ''),
            $actor
        );
        ActivityLog::record('stock', 'adjust', "Menyesuaikan stok {$product->name} ({$data['type']} {$data['quantity']})", $product, $product->code, $actor);

        return back()->with('success', "Stok {$product->name} berhasil diperbarui.");
    }
}
