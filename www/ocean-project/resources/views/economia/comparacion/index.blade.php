@extends('layouts.app')

@section('title', 'Comparación económica')

@section('content')
<div class="container-fluid">

    <h1 class="fw-bold">Comparación económica</h1>
    <p class="text-muted">Análisis y selección de alternativas de inversión.</p>

    <a href="{{ route('economia.index') }}"
       class="btn btn-outline-secondary mb-3">Volver</a>

    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('economia.comparacion.index') }}">
                <div class="row g-3">

                    @foreach(['a', 'b'] as $clave)
                        <div class="col-md-6">
                            <label class="form-label">
                                Alternativa {{ strtoupper($clave) }}
                            </label>
                            <select name="alternativa_{{ $clave }}" class="form-select" required>
                                <option value="">Seleccione</option>
                                @foreach($alternativas as $alt)
                                    <option value="{{ $alt->id }}"
                                        @selected(request('alternativa_'.$clave) == $alt->id)>
                                        {{ $alt->estudioInversion->nombre }} — {{ $alt->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach

                    <div class="col-md-4">
                        <label class="form-label">Tipo de evaluación</label>
                        <select name="tipo" class="form-select">
                            <option value="antes_impuestos"
                                @selected(request('tipo') === 'antes_impuestos')>
                                Antes de impuestos
                            </option>
                            <option value="despues_impuestos"
                                @selected(request('tipo') === 'despues_impuestos')>
                                Después de impuestos
                            </option>
                        </select>
                    </div>

                    @foreach(['a', 'b'] as $clave)
                        <div class="col-md-4">
                            <label class="form-label">
                                Depreciación {{ strtoupper($clave) }}
                            </label>
                            <select name="metodo_{{ $clave }}" class="form-select">
                                <option value="linea_recta"
                                    @selected(request('metodo_'.$clave) === 'linea_recta')>
                                    Línea recta
                                </option>
                                <option value="suma_digitos"
                                    @selected(request('metodo_'.$clave) === 'suma_digitos')>
                                    Suma de dígitos
                                </option>
                            </select>
                        </div>
                    @endforeach

                </div>

                <p class="small text-muted mt-3">
                    La depreciación solo se aplica a activos en evaluaciones fiscales.
                </p>

                <button class="btn btn-primary">
                    Comparar alternativas
                </button>
            </form>
        </div>
    </div>

    @if($resultado)

        @php
            $a = $resultado['alternativa_a'];
            $b = $resultado['alternativa_b'];
            $ea = $resultado['datos_a']['evaluacion'];
            $eb = $resultado['datos_b']['evaluacion'];
            $inc = $resultado['incremental'];
            $estudio = $resultado['estudio'];
        @endphp

        <div class="card shadow-sm mb-4">
            <div class="card-body">

                <h4>Resultados comparativos</h4>

                <p>
                    TMAR: {{ $estudio->tasa_descuento }}% |
                    Horizonte: {{ $estudio->horizonte_anios }} años |
                    Moneda: {{ $estudio->moneda }}
                </p>

                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>Indicador</th>
                                <th>{{ $a->nombre }}</th>
                                <th>{{ $b->nombre }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach([
                                'vpn' => 'VPN',
                                'tir' => 'TIR (%)',
                                'caue' => 'CAUE',
                                'relacion_beneficio_costo' => 'B/C',
                                'periodo_recuperacion' => 'Recuperación (años)'
                            ] as $campo => $nombre)
                                <tr>
                                    <th>{{ $nombre }}</th>
                                    @foreach([$ea, $eb] as $e)
                                        <td>
                                            {{ $e[$campo] === null
                                                ? 'No aplica'
                                                : number_format($e[$campo],
                                                    $campo === 'relacion_beneficio_costo' ? 4 : 2) }}
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                            <tr>
                                <th>Depreciación</th>
                                <td>{{ str_replace('_', ' ', $ea['metodo_depreciacion']) }}</td>
                                <td>{{ str_replace('_', ' ', $eb['metodo_depreciacion']) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="alert alert-success">
                    @if($resultado['recomendada'])
                        <h5>Alternativa recomendada</h5>
                        <strong>{{ $resultado['recomendada']->nombre }}</strong>
                        <p class="mb-0">
                            Presenta el mayor VPN, con una ventaja en valor presente de
                            {{ $estudio->moneda }}
                            {{ number_format($resultado['ahorro_presente'], 2) }}.
                        </p>
                    @else
                        Las alternativas son económicamente equivalentes.
                    @endif
                </div>

                <p class="small text-muted">
                    Se supone que ambas alternativas ofrecen servicios equivalentes
                    y son mutuamente excluyentes. Para alternativas de costos
                    se prefiere el menor CAUE. La evaluación fiscal supone
                    suficiente renta gravable para aprovechar las deducciones.
                </p>

            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-body">

                <h4>Análisis incremental</h4>
                <p>{{ $inc['mayor'] }} menos {{ $inc['menor'] }}</p>

                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>Año</th>
                                <th>{{ $a->nombre }}</th>
                                <th>{{ $b->nombre }}</th>
                                <th>Flujo incremental</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($inc['flujos'] as $periodo => $monto)
                                <tr>
                                    <td>{{ $periodo }}</td>
                                    <td>{{ number_format($resultado['datos_a']['flujos'][$periodo], 2) }}</td>
                                    <td>{{ number_format($resultado['datos_b']['flujos'][$periodo], 2) }}</td>
                                    <td>{{ number_format($monto, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="row g-3">
                    @foreach([
                        'vpn' => 'VPN incremental',
                        'tir' => 'TIR incremental (%)',
                        'caue' => 'CAUE incremental',
                        'bc' => 'B/C incremental'
                    ] as $campo => $nombre)
                        <div class="col-md-3">
                            <div class="border rounded p-3">
                                <small>{{ $nombre }}</small>
                                <h5 class="mt-2">
                                    {{ $inc[$campo] === null
                                        ? 'No aplica'
                                        : number_format($inc[$campo],
                                            $campo === 'bc' ? 4 : 2) }}
                                </h5>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="alert alert-info mt-3">
                    @if($inc['vpn'] > 0.005)
                        La inversión adicional se justifica económicamente.
                    @elseif($inc['vpn'] < -0.005)
                        La inversión adicional no se justifica económicamente.
                    @else
                        Existe equivalencia económica.
                    @endif
                </div>

                <p class="small text-muted">
                    B/C incremental: valor presente de los flujos incrementales
                    positivos dividido entre el valor presente de los negativos.
                </p>

            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-body">

                <h4>Análisis de sensibilidad</h4>

                <p class="text-muted">
                    Variación de la TMAR en cinco puntos porcentuales,
                    manteniendo constantes los flujos.
                </p>

                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>TMAR</th>
                                <th>VPN A</th>
                                <th>VPN B</th>
                                <th>CAUE A</th>
                                <th>CAUE B</th>
                                <th>Recomendación</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($resultado['sensibilidad'] as $fila)
                                <tr>
                                    <td>{{ number_format($fila['tasa'], 2) }}%</td>
                                    <td>{{ number_format($fila['vpn_a'], 2) }}</td>
                                    <td>{{ number_format($fila['vpn_b'], 2) }}</td>
                                    <td>{{ number_format($fila['caue_a'], 2) }}</td>
                                    <td>{{ number_format($fila['caue_b'], 2) }}</td>
                                    <td>{{ $fila['recomendada'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

            </div>
        </div>

    @endif

</div>
@endsection
