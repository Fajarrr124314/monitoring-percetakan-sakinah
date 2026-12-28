<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\HppCalculation;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Payroll;
use App\Models\PriceTier;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\EscpRawPrinter;
use App\Services\HppCalculatorService;
use App\Services\NotaFormatter;
use App\Services\NotaLayoutBuilder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PercetakanAppTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('username', 'admin')->firstOrFail());
    }

    public function test_dashboard_and_main_pages_render_ok(): void
    {
        foreach (['/', '/orders', '/orders/create', '/monitor', '/hpp', '/customers', '/products', '/reports', '/settings'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_create_order_with_cm_m_mm_calculates_exact_totals(): void
    {
        $cust = Customer::first();
        $flexy = Product::where('code', '0200200003')->first(); // 25,000 / m2

        $res = $this->post('/orders', [
            'customer_id' => (string) $cust->id,
            'title' => 'Order Uji Ukuran',
            'creator_name' => 'Rizky',
            'discount' => 0,
            'tax_percent' => 0,
            'other_cost' => 0,
            'items' => [
                [
                    'product_id' => $flexy->id,
                    'description' => 'Item CM',
                    'qty' => 1,
                    'width' => 100,
                    'height' => 100,
                    'dimension_unit' => 'cm', // 1m x 1m = 25,000
                    'design_fee' => 0,
                    'other_fee' => 0,
                ],
                [
                    'product_id' => $flexy->id,
                    'description' => 'Item Meter',
                    'qty' => 1,
                    'width' => 4.05,
                    'height' => 1,
                    'dimension_unit' => 'm', // 4.05m x 1m = 101,250
                    'design_fee' => 0,
                    'other_fee' => 0,
                ],
                [
                    'product_id' => $flexy->id,
                    'description' => 'Item MM',
                    'qty' => 1,
                    'width' => 1000,
                    'height' => 1000,
                    'dimension_unit' => 'mm', // 100cm x 100cm = 25,000
                    'design_fee' => 5000,
                    'other_fee' => 0,
                ],
            ],
        ]);

        $order = Order::latest('id')->first();
        $res->assertRedirect(route('orders.show', $order));
        $this->assertEquals(156250, $order->total);
        $this->assertStringStartsWith('SO', $order->order_no);
    }

    public function test_nota_layout_max_5_items_per_page_and_pdf_renders(): void
    {
        $this->assertEquals([5, 2], NotaLayoutBuilder::paginate(7));
        $this->assertEquals('SERATUS SATU RIBU RUPIAH', NotaFormatter::terbilang(101000));

        $order = Order::first();
        $builder = app(NotaLayoutBuilder::class);
        $pages = $builder->build($order);
        $this->assertCount(1, $pages);
        $this->assertNull($pages[0]['watermark']);
        $headerLabels = array_column($pages[0]['texts'], 'text');
        $this->assertContains('Nama Item', $headerLabels);
        $this->assertContains('Dimensi', $headerLabels);

        $pdfL = $this->get("/orders/{$order->id}/pdf?orientation=landscape");
        $pdfL->assertOk();
        $this->assertStringStartsWith('%PDF', $pdfL->getContent());

        $pdfP = $this->get("/orders/{$order->id}/pdf?orientation=portrait");
        $pdfP->assertOk();
        $this->assertStringStartsWith('%PDF', $pdfP->getContent());
    }

    public function test_portrait_a4_pdf_fits_12_items_on_single_page_and_logo_bounds_do_not_overlap_kop(): void
    {
        $this->assertEquals([5, 7], NotaLayoutBuilder::paginate(12));
        $this->assertEquals(
            [12],
            NotaLayoutBuilder::paginate(12, NotaLayoutBuilder::PORTRAIT_FIRST_PAGE_ITEMS, NotaLayoutBuilder::PORTRAIT_CONT_PAGE_ITEMS)
        );

        $order = Order::first();
        $baseItem = $order->items()->first();
        for ($i = $order->items()->count(); $i < 12; $i++) {
            $order->items()->create([
                'product_id' => $baseItem->product_id,
                'product_code' => $baseItem->product_code,
                'product_name' => $baseItem->product_name,
                'pricing_unit' => $baseItem->pricing_unit,
                'width_m' => $baseItem->width_m,
                'height_m' => $baseItem->height_m,
                'area_sqm' => $baseItem->area_sqm,
                'qty' => 1,
                'unit_price' => $baseItem->unit_price,
                'line_total' => $baseItem->line_total,
                'notes' => 'Item ke-'.($i + 1),
            ]);
        }
        $order->load('items');

        $builder = app(NotaLayoutBuilder::class);
        $settings = Setting::current();

        $landscapePages = $builder->build($order, $settings, null, 'landscape');
        $this->assertCount(2, $landscapePages);

        $portraitPages = $builder->build($order, $settings, null, 'portrait');
        $this->assertCount(1, $portraitPages);
        $this->assertLessThanOrEqual(82.0, $portraitPages[0]['logo']['x'] + $portraitPages[0]['logo']['w']);

        $pdfP = $this->get("/orders/{$order->id}/pdf?orientation=portrait");
        $pdfP->assertOk();
        $this->assertStringStartsWith('%PDF', $pdfP->getContent());
    }

    public function test_export_excel_generates_valid_xlsx_with_screenshot_columns(): void
    {
        $res = $this->get('/orders/export');
        $res->assertOk();
        $bin = $res->getContent();

        // PK header untuk file ZIP/XLSX valid + verifikasi entry worksheet & workbook terbaca ZIP
        $this->assertSame("PK\x03\x04", substr($bin, 0, 4));
        $this->assertNotFalse(strpos($bin, 'xl/worksheets/sheet1.xml'));
        $this->assertNotFalse(strpos($bin, 'xl/worksheets/sheet2.xml'));
        $this->assertNotFalse(strpos($bin, 'xl/workbook.xml'));

        // Dekompresi entry pertama (sheet1.xml) dari Local File Header ZIP & pastikan kolom persis gambar ada
        $nameLen = unpack('v', substr($bin, 26, 2))[1];
        $extraLen = unpack('v', substr($bin, 28, 2))[1];
        $compSize = unpack('V', substr($bin, 18, 4))[1];
        $compressedSheet1 = substr($bin, 30 + $nameLen + $extraLen, $compSize);
        $sheet1Xml = gzinflate($compressedSheet1);
        $this->assertNotFalse($sheet1Xml);
        foreach (['No.Order', 'Tgl.Order', 'Estimasi', 'Pelanggan', 'NoTelp', 'Jml Total', 'Status', 'Keterangan'] as $col) {
            $this->assertStringContainsString($col, $sheet1Xml);
        }
    }

    public function test_monitor_status_update_records_log_and_keterangan(): void
    {
        $order = Order::where('status', '!=', 'selesai')->first();
        $this->post("/orders/{$order->id}/status", [
            'status' => 'selesai',
            'note' => 'Update status order',
            'actor_name' => 'Operator 1',
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame('selesai', $order->status);
        $this->assertSame('Selesai - Update status order', $order->status_note);
        $this->assertDatabaseHas('order_logs', [
            'order_id' => $order->id,
            'to_status' => 'selesai',
            'actor_name' => 'Operator 1',
        ]);
    }

    public function test_hpp_calculator_area_and_sheet_imposition(): void
    {
        $svc = app(HppCalculatorService::class);
        // A3+ (31x47 cm) diisi kartu nama (9x5.5 cm, bleed 3mm):
        // normal: floor(31/9.3)=3 * floor(47/5.8)=8 => 24
        // rotated: floor(31/5.8)=5 * floor(47/9.3)=5 => 25 -> maks 25 pcs/lmbr
        $this->assertEquals(25, HppCalculatorService::maxPerSheet(31, 47, 9, 5.5, 3));

        $area = $svc->calculateArea([
            'qty' => 1,
            'width' => 300,
            'height' => 100,
            'dim_unit' => 'cm',
            'waste_percent' => 10,
            'material_cost_m2' => 10000,
            'ink_cost_m2' => 2000,
            'finishing_per_pcs' => 3000,
            'labor_machine_total' => 5000,
            'design_fee' => 0,
            'margin_percent' => 50,
        ]);
        // bahan: 3 * 1.1 * 10000 = 33000, tinta: 3 * 2000 = 6000, finishing: 3000, labor: 5000 => 47000
        $this->assertEquals(47000, $area['total_hpp']);
        $this->assertEquals(94000, $area['recommended_price_total']);

        $this->post('/hpp', [
            'title' => 'Kartu Nama A3+',
            'mode' => 'sheet',
            'qty' => 100,
            'margin_percent' => 40,
            'sheet_width_cm' => 31,
            'sheet_height_cm' => 47,
            'item_width_cm' => 9,
            'item_height_cm' => 5.5,
            'bleed_mm' => 3,
            'fit_per_sheet' => 0,
            'insheet_sheets' => 2,
            'paper_cost_sheet' => 1500,
            'print_cost_sheet' => 1500,
            'print_sides' => 1,
            'setup_plate_cost' => 0,
            'finishing_total' => 6000,
            'save_as_product' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('hpp_calculations', ['title' => 'Kartu Nama A3+', 'mode' => 'sheet']);
        $this->assertDatabaseHas('products', ['name' => 'KARTU NAMA A3+']);
    }

    public function test_upload_and_reset_nota_logo(): void
    {
        $file = UploadedFile::fake()->image('logo-baru.png', 200, 100);
        $this->post('/settings/logo', ['logo' => $file])->assertRedirect();

        $settings = Setting::current();
        $this->assertNotNull($settings->logo_path);
        $this->assertFileExists(public_path($settings->logo_path));

        $uploadedFile = public_path($settings->logo_path);
        $this->delete('/settings/logo')->assertRedirect();
        $this->assertNull($settings->fresh()->logo_path);
        $this->assertFileDoesNotExist($uploadedFile);
    }

    public function test_hpp_calculator_can_link_and_update_existing_product(): void
    {
        $flexy = Product::where('code', '0200200003')->firstOrFail();

        $this->post('/hpp', [
            'selected_product_id' => $flexy->id,
            'title' => 'FLEXY CHINA 3x1 m',
            'mode' => 'area',
            'qty' => 1,
            'width' => 300,
            'height' => 100,
            'dim_unit' => 'cm',
            'waste_percent' => 10,
            'material_cost_m2' => 10000,
            'ink_cost_m2' => 2000,
            'finishing_per_pcs' => 3000,
            'labor_machine_total' => 5000,
            'design_fee' => 0,
            'margin_percent' => 50,
            'update_selected_product' => 1,
        ])->assertRedirect();

        $hpp = HppCalculation::latest('id')->firstOrFail();
        $this->assertSame($flexy->id, $hpp->product_id);
        $this->assertSame(47000, $hpp->total_hpp);

        // Total 3 m2: HPP/m2 = round(47000 / 3) = 15667, Rec/m2 = round(94000 / 3) = 31333
        $flexy->refresh();
        $this->assertSame(15667, $flexy->cost_price);
        $this->assertSame(31333, $flexy->price);
    }

    public function test_guest_is_redirected_and_admin_can_login_and_logout(): void
    {
        auth()->logout();

        $this->get('/')->assertRedirect(route('login'));
        $this->get('/orders')->assertRedirect(route('login'));
        $this->get('/login')->assertOk();

        $this->post('/login', [
            'username' => 'admin',
            'password' => 'salah123',
        ])->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->post('/login', [
            'username' => 'admin',
            'password' => 'sakinah2027',
        ])->assertRedirect(route('orders.index'));
        $this->assertAuthenticated();

        $this->get('/')->assertOk();

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_orders_and_monitor_support_customer_grouping_search_sort_and_filtered_notas(): void
    {
        $yogya = Customer::where('name', 'YOGYA KARAWANG')->firstOrFail();

        // Filter daftar pesanan & tampilan nota khusus YOGYA KARAWANG
        $notaRes = $this->get('/orders?'.http_build_query([
            'customer_id' => $yogya->id,
            'view' => 'nota',
            'sort' => 'total_desc',
        ]));
        $notaRes->assertOk();
        $notaRes->assertSee('SO2612-00001');
        $notaRes->assertDontSee('SO2612-00002');

        // Grouping & sortir di Daftar Pesanan
        foreach (['customer', 'status', 'date'] as $groupBy) {
            $this->get('/orders?'.http_build_query([
                'group_by' => $groupBy,
                'sort' => 'status',
            ]))->assertOk();
        }

        // Grouping, search, dan sortir di Monitor Status
        $monRes = $this->get('/monitor?'.http_build_query([
            'q' => 'YOGYA',
            'customer_id' => $yogya->id,
            'group_by' => 'customer',
            'sort' => 'customer_asc',
        ]));
        $monRes->assertOk();
        $monRes->assertSee('YOGYA KARAWANG');
        $monRes->assertSee('SO2612-00001');
        $monRes->assertDontSee('SO2612-00002');
    }

    public function test_order_payment_status_dropdown_toggle_and_filter(): void
    {
        $unpaidOrder = Order::where('order_no', 'SO2612-00003')->firstOrFail();
        $this->assertGreaterThan(0, $unpaidOrder->due);

        // Filter belum lunas
        $this->get('/orders?payment=belum')
            ->assertOk()
            ->assertSee('SO2612-00003')
            ->assertDontSee('SO2612-00001');

        // Ubah langsung lewat dropdown ke LUNAS
        $this->post("/orders/{$unpaidOrder->id}/payment", [
            'payment_status' => 'lunas',
        ])->assertRedirect();

        $unpaidOrder->refresh();
        $this->assertSame(0, $unpaidOrder->due);
        $this->assertSame($unpaidOrder->total, $unpaidOrder->paid);

        // Filter sudah lunas
        $this->get('/orders?payment=lunas')
            ->assertOk()
            ->assertSee('SO2612-00003')
            ->assertSee('SO2612-00001');

        // Kembalikan lewat dropdown ke BELUM LUNAS
        $this->post("/orders/{$unpaidOrder->id}/payment", [
            'payment_status' => 'belum',
        ])->assertRedirect();

        $unpaidOrder->refresh();
        $this->assertSame($unpaidOrder->total, $unpaidOrder->due);
        $this->assertSame(0, $unpaidOrder->paid);

        // Ubah status dari dropdown Daftar Pesanan -> otomatis terupdate di Monitor
        $this->post("/orders/{$unpaidOrder->id}/status", [
            'status' => 'selesai',
            'actor_name' => 'Admin Sakinah',
        ])->assertRedirect();

        $unpaidOrder->refresh();
        $this->assertSame('selesai', $unpaidOrder->status);
        $this->get('/monitor?q=SO2612-00003')
            ->assertOk()
            ->assertSee('SO2612-00003');
    }

    public function test_stock_deduction_on_order_restore_on_cancel_and_manual_adjustment(): void
    {
        $cust = Customer::firstOrFail();
        $flexy = Product::where('code', '0200200003')->firstOrFail();
        $flexy->update(['track_stock' => true, 'stock' => 50, 'min_stock' => 10]);

        $this->get('/stocks')->assertOk()->assertSee($flexy->name);

        // Buat order 4m x 1m (qty 1 = 4 m2) -> stok berkurang jadi 46
        $this->post('/orders', [
            'customer_id' => (string) $cust->id,
            'title' => 'Order Potong Stok',
            'creator_name' => 'Kasir',
            'items' => [
                [
                    'product_id' => $flexy->id,
                    'description' => 'Banner Uji Stok',
                    'qty' => 1,
                    'width' => 4,
                    'height' => 1,
                    'dimension_unit' => 'm',
                    'design_fee' => 0,
                    'other_fee' => 0,
                ],
            ],
        ])->assertRedirect();

        $order = Order::latest('id')->firstOrFail();
        $flexy->refresh();
        $this->assertEquals(46.0, (float) $flexy->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $flexy->id,
            'order_id' => $order->id,
            'type' => 'out',
        ]);

        // Ubah status order menjadi batal -> stok kembali ke 50
        $this->post("/orders/{$order->id}/status", [
            'status' => 'batal',
            'actor_name' => 'Admin Sakinah',
        ])->assertRedirect();

        $flexy->refresh();
        $this->assertEquals(50.0, (float) $flexy->stock);

        // Penyesuaian stok masuk manual +25 -> jadi 75, lalu stock opname set ke 60
        $this->post('/stocks/adjust', [
            'product_id' => $flexy->id,
            'type' => 'in',
            'quantity' => 25,
            'note' => 'Restock roll baru',
        ])->assertRedirect();

        $flexy->refresh();
        $this->assertEquals(75.0, (float) $flexy->stock);

        $this->post('/stocks/adjust', [
            'product_id' => $flexy->id,
            'type' => 'adjust',
            'quantity' => 60,
            'note' => 'Stock opname gudang',
        ])->assertRedirect();

        $flexy->refresh();
        $this->assertEquals(60.0, (float) $flexy->stock);
        $this->assertGreaterThanOrEqual(4, StockMovement::where('product_id', $flexy->id)->count());
    }

    public function test_installment_payment_with_cash_change_receivables_and_cashbook(): void
    {
        $unpaidOrder = Order::where('order_no', 'SO2612-00003')->firstOrFail();
        $this->assertGreaterThan(0, $unpaidOrder->due);

        $this->get('/receivables')->assertOk()->assertSee('SO2612-00003');

        // Bayar cicilan Rp 100.000 dengan uang tunai diterima Rp 150.000 (kembalian Rp 50.000)
        $this->post("/orders/{$unpaidOrder->id}/payment", [
            'installment_amount' => 100000,
            'method' => 'tunai',
            'cash_received' => 150000,
            'reference' => 'CICIL-01',
            'note' => 'Cicilan tahap 1',
        ])->assertRedirect();

        $unpaidOrder->refresh();
        $this->assertSame(100000, (int) $unpaidOrder->cash_paid);

        $payment = OrderPayment::where('order_id', $unpaidOrder->id)->latest('id')->firstOrFail();
        $this->assertSame(100000, (int) $payment->amount);
        $this->assertSame(150000, (int) $payment->cash_received);
        $this->assertSame(50000, (int) $payment->change_amount);

        // Kas Harian mencatat transaksi cicilan tersebut
        $this->get('/cashbook')
            ->assertOk()
            ->assertSee('SO2612-00003')
            ->assertSee('CICIL-01');

        // Route thermal sudah dihapus
        $this->get("/orders/{$unpaidOrder->id}/thermal")->assertNotFound();
    }

    public function test_role_access_between_kasir_and_admin_and_user_management(): void
    {
        // Admin bisa mengakses manajemen user & menambah akun kasir baru
        $this->get('/users')->assertOk()->assertSee('kasir');

        $this->post('/users', [
            'name' => 'Kasir Shift 2',
            'username' => 'kasir2',
            'role' => 'kasir',
            'password' => 'rahasia123',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'username' => 'kasir2',
            'role' => 'kasir',
        ]);

        // Login sebagai kasir: boleh buka rute operasional, dilarang (403) ke HPP, Laporan Laba, Pengaturan, dan User
        $kasir = User::where('username', 'kasir')->firstOrFail();

        $this->actingAs($kasir);

        foreach (['/', '/orders', '/monitor', '/receivables', '/stocks', '/products', '/customers', '/cashbook'] as $allowedUrl) {
            $this->get($allowedUrl)->assertOk();
        }

        foreach (['/hpp', '/reports', '/settings', '/users'] as $adminOnlyUrl) {
            $this->get($adminOnlyUrl)->assertForbidden();
        }
    }

    public function test_pos_card_grid_and_floating_modal_json_order_creation(): void
    {
        $cust = Customer::firstOrFail();
        $flexy = Product::where('code', '0200200003')->firstOrFail();
        $flexy->update(['track_stock' => true, 'stock' => 40]);

        $this->get('/orders/create')
            ->assertOk()
            ->assertSee('posProductGrid')
            ->assertSee('posOrderModal')
            ->assertSee('posSuccessToast')
            ->assertSee('mPayMethod')
            ->assertSee('mCustomerMoney')
            ->assertSee($flexy->name);

        $this->get('/orders/create?mode=classic')
            ->assertOk()
            ->assertSee('orderForm');

        $res = $this->postJson('/orders', [
            'customer_id' => (string) $cust->id,
            'title' => 'Order Via Modal Mengambang',
            'creator_name' => 'Kasir Sakinah',
            'cash_paid' => 40000,
            'cash_received' => 50000,
            'items' => [
                [
                    'product_id' => $flexy->id,
                    'description' => 'Spanduk Modal',
                    'qty' => 1,
                    'width' => 200,
                    'height' => 100,
                    'dimension_unit' => 'cm',
                    'unit_price' => 20000,
                    'unit_hpp' => 10000,
                    'design_fee' => 0,
                    'other_fee' => 0,
                ],
            ],
        ]);

        $res->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('order.total', 40000)
            ->assertJsonPath('order.due', 0);

        $this->assertDatabaseHas('order_payments', [
            'order_id' => $res->json('order.id'),
            'amount' => 40000,
            'cash_received' => 50000,
            'change_amount' => 10000,
        ]);

        $this->assertStringContainsString('berhasil dibuat', (string) $res->json('message'));

        // Order dengan DP sebagian -> harus berstatus Belum Lunas (due > 0)
        $dpRes = $this->postJson('/orders', [
            'customer_id' => (string) $cust->id,
            'title' => 'Order Dengan DP Sebagian',
            'creator_name' => 'Kasir Sakinah',
            'down_payment' => 15000,
            'payment_ref' => 'DP Cash',
            'items' => [
                [
                    'product_id' => $flexy->id,
                    'description' => 'Spanduk DP',
                    'qty' => 1,
                    'width' => 200,
                    'height' => 100,
                    'dimension_unit' => 'cm',
                    'unit_price' => 20000,
                    'unit_hpp' => 10000,
                    'design_fee' => 0,
                    'other_fee' => 0,
                ],
            ],
        ]);

        $dpRes->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('order.total', 40000)
            ->assertJsonPath('order.paid', 15000)
            ->assertJsonPath('order.due', 25000);

        $flexy->refresh();
        $this->assertEquals(36.0, (float) $flexy->stock);
    }

    public function test_receivables_card_grid_and_floating_modal_json_payment(): void
    {
        $unpaidOrder = Order::where('order_no', 'SO2612-00003')->firstOrFail();

        $this->get('/receivables')
            ->assertOk()
            ->assertSee('receivablesGrid')
            ->assertSee('receivableModal')
            ->assertSee('recSuccessToast')
            ->assertSee('SO2612-00003');

        $res = $this->postJson("/orders/{$unpaidOrder->id}/payment", [
            'installment_amount' => 50000,
            'method' => 'tunai',
            'cash_received' => 100000,
            'reference' => 'MODAL-PIUTANG',
            'note' => 'Cicilan via modal kotak piutang',
        ]);

        $res->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('order.order_no', 'SO2612-00003')
            ->assertJsonPath('payment.amount', 50000)
            ->assertJsonPath('payment.change_amount', 50000);

        $this->assertStringContainsString('berhasil dicatat', (string) $res->json('message'));

        $unpaidCount = Order::where('status', '!=', 'batal')
            ->where('total', '>', 0)
            ->whereRaw('(down_payment + cash_paid + noncash_paid) < total')
            ->count();
        $this->assertGreaterThanOrEqual(2, $unpaidCount);

        // Mode Print Semua Nota Piutang
        $allRes = $this->get('/receivables?view=nota')
            ->assertOk()
            ->assertSee('notaPreviewShell')
            ->assertSee("Semua Nota Piutang: {$unpaidCount} nota")
            ->assertSee('SO2612-00003');
        $this->assertSame($unpaidCount, $allRes->viewData('notaOrdersCount'));

        // Mode Print Nota Tertentu (hanya 1 nota yang dipilih)
        $singleRes = $this->get("/receivables?view=nota&order_ids={$unpaidOrder->id}")
            ->assertOk()
            ->assertSee('notaPreviewShell')
            ->assertSee('Nota Tertentu: 1 nota')
            ->assertSee('SO2612-00003');
        $this->assertSame(1, $singleRes->viewData('notaOrdersCount'));
    }

    public function test_monthly_financial_archive_dashboard_reset_and_excel_export(): void
    {
        $cust = Customer::firstOrFail();
        $flexy = Product::where('code', '0200200003')->firstOrFail();
        $lastMonth = now('Asia/Jakarta')->subMonthNoOverflow()->startOfMonth()->addDays(5);
        $lastMonthKey = $lastMonth->format('Y-m');

        // Dashboard omzet & arsip bulan lalu sebelum tambah order bulan lalu
        $initialRev = $this->get('/')->assertOk()->viewData('monthRevenue');
        $beforeArchives = collect($this->get('/reports')->assertOk()->viewData('archives'));
        $beforeLastMonthOmzet = (int) ($beforeArchives->firstWhere('month', $lastMonthKey)['omzet'] ?? 0);
        $beforeLastMonthCount = (int) ($beforeArchives->firstWhere('month', $lastMonthKey)['count'] ?? 0);

        // Buat order pada bulan lalu (seharusnya TIDAK masuk ke Omzet Bulan Ini di Dashboard, tapi masuk Arsip Bulanan)
        $this->post('/orders', [
            'customer_id' => (string) $cust->id,
            'title' => 'Order Bulan Lalu',
            'order_date' => $lastMonth->format('Y-m-d\TH:i'),
            'cash_paid' => 50000,
            'items' => [
                [
                    'product_id' => $flexy->id,
                    'description' => 'Banner Bulan Lalu',
                    'qty' => 2,
                    'width' => 100,
                    'height' => 100,
                    'dimension_unit' => 'cm',
                    'unit_price' => 25000,
                    'unit_hpp' => 13500,
                    'design_fee' => 0,
                    'other_fee' => 0,
                ],
            ],
        ])->assertRedirect();

        // Omzet Bulan Ini di Dashboard tetap ter-reset untuk bulan berjalan (tidak tercampur bulan lalu)
        $afterRev = $this->get('/')->assertOk()->viewData('monthRevenue');
        $this->assertSame($initialRev, $afterRev);

        // Arsip Bulanan di /reports menampilkan tambahan order bulan lalu tersebut
        $repRes = $this->get("/reports?month={$lastMonthKey}")->assertOk();
        $archives = collect($repRes->viewData('archives'));
        $archivedLastMonth = $archives->firstWhere('month', $lastMonthKey);
        $this->assertNotNull($archivedLastMonth);
        $this->assertSame($beforeLastMonthOmzet + 50000, (int) $archivedLastMonth['omzet']);
        $this->assertSame($beforeLastMonthCount + 1, (int) $repRes->viewData('summary')['count']);

        // Export Excel Laporan Keuangan (.xlsx) untuk arsip bulan lalu valid ZIP/OOXML
        $xlsxRes = $this->get("/reports/export?month={$lastMonthKey}");
        $xlsxRes->assertOk();
        $bin = $xlsxRes->getContent();
        $this->assertSame("PK\x03\x04", substr($bin, 0, 4));
        $this->assertNotFalse(strpos($bin, 'xl/worksheets/sheet1.xml'));
        $this->assertNotFalse(strpos($bin, 'xl/worksheets/sheet2.xml'));
        $this->assertNotFalse(strpos($bin, 'xl/worksheets/sheet3.xml'));

        // Kasir dilarang mengakses export laporan keuangan
        $kasir = User::where('username', 'kasir')->firstOrFail();
        $this->actingAs($kasir)->get('/reports/export')->assertForbidden();
    }

    public function test_kasir_security_hardening_price_lock_restrictions_and_deactivation(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $kasir = User::where('username', 'kasir')->firstOrFail();
        $cust = Customer::firstOrFail();
        $flexy = Product::where('code', '0200200003')->firstOrFail();
        $order = Order::where('total', '>', 0)->firstOrFail();
        if ($order->due > 0) {
            $this->actingAs($admin)->post("/orders/{$order->id}/payment", ['quick_settle' => 1])->assertRedirect();
            $order->refresh();
        }

        // Admin tidak bisa menonaktifkan akun sendiri
        $this->actingAs($admin)
            ->post("/users/{$admin->id}/toggle-active")
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->isActive());

        // Kasir melihat Dashboard khusus operasional (tanpa Omzet Bulan Ini)
        $this->actingAs($kasir)
            ->get('/')
            ->assertOk()
            ->assertSee('Kas Masuk Hari Ini')
            ->assertSee('Order Hari Ini')
            ->assertDontSee('Omzet Bulan Ini');

        // Rute sensitif wajib 403 bagi Kasir
        $this->get('/orders/export')->assertForbidden();
        $this->get("/orders/{$order->id}/edit")->assertForbidden();
        $this->put("/orders/{$order->id}", [])->assertForbidden();
        $this->delete("/orders/{$order->id}")->assertForbidden();
        $this->post('/stocks/adjust', [
            'product_id' => $flexy->id,
            'type' => 'out',
            'quantity' => 5,
        ])->assertForbidden();
        $this->post('/products', [
            'code' => 'HACK-01',
            'name' => 'Hack Product',
            'cost_price' => 0,
            'price' => 1,
        ])->assertForbidden();
        $this->put("/products/{$flexy->id}", [
            'code' => $flexy->code,
            'name' => $flexy->name,
            'cost_price' => 0,
            'price' => 1,
        ])->assertForbidden();
        $this->delete("/products/{$flexy->id}")->assertForbidden();

        $unusedCust = Customer::create(['name' => 'Pelanggan Sementara']);
        $this->delete("/customers/{$unusedCust->id}")->assertForbidden();
        $this->post("/users/{$admin->id}/toggle-active")->assertForbidden();

        // Kasir dilarang mengubah nota LUNAS menjadi BELUM LUNAS atau menimpa nominal manual
        $this->post("/orders/{$order->id}/payment", ['payment_status' => 'belum'])->assertForbidden();
        $this->post("/orders/{$order->id}/payment", ['down_payment' => 1])->assertForbidden();

        // Kasir mencoba manipulasi harga item saat buat order -> server memaksa harga katalog resmi, sementara diskon diizinkan
        $res = $this->post('/orders', [
            'customer_id' => (string) $cust->id,
            'title' => 'Test Harga Resmi Kasir',
            'discount' => 5000,
            'cash_paid' => 50000,
            'items' => [
                [
                    'product_id' => $flexy->id,
                    'description' => 'Banner Resmi 2x1',
                    'qty' => 1,
                    'width' => 200,
                    'height' => 100,
                    'dimension_unit' => 'cm',
                    'unit_price' => 1,
                    'unit_hpp' => 0,
                    'design_fee' => 0,
                    'other_fee' => 0,
                ],
            ],
        ]);
        $res->assertRedirect();

        $createdOrder = Order::where('title', 'Test Harga Resmi Kasir')->latest('id')->firstOrFail();
        $expectedSubtotal = (int) round(2 * $flexy->price);
        $this->assertSame(5000, $createdOrder->discount);
        $this->assertSame($expectedSubtotal, $createdOrder->subtotal);
        $this->assertSame($flexy->price, $createdOrder->items()->firstOrFail()->unit_price);
        $this->assertSame($flexy->cost_price, $createdOrder->items()->firstOrFail()->unit_hpp);

        // Nonaktifkan akun kasir lewat Admin -> sesi kasir yang sedang berjalan langsung ditendang & login ditolak
        $this->actingAs($admin)
            ->post("/users/{$kasir->id}/toggle-active")
            ->assertRedirect();
        $this->assertFalse($kasir->fresh()->isActive());

        // Kasir yang masih memegang sesi langsung dikeluarkan middleware active
        $this->actingAs($kasir->fresh())
            ->get('/orders')
            ->assertRedirect(route('login'));
        $this->assertGuest();

        // Kasir nonaktif mencoba login kembali ditolak
        $this->post('/login', [
            'username' => 'kasir',
            'password' => 'kasir12345',
        ])->assertSessionHasErrors('username');
        $this->assertGuest();

        // Admin mengaktifkan kembali -> kasir bisa akses lagi
        $this->actingAs($admin)
            ->post("/users/{$kasir->id}/toggle-active")
            ->assertRedirect();
        $this->assertTrue($kasir->fresh()->isActive());
        $this->actingAs($kasir->fresh())->get('/orders')->assertOk();
    }

    public function test_customer_phone_on_order_and_whatsapp_links_in_monitor_and_customers(): void
    {
        $flexy = Product::where('code', '0200200003')->firstOrFail();

        // Pelanggan tanpa nomor HP awal
        $custNoPhone = Customer::create(['name' => 'TOKO WA MANDIRI', 'phone' => '']);

        // Buat order sekaligus isi No HP / WhatsApp pelanggan -> order menyimpan nomor & mengisi master pelanggan yang masih kosong
        $this->post('/orders', [
            'customer_id' => (string) $custNoPhone->id,
            'customer_phone' => '0812-3456-7890',
            'title' => 'Banner Toko WA Mandiri',
            'status' => 'selesai',
            'cash_paid' => 50000,
            'items' => [
                [
                    'product_id' => $flexy->id,
                    'description' => 'Banner Ready',
                    'qty' => 2,
                    'width' => 100,
                    'height' => 100,
                    'dimension_unit' => 'cm',
                    'unit_price' => 25000,
                    'unit_hpp' => 13500,
                    'design_fee' => 0,
                    'other_fee' => 0,
                ],
            ],
        ])->assertRedirect();

        $custNoPhone->refresh();
        $this->assertSame('0812-3456-7890', $custNoPhone->phone);

        $order = Order::where('title', 'Banner Toko WA Mandiri')->latest('id')->firstOrFail();
        $this->assertSame('0812-3456-7890', $order->contact_phone);

        // Helper normalisasi ke 62... dan pesan selesai
        $waUrl = NotaFormatter::orderWhatsappUrl($order);
        $this->assertNotNull($waUrl);
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $waUrl);
        $this->assertStringContainsString(rawurlencode('SELESAI'), $waUrl);

        // Monitor tampilkan tombol WA Selesai dengan tautan wa.me
        $this->get('/monitor')
            ->assertOk()
            ->assertSee('https://wa.me/6281234567890')
            ->assertSee('WA Selesai');

        // Monitor kelompok per pelanggan juga menampilkan tombol WA
        $this->get('/monitor?group_by=customer')
            ->assertOk()
            ->assertSee('https://wa.me/6281234567890');

        // Daftar pelanggan & daftar pesanan & detail nota menampilkan tombol WA
        $this->get('/customers?q=TOKO%20WA')
            ->assertOk()
            ->assertSee('https://wa.me/6281234567890');

        $this->get("/orders/{$order->id}")
            ->assertOk()
            ->assertSee('WA Pesanan Selesai')
            ->assertSee('https://wa.me/6281234567890');
    }

    public function test_audit_fixes_payment_guards_cashbook_sync_and_kasir_ui(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $kasir = User::where('username', 'kasir')->firstOrFail();
        $cust = Customer::firstOrFail();
        $flexy = Product::where('code', '0200200003')->firstOrFail();

        // Kasir tidak melihat tombol Export Excel di dashboard & daftar pesanan, serta mode classic mengunci diskon/harga
        $this->actingAs($kasir)->get('/')->assertOk()->assertDontSee('Export Excel');
        $this->get('/orders')->assertOk()->assertDontSee('Export Excel');
        $this->get('/orders/create?mode=classic')
            ->assertOk()
            ->assertSee('(Terkunci)')
            ->assertSee('const IS_CLASSIC_ADMIN = false;', false);

        // Buat order DP 20.000 dari total 50.000 dengan No HP per-order khusus
        $this->actingAs($admin)->post('/orders', [
            'customer_id' => (string) $cust->id,
            'customer_phone' => '089911223344',
            'title' => 'Order Audit Sync',
            'down_payment' => 20000,
            'items' => [
                [
                    'product_id' => $flexy->id,
                    'description' => 'Banner Audit',
                    'qty' => 2,
                    'width' => 100,
                    'height' => 100,
                    'dimension_unit' => 'cm',
                    'unit_price' => 25000,
                    'unit_hpp' => 13500,
                    'design_fee' => 0,
                    'other_fee' => 0,
                ],
            ],
        ])->assertRedirect();

        $order = Order::where('title', 'Order Audit Sync')->latest('id')->firstOrFail();

        // Pencarian q mendukung orders.customer_phone di Daftar Pesanan & Monitor
        $this->get('/orders?q=089911223344')->assertOk()->assertSee($order->order_no);
        $this->get('/monitor?q=089911223344')->assertOk()->assertSee($order->order_no);

        // Overpayment cicilan (> sisa 30.000) wajib ditolak validasi 422
        $this->postJson("/orders/{$order->id}/payment", [
            'installment_amount' => 45000,
            'method' => 'tunai',
        ])->assertUnprocessable()->assertJsonValidationErrors('installment_amount');

        // Edit Order mengubah cash_paid -> order_payments ikut tersinkron
        $this->put("/orders/{$order->id}", [
            'customer_id' => (string) $cust->id,
            'customer_phone' => '089911223344',
            'title' => 'Order Audit Sync',
            'down_payment' => 20000,
            'cash_paid' => 15000,
            'noncash_paid' => 0,
            'items' => [
                [
                    'product_id' => $flexy->id,
                    'description' => 'Banner Audit',
                    'qty' => 2,
                    'width' => 100,
                    'height' => 100,
                    'dimension_unit' => 'cm',
                    'unit_price' => 25000,
                    'unit_hpp' => 13500,
                    'design_fee' => 0,
                    'other_fee' => 0,
                ],
            ],
        ])->assertRedirect();

        $this->assertSame(35000, (int) $order->fresh()->paid);
        $this->assertSame(35000, (int) $order->payments()->sum('amount'));

        // Order berstatus batal tidak dapat dilunasi atau menerima cicilan
        $this->post("/orders/{$order->id}/status", ['status' => 'batal'])->assertRedirect();
        $this->postJson("/orders/{$order->id}/payment", [
            'installment_amount' => 10000,
            'method' => 'tunai',
        ])->assertUnprocessable()->assertJsonValidationErrors('installment_amount');
        $this->post("/orders/{$order->id}/payment", ['quick_settle' => 1])->assertSessionHas('error');
        $this->assertSame(35000, (int) $order->fresh()->paid);
    }

    public function test_price_tiers_multi_price_order_and_nota_layout_customization(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $kasir = User::where('username', 'kasir')->firstOrFail();
        $cust = Customer::firstOrFail();
        $flexy = Product::where('code', '0200200003')->firstOrFail();

        $resellerTier = PriceTier::where('slug', 'reseller')->firstOrFail();

        // Kasir dilarang mengelola kategori harga
        $this->actingAs($kasir)->post('/price-tiers', ['name' => 'VIP'])->assertForbidden();

        // Admin menambah kategori harga baru & mengatur harga Reseller pada produk
        $this->actingAs($admin)->post('/price-tiers', ['name' => 'Grosir'])->assertRedirect();
        $grosirTier = PriceTier::where('name', 'Grosir')->firstOrFail();

        $this->put("/products/{$flexy->id}", [
            'code' => $flexy->code,
            'name' => $flexy->name,
            'category' => $flexy->category,
            'pricing_unit' => $flexy->pricing_unit,
            'unit_label' => $flexy->unit_label,
            'cost_price' => $flexy->cost_price,
            'price' => 25000,
            'is_active' => 1,
            'prices' => [
                $resellerTier->id => 18000,
                $grosirTier->id => 15000,
            ],
        ])->assertRedirect();

        $this->assertSame(18000, $flexy->fresh('prices')->priceForTier($resellerTier->id));
        $this->assertSame(15000, $flexy->fresh('prices')->priceForTier($grosirTier->id));

        // Kasir order dengan memilih harga Reseller (meski kirim unit_price=1, server wajib pakai harga resmi Reseller 18.000)
        $this->actingAs($kasir)->post('/orders', [
            'customer_id' => (string) $cust->id,
            'price_tier_id' => $resellerTier->id,
            'title' => 'Order Reseller Test',
            'cash_paid' => 36000,
            'items' => [
                [
                    'product_id' => $flexy->id,
                    'description' => 'Banner Reseller',
                    'qty' => 2,
                    'width' => 100,
                    'height' => 100,
                    'dimension_unit' => 'cm',
                    'unit_price' => 1,
                    'unit_hpp' => 0,
                    'design_fee' => 0,
                    'other_fee' => 0,
                ],
            ],
        ])->assertRedirect();

        $resellerOrder = Order::where('title', 'Order Reseller Test')->latest('id')->firstOrFail();
        $this->assertSame($resellerTier->id, $resellerOrder->price_tier_id);
        $this->assertSame('Reseller', $resellerOrder->price_tier_name);
        $this->assertSame(36000, $resellerOrder->total);
        $this->assertSame(18000, $resellerOrder->items()->firstOrFail()->unit_price);

        // Pengaturan tata letak nota, font continuous form & spasi huruf tersimpan dan muncul di preview
        $this->actingAs($admin)->post('/settings', [
            'business_name' => 'Percetakan Sakinah',
            'order_prefix' => 'SO',
            'default_tax_percent' => 0,
            'nota_font_family' => 'courier',
            'nota_font_scale' => 1.05,
            'nota_letter_spacing' => 0.6,
            'nota_line_height' => 1.35,
            'nota_default_orientation' => 'landscape',
            'nota_offset_x_pt' => 4,
            'nota_offset_y_pt' => -2,
            'nota_doc_title' => 'Nota Resmi',
            'nota_signature_left' => 'Kasir',
            'nota_signature_right' => 'Pelanggan',
            'nota_show_header_kop' => '1',
            'nota_show_logo' => '1',
            'nota_show_tagline' => '1',
            'nota_show_customer_address' => '1',
            'nota_show_terbilang' => '1',
            'nota_show_signatures' => '1',
            'nota_show_footer_notes' => '1',
        ])->assertRedirect();

        $this->get("/orders/{$resellerOrder->id}")
            ->assertOk()
            ->assertSee('letter-spacing: 0.6pt', false)
            ->assertSee('Nota Resmi');
    }

    public function test_invoice_layout_surat_jalan_customer_tier_reports_nota_and_desain_role(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $resellerTier = PriceTier::where('name', 'Reseller')->firstOrFail();

        // 1. Default nota layout pakai judul Invoice, Arial (sans), kolom Dimensi terpisah & tanpa Jasa Desain/Lain2
        $order = Order::with(['customer', 'items', 'payments'])->firstOrFail();
        $this->actingAs($admin)->get("/orders/{$order->id}")
            ->assertOk()
            ->assertSee('Invoice')
            ->assertSee('Dimensi')
            ->assertDontSee('Jasa Desain')
            ->assertDontSee('Lain2');

        // 2. Master Pelanggan simpan kategori harga (Reseller) & akses Surat Jalan dari Pelanggan + Order
        $cust = Customer::firstOrFail();
        $this->put("/customers/{$cust->id}", [
            'name' => $cust->name,
            'phone' => $cust->phone ?? '08123456789',
            'address' => $cust->address ?? 'Jl. Sakinah No. 1',
            'price_tier_id' => $resellerTier->id,
        ])->assertRedirect();

        $cust->refresh();
        $this->assertSame($resellerTier->id, $cust->price_tier_id);

        $this->get("/orders/{$order->id}/surat-jalan")
            ->assertOk()
            ->assertSee('Surat Jalan')
            ->assertSee('No. Transaksi')
            ->assertSee('Nama Pesanan')
            ->assertSee('Jml. Item')
            ->assertSee('Jml. Jenis')
            ->assertSee($order->order_no);

        $this->get("/customers/{$cust->id}/surat-jalan")
            ->assertOk()
            ->assertSee('Surat Jalan')
            ->assertSee($cust->name);

        $this->get('/orders?view=surat_jalan')
            ->assertOk()
            ->assertSee('Surat Jalan')
            ->assertSee('Cetak Semua SJ')
            ->assertSee($order->order_no);

        // 3. Arsip Laporan mendukung search, sort, dan print nota (view=nota)
        $this->get('/reports?q='.urlencode($order->order_no).'&sort=total_desc')
            ->assertOk()
            ->assertSee($order->order_no);

        $this->get('/reports?view=nota&q='.urlencode($order->order_no))
            ->assertOk()
            ->assertSee('Arsip Print Nota')
            ->assertSee($order->order_no);

        // 4. Dashboard menampilkan Grafik Perkembangan Bulanan
        $this->get('/')
            ->assertOk()
            ->assertSee('Grafik Perkembangan Bulanan');

        // 5. Role Design Grafis (desain) default hanya akses Dashboard, Order, Daftar Pesanan & Stok
        $this->post('/users', [
            'name' => 'Rina Desainer',
            'username' => 'desain1',
            'role' => 'desain',
            'password' => 'rahasia123',
        ])->assertRedirect();

        $desain = User::where('username', 'desain1')->firstOrFail();
        $this->actingAs($desain)->get('/')->assertOk();
        $this->actingAs($desain)->get('/orders/create')->assertOk();
        $this->actingAs($desain)->get('/orders')->assertOk();
        $this->actingAs($desain)->get('/stocks')->assertOk();

        $this->actingAs($desain)->get('/monitor')->assertForbidden();
        $this->actingAs($desain)->get('/receivables')->assertForbidden();
        $this->actingAs($desain)->get('/customers')->assertForbidden();
        $this->actingAs($desain)->get('/reports')->assertForbidden();

        // Owner/Admin bisa custom fitur yang boleh diakses oleh Rina Desainer (misal buka Monitor Status)
        $this->actingAs($admin)->put("/users/{$desain->id}", [
            'name' => 'Rina Desainer',
            'role' => 'desain',
            'custom_menus_submitted' => '1',
            'allowed_menus' => ['dashboard', 'orders_create', 'orders_index', 'stocks', 'monitor'],
        ])->assertRedirect();

        $this->actingAs($desain->fresh())->get('/monitor')->assertOk();
        $this->actingAs($desain->fresh())->get('/receivables')->assertForbidden();

        // Operator Design Grafis boleh update stok langsung; Kasir tetap dilarang (403)
        $prod = Product::firstOrFail();
        $this->actingAs($desain->fresh())->post('/stocks/adjust', [
            'product_id' => $prod->id,
            'type' => 'adjust',
            'quantity' => 55,
            'note' => 'Update stok oleh desainer',
        ])->assertRedirect();
        $this->assertEquals(55.0, (float) $prod->fresh()->stock);

        $kasir = User::where('role', 'kasir')->firstOrFail();
        $this->actingAs($kasir)->post('/stocks/adjust', [
            'product_id' => $prod->id,
            'type' => 'adjust',
            'quantity' => 99,
        ])->assertForbidden();
    }

    public function test_raw_escp_dotmatrix_lx310_nota_surat_jalan_and_settings(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $order = Order::with(['customer', 'items'])->firstOrFail();
        $cust = Customer::firstOrFail();

        // Simpan pengaturan printer Epson LX-310 9.5 x 11" (Draft & NLQ)
        $this->actingAs($admin)->post('/settings', [
            'business_name' => 'Percetakan Sakinah',
            'order_prefix' => 'SO',
            'default_tax_percent' => 0,
            'nota_default_orientation' => 'fanfold11',
            'nota_show_header_kop' => '1',
            'nota_show_logo' => '1',
            'dotmatrix_printer_name' => 'EPSON LX-310',
            'dotmatrix_paper' => '9.5x11',
            'dotmatrix_quality' => 'draft',
        ])->assertRedirect();

        $cfg = Setting::current()->fresh()->notaConfig();
        $this->assertSame('fanfold11', $cfg['default_orientation']);
        $this->assertSame('EPSON LX-310', $cfg['dotmatrix_printer_name']);
        $this->assertSame('9.5x11', $cfg['dotmatrix_paper']);
        $this->assertSame('draft', $cfg['dotmatrix_quality']);

        // Endpoint RAW ESC/P Nota mengembalikan stream ESC/P valid Epson LX-310 (ESC @ + ESC t 0 + 66 lines 9.5x11 + 10 CPI + Draft + Form Feed)
        $notaRes = $this->getJson("/orders/{$order->id}/raw-escp")
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'printer' => 'EPSON LX-310',
                'paper' => '9.5x11',
                'quality' => 'draft',
            ]);

        $raw = base64_decode($notaRes->json('base64'), true);
        $this->assertNotFalse($raw);
        $this->assertStringStartsWith("\x1B\x40\x1B\x74\x00\x1B\x32\x1BC".chr(66)."\x1BP\x1Bx\x00", $raw);
        $this->assertStringEndsWith("\x0C", $raw);
        $this->assertStringContainsString($order->order_no, $notaRes->json('preview'));
        $this->assertStringContainsString('Nama Item', $notaRes->json('preview'));

        if (function_exists('imagecreatefromstring') && is_file(public_path('images/logo-nota-default.png'))) {
            $this->assertStringContainsString("\x1B\x2A\x00", $raw);
            $this->assertStringStartsWith('data:image/png;base64,', (string) $notaRes->json('logo_preview'));
        }

        // Hapus blok bit-image ESC * (m nL nH <n bytes>) lalu pastikan sisa byte teks RAW hanya ASCII murni
        $withoutBitImage = preg_replace_callback('/\x1B\x2A.(..)/s', static function (array $m) use (&$raw) {
            return '';
        }, $raw);
        $pos = 0;
        $textOnly = '';
        while (($idx = strpos($raw, "\x1B\x2A", $pos)) !== false) {
            $textOnly .= substr($raw, $pos, $idx - $pos);
            $len = ord($raw[$idx + 3]) + ord($raw[$idx + 4]) * 256;
            $pos = $idx + 5 + $len;
        }
        $textOnly .= substr($raw, $pos);
        $stripped = preg_replace('/\x1B(?:[@2PEF]|[Cxkt3].|\x24..)|\x0C/', '', $textOnly);
        $this->assertSame(0, preg_match('/[^\x09\x0A\x0D\x20-\x7E]/', $stripped));

        // Endpoint RAW ESC/P Surat Jalan (per order & per pelanggan)
        $sjRes = $this->getJson("/orders/{$order->id}/surat-jalan/raw-escp")
            ->assertOk()
            ->assertJson(['ok' => true]);
        $this->assertStringContainsString('SURAT JALAN', $sjRes->json('preview'));
        $this->assertStringContainsString($order->order_no, $sjRes->json('preview'));

        $custSjRes = $this->getJson("/customers/{$cust->id}/surat-jalan/raw-escp")
            ->assertOk()
            ->assertJson(['ok' => true]);
        $this->assertStringContainsString('SURAT JALAN', $custSjRes->json('preview'));

        // Tombol & script QZ Tray + halaman tab pratinjau logo 1-bit tersedia di Nota & Surat Jalan
        $this->get("/orders/{$order->id}")
            ->assertOk()
            ->assertSee('Cetak RAW LX-310 (QZ Tray)')
            ->assertSee("/orders/{$order->id}/raw-preview")
            ->assertSee('qz-tray.js');
        $this->get("/orders/{$order->id}/surat-jalan")
            ->assertOk()
            ->assertSee('Cetak RAW LX-310 (QZ Tray)')
            ->assertSee("/orders/{$order->id}/surat-jalan/raw-preview")
            ->assertSee('dotmatrix-qz.js');

        $this->get("/orders/{$order->id}/raw-preview")
            ->assertOk()
            ->assertSee('Cetak Sekarang (QZ Tray)')
            ->assertSee('data:image/png;base64,')
            ->assertSee($order->order_no);
        $this->get("/orders/{$order->id}/surat-jalan/raw-preview")
            ->assertOk()
            ->assertSee('SURAT JALAN')
            ->assertSee('data:image/png;base64,');
        $this->get("/customers/{$cust->id}/surat-jalan/raw-preview")
            ->assertOk()
            ->assertSee('SURAT JALAN');
    }

    public function test_multipage_nota_skips_repeated_header_and_stacks_totals_vertically(): void
    {
        $user = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($user);

        $cust = Customer::firstOrFail();
        $product = Product::firstOrFail();

        $order = Order::create([
            'order_no' => 'SO-MULTI-001',
            'customer_id' => $cust->id,
            'order_date' => now('Asia/Jakarta'),
            'status' => 'antrian',
            'subtotal' => 70000,
            'discount' => 5000,
            'tax' => 7150,
            'other_cost' => 2850,
            'total' => 75000,
            'down_payment' => 25000,
            'cash_paid' => 0,
            'noncash_paid' => 0,
        ]);

        for ($i = 1; $i <= 7; $i++) {
            $order->items()->create([
                'product_id' => $product->id,
                'product_code' => $product->code,
                'product_name' => "Produk Multi {$i}",
                'description' => "Keterangan {$i}",
                'pricing_unit' => 'pcs',
                'qty' => 1,
                'unit_label' => 'pcs',
                'unit_price' => 10000,
                'subtotal' => 10000,
                'sort_order' => $i,
            ]);
        }

        // NotaLayoutBuilder: halaman 1 punya header, halaman 2 langsung produk ke-6 & 7 tanpa header berulang
        $pages = app(NotaLayoutBuilder::class)->build($order->fresh(['customer', 'items']));
        $this->assertCount(2, $pages);

        $page1Texts = array_column($pages[0]['texts'], 'text');
        $page2Texts = array_column($pages[1]['texts'], 'text');
        $this->assertContains('Kepada', $page1Texts);
        $this->assertContains('Nama Item', $page1Texts);
        $this->assertNotContains('Kepada', $page2Texts);
        $this->assertNotContains('Nama Item', $page2Texts);
        $this->assertContains('Produk Multi 6', $page2Texts);
        $this->assertContains('Produk Multi 7', $page2Texts);

        // Semua label ringkasan total & PPN rata ke bawah pada satu kolom (x sama)
        $summaryLabels = ['Total Transaksi', 'Diskon', 'PPN', 'Grand Total', 'Uang Muka', 'Sisa/Kekurangan'];
        $summaryXs = [];
        foreach ($pages[1]['texts'] as $node) {
            if (in_array($node['text'], $summaryLabels, true)) {
                $summaryXs[$node['text']] = $node['x'];
            }
        }
        $this->assertCount(count($summaryLabels), $summaryXs);
        $this->assertCount(1, array_unique(array_values($summaryXs)));

        // EscpRawPrinter (mode 9.5x5.5 -> 2 halaman untuk 7 item): halaman 2 tidak mengulang header
        $setting = Setting::current();
        $setting->update([
            'nota_config' => array_merge($setting->notaConfig(), ['dotmatrix_paper' => '9.5x5.5']),
        ]);
        $escp = app(EscpRawPrinter::class)->formatNota($order->fresh(['customer', 'items']), $setting->fresh());
        $escpPages = array_values(array_filter(explode("\x0C", $escp['raw']), fn ($p) => trim($p) !== ''));
        $this->assertCount(2, $escpPages);
        $this->assertStringContainsString('Kepada', $escpPages[0]);
        $this->assertStringNotContainsString('Kepada', $escpPages[1]);
        $this->assertStringNotContainsString('Nama Item', $escpPages[1]);
        $this->assertStringContainsString('Produk Multi 6', $escpPages[1]);
        $this->assertStringContainsString('Grand Total', $escpPages[1]);
        $this->assertStringContainsString('PPN', $escpPages[1]);
    }

    public function test_lain_lain_category_and_multiline_item_notes_render_on_nota_and_escp(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin);

        // Kategori Lain-lain muncul & bisa disaring di Bahan & Layanan
        $prod = Product::create([
            'code' => '0100400004',
            'name' => 'KAOS',
            'category' => 'Lain-lain',
            'pricing_unit' => 'pcs',
            'unit_label' => 'PCS',
            'price' => 65000,
            'cost_price' => 40000,
            'track_stock' => false,
            'is_active' => true,
        ]);

        $this->get('/products?cat=Lain-lain')
            ->assertOk()
            ->assertSee('Lain-lain')
            ->assertSee('KAOS');

        $multilineNotes = implode("\n", [
            '1. Pipin S Aripin XL',
            '2. M Devi Anwar XL',
            '3. Aguslani Muslih ZA XL',
            '4. KJM XL',
            '5. Burhan Latip XL',
            '6. Cep Junjun Guntara XXXL',
            '7. Indra Riana Rosid XL',
            '8. Tedy Sopyan L',
            '9. Darusalam XL',
            '10. Yogi Iskandar L',
            '11. Irfan Halim L',
            '12. Tedy Trisna Putra XXL',
        ]);

        $cust = Customer::firstOrFail();
        $res = $this->postJson('/orders', [
            'customer_id' => (string) $cust->id,
            'title' => 'KEMEJA',
            'items' => [[
                'product_id' => $prod->id,
                'description' => 'KEMEJA',
                'notes' => $multilineNotes,
                'qty' => 12,
                'width' => 100,
                'height' => 100,
                'dimension_unit' => 'cm',
            ]],
        ])->assertCreated();

        $order = Order::with(['customer', 'items'])->latest('id')->firstOrFail();
        $this->assertStringContainsString('12. Tedy Trisna Putra XXL', $order->items->first()->notes);

        // NotaLayoutBuilder & EscpRawPrinter merender multi-baris daftar nama tanpa label "Pesanan :" di header
        $pages = app(NotaLayoutBuilder::class)->build($order);
        $texts = array_column($pages[0]['texts'], 'text');
        $this->assertContains('KEMEJA', $texts);
        $this->assertContains('1. Pipin S Aripin XL', $texts);
        $this->assertContains('12. Tedy Trisna Putra XXL', $texts);

        $escp = app(EscpRawPrinter::class)->formatNota($order);
        $this->assertStringNotContainsString('Pesanan  :', $escp['preview']);
        $this->assertStringContainsString('KEMEJA', $escp['preview']);
        $this->assertStringContainsString('1. Pipin S Aripin XL', $escp['preview']);
        $this->assertStringContainsString('12. Tedy Trisna Putra XXL', $escp['preview']);
    }

    public function test_operational_guards_for_void_cash_overpayment_and_used_product_delete(): void
    {
        $cust = Customer::firstOrFail();
        $prod = Product::where('is_active', true)->firstOrFail();

        // 1. Produk yang sudah dipakai transaksi tidak boleh dihapus
        $usedOrder = Order::whereHas('items', fn ($q) => $q->where('product_id', $prod->id))->first();
        if (! $usedOrder) {
            $this->postJson('/orders', [
                'customer_id' => (string) $cust->id,
                'title' => 'Test Guard',
                'items' => [[
                    'product_id' => $prod->id,
                    'qty' => 1,
                    'width' => 100,
                    'height' => 100,
                    'dimension_unit' => 'cm',
                ]],
            ])->assertCreated();
        }
        $this->delete("/products/{$prod->id}")->assertRedirect();
        $this->assertDatabaseHas('products', ['id' => $prod->id]);

        // 2. Order batal tidak masuk hitungan Kas Harian
        $this->postJson('/orders', [
            'customer_id' => (string) $cust->id,
            'title' => 'Order Batal Cash Test',
            'down_payment' => 10000,
            'items' => [[
                'product_id' => $prod->id,
                'qty' => 1,
                'width' => 100,
                'height' => 100,
                'dimension_unit' => 'cm',
            ]],
        ])->assertCreated();

        $batalOrder = Order::where('title', 'Order Batal Cash Test')->latest('id')->firstOrFail();
        $today = now('Asia/Jakarta')->toDateString();
        $beforeCash = OrderPayment::whereHas('order', fn ($q) => $q->where('status', '!=', 'batal'))
            ->whereDate('paid_at', $today)->sum('amount');

        $this->post("/orders/{$batalOrder->id}/status", ['status' => 'batal'])->assertRedirect();
        $afterCash = OrderPayment::whereHas('order', fn ($q) => $q->where('status', '!=', 'batal'))
            ->whereDate('paid_at', $today)->sum('amount');
        $this->assertSame((int) $beforeCash - 10000, (int) $afterCash);

        // 3. Record payment manual menolak overpayment & mencatat delta saat nominal diturunkan
        $this->postJson('/orders', [
            'customer_id' => (string) $cust->id,
            'title' => 'Order Payment Delta Test',
            'items' => [[
                'product_id' => $prod->id,
                'qty' => 1,
                'width' => 100,
                'height' => 100,
                'dimension_unit' => 'cm',
            ]],
        ])->assertCreated();
        $activeOrder = Order::where('title', 'Order Payment Delta Test')->latest('id')->firstOrFail();
        $over = (int) $activeOrder->total + 50000;
        $this->post("/orders/{$activeOrder->id}/payment", [
            'down_payment' => 0,
            'cash_paid' => $over,
            'noncash_paid' => 0,
        ])->assertSessionHas('error');

        $this->post("/orders/{$activeOrder->id}/payment", [
            'down_payment' => 0,
            'cash_paid' => (int) $activeOrder->total,
            'noncash_paid' => 0,
        ])->assertSessionHas('success');

        $paymentsBeforeReduce = $activeOrder->payments()->count();
        $this->post("/orders/{$activeOrder->id}/payment", [
            'down_payment' => 0,
            'cash_paid' => max(0, (int) $activeOrder->total - 1000),
            'noncash_paid' => 0,
        ])->assertSessionHas('success');

        $this->assertGreaterThan($paymentsBeforeReduce, $activeOrder->payments()->count());
        $this->assertSame(max(0, (int) $activeOrder->total - 1000), (int) $activeOrder->payments()->sum('amount'));
    }

    public function test_activity_logs_records_actions_and_is_admin_only(): void
    {
        $cust = Customer::firstOrFail();
        $prod = Product::where('is_active', true)->firstOrFail();

        $this->postJson('/orders', [
            'customer_id' => (string) $cust->id,
            'title' => 'Order Activity Log Test',
            'items' => [[
                'product_id' => $prod->id,
                'qty' => 1,
                'width' => 100,
                'height' => 100,
                'dimension_unit' => 'cm',
            ]],
        ])->assertCreated();

        $order = Order::where('title', 'Order Activity Log Test')->latest('id')->firstOrFail();
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'order',
            'action' => 'create',
            'subject_label' => $order->order_no,
        ]);

        // Admin bisa membuka halaman Log Aktivitas
        $this->get('/activity-logs')
            ->assertOk()
            ->assertSee($order->order_no)
            ->assertSee('Log Aktivitas');

        // Kasir (non-admin) ditolak (403)
        $kasir = User::where('role', 'kasir')->firstOrFail();
        $this->actingAs($kasir)
            ->get('/activity-logs')
            ->assertForbidden();
    }

    public function test_owner_only_finance_cashflow_advances_and_payroll_deduction(): void
    {
        $today = now('Asia/Jakarta')->toDateString();

        // 1. Catat pengeluaran manual (biaya produksi) & pemasukan lain
        $this->post('/finance', [
            'type' => 'out',
            'category' => 'biaya_produksi',
            'amount' => 150000,
            'trx_date' => $today,
            'description' => 'Lem & mata ayam',
        ])->assertRedirect();

        $this->post('/finance', [
            'type' => 'in',
            'category' => 'modal',
            'amount' => 500000,
            'trx_date' => $today,
            'description' => 'Tambah modal kas',
        ])->assertRedirect();

        $this->get('/finance')
            ->assertOk()
            ->assertSee('Lem &amp; mata ayam', false)
            ->assertSee('Tambah modal kas');

        // 2. Tambah karyawan harian, catat kasbon, lalu bayar gaji potong kasbon
        $this->post('/employees', [
            'name' => 'Rudi Operator',
            'position' => 'Operator',
            'phone' => '081234567890',
            'pay_type' => 'harian',
            'base_rate' => 100000,
            'allowance_rate' => 20000,
        ])->assertRedirect();

        $emp = Employee::where('name', 'Rudi Operator')->firstOrFail();

        $this->post('/employees/advances', [
            'employee_id' => $emp->id,
            'amount' => 200000,
            'advance_date' => $today,
            'note' => 'Kasbon tengah bulan',
        ])->assertRedirect();

        $this->assertSame(200000, $emp->outstandingAdvance());
        $this->assertDatabaseHas('cash_transactions', [
            'category' => 'kasbon',
            'amount' => 200000,
            'source' => 'kasbon',
        ]);

        // Bayar 10 hari kerja: (100rb + 20rb) * 10 = 1.200.000, potong kasbon 200.000 -> bersih 1.000.000
        $this->post('/employees/payrolls', [
            'employee_id' => $emp->id,
            'period_start' => $today,
            'period_end' => $today,
            'units' => 10,
            'bonus_amount' => 0,
            'other_deduction' => 0,
            'advance_deduction' => 200000,
            'paid_at' => $today,
            'note' => 'Gaji 10 hari',
        ])->assertRedirect();

        $this->assertSame(0, $emp->outstandingAdvance());
        $this->assertDatabaseHas('payrolls', [
            'employee_id' => $emp->id,
            'gross_amount' => 1200000,
            'advance_deduction' => 200000,
            'net_amount' => 1000000,
        ]);
        $this->assertDatabaseHas('cash_transactions', [
            'category' => 'gaji',
            'amount' => 1000000,
            'source' => 'gaji',
        ]);

        $this->get('/finance?tab=gaji')
            ->assertOk()
            ->assertSee('Total Gaji / Bulan')
            ->assertSee('Sisa Kasbon Berjalan')
            ->assertSee('Est. Gaji Bersih Dibayarkan')
            ->assertSee('Sudah Dibayar Bulan Ini')
            ->assertSee('Rudi Operator');

        $this->get('/finance?tab=riwayat')
            ->assertOk()
            ->assertSee('Rudi Operator')
            ->assertSee('https://wa.me/6281234567890');

        $payroll = Payroll::where('employee_id', $emp->id)->latest('id')->firstOrFail();
        $pdfRes = $this->get("/employees/payrolls/{$payroll->id}/pdf");
        $pdfRes->assertOk();
        $this->assertStringStartsWith('%PDF', $pdfRes->getContent());

        // Signed URL bisa dibuka tanpa login (dari HP karyawan via WA), sedangkan link tanpa signature ditolak (403)
        $signedUrl = URL::temporarySignedRoute(
            'payrolls.signed-pdf',
            now('Asia/Jakarta')->addDays(30),
            ['payroll' => $payroll->id]
        );
        auth()->logout();
        $this->get("/slip-gaji/{$payroll->id}")->assertForbidden();
        $signedPdf = $this->get($signedUrl);
        $signedPdf->assertOk();
        $this->assertStringStartsWith('%PDF', $signedPdf->getContent());

        // Login ulang sebagai admin untuk cek halaman /employees
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/employees')
            ->assertOk()
            ->assertSee('Rudi Operator');

        // 3. Kasir & Desain dilarang akses /finance, /employees, dan PDF slip gaji (403)
        $kasir = User::where('role', 'kasir')->firstOrFail();
        $this->actingAs($kasir)->get('/finance')->assertForbidden();
        $this->actingAs($kasir)->get('/employees')->assertForbidden();
        $this->actingAs($kasir)->get("/employees/payrolls/{$payroll->id}/pdf")->assertForbidden();
    }

    public function test_digital_signature_upload_and_toggle_across_nota_pdf_surat_jalan_and_escp(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin);

        // Buat gambar PNG valid berisi goresan gelap agar terdeteksi oleh encoder ESC/P 1-bit
        $tmpFile = tempnam(sys_get_temp_dir(), 'ttd_test_').'.png';
        $img = imagecreatetruecolor(160, 60);
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 10, 10, 10);
        imagefilledrectangle($img, 0, 0, 159, 59, $white);
        imageline($img, 15, 40, 145, 18, $black);
        imageline($img, 20, 48, 130, 26, $black);
        imagepng($img, $tmpFile);
        imagedestroy($img);

        $upload = new UploadedFile($tmpFile, 'ttd-petugas.png', 'image/png', null, true);

        $this->from('/settings')
            ->post('/settings/signature/left', ['signature' => $upload])
            ->assertRedirect(route('settings.index'));

        $setting = Setting::current();
        $sigPath = $setting->signaturePath('left');
        $this->assertNotNull($sigPath);
        $this->assertFileExists(public_path($sigPath));

        $order = Order::firstOrFail();
        $customer = $order->customer;

        // Nota web: ttd=1 tampilkan gambar TTD Digital, ttd=0 sembunyikan
        $this->get("/orders/{$order->id}?ttd=1")
            ->assertOk()
            ->assertSee('✓ Sertakan TTD')
            ->assertSee('data-nota-key="sig_left_img"', false);

        $this->get("/orders/{$order->id}?ttd=0")
            ->assertOk()
            ->assertSee('Tanpa TTD')
            ->assertDontSee('data-nota-key="sig_left_img"', false);

        // Nota PDF dengan TTD
        $pdfRes = $this->get("/orders/{$order->id}/pdf?ttd=1");
        $pdfRes->assertOk();
        $this->assertStringStartsWith('%PDF', $pdfRes->getContent());

        // ESC/P RAW Nota: ttd=1 menyertakan [TTD Digital], ttd=0 tidak
        $this->getJson("/orders/{$order->id}/raw-escp?ttd=1")
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertSee('[TTD Digital]');

        $rawNotaNoTtd = $this->getJson("/orders/{$order->id}/raw-escp?ttd=0")
            ->assertOk()
            ->json('preview');
        $this->assertStringNotContainsString('[TTD Digital]', (string) $rawNotaNoTtd);

        // Surat Jalan per Order: HTML & ESC/P RAW
        $this->get("/orders/{$order->id}/surat-jalan?ttd=1")
            ->assertOk()
            ->assertSee('data-nota-key="sj_sig_left_img"', false);
        $this->get("/orders/{$order->id}/surat-jalan?ttd=0")
            ->assertOk()
            ->assertDontSee('data-nota-key="sj_sig_left_img"', false);

        $sjRawWithTtd = $this->getJson("/orders/{$order->id}/surat-jalan/raw-escp?ttd=1")
            ->assertOk()
            ->json('preview');
        $this->assertStringContainsString('[TTD]', (string) $sjRawWithTtd);

        $sjRawWithoutTtd = $this->getJson("/orders/{$order->id}/surat-jalan/raw-escp?ttd=0")
            ->assertOk()
            ->json('preview');
        $this->assertStringNotContainsString('[TTD]', (string) $sjRawWithoutTtd);

        // Surat Jalan per Pelanggan: HTML & ESC/P RAW
        $this->get("/customers/{$customer->id}/surat-jalan?ttd=1")
            ->assertOk()
            ->assertSee('data-nota-key="sj_sig_left_img"', false);
        $this->get("/customers/{$customer->id}/surat-jalan?ttd=0")
            ->assertOk()
            ->assertDontSee('data-nota-key="sj_sig_left_img"', false);

        $custRawWithTtd = $this->getJson("/customers/{$customer->id}/surat-jalan/raw-escp?ttd=1")
            ->assertOk()
            ->json('preview');
        $this->assertStringContainsString('[TTD]', (string) $custRawWithTtd);

        // Reset TTD menghapus path & file fisik
        $this->from('/settings')
            ->delete('/settings/signature/left')
            ->assertRedirect(route('settings.index'));
        $this->assertNull(Setting::current()->signaturePath('left'));
        $this->assertFileDoesNotExist(public_path($sigPath));
        @unlink($tmpFile);

        // Upload format tidak didukung menampilkan pesan Indonesia (bukan validation.mimes)
        $badUpload = UploadedFile::fake()->create('bukan-gambar.gif', 10, 'image/gif');
        $this->from('/settings')
            ->post('/settings/signature/left', ['signature' => $badUpload])
            ->assertSessionHasErrors('signature');
        $errMsg = session('errors')->first('signature');
        $this->assertStringNotContainsString('validation.', $errMsg);

        // Stick bar ukuran & geser TTD tidak mengubah koordinat teks/garis komposisi nota
        if (function_exists('imagewebp')) {
            $tmpWebp = tempnam(sys_get_temp_dir(), 'ttd_webp_').'.webp';
            $wImg = imagecreatetruecolor(120, 50);
            imagefill($wImg, 0, 0, imagecolorallocate($wImg, 255, 255, 255));
            imageline($wImg, 10, 35, 110, 15, imagecolorallocate($wImg, 0, 0, 0));
            imagewebp($wImg, $tmpWebp);
            imagedestroy($wImg);

            $webpUpload = new UploadedFile($tmpWebp, 'ttd.webp', 'image/webp', null, true);
            $this->from('/settings')->post('/settings/signature/left', ['signature' => $webpUpload])->assertRedirect(route('settings.index'));
            $webpSaved = Setting::current()->signaturePath('left');
            $this->assertNotNull($webpSaved);
            $this->assertStringEndsWith('.png', $webpSaved);
            @unlink($tmpWebp);
        }

        $builder = app(NotaLayoutBuilder::class);
        $before = $builder->build($order, Setting::current(), now('Asia/Jakarta'), true);

        $cur = Setting::current();
        $this->from('/settings')->post('/settings', [
            'business_name' => $cur->business_name,
            'address' => $cur->address,
            'phone' => $cur->phone,
            'email' => $cur->email,
            'tagline' => $cur->tagline,
            'footer_note' => $cur->footer_note,
            'thanks_note' => $cur->thanks_note,
            'order_prefix' => $cur->order_prefix,
            'default_tax_percent' => $cur->default_tax_percent,
            'nota_show_header_kop' => '1',
            'nota_show_logo' => '1',
            'nota_show_tagline' => '1',
            'nota_show_customer_address' => '1',
            'nota_show_terbilang' => '1',
            'nota_show_signatures' => '1',
            'nota_show_digital_signatures' => '1',
            'nota_show_footer_notes' => '1',
            'nota_signature_scale' => 1.5,
            'nota_signature_offset_x_pt' => 25,
            'nota_signature_offset_y_pt' => -12,
        ])->assertRedirect(route('settings.index'));

        $after = $builder->build($order, Setting::current(), now('Asia/Jakarta'), true);
        $this->assertSame($before[0]['texts'], $after[0]['texts']);
        $this->assertSame($before[0]['lines'], $after[0]['lines']);
        if (! empty($after[0]['signatures'])) {
            $this->assertEquals(round($before[0]['signatures'][0]['x'] + 25, 1), round($after[0]['signatures'][0]['x'], 1));
            $this->assertEquals(round($before[0]['signatures'][0]['y'] - 12, 1), round($after[0]['signatures'][0]['y'], 1));
            $this->assertEquals(111.0, $after[0]['signatures'][0]['w']);
            $this->assertEquals(39.0, $after[0]['signatures'][0]['h']);
        }

        // Bersihkan file TTD uji WebP
        if (Setting::current()->signaturePath('left')) {
            $this->from('/settings')->delete('/settings/signature/left')->assertRedirect(route('settings.index'));
        }
    }

    public function test_core_nota_layout_stays_aligned_even_with_polluted_table_or_header_offsets(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin);

        $order = Order::firstOrFail();
        $builder = app(NotaLayoutBuilder::class);
        $cleanBefore = $builder->build($order, Setting::current(), now('Asia/Jakarta'));

        // Simulasikan database lama yang sudah terlanjur menyimpan offset nyangkut di tabel/header/order_info
        $cur = Setting::current();
        $cfg = $cur->notaConfig();
        $cfg['element_offsets'] = [
            'table_11' => ['x' => 45, 'y' => 0],
            'table_12' => ['x' => -35, 'y' => 0],
            'table_20' => ['x' => 60, 'y' => 0],
            'header_6' => ['x' => -120, 'y' => 65],
            'sig_left_img' => ['x' => 14, 'y' => -6],
            'custom_note1' => ['x' => 20, 'y' => 10],
        ];
        $cfg['hidden_elements'] = ['order_info_7', 'table_8', 'custom_hidden'];
        $cur->update(['nota_config' => $cfg]);

        $sanitized = Setting::current()->notaConfig();
        $this->assertArrayNotHasKey('table_11', $sanitized['element_offsets']);
        $this->assertArrayNotHasKey('header_6', $sanitized['element_offsets']);
        $this->assertSame(['x' => 14, 'y' => -6], $sanitized['element_offsets']['sig_left_img'] ?? null);
        $this->assertSame(['x' => 20, 'y' => 10], $sanitized['element_offsets']['custom_note1'] ?? null);
        $this->assertSame(['custom_hidden'], $sanitized['hidden_elements']);

        // Layout tabel, header, dan info order kembali rapi sesuai default tanpa merubah setting lain
        $after = $builder->build($order, Setting::current(), now('Asia/Jakarta'));
        $this->assertSame($cleanBefore[0]['texts'], $after[0]['texts']);
        $this->assertSame($cleanBefore[0]['lines'], $after[0]['lines']);
    }

    public function test_user_without_dashboard_access_redirects_to_allowed_menu_and_403_has_recovery_actions(): void
    {
        $kasir = User::where('username', 'kasir')->firstOrFail();
        $kasir->update([
            'password' => 'kasir12345',
            'allowed_menus' => ['orders_create', 'orders_index'],
        ]);

        // Mengakses root `/` saat guest (yang biasanya mengisi intended URL ke `/`) lalu login sebagai kasir tanpa Dashboard
        auth()->logout();
        $this->get('/')->assertRedirect(route('login'));
        $this->post('/login', [
            'username' => 'kasir',
            'password' => 'kasir12345',
        ])->assertRedirect(route('orders.create'));

        // Mengakses `/` langsung saat sudah login sebagai kasir tidak lagi menghasilkan 403
        $this->actingAs($kasir->fresh())
            ->get('/')
            ->assertRedirect(route('orders.create'));

        // Mengakses halaman terlarang menampilkan halaman 403 dengan tombol menuju menu tersedia & tombol keluar
        $this->actingAs($kasir->fresh())
            ->get('/settings')
            ->assertForbidden()
            ->assertSee('Buka Menu yang Tersedia')
            ->assertSee('Keluar / Ganti Akun')
            ->assertSee(route('orders.create'), false);

        // Jika akun benar-benar tidak punya satupun menu aktif, `/` memberi 403 dengan tombol keluar agar tidak terjebak
        $kasir->update(['allowed_menus' => []]);
        $this->actingAs($kasir->fresh())
            ->get('/')
            ->assertForbidden()
            ->assertSee('Keluar / Ganti Akun');
    }

    public function test_developer_admin_account_exists_and_can_login(): void
    {
        auth()->logout();

        $this->post('/login', [
            'username' => 'dev',
            'password' => 'dev123',
        ])->assertRedirect(route('dashboard'));

        $this->get('/')->assertOk();
        $this->get('/users')->assertOk()->assertSee('dev');
        $this->get('/activity-logs')->assertOk();
    }

    public function test_bulk_nota_and_surat_jalan_are_paginated_and_pos_store_returns_compact_payload(): void
    {
        $cust = Customer::firstOrFail();
        $prod = Product::where('code', '0200200003')->firstOrFail();

        // Pastikan tersedia > 20 order aktif untuk menguji pagination batch 20 di view=nota dan view=surat_jalan
        $existingCount = Order::where('status', '!=', 'batal')->count();
        $need = max(0, 22 - $existingCount);
        for ($i = 0; $i < $need; $i++) {
            $o = Order::create([
                'order_no' => 'BLK2612-'.str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                'customer_id' => $cust->id,
                'title' => "Bulk Order {$i}",
                'order_date' => now('Asia/Jakarta'),
                'status' => 'order',
                'creator_name' => 'Kasir',
                'subtotal' => 25000,
                'total' => 25000,
                'total_hpp' => 13500,
            ]);
            $o->items()->create([
                'product_id' => $prod->id,
                'position' => 1,
                'product_code' => $prod->code,
                'product_name' => $prod->name,
                'description' => 'Spanduk',
                'pricing_unit' => 'm2',
                'unit_label' => 'PCS',
                'qty' => 1,
                'width_cm' => 100,
                'height_cm' => 100,
                'unit_price' => 25000,
                'unit_hpp' => 13500,
                'subtotal' => 25000,
                'hpp_total' => 13500,
            ]);
        }

        $totalActive = Order::where('status', '!=', 'batal')->count();
        $this->assertGreaterThan(20, $totalActive);

        // view=nota dipaginasi 20 order per halaman agar tidak error 500
        $resNotaP1 = $this->get('/orders?view=nota')->assertOk();
        $resNotaP1->assertSee("dari <strong>{$totalActive}</strong> order aktif", false);
        $this->assertCount(20, $resNotaP1->viewData('notaPaginator'));

        $resNotaP2 = $this->get('/orders?view=nota&page=2')->assertOk();
        $this->assertCount($totalActive - 20, $resNotaP2->viewData('notaPaginator'));

        // view=surat_jalan juga dipaginasi 20 order per halaman
        $resSjP1 = $this->get('/orders?view=surat_jalan')->assertOk();
        $resSjP1->assertSee("dari <strong>{$totalActive}</strong> order aktif", false);
        $this->assertCount(20, $resSjP1->viewData('sjOrders'));

        // Laporan & Piutang mode cetak nota juga dipaginasi 20 order per halaman
        $curMonth = now('Asia/Jakarta')->format('Y-m');
        $repNota = $this->get("/reports?month={$curMonth}&view=nota")->assertOk();
        $this->assertCount(20, $repNota->viewData('orders'));

        $recNota = $this->get('/receivables?view=nota')->assertOk();
        $this->assertCount(20, $recNota->viewData('notaPaginator'));

        $this->get('/monitor')->assertOk();
        $this->get('/cashbook')->assertOk();

        // POST /orders JSON hanya mengembalikan produk terkait & new_customer (tanpa daftar semua pelanggan)
        $storeRes = $this->postJson('/orders', [
            'customer_id' => 'new',
            'nc_name' => 'Pelanggan Kilat JSON',
            'nc_phone' => '081122334455',
            'items' => [[
                'product_id' => $prod->id,
                'description' => 'Banner Kilat',
                'qty' => 1,
                'width' => 100,
                'height' => 100,
                'dimension_unit' => 'cm',
            ]],
        ])->assertCreated();

        $storeRes->assertJsonMissingPath('customers');
        $storeRes->assertJsonPath('new_customer.name', 'Pelanggan Kilat JSON');
        $this->assertCount(1, $storeRes->json('products'));
    }
}
