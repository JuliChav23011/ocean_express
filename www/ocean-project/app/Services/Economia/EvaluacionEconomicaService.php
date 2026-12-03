<?php

namespace App\Services\Economia;

use App\Models\Economia\AlternativaInversion;
use Illuminate\Validation\ValidationException;

class EvaluacionEconomicaService
{
    public function __construct(
        private IndicadoresEconomicosService $indicadores
    ) {}

    public function calcular(AlternativaInversion $alternativa): array
    {
        $alternativa->load([
            'estudioInversion',
            'flujosEfectivo'
        ]);

        $estudio = $alternativa->estudioInversion;

        $horizonte = (int) $estudio->horizonte_anios;
        $tasa = (float) $estudio->tasa_descuento / 100;

        if ($horizonte < 1 || $horizonte > 100 || $tasa <= -1) {
            throw ValidationException::withMessages([
                'alternativa' => 'Horizonte o tasa no validos.'
            ]);
        }

        if ($alternativa->flujosEfectivo->isEmpty()) {
            throw ValidationException::withMessages([
                'alternativa' => 'La alternativa no tiene flujos registrados.'
            ]);
        }

        $beneficios = array_fill(0, $horizonte + 1, 0.0);
        $costos = array_fill(0, $horizonte + 1, 0.0);
        $flujos = array_fill(0, $horizonte + 1, 0.0);

        foreach ($alternativa->flujosEfectivo as $flujo) {

            $periodo = (int) $flujo->periodo;
            $monto = (float) $flujo->monto;

            if ($periodo < 0 || $periodo > $horizonte) {
                throw ValidationException::withMessages([
                    'alternativa' => 'Existen flujos fuera del horizonte.'
                ]);
            }

            if (in_array($flujo->tipo, ['egreso', 'inversion'])) {

                $costos[$periodo] += $monto;

            } else {

                $beneficios[$periodo] += $monto;
            }
        }

        for ($i = 0; $i <= $horizonte; $i++) {

            $flujos[$i] = $beneficios[$i] - $costos[$i];
        }

        $vpn = $this->indicadores->vpn($flujos, $tasa);

        $tir = $this->indicadores->tir($flujos);

        $caue = $this->indicadores->caue(
            $vpn,
            $tasa,
            $horizonte
        );

        $bc = $this->indicadores->beneficioCosto(
            $beneficios,
            $costos,
            $tasa
        );

        $recuperacion = $this->indicadores
            ->periodoRecuperacion($flujos);

        return [
            'alternativa_inversion_id' => $alternativa->id,
            'fecha_evaluacion' => now()->toDateString(),
            'tipo_evaluacion' => 'antes_impuestos',
            'tasa_descuento' => $estudio->tasa_descuento,
            'horizonte_anios' => $horizonte,
            'vpn' => round($vpn, 2),
            'tir' => $tir !== null ? round($tir, 4) : null,
            'caue' => round($caue, 2),
            'relacion_beneficio_costo' =>
                $bc !== null ? round($bc, 4) : null,
            'periodo_recuperacion' =>
                $recuperacion !== null
                    ? round($recuperacion, 4)
                    : null,
            'metodo_depreciacion' => 'no_aplica',
            'verificacion_correcta' => false,
            'recomendada' => false,
        ];
    }
}
