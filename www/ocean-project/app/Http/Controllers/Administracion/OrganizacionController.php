<?php

namespace App\Http\Controllers\Administracion;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrganizacionController extends Controller
{
    public function guardar(Request $request)
    {
        $datos = $request->validate([
            'empresa_id' => [
                'nullable',
                'integer',
                'exists:empresas,id',
            ],
            'nombre' => [
                'required',
                'string',
                'max:255',
            ],
            'nombre_comercial' => [
                'nullable',
                'string',
                'max:255',
            ],
            'representante_legal' => [
                'nullable',
                'string',
                'max:255',
            ],
            'nit' => [
                'nullable',
                'string',
                'max:255',
            ],
            'actividad_economica' => [
                'nullable',
                'string',
            ],
            'direccion' => [
                'nullable',
                'string',
            ],
            'moneda' => [
                'required',
                Rule::in(['USD']),
            ],
            'activo' => [
                'required',
                'boolean',
            ],
        ]);

        $empresaId = $datos['empresa_id'] ?? null;

        unset($datos['empresa_id']);

        if ($empresaId) {
            $empresa = Empresa::findOrFail($empresaId);
            $empresa->update($datos);

            $mensaje = 'Empresa actualizada correctamente.';
        } else {
            Empresa::create($datos);

            $mensaje = 'Empresa registrada correctamente.';
        }

        return redirect()
            ->route('administracion.index', [
                'tab' => 'organizacion',
            ])
            ->with('success', $mensaje);
    }
}
