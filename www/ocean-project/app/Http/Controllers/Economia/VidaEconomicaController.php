<?php

namespace App\Http\Controllers\Economia;

use App\Http\Controllers\Controller;
use App\Services\Economia\VidaEconomicaService;
use Illuminate\Http\Request;

class VidaEconomicaController extends Controller
{
    public function index(
        Request $request,
        VidaEconomicaService $servicio
    ) {
        $resultado = null;
        $reemplazo = null;

        if ($request->has('calcular')) {
            $datos = $request->validate([
                'inversion' => 'required|numeric|min:0|max:999999999999',
                'tasa' => 'required|numeric|min:0|max:100',
                'periodos' => 'required|array|min:1|max:30',
                'periodos.*.costo' => 'required|numeric|min:0|max:999999999999',
                'periodos.*.residual' => 'required|numeric|min:0|max:999999999999',
                'justificacion' => 'required|string|max:2000',
                'caue_actual' => 'nullable|required_with:caue_nuevo|numeric|min:0',
                'caue_nuevo' => 'nullable|required_with:caue_actual|numeric|min:0',
            ]);

            $resultado = $servicio->calcular(
                (float) $datos['inversion'],
                (float) $datos['tasa'] / 100,
                $datos['periodos']
            );

            if (isset($datos['caue_actual'], $datos['caue_nuevo'])) {
                $reemplazo = $servicio->reemplazo(
                    (float) $datos['caue_actual'],
                    (float) $datos['caue_nuevo']
                );
            }
        }

        return view('economia.vida.index', compact(
            'resultado',
            'reemplazo'
        ));
    }
}
