@extends('layouts.app')

@section('title', 'Editar usuario')

@section('content')

<div class="container-fluid py-4">

    <h2 class="fw-bold mb-4">Editar usuario</h2>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <form method="POST"
                  action="{{ route('administracion.usuarios.update', $usuario) }}">

                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label">Nombre</label>

                    <input type="text"
                           name="name"
                           value="{{ old('name', $usuario->name) }}"
                           class="form-control"
                           required>
                    @error('name')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Correo</label>

                    <input type="email"
                           name="email"
                           value="{{ old('email', $usuario->email) }}"
                           class="form-control"
                           @readonly($usuario->email === 'admin123@admin.com')
                           required>
                    @error('email')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">
                        Nueva contraseña
                    </label>

                    <input type="password"
                           name="password"
                           class="form-control">

                    <small class="text-muted">
                        Dejar vacío para conservar la contraseña actual.
                    </small>
                    @error('password')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">
                        Confirmar nueva contraseña
                    </label>

                    <input type="password"
                           name="password_confirmation"
                           class="form-control">
                </div>

                <div class="mb-4">
                    <label class="form-label">Rol</label>

                   <div class="mb-3">
                        <input type="text" class="form-control" value="Administrador" disabled>
                    </div>

                    @error('rol')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary">
                    Guardar cambios
                </button>

                <a href="{{ route('administracion.usuarios.index') }}"
                   class="btn btn-outline-secondary">
                    Cancelar
                </a>

            </form>

        </div>
    </div>

</div>

@endsection
