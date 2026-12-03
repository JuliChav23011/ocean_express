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
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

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

        if ($request->session()->has('contabilidad_periodo_id')) {
            $sesion = (clone $query)->find($request->session()->get('contabilidad_periodo_id'));
            if ($sesion) {
                return $sesion;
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
                ->where('asientos_contables.tipo', '!=', 'cierre')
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

    /** Evita alterar asientos vinculados a períodos cerrados o inexistentes. */
    private function verificarAsientosEditables(int $empresaId, string $numero): void
    {
        $asientos = AsientoContable::where('empresa_id', $empresaId)
            ->where('numero_asiento', $numero)
            ->lockForUpdate()
            ->get();

        foreach ($asientos as $asiento) {
            $periodo = PeriodoContable::find($asiento->periodo_contable_id);
            if (!$periodo || $periodo->estado !== 'abierto') {
                throw new \RuntimeException('Existe un asiento de esta operación en un período no abierto. No se modificó nada.');
            }
        }
    }

    /** Crea o reemplaza el asiento de ingreso; monto cero significa sin asiento. */
    private function sincronizarAsientoOrden(OrdenServicio $orden, PeriodoContable $periodo): void
    {
        $numero = 'OS-' . $orden->id;
        $this->verificarAsientosEditables($orden->empresa_id, $numero);

        $asientos = AsientoContable::where('empresa_id', $orden->empresa_id)
            ->where('numero_asiento', $numero)
            ->lockForUpdate()
            ->get();

        if ($asientos->count() > 1) {
            throw new \RuntimeException('Hay asientos duplicados para esta orden. Requiere revisión contable.');
        }

        $asiento = $asientos->first();
        $ingreso = round((float) $orden->ingreso_total, 2);

        if ($ingreso <= 0) {
            if ($asiento) {
                $asiento->delete();
            }
            return;
        }

        $caja = $this->resolverCuentaContable($orden->empresa_id, '1101-01', '1101');
        $ingresos = $this->resolverCuentaContable($orden->empresa_id, '4101-04', '4101');
        if (!$caja || !$ingresos) {
            throw new \RuntimeException('Faltan las cuentas contables de caja o ingresos.');
        }

        $datos = [
            'empresa_id' => $orden->empresa_id,
            'periodo_contable_id' => $periodo->id,
            'numero_asiento' => $numero,
            'fecha' => $orden->fecha,
            'concepto' => "Ingreso por Orden de Servicio {$orden->numero_orden} - {$orden->cliente}",
            'tipo' => 'normal',
            'estado' => 'contabilizado',
            'referencia_documento' => $orden->numero_orden,
        ];

        if ($asiento) {
            $asiento->update($datos);
            $asiento->detalles()->delete();
        } else {
            $asiento = AsientoContable::create($datos);
        }

        $asiento->detalles()->createMany([
            [
                'cuenta_contable_id' => $caja->id,
                'descripcion' => "Cobro orden {$orden->numero_orden}",
                'debe' => $ingreso,
                'haber' => 0,
            ],
            [
                'cuenta_contable_id' => $ingresos->id,
                'descripcion' => "Servicio logístico {$orden->numero_orden} ({$orden->cliente})",
                'debe' => 0,
                'haber' => $ingreso,
            ],
        ]);
    }

    private function errorContable(\Throwable $e)
    {
        if (!($e instanceof \RuntimeException)) {
            Log::error('Error en módulo Costos', ['exception' => $e]);
        }

        return back()->withInput()->withErrors([
            'contabilidad' => $e instanceof \RuntimeException
                ? $e->getMessage()
                : 'No se pudo completar la operación. Revisá el registro de errores de Laravel.',
        ]);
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
            ->when($empresa, fn ($q) => $q->where('empresa_id', $empresa->id))
            ->orderByDesc('fecha')
            ->orderByDesc('id');

        if ($periodoActivo) {
            $ordenesQuery->whereBetween('fecha', [
                $periodoActivo->fecha_inicio->toDateString(),
                $periodoActivo->fecha_fin->toDateString(),
            ]);
        }

        if (!$periodoActivo) {
            $ordenesQuery->whereRaw('1 = 0');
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

    private function mensajesValidacion(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'string' => 'El campo :attribute debe contener texto.',
            'date' => 'Ingresá una fecha válida.',
            'numeric' => 'El campo :attribute debe ser un número válido.',
            'integer' => 'El campo :attribute debe ser un número entero.',
            'min' => 'El campo :attribute no puede ser negativo.',
            'max.string' => 'El campo :attribute no puede superar :max caracteres.',
            'decimal' => 'El campo :attribute debe tener como máximo dos decimales.',
            'in' => 'El valor seleccionado para :attribute no es válido.',
            'unique' => 'El valor de :attribute ya está registrado.',
            'exists' => 'La evidencia seleccionada no existe.',
        ];
    }

    private function atributosValidacion(): array
    {
        return [
            'numero_orden' => 'número de orden',
            'fecha' => 'fecha',
            'cliente' => 'cliente',
            'descripcion' => 'descripción',
            'ingreso_total' => 'ingreso total',
            'estado' => 'estado',
            'concepto' => 'concepto',
            'categoria' => 'categoría',
            'clasificacion' => 'clasificación',
            'monto' => 'monto',
            'evidencia_id' => 'evidencia',
        ];
    }

    public function storeOrden(Request $request)
    {
        $empresaId = Empresa::first()?->id;
        if (!$empresaId) {
            return back()->withInput()->withErrors(['empresa' => 'No existe una empresa configurada.']);
        }

        $data = $request->validate([
            'numero_orden' => [
                'required',
                'string',
                'max:30',
                Rule::unique('ordenes_servicio', 'numero_orden')->where('empresa_id', $empresaId),
            ],
            'fecha' => 'required|date',
            'cliente' => 'required|string|max:255',
            'descripcion' => 'required|string|max:2000',
            'ingreso_total' => 'required|numeric|min:0|decimal:0,2',
            'estado' => 'required|in:pendiente,en_proceso,finalizada,cancelada',
        ], $this->mensajesValidacion(), $this->atributosValidacion());

        $periodo = $this->buscarPeriodoPorFecha($data['fecha'], $empresaId);
        if (!$periodo || $periodo->estado !== 'abierto') {
            return back()->withInput()->withErrors([
                'fecha' => 'La fecha debe pertenecer a un período contable abierto.',
            ]);
        }

        $data['empresa_id'] = $empresaId;

        try {
            DB::transaction(function () use ($data, $periodo) {
                $orden = OrdenServicio::create($data);
                $this->sincronizarAsientoOrden($orden, $periodo);
            });
        } catch (\Throwable $e) {
            return $this->errorContable($e);
        }

        return redirect()->route('costos.index', ['tab' => 'ordenes', 'periodo_id' => $periodo->id])
            ->with('success', 'Orden registrada y asiento de ingreso sincronizado, cuando corresponde.');
    }

    public function updateOrden(Request $request, OrdenServicio $orden)
    {
        $periodoActual = $this->buscarPeriodoPorFecha($orden->fecha, $orden->empresa_id);
        if (!$periodoActual || $periodoActual->estado !== 'abierto') {
            return back()->withErrors(['fecha' => 'El período actual no está abierto.']);
        }

        $data = $request->validate([
            'numero_orden' => [
                'required',
                'string',
                'max:30',
                Rule::unique('ordenes_servicio', 'numero_orden')
                    ->where('empresa_id', $orden->empresa_id)
                    ->ignore($orden->id),
            ],
            'fecha' => 'required|date',
            'cliente' => 'required|string|max:255',
            'descripcion' => 'required|string|max:2000',
            'ingreso_total' => 'required|numeric|min:0|decimal:0,2',
            'estado' => 'required|in:pendiente,en_proceso,finalizada,cancelada',
        ], $this->mensajesValidacion(), $this->atributosValidacion());

        $nuevoPeriodo = $this->buscarPeriodoPorFecha($data['fecha'], $orden->empresa_id);
        if (!$nuevoPeriodo || $nuevoPeriodo->estado !== 'abierto') {
            return back()->withInput()->withErrors(['fecha' => 'La nueva fecha debe pertenecer a un período abierto.']);
        }

        if ($periodoActual->id !== $nuevoPeriodo->id && $orden->costos()->exists()) {
            return back()->withInput()->withErrors([
                'fecha' => 'No se puede trasladar a otro período una orden que tiene costos asociados.',
            ]);
        }

        try {
            DB::transaction(function () use ($orden, $data, $nuevoPeriodo) {
                $orden->update($data);
                $this->sincronizarAsientoOrden($orden, $nuevoPeriodo);
            });
        } catch (\Throwable $e) {
            return $this->errorContable($e);
        }

        return redirect()->route('costos.index', ['tab' => 'ordenes', 'periodo_id' => $nuevoPeriodo->id])
            ->with('success', 'Orden y asiento de ingreso sincronizados correctamente.');
    }

    public function destroyOrden(OrdenServicio $orden)
    {
        $periodo = $this->buscarPeriodoPorFecha($orden->fecha, $orden->empresa_id);
        if (!$periodo || $periodo->estado !== 'abierto') {
            return back()->withErrors(['fecha' => 'No se puede eliminar una orden fuera de un período abierto.']);
        }

        if ($orden->costos()->exists()) {
            return back()->withErrors(['orden' => 'La orden tiene costos. Revisalos antes de eliminarla.']);
        }

        try {
            DB::transaction(function () use ($orden) {
                $numero = 'OS-' . $orden->id;
                $this->verificarAsientosEditables($orden->empresa_id, $numero);
                AsientoContable::where('empresa_id', $orden->empresa_id)
                    ->where('numero_asiento', $numero)
                    ->delete();
                $orden->delete();
            });
        } catch (\Throwable $e) {
            return $this->errorContable($e);
        }

        return redirect()->route('costos.index', ['tab' => 'ordenes', 'periodo_id' => $periodo->id])
            ->with('success', 'Orden y asiento de ingreso eliminados.');
    }

    public function hojaCostos(Request $request, OrdenServicio $orden)
    {
        $orden->load('costos');
        $periodoOrden = $this->buscarPeriodoPorFecha($orden->fecha, $orden->empresa_id);
        $periodoCerrado = !$periodoOrden || $periodoOrden->estado !== 'abierto';

        $evidencias = DB::table('evidencias')->get()->keyBy('id');
        $evidenciasList = DB::table('evidencias')->select('id', 'codigo', 'titulo')->get();

        $totalOrdenesPeriodo = $periodoOrden
            ? OrdenServicio::where('empresa_id', $orden->empresa_id)->whereBetween('fecha', [
                $periodoOrden->fecha_inicio->toDateString(),
                $periodoOrden->fecha_fin->toDateString(),
            ])->count()
            : OrdenServicio::where('empresa_id', $orden->empresa_id)->count();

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
        if (!$periodo || $periodo->estado !== 'abierto') {
            return back()->withErrors([
                'fecha' => 'No se pueden asignar costos a una orden de un período contable cerrado.',
            ]);
        }

        $data = $request->validate([
            'fecha' => 'required|date',
            'concepto' => 'required|string|max:150',
            'categoria' => 'required|in:combustible,mano_obra,transporte_externo,mantenimiento,peajes,otros',
            'clasificacion' => 'required|in:directo,indirecto',
            'monto' => 'required|numeric|min:0|decimal:0,2',
            'evidencia_id' => 'nullable|integer|exists:evidencias,id',
            'descripcion' => 'nullable|string',
        ], $this->mensajesValidacion(), $this->atributosValidacion());

        $periodoFechaCosto = $this->buscarPeriodoPorFecha(
            $data['fecha'],
            $orden->empresa_id
        );

        if (!$periodoFechaCosto || $periodoFechaCosto->estado !== 'abierto') {
            return back()->withInput()->withErrors([
                'fecha' => 'La fecha del costo debe pertenecer a un período contable abierto.',
            ]);
        }

        if ($periodoFechaCosto->id !== $periodo->id) {
            return back()->withInput()->withErrors([
                'fecha' => 'La fecha del costo debe pertenecer al mismo período contable de la orden.',
            ]);
        }

        $data['orden_servicio_id'] = $orden->id;

        try {
            DB::transaction(function () use ($data, $orden, $periodo) {
                $costo = CostoServicio::create($data);

                if ($costo->clasificacion === 'directo' && (float) $costo->monto > 0) {
                    $codigoCuentaCosto = $this->mapearCuentaPorCategoria($costo->categoria);
                    $cuentaCosto = $this->resolverCuentaContable($orden->empresa_id, $codigoCuentaCosto, '5101');
                    $cuentaCaja = $this->resolverCuentaContable($orden->empresa_id, '1101-01', '1101');

                    if (!$cuentaCosto || !$cuentaCaja) {
                        throw new \RuntimeException('Faltan las cuentas contables para registrar el costo directo.');
                    }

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
            });
        } catch (\Throwable $e) {
            return $this->errorContable($e);
        }

        return redirect()->route('costos.ordenes.hoja', $orden)
            ->with('success', $data['clasificacion'] === 'directo' && (float) $data['monto'] > 0
                ? 'Costo directo registrado y contabilizado.'
                : 'Costo registrado. No se generó asiento automático para este costo.');
    }

    public function destroyCosto(CostoServicio $costo)
    {
        $orden = $costo->ordenServicio;
        if (!$orden) {
            return back()->withErrors(['orden' => 'No se encontró la orden asociada al costo.']);
        }

        $periodoOrden = $this->buscarPeriodoPorFecha($orden->fecha, $orden->empresa_id);
        $periodoCosto = $this->buscarPeriodoPorFecha($costo->fecha, $orden->empresa_id);
        if (!$periodoOrden || $periodoOrden->estado !== 'abierto'
            || !$periodoCosto || $periodoCosto->estado !== 'abierto') {
            return back()->withErrors(['fecha' => 'No se puede eliminar un costo de un período no abierto.']);
        }

        try {
            DB::transaction(function () use ($costo, $orden) {
                $numero = 'CS-' . $costo->id;
                $this->verificarAsientosEditables($orden->empresa_id, $numero);
                AsientoContable::where('empresa_id', $orden->empresa_id)
                    ->where('numero_asiento', $numero)
                    ->delete();
                $costo->delete();
            });
        } catch (\Throwable $e) {
            return $this->errorContable($e);
        }

        return redirect()->route('costos.ordenes.hoja', $orden->id)
            ->with('success', 'Costo y su asiento asociado eliminados, cuando existía.');
    }
}