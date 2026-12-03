<?php

namespace App\Http\Controllers\Economia;

use App\Http\Controllers\Controller;
use App\Http\Requests\Economia\FlujoEfectivoRequest;
use App\Models\Economia\FlujoEfectivo;
use App\Models\Economia\AlternativaInversion;
use App\Models\Administracion\Evidencia;
use Illuminate\Http\Request;

class FlujoEfectivoController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'alternativa_id' =>
                'nullable|integer|exists:alternativas_inversion,id'
        ]);

        $alternativas = AlternativaInversion::with(
            'estudioInversion'
        )->orderBy('nombre')->get();

        $flujos = FlujoEfectivo::with([
            'alternativaInversion.estudioInversion',
            'evidencia'
        ])
        ->when(
            $request->filled('alternativa_id'),
            function ($query) use ($request) {
                $query->where(
                    'alternativa_inversion_id',
                    $request->alternativa_id
                );
            }
        )
        ->orderBy('alternativa_inversion_id')
        ->orderBy('periodo')
        ->orderBy('id')
        ->paginate(15)
        ->withQueryString();

        return view(
            'economia.flujos.index',
            compact('flujos', 'alternativas')
        );
    }

    public function create(Request $request)
    {
        $alternativas = AlternativaInversion::with(
            'estudioInversion'
        )->orderBy('nombre')->get();

        $evidencias = Evidencia::orderBy('codigo')->get();

        $alternativaSeleccionada = $request->query(
            'alternativa_id'
        );

        return view(
            'economia.flujos.create',
            compact(
                'alternativas',
                'evidencias',
                'alternativaSeleccionada'
            )
        );
    }

    public function store(FlujoEfectivoRequest $request)
    {
        $flujo = FlujoEfectivo::create(
            $request->validated()
        );

        return redirect()->route(
            'economia.flujos.index',
            [
                'alternativa_id' =>
                    $flujo->alternativa_inversion_id
            ]
        )->with(
            'success',
            'Flujo de efectivo registrado correctamente.'
        );
    }

    public function show(FlujoEfectivo $flujo)
    {
        $flujo->load([
            'alternativaInversion.estudioInversion.empresa',
            'evidencia'
        ]);

        return view(
            'economia.flujos.show',
            compact('flujo')
        );
    }

    public function edit(FlujoEfectivo $flujo)
    {
        $alternativas = AlternativaInversion::with(
            'estudioInversion'
        )->orderBy('nombre')->get();

        $evidencias = Evidencia::orderBy('codigo')->get();

        return view(
            'economia.flujos.edit',
            compact(
                'flujo',
                'alternativas',
                'evidencias'
            )
        );
    }

    public function update(
        FlujoEfectivoRequest $request,
        FlujoEfectivo $flujo
    ) {
        $flujo->update($request->validated());

        return redirect()->route(
            'economia.flujos.index',
            [
                'alternativa_id' =>
                    $flujo->alternativa_inversion_id
            ]
        )->with(
            'success',
            'Flujo de efectivo actualizado correctamente.'
        );
    }

    public function destroy(FlujoEfectivo $flujo)
    {
        $alternativaId = $flujo->alternativa_inversion_id;

        $flujo->delete();

        return redirect()->route(
            'economia.flujos.index',
            ['alternativa_id' => $alternativaId]
        )->with(
            'success',
            'Flujo de efectivo eliminado correctamente.'
        );
    }
}
