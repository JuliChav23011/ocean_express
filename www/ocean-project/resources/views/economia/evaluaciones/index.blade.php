@extends('layouts.app')

@section('title', 'Evaluaciones económicas')

@section('content')

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">

        <div>
            <h2 class="fw-bold">Evaluaciones económicas</h2>
            <p class="text-muted mb-0">
                Resultados de los indicadores financieros.
            </p>
        </div>

        <div>
            <a href="{{ route('economia.index') }}"
               class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Volver
            </a>

            <a href="{{ route('economia.alternativas.index') }}"
               class="btn btn-primary">
                <i class="bi bi-calculator"></i> Nueva evaluación
            </a>
        </div>

    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="card border-0 shadow-sm">

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>Alternativa</th>
                            <th>Fecha</th>
                            <th>Tipo</th>
                            <th>VPN</th>
                            <th>TIR</th>
                            <th>CAUE</th>
                            <th>B/C</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($evaluaciones as $evaluacion)

                            @php
                                $moneda = $evaluacion->alternativaInversion
                                    ->estudioInversion->moneda;
                            @endphp

                            <tr>
                                <td>
                                    <strong>
                                        {{ $evaluacion->alternativaInversion->nombre }}
                                    </strong>
                                    <br>
                                    <small class="text-muted">
                                        {{ $evaluacion->alternativaInversion->estudioInversion->nombre }}
                                    </small>
                                </td>

                                <td>
                                    {{ \Carbon\Carbon::parse($evaluacion->fecha_evaluacion)->format('d/m/Y') }}
                                </td>

                                <td>
                                    {{ $evaluacion->tipo_evaluacion === 'antes_impuestos'
                                        ? 'Antes de impuestos'
                                        : 'Después de impuestos' }}
                                </td>

                                <td>
                                    {{ $evaluacion->vpn !== null
                                        ? $moneda . ' ' . number_format($evaluacion->vpn, 2)
                                        : 'No aplica' }}
                                </td>

                                <td>
                                    {{ $evaluacion->tir !== null
                                        ? number_format($evaluacion->tir, 2) . '%'
                                        : 'No aplica' }}
                                </td>

                                <td>
                                    {{ $evaluacion->caue !== null
                                        ? $moneda . ' ' . number_format($evaluacion->caue, 2)
                                        : 'No aplica' }}
                                </td>

                                <td>
                                    {{ $evaluacion->relacion_beneficio_costo !== null
                                        ? number_format($evaluacion->relacion_beneficio_costo, 4)
                                        : 'No aplica' }}
                                </td>

                                <td>
                                    <a href="{{ route('economia.evaluaciones.show', $evaluacion) }}"
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye"></i> Ver
                                    </a>
                                </td>
                            </tr>

                        @empty

                            <tr>
                                <td colspan="8" class="text-center text-muted py-5">
                                    No hay evaluaciones económicas registradas.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            {{ $evaluaciones->links('pagination::bootstrap-5') }}

        </div>

    </div>

</div>

@endsection
