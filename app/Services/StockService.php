<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class StockService
{
    public function adjust(
        Product $product,
        string $type,
        float $quantity,
        string $note = '',
        string $actor = 'Admin',
        ?Order $order = null
    ): StockMovement {
        return DB::transaction(function () use ($product, $type, $quantity, $note, $actor, $order): StockMovement {
            /** @var Product $locked */
            $locked = Product::query()->lockForUpdate()->findOrFail($product->id);
            $before = round((float) $locked->stock, 2);

            $delta = match ($type) {
                'in' => round(abs($quantity), 2),
                'out' => -round(abs($quantity), 2),
                default => round($quantity - $before, 2),
            };

            $after = round($before + $delta, 2);
            $locked->update(['stock' => $after]);

            return StockMovement::create([
                'product_id' => $locked->id,
                'order_id' => $order?->id,
                'type' => $type,
                'quantity' => $delta,
                'stock_before' => $before,
                'stock_after' => $after,
                'note' => trim($note) ?: (StockMovement::TYPES[$type] ?? ucfirst($type)),
                'actor_name' => trim($actor) ?: 'Admin',
            ]);
        });
    }

    public function revertOrderStock(Order $order, string $actor = 'Admin'): void
    {
        DB::transaction(function () use ($order, $actor): void {
            $netByProduct = StockMovement::query()
                ->where('order_id', $order->id)
                ->selectRaw('product_id, SUM(quantity) as net_qty')
                ->groupBy('product_id')
                ->get();

            foreach ($netByProduct as $row) {
                $net = round((float) $row->net_qty, 2);
                if ($net < -0.009) {
                    $product = Product::find($row->product_id);
                    if ($product) {
                        $this->adjust(
                            $product,
                            'in',
                            abs($net),
                            "Pengembalian stok order {$order->order_no}",
                            $actor,
                            $order
                        );
                    }
                }
            }
        });
    }

    public function syncOrderStock(Order $order, string $actor = 'Admin', bool $isNew = false): void
    {
        DB::transaction(function () use ($order, $actor, $isNew): void {
            if (! $isNew) {
                $this->revertOrderStock($order, $actor);
            }

            if ($order->status === 'batal') {
                return;
            }

            $order->loadMissing('items');
            $itemsByProduct = [];

            foreach ($order->items as $item) {
                if (! $item->product_id) {
                    continue;
                }
                $qty = max(1, (int) $item->qty);
                $consumed = $item->pricing_unit === 'm2'
                    ? $qty * (((float) $item->width_cm / 100.0) * ((float) $item->height_cm / 100.0))
                    : (float) $qty;

                $itemsByProduct[$item->product_id] = ($itemsByProduct[$item->product_id] ?? 0.0) + $consumed;
            }

            if ($itemsByProduct === []) {
                return;
            }

            $products = Product::query()
                ->whereIn('id', array_keys($itemsByProduct))
                ->where('track_stock', true)
                ->get()
                ->keyBy('id');

            foreach ($itemsByProduct as $productId => $amount) {
                $product = $products->get($productId);
                $rounded = round($amount, 2);
                if ($product && $rounded > 0) {
                    $this->adjust(
                        $product,
                        'out',
                        $rounded,
                        "Pemakaian Order {$order->order_no}",
                        $actor,
                        $order
                    );
                }
            }
        });
    }
}
