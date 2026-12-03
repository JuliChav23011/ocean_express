<?php

namespace App\Http\Controllers\Economia;

use App\Http\Controllers\Controller;
use App\Models\Economia\AlternativaInversion;
use App\Models\Economia\EstudioInversion;
use App\Models\Administracion\Evidencia;
use Illuminate\Http\Request;
use App\Http\Requests\Economia\AlternativaInversionRequest;

class AlternativaInversionController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'estudio_id' => 'nullable|integer|exists:estudios_inversion,id'
        ]);

        $estudios = EstudioInversion::orderBy('nombre')->get();

        $alternativas = AlternativaInversion::with([
            'estudioInversion',
            'evidencia'
        ])
        ->when($request->filled('estudio_id'), function ($query) use ($request) {
            $query->where('estudio_inversion_id', $request->estudio_id);
        })
        ->orderByDesc('id')
        ->paginate(10)
        ->withQueryString();

        return view(
            'economia.alternativas.index',
            compact('alternativas', 'estudios')
        );
    }

    public function create(Request $request)
    {
        $estudios = EstudioInversion::with('empresa')
            ->orderBy('nombre')->get();

        $evidencias = Evidencia::orderBy('codigo')->get();

        $estudioSeleccionado = $request->query('estudio_id');

        return view(
            'economia.alternativas.create',
            compact('estudios', 'evidencias', 'estudioSeleccionado')
        );
    }

    public function store(AlternativaInversionRequest $request)
    {
        $datos = $request->validated();

        AlternativaInversion::create($datos);

        return redirect()
            ->route('economia.alternativas.index')
            ->with('success', 'Alternativa registrada correctamente.');
    }

    public function show(AlternativaInversion $alternativa)
    {
        $alternativa->load([
            'estudioInversion.empresa',
            'evidencia',
            'flujosEfectivo',
            'evaluaciones'
        ]);

        return view(
            'economia.alternativas.show',
            compact('alternativa')
        );
    }

    public function edit(AlternativaInversion $alternativa)
    {
        $estudios = EstudioInversion::with('empresa')
            ->orderBy('nombre')->get();

        $evidencias = Evidencia::orderBy('codigo')->get();

        return view(
            'economia.alternativas.edit',
            compact('alternativa', 'estudios', 'evidencias')
        );
    }

    public function update(AlternativaInversionRequest $request, AlternativaInversion $alternativa)
    {
        $datos = $request->validated();

        $alternativa->update($datos);

        return redirect()
            ->route('economia.alternativas.index')
            ->with('success', 'Alternativa actualizada correctamente.');
    }

    public function destroy(AlternativaInversion $alternativa)
    {
        if (
            $alternativa->flujosEfectivo()->exists() ||
            $alternativa->evaluaciones()->exists()
        ) {
            return redirect()
                ->route('economia.alternativas.index')
                ->with('error', 'No se puede eliminar una alternativa que posee flujos o evaluaciones.');
        }

        $alternativa->delete();

        return redirect()
            ->route('economia.alternativas.index')
            ->with('success', 'Alternativa eliminada correctamente.');
    }
}
