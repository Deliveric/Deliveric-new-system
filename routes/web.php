<?php

use App\Http\Controllers\{AuthController, CrudController, RateItemsController};
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'show'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware(['auth', 'allow'])->group(function () {
    Route::get('/', fn () => view('home'))->name('home');

    Route::get('/r/{resource}', [CrudController::class, 'index'])->name('crud.index');
    Route::get('/r/{resource}/create', [CrudController::class, 'create'])->name('crud.create');
    Route::post('/r/{resource}', [CrudController::class, 'store'])->name('crud.store');
    Route::get('/r/{resource}/{id}/edit', [CrudController::class, 'edit'])->name('crud.edit')->whereNumber('id');
    Route::put('/r/{resource}/{id}', [CrudController::class, 'update'])->name('crud.update')->whereNumber('id');
    Route::delete('/r/{resource}/{id}', [CrudController::class, 'destroy'])->name('crud.destroy')->whereNumber('id');

    Route::get('/r/{resource}/{id}/rates', [RateItemsController::class, 'edit'])->name('rates.edit')->whereNumber('id');
    Route::put('/r/{resource}/{id}/rates', [RateItemsController::class, 'update'])->name('rates.update')->whereNumber('id');
});
