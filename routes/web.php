<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Customer\AddressController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\CheckoutController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboard;
use App\Http\Controllers\Customer\OrderController;
use App\Http\Controllers\Delivery\DashboardController as DeliveryDashboard;
use App\Http\Controllers\Delivery\OrderController as DeliveryOrderController;
use App\Http\Controllers\Kitchen\DashboardController as KitchenDashboard;
use App\Http\Controllers\Kitchen\OrderController as KitchenOrderController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');
Route::get('/menu/{product:slug}', [MenuController::class, 'show'])->name('menu.show');

Route::post('/customer/cart', [CartController::class, 'store'])->name('customer.cart.store');

Route::middleware(['auth', 'verified', 'role:customer'])->group(function () {
    Route::get('/dashboard', [CustomerDashboard::class, 'index'])
        ->name('customer.dashboard');
});

Route::middleware(['auth', 'verified', 'role:customer'])
    ->prefix('customer')
    ->name('customer.')
    ->group(function () {
        Route::resource('cart', CartController::class)
            ->only(['index', 'update', 'destroy'])
            ->parameters(['cart' => 'cartItem']);

        Route::resource('addresses', AddressController::class)
            ->except(['show']);

        Route::get('checkout', [CheckoutController::class, 'index'])
            ->name('checkout.index');
        Route::post('checkout', [CheckoutController::class, 'store'])
            ->name('checkout.store');
        Route::post('checkout/coupon', [CheckoutController::class, 'applyCoupon'])
            ->name('checkout.coupon');
        Route::delete('checkout/coupon', [CheckoutController::class, 'removeCoupon'])
            ->name('checkout.removeCoupon');

        Route::resource('orders', OrderController::class)
            ->only(['index', 'show']);
    });

Route::middleware(['auth', 'verified', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboard::class, 'index'])
        ->name('dashboard');

    Route::resource('categories', CategoryController::class)->except(['show']);
    Route::resource('products', ProductController::class)->except(['show']);

    Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
    Route::post('orders/{order}/confirm', [AdminOrderController::class, 'confirm'])->name('orders.confirm');
    Route::post('orders/{order}/cancel', [AdminOrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('orders/{order}/assign-delivery', [AdminOrderController::class, 'assignDelivery'])->name('orders.assignDelivery');
});

Route::middleware(['auth', 'verified', 'role:kitchen'])->group(function () {
    Route::get('/kitchen', [KitchenDashboard::class, 'index'])
        ->name('kitchen.dashboard');
    Route::get('/kitchen/orders/{order}', [KitchenOrderController::class, 'show'])
        ->name('kitchen.orders.show');
    Route::post('/kitchen/orders/{order}/preparing', [KitchenOrderController::class, 'markPreparing'])
        ->name('kitchen.orders.preparing');
    Route::post('/kitchen/orders/{order}/ready', [KitchenOrderController::class, 'markReady'])
        ->name('kitchen.orders.ready');
});

Route::middleware(['auth', 'verified', 'role:delivery'])->group(function () {
    Route::get('/delivery', [DeliveryDashboard::class, 'index'])
        ->name('delivery.dashboard');
    Route::get('/delivery/history', [DeliveryOrderController::class, 'history'])
        ->name('delivery.history');
    Route::get('/delivery/orders/{order}', [DeliveryOrderController::class, 'show'])
        ->name('delivery.orders.show');
    Route::post('/delivery/orders/{order}/out-for-delivery', [DeliveryOrderController::class, 'markOutForDelivery'])
        ->name('delivery.orders.outForDelivery');
    Route::post('/delivery/orders/{order}/delivered', [DeliveryOrderController::class, 'markDelivered'])
        ->name('delivery.orders.delivered');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
