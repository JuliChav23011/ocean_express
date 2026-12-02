@if($errors->any())

    <div class="alert alert-danger">

        <strong>Revise los siguientes errores:</strong>

        <ul class="mb-0 mt-2">

            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach

        </ul>

    </div>

@endif

<h5 class="fw-bold mb-3">
    <i class="bi bi-info-circle"></i>
    Datos generales
</h5>

<div class="row g-3 mb-4">

    <div class="col-md-8">

        <label class="form-label">Alternativa de inversión *</label>

        <select name="alternativa_inversion_id"
                class="form-select" required>

            <option value="">Seleccione una alternativa</option>

            @foreach($alternativas as $alternativa)

                <option value="{{ $alternativa->id }}"
                    @selected(old('alternativa_inversion_id', $flujo->alternativa_inversion_id ?? $alternativaSeleccionada ?? '') == $alternativa->id)>

                    {{ $alternativa->codigo }} -
                    {{ $alternativa->nombre }}
                    ({{ $alternativa->estudioInversion->horizonte_anios }} años)

                </option>

            @endforeach

        </select>

    </div>

    <div class="col-md-4">

        <label class="form-label">Periodo *</label>

        <input type="number"
               name="periodo"
               class="form-control"
               min="0"
               max="2147483647"
               value="{{ old('periodo', $flujo->periodo ?? 0) }}"
               required>

        <small class="text-muted">
            El año 0 representa el momento inicial.
        </small>

    </div>

    <div class="col-md-6">

        <label class="form-label">Tipo de movimiento *</label>

        <select name="tipo" class="form-select" required>

            <option value="">Seleccione un tipo</option>

            @foreach([
                'ingreso' => 'Ingreso',
                'egreso' => 'Egreso',
                'inversion' => 'Inversión',
                'valor_residual' => 'Valor residual',
                'recuperacion_capital' => 'Recuperación de capital'
            ] as $valor => $nombre)

                <option value="{{ $valor }}"
                    @selected(old('tipo', $flujo->tipo ?? '') == $valor)>

                    {{ $nombre }}

                </option>

            @endforeach

        </select>

    </div>

    <div class="col-md-6">

        <label class="form-label">Monto *</label>

        <input type="number"
               name="monto"
               class="form-control"
               min="0.01"
               max="9999999999999.99"
               step="0.01"
               value="{{ old('monto', $flujo->monto ?? '') }}"
               required>

        <small class="text-muted">
            Ingrese un monto positivo. El signo depende del tipo.
        </small>

    </div>

    <div class="col-md-12">

        <label class="form-label">Concepto *</label>

        <input type="text"
               name="concepto"
               maxlength="200"
               class="form-control"
               value="{{ old('concepto', $flujo->concepto ?? '') }}"
               required>

    </div>

    <div class="col-md-12">

        <label class="form-label">Descripción</label>

        <textarea name="descripcion"
                  class="form-control"
                  rows="3">{{ old('descripcion', $flujo->descripcion ?? '') }}</textarea>

    </div>

</div>

<hr>

<h5 class="fw-bold mb-3">
    <i class="bi bi-file-earmark-text"></i>
    Trazabilidad y evidencias
</h5>

<div class="row g-3 mb-4">

    <div class="col-md-6">

        <label class="form-label">Clasificación del dato *</label>

        <select name="clasificacion_dato"
                class="form-select" required>

            @foreach([
                'real' => 'Real',
                'estimado' => 'Estimado',
                'calculado' => 'Calculado'
            ] as $valor => $nombre)

                <option value="{{ $valor }}"
                    @selected(old('clasificacion_dato', $flujo->clasificacion_dato ?? 'estimado') == $valor)>

                    {{ $nombre }}

                </option>

            @endforeach

        </select>

    </div>

    <div class="col-md-6">

        <label class="form-label">Fecha de referencia</label>

        <input type="date"
               name="fecha_referencia"
               class="form-control"
               value="{{ old('fecha_referencia', isset($flujo) ? $flujo->fecha_referencia?->format('Y-m-d') : '') }}">

    </div>

    <div class="col-md-12">

        <label class="form-label">Evidencia documental</label>

        <select name="evidencia_id" class="form-select">

            <option value="">Sin evidencia seleccionada</option>

            @foreach($evidencias as $evidencia)

                <option value="{{ $evidencia->id }}"
                    @selected(old('evidencia_id', $flujo->evidencia_id ?? '') == $evidencia->id)>

                    {{ $evidencia->codigo }} -
                    {{ $evidencia->titulo }}

                </option>

            @endforeach

        </select>

        <small class="text-muted">
            Obligatoria cuando el dato es real.
        </small>

    </div>

    <div class="col-md-12">

        <label class="form-label">Justificación</label>

        <textarea name="justificacion"
                  class="form-control"
                  rows="4">{{ old('justificacion', $flujo->justificacion ?? '') }}</textarea>

        <small class="text-muted">
            Obligatoria para datos estimados o calculados.
        </small>

    </div>

</div>

<div class="d-flex justify-content-end gap-2">

    <a href="{{ route('economia.flujos.index') }}"
       class="btn btn-outline-secondary">

        Cancelar

    </a>

    <button type="submit"
            class="btn btn-primary"
            @disabled($alternativas->isEmpty())>

        <i class="bi bi-save"></i>
        Guardar flujo

    </button>

</div>
