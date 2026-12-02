<?php

namespace Database\Seeders;

use App\Models\Contabilidad\AsientoContable;
use App\Models\Contabilidad\CuentaContable;
use App\Models\Contabilidad\PeriodoContable;
use App\Models\Costos\CostoServicio;
use App\Models\Costos\OrdenServicio;
use App\Models\Empresa;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CostosNoviembreSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $empresa = Empresa::first();
            if (!$empresa) {
                return;
            }

            // 1. Obtener o crear el período Noviembre 2026 (separado de Septiembre 2026)
            $periodo = PeriodoContable::firstOrCreate(
                [
                    'empresa_id' => $empresa->id,
                    'nombre' => 'Noviembre 2026',
                ],
                [
                    'fecha_inicio' => '2026-11-01',
                    'fecha_fin' => '2026-11-30',
                    'estado' => 'abierto',
                ]
            );

            // Cuentas contables reales del catálogo de Ocean Express
            $ctaCaja = CuentaContable::where('empresa_id', $empresa->id)->where('codigo', '1101-01')->first();
            $ctaIngreso = CuentaContable::where('empresa_id', $empresa->id)->where('codigo', '4101-04')->first();
            $ctaPasajes = CuentaContable::where('empresa_id', $empresa->id)->where('codigo', '5101-01')->first();
            $ctaAduana = CuentaContable::where('empresa_id', $empresa->id)->where('codigo', '5101-02')->first();
            $ctaTransporte = CuentaContable::where('empresa_id', $empresa->id)->where('codigo', '5101-03')->first();
            $ctaEmpaque = CuentaContable::where('empresa_id', $empresa->id)->where('codigo', '5101-04')->first();

            
            $ordenesData = [
                [
                    'numero_orden' => 'OS-2026-101',
                    'fecha' => '2026-11-26',
                    'cliente' => 'Elsa López',
                    'descripcion' => 'Ruta Nacional · 9 lbs ($72.00) + $9.00 adicional',
                    'ingreso_total' => 81.00,
                    'estado' => 'finalizada',
                    'costos' => [
                        ['cuenta' => $ctaPasajes, 'categoria' => 'transporte_externo', 'concepto' => 'Flete aéreo 9 lbs EE.UU.-SV', 'monto' => 27.00],
                        ['cuenta' => $ctaTransporte, 'categoria' => 'combustible', 'concepto' => 'Traslado local / envío nacional', 'monto' => 7.50],
                        ['cuenta' => $ctaEmpaque, 'categoria' => 'otros', 'concepto' => 'Bolsa y etiqueta de despacho', 'monto' => 1.50],
                    ],
                ],
                [
                    'numero_orden' => 'OS-2026-102',
                    'fecha' => '2026-11-26',
                    'cliente' => 'Margarita Castillo',
                    'descripcion' => 'Ruta Nacional · 9 lbs ($8.00/lb)',
                    'ingreso_total' => 72.00,
                    'estado' => 'finalizada',
                    'costos' => [
                        ['cuenta' => $ctaPasajes, 'categoria' => 'transporte_externo', 'concepto' => 'Flete aéreo 9 lbs EE.UU.-SV', 'monto' => 27.00],
                        ['cuenta' => $ctaTransporte, 'categoria' => 'combustible', 'concepto' => 'Traslado local / envío nacional', 'monto' => 7.50],
                        ['cuenta' => $ctaEmpaque, 'categoria' => 'otros', 'concepto' => 'Bolsa y etiqueta de despacho', 'monto' => 1.50],
                    ],
                ],
                [
                    'numero_orden' => 'OS-2026-103',
                    'fecha' => '2026-11-26',
                    'cliente' => 'Kressia de Monterrosa',
                    'descripcion' => 'Ruta Nacional · 17 lbs ($136.00) + 2.5 lbs ($20.00)',
                    'ingreso_total' => 156.00,
                    'estado' => 'finalizada',
                    'costos' => [
                        ['cuenta' => $ctaPasajes, 'categoria' => 'transporte_externo', 'concepto' => 'Flete aéreo 19.5 lbs consolidado', 'monto' => 58.50],
                        ['cuenta' => $ctaTransporte, 'categoria' => 'combustible', 'concepto' => 'Traslado Aeropuerto-Usulután-Nacional', 'monto' => 12.00],
                        ['cuenta' => $ctaEmpaque, 'categoria' => 'otros', 'concepto' => 'Caja mediana y cinta de embalaje', 'monto' => 3.00],
                    ],
                ],
                [
                    'numero_orden' => 'OS-2026-104',
                    'fecha' => '2026-11-26',
                    'cliente' => 'Sara Aragón',
                    'descripcion' => 'Ruta Nacional · 13 lbs ($104.00) + $4.00 + $12.00',
                    'ingreso_total' => 120.00,
                    'estado' => 'finalizada',
                    'costos' => [
                        ['cuenta' => $ctaPasajes, 'categoria' => 'transporte_externo', 'concepto' => 'Flete aéreo 13 lbs EE.UU.-SV', 'monto' => 39.00],
                        ['cuenta' => $ctaAduana, 'categoria' => 'mano_obra', 'concepto' => 'Liquidación aduanal de paquete', 'monto' => 12.00],
                        ['cuenta' => $ctaTransporte, 'categoria' => 'combustible', 'concepto' => 'Envío nacional', 'monto' => 7.50],
                    ],
                ],
                [
                    'numero_orden' => 'OS-2026-105',
                    'fecha' => '2026-11-26',
                    'cliente' => 'Guadalupe Ramírez',
                    'descripcion' => 'Ruta Nacional · 4 lbs ($32.00) + $2.75 impuesto',
                    'ingreso_total' => 34.75,
                    'estado' => 'finalizada',
                    'costos' => [
                        ['cuenta' => $ctaPasajes, 'categoria' => 'transporte_externo', 'concepto' => 'Flete aéreo 4 lbs EE.UU.-SV', 'monto' => 12.00],
                        ['cuenta' => $ctaAduana, 'categoria' => 'mano_obra', 'concepto' => 'Impuesto aduanal', 'monto' => 2.75],
                        ['cuenta' => $ctaEmpaque, 'categoria' => 'otros', 'concepto' => 'Bolsa de envío', 'monto' => 1.00],
                    ],
                ],
                [
                    'numero_orden' => 'OS-2026-106',
                    'fecha' => '2026-11-26',
                    'cliente' => 'Soraya Argueta',
                    'descripcion' => 'Ruta San Miguel · 7 lbs ($56.00) + $5.00 envío',
                    'ingreso_total' => 61.00,
                    'estado' => 'finalizada',
                    'costos' => [
                        ['cuenta' => $ctaPasajes, 'categoria' => 'transporte_externo', 'concepto' => 'Flete aéreo 7 lbs EE.UU.-SV', 'monto' => 21.00],
                        ['cuenta' => $ctaTransporte, 'categoria' => 'combustible', 'concepto' => 'Encomienda local a San Miguel', 'monto' => 5.00],
                    ],
                ],
                [
                    'numero_orden' => 'OS-2026-107',
                    'fecha' => '2026-11-26',
                    'cliente' => 'María Cruz',
                    'descripcion' => 'Ruta San Miguel · 2.5 lbs ($8.00/lb)',
                    'ingreso_total' => 20.00,
                    'estado' => 'en_proceso',
                    'costos' => [
                        ['cuenta' => $ctaPasajes, 'categoria' => 'transporte_externo', 'concepto' => 'Flete aéreo 2.5 lbs EE.UU.-SV', 'monto' => 7.50],
                        ['cuenta' => $ctaEmpaque, 'categoria' => 'otros', 'concepto' => 'Bolsa de seguridad', 'monto' => 1.00],
                    ],
                ],
                [
                    'numero_orden' => 'OS-2026-108',
                    'fecha' => '2026-11-26',
                    'cliente' => 'Cindy de Ayala',
                    'descripcion' => 'Agencia Usulután · 2 lbs ($8.00/lb) - Cancelado',
                    'ingreso_total' => 16.00,
                    'estado' => 'finalizada',
                    'costos' => [
                        ['cuenta' => $ctaPasajes, 'categoria' => 'transporte_externo', 'concepto' => 'Flete aéreo 2 lbs EE.UU.-SV', 'monto' => 6.00],
                        ['cuenta' => $ctaEmpaque, 'categoria' => 'otros', 'concepto' => 'Bolsa de empaque', 'monto' => 0.75],
                    ],
                ],
                [
                    'numero_orden' => 'OS-2026-109',
                    'fecha' => '2026-11-26',
                    'cliente' => 'Melany Ramírez',
                    'descripcion' => 'Agencia Usulután · 15 lbs ($120.00) + $4.41 + $10.14',
                    'ingreso_total' => 142.92,
                    'estado' => 'finalizada',
                    'costos' => [
                        ['cuenta' => $ctaPasajes, 'categoria' => 'transporte_externo', 'concepto' => 'Flete aéreo 15 lbs EE.UU.-SV', 'monto' => 45.00],
                        ['cuenta' => $ctaAduana, 'categoria' => 'mano_obra', 'concepto' => 'Impuestos aduanales varios', 'monto' => 14.55],
                        ['cuenta' => $ctaTransporte, 'categoria' => 'combustible', 'concepto' => 'Prorrateo flete Aeropuerto-Usulután', 'monto' => 10.00],
                    ],
                ],
                [
                    'numero_orden' => 'OS-2026-110',
                    'fecha' => '2026-11-26',
                    'cliente' => 'Kenia Muñoz',
                    'descripcion' => 'Agencia Usulután · 2.5 lbs ($20.00) + $11.00 impuesto',
                    'ingreso_total' => 31.00,
                    'estado' => 'pendiente',
                    'costos' => [
                        ['cuenta' => $ctaPasajes, 'categoria' => 'transporte_externo', 'concepto' => 'Flete aéreo 2.5 lbs EE.UU.-SV', 'monto' => 7.50],
                        ['cuenta' => $ctaAduana, 'categoria' => 'mano_obra', 'concepto' => 'Impuesto aduanal', 'monto' => 11.00],
                    ],
                ],
            ];

            foreach ($ordenesData as $item) {
                if (OrdenServicio::where('empresa_id', $empresa->id)->where('numero_orden', $item['numero_orden'])->exists()) {
                    continue;
                }

                // A. Crear Orden de Servicio con las columnas exactas de CostosController
                $orden = OrdenServicio::create([
                    'empresa_id' => $empresa->id,
                    'numero_orden' => $item['numero_orden'],
                    'fecha' => $item['fecha'],
                    'cliente' => $item['cliente'],
                    'descripcion' => $item['descripcion'],
                    'ingreso_total' => $item['ingreso_total'],
                    'estado' => $item['estado'],
                ]);

                // B. Contabilizar ingreso en Libro Diario (igual que storeOrden)
                if ($ctaCaja && $ctaIngreso) {
                    $asientoIngreso = AsientoContable::create([
                        'empresa_id' => $empresa->id,
                        'periodo_contable_id' => $periodo->id,
                        'numero_asiento' => 'OS-' . $orden->id,
                        'fecha' => $orden->fecha,
                        'concepto' => "Ingreso por Orden de Servicio {$orden->numero_orden} - {$orden->cliente}",
                        'tipo' => 'normal',
                        'estado' => 'contabilizado',
                        'referencia_documento' => $orden->numero_orden,
                    ]);

                    $asientoIngreso->detalles()->createMany([
                        [
                            'cuenta_contable_id' => $ctaCaja->id,
                            'descripcion' => "Cobro orden {$orden->numero_orden}",
                            'debe' => $orden->ingreso_total,
                            'haber' => 0,
                        ],
                        [
                            'cuenta_contable_id' => $ctaIngreso->id,
                            'descripcion' => "Servicio logístico {$orden->numero_orden} ({$orden->cliente})",
                            'debe' => 0,
                            'haber' => $orden->ingreso_total,
                        ],
                    ]);
                }

                // C. Registrar Costos Directos y su partida contable (igual que storeCosto)
                foreach ($item['costos'] as $costoData) {
                    $costo = CostoServicio::create([
                        'orden_servicio_id' => $orden->id,
                        'fecha' => $orden->fecha,
                        'concepto' => $costoData['concepto'],
                        'categoria' => $costoData['categoria'],
                        'clasificacion' => 'directo',
                        'monto' => $costoData['monto'],
                        'descripcion' => "Bitácora real 26/11/2026 - {$orden->cliente}",
                    ]);

                    if ($costoData['cuenta'] && $ctaCaja) {
                        $asientoCosto = AsientoContable::create([
                            'empresa_id' => $empresa->id,
                            'periodo_contable_id' => $periodo->id,
                            'numero_asiento' => 'CS-' . $costo->id,
                            'fecha' => $costo->fecha,
                            'concepto' => "Costo directo ({$orden->numero_orden}): {$costo->concepto}",
                            'tipo' => 'normal',
                            'estado' => 'contabilizado',
                            'referencia_documento' => $orden->numero_orden,
                        ]);

                        $asientoCosto->detalles()->createMany([
                            [
                                'cuenta_contable_id' => $costoData['cuenta']->id,
                                'descripcion' => "{$costo->concepto} - Orden {$orden->numero_orden}",
                                'debe' => $costo->monto,
                                'haber' => 0,
                            ],
                            [
                                'cuenta_contable_id' => $ctaCaja->id,
                                'descripcion' => "Pago costo directo orden {$orden->numero_orden}",
                                'debe' => 0,
                                'haber' => $costo->monto,
                            ],
                        ]);
                    }
                }
            }
        });
    }
}