@php
    // Determinar si estamos creando una empresa nueva
    $empresaId = old('empresa_id', request('empresa_id'));

    $esNueva = request('empresa_id') === 'nueva'
        || ($errors->any() && $empresaId === null);

    // Buscar la empresa seleccionada
    if ($esNueva) {
        $empresaSeleccionada = null;
    } elseif ($empresaId) {
        $empresaSeleccionada = $empresas->firstWhere('id', $empresaId);
    } else {
        $empresaSeleccionada = $empresas->first();
    }

    // Valores iniciales del formulario
    $estadoActual = old(
        'activo',
        $empresaSeleccionada?->activo ?? true
    );
@endphp

<!-- ENCABEZADO -->
<div class="mb-4">

    <h5 class="fw-semibold mb-1">
        Organización
    </h5>

    <p class="text-muted small mb-0">
        Información general de las empresas registradas.
    </p>

</div>

<!-- MENSAJES DE CONFIRMACIÓN -->
@if (session('success') && request('tab') === 'organizacion')

    <div class="alert alert-success alert-dismissible fade show"
         role="alert">

        <i class="bi bi-check-circle me-2"></i>
        {{ session('success') }}

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Cerrar">
        </button>

    </div>

@endif

<!-- MENSAJES DE ERROR -->
@if ($errors->any() && old('_token'))

    <div class="alert alert-danger" role="alert">

        <strong>No se pudo guardar la información.</strong>

        <ul class="mb-0 mt-2">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>

    </div>

@endif

<!-- FORMULARIO DE ORGANIZACIÓN -->
<div class="card border-0 shadow-sm">

    <div class="card-body p-4">

        <form action="{{ route('administracion.organizacion.guardar') }}"
              method="POST">

            @csrf

            <!-- SELECCIÓN DE EMPRESA -->
            <div class="mb-4">

                <label for="selectorEmpresa"
                       class="form-label fw-medium">
                    Empresa registrada
                </label>

                <select class="form-select"
                        id="selectorEmpresa"
                        name="empresa_id"
                        onchange="cambiarEmpresa(this.value)">

                    <option value=""
                        @selected($esNueva || !$empresaSeleccionada)>
                        Nueva empresa
                    </option>

                    @foreach ($empresas as $empresa)

                        <option value="{{ $empresa->id }}"
                            @selected(
                                !$esNueva &&
                                $empresaSeleccionada?->id === $empresa->id
                            )>

                            {{ $empresa->nombre }}

                        </option>

                    @endforeach

                </select>

                <div class="form-text">
                    Seleccioná una empresa para editarla o
                    elegí Nueva empresa para registrarla.
                </div>

            </div>

            <!-- INFORMACIÓN GENERAL -->
            <div class="row g-3">

                <!-- NOMBRE LEGAL -->
                <div class="col-md-6">

                    <label for="nombre"
                           class="form-label">
                        Nombre legal
                        <span class="text-danger">*</span>
                    </label>

                    <input type="text"
                           id="nombre"
                           name="nombre"
                           class="form-control @error('nombre') is-invalid @enderror"
                           value="{{ old('nombre', $empresaSeleccionada?->nombre) }}"
                           maxlength="255"
                           required>

                    @error('nombre')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

                <!-- NOMBRE COMERCIAL -->
                <div class="col-md-6">

                    <label for="nombre_comercial"
                           class="form-label">
                        Nombre comercial
                    </label>

                    <input type="text"
                           id="nombre_comercial"
                           name="nombre_comercial"
                           class="form-control"
                           value="{{ old('nombre_comercial', $empresaSeleccionada?->nombre_comercial) }}"
                           maxlength="255">

                </div>

                <!-- REPRESENTANTE LEGAL -->
                <div class="col-md-6">

                    <label for="representante_legal"
                           class="form-label">
                        Representante legal
                    </label>

                    <input type="text"
                           id="representante_legal"
                           name="representante_legal"
                           class="form-control"
                           value="{{ old('representante_legal', $empresaSeleccionada?->representante_legal) }}"
                           maxlength="255">

                </div>

                <!-- NIT -->
                <div class="col-md-6">

                    <label for="nit"
                           class="form-label">
                        NIT
                    </label>

                    <input type="text"
                           id="nit"
                           name="nit"
                           class="form-control"
                           value="{{ old('nit', $empresaSeleccionada?->nit) }}"
                           maxlength="255">

                </div>

                <!-- MONEDA -->
                <div class="col-md-6">

                    <label for="moneda_visual"
                           class="form-label">
                        Moneda
                    </label>

                    <input type="text"
                           id="moneda_visual"
                           class="form-control"
                           value="USD ($)"
                           disabled>

                    <input type="hidden"
                           name="moneda"
                           value="USD">

                </div>

                <!-- ESTADO -->
                <div class="col-md-6">

                    <label for="activo"
                           class="form-label">
                        Estado
                    </label>

                    <select name="activo"
                            id="activo"
                            class="form-select">

                        <option value="1"
                            @selected($estadoActual == 1)>
                            Activa
                        </option>

                        <option value="0"
                            @selected($estadoActual == 0)>
                            Inactiva
                        </option>

                    </select>

                </div>

                <!-- ACTIVIDAD ECONÓMICA -->
                <div class="col-12">

                    <label for="actividad_economica"
                           class="form-label">
                        Actividad económica
                    </label>

                    <textarea name="actividad_economica"
                              id="actividad_economica"
                              class="form-control"
                              rows="3"
                              placeholder="Describí la actividad principal de la empresa">{{ old('actividad_economica', $empresaSeleccionada?->actividad_economica) }}</textarea>

                </div>

                <!-- DIRECCIÓN -->
                <div class="col-12">

                    <label for="direccion"
                           class="form-label">
                        Dirección
                    </label>

                    <textarea name="direccion"
                              id="direccion"
                              class="form-control"
                              rows="3"
                              placeholder="Ingresá la dirección de la empresa">{{ old('direccion', $empresaSeleccionada?->direccion) }}</textarea>

                </div>

            </div>

            <!-- BOTÓN GUARDAR -->
            <div class="d-flex justify-content-end mt-4">

                <button type="submit"
                        class="btn btn-primary px-4">

                    <i class="bi bi-floppy me-2"></i>

                    {{ $esNueva || !$empresaSeleccionada
                        ? 'Registrar empresa'
                        : 'Guardar cambios' }}

                </button>

            </div>

        </form>

    </div>

</div>

<!-- CAMBIAR EMPRESA SIN PERDER LA PESTAÑA -->
<script>
function cambiarEmpresa(id) {

    const url = new URL(window.location.href);
    url.searchParams.set('tab', 'organizacion');

    if (id) {
        url.searchParams.set('empresa_id', id);
    } else {
        url.searchParams.set('empresa_id', 'nueva');
    }

    window.location.href = url.toString();

}
</script>
