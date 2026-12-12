<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware(['auth:sanctum', config('jetstream.auth_session')])->group(function (): void {
    Route::view('/dashboard', 'dashboard')->name('dashboard');
});
