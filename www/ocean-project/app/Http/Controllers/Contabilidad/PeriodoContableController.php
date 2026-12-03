<?php

namespace App\Http\Controllers\Contabilidad;

use App\Http\Controllers\Controller;
use App\Models\Contabilidad\AsientoContable;
use App\Models\Contabilidad\PeriodoContable;
use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PeriodoContableController extends Controller
{
    public function index()
    {
        $empresa = Empresa::first();
        $periodos = PeriodoContable::withCount('asientosContables')
            ->where('empresa_id', $empresa->id)
            ->orderByDesc('fecha_inicio')
            ->paginate(15)
            ->withQueryString();

        return view('contabilidad.periodos.index', compact('periodos', 'empresa'));
    }

    public function store(Request $request)
    {
        $empresa = Empresa::first();

        $validated = $request->validate([
            'nombre' => 'required|string|max:100',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date|after_or_equal:fecha_inicio',
        ], [
            'fecha_fin.after_or_equal' => 'La fecha de finalizacion no puede ser anterior a la fecha de inicio.',
        ]);

        if ($this->existeTraslape($empresa->id, $validated['fecha_inicio'], $validated['fecha_fin'])) {
            return back()->withInput()->with('error', 'Las fechas ingresadas se traslapan con un periodo contable ya registrado.');
        }

        PeriodoContable::create([
            'empresa_id' => $empresa->id,
            'nombre' => trim($validated['nombre']),
            'fecha_inicio' => $validated['fecha_inicio'],
            'fecha_fin' => $validated['fecha_fin'],
            'estado' => 'abierto',
        ]);

        return redirect()->route('contabilidad.periodos.index')
            ->with('success', 'Periodo contable registrado correctamente.');
    }

    public function update(Request $request, PeriodoContable $periodo)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:100',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date|after_or_equal:fecha_inicio',
        ]);

        if ($this->existeTraslape($periodo->empresa_id, $validated['fecha_inicio'], $validated['fecha_fin'], $periodo->id)) {
            return back()->withInput()->with('error', 'El nuevo rango de fechas se traslapa con otro periodo contable.');
        }

        if ($periodo->asientosContables()->exists()) {
            $fueraRango = $periodo->asientosContables()
                ->where(function ($q) use ($validated) {
                    $q->where('fecha', '<', $validated['fecha_inicio'])
                      ->orWhere('fecha', '>', $validated['fecha_fin']);
                })->exists();

            if ($fueraRango) {
                return back()->with('error', 'Existen asientos registrados fuera del nuevo rango de fechas.');
            }
        }

        $periodo->update([
            'nombre' => trim($validated['nombre']),
            'fecha_inicio' => $validated['fecha_inicio'],
            'fecha_fin' => $validated['fecha_fin'],
        ]);

        return redirect()->route('contabilidad.periodos.index')
            ->with('success', 'Periodo contable actualizado.');
    }

    public function cambiarEstado(PeriodoContable $periodo)
    {
        $nuevoEstado = $periodo->estado === 'abierto' ? 'cerrado' : 'abierto';
        $asientosAnulados = 0;

        try {
            DB::transaction(function () use ($periodo, $nuevoEstado, &$asientosAnulados) {
                $periodo->update(['estado' => $nuevoEstado]);

                if ($nuevoEstado === 'abierto') {
                    $asientosAnulados = AsientoContable::where('empresa_id', $periodo->empresa_id)
                        ->where('periodo_contable_id', $periodo->id)
                        ->where('tipo', 'cierre')
                        ->where('estado', 'contabilizado')
                        ->update(['estado' => 'anulado']);
                }
            });

            if ($nuevoEstado === 'abierto') {
                $extra = $asientosAnulados > 0
                    ? " Se anularon {$asientosAnulados} asiento(s) de cierre."
                    : '';

                return back()->with('success', "El periodo {$periodo->nombre} ahora esta abierto." . $extra);
            }

            return back()->with('success', "El periodo {$periodo->nombre} ahora esta {$nuevoEstado}.");
        } catch (\Throwable $e) {
            return back()->with('error', 'No se pudo cambiar el estado del periodo: ' . $e->getMessage());
        }
    }

    private function existeTraslape(int $empresaId, string $inicio, string $fin, ?int $ignorarId = null): bool
    {
        return PeriodoContable::where('empresa_id', $empresaId)
            ->when($ignorarId, fn($q) => $q->where('id', '!=', $ignorarId))
            ->where(function ($q) use ($inicio, $fin) {
                $q->whereBetween('fecha_inicio', [$inicio, $fin])
                  ->orWhereBetween('fecha_fin', [$inicio, $fin])
                  ->orWhere(function ($q2) use ($inicio, $fin) {
                      $q2->where('fecha_inicio', '<=', $inicio)
                         ->where('fecha_fin', '>=', $fin);
                  });
            })
            ->exists();
    }
}