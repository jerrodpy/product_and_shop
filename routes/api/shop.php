<?php

use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'verified'])
    ->prefix('shops')
    ->controller(ShopController::class)
    ->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/{shop}', 'show');
        Route::put('/{shop}', 'update');
        Route::delete('/{shop}', 'destroy');
    });
