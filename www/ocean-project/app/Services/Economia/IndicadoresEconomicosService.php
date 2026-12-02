<?php

namespace App\Services\Economia;

use InvalidArgumentException;

class IndicadoresEconomicosService
{
    // Valor Presente Neto
    public function vpn(array $flujos, float $tasa): float
    {
        if ($tasa <= -1) {
            throw new InvalidArgumentException('Tasa no valida.');
        }

        $vpn = 0;

        foreach ($flujos as $periodo => $monto) {
            $vpn += $monto / pow(1 + $tasa, $periodo);
        }

        return $vpn;
    }

    // Tasa Interna de Retorno
    public function tir(array $flujos): ?float
    {
        ksort($flujos);

        $signos = [];

        foreach ($flujos as $monto) {
            if ($monto != 0) {
                $signos[] = $monto > 0 ? 1 : -1;
            }
        }

        $cambios = 0;

        for ($i = 1; $i < count($signos); $i++) {
            if ($signos[$i] !== $signos[$i - 1]) {
                $cambios++;
            }
        }

        // Evitar resultados ambiguos o sin solucion.
        if ($cambios !== 1) {
            return null;
        }

        $inferior = -0.9999;
        $superior = 1.0;

        $vpnInferior = $this->vpn($flujos, $inferior);
        $vpnSuperior = $this->vpn($flujos, $superior);

        while (
            ($vpnInferior > 0) === ($vpnSuperior > 0)
            && $superior < 10000
        ) {
            $superior *= 2;
            $vpnSuperior = $this->vpn($flujos, $superior);
        }

        if (($vpnInferior > 0) === ($vpnSuperior > 0)) {
            return null;
        }

        for ($i = 0; $i < 200; $i++) {
            $medio = ($inferior + $superior) / 2;
            $vpnMedio = $this->vpn($flujos, $medio);

            if (
                abs($vpnMedio) < 0.00000001
                || abs($superior - $inferior) < 0.0000000001
            ) {
                return $medio * 100;
            }

            if (($vpnInferior > 0) === ($vpnMedio > 0)) {
                $inferior = $medio;
                $vpnInferior = $vpnMedio;
            } else {
                $superior = $medio;
            }
        }

        return null;
    }

    // Costo Anual Uniforme Equivalente
    public function caue(
        float $vpn,
        float $tasa,
        int $anios
    ): float {
        if ($anios <= 0 || $tasa <= -1) {
            throw new InvalidArgumentException(
                'Horizonte o tasa no validos.'
            );
        }

        if ($tasa == 0) {
            return -$vpn / $anios;
        }

        $factor = $tasa / (1 - pow(1 + $tasa, -$anios));

        return -$vpn * $factor;
    }

    // Relacion Beneficio/Costo
    public function beneficioCosto(
        array $beneficios,
        array $costos,
        float $tasa
    ): ?float {
        $vpBeneficios = $this->vpn($beneficios, $tasa);
        $vpCostos = $this->vpn($costos, $tasa);

        if ($vpCostos <= 0) {
            return null;
        }

        return $vpBeneficios / $vpCostos;
    }

    // Periodo de recuperacion simple
    public function periodoRecuperacion(array $flujos): ?float
    {
        ksort($flujos);

        if (($flujos[0] ?? 0) >= 0) {
            return null;
        }

        $acumulado = $flujos[0];

        foreach ($flujos as $periodo => $monto) {
            if ($periodo == 0) {
                continue;
            }

            $anterior = $acumulado;
            $acumulado += $monto;

            if ($acumulado >= 0 && $monto > 0) {
                return ($periodo - 1)
                    + abs($anterior) / $monto;
            }
        }

        return null;
    }
}
