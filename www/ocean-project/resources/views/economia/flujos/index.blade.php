@extends('layouts.app')

@section('title', 'Flujos de efectivo')

@section('content')

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

<div class="container-fluid py-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">

        <div>
            <h2 class="fw-bold">
                <i class="bi bi-cash-stack"></i>
                Flujos de efectivo
            </h2>

            <p class="text-muted mb-0">
                Administración de ingresos, egresos e inversiones.
            </p>
        </div>

        <div class="d-flex gap-2">

            <a href="{{ route('economia.index') }}"
               class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i>
                Regresar
            </a>

            <a href="{{ route('economia.flujos.create', request()->only('alternativa_id')) }}"
               class="btn btn-primary">
                <i class="bi bi-plus-circle"></i>
                Nuevo flujo
            </a>

        </div>

    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="card shadow-sm border-0 mb-4">

        <div class="card-body">

            <form method="GET"
                  action="{{ route('economia.flujos.index') }}">

                <div class="row align-items-end g-3">

                    <div class="col-md-8">

                        <label class="form-label fw-semibold">
                            Alternativa de inversión
                        </label>

                        <select name="alternativa_id"
                                class="form-select">

                            <option value="">
                                Todas las alternativas
                            </option>

                            @foreach($alternativas as $alternativa)

                                <option value="{{ $alternativa->id }}"
                                    @selected(request('alternativa_id') == $alternativa->id)>

                                    {{ $alternativa->codigo }} -
                                    {{ $alternativa->nombre }}

                                    ({{ $alternativa->estudioInversion->nombre }})

                                </option>

                            @endforeach

                        </select>

                    </div>

                    <div class="col-md-4 d-flex gap-2">

                        <button class="btn btn-primary">
                            <i class="bi bi-funnel"></i>
                            Filtrar
                        </button>

                        <a href="{{ route('economia.flujos.index') }}"
                           class="btn btn-outline-secondary">
                            Limpiar
                        </a>

                    </div>

                </div>

            </form>

        </div>

    </div>

    <div class="card shadow-sm border-0">

        <div class="card-header bg-white py-3">
            <h5 class="mb-0">
                Movimientos registrados
            </h5>
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">

                        <tr>
                            <th>Alternativa</th>
                            <th>Periodo</th>
                            <th>Concepto</th>
                            <th>Tipo</th>
                            <th>Monto</th>
                            <th>Clasificación</th>
                            <th>Acciones</th>
                        </tr>

                    </thead>

                    <tbody>

                        @forelse($flujos as $flujo)

                            @php
                                $esSalida = in_array(
                                    $flujo->tipo,
                                    ['egreso', 'inversion']
                                );

                                $tipos = [
                                    'ingreso' => 'Ingreso',
                                    'egreso' => 'Egreso',
                                    'inversion' => 'Inversión',
                                    'valor_residual' => 'Valor residual',
                                    'recuperacion_capital' => 'Recuperación de capital'
                                ];
                            @endphp

                            <tr>

                                <td>
                                    {{ $flujo->alternativaInversion->nombre }}
                                </td>

                                <td>
                                    Año {{ $flujo->periodo }}
                                </td>

                                <td>
                                    {{ $flujo->concepto }}
                                </td>

                                <td>
                                    <span class="badge {{ $esSalida ? 'bg-danger' : 'bg-success' }}">
                                        {{ $tipos[$flujo->tipo] }}
                                    </span>
                                </td>

                                <td class="fw-bold {{ $esSalida ? 'text-danger' : 'text-success' }}">

                                    {{ $esSalida ? '-' : '+' }}

                                    {{ $flujo->alternativaInversion->estudioInversion->moneda }}

                                    {{ number_format($flujo->monto, 2) }}

                                </td>

                                <td>

                                    <span class="badge bg-secondary">
                                        {{ ucfirst($flujo->clasificacion_dato) }}
                                    </span>

                                </td>

                                <td>

                                    <div class="d-flex gap-1">

                                        <a href="{{ route('economia.flujos.show', $flujo) }}"
                                           class="btn btn-sm btn-outline-info"
                                           title="Ver">
                                            <i class="bi bi-eye"></i>
                                        </a>

                                        <a href="{{ route('economia.flujos.edit', $flujo) }}"
                                           class="btn btn-sm btn-outline-warning"
                                           title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </a>

                                        <form method="POST"
                                              action="{{ route('economia.flujos.destroy', $flujo) }}"
                                              onsubmit="return confirm('¿Desea eliminar este flujo de efectivo?')">

                                            @csrf
                                            @method('DELETE')

                                            <button class="btn btn-sm btn-outline-danger"
                                                    title="Eliminar">

                                                <i class="bi bi-trash"></i>

                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="7" class="text-center py-5">

                                    <i class="bi bi-folder2-open fs-1 text-muted"></i>

                                    <p class="text-muted mt-3">
                                        No hay flujos de efectivo registrados.
                                    </p>

                                    <a href="{{ route('economia.flujos.create', request()->only('alternativa_id')) }}"
                                       class="btn btn-primary">

                                        Registrar flujo de efectivo

                                    </a>

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            {{ $flujos->links('pagination::bootstrap-5') }}

        </div>

    </div>

</div>

@endsection
