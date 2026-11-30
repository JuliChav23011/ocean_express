@extends('layouts.app')

@section('title', 'Hoja de Costos ' . $orden->numero_orden . ' - Ocean Express')

@section('content')
    {{-- Encabezado --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <a href="{{ route('costos.index', ['tab' => 'ordenes']) }}" class="text-decoration-none small fw-semibold">
                <i class="bi bi-arrow-left me-1"></i> Volver a Órdenes de Servicio
            </a>
            <h1 class="page-title mt-1">Hoja de Costos: {{ $orden->numero_orden }}</h1>
            <p class="page-subtitle mb-0">
                Cliente: <strong>{{ $orden->cliente }}</strong> · Fecha: {{ $orden->fecha?->format('d/m/Y') }}
                <span class="badge bg-secondary ms-2">{{ $orden->estado }}</span>
            </p>
        </div>

        {{-- Selector de Escenario CIS --}}
        <div class="btn-group" role="group" aria-label="Escenario Tasa CIS">
            <a href="{{ route('costos.ordenes.hoja', ['orden' => $orden, 'escenario' => 'alt_b']) }}"
               class="btn btn-sm {{ $escenario === 'alt_b' ? 'btn-ocean' : 'btn-outline-secondary' }}">
                Alt. B ($26.63 CIS)
            </a>
            <a href="{{ route('costos.ordenes.hoja', ['orden' => $orden, 'escenario' => 'alt_a']) }}"
               class="btn btn-sm {{ $escenario === 'alt_a' ? 'btn-ocean' : 'btn-outline-secondary' }}">
                Alt. A ($36.03 CIS)
            </a>
        </div>
    </div>

    {{-- Alertas --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0 small">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Tarjetas KPI de Liquidación --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="ocean-card h-100">
                <div class="text-uppercase text-muted small fw-bold">Ingreso Facturado</div>
                <div class="fs-3 fw-bold text-dark my-1">${{ number_format($orden->ingreso_total, 2) }}</div>
                <div class="small text-muted">Valor cobrado al cliente</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="ocean-card h-100">
                <div class="text-uppercase text-muted small fw-bold">Subtotal Costos Directos</div>
                <div class="fs-3 fw-bold text-warning my-1">${{ number_format($subtotalDirectos, 2) }}</div>
                <div class="small text-muted">{{ $orden->costos->count() }} rubros asignados</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="ocean-card h-100">
                <div class="text-uppercase text-muted small fw-bold">Costo Total (+ Tasa CIS)</div>
                <div class="fs-3 fw-bold text-primary my-1">${{ number_format($costoTotalServicio, 2) }}</div>
                <div class="small text-muted">Incluye ${{ number_format($tasaCisAplicada, 2) }} CIS</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="ocean-card h-100">
                <div class="text-uppercase text-muted small fw-bold">Utilidad Neta de la Orden</div>
                <div class="fs-3 fw-bold {{ $utilidadNeta >= 0 ? 'text-success' : 'text-danger' }} my-1">
                    ${{ number_format($utilidadNeta, 2) }}
                </div>
                <div class="small text-muted">
                    Margen: {{ $orden->ingreso_total > 0 ? number_format(($utilidadNeta / $orden->ingreso_total) * 100, 1) : '0.0' }}%
                </div>
            </div>
        </div>
    </div>

    {{-- Formulario para Asignar Costo --}}
    <div class="ocean-card mb-4">
        <h5 class="fw-bold fs-6 mb-3 pb-2 border-bottom">
            <i class="bi bi-plus-circle me-1 text-primary"></i> Asignar Costo a la Orden
        </h5>
        <form action="{{ route('costos.costos.store', $orden) }}" method="POST" class="row g-3">
            @csrf
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Fecha *</label>
                <input type="date" name="fecha" class="form-control" value="{{ $orden->fecha?->format('Y-m-d') ?? '2026-09-15' }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Concepto / Cuenta *</label>
                <input type="text" name="concepto" class="form-control" placeholder="Ej. 5101-01 Pasajes aéreos prorrateados" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Centro de Costo *</label>
                <select name="categoria" class="form-select">
                    <option value="combustible">Combustible</option>
                    <option value="mano_obra">Mano de obra</option>
                    <option value="transporte_externo">Transporte externo</option>
                    <option value="mantenimiento">Mantenimiento</option>
                    <option value="peajes">Peajes</option>
                    <option value="otros">Otros</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Clasificación *</label>
                <select name="clasificacion" class="form-select">
                    <option value="directo">Directo Variable</option>
                    <option value="indirecto">Indirecto Fijo</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Monto ($) *</label>
                <input type="number" step="0.01" min="0" name="monto" class="form-control" placeholder="25.00" required>
            </div>
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Evidencia Documental (Trazabilidad)</label>
                <select name="evidencia_id" class="form-select">
                    <option value="">-- Seleccionar documento de respaldo --</option>
                    @foreach($evidenciasList as $ev)
                        <option value="{{ $ev->id }}">{{ $ev->codigo }} - {{ $ev->titulo }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Nota / Referencia</label>
                <input type="text" name="descripcion" class="form-control" placeholder="Ej. Anexo 2 - FacturaSV">
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-ocean w-100">
                    <i class="bi bi-plus-lg me-1"></i> Asignar Costo
                </button>
            </div>
        </form>
    </div>

    {{-- Tabla Detallada de la Hoja de Costos --}}
    <div class="ocean-card p-0 overflow-hidden">
        <div class="p-3 border-bottom bg-light">
            <h5 class="fw-bold fs-6 mb-0">Detalle de Liquidación de Costos</h5>
        </div>
        <div class="table-responsive">
            <table class="table ocean-table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Concepto</th>
                        <th>Centro de Costo</th>
                        <th>Clasificación</th>
                        <th>Evidencia / Respaldo</th>
                        <th class="text-end">Monto</th>
                        <th class="text-end">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orden->costos as $costo)
                        <tr>
                            <td>{{ $costo->fecha?->format('d/m/Y') }}</td>
                            <td class="fw-semibold">{{ $costo->concepto }}</td>
                            <td>{{ $costo->categoria }}</td>
                            <td>
                                <span class="badge {{ $costo->clasificacion === 'directo_variable' ? 'bg-warning text-dark' : 'bg-secondary' }}">
                                    {{ $costo->clasificacion === 'directo_variable' ? 'Directo Variable' : 'Indirecto Fijo' }}
                                </span>
                            </td>
                            <td>
                                @if($costo->evidencia_id && isset($evidencias[$costo->evidencia_id]))
                                    <span class="badge bg-info text-dark font-monospace">
                                        {{ $evidencias[$costo->evidencia_id]->codigo }}: {{ $evidencias[$costo->evidencia_id]->titulo }}
                                    </span>
                                @else
                                    <span class="text-muted small">{{ $costo->descripcion ?? 'Sin evidencia vinculada' }}</span>
                                @endif
                            </td>
                            <td class="text-end fw-semibold">${{ number_format($costo->monto, 2) }}</td>
                            <td class="text-end">
                                <form action="{{ route('costos.costos.destroy', $costo) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('¿Quitar este costo de la orden?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Quitar">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                Aún no hay costos directos asignados a esta orden. Utiliza el formulario superior.
                            </td>
                        </tr>
                    @endforelse
                    <tr class="table-info fw-semibold">
                        <td colspan="4">
                            Cargo Indirecto Asignado — Tasa CIS ({{ $escenario === 'alt_a' ? 'Alternativa A: Vehículo Propio' : 'Alternativa B: Flete Subcontratado' }})
                        </td>
                        <td class="small">Prorrateo CIF mensual</td>
                        <td class="text-end fw-bold">${{ number_format($tasaCisAplicada, 2) }}</td>
                        <td></td>
                    </tr>
                    <tr class="table-secondary fw-bold">
                        <td colspan="5">COSTO TOTAL DE LA ORDEN DE SERVICIO</td>
                        <td class="text-end fs-6">${{ number_format($costoTotalServicio, 2) }}</td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
@endsection