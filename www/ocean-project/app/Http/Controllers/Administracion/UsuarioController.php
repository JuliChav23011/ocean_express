<?php

namespace App\Http\Controllers\Administracion;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UsuarioController extends Controller
{
    public function index()
    {
        return redirect()->route('administracion.index');
    }

    public function create()
    {
        return view('administracion.usuarios.create');
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:usuarios,email'
            ],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed'
            ],
            'rol' => [
                'required',
                Rule::in(['administrador'])
            ],
        ]);

        User::create($datos);

        return redirect()
            ->route('administracion.usuarios.index')
            ->with('success', 'Usuario creado correctamente.');
    }

    public function edit(User $usuario)
    {
        return view(
            'administracion.usuarios.edit',
            compact('usuario')
        );
    }

    public function update(Request $request, User $usuario)
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('usuarios', 'email')
                    ->ignore($usuario->id)
            ],
            'password' => [
                'nullable',
                'string',
                'min:8',
                'confirmed'
            ],
            'rol' => [
                'required',
                Rule::in(['administrador'])
            ],
        ]);

        // Proteger la cuenta administradora inicial.
        if ($usuario->email === 'admin123@admin.com') {
            $datos['email'] = $usuario->email;
            $datos['rol'] = 'administrador';
        }

        // Evitar quitar el rol al último administrador.
        if (
            $usuario->rol === 'administrador' &&
            $datos['rol'] !== 'administrador' &&
            User::where('rol', 'administrador')->count() <= 1
        ) {
            return back()->withErrors([
                'rol' => 'No se puede quitar el último administrador.'
            ]);
        }

        if (empty($datos['password'])) {
            unset($datos['password']);
        }

        $usuario->update($datos);

        return redirect()
            ->route('administracion.usuarios.index')
            ->with('success', 'Usuario actualizado correctamente.');
    }

    public function destroy(User $usuario)
    {
        if (
            $usuario->id === auth()->id() ||
            $usuario->email === 'admin123@admin.com'
        ) {
            return back()->withErrors([
                'usuario' => 'Esta cuenta no se puede eliminar.'
            ]);
        }

        if (
            $usuario->rol === 'administrador' &&
            User::where('rol', 'administrador')->count() <= 1
        ) {
            return back()->withErrors([
                'usuario' => 'No se puede eliminar el último administrador.'
            ]);
        }

        $usuario->delete();

        return redirect()
            ->route('administracion.usuarios.index')
            ->with('success', 'Usuario eliminado correctamente.');
    }
}
