<?php

namespace App\Http\Controllers\Economia;

use App\Http\Controllers\Controller;
use App\Models\Economia\AlternativaInversion;
use App\Services\Economia\ComparacionEconomicaService;
use Illuminate\Http\Request;

class ComparacionEconomicaController extends Controller
{
    public function index(
        Request $request,
        ComparacionEconomicaService $servicio
    ) {
        $alternativas = AlternativaInversion::with('estudioInversion')
            ->where('activa', true)
            ->orderBy('estudio_inversion_id')
            ->orderBy('nombre')
            ->get();

        $resultado = null;

        if ($request->hasAny(['alternativa_a', 'alternativa_b'])) {
            $datos = $request->validate([
                'alternativa_a' => [
                    'required',
                    'integer',
                    'exists:alternativas_inversion,id'
                ],
                'alternativa_b' => [
                    'required',
                    'integer',
                    'different:alternativa_a',
                    'exists:alternativas_inversion,id'
                ],
                'tipo' => 'required|in:antes_impuestos,despues_impuestos',
                'metodo_a' => 'required|in:linea_recta,suma_digitos',
                'metodo_b' => 'required|in:linea_recta,suma_digitos',
            ]);

            $resultado = $servicio->comparar(
                AlternativaInversion::findOrFail($datos['alternativa_a']),
                AlternativaInversion::findOrFail($datos['alternativa_b']),
                $datos['tipo'],
                $datos['metodo_a'],
                $datos['metodo_b']
            );
        }

        return view(
            'economia.comparacion.index',
            compact('alternativas', 'resultado')
        );
    }
}
