<?php

use App\Http\Livewire\Customers\CustomerIndex;
use App\Http\Livewire\Dashboard;
use App\Http\Livewire\Orders\OrderForm;
use App\Http\Livewire\Orders\OrderIndex;
use App\Http\Livewire\Orders\OrderShow;
use App\Http\Livewire\Products\ProductForm;
use App\Http\Livewire\Products\ProductIndex;
use App\Http\Livewire\Products\ProductShow;
use App\Http\Livewire\Stock\MovementIndex;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware(['auth:sanctum', config('jetstream.auth_session')])->group(function (): void {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');

    Route::get('/products', ProductIndex::class)->name('products.index');
    Route::get('/products/create', ProductForm::class)->name('products.create');
    Route::get('/products/{product}', ProductShow::class)->name('products.show');
    Route::get('/products/{product}/edit', ProductForm::class)->name('products.edit');

    Route::get('/stock-movements', MovementIndex::class)->name('stock-movements.index');

    Route::get('/orders', OrderIndex::class)->name('orders.index');
    Route::get('/orders/create', OrderForm::class)->name('orders.create');
    Route::get('/orders/{order}', OrderShow::class)->name('orders.show');
    Route::get('/orders/{order}/edit', OrderForm::class)->name('orders.edit');

    Route::get('/customers', CustomerIndex::class)->name('customers.index');
});
