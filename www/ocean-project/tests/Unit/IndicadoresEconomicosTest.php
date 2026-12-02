<?php

namespace Tests\Unit;

use App\Services\Economia\IndicadoresEconomicosService;
use PHPUnit\Framework\TestCase;

class IndicadoresEconomicosTest extends TestCase
{
    public function test_indicadores_con_calculo_manual(): void
    {
        $servicio = new IndicadoresEconomicosService();

        // Caso de prueba independiente:
        // Inversión inicial: $1,000
        // Ingresos: $600 al final de cada año
        // Horizonte: 2 años
        // Tasa de descuento: 10 %

        $flujos = [-1000, 600, 600];
        $beneficios = [0, 600, 600];
        $costos = [1000, 0, 0];
        $tasa = 0.10;

        $this->assertEqualsWithDelta(
            41.322314,
            $servicio->vpn($flujos, $tasa),
            0.00001
        );

        $this->assertEqualsWithDelta(
            13.066239,
            $servicio->tir($flujos),
            0.00001
        );

        $this->assertEqualsWithDelta(
            -23.809524,
            $servicio->caue(41.3223140496, $tasa, 2),
            0.00001
        );

        $this->assertEqualsWithDelta(
            1.041322,
            $servicio->beneficioCosto(
                $beneficios,
                $costos,
                $tasa
            ),
            0.00001
        );

        $this->assertEqualsWithDelta(
            1.666667,
            $servicio->periodoRecuperacion($flujos),
            0.00001
        );
    }
}
