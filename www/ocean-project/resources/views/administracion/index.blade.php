@extends('layouts.app')

@section('title', 'Administración - Ocean Express')

@section('content')

<div class="alert alert-info mb-4">
    @if ($periodoDashboard)
        <strong>Período contable seleccionado:</strong>
        {{ $periodoDashboard->nombre }}

        <span class="badge bg-secondary ms-2">
            {{ ucfirst($periodoDashboard->estado) }}
        </span>

        <div class="small mt-1">
            Desde
            {{ \Carbon\Carbon::parse($periodoDashboard->fecha_inicio)->format('d/m/Y') }}
            hasta
            {{ \Carbon\Carbon::parse($periodoDashboard->fecha_fin)->format('d/m/Y') }}
        </div>
    @else
        No existe un período contable registrado.
    @endif
</div>

<div class="container-fluid">

    <h1 class="page-title">Administración</h1>

    <p class="page-subtitle">
        Configuración y gestión general de Ocean Express.
    </p>

    <!-- Pestañas de administración -->
    @include('administracion.partials.tabs')

    <!-- Contenido de las pestañas -->
    <div class="tab-content ocean-tab-content"
         id="adminTabsContent">

        <!-- Usuarios y roles -->
        <div class="tab-pane fade show active"
            id="usuarios"
            role="tabpanel"
            aria-labelledby="usuarios-tab">

            @can('manage-users')
                @include('administracion.usuarios.index')
            @else
                <div class="alert alert-warning">
                    No tienes permisos para administrar usuarios.
                </div>
            @endcan

        </div>

        <!-- Organización -->
        <div class="tab-pane fade"
             id="organizacion"
             role="tabpanel"
             aria-labelledby="organizacion-tab">

            @include('administracion.organizacion.index')

        </div>
        <div
            class="tab-pane fade"
            id="verificacion"
            role="tabpanel"
            aria-labelledby="verificacion-tab">
            @can('manage-users')
                @include('administracion.verificacion.index')
            @endcan
        </div>

    </div>

</div>
<script>
document.addEventListener('DOMContentLoaded', function () {

    const parametros = new URLSearchParams(window.location.search);
    const pestaña = parametros.get('tab');

    const pestañasValidas = ['usuarios', 'organizacion', 'verificacion'];

    if (pestañasValidas.includes(pestaña)) {

        const boton = document.getElementById(pestaña + '-tab');

        if (boton) {
            // Activar la pestaña indicada en la URL
            document.querySelectorAll('#adminTabs .nav-link').forEach(function (elemento) {
                elemento.classList.remove('active');
                elemento.setAttribute('aria-selected', 'false');
            });

            document.querySelectorAll('#adminTabsContent > .tab-pane').forEach(function (elemento) {
                elemento.classList.remove('show', 'active');
            });

            boton.classList.add('active');
            boton.setAttribute('aria-selected', 'true');

            const contenido = document.getElementById(pestaña);

            if (contenido) {
                contenido.classList.add('show', 'active');
            }
        }
    }

    // Recordar la pestaña cuando se cambia manualmente
    document.querySelectorAll('#adminTabs [data-bs-toggle="tab"]').forEach(function (boton) {

        boton.addEventListener('shown.bs.tab', function (evento) {

            const destino = evento.target.getAttribute('data-bs-target');

            if (destino) {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', destino.replace('#', ''));
                window.history.replaceState({}, '', url);
            }

        });

    });

});
</script>

@endsection
