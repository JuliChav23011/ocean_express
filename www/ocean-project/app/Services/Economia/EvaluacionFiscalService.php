<?php

namespace App\Services\Economia;

use App\Models\Economia\AlternativaInversion;
use Illuminate\Validation\ValidationException;

class EvaluacionFiscalService
{
    public function __construct(
        private IndicadoresEconomicosService $indicadores,
        private DepreciacionService $depreciacion
    ) {}

    public function calcular(
        AlternativaInversion $alternativa,
        string $metodo = 'linea_recta'
    ): array {

        $alternativa->load([
            'estudioInversion',
            'flujosEfectivo'
        ]);

        $estudio = $alternativa->estudioInversion;
        $n = (int) $estudio->horizonte_anios;
        $tasa = (float) $estudio->tasa_descuento / 100;
        $impuesto = (float) $estudio->tasa_impuesto / 100;

        if ($n < 1 || $n > 100 || $tasa <= -1 ||
            $impuesto < 0 || $impuesto > 1 ||
            $alternativa->flujosEfectivo->isEmpty()) {
            throw ValidationException::withMessages([
                'evaluacion' => 'Datos de evaluacion fiscal no validos.'
            ]);
        }

        $depreciaciones = array_fill(0, $n + 1, 0.0);
        $valorLibros = 0;

        if ($alternativa->tipo === 'compra_activo') {

            $resultado = $this->depreciacion
                ->calcularAlternativa($alternativa, $metodo);

            if ($resultado['vida_util_anios'] < $n) {
                throw ValidationException::withMessages([
                    'evaluacion' => 'Se requiere analizar el reemplazo del activo.'
                ]);
            }

            foreach ($resultado['tabla'] as $fila) {
                if ($fila['anio'] <= $n) {
                    $depreciaciones[$fila['anio']] = $fila['depreciacion'];
                    $valorLibros = $fila['valor_en_libros'];
                }
            }

        } else {
            $metodo = 'no_aplica';
        }

        $ingresos = array_fill(0, $n + 1, 0.0);
        $egresos = $ingresos;
        $inversiones = $ingresos;
        $residuales = $ingresos;
        $recuperaciones = $ingresos;

        foreach ($alternativa->flujosEfectivo as $flujo) {

            $p = (int) $flujo->periodo;
            $m = (float) $flujo->monto;

            if ($p < 0 || $p > $n || $m < 0 ||
                ($flujo->tipo === 'inversion' && $p !== 0) ||
                ($flujo->tipo === 'valor_residual' && $p !== $n)) {
                throw ValidationException::withMessages([
                    'flujos' => 'Existen flujos incompatibles con esta evaluacion.'
                ]);
            }

            switch ($flujo->tipo) {
                case 'ingreso':
                    $ingresos[$p] += $m;
                    break;
                case 'egreso':
                    $egresos[$p] += $m;
                    break;
                case 'inversion':
                    $inversiones[$p] += $m;
                    break;
                case 'valor_residual':
                    $residuales[$p] += $m;
                    break;
                case 'recuperacion_capital':
                    $recuperaciones[$p] += $m;
                    break;
            }
        }

        if ($alternativa->tipo === 'compra_activo' &&
            abs($inversiones[0] - (float) $alternativa->inversion_inicial) > 0.005) {
            throw ValidationException::withMessages([
                'flujos' => 'La inversion registrada no coincide con el activo.'
            ]);
        }

        $flujos = [];
        $beneficios = [];
        $costos = [];
        $tabla = [];

        for ($p = 0; $p <= $n; $p++) {

            $utilidadGravable = $ingresos[$p]
                - $egresos[$p]
                - $depreciaciones[$p];

            $isr = round($utilidadGravable * $impuesto, 2);

            $isrVenta = 0;

            if ($p === $n && $alternativa->tipo === 'compra_activo') {
                $isrVenta = round(
                    ($residuales[$p] - $valorLibros) * $impuesto,
                    2
                );
            }

            $impuestoTotal = $isr + $isrVenta;

            $beneficios[$p] = $ingresos[$p]
                + $residuales[$p]
                + $recuperaciones[$p]
                + max(0, -$impuestoTotal);

            $costos[$p] = $egresos[$p]
                + $inversiones[$p]
                + max(0, $impuestoTotal);

            $flujos[$p] = round(
                $beneficios[$p] - $costos[$p],
                2
            );

            $tabla[] = [
                'periodo' => $p,
                'ingresos' => $ingresos[$p],
                'egresos' => $egresos[$p],
                'inversion' => $inversiones[$p],
                'residual' => $residuales[$p],
                'recuperacion' => $recuperaciones[$p],
                'depreciacion' => $depreciaciones[$p],
                'utilidad_gravable' => $utilidadGravable,
                'impuesto' => $impuestoTotal,
                'flujo_neto' => $flujos[$p],
            ];
        }

        $vpn = $this->indicadores->vpn($flujos, $tasa);
        $tir = $this->indicadores->tir($flujos);
        $caue = $this->indicadores->caue($vpn, $tasa, $n);
        $bc = $this->indicadores->beneficioCosto(
            $beneficios, $costos, $tasa
        );

        $recuperacion = $this->indicadores
            ->periodoRecuperacion($flujos);

        return [
            'evaluacion' => [
                'alternativa_inversion_id' => $alternativa->id,
                'fecha_evaluacion' => now()->toDateString(),
                'tipo_evaluacion' => 'despues_impuestos',
                'tasa_descuento' => $estudio->tasa_descuento,
                'horizonte_anios' => $n,
                'vpn' => round($vpn, 2),
                'tir' => $tir !== null ? round($tir, 4) : null,
                'caue' => round($caue, 2),
                'relacion_beneficio_costo' => $bc !== null
                    ? round($bc, 4) : null,
                'periodo_recuperacion' => $recuperacion !== null
                    ? round($recuperacion, 4) : null,
                'metodo_depreciacion' => $metodo,
                'verificacion_correcta' => false,
                'recomendada' => false,
                'conclusion' => 'Evaluacion fiscal proyectada. Se supone suficiente renta gravable para aprovechar las deducciones.',
            ],
            'tabla' => $tabla,
            'flujos' => $flujos,
            'tasa_impuesto' => $impuesto * 100,
        ];
    }
}
