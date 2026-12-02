<?php

namespace Tests\Unit\Economia;

use Tests\TestCase;
use App\Services\Economia\IndicadoresEconomicosService;
use App\Services\Economia\DepreciacionService;
use App\Services\Economia\FactoresFinancierosService;
use App\Services\Economia\VidaEconomicaService;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class CalculosEconomicosTest extends TestCase
{
    public function test_calculo_vpn(): void
    {
        $s = new IndicadoresEconomicosService();

        $vpn = $s->vpn([-1000, 600, 600], 0.10);

        $this->assertEqualsWithDelta(41.32, $vpn, 0.01);
    }

    public function test_calculo_tir(): void
    {
        $s = new IndicadoresEconomicosService();

        $tir = $s->tir([-1000, 600, 600]);

        $this->assertEqualsWithDelta(13.0662, $tir, 0.001);
    }

    public function test_calculo_caue(): void
    {
        $s = new IndicadoresEconomicosService();

        $caue = $s->caue(-10277.9221, 0.15, 4);

        $this->assertEqualsWithDelta(3600, $caue, 0.01);
    }

    public function test_relacion_beneficio_costo(): void
    {
        $s = new IndicadoresEconomicosService();

        $bc = $s->beneficioCosto(
            [0, 600, 600],
            [1000, 0, 0],
            0.10
        );

        $this->assertEqualsWithDelta(1.0413, $bc, 0.0001);
    }

    public function test_periodo_recuperacion(): void
    {
        $s = new IndicadoresEconomicosService();

        $resultado = $s->periodoRecuperacion(
            [-1000, 600, 600]
        );

        $this->assertEqualsWithDelta(1.6667, $resultado, 0.0001);
    }

    public function test_tir_no_aplica_en_flujos_negativos(): void
    {
        $s = new IndicadoresEconomicosService();

        $this->assertNull(
            $s->tir([-9600, -1860, -1860, -1860, -260])
        );
    }

    public function test_vpn_vehiculo_propio(): void
    {
        $s = new IndicadoresEconomicosService();

        $vpn = $s->vpn(
            [-9600, -1860, -1860, -1860, -260],
            0.15
        );

        $this->assertEqualsWithDelta(-13995.45, $vpn, 0.01);
    }

    public function test_vpn_transporte_subcontratado(): void
    {
        $s = new IndicadoresEconomicosService();

        $vpn = $s->vpn(
            [0, -3600, -3600, -3600, -3600],
            0.15
        );

        $this->assertEqualsWithDelta(-10277.92, $vpn, 0.01);
    }

    public function test_vpn_incremental(): void
    {
        $s = new IndicadoresEconomicosService();

        $vpn = $s->vpn(
            [-9600, 1740, 1740, 1740, 3340],
            0.15
        );

        $this->assertEqualsWithDelta(-3717.53, $vpn, 0.01);
    }

    public function test_vpn_incremental_despues_de_impuestos(): void
    {
        $s = new IndicadoresEconomicosService();

        $vpn = $s->vpn(
            [-9600, 1805, 1805, 1805, 3405],
            0.15
        );

        $this->assertEqualsWithDelta(-3531.96, $vpn, 0.01);
    }

    public function test_depreciacion_linea_recta(): void
    {
        $s = new DepreciacionService();

        $r = $s->calcular(9600, 1600, 4, 'linea_recta');

        $this->assertEquals(8000, $r['base_depreciable']);
        $this->assertEquals(8000, $r['depreciacion_total']);
        $this->assertEquals(1600, $r['valor_final_libros']);

        $this->assertEquals(
            [2000, 2000, 2000, 2000],
            array_column($r['tabla'], 'depreciacion')
        );
    }

    public function test_depreciacion_suma_digitos(): void
    {
        $s = new DepreciacionService();

        $r = $s->calcular(9600, 1600, 4, 'suma_digitos');

        $this->assertEquals(
            [3200, 2400, 1600, 800],
            array_column($r['tabla'], 'depreciacion')
        );

        $this->assertEquals(8000, $r['depreciacion_total']);
        $this->assertEquals(1600, $r['valor_final_libros']);
    }

    public function test_depreciacion_datos_invalidos(): void
    {
        $this->expectException(ValidationException::class);

        $s = new DepreciacionService();

        $s->calcular(1000, 2000, 4, 'linea_recta');
    }

    public function test_factores_financieros(): void
    {
        $s = new FactoresFinancierosService();

        $esperados = [
            'FP' => 1749.01,
            'PF' => 571.75,
            'FA' => 4993.375,
            'AF' => 200.27,
            'PA' => 2854.98,
            'AP' => 350.27,
            'simple' => 1600,
            'compuesto' => 1749.01,
        ];

        foreach ($esperados as $tipo => $esperado) {
            $r = $s->calcular($tipo, 1000, 0.15, 4);

            $this->assertEqualsWithDelta(
                $esperado,
                $r['resultado'],
                0.01,
                "Error en el factor $tipo"
            );
        }
    }

    public function test_tasa_efectiva(): void
    {
        $s = new FactoresFinancierosService();

        $this->assertEqualsWithDelta(
            12.6825,
            $s->tasaEfectiva(0.12, 12),
            0.0001
        );
    }

    public function test_factor_con_tasa_cero(): void
    {
        $s = new FactoresFinancierosService();

        $r = $s->calcular('PA', 1000, 0, 4);

        $this->assertEquals(4000, $r['resultado']);
    }

    public function test_factor_con_periodos_invalidos(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $s = new FactoresFinancierosService();

        $s->calcular('FP', 1000, 0.15, 0);
    }

    public function test_vida_economica(): void
    {
        $s = new VidaEconomicaService(
            new IndicadoresEconomicosService()
        );

        $r = $s->calcular(9600, 0.15, [
            ['costo' => 1860, 'residual' => 7600],
            ['costo' => 1860, 'residual' => 5600],
            ['costo' => 1860, 'residual' => 3600],
            ['costo' => 1860, 'residual' => 1600],
        ]);

        $this->assertEquals(4, $r['vida_economica']);

        $this->assertEqualsWithDelta(
            4902.12,
            $r['caue_minimo'],
            0.01
        );
    }

    public function test_reemplazar_activo(): void
    {
        $s = new VidaEconomicaService(
            new IndicadoresEconomicosService()
        );

        $r = $s->reemplazo(5000, 3900);

        $this->assertEquals('Reemplazar', $r['recomendacion']);
        $this->assertEquals(1100, $r['ahorro_anual']);
    }

    public function test_conservar_activo(): void
    {
        $s = new VidaEconomicaService(
            new IndicadoresEconomicosService()
        );

        $r = $s->reemplazo(3900, 5000);

        $this->assertEquals('Conservar', $r['recomendacion']);
    }

    public function test_equivalencia_economica(): void
    {
        $s = new VidaEconomicaService(
            new IndicadoresEconomicosService()
        );

        $r = $s->reemplazo(4000, 4000);

        $this->assertEquals(
            'Equivalencia economica',
            $r['recomendacion']
        );
    }
}
