<?php

use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\PaginaController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogoController::class, 'index'])->name('catalogo.index');
Route::get('/producto/{slug}', [CatalogoController::class, 'show'])->name('catalogo.show');
Route::get('/como-comprar', [PaginaController::class, 'comoComprar'])->name('paginas.como-comprar');

Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [CheckoutController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('checkout.store');
Route::get('/pedido/{codigo}', [CheckoutController::class, 'enviado'])
    ->middleware('throttle:30,1')
    ->name('pedidos.enviado');
