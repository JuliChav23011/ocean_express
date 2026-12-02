@extends('layouts.app')

@section('title', 'Detalle del flujo de efectivo')

@section('content')

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

@php
    $esSalida = in_array($flujo->tipo, ['egreso', 'inversion']);

    $tipos = [
        'ingreso' => 'Ingreso',
        'egreso' => 'Egreso',
        'inversion' => 'Inversión',
        'valor_residual' => 'Valor residual',
        'recuperacion_capital' => 'Recuperación de capital'
    ];

    $estudio = $flujo->alternativaInversion->estudioInversion;
@endphp

<div class="container-fluid py-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">

        <div>

            <h2 class="fw-bold">
                {{ $flujo->concepto }}
            </h2>

            <p class="text-muted mb-0">
                Detalle del flujo de efectivo
            </p>

        </div>

        <div class="d-flex gap-2">

            <a href="{{ route('economia.flujos.index', ['alternativa_id' => $flujo->alternativa_inversion_id]) }}"
               class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left"></i>
                Regresar

            </a>

            <a href="{{ route('economia.flujos.edit', $flujo) }}"
               class="btn btn-warning">

                <i class="bi bi-pencil"></i>
                Editar

            </a>

        </div>

    </div>

    <div class="row g-4 mb-4">

        <div class="col-md-4">

            <div class="card shadow-sm border-0 h-100">

                <div class="card-body">

                    <p class="text-muted">Monto del movimiento</p>

                    <h3 class="{{ $esSalida ? 'text-danger' : 'text-success' }} fw-bold">

                        {{ $esSalida ? '-' : '+' }}

                        {{ $estudio->moneda }}

                        {{ number_format($flujo->monto, 2) }}

                    </h3>

                </div>

            </div>

        </div>

        <div class="col-md-4">

            <div class="card shadow-sm border-0 h-100">

                <div class="card-body">

                    <p class="text-muted">Periodo</p>

                    <h3>Año {{ $flujo->periodo }}</h3>

                </div>

            </div>

        </div>

        <div class="col-md-4">

            <div class="card shadow-sm border-0 h-100">

                <div class="card-body">

                    <p class="text-muted">Tipo de movimiento</p>

                    <h4>{{ $tipos[$flujo->tipo] }}</h4>

                </div>

            </div>

        </div>

    </div>

    <div class="card shadow-sm border-0 mb-4">

        <div class="card-header bg-white">
            <h5 class="mb-0">Información general</h5>
        </div>

        <div class="card-body">

            <p>
                <strong>Empresa:</strong>
                {{ $estudio->empresa->nombre }}
            </p>

            <p>
                <strong>Estudio:</strong>
                {{ $estudio->nombre }}
            </p>

            <p>
                <strong>Alternativa:</strong>

                <a href="{{ route('economia.alternativas.show', $flujo->alternativaInversion) }}">
                    {{ $flujo->alternativaInversion->nombre }}
                </a>
            </p>

            <p>
                <strong>Concepto:</strong>
                {{ $flujo->concepto }}
            </p>

            <p>
                <strong>Descripción:</strong>
                {{ $flujo->descripcion ?? 'Sin descripción' }}
            </p>

        </div>

    </div>

    <div class="card shadow-sm border-0">

        <div class="card-header bg-white">

            <h5 class="mb-0">
                Trazabilidad y evidencias
            </h5>

        </div>

        <div class="card-body">

            <p>
                <strong>Clasificación:</strong>
                {{ ucfirst($flujo->clasificacion_dato) }}
            </p>

            <p>
                <strong>Evidencia:</strong>

                @if($flujo->evidencia)

                    {{ $flujo->evidencia->codigo }} -
                    {{ $flujo->evidencia->titulo }}

                @else

                    Sin evidencia asociada

                @endif

            </p>

            <p>
                <strong>Fecha de referencia:</strong>

                {{ $flujo->fecha_referencia?->format('d/m/Y') ?? 'No registrada' }}
            </p>

            <p>
                <strong>Justificación:</strong>
                {{ $flujo->justificacion ?? 'Sin justificación' }}
            </p>

        </div>

    </div>

</div>

@endsection
