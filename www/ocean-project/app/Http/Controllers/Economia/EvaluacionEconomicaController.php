<?php

namespace App\Http\Controllers\Economia;

use App\Http\Controllers\Controller;
use App\Models\Economia\AlternativaInversion;
use App\Models\Economia\EvaluacionEconomica;
use App\Services\Economia\GeneradorFlujosService;
use App\Services\Economia\EvaluacionEconomicaService;
use Illuminate\Support\Facades\DB;

class EvaluacionEconomicaController extends Controller
{
    public function generarFlujos(
        AlternativaInversion $alternativa,
        GeneradorFlujosService $generador
    ) {
        $creados = $generador->generar($alternativa);

        return redirect()->route(
            'economia.flujos.index',
            ['alternativa_id' => $alternativa->id]
        )->with(
            'success',
            'Flujos generados correctamente. Nuevos registros: '
            . $creados
        );
    }

    public function index()
    {
        $evaluaciones = EvaluacionEconomica::with([
            'alternativaInversion.estudioInversion'
        ])->latest('id')->paginate(15);

        return view(
            'economia.evaluaciones.index',
            compact('evaluaciones')
        );
    }

    public function evaluar(
        AlternativaInversion $alternativa,
        GeneradorFlujosService $generador,
        EvaluacionEconomicaService $servicio
    ) {
        $evaluacion = DB::transaction(function () use (
            $alternativa,
            $generador,
            $servicio
        ) {
            $generador->generar($alternativa);

            $resultados = $servicio->calcular($alternativa);

            return EvaluacionEconomica::create($resultados);
        });

        return redirect()->route(
            'economia.evaluaciones.show',
            $evaluacion
        )->with(
            'success',
            'Evaluacion economica realizada correctamente.'
        );
    }

    public function show(EvaluacionEconomica $evaluacion)
    {
        $evaluacion->load([
            'alternativaInversion.estudioInversion.empresa'
        ]);

        return view(
            'economia.evaluaciones.show',
            compact('evaluacion')
        );
    }

    public function verificar(
        \App\Http\Requests\Economia\VerificacionEconomicaRequest $request,
        EvaluacionEconomica $evaluacion,
        \App\Services\Economia\VerificacionEconomicaService $servicio
    ) {
        $datos = $request->validated();

        $correcta = $servicio->verificar($evaluacion, $datos);

        $evaluacion->update([
            'vpn_manual' => $datos['vpn_manual'] ?? null,
            'tir_manual' => $datos['tir_manual'] ?? null,
            'caue_manual' => $datos['caue_manual'] ?? null,
            'bc_manual' => $datos['bc_manual'] ?? null,
            'observaciones_verificacion' => $datos['observaciones_verificacion'],
            'verificacion_correcta' => $correcta,
        ]);

        return redirect()->route(
            'economia.evaluaciones.show',
            $evaluacion
        )->with(
            'success',
            $correcta
                ? 'Verificacion cruzada correcta.'
                : 'Verificacion guardada con diferencias.'
        );
    }

}
