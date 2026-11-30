<?php
use App\Http\Controllers\Costos\CostosController;
use Illuminate\Support\Facades\Route;

//Route::view('/costos', 'costos.index');
Route::prefix('costos')->name('costos.')->group(function(){
    //Index sistema de costos
    Route::get('/', [CostosController::class, 'index'])->name('index');

    Route::post('/ordenes', [CostosController::class, 'storeOrden'])->name('ordenes.store');
    Route::put('/ordenes/{orden}', [CostosController::class, 'updateOrden'])->name('ordenes.update');
    Route::delete('/ordenes/{orden}', [CostosController::class, 'destroyOrden'])->name('ordenes.destroy');

    Route::get('/ordenes/{orden}/hoja', [CostosController::class, 'hojaCostos'])->name('ordenes.hoja');
    Route::post('/ordenes/{orden}/costos', [CostosController::class, 'storeCosto'])->name('costos.store');
    Route::delete('/costos/{costo}', [CostosController::class, 'destroyCosto'])->name('costos.destroy');



});