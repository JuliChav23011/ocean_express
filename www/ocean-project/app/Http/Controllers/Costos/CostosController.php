<?php

namespace App\Http\Controllers\Costos;

use App\Http\Controllers\Controller;
use App\Models\Costos\CostoServicio;
use App\Models\Costos\OrdenServicio;
use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CostosController extends Controller
{
    public function index(Request $request)
    {
        $empresa = Empresa::first();
        $tab =$request->get('tab', 'resumen');

        $ordenes = OrdenServicio::with('costos')
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get();

        $evidencias = DB::table('evidencias')->select('id', 'codigo', 'titulo')->get();

        $volumenServiciosBase = max($ordenes->count(), 25);$costosIndirectosFijosBase = 665.83;
        $costosFijosAdicionalesAltA = 235.00;

        $tasaCisAltB = round($costosIndirectosFijosBase / $volumenServiciosBase, 2);
        $tasaCisAltA = round(($costosIndirectosFijosBase + $costosFijosAdicionalesAltA) /$volumenServiciosBase, 2);

        $viajesMes = 4;
        $otrosCostosDirectosMes = 1250.00;
        $costoVariableViajeAltA = 30.00;
        $costoVariableViajeAltB = 75.00;

        $comparativa = [
            'alt_a' => [
                'fijos_base' => $costosIndirectosFijosBase,
                'fijos_adicionales' => $costosFijosAdicionalesAltA,
                'fijos_totales' => $costosIndirectosFijosBase +$costosFijosAdicionalesAltA,
                'tasa_cis' => $tasaCisAltA,
                'variable_viaje' => $costoVariableViajeAltA,
                'var_transporte' => $viajesMes * $costoVariableViajeAltA,
                'otros_directos' => $otrosCostosDirectosMes,
                'total_mensual' => ($costosIndirectosFijosBase + $costosFijosAdicionalesAltA) + ($viajesMes * $costoVariableViajeAltA) +$otrosCostosDirectosMes,
            ],
            'alt_b' => [
                'fijos_base' => $costosIndirectosFijosBase,
                'fijos_adicionales' => 0.00,
                'fijos_totales' => $costosIndirectosFijosBase,
                'tasa_cis' => $tasaCisAltB,
                'variable_viaje' => $costoVariableViajeAltB,
                'var_transporte' => $viajesMes * $costoVariableViajeAltB,
                'otros_directos' => $otrosCostosDirectosMes,
                'total_mensual' => $costosIndirectosFijosBase + ($viajesMes * $costoVariableViajeAltB) +$otrosCostosDirectosMes,
            ],
            'punto_equilibrio' => round($costosFijosAdicionalesAltA / ($costoVariableViajeAltB - $costoVariableViajeAltA), 2), 'volumen_servicios' =>$volumenServiciosBase,
            'viajes_mes' => $viajesMes,
        ];

        return view('costos.index', compact(
            'empresa',
            'tab',
            'ordenes',
            'evidencias',
            'tasaCisAltB',
            'tasaCisAltA',
            'comparativa'
        ));
    }

    public function storeOrden(Request $request)
    {
        $data =$request->validate([
            'numero_orden' => 'required|string|max:30',
            'fecha' => 'required|date',
            'cliente' => 'required|string|max:255',
            'descripcion' => 'nullable|string',
            'ingreso_total' => 'required|numeric|min:0',
            'estado' => 'required|string|max:255',
        ]);

        $data['empresa_id'] = Empresa::first()?->id ?? 1;

        OrdenServicio::create($data);

        return redirect()->route('costos.index', ['tab' => 'ordenes'])
            ->with('success', 'Orden de servicio registrada correctamente.');
    }

    public function updateOrden(Request $request, OrdenServicio$orden)
    {
        $data =$request->validate([
            'numero_orden' => 'required|string|max:30',
            'fecha' => 'required|date',
            'cliente' => 'required|string|max:255',
            'descripcion' => 'nullable|string',
            'ingreso_total' => 'required|numeric|min:0',
            'estado' => 'required|string|max:255',
        ]);

        $orden->update($data);

        return redirect()->route('costos.index', ['tab' => 'ordenes'])
            ->with('success', 'Orden de servicio actualizada.');
    }

    public function destroyOrden(OrdenServicio $orden)
    {
        $orden->delete();

        return redirect()->route('costos.index', ['tab' => 'ordenes'])
            ->with('success', 'Orden de servicio eliminada.');
    }

    public function hojaCostos(Request $request, OrdenServicio$orden)
    {
        $orden->load('costos');
        $evidencias = DB::table('evidencias')->get()->keyBy('id');$evidenciasList = DB::table('evidencias')->select('id', 'codigo', 'titulo')->get();

        $escenario =$request->get('escenario', 'alt_b');
        $tasaCisAplicada =$escenario === 'alt_a' ? 36.03 : 26.63;

        $subtotalDirectos = (float) $orden->costos->sum('monto');$costoTotalServicio = $subtotalDirectos +$tasaCisAplicada;
        $utilidadNeta = (float) $orden->ingreso_total -$costoTotalServicio;

        return view('costos.hoja', compact(
            'orden',
            'evidencias',
            'evidenciasList',
            'escenario',
            'tasaCisAplicada',
            'subtotalDirectos',
            'costoTotalServicio',
            'utilidadNeta'
        ));
    }

    public function storeCosto(Request $request, OrdenServicio$orden)
    {
        $data =$request->validate([
            'fecha' => 'required|date',
            'concepto' => 'required|string|max:150',
            'categoria' => 'required|string|max:255',
            'clasificacion' => 'required|string|max:255',
            'monto' => 'required|numeric|min:0',
            'evidencia_id' => 'nullable|integer|exists:evidencias,id',
            'descripcion' => 'nullable|string',
        ]);

        $data['orden_servicio_id'] =$orden->id;

        CostoServicio::create($data);

        return redirect()->route('costos.ordenes.hoja', $orden)
            ->with('success', 'Costo asignado a la orden correctamente.');
    }

    public function destroyCosto(CostoServicio $costo)
    {
        $ordenId =$costo->orden_servicio_id;
        $costo->delete();

        return redirect()->route('costos.ordenes.hoja', $ordenId)
            ->with('success', 'Costo eliminado de la orden.');
    }
}
