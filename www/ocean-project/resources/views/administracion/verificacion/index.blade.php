<div class="card border-0 shadow-sm">
    <div class="card-body">

        <h4 class="mb-3">Auditoría de cálculos economicos</h4>

        <p class="text-muted">
            Comparación de los resultados del sistema
            con la memoria de cálculo manual.
        </p>

        <form method="GET"
              action="{{ route('administracion.index') }}">

            <input type="hidden" name="tab" value="verificacion">

            <div class="row g-3 mb-4">
                <div class="col-md-8">
                    <label class="form-label">
                        Seleccionar alternativa
                    </label>

                    <select name="alternativa_id"
                            class="form-select"
                            required>

                        <option value="">
                            Seleccionar alternativa
                        </option>

                        @foreach($verificacion['alternativas'] as $opcion)
                            <option value="{{ $opcion->id }}"
                                @selected(request('alternativa_id') == $opcion->id)>
                                {{ $opcion->codigo }} - {{ $opcion->nombre }}
                            </option>
                        @endforeach

                    </select>
                </div>

                <div class="col-md-4 d-flex align-items-end">
                    <div class="d-flex gap-2 flex-wrap">

                        <button type="submit" class="btn btn-primary btn-sm">
                            Calcular
                        </button>

                        <a href="{{ route('administracion.index', ['tab' => 'verificacion']) }}"
                            class="btn btn-outline-secondary btn-sm">
                            Limpiar
                        </a>

                    </div>
                </div>
            </div>
        </form>

        @if($verificacion['error'])
            <div class="alert alert-warning">
                {{ $verificacion['error'] }}
            </div>
        @endif

        @if($verificacion['resultado'])
            @php
                $resultado = $verificacion['resultado'];

                $indicadores = [
                    'vpn' => 'VPN ($)',
                    'tir' => 'TIR (%)',
                    'caue' => 'CAUE ($/año)',
                    'relacion_beneficio_costo' => 'B/C',
                    'periodo_recuperacion' => 'Recuperación (años)',
                ];
            @endphp

            <h5 class="mb-3">Resultados de la evaluación</h5>

            <p>
                <strong>Alternativa:</strong>
                {{ $verificacion['alternativa']->nombre }}
            </p>

            <p>
                <strong>Horizonte:</strong>
                {{ $resultado['horizonte_anios'] ?? '—' }} años

                <span class="ms-3">
                    <strong>Tasa:</strong>
                    {{ $resultado['tasa_descuento'] ?? '—' }} %
                </span>
            </p>

            <div class="table-responsive">
                <table class="table table-bordered align-middle"
                       id="tabla-verificacion">

                    <thead class="table-light">
                        <tr>
                            <th>Indicador</th>
                            <th>Resultado sistema</th>
                            <th>Resultado manual</th>
                            <th>Diferencia</th>
                            <th>Estado</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($indicadores as $clave => $nombre)
                            @php
                                $valor = $resultado[$clave] ?? null;
                            @endphp

                            <tr data-sistema="{{ $valor ?? '' }}">

                                <td>{{ $nombre }}</td>

                                <td>
                                    @if($valor !== null && is_numeric($valor))
                                        {{ number_format((float) $valor, 4, '.', ',') }}
                                    @else
                                        No calculable
                                    @endif
                                </td>

                                <td>
                                    <input
                                        type="number"
                                        step="any"
                                        class="form-control valor-manual"
                                        placeholder="Valor manual"
                                    >
                                </td>

                                <td class="diferencia">—</td>

                                <td class="estado">Pendiente</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mb-3">
                <label for="tolerancia" class="form-label">
                    Tolerancia absoluta
                </label>

                <input
                    type="number"
                    id="tolerancia"
                    class="form-control"
                    style="max-width: 180px"
                    min="0"
                    step="any"
                    value="0.01"
                >

                <small class="text-muted">
                    Se aplica a cada indicador en su propia unidad.
                    Los resultados manuales deben provenir
                    de la memoria de cálculo independiente.
                </small>
            </div>

            <button type="button"
                    class="btn btn-outline-secondary"
                    onclick="window.print()">
                Imprimir comparación
            </button>

            <p class="small text-muted mt-3">
                Los valores manuales ingresados no se guardan
                en la base de datos.
            </p>
        @endif

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tabla = document.getElementById('tabla-verificacion');
    const tolerancia = document.getElementById('tolerancia');

    if (!tabla || !tolerancia) return;

    function comparar() {
        const limite = Number(tolerancia.value);

        tabla.querySelectorAll('tbody tr').forEach(function (fila) {
            const manual = fila.querySelector('.valor-manual');
            const diferencia = fila.querySelector('.diferencia');
            const estado = fila.querySelector('.estado');
            const valorSistema = fila.dataset.sistema;

            estado.className = 'estado';

            if (
                manual.value.trim() === '' ||
                valorSistema === '' ||
                tolerancia.value.trim() === '' ||
                !Number.isFinite(limite) ||
                limite < 0
            ) {
                diferencia.textContent = '—';
                estado.textContent = 'Pendiente';
                return;
            }

            const sistema = Number(valorSistema);
            const valorManual = Number(manual.value);

            if (!Number.isFinite(sistema) ||
                !Number.isFinite(valorManual)) {
                diferencia.textContent = '—';
                estado.textContent = 'Pendiente';
                return;
            }

            const resultado = Math.abs(sistema - valorManual);

            diferencia.textContent = resultado.toFixed(4);

            if (resultado <= limite) {
                estado.textContent = 'Coincide';
                estado.className = 'estado text-success fw-bold';
            } else {
                estado.textContent = 'Revisar';
                estado.className = 'estado text-danger fw-bold';
            }
        });
    }

    tabla.addEventListener('input', comparar);
    tolerancia.addEventListener('input', comparar);
});
</script>
