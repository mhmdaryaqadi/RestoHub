<?php

use App\Http\Controllers\Admin\TableQrController;
use App\Http\Controllers\Customer\MenuCatalogController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/order');
});

Route::get('/order', [MenuCatalogController::class, 'index'])->name('customer.catalog');

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/tables/{table}/qr', [TableQrController::class, 'show'])->name('admin.tables.qr');
});
