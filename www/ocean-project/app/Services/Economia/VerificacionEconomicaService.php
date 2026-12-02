<?php

namespace App\Services\Economia;

use App\Models\Economia\EvaluacionEconomica;

class VerificacionEconomicaService
{
    public const CAMPOS = [
        'vpn_manual' => ['vpn', 0.01],
        'tir_manual' => ['tir', 0.01],
        'caue_manual' => ['caue', 0.01],
        'bc_manual' => ['relacion_beneficio_costo', 0.0001],
    ];

    public function verificar(
        EvaluacionEconomica $evaluacion,
        array $datos
    ): bool {
        $correcta = true;

        foreach (self::CAMPOS as $manual => [$campo, $tolerancia]) {
            $sistema = $evaluacion->$campo;
            $valor = $datos[$manual] ?? null;

            if ($sistema === null && $valor === null) {
                continue;
            }

            if ($sistema === null || $valor === null) {
                $correcta = false;
                continue;
            }

            if (abs((float) $sistema - (float) $valor) > $tolerancia + 0.00000001) {
                $correcta = false;
            }
        }

        return $correcta;
    }
}
