<?php

use App\Http\Controllers\Admin\TableQrController;
use App\Http\Controllers\Customer\MenuCatalogController;
use App\Http\Controllers\Customer\OrderController;
use App\Http\Controllers\Customer\TrackingController;
use App\Http\Controllers\MidtransController;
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

// Admin QR Generator
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/tables/{table}/qr', [TableQrController::class, 'show'])->name('admin.tables.qr');
});
