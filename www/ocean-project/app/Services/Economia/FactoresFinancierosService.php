<?php

namespace App\Services\Economia;

use InvalidArgumentException;

class FactoresFinancierosService
{
    public function calcular(
        string $tipo,
        float $monto,
        float $tasa,
        int $periodos
    ): array {
        if ($periodos < 1 || $tasa <= -1 || $monto < 0) {
            throw new InvalidArgumentException('Datos no validos.');
        }

        $potencia = pow(1 + $tasa, $periodos);

        $factor = match ($tipo) {
            'FP' => $potencia,

            'PF' => 1 / $potencia,

            'FA' => $tasa == 0
                ? $periodos
                : ($potencia - 1) / $tasa,

            'AF' => $tasa == 0
                ? 1 / $periodos
                : $tasa / ($potencia - 1),

            'PA' => $tasa == 0
                ? $periodos
                : ($potencia - 1) / ($tasa * $potencia),

            'AP' => $tasa == 0
                ? 1 / $periodos
                : ($tasa * $potencia) / ($potencia - 1),

            'simple' => 1 + $tasa * $periodos,

            'compuesto' => $potencia,

            default => throw new InvalidArgumentException(
                'Factor no valido.'
            ),
        };

        return [
            'factor' => $factor,
            'resultado' => round($monto * round($factor, 12), 2, PHP_ROUND_HALF_UP),
        ];
    }

    public function tasaEfectiva(
        float $nominal,
        int $capitalizaciones
    ): float {
        if ($capitalizaciones < 1 || $nominal < 0) {
            throw new InvalidArgumentException('Datos no validos.');
        }

        return (
            pow(
                1 + $nominal / $capitalizaciones,
                $capitalizaciones
            ) - 1
        ) * 100;
    }
}
