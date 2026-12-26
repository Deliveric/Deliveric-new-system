<?php

use App\Http\Controllers\{AuthController, CrudController, MoneyController, RateItemsController, SettingsController, ShipmentController, UserImportController};
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'show'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware(['auth', 'allow'])->group(function () {
    Route::get('/', fn () => view('home'))->name('home');
    // Creates accounts of every type, so it needs full access.
    Route::middleware('can-do:*')->controller(UserImportController::class)->group(function () {
        Route::get('/users/import', 'form')->name('users.import');
        Route::get('/users/import/template', 'template')->name('users.template');
        Route::post('/users/import', 'store')->name('users.import.save');
    });
    Route::middleware('can-do:*')->controller(SettingsController::class)->group(function () {
        Route::get('/settings/statuses', 'statuses')->name('statuses.index');
        Route::get('/settings/statuses/{status}', 'status')->name('statuses.edit');
        Route::put('/settings/statuses/{status}', 'saveStatus')->name('statuses.save');
    });
    Route::middleware('can-do:areas.manage')->controller(SettingsController::class)->group(function () {
        Route::get('/settings/key-words', 'keywords')->name('keywords');
        Route::put('/settings/key-words', 'saveKeywords')->name('keywords.save');
    });
    Route::controller(MoneyController::class)->prefix('money')->name('money.')->group(function () {
        Route::middleware('can-do:money.view')->group(function () {
            Route::get('/balance', 'balance')->name('balance');
            Route::get('/deleted', 'deleted')->name('deleted');
            Route::get('/shippers', 'shippers')->name('shippers');
            Route::get('/profit', 'profit')->name('profit');
            Route::get('/{type}-reports', 'reports')->name('reports')->whereIn('type', ['payment', 'collection']);
            Route::get('/reports/{report}', 'report')->name('report')->whereNumber('report');
            Route::get('/reports/{report}/export', 'export')->name('export')->whereNumber('report');
            Route::get('/sheets', 'sheets')->name('sheets');
            Route::get('/sheets/{sheet}', 'sheet')->name('sheet')->whereNumber('sheet');
        });
        Route::middleware('can-do:money.manage')->group(function () {
            Route::get('/add', 'addForm')->name('add');
            Route::post('/add', 'add')->name('add.save');
            Route::delete('/entries/{entry}', 'removeEntry')->name('remove')->whereNumber('entry');
            Route::get('/{type}-reports/new', 'newReport')->name('new')->whereIn('type', ['payment', 'collection']);
            Route::post('/{type}-reports', 'createReport')->name('create')->whereIn('type', ['payment', 'collection']);
            Route::post('/reports/{report}/paid', 'paid')->name('paid')->whereNumber('report');
            Route::delete('/reports/{report}', 'cancel')->name('cancel')->whereNumber('report');
            Route::post('/sheets', 'makeSheet')->name('sheets.make');
        });
    });
    Route::get('/soon/{slug}', function (string $slug) {
        abort_unless(request()->user()->allowed('*'), 403);
        $item = collect(config('menu'))->flatMap(fn ($s) => $s['items'])->firstWhere('slug', $slug);
        abort_unless($item, 404);
        return view('soon', compact('item'));
    })->name('soon');

    Route::controller(ShipmentController::class)->prefix('shipments')->name('shipments.')->group(function () {
        Route::middleware('can-do:shipments.view')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/export', 'export')->name('export');
            foreach (['operating', 'scheduled', 'late'] as $view) {
                Route::get("/$view", 'index')->defaults('view', $view)->name($view);
            }
            Route::get('/deleted', 'deleted')->name('deleted');
            Route::middleware('can-do:money.view')->group(function () {
                Route::get('/invoices', 'invoices')->name('invoices');
                Route::get('/delayed-collection', 'delayed')->name('delayed');
            });
            Route::get('/{shipment}', 'show')->name('show')->whereNumber('shipment');
            Route::get('/{shipment}/print', 'print')->name('print')->whereNumber('shipment');
            Route::post('/bulk', 'bulk')->name('bulk'); // printing needs view; changes check manage
        });
        Route::middleware('can-do:shipments.manage')->group(function () {
            Route::get('/create', 'create')->name('create');
            Route::get('/fix-areas', 'areas')->name('areas');
            Route::post('/fix-areas', 'saveAreas')->name('areas.save');
            Route::post('/', 'store')->name('store');
            Route::get('/{shipment}/edit', 'edit')->name('edit')->whereNumber('shipment');
            Route::put('/{shipment}', 'update')->name('update')->whereNumber('shipment');
            Route::delete('/{shipment}', 'destroy')->name('destroy')->whereNumber('shipment');
            Route::post('/{shipment}/status', 'status')->name('status')->whereNumber('shipment');
            Route::get('/import', 'importForm')->name('import');
            Route::get('/import/template', 'template')->name('template');
            Route::post('/import/preview', 'preview')->name('preview');
            Route::post('/import', 'import')->name('import.save');
        });
    });

    Route::get('/r/{resource}', [CrudController::class, 'index'])->name('crud.index');
    Route::get('/r/{resource}/create', [CrudController::class, 'create'])->name('crud.create');
    Route::post('/r/{resource}', [CrudController::class, 'store'])->name('crud.store');
    Route::get('/r/{resource}/{id}/edit', [CrudController::class, 'edit'])->name('crud.edit')->whereNumber('id');
    Route::put('/r/{resource}/{id}', [CrudController::class, 'update'])->name('crud.update')->whereNumber('id');
    Route::delete('/r/{resource}/{id}', [CrudController::class, 'destroy'])->name('crud.destroy')->whereNumber('id');

    Route::get('/r/{resource}/{id}/rates', [RateItemsController::class, 'edit'])->name('rates.edit')->whereNumber('id');
    Route::put('/r/{resource}/{id}/rates', [RateItemsController::class, 'update'])->name('rates.update')->whereNumber('id');
});
