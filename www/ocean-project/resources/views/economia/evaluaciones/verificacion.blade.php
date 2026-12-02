<div class="card border-0 shadow-sm mb-4">

    <div class="card-header bg-white py-3">
        <h5 class="fw-bold mb-0">Verificación cruzada</h5>
    </div>

    <div class="card-body">

        <p class="text-muted">
            Compare los resultados del sistema con los cálculos manuales.
            Ingrese los valores obtenidos en la memoria de cálculo.
        </p>

        @if($errors->any())
            <div class="alert alert-danger">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <p>
            <strong>Método de depreciación:</strong>
            {{ str_replace('_', ' ', $evaluacion->metodo_depreciacion) }}
        </p>

        <form method="POST"
              action="{{ route('economia.evaluaciones.verificar', $evaluacion) }}">

            @csrf

            @php
                $campos = [
                    ['VPN', 'vpn', 'vpn_manual', 2, 0.01],
                    ['TIR (%)', 'tir', 'tir_manual', 4, 0.01],
                    ['CAUE', 'caue', 'caue_manual', 2, 0.01],
                    ['B/C', 'relacion_beneficio_costo', 'bc_manual', 4, 0.0001],
                ];
            @endphp

            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Indicador</th>
                            <th>Sistema</th>
                            <th>Cálculo manual</th>
                            <th>Diferencia</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>

                        @foreach($campos as [$nombre, $campo, $manual, $decimales, $tolerancia])

                            @php
                                $sistema = $evaluacion->$campo;
                                $valor = $evaluacion->$manual;

                                $diferencia = $sistema !== null && $valor !== null
                                    ? abs((float)$sistema - (float)$valor)
                                    : null;
                            @endphp

                            <tr>
                                <th>{{ $nombre }}</th>

                                <td>
                                    {{ $sistema === null
                                        ? 'No aplica'
                                        : number_format($sistema, $decimales) }}
                                </td>

                                <td>
                                    @if($sistema !== null)
                                        <input type="number"
                                               step="{{ $decimales === 2 ? '0.01' : '0.0001' }}"
                                               name="{{ $manual }}"
                                               class="form-control"
                                               value="{{ old($manual, $valor) }}"
                                               required>
                                    @else
                                        No aplica
                                    @endif
                                </td>

                                <td>
                                    {{ $diferencia === null
                                        ? '—'
                                        : number_format($diferencia, $decimales) }}
                                </td>

                                <td>
                                    @if($sistema === null)
                                        <span class="badge bg-secondary">
                                            No aplica
                                        </span>
                                    @elseif($diferencia === null)
                                        <span class="badge bg-warning text-dark">
                                            Pendiente
                                        </span>
                                    @elseif($diferencia <= $tolerancia + 0.00000001)
                                        <span class="badge bg-success">
                                            Correcto
                                        </span>
                                    @else
                                        <span class="badge bg-danger">
                                            Diferencia
                                        </span>
                                    @endif
                                </td>
                            </tr>

                        @endforeach

                    </tbody>
                </table>
            </div>

            <div class="mb-3">
                <label class="form-label">Observaciones y referencia del cálculo manual</label>

                <textarea name="observaciones_verificacion"
                          class="form-control"
                          rows="3"
                          required>{{ old('observaciones_verificacion', $evaluacion->observaciones_verificacion) }}</textarea>
            </div>

            <p class="small text-muted">
                Tolerancias: VPN y CAUE 0.01, TIR 0.01 puntos porcentuales
                y B/C 0.0001.
            </p>

            <button type="submit" class="btn btn-primary">
                Guardar verificación
            </button>

        </form>

    </div>

</div>
