<?php

namespace App\Services\Economia;

use App\Models\Economia\AlternativaInversion;
use Illuminate\Validation\ValidationException;

class ComparacionEconomicaService
{
    public function __construct(
        private IndicadoresEconomicosService $indicadores,
        private EvaluacionEconomicaService $evaluacion,
        private EvaluacionFiscalService $fiscal
    ) {}

    private function obtenerDatos(
        AlternativaInversion $alternativa,
        string $tipo,
        string $metodo
    ): array {
        if ($tipo === 'despues_impuestos') {
            return $this->fiscal->calcular($alternativa, $metodo);
        }

        $evaluacion = $this->evaluacion->calcular($alternativa);

        $flujos = array_fill(
            0,
            $evaluacion['horizonte_anios'] + 1,
            0.0
        );

        foreach ($alternativa->flujosEfectivo as $flujo) {
            $signo = in_array($flujo->tipo, ['egreso', 'inversion'])
                ? -1 : 1;

            $flujos[$flujo->periodo] += $signo * (float) $flujo->monto;
        }

        return [
            'evaluacion' => $evaluacion,
            'flujos' => $flujos,
        ];
    }

    public function comparar(
        AlternativaInversion $a,
        AlternativaInversion $b,
        string $tipo,
        string $metodoA,
        string $metodoB
    ): array {
        if (
            $a->id === $b->id ||
            $a->estudio_inversion_id !== $b->estudio_inversion_id ||
            !$a->activa || !$b->activa
        ) {
            throw ValidationException::withMessages([
                'alternativas' => 'Seleccione dos alternativas activas del mismo estudio.'
            ]);
        }

        $a->load('estudioInversion');
        $estudio = $a->estudioInversion;

        $tasa = (float) $estudio->tasa_descuento / 100;
        $n = (int) $estudio->horizonte_anios;

        $datosA = $this->obtenerDatos($a, $tipo, $metodoA);
        $datosB = $this->obtenerDatos($b, $tipo, $metodoB);

        $vpnA = $this->indicadores->vpn($datosA['flujos'], $tasa);
        $vpnB = $this->indicadores->vpn($datosB['flujos'], $tasa);

        $empate = abs($vpnA - $vpnB) < 0.005;

        $recomendada = $empate
            ? null
            : ($vpnA > $vpnB ? $a : $b);

        $mayorEsA = (float) $a->inversion_inicial
            >= (float) $b->inversion_inicial;

        $mayor = $mayorEsA ? $a : $b;
        $menor = $mayorEsA ? $b : $a;

        $incrementales = [];
        $beneficios = [];
        $costos = [];

        for ($p = 0; $p <= $n; $p++) {
            $diferencia = $datosA['flujos'][$p]
                - $datosB['flujos'][$p];

            $incrementales[$p] = $mayorEsA
                ? $diferencia : -$diferencia;

            $beneficios[$p] = max(0, $incrementales[$p]);
            $costos[$p] = max(0, -$incrementales[$p]);
        }

        $vpnIncremental = $this->indicadores
            ->vpn($incrementales, $tasa);

        $incremental = [
            'mayor' => $mayor->nombre,
            'menor' => $menor->nombre,
            'flujos' => $incrementales,
            'vpn' => $vpnIncremental,
            'tir' => $this->indicadores->tir($incrementales),
            'caue' => $this->indicadores->caue(
                $vpnIncremental, $tasa, $n
            ),
            'bc' => $this->indicadores->beneficioCosto(
                $beneficios, $costos, $tasa
            ),
        ];

        $sensibilidad = [];

        foreach ([-0.05, 0, 0.05] as $variacion) {
            $tasaEscenario = $tasa + $variacion;

            if ($tasaEscenario <= -1) {
                continue;
            }

            $va = $this->indicadores->vpn(
                $datosA['flujos'], $tasaEscenario
            );

            $vb = $this->indicadores->vpn(
                $datosB['flujos'], $tasaEscenario
            );

            $sensibilidad[] = [
                'tasa' => $tasaEscenario * 100,
                'vpn_a' => $va,
                'vpn_b' => $vb,
                'caue_a' => $this->indicadores->caue(
                    $va, $tasaEscenario, $n
                ),
                'caue_b' => $this->indicadores->caue(
                    $vb, $tasaEscenario, $n
                ),
                'recomendada' => abs($va - $vb) < 0.005
                    ? 'Equivalentes'
                    : ($va > $vb ? $a->nombre : $b->nombre),
            ];
        }

        return [
            'estudio' => $estudio,
            'alternativa_a' => $a,
            'alternativa_b' => $b,
            'datos_a' => $datosA,
            'datos_b' => $datosB,
            'recomendada' => $recomendada,
            'ahorro_presente' => abs($vpnA - $vpnB),
            'incremental' => $incremental,
            'sensibilidad' => $sensibilidad,
        ];
    }
}
