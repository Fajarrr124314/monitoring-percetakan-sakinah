<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CashReportController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\HppController;
use App\Http\Controllers\MonitorController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReceivableController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/slip-gaji/{payroll}', [EmployeeController::class, 'payrollPdf'])
    ->middleware('signed')
    ->name('payrolls.signed-pdf');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:30,1')->name('login.attempt');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->middleware('menu:dashboard')->name('dashboard');

    // Pesanan Operasional — dikontrol lewat role & custom allowed_menus
    Route::get('/orders', [OrderController::class, 'index'])->middleware('menu:orders_index')->name('orders.index');
    Route::get('/orders/create', [OrderController::class, 'create'])->middleware('menu:orders_create')->name('orders.create');
    Route::post('/orders', [OrderController::class, 'store'])->middleware('menu:orders_create')->name('orders.store');
    Route::get('/orders/export', [OrderController::class, 'exportExcel'])->middleware('admin')->name('orders.export');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->middleware('menu:orders_index,orders_create,customers')->name('orders.show');
    Route::post('/orders/{order}/status', [OrderController::class, 'updateStatus'])->middleware('menu:orders_index,monitor')->name('orders.status');
    Route::post('/orders/{order}/payment', [OrderController::class, 'recordPayment'])->middleware('menu:orders_index,receivables')->name('orders.payment');
    Route::get('/orders/{order}/pdf', [OrderController::class, 'pdf'])->middleware('menu:orders_index,orders_create,customers,reports')->name('orders.pdf');
    Route::get('/orders/{order}/raw-preview', [OrderController::class, 'rawPreview'])->middleware('menu:orders_index,orders_create,customers')->name('orders.raw-preview');
    Route::get('/orders/{order}/raw-escp', [OrderController::class, 'rawEscp'])->middleware('menu:orders_index,orders_create,customers')->name('orders.raw-escp');
    Route::post('/orders/{order}/raw-windows', [OrderController::class, 'printWindows'])->middleware('menu:orders_index,orders_create,customers')->name('orders.raw-windows');
    Route::get('/orders/{order}/surat-jalan', [OrderController::class, 'suratJalan'])->middleware('menu:orders_index,orders_create,customers')->name('orders.surat-jalan');
    Route::get('/orders/{order}/surat-jalan/raw-preview', [OrderController::class, 'rawSuratJalanPreview'])->middleware('menu:orders_index,orders_create,customers')->name('orders.surat-jalan.raw-preview');
    Route::get('/orders/{order}/surat-jalan/raw-escp', [OrderController::class, 'rawSuratJalanEscp'])->middleware('menu:orders_index,orders_create,customers')->name('orders.surat-jalan.raw-escp');
    Route::post('/orders/{order}/surat-jalan/raw-windows', [OrderController::class, 'printSuratJalanWindows'])->middleware('menu:orders_index,orders_create,customers')->name('orders.surat-jalan.raw-windows');

    // Monitor Status Produksi
    Route::get('/monitor', [MonitorController::class, 'index'])->middleware('menu:monitor')->name('monitor.index');

    // Stok Barang, Piutang & Kas Harian
    Route::get('/stocks', [StockController::class, 'index'])->middleware('menu:stocks')->name('stocks.index');
    Route::post('/stocks/adjust', [StockController::class, 'adjust'])->middleware('menu:stocks')->name('stocks.adjust');
    Route::get('/receivables', [ReceivableController::class, 'index'])->middleware('menu:receivables')->name('receivables.index');
    Route::get('/cashbook', [CashReportController::class, 'index'])->middleware('menu:cashbook')->name('cashbook.index');

    // Master Pelanggan (termasuk Surat Jalan per pelanggan)
    Route::resource('customers', CustomerController::class)->only(['index', 'store', 'update'])->middleware('menu:customers');
    Route::get('/customers/{customer}/surat-jalan', [CustomerController::class, 'suratJalan'])->middleware('menu:customers')->name('customers.surat-jalan');
    Route::get('/customers/{customer}/surat-jalan/raw-preview', [CustomerController::class, 'rawSuratJalanPreview'])->middleware('menu:customers')->name('customers.surat-jalan.raw-preview');
    Route::get('/customers/{customer}/surat-jalan/raw-escp', [CustomerController::class, 'rawSuratJalanEscp'])->middleware('menu:customers')->name('customers.surat-jalan.raw-escp');
    Route::post('/customers/{customer}/surat-jalan/raw-windows', [CustomerController::class, 'printSuratJalanWindows'])->middleware('menu:customers')->name('customers.surat-jalan.raw-windows');

    // Daftar Harga / Bahan
    Route::get('/products', [ProductController::class, 'index'])->middleware('menu:products')->name('products.index');

    // Kalkulator HPP & Laporan Arsip (default hanya Admin, bisa dibuka per-user oleh Owner/Admin)
    Route::get('/hpp', [HppController::class, 'index'])->middleware('menu:hpp')->name('hpp.index');
    Route::post('/hpp', [HppController::class, 'store'])->middleware('menu:hpp')->name('hpp.store');
    Route::delete('/hpp/{hpp}', [HppController::class, 'destroy'])->middleware('menu:hpp')->name('hpp.destroy');

    Route::get('/reports', [ReportController::class, 'index'])->middleware('menu:reports')->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'exportExcel'])->middleware('menu:reports')->name('reports.export');

    // Khusus Owner / Admin
    Route::middleware('admin')->group(function () {
        Route::get('/orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
        Route::put('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
        Route::patch('/orders/{order}', [OrderController::class, 'update']);
        Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');

        Route::resource('products', ProductController::class)->only(['store', 'update', 'destroy']);
        Route::post('/price-tiers', [ProductController::class, 'storeTier'])->name('price-tiers.store');
        Route::put('/price-tiers/{tier}', [ProductController::class, 'updateTier'])->name('price-tiers.update');
        Route::delete('/price-tiers/{tier}', [ProductController::class, 'destroyTier'])->name('price-tiers.destroy');
        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');

        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/logo', [SettingController::class, 'uploadLogo'])->name('settings.logo');
        Route::delete('/settings/logo', [SettingController::class, 'resetLogo'])->name('settings.logo.reset');
        Route::post('/settings/signature/{side}', [SettingController::class, 'uploadSignature'])->whereIn('side', ['left', 'right'])->name('settings.signature.upload');
        Route::delete('/settings/signature/{side}', [SettingController::class, 'resetSignature'])->whereIn('side', ['left', 'right'])->name('settings.signature.reset');

        Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');

        // Keuangan Owner: Pemasukan/Pengeluaran, Karyawan, Kasbon & Gaji
        Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index');
        Route::post('/finance', [FinanceController::class, 'store'])->name('finance.store');
        Route::delete('/finance/{transaction}', [FinanceController::class, 'destroy'])->name('finance.destroy');

        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
        Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
        Route::post('/employees/{employee}/toggle-active', [EmployeeController::class, 'toggleActive'])->name('employees.toggle-active');
        Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');
        Route::post('/employees/advances', [EmployeeController::class, 'storeAdvance'])->name('employees.advances.store');
        Route::delete('/employees/advances/{advance}', [EmployeeController::class, 'destroyAdvance'])->name('employees.advances.destroy');
        Route::post('/employees/payrolls', [EmployeeController::class, 'storePayroll'])->name('employees.payrolls.store');
        Route::get('/employees/payrolls/{payroll}/pdf', [EmployeeController::class, 'payrollPdf'])->name('employees.payrolls.pdf');
        Route::delete('/employees/payrolls/{payroll}', [EmployeeController::class, 'destroyPayroll'])->name('employees.payrolls.destroy');
        Route::post('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
    });
});
