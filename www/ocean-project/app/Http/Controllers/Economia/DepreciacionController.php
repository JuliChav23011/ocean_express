<?php

namespace App\Http\Controllers\Economia;

use App\Http\Controllers\Controller;
use App\Models\Economia\AlternativaInversion;
use App\Services\Economia\DepreciacionService;
use Illuminate\Validation\ValidationException;

class DepreciacionController extends Controller
{
    public function index()
    {
        $alternativas = AlternativaInversion::with(
            'estudioInversion'
        )->orderBy('nombre')->paginate(15);

        return view(
            'economia.depreciacion.index',
            compact('alternativas')
        );
    }

    public function show(
        AlternativaInversion $alternativa,
        DepreciacionService $servicio
    ) {
        $alternativa->load('estudioInversion.empresa');

        $resultados = [];
        $mensaje = null;

        if (
            $alternativa->tipo === 'compra_activo' &&
            $alternativa->metodo_depreciacion !== 'no_aplica'
        ) {
            try {
                $resultados = [
                    'Línea recta' => $servicio->calcularAlternativa(
                        $alternativa,
                        'linea_recta'
                    ),
                    'Suma de dígitos' => $servicio->calcularAlternativa(
                        $alternativa,
                        'suma_digitos'
                    ),
                ];
            } catch (ValidationException $e) {
                $mensaje = collect($e->errors())
                    ->flatten()->implode(' ');
            }
        } else {
            $mensaje = 'Esta alternativa no requiere depreciación.';
        }

        return view(
            'economia.depreciacion.show',
            compact('alternativa', 'resultados', 'mensaje')
        );
    }
}
