<?php

namespace App\Http\Controllers\Costos;

use App\Http\Controllers\Controller;
use App\Models\Administracion\Evidencia;
use App\Models\Contabilidad\AsientoContable;
use App\Models\Contabilidad\CuentaContable;
use App\Models\Contabilidad\DetalleAsiento;
use App\Models\Contabilidad\PeriodoContable;
use App\Models\Costos\CostoServicio;
use App\Models\Costos\OrdenServicio;
use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CostosController extends Controller
{
    private function obtenerPeriodoSeleccionado(Request $request, ?int $empresaId = null): ?PeriodoContable
    {
        $query = PeriodoContable::query();
        if ($empresaId) {
            $query->where('empresa_id', $empresaId);
        }

        if ($request->filled('periodo_id')) {
            $seleccionado = (clone $query)->find($request->integer('periodo_id'));
            if ($seleccionado) {
                return $seleccionado;
            }
        }

        return (clone $query)->where('estado', 'abierto')->orderByDesc('fecha_inicio')->first()
            ?? (clone $query)->orderByDesc('fecha_inicio')->first();
    }

    private function buscarPeriodoPorFecha($fecha, ?int $empresaId = null): ?PeriodoContable
    {
        $query = PeriodoContable::whereDate('fecha_inicio', '<=', $fecha)
            ->whereDate('fecha_fin', '>=', $fecha);

        if ($empresaId) {
            $query->where('empresa_id', $empresaId);
        }

        return $query->first();
    }

    private function calcularDatosCisReales(?PeriodoContable $periodo, int $cantidadOrdenes): array
    {
        $desgloseCuentas = collect();
        $totalIndirectosReales = 0.0;

        if ($periodo) {
            $movimientos = DetalleAsiento::select(
                    'cuentas_contables.codigo',
                    'cuentas_contables.nombre',
                    DB::raw('SUM(detalles_asientos.debe - detalles_asientos.haber) as saldo')
                )
                ->join('asientos_contables', 'asientos_contables.id', '=', 'detalles_asientos.asiento_contable_id')
                ->join('cuentas_contables', 'cuentas_contables.id', '=', 'detalles_asientos.cuenta_contable_id')
                ->where('asientos_contables.periodo_contable_id', $periodo->id)
                ->where('asientos_contables.estado', 'contabilizado')
                ->where('cuentas_contables.codigo', 'like', '61%')
                ->groupBy('cuentas_contables.codigo', 'cuentas_contables.nombre')
                ->orderBy('cuentas_contables.codigo')
                ->get();

            $desgloseCuentas = $movimientos->filter(fn ($m) => (float) $m->saldo > 0)->values();
            $totalIndirectosReales = round((float) $desgloseCuentas->sum('saldo'), 2);
        }

        $volumenBase = max($cantidadOrdenes, 25);
        $adicionalesAltA = 235.00;

        $tasaCisAltB = round($totalIndirectosReales / $volumenBase, 2);
        $tasaCisAltA = round(($totalIndirectosReales + $adicionalesAltA) / $volumenBase, 2);

        return [
            'desglose' => $desgloseCuentas,
            'fijos_reales' => $totalIndirectosReales,
            'adicionales_alt_a' => $adicionalesAltA,
            'volumen' => $volumenBase,
            'tasa_alt_b' => $tasaCisAltB,
            'tasa_alt_a' => $tasaCisAltA,
        ];
    }

    private function resolverCuentaContable(int $empresaId, string $codigoPreferido, string $prefijoFallback): ?CuentaContable
    {
        return CuentaContable::where('empresa_id', $empresaId)
            ->where('codigo', $codigoPreferido)
            ->first()
            ?? CuentaContable::where('empresa_id', $empresaId)
                ->where('codigo', 'like', $prefijoFallback . '-%')
                ->orderBy('codigo')
                ->first();
    }

    private function mapearCuentaPorCategoria(string $categoria): string
    {
        return match ($categoria) {
            'transporte_externo' => '5101-01',
            'mano_obra'          => '5101-02',
            'combustible',
            'peajes',
            'mantenimiento'      => '5101-03',
            default              => '5101-04',
        };
    }

    public function index(Request $request)
    {
        $empresa = Empresa::first();
        $tab = $request->get('tab', 'resumen');

        $periodos = PeriodoContable::when($empresa, fn ($q) => $q->where('empresa_id', $empresa->id))
            ->orderByDesc('fecha_inicio')
            ->get();

        $periodoActivo = $this->obtenerPeriodoSeleccionado($request, $empresa?->id);

        $ordenesQuery = OrdenServicio::with('costos')
            ->orderByDesc('fecha')
            ->orderByDesc('id');

        if ($periodoActivo) {
            $ordenesQuery->whereBetween('fecha', [
                $periodoActivo->fecha_inicio->toDateString(),
                $periodoActivo->fecha_fin->toDateString(),
            ]);
        }

        $ordenes = $ordenesQuery->get();
        $evidencias = DB::table('evidencias')->select('id', 'codigo', 'titulo')->get();

        $datosCis = $this->calcularDatosCisReales($periodoActivo, $ordenes->count());
        $tasaCisAltB = $datosCis['tasa_alt_b'];
        $tasaCisAltA = $datosCis['tasa_alt_a'];

        $otrosCostosDirectosMes = round((float) $ordenes->sum(
            fn ($o) => $o->costos->where('clasificacion', 'directo')->sum('monto')
        ), 2);

        $viajesMes = 4;
        $costoVariableViajeAltA = 30.00;
        $costoVariableViajeAltB = 75.00;

        $comparativa = [
            'alt_a' => [
                'fijos_base' => $datosCis['fijos_reales'],
                'fijos_adicionales' => $datosCis['adicionales_alt_a'],
                'fijos_totales' => $datosCis['fijos_reales'] + $datosCis['adicionales_alt_a'],
                'tasa_cis' => $tasaCisAltA,
                'variable_viaje' => $costoVariableViajeAltA,
                'var_transporte' => $viajesMes * $costoVariableViajeAltA,
                'otros_directos' => $otrosCostosDirectosMes,
                'total_mensual' => ($datosCis['fijos_reales'] + $datosCis['adicionales_alt_a']) + ($viajesMes * $costoVariableViajeAltA) + $otrosCostosDirectosMes,
            ],
            'alt_b' => [
                'fijos_base' => $datosCis['fijos_reales'],
                'fijos_adicionales' => 0.00,
                'fijos_totales' => $datosCis['fijos_reales'],
                'tasa_cis' => $tasaCisAltB,
                'variable_viaje' => $costoVariableViajeAltB,
                'var_transporte' => $viajesMes * $costoVariableViajeAltB,
                'otros_directos' => $otrosCostosDirectosMes,
                'total_mensual' => $datosCis['fijos_reales'] + ($viajesMes * $costoVariableViajeAltB) + $otrosCostosDirectosMes,
            ],
            'punto_equilibrio' => round($datosCis['adicionales_alt_a'] / ($costoVariableViajeAltB - $costoVariableViajeAltA), 2),
            'volumen_servicios' => $datosCis['volumen'],
            'viajes_mes' => $viajesMes,
        ];

        return view('costos.index', compact(
            'empresa',
            'periodos',
            'periodoActivo',
            'tab',
            'ordenes',
            'evidencias',
            'datosCis',
            'tasaCisAltB',
            'tasaCisAltA',
            'comparativa'
        ));
    }

    public function storeOrden(Request $request)
    {
        $data = $request->validate([
            'numero_orden' => 'required|string|max:30',
            'fecha' => 'required|date',
            'cliente' => 'required|string|max:255',
            'descripcion' => 'nullable|string',
            'ingreso_total' => 'required|numeric|min:0',
            'estado' => 'required|string|max:255',
        ]);

        $empresaId = Empresa::first()?->id ?? 1;
        $periodo = $this->buscarPeriodoPorFecha($data['fecha'], $empresaId);

        if (!$periodo) {
            return back()->withInput()->withErrors([
                'fecha' => 'No existe un período contable creado en Contabilidad para la fecha seleccionada.',
            ]);
        }

        if ($periodo->estado === 'cerrado') {
            return back()->withInput()->withErrors([
                'fecha' => "El período {$periodo->nombre} ya está cerrado y no admite nuevas órdenes.",
            ]);
        }

        $data['empresa_id'] = $empresaId;

        DB::transaction(function () use ($data, $empresaId, $periodo) {
            $orden = OrdenServicio::create($data);

            if ((float) $orden->ingreso_total > 0) {
                $cuentaCaja = $this->resolverCuentaContable($empresaId, '1101-01', '1101');
                $cuentaIngreso = $this->resolverCuentaContable($empresaId, '4101-04', '4101');

                if ($cuentaCaja && $cuentaIngreso) {
                    $asiento = AsientoContable::create([
                        'empresa_id' => $empresaId,
                        'periodo_contable_id' => $periodo->id,
                        'numero_asiento' => 'OS-' . $orden->id,
                        'fecha' => $orden->fecha,
                        'concepto' => "Ingreso por Orden de Servicio {$orden->numero_orden} - {$orden->cliente}",
                        'tipo' => 'normal',
                        'estado' => 'contabilizado',
                        'referencia_documento' => $orden->numero_orden,
                    ]);

                    $asiento->detalles()->createMany([
                        [
                            'cuenta_contable_id' => $cuentaCaja->id,
                            'descripcion' => "Cobro orden {$orden->numero_orden}",
                            'debe' => $orden->ingreso_total,
                            'haber' => 0,
                        ],
                        [
                            'cuenta_contable_id' => $cuentaIngreso->id,
                            'descripcion' => "Servicio logístico {$orden->numero_orden} ({$orden->cliente})",
                            'debe' => 0,
                            'haber' => $orden->ingreso_total,
                        ],
                    ]);
                }
            }
        });

        return redirect()->route('costos.index', ['tab' => 'ordenes', 'periodo_id' => $periodo->id])
            ->with('success', 'Orden registrada y contabilizada en el Libro Diario.');
    }

    public function updateOrden(Request $request, OrdenServicio $orden)
    {
        $periodoActual = $this->buscarPeriodoPorFecha($orden->fecha, $orden->empresa_id);
        if ($periodoActual && $periodoActual->estado === 'cerrado') {
            return back()->withErrors([
                'estado' => 'El período contable de esta orden está cerrado y no permite ediciones.',
            ]);
        }

        $data = $request->validate([
            'numero_orden' => 'required|string|max:30',
            'fecha' => 'required|date',
            'cliente' => 'required|string|max:255',
            'descripcion' => 'nullable|string',
            'ingreso_total' => 'required|numeric|min:0',
            'estado' => 'required|string|max:255',
        ]);

        $nuevoPeriodo = $this->buscarPeriodoPorFecha($data['fecha'], $orden->empresa_id);
        if (!$nuevoPeriodo || $nuevoPeriodo->estado === 'cerrado') {
            return back()->withInput()->withErrors([
                'fecha' => 'La fecha seleccionada no pertenece a un período contable abierto.',
            ]);
        }

        DB::transaction(function () use ($orden, $data, $nuevoPeriodo) {
            $orden->update($data);

            $asiento = AsientoContable::where('empresa_id', $orden->empresa_id)
                ->where('numero_asiento', 'OS-' . $orden->id)
                ->first();

            if ($asiento) {
                $asiento->update([
                    'periodo_contable_id' => $nuevoPeriodo->id,
                    'fecha' => $orden->fecha,
                    'concepto' => "Ingreso por Orden de Servicio {$orden->numero_orden} - {$orden->cliente}",
                    'referencia_documento' => $orden->numero_orden,
                ]);
                $asiento->detalles()->where('debe', '>', 0)->update(['debe' => $orden->ingreso_total]);
                $asiento->detalles()->where('haber', '>', 0)->update(['haber' => $orden->ingreso_total]);
            }
        });

        return redirect()->route('costos.index', ['tab' => 'ordenes', 'periodo_id' => $nuevoPeriodo->id])
            ->with('success', 'Orden de servicio y su asiento contable actualizados.');
    }

    public function destroyOrden(OrdenServicio $orden)
    {
        $periodo = $this->buscarPeriodoPorFecha($orden->fecha, $orden->empresa_id);
        if ($periodo && $periodo->estado === 'cerrado') {
            return back()->withErrors([
                'estado' => 'No se puede eliminar una orden de un período contable cerrado.',
            ]);
        }

        DB::transaction(function () use ($orden) {
            $numerosAsiento = ['OS-' . $orden->id];
            foreach ($orden->costos as $costo) {
                $numerosAsiento[] = 'CS-' . $costo->id;
            }

            AsientoContable::where('empresa_id', $orden->empresa_id)
                ->whereIn('numero_asiento', $numerosAsiento)
                ->delete();

            $orden->delete();
        });

        return redirect()->route('costos.index', ['tab' => 'ordenes', 'periodo_id' => $periodo?->id])
            ->with('success', 'Orden de servicio y sus registros contables eliminados.');
    }

    public function hojaCostos(Request $request, OrdenServicio $orden)
    {
        $orden->load('costos');
        $periodoOrden = $this->buscarPeriodoPorFecha($orden->fecha, $orden->empresa_id);
        $periodoCerrado = !$periodoOrden || $periodoOrden->estado === 'cerrado';

        $evidencias = DB::table('evidencias')->get()->keyBy('id');
        $evidenciasList = DB::table('evidencias')->select('id', 'codigo', 'titulo')->get();

        $totalOrdenesPeriodo = $periodoOrden
            ? OrdenServicio::whereBetween('fecha', [
                $periodoOrden->fecha_inicio->toDateString(),
                $periodoOrden->fecha_fin->toDateString(),
            ])->count()
            : OrdenServicio::count();

        $datosCis = $this->calcularDatosCisReales($periodoOrden, $totalOrdenesPeriodo);
        $escenario = $request->get('escenario', 'alt_b');
        $tasaCisAplicada = $escenario === 'alt_a' ? $datosCis['tasa_alt_a'] : $datosCis['tasa_alt_b'];

        $subtotalDirectos = (float) $orden->costos
            ->where('clasificacion', 'directo')
            ->sum('monto');

        $costoTotalServicio = $subtotalDirectos + $tasaCisAplicada;
        $utilidadNeta = (float) $orden->ingreso_total - $costoTotalServicio;

        return view('costos.hoja', compact(
            'orden',
            'periodoOrden',
            'periodoCerrado',
            'evidencias',
            'evidenciasList',
            'escenario',
            'datosCis',
            'tasaCisAplicada',
            'subtotalDirectos',
            'costoTotalServicio',
            'utilidadNeta'
        ));
    }

    public function storeCosto(Request $request, OrdenServicio $orden)
    {
        $periodo = $this->buscarPeriodoPorFecha($orden->fecha, $orden->empresa_id);
        if (!$periodo || $periodo->estado === 'cerrado') {
            return back()->withErrors([
                'fecha' => 'No se pueden asignar costos a una orden de un período contable cerrado.',
            ]);
        }

        $data = $request->validate([
            'fecha' => 'required|date',
            'concepto' => 'required|string|max:150',
            'categoria' => 'required|string|max:255',
            'clasificacion' => 'required|in:directo,indirecto',
            'monto' => 'required|numeric|min:0',
            'evidencia_id' => 'nullable|integer|exists:evidencias,id',
            'descripcion' => 'nullable|string',
        ]);

        $data['orden_servicio_id'] = $orden->id;

        DB::transaction(function () use ($data, $orden, $periodo) {
            $costo = CostoServicio::create($data);

            if ($costo->clasificacion === 'directo' && (float) $costo->monto > 0) {
                $codigoCuentaCosto = $this->mapearCuentaPorCategoria($costo->categoria);
                $cuentaCosto = $this->resolverCuentaContable($orden->empresa_id, $codigoCuentaCosto, '5101');
                $cuentaCaja = $this->resolverCuentaContable($orden->empresa_id, '1101-01', '1101');

                if ($cuentaCosto && $cuentaCaja) {
                    $evidenciaCodigo = $costo->evidencia_id
                        ? Evidencia::find($costo->evidencia_id)?->codigo
                        : $orden->numero_orden;

                    $asiento = AsientoContable::create([
                        'empresa_id' => $orden->empresa_id,
                        'periodo_contable_id' => $periodo->id,
                        'numero_asiento' => 'CS-' . $costo->id,
                        'fecha' => $costo->fecha,
                        'concepto' => "Costo directo ({$orden->numero_orden}): {$costo->concepto}",
                        'tipo' => 'normal',
                        'estado' => 'contabilizado',
                        'referencia_documento' => $evidenciaCodigo ?? $orden->numero_orden,
                    ]);

                    $asiento->detalles()->createMany([
                        [
                            'cuenta_contable_id' => $cuentaCosto->id,
                            'descripcion' => "{$costo->concepto} - Orden {$orden->numero_orden}",
                            'debe' => $costo->monto,
                            'haber' => 0,
                        ],
                        [
                            'cuenta_contable_id' => $cuentaCaja->id,
                            'descripcion' => "Pago costo directo orden {$orden->numero_orden}",
                            'debe' => 0,
                            'haber' => $costo->monto,
                        ],
                    ]);
                }
            }
        });

        return redirect()->route('costos.ordenes.hoja', $orden)
            ->with('success', 'Costo asignado y contabilizado en el Libro Diario.');
    }

    public function destroyCosto(CostoServicio $costo)
    {
        $orden = $costo->ordenServicio;
        $periodo = $orden ? $this->buscarPeriodoPorFecha($orden->fecha, $orden->empresa_id) : null;

        if ($periodo && $periodo->estado === 'cerrado') {
            return back()->withErrors([
                'fecha' => 'No se pueden eliminar costos de un período contable cerrado.',
            ]);
        }

        $ordenId = $costo->orden_servicio_id;

        DB::transaction(function () use ($costo, $orden) {
            if ($orden) {
                AsientoContable::where('empresa_id', $orden->empresa_id)
                    ->where('numero_asiento', 'CS-' . $costo->id)
                    ->delete();
            }
            $costo->delete();
        });

        return redirect()->route('costos.ordenes.hoja', $ordenId)
            ->with('success', 'Costo eliminado de la orden y del Libro Diario.');
    }
}