@extends('layouts.app')

@section('title', 'Cálculo de depreciación')

@section('content')

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

@php
    $moneda = $alternativa->estudioInversion->moneda;
@endphp

<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold">Cálculo de depreciación</h2>
            <p class="text-muted">{{ $alternativa->nombre }}</p>
        </div>

        <a href="{{ route('economia.depreciacion.index') }}"
           class="btn btn-outline-secondary">
            Volver
        </a>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white">
            <h5 class="fw-bold mb-0">Información de la alternativa</h5>
        </div>

        <div class="card-body">
            <div class="row g-3">

                <div class="col-md-4">
                    <strong>Empresa</strong>
                    <p>{{ $alternativa->estudioInversion->empresa->nombre }}</p>
                </div>

                <div class="col-md-4">
                    <strong>Alternativa</strong>
                    <p>{{ $alternativa->nombre }}</p>
                </div>

                <div class="col-md-4">
                    <strong>Costo de adquisición</strong>
                    <p>{{ $moneda }} {{ number_format($alternativa->inversion_inicial, 2) }}</p>
                </div>

                <div class="col-md-4">
                    <strong>Valor residual</strong>
                    <p>{{ $moneda }} {{ number_format($alternativa->valor_residual, 2) }}</p>
                </div>

                <div class="col-md-4">
                    <strong>Vida útil</strong>
                    <p>{{ $alternativa->vida_util_anios ? $alternativa->vida_util_anios . ' años' : 'No aplica' }}</p>
                </div>

                <div class="col-md-4">
                    <strong>Base depreciable</strong>
                    <p>
                        @if(count($resultados))
                            {{ $moneda }}
                            {{ number_format(reset($resultados)['base_depreciable'], 2) }}
                        @else
                            No aplica
                        @endif
                    </p>
                </div>

            </div>
        </div>
    </div>

    @if($mensaje)
        <div class="alert alert-info">
            {{ $mensaje }}
        </div>
    @endif

    @foreach($resultados as $nombre => $resultado)

        <div class="card shadow-sm border-0 mb-4">

            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0">{{ $nombre }}</h5>
            </div>

            <div class="card-body">

                @if($resultado['metodo'] === 'linea_recta')
                    <p class="text-muted">
                        Depreciación = Base depreciable / Vida útil.
                    </p>
                @else
                    <p class="text-muted">
                        Depreciación = Base depreciable × (Vida restante / Suma de dígitos).
                    </p>
                @endif

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">

                        <thead class="table-light">
                            <tr>
                                <th>Año</th>
                                <th>Valor inicial</th>
                                <th>Depreciación anual</th>
                                <th>Depreciación acumulada</th>
                                <th>Valor en libros</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($resultado['tabla'] as $fila)
                                <tr>
                                    <td>{{ $fila['anio'] }}</td>

                                    @foreach(['valor_inicial', 'depreciacion', 'depreciacion_acumulada', 'valor_en_libros'] as $campo)
                                        <td>
                                            {{ $moneda }}
                                            {{ number_format($fila[$campo], 2) }}
                                        </td>
                                    @endforeach

                                </tr>
                            @endforeach
                        </tbody>

                    </table>
                </div>

                <div class="row g-3 mt-2">

                    <div class="col-md-6">
                        <div class="bg-light rounded p-3">
                            <strong>Depreciación total</strong>
                            <h4 class="text-primary fw-bold mt-2">
                                {{ $moneda }}
                                {{ number_format($resultado['depreciacion_total'], 2) }}
                            </h4>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="bg-light rounded p-3">
                            <strong>Valor final en libros</strong>
                            <h4 class="text-success fw-bold mt-2">
                                {{ $moneda }}
                                {{ number_format($resultado['valor_final_libros'], 2) }}
                            </h4>
                        </div>
                    </div>

                </div>

            </div>
        </div>

    @endforeach

    @if(count($resultados))
        <div class="alert alert-info">
            Ambos métodos distribuyen la misma base depreciable.
            La línea recta distribuye el costo uniformemente,
            mientras que la suma de dígitos concentra una mayor
            depreciación en los primeros años.

            <hr>

            Estos cálculos corresponden a una proyección económica
            y no generan registros contables.
        </div>
    @endif

    <a href="{{ route('economia.alternativas.show', $alternativa) }}"
       class="btn btn-primary">
        Ver alternativa
    </a>

</div>

@endsection
