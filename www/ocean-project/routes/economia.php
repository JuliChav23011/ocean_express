<?php

use App\Http\Controllers\Economia\ComparacionEconomicaController;

use App\Http\Controllers\Economia\EvaluacionFiscalController;

use App\Http\Controllers\Economia\DepreciacionController;

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Economia\EstudioInversionController;
use App\Http\Controllers\Economia\AlternativaInversionController;
use App\Http\Controllers\Economia\FlujoEfectivoController;
use App\Http\Controllers\Economia\EvaluacionEconomicaController;

Route::prefix('economia')->name('economia.')->group(function () {

    Route::view('/', 'economia.index')->name('index');

    Route::resource(
        'estudios',
        EstudioInversionController::class
    )->parameters([
        'estudios' => 'estudio'
    ]);

    Route::resource(
        'alternativas',
        AlternativaInversionController::class
    )->parameters([
        'alternativas' => 'alternativa'
    ]);

    Route::resource(
        'flujos',
        FlujoEfectivoController::class
    )->parameters([
        'flujos' => 'flujo'
    ]);

    Route::post(
        'alternativas/{alternativa}/generar-flujos',
        [EvaluacionEconomicaController::class, 'generarFlujos']
    )->name('alternativas.generar-flujos');

    Route::post(
        'alternativas/{alternativa}/evaluar',
        [EvaluacionEconomicaController::class, 'evaluar']
    )->name('alternativas.evaluar');

    Route::get(
        'evaluaciones',
        [EvaluacionEconomicaController::class, 'index']
    )->name('evaluaciones.index');

    Route::get(
        'evaluaciones/{evaluacion}',
        [EvaluacionEconomicaController::class, 'show']
    )->name('evaluaciones.show');


    Route::get('/depreciacion', [DepreciacionController::class, 'index'])
        ->name('depreciacion.index');

    Route::get('/depreciacion/{alternativa}', [DepreciacionController::class, 'show'])
        ->name('depreciacion.show');


    Route::get('/evaluacion-fiscal/{alternativa}', [EvaluacionFiscalController::class, 'show'])
        ->name('fiscal.show');

    Route::post('/evaluacion-fiscal/{alternativa}', [EvaluacionFiscalController::class, 'store'])
        ->name('fiscal.store');


    Route::get('comparacion', [ComparacionEconomicaController::class, 'index'])
        ->name('comparacion.index');


    Route::post(
        'evaluaciones/{evaluacion}/verificar',
        [EvaluacionEconomicaController::class, 'verificar']
    )->name('evaluaciones.verificar');


    Route::get(
        'factores',
        [\App\Http\Controllers\Economia\FactoresFinancierosController::class, 'index']
    )->name('factores.index');


    Route::get(
        'vida-economica',
        [\App\Http\Controllers\Economia\VidaEconomicaController::class, 'index']
    )->name('vida.index');


    Route::get(
        'evaluaciones/{evaluacion}/pdf',
        [\App\Http\Controllers\Economia\ReporteEconomicoController::class, 'evaluacion']
    )->name('evaluaciones.pdf');

});
