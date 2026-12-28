<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderLog;
use App\Models\OrderPayment;
use App\Models\PriceTier;
use App\Models\Product;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(private readonly StockService $stocks) {}

    public function generateOrderNo(?Carbon $at = null): string
    {
        $settings = Setting::current();
        $prefix = preg_replace('/[^A-Z0-9]/', '', strtoupper($settings->order_prefix ?: 'SO')) ?: 'SO';
        $ym = ($at ?? now('Asia/Jakarta'))->format('ym');
        $head = "{$prefix}{$ym}-";

        $last = Order::query()
            ->where('order_no', 'like', $head.'%')
            ->orderByDesc('order_no')
            ->lockForUpdate()
            ->value('order_no');

        $next = 1;
        if ($last && preg_match('/-(\d+)$/', $last, $m)) {
            $next = ((int) $m[1]) + 1;
        }

        return $head.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }

    public function saveOrder(array $data, ?Order $existing = null): Order
    {
        return DB::transaction(function () use ($data, $existing): Order {
            $customerId = $data['customer_id'];
            $submittedPhone = trim((string) ($data['customer_phone'] ?? ''));

            if ($customerId === 'new') {
                $newPhone = trim((string) ($data['nc_phone'] ?? '')) ?: $submittedPhone;
                $customer = Customer::create([
                    'name' => trim((string) $data['nc_name']),
                    'phone' => $newPhone,
                    'price_tier_id' => ! empty($data['nc_price_tier_id']) ? (int) $data['nc_price_tier_id'] : (! empty($data['price_tier_id']) ? (int) $data['price_tier_id'] : null),
                    'address' => trim((string) ($data['nc_address'] ?? '')),
                    'city' => trim((string) ($data['nc_city'] ?? '')),
                    'province' => trim((string) ($data['nc_province'] ?? '')),
                ]);
                $customerId = $customer->id;
                $orderPhone = $newPhone;
            } else {
                $customer = Customer::find((int) $customerId);
                $orderPhone = $submittedPhone !== ''
                    ? $submittedPhone
                    : trim((string) ($existing?->customer_phone ?: $customer?->phone ?? ''));

                if ($customer && $submittedPhone !== '' && trim((string) $customer->phone) === ''
                    && ! str_contains(strtolower($customer->name), 'umum')) {
                    $customer->update(['phone' => $submittedPhone]);
                }
            }

            $priceTier = ! empty($data['price_tier_id'])
                ? PriceTier::find((int) $data['price_tier_id'])
                : ($existing?->priceTier ?? PriceTier::defaultTier());

            $productIds = collect($data['items'])->pluck('product_id')->filter()->unique()->all();
            $products = Product::with('prices')->whereIn('id', $productIds)->get()->keyBy('id');

            $subtotal = 0;
            $totalHpp = 0;
            $preparedItems = [];

            $enforceCatalog = ! empty($data['enforce_catalog_prices']);

            foreach (array_values($data['items']) as $idx => $raw) {
                /** @var ?Product $product */
                $product = isset($raw['product_id']) ? $products->get((int) $raw['product_id']) : null;
                $pricingUnit = $product?->pricing_unit ?? ($raw['pricing_unit'] ?? 'm2');
                $unitLabel = $product?->unit_label ?? ($raw['unit_label'] ?? 'PCS');
                $unitPrice = (! $enforceCatalog && isset($raw['unit_price']) && $raw['unit_price'] !== '')
                    ? (int) $raw['unit_price']
                    : (int) ($product ? $product->priceForTier($priceTier?->id) : 0);
                $unitHpp = (! $enforceCatalog && isset($raw['unit_hpp']) && $raw['unit_hpp'] !== '')
                    ? (int) $raw['unit_hpp']
                    : (int) ($product?->cost_price ?? 0);

                $qty = max(1, (int) ($raw['qty'] ?? 1));
                $dimUnit = in_array($raw['dimension_unit'] ?? 'cm', ['cm', 'm', 'mm'], true) ? $raw['dimension_unit'] : 'cm';
                $wCm = round(HppCalculatorService::toCm((float) ($raw['width'] ?? 100), $dimUnit), 2);
                $hCm = round(HppCalculatorService::toCm((float) ($raw['height'] ?? 100), $dimUnit), 2);

                $areaM2 = ($wCm / 100.0) * ($hCm / 100.0);
                $baseSell = $pricingUnit === 'm2' ? (int) round($qty * $areaM2 * $unitPrice) : (int) ($qty * $unitPrice);
                $baseHpp = $pricingUnit === 'm2' ? (int) round($qty * $areaM2 * $unitHpp) : (int) ($qty * $unitHpp);

                $designFee = max(0, (int) ($raw['design_fee'] ?? 0));
                $otherFee = max(0, (int) ($raw['other_fee'] ?? 0));
                $itemSubtotal = $baseSell + $designFee + $otherFee;

                $subtotal += $itemSubtotal;
                $totalHpp += $baseHpp;

                $preparedItems[] = [
                    'product_id' => $product?->id,
                    'position' => $idx + 1,
                    'product_code' => $product?->code ?? ($raw['product_code'] ?? 'CUSTOM'),
                    'product_name' => $product?->name ?? ($raw['product_name'] ?? 'Item Custom'),
                    'description' => trim((string) ($raw['description'] ?? '')),
                    'notes' => trim((string) ($raw['notes'] ?? '')),
                    'pricing_unit' => $pricingUnit,
                    'unit_label' => $unitLabel,
                    'qty' => $qty,
                    'width_cm' => max(0.01, $wCm),
                    'height_cm' => max(0.01, $hCm),
                    'dimension_unit' => $dimUnit,
                    'unit_price' => $unitPrice,
                    'unit_hpp' => $unitHpp,
                    'design_fee' => $designFee,
                    'other_fee' => $otherFee,
                    'subtotal' => $itemSubtotal,
                    'hpp_total' => $baseHpp,
                ];
            }

            $discount = min($subtotal, max(0, (int) ($data['discount'] ?? 0)));
            $taxPct = max(0.0, min(100.0, (float) ($data['tax_percent'] ?? 0)));
            $otherCost = max(0, (int) ($data['other_cost'] ?? 0));
            $dpp = max(0, $subtotal - $discount);
            $tax = (int) round($dpp * $taxPct / 100.0);
            $total = $dpp + $tax + $otherCost;

            $orderDate = ! empty($data['order_date'])
                ? Carbon::parse($data['order_date'], 'Asia/Jakarta')
                : now('Asia/Jakarta');
            $dueAt = ! empty($data['due_at'])
                ? Carbon::parse($data['due_at'], 'Asia/Jakarta')
                : null;

            $status = $data['status'] ?? ($existing?->status ?? 'order');
            $statusNote = trim((string) ($data['status_note'] ?? '')) ?: Order::defaultStatusNote($status);

            $attrs = [
                'customer_id' => (int) $customerId,
                'customer_phone' => $orderPhone !== '' ? $orderPhone : null,
                'price_tier_id' => $priceTier?->id,
                'price_tier_name' => $priceTier?->name,
                'title' => trim((string) ($data['title'] ?? '')),
                'order_date' => $orderDate,
                'due_at' => $dueAt,
                'status' => $status,
                'status_note' => $statusNote,
                'creator_name' => trim((string) ($data['creator_name'] ?? '')) ?: 'Designer',
                'notes' => trim((string) ($data['notes'] ?? '')),
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax_percent' => $taxPct,
                'tax' => $tax,
                'other_cost' => $otherCost,
                'total' => $total,
                'total_hpp' => $totalHpp,
                'down_payment' => max(0, (int) ($data['down_payment'] ?? ($existing?->down_payment ?? 0))),
                'cash_paid' => max(0, (int) ($data['cash_paid'] ?? ($existing?->cash_paid ?? 0))),
                'noncash_paid' => max(0, (int) ($data['noncash_paid'] ?? ($existing?->noncash_paid ?? 0))),
                'payment_ref' => trim((string) ($data['payment_ref'] ?? ($existing?->payment_ref ?? ''))),
            ];

            if ($existing) {
                $previousStatus = $existing->status;
                $prevDown = (int) $existing->down_payment;
                $prevCash = (int) $existing->cash_paid;
                $prevNoncash = (int) $existing->noncash_paid;

                if ($status === 'batal') {
                    $attrs['down_payment'] = $prevDown;
                    $attrs['cash_paid'] = $prevCash;
                    $attrs['noncash_paid'] = $prevNoncash;
                }

                $existing->update($attrs);
                $existing->items()->delete();
                foreach ($preparedItems as $pi) {
                    $existing->items()->create($pi);
                }

                $newDown = (int) $attrs['down_payment'];
                $newCash = (int) $attrs['cash_paid'];
                $newNoncash = (int) $attrs['noncash_paid'];

                if ($status !== 'batal' && ($newDown !== $prevDown || $newCash !== $prevCash || $newNoncash !== $prevNoncash)) {
                    $this->syncPaymentDeltas(
                        $existing,
                        [
                            'dp' => $newDown - $prevDown,
                            'tunai' => $newCash - $prevCash,
                            'non_tunai' => $newNoncash - $prevNoncash,
                        ],
                        $attrs['payment_ref'],
                        "edit order {$existing->order_no}",
                        $attrs['creator_name'],
                    );
                }

                OrderLog::create([
                    'order_id' => $existing->id,
                    'from_status' => $previousStatus,
                    'to_status' => $status,
                    'note' => 'Order diperbarui ('.count($preparedItems).' item)',
                    'actor_name' => $attrs['creator_name'],
                ]);

                $fresh = $existing->fresh(['customer', 'items']);
                $this->stocks->syncOrderStock($fresh, $attrs['creator_name']);
                ActivityLog::record(
                    'order',
                    'update',
                    "Mengubah order {$fresh->order_no} (".($fresh->customer?->name ?? '-').', '.count($preparedItems).' item, Total: '.NotaFormatter::rupiah((int) $fresh->total).')',
                    $fresh,
                    $fresh->order_no,
                    $attrs['creator_name'],
                );

                return $fresh;
            }

            $attrs['order_no'] = $this->generateOrderNo($orderDate);
            $attrs['issued_at'] = $orderDate;

            $order = Order::create($attrs);
            foreach ($preparedItems as $pi) {
                $order->items()->create($pi);
            }
            OrderLog::create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => $status,
                'note' => $statusNote,
                'actor_name' => $attrs['creator_name'],
            ]);

            $cashReceivedInput = max(0, (int) ($data['cash_received'] ?? 0));

            foreach ([
                'dp' => (int) $attrs['down_payment'],
                'tunai' => (int) $attrs['cash_paid'],
                'non_tunai' => (int) $attrs['noncash_paid'],
            ] as $method => $amt) {
                if ($amt > 0) {
                    $cashRecv = $method === 'tunai' ? $cashReceivedInput : 0;
                    $chg = ($method === 'tunai' && $cashRecv > $amt) ? ($cashRecv - $amt) : 0;
                    OrderPayment::create([
                        'order_id' => $order->id,
                        'amount' => $amt,
                        'method' => $method,
                        'reference' => $attrs['payment_ref'],
                        'cash_received' => $cashRecv,
                        'change_amount' => $chg,
                        'note' => 'Pembayaran awal order '.$order->order_no,
                        'actor_name' => $attrs['creator_name'],
                        'paid_at' => $orderDate,
                    ]);
                }
            }

            $fresh = $order->fresh(['customer', 'items']);
            $this->stocks->syncOrderStock($fresh, $attrs['creator_name'], isNew: true);
            ActivityLog::record(
                'order',
                'create',
                "Membuat order {$fresh->order_no} (".($fresh->customer?->name ?? '-').', '.count($preparedItems).' item, Total: '.NotaFormatter::rupiah((int) $fresh->total).')',
                $fresh,
                $fresh->order_no,
                $attrs['creator_name'],
            );

            return $fresh;
        });
    }

    /** Catat selisih pembayaran per metode tanpa menghapus riwayat pembayaran sebelumnya. */
    public function syncPaymentDeltas(Order $order, array $deltas, string $reference, string $context, string $actorName): void
    {
        $now = now('Asia/Jakarta');
        foreach ($deltas as $method => $delta) {
            $delta = (int) $delta;
            if ($delta === 0) {
                continue;
            }
            OrderPayment::create([
                'order_id' => $order->id,
                'amount' => $delta,
                'method' => $method,
                'reference' => $reference,
                'note' => ($delta > 0 ? 'Penyesuaian ' : 'Koreksi turun ').$context,
                'actor_name' => $actorName,
                'paid_at' => $now,
            ]);
        }
    }

    public function updateStatus(Order $order, string $toStatus, ?string $note = null, string $actor = 'Admin'): Order
    {
        $from = $order->status;
        $cleanNote = trim((string) $note);
        if ($cleanNote === '') {
            $cleanNote = Order::defaultStatusNote($toStatus);
        } elseif (! str_contains(strtolower($cleanNote), strtolower(Order::STATUSES[$toStatus] ?? $toStatus))) {
            $cleanNote = (Order::STATUSES[$toStatus] ?? ucfirst($toStatus)).' - '.$cleanNote;
        }

        $order->update([
            'status' => $toStatus,
            'status_note' => $cleanNote,
        ]);

        OrderLog::create([
            'order_id' => $order->id,
            'from_status' => $from,
            'to_status' => $toStatus,
            'note' => $cleanNote,
            'actor_name' => trim($actor) ?: 'Admin',
        ]);

        $fresh = $order->fresh();
        if ($from === 'batal' || $toStatus === 'batal') {
            $this->stocks->syncOrderStock($fresh, trim($actor) ?: 'Admin');
        }

        $fromLabel = Order::STATUSES[$from] ?? $from;
        $toLabel = Order::STATUSES[$toStatus] ?? $toStatus;
        ActivityLog::record(
            'status',
            'status',
            "Mengubah status {$order->order_no}: {$fromLabel} -> {$toLabel}",
            $order,
            $order->order_no,
            trim($actor) ?: 'Admin',
        );

        return $fresh;
    }
}
