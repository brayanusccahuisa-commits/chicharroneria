<?php

use App\Http\Controllers\RestaurantController;
use Illuminate\Support\Facades\Route;

Route::get('/', [RestaurantController::class, 'index'])->name('dashboard');
Route::post('/products', [RestaurantController::class, 'storeProduct'])->name('products.store');
Route::patch('/products/{product}/stock', [RestaurantController::class, 'updateStock'])->name('products.stock');
Route::patch('/products/{product}/availability', [RestaurantController::class, 'toggleAvailability'])->name('products.availability');
Route::post('/orders', [RestaurantController::class, 'storeOrder'])->name('orders.store');
