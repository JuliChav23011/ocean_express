<?php

namespace Database\Seeders;

use App\Models\Empresa;
use App\Models\Economia\EstudioInversion;
use App\Models\Economia\AlternativaInversion;
use App\Services\Economia\GeneradorFlujosService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EconomiaSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {

            $empresa = Empresa::where(
                'nit',
                '1123-220994-101-5'
            )->firstOrFail();

            $estudio = EstudioInversion::firstOrCreate(
                [
                    'empresa_id' => $empresa->id,
                    'codigo' => 'EST-001',
                ],
                [
                    'nombre' => 'Evaluación de inversión en transporte terrestre',
                    'descripcion' => 'Comparación económica entre adquirir un vehículo propio y contratar transporte externo.',
                    'objetivo' => 'Determinar la alternativa de menor costo económico para Ocean Express.',
                    'fecha_estudio' => '2026-11-22',
                    'horizonte_anios' => 4,
                    'tasa_descuento' => 15,
                    'tasa_impuesto' => 25,
                    'tasa_inflacion' => 0,
                    'moneda' => 'USD',
                    'estado' => 'en_evaluacion',
                    'supuestos' => '48 viajes anuales. Costos constantes. Servicios equivalentes. Sin ingresos diferenciales.',
                    'observaciones' => 'Evaluación académica basada en estimaciones. El análisis fiscal supone suficiente renta gravable.',
                ]
            );

            $vehiculo = AlternativaInversion::firstOrCreate(
                [
                    'estudio_inversion_id' => $estudio->id,
                    'codigo' => 'ALT-001',
                ],
                [
                    'nombre' => 'Vehículo propio',
                    'descripcion' => 'Adquisición de vehículo utilitario usado para transporte de encomiendas.',
                    'tipo' => 'compra_activo',
                    'inversion_inicial' => 9600,
                    'costo_operativo_anual' => 1860,
                    'ingreso_anual_estimado' => 0,
                    'valor_residual' => 1600,
                    'vida_util_anios' => 4,
                    'metodo_depreciacion' => 'linea_recta',
                    'clasificacion_datos' => 'estimado',
                    'justificacion' => 'Inversión estimada de USD 9600. Costo anual de 48 viajes a USD 30 más USD 420 de seguro y refrenda. Valor residual estimado de USD 1600.',
                    'activa' => true,
                ]
            );

            $transporte = AlternativaInversion::firstOrCreate(
                [
                    'estudio_inversion_id' => $estudio->id,
                    'codigo' => 'ALT-002',
                ],
                [
                    'nombre' => 'Transporte subcontratado',
                    'descripcion' => 'Contratación de transporte externo para el traslado de encomiendas.',
                    'tipo' => 'contratacion_servicio',
                    'inversion_inicial' => 0,
                    'costo_operativo_anual' => 3600,
                    'ingreso_anual_estimado' => 0,
                    'valor_residual' => 0,
                    'vida_util_anios' => null,
                    'metodo_depreciacion' => 'no_aplica',
                    'clasificacion_datos' => 'estimado',
                    'justificacion' => 'Costo estimado de 48 viajes anuales a USD 75 por viaje.',
                    'activa' => true,
                ]
            );

            $generador = app(GeneradorFlujosService::class);

            foreach ([$vehiculo, $transporte] as $alternativa) {

                if (!$alternativa->flujosEfectivo()->exists()) {
                    $generador->generar($alternativa);
                }
            }
        });

        $this->command->info(
            'Datos del modulo economico cargados correctamente.'
        );
    }
}
