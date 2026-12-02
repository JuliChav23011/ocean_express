<?php

namespace App\Http\Controllers\Contabilidad;

use App\Http\Controllers\Controller;
use App\Models\Contabilidad\AsientoContable;
use App\Models\Contabilidad\CuentaContable;
use App\Models\Contabilidad\DetalleAsiento;
use App\Models\Contabilidad\PeriodoContable;
use App\Models\Empresa;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CierreContableController extends Controller
{
    public function index(Request $request)
    {
        $empresa = Empresa::first();
        $periodos = PeriodoContable::where('empresa_id', $empresa->id)
            ->withCount('asientosContables')
            ->orderByDesc('fecha_inicio')
            ->paginate(15)
            ->withQueryString();

        if ($request->filled('periodo_id')) {
            session(['contabilidad_periodo_id' => $request->integer('periodo_id')]);
        }

        $periodoIdSesion = session('contabilidad_periodo_id');

        $periodoSeleccionado = ($periodoIdSesion
                ? PeriodoContable::where('empresa_id', $empresa->id)->find($periodoIdSesion)
                : null)
            ?? $periodos->firstWhere('estado', 'abierto')
            ?? $periodos->first();

        if ($periodoSeleccionado && !session()->has('contabilidad_periodo_id')) {
            session(['contabilidad_periodo_id' => $periodoSeleccionado->id]);
        }

        $resumen = [
            'borradores' => 0,
            'contabilizados' => 0,
            'ingresos' => 0.0,
            'costos_gastos' => 0.0,
            'utilidad_neta' => 0.0,
        ];

        if ($periodoSeleccionado) {
            $asientosPeriodo = AsientoContable::where('empresa_id', $empresa->id)
                ->where('periodo_contable_id', $periodoSeleccionado->id)
                ->get();

            $resumen['borradores'] = $asientosPeriodo->where('estado', 'borrador')->count();
            $resumen['contabilizados'] = $asientosPeriodo->where('estado', 'contabilizado')->count();

            $detalles = DetalleAsiento::with('cuentaContable')
                ->whereHas('asientoContable', function ($q) use ($empresa, $periodoSeleccionado) {
                    $q->where('empresa_id', $empresa->id)
                      ->where('periodo_contable_id', $periodoSeleccionado->id)
                      ->where('estado', 'contabilizado');
                })
                ->get();

            $ingresos = 0.0;
            $costosGastos = 0.0;

            foreach ($detalles as $det) {
                $cta = $det->cuentaContable;
                if (!$cta) {
                    continue;
                }
                if ($cta->tipo === 'ingreso') {
                    $ingresos += ((float) $det->haber - (float) $det->debe);
                } elseif (in_array($cta->tipo, ['costo', 'gasto'], true)) {
                    $costosGastos += ((float) $det->debe - (float) $det->haber);
                }
            }

            $resumen['ingresos'] = round($ingresos, 2);
            $resumen['costos_gastos'] = round($costosGastos, 2);
            $resumen['utilidad_neta'] = round($resumen['ingresos'] - $resumen['costos_gastos'], 2);
        }

        return view('contabilidad.cierre.index', compact(
            'empresa',
            'periodos',
            'periodoSeleccionado',
            'resumen'
        ));
    }

    public function ejecutar(Request $request, PeriodoContable $periodo)
    {
        $empresa = Empresa::first();

        if ((int) $periodo->empresa_id !== (int) $empresa->id) {
            return back()->with('error', 'El periodo seleccionado no pertenece a la empresa activa.');
        }

        if (!$periodo->estaAbierto()) {
            return back()->with('error', "El periodo {$periodo->nombre} ya se encuentra cerrado.");
        }

        $borradores = AsientoContable::where('empresa_id', $empresa->id)
            ->where('periodo_contable_id', $periodo->id)
            ->where('estado', 'borrador')
            ->count();

        if ($borradores > 0) {
            return back()->with('error', "No se puede cerrar el periodo porque existen {$borradores} asiento(s) en borrador.");
        }

        $generarAsientoCierre = $request->boolean('generar_asiento_cierre');

        try {
            DB::transaction(function () use ($empresa, $periodo, $generarAsientoCierre) {
                if ($generarAsientoCierre) {
                    $detalles = DetalleAsiento::with('cuentaContable')
                        ->whereHas('asientoContable', function ($q) use ($empresa, $periodo) {
                            $q->where('empresa_id', $empresa->id)
                              ->where('periodo_contable_id', $periodo->id)
                              ->where('estado', 'contabilizado');
                        })
                        ->get()
                        ->groupBy('cuenta_contable_id');

                    $lineas = [];
                    $totalDebe = 0.0;
                    $totalHaber = 0.0;

                    foreach ($detalles as $cuentaId => $movs) {
                        $cta = $movs->first()->cuentaContable;
                        if (!$cta || !in_array($cta->tipo, ['ingreso', 'costo', 'gasto'], true)) {
                            continue;
                        }

                        $debe = round((float) $movs->sum('debe'), 2);
                        $haber = round((float) $movs->sum('haber'), 2);
                        $saldo = round($haber - $debe, 2);

                        if ($saldo > 0) {
                            $lineas[] = [
                                'cuenta_contable_id' => $cuentaId,
                                'descripcion' => 'Cierre de cuenta de resultados',
                                'debe' => $saldo,
                                'haber' => 0,
                            ];
                            $totalDebe += $saldo;
                        } elseif ($saldo < 0) {
                            $absSaldo = abs($saldo);
                            $lineas[] = [
                                'cuenta_contable_id' => $cuentaId,
                                'descripcion' => 'Cierre de cuenta de resultados',
                                'debe' => 0,
                                'haber' => $absSaldo,
                            ];
                            $totalHaber += $absSaldo;
                        }
                    }

                    $diferencia = round($totalDebe - $totalHaber, 2);

                    if (count($lineas) > 0 && abs($diferencia) > 0) {
                        $codigoDestino = $diferencia > 0 ? '3103-01' : '3103-02';
                        $cuentaResultado = CuentaContable::where('empresa_id', $empresa->id)
                            ->activas()
                            ->deMovimiento()
                            ->where('codigo', $codigoDestino)
                            ->first()
                            ?? CuentaContable::where('empresa_id', $empresa->id)
                                ->activas()
                                ->deMovimiento()
                                ->where('tipo', 'patrimonio')
                                ->orderByDesc('codigo')
                                ->first();

                        if ($cuentaResultado) {
                            if ($diferencia > 0) {
                                $lineas[] = [
                                    'cuenta_contable_id' => $cuentaResultado->id,
                                    'descripcion' => 'Utilidad neta del periodo trasladada a resultado del ejercicio',
                                    'debe' => 0,
                                    'haber' => $diferencia,
                                ];
                                $totalHaber += $diferencia;
                            } else {
                                $absDif = abs($diferencia);
                                $lineas[] = [
                                    'cuenta_contable_id' => $cuentaResultado->id,
                                    'descripcion' => 'Perdida neta del periodo trasladada a resultado del ejercicio',
                                    'debe' => $absDif,
                                    'haber' => 0,
                                ];
                                $totalDebe += $absDif;
                            }
                        }
                    }

                    if (count($lineas) >= 2 && round($totalDebe, 2) === round($totalHaber, 2)) {
                        $correlativo = AsientoContable::where('empresa_id', $empresa->id)->count() + 1;
                        $asientoCierre = AsientoContable::create([
                            'empresa_id' => $empresa->id,
                            'periodo_contable_id' => $periodo->id,
                            'numero_asiento' => 'C-' . str_pad((string) $correlativo, 3, '0', STR_PAD_LEFT),
                            'fecha' => $periodo->fecha_fin,
                            'concepto' => "Asiento de cierre contable - {$periodo->nombre}",
                            'tipo' => 'cierre',
                            'estado' => 'contabilizado',
                            'referencia_documento' => null,
                        ]);

                        $asientoCierre->detalles()->createMany($lineas);
                    }
                }

                $periodo->update(['estado' => 'cerrado']);
            });

            session(['contabilidad_periodo_id' => $periodo->id]);

            return redirect()->route('contabilidad.cierre.index', ['periodo_id' => $periodo->id])
                ->with('success', "El periodo {$periodo->nombre} se cerro correctamente. Ya puedes descargar el expediente PDF.");
        } catch (\Throwable $e) {
            return back()->with('error', 'No se pudo ejecutar el cierre contable: ' . $e->getMessage());
        }
    }

    public function descargarPdf(PeriodoContable $periodo)
    {
        $empresa = Empresa::first();

        if ((int) $periodo->empresa_id !== (int) $empresa->id) {
            abort(403);
        }

        $asientos = AsientoContable::with(['detalles.cuentaContable'])
            ->where('empresa_id', $empresa->id)
            ->where('periodo_contable_id', $periodo->id)
            ->where('estado', 'contabilizado')
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();

        $cuentas = CuentaContable::where('empresa_id', $empresa->id)
            ->activas()
            ->deMovimiento()
            ->orderBy('codigo')
            ->get();

        $detallesAgrupados = DetalleAsiento::whereHas('asientoContable', function ($q) use ($empresa, $periodo) {
                $q->where('empresa_id', $empresa->id)
                  ->where('periodo_contable_id', $periodo->id)
                  ->where('estado', 'contabilizado');
            })
            ->get()
            ->groupBy('cuenta_contable_id');

        $balanza = collect();
        foreach ($cuentas as $cta) {
            $movs = $detallesAgrupados->get($cta->id, collect());
            $debe = round((float) $movs->sum('debe'), 2);
            $haber = round((float) $movs->sum('haber'), 2);

            if ($debe == 0 && $haber == 0) {
                continue;
            }

            $saldoDeudor = $debe > $haber ? round($debe - $haber, 2) : 0.0;
            $saldoAcreedor = $haber > $debe ? round($haber - $debe, 2) : 0.0;
            $saldoNeto = $cta->naturaleza === 'deudora'
                ? round($debe - $haber, 2)
                : round($haber - $debe, 2);

            $balanza->push([
                'cuenta' => $cta,
                'debe' => $debe,
                'haber' => $haber,
                'saldo_deudor' => $saldoDeudor,
                'saldo_acreedor' => $saldoAcreedor,
                'saldo_neto' => $saldoNeto,
            ]);
        }

        $totalesBalanza = [
            'debe' => round($balanza->sum('debe'), 2),
            'haber' => round($balanza->sum('haber'), 2),
            'saldo_deudor' => round($balanza->sum('saldo_deudor'), 2),
            'saldo_acreedor' => round($balanza->sum('saldo_acreedor'), 2),
        ];

        $detallesOperativos = DetalleAsiento::whereHas('asientoContable', function ($q) use ($empresa, $periodo) {
                $q->where('empresa_id', $empresa->id)
                  ->where('periodo_contable_id', $periodo->id)
                  ->where('estado', 'contabilizado')
                  ->where('tipo', '!=', 'cierre');
            })
            ->get()
            ->groupBy('cuenta_contable_id');

        $ingresos = collect();
        $costos = collect();
        $gastos = collect();

        foreach ($cuentas->whereIn('tipo', ['ingreso', 'costo', 'gasto']) as $cta) {
            $movs = $detallesOperativos->get($cta->id, collect());
            $debe = round((float) $movs->sum('debe'), 2);
            $haber = round((float) $movs->sum('haber'), 2);
            if ($debe == 0 && $haber == 0) {
                continue;
            }
            $saldoNeto = $cta->naturaleza === 'deudora' ? round($debe - $haber, 2) : round($haber - $debe, 2);
            $item = ['cuenta' => $cta, 'saldo_neto' => $saldoNeto];

            if ($cta->tipo === 'ingreso') $ingresos->push($item);
            elseif ($cta->tipo === 'costo') $costos->push($item);
            elseif ($cta->tipo === 'gasto') $gastos->push($item);
        }

        $totalIngresos = round($ingresos->sum('saldo_neto'), 2);
        $totalCostos = round($costos->sum('saldo_neto'), 2);
        $totalGastos = round($gastos->sum('saldo_neto'), 2);
        $utilidadNeta = round($totalIngresos - $totalCostos - $totalGastos, 2);

        $activos = $balanza->filter(fn($f) => $f['cuenta']->tipo === 'activo')->values();
        $pasivos = $balanza->filter(fn($f) => $f['cuenta']->tipo === 'pasivo')->values();
        $patrimonio = $balanza->filter(fn($f) => $f['cuenta']->tipo === 'patrimonio')->values();

        $tieneAsientoCierre = $asientos->contains('tipo', 'cierre');
        if (!$tieneAsientoCierre && $utilidadNeta != 0.0) {
            $codigoRes = $utilidadNeta > 0 ? '3103-01' : '3103-02';
            $ctaRes = CuentaContable::where('empresa_id', $empresa->id)->where('codigo', $codigoRes)->first();
            if ($ctaRes) {
                $patrimonio->push([
                    'cuenta' => $ctaRes,
                    'saldo_neto' => $utilidadNeta,
                ]);
            }
        }

        $totalActivos = round($activos->sum(fn($f) => $f['cuenta']->naturaleza === 'deudora' ? $f['saldo_neto'] : -$f['saldo_neto']), 2);
        $totalPasivos = round($pasivos->sum(fn($f) => $f['cuenta']->naturaleza === 'acreedora' ? $f['saldo_neto'] : -$f['saldo_neto']), 2);
        $totalPatrimonio = round($patrimonio->sum('saldo_neto'), 2);
        $totalPasivoPatrimonio = round($totalPasivos + $totalPatrimonio, 2);

        $pdf = Pdf::loadView('contabilidad.cierre.pdf', compact(
            'empresa',
            'periodo',
            'asientos',
            'balanza',
            'totalesBalanza',
            'ingresos',
            'costos',
            'gastos',
            'totalIngresos',
            'totalCostos',
            'totalGastos',
            'utilidadNeta',
            'activos',
            'pasivos',
            'patrimonio',
            'totalActivos',
            'totalPasivos',
            'totalPatrimonio',
            'totalPasivoPatrimonio'
        ))->setPaper('letter', 'portrait');

        $nombreArchivo = 'Cierre_Contable_' . str_replace(' ', '_', $periodo->nombre) . '.pdf';
        return $pdf->download($nombreArchivo);
    }
}