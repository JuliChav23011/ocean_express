<?php

namespace App\Services\Economia;

use App\Models\Economia\AlternativaInversion;
use Illuminate\Validation\ValidationException;

class DepreciacionService
{
    public function calcular(
        float $costo,
        float $residual,
        int $vidaUtil,
        string $metodo
    ): array {

        if (
            !is_finite($costo) ||
            !is_finite($residual) ||
            $costo <= 0 ||
            $residual < 0 ||
            $residual > $costo ||
            $vidaUtil < 1 ||
            $vidaUtil > 100
        ) {
            throw ValidationException::withMessages([
                'depreciacion' =>
                    'Los datos de depreciacion no son validos.'
            ]);
        }

        if (!in_array($metodo, [
            'linea_recta',
            'suma_digitos'
        ], true)) {
            throw ValidationException::withMessages([
                'metodo' =>
                    'Metodo de depreciacion no disponible.'
            ]);
        }

        $costo = round($costo, 2);
        $residual = round($residual, 2);

        $baseDepreciable = round($costo - $residual, 2);

        $sumaDigitos = $vidaUtil * ($vidaUtil + 1) / 2;

        $acumulada = 0;
        $valorLibros = $costo;
        $tabla = [];

        for ($anio = 1; $anio <= $vidaUtil; $anio++) {

            $valorInicial = $valorLibros;

            if ($metodo === 'linea_recta') {

                $depreciacion = $baseDepreciable / $vidaUtil;

            } else {

                $vidaRestante = $vidaUtil - $anio + 1;

                $depreciacion = $baseDepreciable
                    * ($vidaRestante / $sumaDigitos);
            }

            $depreciacion = round($depreciacion, 2);

            $pendiente = round(
                $baseDepreciable - $acumulada,
                2
            );

            if ($anio === $vidaUtil) {
                $depreciacion = $pendiente;
            }

            $depreciacion = max(
                0,
                min($depreciacion, $pendiente)
            );

            $acumulada = round(
                $acumulada + $depreciacion,
                2
            );

            $valorLibros = round(
                $costo - $acumulada,
                2
            );

            $tabla[] = [
                'anio' => $anio,
                'valor_inicial' => $valorInicial,
                'depreciacion' => $depreciacion,
                'depreciacion_acumulada' => $acumulada,
                'valor_en_libros' => $valorLibros,
            ];
        }

        return [
            'metodo' => $metodo,
            'costo_adquisicion' => $costo,
            'valor_residual' => $residual,
            'vida_util_anios' => $vidaUtil,
            'base_depreciable' => $baseDepreciable,
            'depreciacion_total' => $acumulada,
            'valor_final_libros' => $valorLibros,
            'tabla' => $tabla,
        ];
    }

    public function calcularAlternativa(
        AlternativaInversion $alternativa,
        string $metodo
    ): array {

        if (
            $alternativa->tipo !== 'compra_activo' ||
            $alternativa->metodo_depreciacion === 'no_aplica'
        ) {
            throw ValidationException::withMessages([
                'alternativa' =>
                    'Esta alternativa no requiere depreciacion.'
            ]);
        }

        return $this->calcular(
            (float) $alternativa->inversion_inicial,
            (float) $alternativa->valor_residual,
            (int) $alternativa->vida_util_anios,
            $metodo
        );
    }
}
