@extends('layouts.app')

@section('title', 'Evaluación después de impuestos')

@section('content')

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

@php
    $e = $resultado['evaluacion'];
    $moneda = $alternativa->estudioInversion->moneda;
@endphp

<div class="container-fluid py-4">

    <h2 class="fw-bold">Evaluación después de impuestos</h2>
    <p class="text-muted">{{ $alternativa->nombre }}</p>

    <a href="{{ route('economia.alternativas.show', $alternativa) }}"
       class="btn btn-outline-secondary mb-3">Volver</a>

    @if($errors->any())
        <div class="alert alert-danger">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <p>TMAR: <strong>{{ $e['tasa_descuento'] }}%</strong></p>
            <p>Impuesto: <strong>{{ $resultado['tasa_impuesto'] }}%</strong></p>
            <p>Horizonte: <strong>{{ $e['horizonte_anios'] }} años</strong></p>

            @if($alternativa->tipo === 'compra_activo')
                <form method="GET">
                    <label class="form-label">Método de depreciación</label>
                    <select name="metodo" class="form-select mb-3">
                        <option value="linea_recta" @selected($metodo === 'linea_recta')>
                            Línea recta
                        </option>
                        <option value="suma_digitos" @selected($metodo === 'suma_digitos')>
                            Suma de dígitos
                        </option>
                    </select>
                    <button class="btn btn-primary">Calcular</button>
                </form>
            @else
                <p>Depreciación: No aplica</p>
            @endif

        </div>
    </div>

    <div class="row g-3 mb-4">

        @foreach([
            'VPN' => 'vpn',
            'TIR (%)' => 'tir',
            'CAUE (costo anual)' => 'caue',
            'Beneficio/Costo' => 'relacion_beneficio_costo'
        ] as $nombre => $campo)

            <div class="col-md-6 col-xl-3">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body">
                        <strong>{{ $nombre }}</strong>
                        <h3 class="text-primary mt-2">
                            @if($e[$campo] === null)
                                No aplica
                            @else
                                {{ in_array($campo, ['vpn','caue']) ? $moneda : '' }}
                                {{ number_format($e[$campo], in_array($campo, ['tir','relacion_beneficio_costo']) ? 4 : 2) }}
                            @endif
                        </h3>
                    </div>
                </div>
            </div>

        @endforeach

    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <h5 class="fw-bold">Flujos después de impuestos</h5>
            <p>Valores expresados en {{ $moneda }}</p>

            <div class="table-responsive">
                <table class="table table-bordered align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>Año</th>
                            <th>Ingresos</th>
                            <th>Egresos</th>
                            <th>Inversión</th>
                            <th>Residual</th>
                            <th>Recuperación</th>
                            <th>Depreciación</th>
                            <th>Utilidad gravable</th>
                            <th>Impuesto</th>
                            <th>Flujo neto</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($resultado['tabla'] as $fila)
                            <tr>
                                <td>{{ $fila['periodo'] }}</td>

                                @foreach([
                                    'ingresos','egresos','inversion',
                                    'residual','recuperacion','depreciacion',
                                    'utilidad_gravable','impuesto','flujo_neto'
                                ] as $campo)
                                    <td>{{ number_format($fila[$campo], 2) }}</td>
                                @endforeach

                            </tr>
                        @endforeach
                    </tbody>

                </table>
            </div>

        </div>
    </div>

    <div class="alert alert-info">
        Se supone que la empresa dispone de suficiente renta gravable
        para aprovechar las deducciones fiscales. Un impuesto negativo
        representa un ahorro fiscal proyectado, no una devolución garantizada.
        La depreciación no constituye una salida de efectivo.
    </div>

    <form method="POST"
          action="{{ route('economia.fiscal.store', $alternativa) }}">
        @csrf
        <input type="hidden" name="metodo" value="{{ $metodo }}">
        <button class="btn btn-success">
            Guardar evaluación
        </button>
    </form>

</div>

@endsection
