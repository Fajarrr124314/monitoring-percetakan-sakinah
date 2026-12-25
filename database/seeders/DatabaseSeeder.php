<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\HppCalculation;
use App\Models\Order;
use App\Models\OrderLog;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Admin Sakinah',
                'username' => 'admin',
                'role' => 'admin',
                'is_active' => true,
                'email' => 'admin@percetakan-sakinah.test',
                'password' => 'sakinah2027',
            ]
        );

        User::firstOrCreate(
            ['username' => 'dev'],
            [
                'name' => 'Developer',
                'username' => 'dev',
                'role' => 'admin',
                'is_active' => true,
                'email' => 'dev@percetakan-sakinah.test',
                'password' => 'dev123',
            ]
        );

        User::updateOrCreate(
            ['username' => 'kasir'],
            [
                'name' => 'Kasir Sakinah',
                'username' => 'kasir',
                'role' => 'kasir',
                'is_active' => true,
                'email' => 'kasir@percetakan-sakinah.test',
                'password' => 'kasir2027',
            ]
        );

        Setting::current();

        $customers = [
            ['name' => 'YOGYA KARAWANG', 'phone' => '', 'city' => 'Karawang', 'province' => 'Jawabarat'],
            ['name' => 'PT ACCENTUATES', 'phone' => '+62 896-1482-3310', 'city' => 'Karawang', 'province' => 'Jawa Barat'],
            ['name' => 'KARNIVAL', 'phone' => '', 'city' => 'Karawang', 'province' => 'Jawa Barat'],
            ['name' => 'perc.PRIMA', 'phone' => '0812-8899-1122', 'city' => 'Karawang', 'province' => 'Jawa Barat'],
            ['name' => 'Bpk.Rahmat', 'phone' => '0856-7712-9004', 'city' => 'Karawang', 'province' => 'Jawa Barat'],
            ['name' => 'PT.TEIKURO', 'phone' => '0813-4410-2290', 'city' => 'Karawang', 'province' => 'Jawa Barat'],
            ['name' => 'ALFATIH', 'phone' => '0895-3311-8877', 'city' => 'Karawang', 'province' => 'Jawa Barat'],
        ];

        $customerMap = [];
        foreach ($customers as $c) {
            $customerMap[$c['name']] = Customer::firstOrCreate(['name' => $c['name']], $c);
        }

        // Produk & harga sesuai KATALOG SAKINAH 2024 (tanpa gambar)
        $products = [
            // Print A3+ (Uk. Bahan 32x48cm, Area Cetak 30,5x47cm)
            ['code' => 'A3-HVS', 'name' => 'HVS WARNA A3+', 'category' => 'Print A3+', 'pricing_unit' => 'pcs', 'unit_label' => 'LMBR', 'price' => 3500, 'cost_price' => 1800, 'stock' => 500, 'min_stock' => 50, 'track_stock' => true],
            ['code' => 'A3-AP150', 'name' => 'ART PAPER 120GR / 150GR A3+', 'category' => 'Print A3+', 'pricing_unit' => 'pcs', 'unit_label' => 'LMBR', 'price' => 5000, 'cost_price' => 2600, 'stock' => 500, 'min_stock' => 50, 'track_stock' => true],
            ['code' => 'AP260-A3', 'name' => 'ART CARTON 260GR A3+', 'category' => 'Print A3+', 'pricing_unit' => 'pcs', 'unit_label' => 'LMBR', 'price' => 10000, 'cost_price' => 5200, 'stock' => 500, 'min_stock' => 50, 'track_stock' => true],

            // Custom Stiker A3+ (Print & Cut)
            ['code' => 'STIK-A3-CHR', 'name' => 'STIKER A3+ CHROMO (PRINT & CUT)', 'category' => 'Stiker A3+', 'pricing_unit' => 'pcs', 'unit_label' => 'LMBR', 'price' => 15000, 'cost_price' => 8000, 'stock' => 300, 'min_stock' => 40, 'track_stock' => true],
            ['code' => 'STIK-A3-VNY', 'name' => 'STIKER A3+ VINYL (PRINT & CUT)', 'category' => 'Stiker A3+', 'pricing_unit' => 'pcs', 'unit_label' => 'LMBR', 'price' => 20000, 'cost_price' => 11000, 'stock' => 300, 'min_stock' => 40, 'track_stock' => true],
            ['code' => 'STIK-A3-TRP', 'name' => 'STIKER A3+ TRANSPARANT (PRINT & CUT)', 'category' => 'Stiker A3+', 'pricing_unit' => 'pcs', 'unit_label' => 'LMBR', 'price' => 20000, 'cost_price' => 11000, 'stock' => 250, 'min_stock' => 30, 'track_stock' => true],

            // Cetak Banner & Bendera
            ['code' => '0200200003', 'name' => 'FLEXI CHINA 280GR', 'category' => 'Banner & Outdoor', 'pricing_unit' => 'm2', 'unit_label' => 'PCS', 'price' => 25000, 'cost_price' => 13500, 'stock' => 250, 'min_stock' => 30, 'track_stock' => true],
            ['code' => 'FLX-KOR340', 'name' => 'FLEXI KOREA 440GR', 'category' => 'Banner & Outdoor', 'pricing_unit' => 'm2', 'unit_label' => 'PCS', 'price' => 65000, 'cost_price' => 35000, 'stock' => 180, 'min_stock' => 25, 'track_stock' => true],
            ['code' => 'FLX-440', 'name' => 'FLEXI BACKLITE', 'category' => 'Banner & Outdoor', 'pricing_unit' => 'm2', 'unit_label' => 'PCS', 'price' => 95000, 'cost_price' => 52000, 'stock' => 120, 'min_stock' => 20, 'track_stock' => true],
            ['code' => 'BENDERA-TC', 'name' => 'CETAK BENDERA CUSTOM (BAHAN TC)', 'category' => 'Banner & Outdoor', 'pricing_unit' => 'm2', 'unit_label' => 'PCS', 'price' => 75000, 'cost_price' => 42000, 'stock' => 100, 'min_stock' => 15, 'track_stock' => true],

            // Stiker & Bahan Meteran (Indoor / Outdoor)
            ['code' => 'STIK-VINYL', 'name' => 'STIKER VINYL METERAN', 'category' => 'Stiker & Bahan Meteran', 'pricing_unit' => 'm2', 'unit_label' => 'PCS', 'price' => 75000, 'cost_price' => 40000, 'stock' => 120, 'min_stock' => 15, 'track_stock' => true],
            ['code' => 'STIK-VINYL-LAM', 'name' => 'STIKER VINYL METERAN + LAMINASI GLOSSY/DOFF', 'category' => 'Stiker & Bahan Meteran', 'pricing_unit' => 'm2', 'unit_label' => 'PCS', 'price' => 125000, 'cost_price' => 65000, 'stock' => 100, 'min_stock' => 15, 'track_stock' => true],
            ['code' => 'ALBATROS-M', 'name' => 'KERTAS ALBATROS METERAN', 'category' => 'Stiker & Bahan Meteran', 'pricing_unit' => 'm2', 'unit_label' => 'PCS', 'price' => 95000, 'cost_price' => 50000, 'stock' => 100, 'min_stock' => 15, 'track_stock' => true],
            ['code' => 'ALBATROS-LAM', 'name' => 'KERTAS ALBATROS METERAN + LAMINASI GLOSSY/DOFF', 'category' => 'Stiker & Bahan Meteran', 'pricing_unit' => 'm2', 'unit_label' => 'PCS', 'price' => 155000, 'cost_price' => 82000, 'stock' => 80, 'min_stock' => 10, 'track_stock' => true],
            ['code' => 'STIK-ONEWAY', 'name' => 'STIKER ONE WAY VISION', 'category' => 'Stiker & Bahan Meteran', 'pricing_unit' => 'm2', 'unit_label' => 'PCS', 'price' => 65000, 'cost_price' => 35000, 'stock' => 90, 'min_stock' => 15, 'track_stock' => true],

            // Cetak Kartu Nama Full Colour
            ['code' => 'KN-AC-1S', 'name' => 'KARTU NAMA ART CARTON (1 SISI)', 'category' => 'Kartu Nama', 'pricing_unit' => 'pcs', 'unit_label' => 'BOX', 'price' => 50000, 'cost_price' => 28000, 'stock' => 100, 'min_stock' => 15, 'track_stock' => true],
            ['code' => 'KN-NT-1S', 'name' => 'KARTU NAMA NEW TOP (1 SISI)', 'category' => 'Kartu Nama', 'pricing_unit' => 'pcs', 'unit_label' => 'BOX', 'price' => 70000, 'cost_price' => 38000, 'stock' => 100, 'min_stock' => 15, 'track_stock' => true],
            ['code' => 'KN-AC-2S', 'name' => 'KARTU NAMA ART CARTON (2 SISI)', 'category' => 'Kartu Nama', 'pricing_unit' => 'pcs', 'unit_label' => 'BOX', 'price' => 75000, 'cost_price' => 42000, 'stock' => 100, 'min_stock' => 15, 'track_stock' => true],
            ['code' => 'KN-NT-2S', 'name' => 'KARTU NAMA NEW TOP / ART CARTON (2 SISI 95RB)', 'category' => 'Kartu Nama', 'pricing_unit' => 'pcs', 'unit_label' => 'BOX', 'price' => 95000, 'cost_price' => 52000, 'stock' => 100, 'min_stock' => 15, 'track_stock' => true],

            // Cetak Buku Yasin (Min. 50 pcs)
            ['code' => 'YASIN-HC-128', 'name' => 'BUKU YASIN HARD COVER 128 HAL', 'category' => 'Buku Yasin', 'pricing_unit' => 'pcs', 'unit_label' => 'PCS', 'price' => 25000, 'cost_price' => 14000, 'stock' => 300, 'min_stock' => 50, 'track_stock' => true],
            ['code' => 'YASIN-HC-208', 'name' => 'BUKU YASIN HARD COVER 208 HAL', 'category' => 'Buku Yasin', 'pricing_unit' => 'pcs', 'unit_label' => 'PCS', 'price' => 30000, 'cost_price' => 17000, 'stock' => 300, 'min_stock' => 50, 'track_stock' => true],
            ['code' => 'YASIN-HC-405', 'name' => 'BUKU YASIN HARD COVER MAJMU 405 HAL', 'category' => 'Buku Yasin', 'pricing_unit' => 'pcs', 'unit_label' => 'PCS', 'price' => 45000, 'cost_price' => 26000, 'stock' => 200, 'min_stock' => 50, 'track_stock' => true],
            ['code' => 'YASIN-SC-128', 'name' => 'BUKU YASIN SOFT COVER 128 HAL', 'category' => 'Buku Yasin', 'pricing_unit' => 'pcs', 'unit_label' => 'PCS', 'price' => 18000, 'cost_price' => 10000, 'stock' => 300, 'min_stock' => 50, 'track_stock' => true],

            // Cetak Nota / Kwitansi (Cacah +50rb, Nomerator +50rb)
            ['code' => 'NOTA-1P-1W', 'name' => 'CETAK NOTA / KWITANSI 1 PLY (1 WARNA)', 'category' => 'Nota & Kwitansi', 'pricing_unit' => 'pcs', 'unit_label' => 'SET', 'price' => 200000, 'cost_price' => 115000, 'stock' => 0, 'min_stock' => 0, 'track_stock' => false],
            ['code' => 'NOTA-1P-2W', 'name' => 'CETAK NOTA / KWITANSI 1 PLY (2 WARNA)', 'category' => 'Nota & Kwitansi', 'pricing_unit' => 'pcs', 'unit_label' => 'SET', 'price' => 250000, 'cost_price' => 145000, 'stock' => 0, 'min_stock' => 0, 'track_stock' => false],
            ['code' => 'NOTA-2P-1W', 'name' => 'CETAK NOTA / KWITANSI 2 PLY (1 WARNA)', 'category' => 'Nota & Kwitansi', 'pricing_unit' => 'pcs', 'unit_label' => 'SET', 'price' => 300000, 'cost_price' => 175000, 'stock' => 0, 'min_stock' => 0, 'track_stock' => false],
            ['code' => 'NOTA-2P-2W', 'name' => 'CETAK NOTA / KWITANSI 2 PLY (2 WARNA)', 'category' => 'Nota & Kwitansi', 'pricing_unit' => 'pcs', 'unit_label' => 'SET', 'price' => 350000, 'cost_price' => 205000, 'stock' => 0, 'min_stock' => 0, 'track_stock' => false],

            // Apparel, ID Card & Merchandise
            ['code' => 'KAOS-30S-1', 'name' => 'KAOS CUSTOM 30S SABLON DTF (SATUAN)', 'category' => 'Apparel & Merchandise', 'pricing_unit' => 'pcs', 'unit_label' => 'PCS', 'price' => 85000, 'cost_price' => 50000, 'stock' => 100, 'min_stock' => 15, 'track_stock' => true],
            ['code' => 'KAOS-30S-12', 'name' => 'KAOS CUSTOM 30S SABLON DTF (MIN. 12 PCS)', 'category' => 'Apparel & Merchandise', 'pricing_unit' => 'pcs', 'unit_label' => 'PCS', 'price' => 65000, 'cost_price' => 42000, 'stock' => 150, 'min_stock' => 24, 'track_stock' => true],
            ['code' => 'KAOS-24S-1', 'name' => 'KAOS CUSTOM 24S SABLON DTF (SATUAN)', 'category' => 'Apparel & Merchandise', 'pricing_unit' => 'pcs', 'unit_label' => 'PCS', 'price' => 95000, 'cost_price' => 56000, 'stock' => 100, 'min_stock' => 15, 'track_stock' => true],
            ['code' => 'KAOS-24S-12', 'name' => 'KAOS CUSTOM 24S SABLON DTF (MIN. 12 PCS)', 'category' => 'Apparel & Merchandise', 'pricing_unit' => 'pcs', 'unit_label' => 'PCS', 'price' => 75000, 'cost_price' => 48000, 'stock' => 150, 'min_stock' => 24, 'track_stock' => true],
            ['code' => 'IDC-SABLON', 'name' => 'CETAK ID CARD + LANYARD SABLON (1 SET)', 'category' => 'Apparel & Merchandise', 'pricing_unit' => 'pcs', 'unit_label' => 'SET', 'price' => 25000, 'cost_price' => 14000, 'stock' => 200, 'min_stock' => 30, 'track_stock' => true],
            ['code' => 'IDC-PRINT', 'name' => 'CETAK ID CARD + LANYARD PRINTING (1 SET)', 'category' => 'Apparel & Merchandise', 'pricing_unit' => 'pcs', 'unit_label' => 'SET', 'price' => 35000, 'cost_price' => 20000, 'stock' => 200, 'min_stock' => 30, 'track_stock' => true],
            ['code' => 'TOPI-JARING', 'name' => 'SABLON TOPI JARING (MIN. 12 PCS)', 'category' => 'Apparel & Merchandise', 'pricing_unit' => 'pcs', 'unit_label' => 'PCS', 'price' => 20000, 'cost_price' => 12000, 'stock' => 150, 'min_stock' => 24, 'track_stock' => true],
            ['code' => 'TOPI-KAIN', 'name' => 'SABLON TOPI KAIN (MIN. 12 PCS)', 'category' => 'Apparel & Merchandise', 'pricing_unit' => 'pcs', 'unit_label' => 'PCS', 'price' => 18000, 'cost_price' => 10500, 'stock' => 150, 'min_stock' => 24, 'track_stock' => true],

            // Cetak Stempel
            ['code' => 'STP-FLASH-1W', 'name' => 'STEMPEL OTOMATIS / FLASH (1 WARNA)', 'category' => 'Stempel', 'pricing_unit' => 'pcs', 'unit_label' => 'PCS', 'price' => 65000, 'cost_price' => 32000, 'stock' => 80, 'min_stock' => 10, 'track_stock' => true],
            ['code' => 'STP-FLASH-2W', 'name' => 'STEMPEL OTOMATIS / FLASH (2 WARNA)', 'category' => 'Stempel', 'pricing_unit' => 'pcs', 'unit_label' => 'PCS', 'price' => 85000, 'cost_price' => 42000, 'stock' => 60, 'min_stock' => 10, 'track_stock' => true],
            ['code' => 'STP-MANUAL-1W', 'name' => 'STEMPEL MANUAL / RUNAFLEK (1 WARNA)', 'category' => 'Stempel', 'pricing_unit' => 'pcs', 'unit_label' => 'PCS', 'price' => 50000, 'cost_price' => 25000, 'stock' => 80, 'min_stock' => 10, 'track_stock' => true],
        ];

        Product::whereIn('code', ['BROSUR-A4', 'XBAN-60160', 'NOTA-2PLY'])->delete();

        $productMap = [];
        foreach ($products as $p) {
            $existing = Product::where('code', $p['code'])->first();
            if ($existing) {
                $existing->update([
                    'name' => $p['name'],
                    'category' => $p['category'],
                    'pricing_unit' => $p['pricing_unit'],
                    'unit_label' => $p['unit_label'],
                    'price' => $p['price'],
                    'cost_price' => $p['cost_price'],
                    'track_stock' => $p['track_stock'],
                    'is_active' => true,
                ]);
                if ((float) $existing->stock <= 0 && $existing->stockMovements()->count() === 0) {
                    $existing->update([
                        'stock' => $p['stock'],
                        'min_stock' => $p['min_stock'],
                    ]);
                }
                $productMap[$p['code']] = $existing;
            } else {
                $productMap[$p['code']] = Product::create($p);
            }
        }

        if (Order::count() === 0) {
            $ordersData = [
                [
                    'order_no' => 'SO2612-00001',
                    'customer' => 'YOGYA KARAWANG',
                    'title' => 'Spanduk Promo Vaseline',
                    'days_ago' => 4,
                    'due_days' => 0,
                    'status' => 'selesai',
                    'status_note' => 'Selesai - Update status order',
                    'creator_name' => 'Designer',
                    'noncash_paid' => 126250,
                    'payment_ref' => 'TRF BCA',
                    'items' => [
                        ['code' => '0200200003', 'desc' => 'VASELINE LUCKY DIP', 'notes' => '', 'qty' => 1, 'w' => 100, 'h' => 100, 'unit' => 'cm', 'design' => 0, 'other' => 0],
                        ['code' => '0200200003', 'desc' => 'VASELINE', 'notes' => '', 'qty' => 1, 'w' => 405, 'h' => 100, 'unit' => 'cm', 'design' => 0, 'other' => 0],
                    ],
                ],
                [
                    'order_no' => 'SO2612-00002',
                    'customer' => 'PT ACCENTUATES',
                    'title' => 'Backdrop & Stiker Safety Area',
                    'days_ago' => 2,
                    'due_days' => 1,
                    'status' => 'produksi',
                    'status_note' => 'Produksi - Mesin Outdoor 3.2m',
                    'creator_name' => 'Rizky',
                    'down_payment' => 500000,
                    'items' => [
                        ['code' => 'FLX-KOR340', 'desc' => 'BACKDROP GATHERING', 'notes' => 'Mata ayam keliling', 'qty' => 1, 'w' => 600, 'h' => 300, 'unit' => 'm', 'design' => 50000, 'other' => 0],
                        ['code' => 'STIK-VINYL', 'desc' => 'RAMBU K3 PABRIK', 'notes' => 'Laminasi Doff', 'qty' => 4, 'w' => 100, 'h' => 50, 'unit' => 'cm', 'design' => 0, 'other' => 20000],
                    ],
                ],
                [
                    'order_no' => 'SO2612-00003',
                    'customer' => 'KARNIVAL',
                    'title' => 'Spanduk Event Akhir Tahun',
                    'days_ago' => 1,
                    'due_days' => 0,
                    'status' => 'finishing',
                    'status_note' => 'Finishing - Pasang Mata Ayam',
                    'creator_name' => 'Rizky',
                    'cash_paid' => 0,
                    'items' => [
                        ['code' => '0200200003', 'desc' => 'UMBUL-UMBUL KARNIVAL', 'notes' => 'Selongsong atas bawah', 'qty' => 10, 'w' => 90, 'h' => 300, 'unit' => 'cm', 'design' => 0, 'other' => 0],
                    ],
                ],
                [
                    'order_no' => 'SO2612-00004',
                    'customer' => 'perc.PRIMA',
                    'title' => 'Cetak Art Carton & Brosur',
                    'days_ago' => 0,
                    'due_days' => 2,
                    'status' => 'desain',
                    'status_note' => 'Desain - Menunggu ACC Klien',
                    'creator_name' => 'Designer',
                    'items' => [
                        ['code' => 'AP260-A3', 'desc' => 'POSTER MENU A3+', 'notes' => 'Cetak 1 sisi', 'qty' => 30, 'w' => 32, 'h' => 48, 'unit' => 'cm', 'design' => 25000, 'other' => 0],
                        ['code' => 'A3-AP150', 'desc' => 'FLYER ART PAPER A3+', 'notes' => 'Full color 150gr', 'qty' => 50, 'w' => 32, 'h' => 48, 'unit' => 'cm', 'design' => 0, 'other' => 0],
                    ],
                ],
                [
                    'order_no' => 'SO2612-00005',
                    'customer' => 'Bpk.Rahmat',
                    'title' => 'Spanduk Toko Bangunan',
                    'days_ago' => 0,
                    'due_days' => 1,
                    'status' => 'order',
                    'status_note' => 'Order - Order Masuk',
                    'creator_name' => 'Admin',
                    'down_payment' => 100000,
                    'items' => [
                        ['code' => '0200200003', 'desc' => 'SPANDUK TOKO', 'notes' => 'Lipat pas', 'qty' => 1, 'w' => 500, 'h' => 120, 'unit' => 'cm', 'design' => 25000, 'other' => 0],
                    ],
                ],
            ];

            foreach ($ordersData as $row) {
                $cust = $customerMap[$row['customer']];
                $orderDate = now('Asia/Jakarta')->subDays($row['days_ago'])->setTime(10 + $row['days_ago'], 15);
                $dueAt = now('Asia/Jakarta')->addDays($row['due_days'])->setTime(17, 0);

                $subtotal = 0;
                $totalHpp = 0;
                $builtItems = [];
                foreach ($row['items'] as $idx => $it) {
                    $prod = $productMap[$it['code']];
                    $qty = $it['qty'];
                    $area = ($it['w'] / 100) * ($it['h'] / 100);
                    $base = $prod->pricing_unit === 'm2'
                        ? (int) round($qty * $area * $prod->price)
                        : (int) ($qty * $prod->price);
                    $baseHpp = $prod->pricing_unit === 'm2'
                        ? (int) round($qty * $area * $prod->cost_price)
                        : (int) ($qty * $prod->cost_price);
                    $itemSub = $base + $it['design'] + $it['other'];
                    $subtotal += $itemSub;
                    $totalHpp += $baseHpp;

                    $builtItems[] = [
                        'product_id' => $prod->id,
                        'position' => $idx + 1,
                        'product_code' => $prod->code,
                        'product_name' => $prod->name,
                        'description' => $it['desc'],
                        'notes' => $it['notes'],
                        'pricing_unit' => $prod->pricing_unit,
                        'unit_label' => $prod->unit_label,
                        'qty' => $qty,
                        'width_cm' => $it['w'],
                        'height_cm' => $it['h'],
                        'dimension_unit' => $it['unit'],
                        'unit_price' => $prod->price,
                        'unit_hpp' => $prod->cost_price,
                        'design_fee' => $it['design'],
                        'other_fee' => $it['other'],
                        'subtotal' => $itemSub,
                        'hpp_total' => $baseHpp,
                    ];
                }

                $order = Order::create([
                    'order_no' => $row['order_no'],
                    'customer_id' => $cust->id,
                    'title' => $row['title'],
                    'order_date' => $orderDate,
                    'due_at' => $dueAt,
                    'status' => $row['status'],
                    'status_note' => $row['status_note'],
                    'creator_name' => $row['creator_name'],
                    'subtotal' => $subtotal,
                    'total' => $subtotal,
                    'total_hpp' => $totalHpp,
                    'down_payment' => $row['down_payment'] ?? 0,
                    'cash_paid' => $row['cash_paid'] ?? 0,
                    'noncash_paid' => $row['noncash_paid'] ?? 0,
                    'payment_ref' => $row['payment_ref'] ?? '',
                    'issued_at' => $orderDate,
                ]);

                foreach ($builtItems as $itemData) {
                    $order->items()->create($itemData);
                }

                OrderLog::create([
                    'order_id' => $order->id,
                    'from_status' => null,
                    'to_status' => $row['status'],
                    'note' => $row['status_note'],
                    'actor_name' => $row['creator_name'],
                ]);
            }
        }

        if (HppCalculation::count() === 0) {
            HppCalculation::create([
                'title' => 'Spanduk Flexy China 280gr (3 x 1 m)',
                'mode' => 'area',
                'inputs_json' => [
                    'width' => 300,
                    'height' => 100,
                    'dim_unit' => 'cm',
                    'material_cost_m2' => 7500,
                    'waste_percent' => 10,
                    'ink_cost_m2' => 2200,
                    'finishing_per_pcs' => 3000,
                    'labor_machine_total' => 5000,
                    'design_fee' => 0,
                ],
                'qty' => 1,
                'total_hpp' => 39350,
                'hpp_per_unit' => 39350,
                'margin_percent' => 35,
                'recommended_price_total' => 60538,
                'recommended_price_unit' => 60538,
                'estimated_profit' => 21188,
            ]);
        }
    }
}
