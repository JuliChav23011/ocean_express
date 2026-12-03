@extends('layouts.app')

@section('title', 'Vida economica')

@section('content')
<div class="container-fluid py-4">

    <h2>Vida económica, retiro y reemplazo</h2>

    <p class="text-muted">
        Evaluación del costo anual equivalente de los activos.
    </p>

    <a href="{{ route('economia.index') }}"
       class="btn btn-outline-secondary mb-4">
        Volver
    </a>

    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form method="GET" action="{{ route('economia.vida.index') }}">

        <input type="hidden" name="calcular" value="1">

        <div class="card shadow-sm mb-4">
            <div class="card-body">

                <h4>Datos del activo</h4>

                <div class="row g-3 mb-4">

                    <div class="col-md-6">
                        <label class="form-label">
                            Inversión o valor de mercado actual (USD)
                        </label>

                        <input type="number"
                               name="inversion"
                               class="form-control"
                               min="0" step="0.01"
                               value="{{ old('inversion', request('inversion')) }}"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">TMAR (%)</label>

                        <input type="number"
                               name="tasa"
                               class="form-control"
                               min="0" max="100" step="0.01"
                               value="{{ old('tasa', request('tasa')) }}"
                               required>
                    </div>

                </div>

                <h5>Costos y valores de mercado por año</h5>

                <div class="table-responsive">
                    <table class="table table-bordered">

                        <thead class="table-light">
                            <tr>
                                <th>Año</th>
                                <th>Costo operativo</th>
                                <th>Valor de mercado al retiro</th>
                            </tr>
                        </thead>

                        <tbody id="periodos">

                            @foreach(old('periodos', request('periodos', array_fill(0, 4, ['costo' => '', 'residual' => '']))) as $i => $periodo)

                                <tr>
                                    <td>{{ $loop->iteration }}</td>

                                    <td>
                                        <input type="number"
                                               class="form-control"
                                               name="periodos[{{ $loop->index }}][costo]"
                                               value="{{ $periodo['costo'] ?? '' }}"
                                               min="0" step="0.01"
                                               required>
                                    </td>

                                    <td>
                                        <input type="number"
                                               class="form-control"
                                               name="periodos[{{ $loop->index }}][residual]"
                                               value="{{ $periodo['residual'] ?? '' }}"
                                               min="0" step="0.01"
                                               required>
                                    </td>
                                </tr>

                            @endforeach

                        </tbody>

                    </table>
                </div>

                <button type="button"
                        class="btn btn-outline-primary"
                        onclick="agregarPeriodo()">
                    Agregar año
                </button>

                <button type="button"
                        class="btn btn-outline-danger"
                        onclick="quitarPeriodo()">
                    Quitar año
                </button>

                <div class="mt-3">
                    <label class="form-label">
                        Justificación y fuente de los datos
                    </label>

                    <textarea name="justificacion"
                              class="form-control"
                              rows="3"
                              required>{{ old('justificacion', request('justificacion')) }}</textarea>
                </div>

            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-body">

                <h4>Análisis de reemplazo</h4>

                <p class="text-muted">
                    Opcional. Compare costos anuales equivalentes
                    de alternativas que proporcionen el mismo servicio.
                </p>

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">
                            CAUE de conservar el activo
                        </label>

                        <input type="number"
                               name="caue_actual"
                               class="form-control"
                               min="0" step="0.01"
                               value="{{ old('caue_actual', request('caue_actual')) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">
                            CAUE de la alternativa sustituta
                        </label>

                        <input type="number"
                               name="caue_nuevo"
                               class="form-control"
                               min="0" step="0.01"
                               value="{{ old('caue_nuevo', request('caue_nuevo')) }}">
                    </div>

                </div>

            </div>
        </div>

        <button class="btn btn-primary mb-4">
            Calcular
        </button>

        <a href="{{ route('economia.vida.index') }}"
           class="btn btn-outline-secondary mb-4">
            Limpiar
        </a>

    </form>

    @if($resultado)

        <div class="card shadow-sm mb-4">
            <div class="card-body">

                <h4>Resultados de vida económica</h4>

                <div class="table-responsive">
                    <table class="table table-bordered">

                        <thead class="table-light">
                            <tr>
                                <th>Año de retiro</th>
                                <th>Costo operativo</th>
                                <th>Valor de mercado</th>
                                <th>VPN</th>
                                <th>CAUE</th>
                            </tr>
                        </thead>

                        <tbody>

                            @foreach($resultado['periodos'] as $fila)

                                <tr class="{{ $fila['anio'] == $resultado['vida_economica'] ? 'table-success' : '' }}">

                                    <td>{{ $fila['anio'] }}</td>
                                    <td>{{ number_format($fila['costo'], 2) }}</td>
                                    <td>{{ number_format($fila['residual'], 2) }}</td>
                                    <td>{{ number_format($fila['vpn'], 2) }}</td>
                                    <td>{{ number_format($fila['caue'], 2) }}</td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>
                </div>

                <div class="alert alert-success">
                    <strong>Vida económica:</strong>
                    {{ $resultado['vida_economica'] }} años
                    <br>

                    <strong>CAUE mínimo:</strong>
                    USD {{ number_format($resultado['caue_minimo'], 2) }}
                </div>

                <p class="text-muted">
                    El año recomendado de retiro corresponde al menor
                    costo anual equivalente dentro de los periodos evaluados.
                    Análisis antes de impuestos.
                </p>

            </div>
        </div>

    @endif

    @if($reemplazo)

        <div class="card shadow-sm mb-4">
            <div class="card-body">

                <h4>Resultado de reemplazo</h4>

                <p>
                    CAUE actual:
                    USD {{ number_format($reemplazo['caue_actual'], 2) }}
                </p>

                <p>
                    CAUE sustituto:
                    USD {{ number_format($reemplazo['caue_nuevo'], 2) }}
                </p>

                <p>
                    Ahorro anual por sustitución:
                    USD {{ number_format($reemplazo['ahorro_anual'], 2) }}
                </p>

                <div class="alert alert-info">
                    <strong>Recomendación:</strong>
                    {{ $reemplazo['recomendacion'] }}
                </div>

            </div>
        </div>

    @endif

</div>

<script>
function agregarPeriodo() {
    const tabla = document.getElementById('periodos');
    const i = tabla.rows.length;

    if (i >= 30) return;

    const fila = tabla.insertRow();

    fila.innerHTML = `
        <td>${i + 1}</td>
        <td>
            <input type="number"
                   name="periodos[${i}][costo]"
                   class="form-control"
                   min="0" step="0.01" required>
        </td>
        <td>
            <input type="number"
                   name="periodos[${i}][residual]"
                   class="form-control"
                   min="0" step="0.01" required>
        </td>
    `;
}

function quitarPeriodo() {
    const tabla = document.getElementById('periodos');

    if (tabla.rows.length > 1) {
        tabla.deleteRow(tabla.rows.length - 1);
    }
}
</script>

@endsection
