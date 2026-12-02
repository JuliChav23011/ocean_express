<?php

namespace App\Services\Economia;

class VidaEconomicaService
{
    public function __construct(
        private IndicadoresEconomicosService $indicadores
    ) {}

    public function calcular(
        float $inversion,
        float $tasa,
        array $periodos
    ): array {
        $flujos = [-$inversion];
        $resultados = [];

        foreach (array_values($periodos) as $indice => $periodo) {
            $anio = $indice + 1;

            $flujos[$anio] = -(float) $periodo['costo'];

            $flujosRetiro = $flujos;

            $flujosRetiro[$anio] += (float) $periodo['residual'];

            $vpn = $this->indicadores->vpn(
                $flujosRetiro,
                $tasa
            );

            $caue = $this->indicadores->caue(
                $vpn,
                $tasa,
                $anio
            );

            $resultados[] = [
                'anio' => $anio,
                'costo' => $periodo['costo'],
                'residual' => $periodo['residual'],
                'vpn' => $vpn,
                'caue' => $caue,
            ];
        }

        $mejor = collect($resultados)
            ->sortBy('caue')
            ->first();

        return [
            'periodos' => $resultados,
            'vida_economica' => $mejor['anio'],
            'caue_minimo' => $mejor['caue'],
        ];
    }

    public function reemplazo(
        float $caueActual,
        float $caueNuevo
    ): array {
        return [
            'caue_actual' => $caueActual,
            'caue_nuevo' => $caueNuevo,
            'ahorro_anual' => $caueActual - $caueNuevo,
            'recomendacion' => match (true) {
                $caueNuevo < $caueActual - 0.005 => 'Reemplazar',
                $caueNuevo > $caueActual + 0.005 => 'Conservar',
                default => 'Equivalencia economica',
            },
        ];
    }
}
