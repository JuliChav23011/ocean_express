<?php

namespace App\Services\Economia;

use App\Models\Economia\AlternativaInversion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GeneradorFlujosService
{
    public function generar(AlternativaInversion $alternativa): int
    {
        return DB::transaction(function () use ($alternativa) {

            $alternativa = AlternativaInversion::query()
                ->lockForUpdate()
                ->findOrFail($alternativa->id);

            $alternativa->load('estudioInversion');

            $horizonte = (int) $alternativa
                ->estudioInversion->horizonte_anios;

            if ($horizonte < 1 || $horizonte > 100) {
                throw ValidationException::withMessages([
                    'alternativa' => 'Horizonte no valido.'
                ]);
            }

            if ($alternativa->vida_util_anios &&
                $alternativa->vida_util_anios < $horizonte) {
                throw ValidationException::withMessages([
                    'alternativa' => 'La vida util es menor al horizonte. Revise los reemplazos necesarios.'
                ]);
            }

            $movimientos = [];

            $movimientos[] = [
                'periodo' => 0,
                'tipo' => 'inversion',
                'concepto' => 'Inversion inicial',
                'monto' => $alternativa->inversion_inicial,
            ];

            for ($i = 1; $i <= $horizonte; $i++) {

                $movimientos[] = [
                    'periodo' => $i,
                    'tipo' => 'egreso',
                    'concepto' => 'Costo operativo anual',
                    'monto' => $alternativa->costo_operativo_anual,
                ];

                $movimientos[] = [
                    'periodo' => $i,
                    'tipo' => 'ingreso',
                    'concepto' => 'Ingreso anual estimado',
                    'monto' => $alternativa->ingreso_anual_estimado,
                ];
            }

            $movimientos[] = [
                'periodo' => $horizonte,
                'tipo' => 'valor_residual',
                'concepto' => 'Valor residual',
                'monto' => $alternativa->valor_residual,
            ];

            $creados = 0;

            foreach ($movimientos as $movimiento) {

                $monto = (float) $movimiento['monto'];

                $existentes = $alternativa->flujosEfectivo()
                    ->where('periodo', $movimiento['periodo'])
                    ->where('tipo', $movimiento['tipo'])
                    ->get();

                if ($existentes->isNotEmpty()) {

                    $total = (float) $existentes->sum('monto');

                    if (abs($total - $monto) > 0.005) {
                        throw ValidationException::withMessages([
                            'alternativa' =>
                                'Existen flujos con montos diferentes a los datos de la alternativa. Revise el periodo '
                                . $movimiento['periodo']
                                . ' y el tipo '
                                . $movimiento['tipo']
                        ]);
                    }

                    continue;
                }

                if ($monto <= 0) {
                    continue;
                }

                $alternativa->flujosEfectivo()->create([
                    'periodo' => $movimiento['periodo'],
                    'tipo' => $movimiento['tipo'],
                    'concepto' => $movimiento['concepto'],
                    'monto' => $monto,
                    'evidencia_id' => $alternativa->evidencia_id,
                    'clasificacion_dato' => 'calculado',
                    'justificacion' =>
                        'Flujo generado a partir de los datos de la alternativa. '
                        . ($alternativa->justificacion ?? ''),
                ]);

                $creados++;
            }

            return $creados;
        });
    }
}
