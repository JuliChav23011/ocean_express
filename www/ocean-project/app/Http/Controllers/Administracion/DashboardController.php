<?php

namespace App\Http\Controllers\Administracion;

use App\Http\Controllers\Controller;
use App\Models\Costos\OrdenServicio;
use App\Models\Contabilidad\PeriodoContable;
use App\Models\Empresa;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        // PERÍODO SELECCIONADO EN CONTABILIDAD
        $empresa = Empresa::first();

        $periodos = $empresa
            ? PeriodoContable::where('empresa_id', $empresa->id)
                ->orderByDesc('fecha_inicio')
                ->get()
            : collect();

        $periodoIdSesion = session('contabilidad_periodo_id');

        $periodoDashboard = $periodoIdSesion
            ? $periodos->firstWhere('id', (int) $periodoIdSesion)
            : null;

        $periodoDashboard ??= $periodos->firstWhere('estado', 'abierto');
        $periodoDashboard ??= $periodos->first();

        if ($periodoDashboard) {
            session(['contabilidad_periodo_id' => $periodoDashboard->id]);
        }

        // 1. ÓRDENES DE SERVICIO

        $consultaOrdenes = OrdenServicio::query();

        if ($periodoDashboard) {
            $consultaOrdenes->whereDate(
                'fecha',
                '>=',
                $periodoDashboard->fecha_inicio
            )->whereDate(
                'fecha',
                '<=',
                $periodoDashboard->fecha_fin
            );
        } else {
            $consultaOrdenes->whereRaw('1 = 0');
        }

        $ordenesPendientes = (clone $consultaOrdenes)
            ->where('estado', 'pendiente')
            ->count();

        $ordenesEnProceso = (clone $consultaOrdenes)
            ->where('estado', 'en_proceso')
            ->count();

        $ordenesFinalizadas = (clone $consultaOrdenes)
            ->where('estado', 'finalizada')
            ->count();

        $ordenesCanceladas = (clone $consultaOrdenes)
            ->where('estado', 'cancelada')
            ->count();


        // 2. EVALUACIONES ECONÓMICAS

        $evaluacionesRealizadas = Schema::hasTable(
            'evaluaciones_economicas'
        )
            ? DB::table('evaluaciones_economicas')->count()
            : null;


        // 3. ÚLTIMA ACTUALIZACIÓN

        $ultimaActualizacion = null;

        $tablas = [
            'ordenes_servicio',
            'asientos_contables',
            'evaluaciones_economicas'
        ];

        foreach ($tablas as $tabla) {

            if (
                !Schema::hasTable($tabla) ||
                !Schema::hasColumn($tabla, 'updated_at')
            ) {
                continue;
            }

            $fecha = DB::table($tabla)->max('updated_at');

            if (
                $fecha !== null &&
                (
                    $ultimaActualizacion === null ||
                    $fecha > $ultimaActualizacion
                )
            ) {
                $ultimaActualizacion = $fecha;
            }
        }


        // 4. GRÁFICO FINANCIERO

       
        $ingresos = collect();
        $costos = collect();
        $costosDisponibles = false;

        if ($periodoDashboard && Schema::hasTable('ordenes_servicio')) {
            $ingresos = DB::table('ordenes_servicio')
                ->selectRaw("TO_CHAR(fecha, 'YYYY-MM') AS mes")
                ->selectRaw('SUM(ingreso_total) AS total')
                ->where('estado', 'finalizada')
                ->whereDate('fecha', '>=', $periodoDashboard->fecha_inicio)
                ->whereDate('fecha', '<=', $periodoDashboard->fecha_fin)
                ->groupByRaw("TO_CHAR(fecha, 'YYYY-MM')")
                ->pluck('total', 'mes');
        }

        if (
            $periodoDashboard &&
            Schema::hasTable('costos_servicio') &&
            Schema::hasColumn('costos_servicio', 'orden_servicio_id') &&
            Schema::hasColumn('costos_servicio', 'monto')
        ) {
            $costosDisponibles = true;

            $costos = DB::table('costos_servicio as cs')
                ->join(
                    'ordenes_servicio as os',
                    'cs.orden_servicio_id',
                    '=',
                    'os.id'
                )
                ->selectRaw("TO_CHAR(os.fecha, 'YYYY-MM') AS mes")
                ->selectRaw('SUM(cs.monto) AS total')
                ->where('os.estado', 'finalizada')
                ->whereDate('os.fecha', '>=', $periodoDashboard->fecha_inicio)
                ->whereDate('os.fecha', '<=', $periodoDashboard->fecha_fin)
                ->groupByRaw("TO_CHAR(os.fecha, 'YYYY-MM')")
                ->pluck('total', 'mes');
        }

        $meses = $ingresos->keys()
            ->merge($costos->keys())
            ->unique()
            ->sort()
            ->values();

        $graficoFinanciero = [
            'meses' => $meses->all(),
            'ingresos' => $meses->map(
                fn ($mes) => (float) ($ingresos[$mes] ?? 0)
            )->all(),
            'costos' => $meses->map(
                fn ($mes) => (float) ($costos[$mes] ?? 0)
            )->all(),
            'costosDisponibles' => $costosDisponibles,
        ];

        // 5. INGENIERÍA ECONÓMICA

        $resumenEconomico = [
            'disponible' => false,
            'viables' => 0,
            'enAnalisis' => 0,
            'noViables' => 0
        ];

        if (Schema::hasTable('evaluaciones_economicas')) {
            $resumenEconomico['disponible'] = true;

            $resumenEconomico['enAnalisis'] = DB::table('evaluaciones_economicas')
                ->count();
        }
        // 6. ACTIVIDAD RECIENTE

        $actividadReciente = collect();

        foreach ($tablas as $tabla) {

            if (
                !Schema::hasTable($tabla) ||
                !Schema::hasColumn($tabla, 'updated_at')
            ) {
                continue;
            }

            $registros = DB::table($tabla)
                ->whereNotNull('updated_at')
                ->select('updated_at')
                ->orderByDesc('updated_at')
                ->limit(3)
                ->get();

            $nombreModulo = match ($tabla) {
                'ordenes_servicio' => 'Orden de servicio',
                'asientos_contables' => 'Asiento contable',
                'evaluaciones_economicas' => 'Evaluación económica',
                default => 'Registro'
            };

            foreach ($registros as $registro) {

                $actividadReciente->push([
                    'modulo' => $nombreModulo,
                    'fecha' => $registro->updated_at
                ]);
            }
        }

        $actividadReciente = $actividadReciente
            ->sortByDesc('fecha')
            ->take(5)
            ->values();


        // 7. ENVIAR DATOS A LA VISTA

        return view('dashboard.index', compact(
            'ordenesPendientes',
            'ordenesEnProceso',
            'ordenesFinalizadas',
            'ordenesCanceladas',
            'evaluacionesRealizadas',
            'ultimaActualizacion',
            'graficoFinanciero',
            'resumenEconomico',
            'actividadReciente',
            'periodoDashboard'
        ));
    }
}
