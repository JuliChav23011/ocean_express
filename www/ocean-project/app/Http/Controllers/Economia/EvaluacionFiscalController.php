<?php

namespace App\Http\Controllers\Economia;

use App\Http\Controllers\Controller;
use App\Models\Economia\AlternativaInversion;
use App\Models\Economia\EvaluacionEconomica;
use App\Services\Economia\EvaluacionFiscalService;
use App\Services\Economia\GeneradorFlujosService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EvaluacionFiscalController extends Controller
{
    public function show(
        AlternativaInversion $alternativa,
        Request $request,
        EvaluacionFiscalService $servicio
    ) {
        $datos = $request->validate([
            'metodo' => 'nullable|in:linea_recta,suma_digitos'
        ]);

        $metodo = $datos['metodo'] ?? 'linea_recta';

        $resultado = $servicio->calcular(
            $alternativa,
            $metodo
        );

        return view(
            'economia.evaluaciones.fiscal',
            compact('alternativa', 'resultado', 'metodo')
        );
    }

    public function store(
        AlternativaInversion $alternativa,
        Request $request,
        EvaluacionFiscalService $servicio,
        GeneradorFlujosService $generador
    ) {
        $datos = $request->validate([
            'metodo' => 'required|in:linea_recta,suma_digitos'
        ]);

        $evaluacion = DB::transaction(function () use (
            $alternativa, $datos, $servicio, $generador
        ) {
            $generador->generar($alternativa);

            $resultado = $servicio->calcular(
                $alternativa,
                $datos['metodo']
            );

            return EvaluacionEconomica::create(
                $resultado['evaluacion']
            );
        });

        return redirect()
            ->route('economia.evaluaciones.show', $evaluacion)
            ->with('success', 'Evaluacion fiscal guardada correctamente.');
    }
}
