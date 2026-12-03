<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CashReportController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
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

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:30,1')->name('login.attempt');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Pesanan Operasional (Kasir & Admin) — Export, Edit & Hapus dikunci khusus Admin
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/export', [OrderController::class, 'exportExcel'])->middleware('admin')->name('orders.export');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
    Route::post('/orders/{order}/payment', [OrderController::class, 'recordPayment'])->name('orders.payment');
    Route::get('/orders/{order}/pdf', [OrderController::class, 'pdf'])->name('orders.pdf');

    // Monitor Status Produksi
    Route::get('/monitor', [MonitorController::class, 'index'])->name('monitor.index');

    // Stok Barang (Read-only untuk Kasir), Piutang & Kas Harian
    Route::get('/stocks', [StockController::class, 'index'])->name('stocks.index');
    Route::get('/receivables', [ReceivableController::class, 'index'])->name('receivables.index');
    Route::get('/cashbook', [CashReportController::class, 'index'])->name('cashbook.index');

    // Master Pelanggan (Kasir boleh lihat/tambah/edit kontak; hapus khusus Admin)
    Route::resource('customers', CustomerController::class)->only(['index', 'store', 'update']);

    // Daftar Harga / Bahan (Read-only untuk Kasir; kelola harga & stok khusus Admin)
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');

    // Khusus Owner / Admin
    Route::middleware('admin')->group(function () {
        Route::get('/orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
        Route::put('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
        Route::patch('/orders/{order}', [OrderController::class, 'update']);
        Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');

        Route::post('/stocks/adjust', [StockController::class, 'adjust'])->name('stocks.adjust');

        Route::resource('products', ProductController::class)->only(['store', 'update', 'destroy']);
        Route::post('/price-tiers', [ProductController::class, 'storeTier'])->name('price-tiers.store');
        Route::put('/price-tiers/{tier}', [ProductController::class, 'updateTier'])->name('price-tiers.update');
        Route::delete('/price-tiers/{tier}', [ProductController::class, 'destroyTier'])->name('price-tiers.destroy');
        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');

        Route::get('/hpp', [HppController::class, 'index'])->name('hpp.index');
        Route::post('/hpp', [HppController::class, 'store'])->name('hpp.store');
        Route::delete('/hpp/{hpp}', [HppController::class, 'destroy'])->name('hpp.destroy');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'exportExcel'])->name('reports.export');

        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/logo', [SettingController::class, 'uploadLogo'])->name('settings.logo');
        Route::delete('/settings/logo', [SettingController::class, 'resetLogo'])->name('settings.logo.reset');

        Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::post('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
    });
});
