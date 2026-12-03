<?php

namespace App\Http\Controllers\Economia;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Models\Economia\EstudioInversion;
use App\Http\Requests\Economia\EstudioInversionRequest;

class EstudioInversionController extends Controller
{
    public function index()
    {
        $estudios = EstudioInversion::with('empresa')
            ->latest()
            ->paginate(10);

        return view('economia.estudios.index', compact('estudios'));
    }

    public function create()
    {
        $empresas = Empresa::all();

        return view('economia.estudios.create', compact('empresas'));
    }

    public function store(EstudioInversionRequest $request)
    {
        $datos = $request->validated();

        EstudioInversion::create($datos);

        return redirect()
            ->route('economia.estudios.index')
            ->with('success', 'Estudio registrado correctamente.');
    }

    public function show(EstudioInversion $estudio)
    {
        $estudio->load('empresa', 'alternativas');

        return view('economia.estudios.show', compact('estudio'));
    }

    public function edit(EstudioInversion $estudio)
    {
        $empresas = Empresa::all();

        return view(
            'economia.estudios.edit',
            compact('estudio', 'empresas')
        );
    }

    public function update(
        EstudioInversionRequest $request,
        EstudioInversion $estudio
    ) {
        $datos = $request->validated();

        $estudio->update($datos);

        return redirect()
            ->route('economia.estudios.index')
            ->with('success', 'Estudio actualizado correctamente.');
    }

    public function destroy(EstudioInversion $estudio)
    {
        if ($estudio->alternativas()->exists()) {
            return back()->with(
                'error',
                'No se puede eliminar un estudio con alternativas registradas.'
            );
        }

        $estudio->delete();

        return redirect()
            ->route('economia.estudios.index')
            ->with('success', 'Estudio eliminado correctamente.');
    }
}
