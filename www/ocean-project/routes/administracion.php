<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Administracion\OrganizacionController;
use App\Http\Controllers\Administracion\UsuarioController;
use App\Models\User;

Route::get('/administracion', function () {

    $usuarios = auth()->user()->esAdministrador()
        ? \App\Models\User::orderBy('name')->paginate(10)
        : null;

    $empresas = \App\Models\Empresa::orderBy('nombre')->get();

    $verificacion = auth()->user()->can('manage-users')
        ? app(
            \App\Http\Controllers\Administracion\VerificacionCruzadaController::class
        )->datos(request())
        : null;

    $periodoDashboard = null;
    if (Schema::hasTable('periodos_contables')) {
        $periodos = DB::table('periodos_contables')
            ->orderByDesc('fecha_inicio')
            ->get();
        $periodoIdSesion = session('contabilidad_periodo_id');
        $periodoDashboard = $periodoIdSesion
            ? $periodos->firstWhere('id', $periodoIdSesion)
            : null;
        $periodoDashboard ??= $periodos->firstWhere('estado', 'abierto');
        $periodoDashboard ??= $periodos->first();
    }

    return view('administracion.index', compact(
        'usuarios',
        'empresas',
        'verificacion',
        'periodoDashboard'
    ));

})->middleware('auth')->name('administracion.index');

Route::middleware('can:manage-users')->prefix('administracion')->name('administracion.')->group(function () {
    Route::resource('usuarios', UsuarioController::class)->except(['show']);
});

Route::post('/administracion/organizacion/guardar', [OrganizacionController::class, 'guardar'])
    ->middleware('can:manage-users')->name('administracion.organizacion.guardar');