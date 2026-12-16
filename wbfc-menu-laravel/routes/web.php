<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CafeGalleryController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CoffeeOriginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

// =========================================================================
// 1. SISI PELANGGAN (PUBLIK — TANPA LOGIN & TANPA INSTALASI APLIKASI)
// =========================================================================
Route::get('/', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/meja/{table}', [CatalogController::class, 'tableRedirect'])->name('catalog.table');
Route::get('/menu/{menu}', [CatalogController::class, 'show'])->name('catalog.show');

// Alur Pemesanan Meja (Name Order -> My Cart -> Pay at Cashier -> Order Code QR)
Route::get('/order/customer', [OrderController::class, 'showCustomerForm'])->name('order.customer.form');
Route::post('/order/customer', [OrderController::class, 'saveCustomer'])->name('order.customer.save');
Route::get('/order/cart', [OrderController::class, 'cart'])->name('order.cart');
Route::post('/order/cart/add', [OrderController::class, 'addToCart'])->name('order.cart.add');
Route::patch('/order/cart/{key}', [OrderController::class, 'updateCartItem'])->name('order.cart.update');
Route::delete('/order/cart/{key}', [OrderController::class, 'removeCartItem'])->name('order.cart.remove');
Route::post('/order/checkout', [OrderController::class, 'checkout'])->name('order.checkout');
Route::get('/order/{order}', [OrderController::class, 'show'])->name('order.show');

// =========================================================================
// 2. AUTENTIKASI ADMIN WBFC
// =========================================================================
Route::get('/admin/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/admin/login', [AuthController::class, 'login'])->name('admin.login.submit');
Route::post('/admin/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('admin.logout');

// =========================================================================
// 3. PANEL ADMIN (DILINDUNGI MIDDLEWARE AUTH)
// =========================================================================
Route::prefix('admin')
    ->name('admin.')
    ->middleware('auth')
    ->group(function (): void {
        Route::get('/', fn () => redirect()->route('admin.dashboard'));
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // CRUD Menu & Toggle Status Stok
        Route::get('/menus', [MenuController::class, 'index'])->name('menus.index');
        Route::get('/menus/create', [MenuController::class, 'create'])->name('menus.create');
        Route::post('/menus', [MenuController::class, 'store'])->name('menus.store');
        Route::get('/menus/{menu}/edit', [MenuController::class, 'edit'])->name('menus.edit');
        Route::put('/menus/{menu}', [MenuController::class, 'update'])->name('menus.update');
        Route::delete('/menus/{menu}', [MenuController::class, 'destroy'])->name('menus.destroy');
        Route::patch('/menus/{menu}/toggle-availability', [MenuController::class, 'toggleAvailability'])
            ->name('menus.toggle-availability');
        Route::put('/menus/{menu}/narrative', [MenuController::class, 'updateNarrative'])
            ->name('menus.narrative.update');

        // Pengelolaan Kategori Menu
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        // Pengelolaan Narasi Menu & Data Asal Biji Kopi Papua
        Route::get('/origins', [CoffeeOriginController::class, 'index'])->name('origins.index');
        Route::post('/origins', [CoffeeOriginController::class, 'store'])->name('origins.store');
        Route::put('/origins/{origin}', [CoffeeOriginController::class, 'update'])->name('origins.update');
        Route::delete('/origins/{origin}', [CoffeeOriginController::class, 'destroy'])->name('origins.destroy');

        // Daftar Pesanan Masuk & Pengaturan PPN Kasir
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.update-status');
        Route::patch('/settings/ppn', [AdminOrderController::class, 'updatePpnSetting'])->name('settings.ppn.update');

        // Pengelolaan Galeri Foto Suasana Kafe
        Route::get('/gallery', [CafeGalleryController::class, 'index'])->name('gallery.index');
        Route::post('/gallery', [CafeGalleryController::class, 'store'])->name('gallery.store');
        Route::delete('/gallery/{filename}', [CafeGalleryController::class, 'destroy'])->name('gallery.destroy');
    });
