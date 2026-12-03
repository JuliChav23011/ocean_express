<?php

namespace App\Http\Controllers\Economia;

use App\Http\Controllers\Controller;
use App\Services\Economia\FactoresFinancierosService;
use Illuminate\Http\Request;

class FactoresFinancierosController extends Controller
{
    public function index(
        Request $request,
        FactoresFinancierosService $servicio
    ) {
        $resultado = null;

        $tipos = [
            'FP' => 'F/P - Valor futuro',
            'PF' => 'P/F - Valor presente',
            'FA' => 'F/A - Valor futuro de anualidad',
            'AF' => 'A/F - Fondo de amortizacion',
            'PA' => 'P/A - Valor presente de anualidad',
            'AP' => 'A/P - Recuperacion de capital',
            'simple' => 'Interes simple',
            'compuesto' => 'Interes compuesto',
            'efectiva' => 'Tasa efectiva anual',
        ];

        if ($request->filled('tipo')) {
            $datos = $request->validate([
                'tipo' => 'required|in:FP,PF,FA,AF,PA,AP,simple,compuesto,efectiva',
                'monto' => 'required_unless:tipo,efectiva|nullable|numeric|min:0|max:999999999',
                'tasa' => 'required|numeric|min:0|max:100',
                'periodos' => 'required|integer|min:1|max:100',
            ]);

            $tasa = $datos['tasa'] / 100;

            if ($datos['tipo'] === 'efectiva') {
                $resultado = [
                    'factor' => null,
                    'resultado' => $servicio->tasaEfectiva(
                        $tasa,
                        $datos['periodos']
                    ),
                ];
            } else {
                $resultado = $servicio->calcular(
                    $datos['tipo'],
                    $datos['monto'],
                    $tasa,
                    $datos['periodos']
                );
            }
        }

        return view(
            'economia.factores.index',
            compact('tipos', 'resultado')
        );
    }
}
