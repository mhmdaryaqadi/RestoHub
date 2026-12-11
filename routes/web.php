<?php

use App\Http\Controllers\Admin\ReportExportController;
use App\Http\Controllers\Admin\TableQrController;
use App\Http\Controllers\Customer\MenuCatalogController;
use App\Http\Controllers\Customer\OrderController;
use App\Http\Controllers\Customer\TrackingController;
use App\Http\Controllers\Kds\KdsController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\Pos\PosController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/order');
});

// Customer Self-Order (Guest / Mobile & Tablet)
Route::get('/order', [MenuCatalogController::class, 'index'])->name('customer.catalog');
Route::get('/checkout', [OrderController::class, 'summary'])->name('customer.summary');
Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
Route::post('/orders/{order:order_number}/verify-payment', [MidtransController::class, 'verifyPayment'])->name('orders.verify-payment');
Route::get('/track/{order:order_number}', [TrackingController::class, 'show'])->name('customer.tracking');
Route::get('/api/track/{order:order_number}/status', [TrackingController::class, 'status'])->name('customer.tracking.status');

// Midtrans Webhook Callback (CSRF excluded in bootstrap/app.php)
Route::post('/midtrans/callback', [MidtransController::class, 'callback'])->name('midtrans.callback');

// Terminal Kasir POS (Front-of-House — Role: admin, cashier)
Route::middleware(['auth', 'role:admin,cashier'])->group(function () {
    Route::get('/pos', [PosController::class, 'index'])->name('pos.terminal');
    Route::get('/api/pos/state', [PosController::class, 'state'])->name('api.pos.state');
    Route::post('/pos/orders', [PosController::class, 'storeOrder'])->name('pos.orders.store');
    Route::post('/pos/orders/{order}/settle', [PosController::class, 'settleOrder'])->name('pos.orders.settle');
    Route::post('/pos/tables/{table}/settle', [PosController::class, 'settleTable'])->name('pos.tables.settle');
    Route::post('/pos/tables/{table}/release', [PosController::class, 'releaseTable'])->name('pos.tables.release');
    Route::get('/pos/orders/{order}/receipt', [PosController::class, 'printReceipt'])->name('pos.orders.receipt');
});

// KDS Dapur (Back-of-House — Role: admin, kitchen, cashier)
Route::middleware(['auth', 'role:admin,cashier,kitchen'])->group(function () {
    Route::get('/kds', [KdsController::class, 'index'])->name('kds.board');
    Route::get('/api/kds/orders', [KdsController::class, 'activeOrders'])->name('api.kds.orders');
    Route::patch('/kds/orders/{order}/status', [KdsController::class, 'updateStatus'])->name('kds.orders.status');
    Route::post('/kds/orders/manual', [KdsController::class, 'storeManualOrder'])->name('kds.orders.manual');
    Route::get('/kds/orders/{order}/print', [KdsController::class, 'printTicket'])->name('kds.orders.print');
});

// Admin QR Generator & Ekspor Rekap Excel
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/tables/{table}/qr', [TableQrController::class, 'show'])->name('admin.tables.qr');
    Route::get('/admin/reports/export', [ReportExportController::class, 'export'])->name('admin.reports.export');
});
