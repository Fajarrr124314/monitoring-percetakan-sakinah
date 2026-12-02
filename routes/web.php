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
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Daftar Pesanan, Export Excel & Nota
    Route::get('/orders/export', [OrderController::class, 'exportExcel'])->name('orders.export');
    Route::resource('orders', OrderController::class);
    Route::post('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
    Route::post('/orders/{order}/payment', [OrderController::class, 'recordPayment'])->name('orders.payment');
    Route::get('/orders/{order}/pdf', [OrderController::class, 'pdf'])->name('orders.pdf');

    // Monitor Status Produksi
    Route::get('/monitor', [MonitorController::class, 'index'])->name('monitor.index');

    // Stok Barang, Piutang & Kas Harian (dapat diakses Kasir & Admin)
    Route::get('/stocks', [StockController::class, 'index'])->name('stocks.index');
    Route::post('/stocks/adjust', [StockController::class, 'adjust'])->name('stocks.adjust');
    Route::get('/receivables', [ReceivableController::class, 'index'])->name('receivables.index');
    Route::get('/cashbook', [CashReportController::class, 'index'])->name('cashbook.index');

    // Master Data
    Route::resource('customers', CustomerController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('products', ProductController::class)->only(['index', 'store', 'update', 'destroy']);

    // Khusus Owner / Admin: Kalkulator HPP, Laporan Laba, Pengaturan Nota & Akun Pengguna
    Route::middleware('admin')->group(function () {
        Route::get('/hpp', [HppController::class, 'index'])->name('hpp.index');
        Route::post('/hpp', [HppController::class, 'store'])->name('hpp.store');
        Route::delete('/hpp/{hpp}', [HppController::class, 'destroy'])->name('hpp.destroy');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/logo', [SettingController::class, 'uploadLogo'])->name('settings.logo');
        Route::delete('/settings/logo', [SettingController::class, 'resetLogo'])->name('settings.logo.reset');

        Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
    });
});
