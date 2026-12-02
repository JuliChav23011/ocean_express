
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

    <div>
        <h5 class="fw-semibold mb-1">
            Usuarios y roles
        </h5>

        <p class="text-muted small mb-0">
            Administración de cuentas del sistema.
        </p>
    </div>

    <a href="{{ route('administracion.usuarios.create') }}"
       class="btn btn-primary">

        <i class="bi bi-person-plus me-1"></i>
        Nuevo usuario

    </a>

</div>

<!-- Mensajes de confirmación -->
@if (session('success'))

    <div class="alert alert-success alert-dismissible fade show"
         role="alert">

        {{ session('success') }}

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Cerrar">
        </button>

    </div>

@endif

<!-- Mensajes de error -->
@if ($errors->any())

    <div class="alert alert-danger"
         role="alert">

        {{ $errors->first() }}

    </div>

@endif

<!-- Tabla de usuarios -->
<div class="card border-0 shadow-sm">

    <div class="card-body p-3 p-md-4">

        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead class="table-light">

                    <tr>
                        <th>Nombre</th>
                        <th>Correo electrónico</th>
                        <th>Rol</th>
                        <th class="text-end">Acciones</th>
                    </tr>

                </thead>

                <tbody>

                    @forelse ($usuarios as $usuario)

                        <tr>

                            <!-- Nombre -->
                            <td>
                                <span class="fw-medium">
                                    {{ $usuario->name }}
                                </span>
                            </td>

                            <!-- Correo -->
                            <td>
                                {{ $usuario->email }}
                            </td>

                            <!-- Rol -->
                            <td>

                                @if ($usuario->rol === 'administrador')

                                    <span class="badge bg-primary">
                                        Administrador
                                    </span>

                                @endif

                            </td>

                            <!-- Acciones -->
                            <td>

                                <div class="d-flex justify-content-end gap-2">

                                    <a href="{{ route('administracion.usuarios.edit', $usuario) }}"
                                       class="btn btn-sm btn-outline-primary">

                                        <i class="bi bi-pencil-square me-1"></i>
                                        Editar

                                    </a>

                                    @if (
                                        $usuario->id !== auth()->id() &&
                                        $usuario->email !== 'admin123@admin.com'
                                    )

                                        <form action="{{ route('administracion.usuarios.destroy', $usuario) }}"
                                              method="POST"
                                              onsubmit="return confirm('¿Estás segura de eliminar este usuario?');">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-danger">

                                                <i class="bi bi-trash me-1"></i>
                                                Eliminar

                                            </button>

                                        </form>

                                    @endif

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="4"
                                class="text-center py-5">

                                <i class="bi bi-people fs-1 text-secondary"></i>

                                <p class="text-muted mt-3 mb-0">
                                    No hay usuarios registrados.
                                </p>

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <!-- Paginación -->
        @if ($usuarios->hasPages())

            <div class="mt-4">

                {{ $usuarios->links('pagination::bootstrap-5') }}

            </div>

        @endif

    </div>

</div>
