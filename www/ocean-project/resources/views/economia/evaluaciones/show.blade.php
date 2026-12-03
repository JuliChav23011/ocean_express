@extends('layouts.app')

@section('title', 'Resultado de evaluación')

@section('content')

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

@php
    $alternativa = $evaluacion->alternativaInversion;
    $estudio = $alternativa->estudioInversion;
    $moneda = $estudio->moneda;
@endphp

<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">

        <div>
            <h2 class="fw-bold">Resultado de evaluación</h2>
            <p class="text-muted mb-0">
                {{ $alternativa->nombre }}
            </p>
        </div>

        <a href="{{ route('economia.evaluaciones.index') }}"
           class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Volver
        </a>

    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4">

        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">Información de la evaluación</h5>
        </div>

        <div class="card-body">

            <div class="row g-3">

                <div class="col-md-4">
                    <strong>Empresa</strong>
                    <p>{{ $estudio->empresa->nombre }}</p>
                </div>

                <div class="col-md-4">
                    <strong>Estudio</strong>
                    <p>{{ $estudio->nombre }}</p>
                </div>

                <div class="col-md-4">
                    <strong>Alternativa</strong>
                    <p>{{ $alternativa->nombre }}</p>
                </div>

                <div class="col-md-4">
                    <strong>TMAR</strong>
                    <p>{{ number_format($evaluacion->tasa_descuento, 2) }}%</p>
                </div>

                <div class="col-md-4">
                    <strong>Horizonte</strong>
                    <p>{{ $evaluacion->horizonte_anios }} años</p>
                </div>

                <div class="col-md-4">
                    <strong>Tipo de evaluación</strong>
                    <p>
                        {{ $evaluacion->tipo_evaluacion === 'antes_impuestos'
                            ? 'Antes de impuestos'
                            : 'Después de impuestos' }}
                    </p>
                </div>

            </div>

        </div>

    </div>

    <div class="row g-3 mb-4">

        @php
            $indicadores = [
                [
                    'VPN',
                    'Valor presente neto',
                    $evaluacion->vpn !== null
                        ? $moneda . ' ' . number_format($evaluacion->vpn, 2)
                        : 'No aplica',
                    'bi-cash-stack'
                ],
                [
                    'TIR',
                    'Tasa interna de retorno',
                    $evaluacion->tir !== null
                        ? number_format($evaluacion->tir, 2) . '%'
                        : 'No aplica',
                    'bi-percent'
                ],
                [
                    'CAUE',
                    'Costo anual uniforme equivalente',
                    $evaluacion->caue !== null
                        ? $moneda . ' ' . number_format($evaluacion->caue, 2)
                        : 'No aplica',
                    'bi-calendar-check'
                ],
                [
                    'B/C',
                    'Relación beneficio/costo',
                    $evaluacion->relacion_beneficio_costo !== null
                        ? number_format($evaluacion->relacion_beneficio_costo, 4)
                        : 'No aplica',
                    'bi-bar-chart'
                ],
            ];
        @endphp

        @foreach($indicadores as $indicador)

            <div class="col-md-6 col-xl-3">

                <div class="card border-0 shadow-sm h-100">

                    <div class="card-body">

                        <i class="bi {{ $indicador[3] }} fs-2 text-primary"></i>

                        <h5 class="fw-bold mt-3">
                            {{ $indicador[0] }}
                        </h5>

                        <h3 class="fw-bold">
                            {{ $indicador[2] }}
                        </h3>

                        <p class="text-muted mb-0">
                            {{ $indicador[1] }}
                        </p>

                    </div>

                </div>

            </div>

        @endforeach

    </div>

    <div class="card border-0 shadow-sm mb-4">

        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">Información adicional</h5>
        </div>

        <div class="card-body">

            <p>
                <strong>Periodo de recuperación:</strong>

                {{ $evaluacion->periodo_recuperacion !== null
                    ? number_format($evaluacion->periodo_recuperacion, 2) . ' años'
                    : 'No aplica' }}
            </p>

            <p>
                <strong>Verificación cruzada:</strong>

                @if($evaluacion->verificacion_correcta)
                    <span class="badge bg-success">Verificada</span>
                @elseif($evaluacion->observaciones_verificacion !== null)
                    <span class="badge bg-danger">Con diferencias</span>
                @else
                    <span class="badge bg-warning text-dark">
                        Pendiente
                    </span>
                @endif
            </p>

            <p>
                <strong>Conclusión:</strong>

                {{ $evaluacion->conclusion
                    ?: 'Pendiente de comparación de alternativas.' }}
            </p>

            <div class="alert alert-info mb-0">
                En alternativas de costos, un VPN negativo no implica
                necesariamente que la alternativa deba rechazarse.
                La decisión requiere comparar los costos equivalentes.
                La TIR individual puede no existir cuando los flujos
                netos no presentan cambios de signo.
            </div>

        </div>

    </div>


    <div class="mb-4">
        <a href="{{ route('economia.evaluaciones.pdf', $evaluacion) }}"
           class="btn btn-danger">
            <i class="bi bi-file-earmark-pdf"></i>
            Descargar reporte PDF
        </a>
    </div>

    @include('economia.evaluaciones.verificacion')

    <a href="{{ route('economia.alternativas.show', $alternativa) }}"
       class="btn btn-primary">
        Ver alternativa
    </a>

</div>

@endsection
