@extends('layouts.app')

@section('title', 'Sistema de Costos - Ocean Express')

@section('content')
    @php
        $estaCerrado = !$periodoActivo || $periodoActivo->estado === 'cerrado';
    @endphp

    {{-- Encabezado con Selector Real de Período Contable --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h1 class="page-title">Sistema de Costos</h1>
            <p class="page-subtitle mb-0">
                {{ $empresa->nombre_comercial ?? 'Ocean Express' }} · NIT: {{ $empresa->nit ?? '1123-220994-101-5' }}
                @if($periodoActivo && $periodoActivo->estado === 'abierto')
                    <span class="badge bg-success ms-2">ABIERTO</span>
                @else
                    <span class="badge bg-secondary ms-2"><i class="bi bi-lock-fill me-1"></i>CERRADO</span>
                @endif
            </p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <form method="GET" action="{{ route('costos.index') }}" class="d-flex align-items-center gap-2">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <label class="small fw-semibold text-muted mb-0 text-nowrap">Período:</label>
                <select name="periodo_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    @forelse($periodos as $per)
                        <option value="{{ $per->id }}" {{ $periodoActivo?->id === $per->id ? 'selected' : '' }}>
                            {{ $per->nombre }} ({{ strtoupper($per->estado) }})
                        </option>
                    @empty
                        <option value="">Sin períodos</option>
                    @endforelse
                </select>
            </form>

            @if(!$estaCerrado)
                <a href="{{ route('costos.index', ['tab' => 'ordenes', 'periodo_id' => $periodoActivo?->id]) }}#nueva-orden" class="btn btn-ocean btn-sm">
                    <i class="bi bi-plus-circle me-1"></i> Nueva Orden de Servicio
                </a>
            @endif
        </div>
    </div>

    {{-- Alertas --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" arial-label="Cerrar"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ session('error')}}
            <button type="button" class="btn-close" data-bs-dismiss="alert" arial-label="Cerrar"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>Revisa los campos del formulario:</strong>
            <ul class="mb-0 mt-1 small">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Navegación por Pestañas --}}
    <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'resumen' ? 'active fw-semibold' : 'text-secondary' }}"
               href="{{ route('costos.index', ['tab' => 'resumen', 'periodo_id' => $periodoActivo?->id]) }}">
                <i class="bi bi-speedometer2 me-1"></i> Resumen
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'ordenes' ? 'active fw-semibold' : 'text-secondary' }}"
               href="{{ route('costos.index', ['tab' => 'ordenes', 'periodo_id' => $periodoActivo?->id]) }}">
                <i class="bi bi-box-seam me-1"></i> Órdenes de Servicio
                <span class="badge bg-secondary ms-1">{{ $ordenes->count() }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'cis' ? 'active fw-semibold' : 'text-secondary' }}"
               href="{{ route('costos.index', ['tab' => 'cis', 'periodo_id' => $periodoActivo?->id]) }}">
                <i class="bi bi-diagram-3 me-1"></i> Centros de Costo y Tasa CIS
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'comparativa' ? 'active fw-semibold' : 'text-secondary' }}"
               href="{{ route('costos.index', ['tab' => 'comparativa', 'periodo_id' => $periodoActivo?->id]) }}">
                <i class="bi bi-bar-chart-line me-1"></i> Comparativa (Alt. A vs. B)
            </a>
        </li>
    </ul>

    {{-- PESTAÑA 1: RESUMEN --}}
    @if($tab === 'resumen')
        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="ocean-card h-100">
                    <div class="text-uppercase text-muted small fw-bold">Órdenes en Período</div>
                    <div class="fs-3 fw-bold text-primary my-1">
                        {{ $ordenes->count() }} <span class="fs-6 fw-normal text-muted">/ {{ $comparativa['volumen_servicios'] }} base</span>
                    </div>
                    <div class="small text-muted">{{ $periodoActivo?->nombre ?? 'Sin período' }}</div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="ocean-card h-100">
                    <div class="text-uppercase text-muted small fw-bold">Costos Indirectos Reales (61xx)</div>
                    <div class="fs-3 fw-bold text-dark my-1">${{ number_format($datosCis['fijos_reales'], 2) }}</div>
                    <div class="small text-muted">Leído desde Libro Mayor</div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="ocean-card h-100">
                    <div class="text-uppercase text-muted small fw-bold">Tasa CIS Actual (Alt. B)</div>
                    <div class="fs-3 fw-bold text-success my-1">${{ number_format($tasaCisAltB, 2) }}</div>
                    <div class="small text-muted">Por orden · Alt. A: ${{ number_format($tasaCisAltA, 2) }}</div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="ocean-card h-100">
                    <div class="text-uppercase text-muted small fw-bold">Alternativa Óptima</div>
                    <div class="fs-3 fw-bold text-primary my-1">Alt. B</div>
                    <div class="small text-muted">PE: {{ $comparativa['punto_equilibrio'] }} viajes/mes</div>
                </div>
            </div>
        </div>

        <div class="ocean-card p-0 overflow-hidden">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-light">
                <h5 class="mb-0 fw-bold fs-6">Órdenes de Servicio — {{ $periodoActivo?->nombre }}</h5>
                <a href="{{ route('costos.index', ['tab' => 'ordenes', 'periodo_id' => $periodoActivo?->id]) }}" class="btn btn-sm btn-outline-primary">
                    Ver todas
                </a>
            </div>
            <div class="table-responsive">
                <table class="table ocean-table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>N° Orden</th>
                            <th>Fecha</th>
                            <th>Cliente</th>
                            <th class="text-end">Ingreso</th>
                            <th class="text-end">Costos Directos</th>
                            <th class="text-end">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ordenes->take(6) as $orden)
                            <tr>
                                <td class="fw-bold font-monospace text-primary">{{ $orden->numero_orden }}</td>
                                <td>{{ $orden->fecha?->format('d/m/Y') }}</td>
                                <td class="fw-semibold">{{ $orden->cliente }}</td>
                                <td class="text-end fw-semibold">${{ number_format($orden->ingreso_total, 2) }}</td>
                                <td class="text-end">${{ number_format($orden->costos->where('clasificacion', 'directo')->sum('monto'), 2) }}</td>
                                <td class="text-end">
                                    <a href="{{ route('costos.ordenes.hoja', $orden) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-file-earmark-spreadsheet me-1"></i> Hoja de Costos
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    No hay órdenes registradas todavía en {{ $periodoActivo?->nombre ?? 'este período' }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- PESTAÑA 2: ÓRDENES DE SERVICIO (CRUD) --}}
    @if($tab === 'ordenes')
        @if(!$estaCerrado)
            <div id="nueva-orden" class="ocean-card mb-4">
                <h5 class="fw-bold fs-6 mb-3 pb-2 border-bottom">
                    <i class="bi bi-plus-square me-1 text-primary"></i> Registrar Nueva Orden de Servicio (Genera Asiento Contable)
                </h5>
                <form action="{{ route('costos.ordenes.store') }}" method="POST" class="row g-3">
                    @csrf
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">N° Orden *</label>
                        <input type="text" name="numero_orden" class="form-control" placeholder="OS-2026-001" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Fecha *</label>
                        <input type="date" name="fecha" class="form-control"
                               value="{{ $periodoActivo?->fecha_inicio?->format('Y-m-d') ?? date('Y-m-d') }}"
                               min="{{ $periodoActivo?->fecha_inicio?->format('Y-m-d') }}"
                               max="{{ $periodoActivo?->fecha_fin?->format('Y-m-d') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Cliente *</label>
                        <input type="text" name="cliente" class="form-control" placeholder="Nombre del cliente" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Ingreso ($) *</label>
                        <input type="number" step="0.01" min="0" name="ingreso_total" class="form-control" placeholder="145.00" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Estado *</label>
                        <select name="estado" class="form-select">
                            <option value="pendiente">Pendiente</option>
                            <option value="en_proceso">En proceso</option>
                            <option value="finalizada">Finalizada</option>
                            <option value="cancelada">Cancelada</option>
                        </select>
                    </div>
                    <div class="col-md-9">
                        <label class="form-label small fw-semibold">Descripción / Detalle del envío *</label>
                        <input type="text" name="descripcion" class="form-control" value="{{ old('descripcion') }}" placeholder="Ej. Encomienda 25 lbs San Salvador - Los Ángeles" required>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-ocean w-100">
                            <i class="bi bi-save me-1"></i> Guardar y Contabilizar
                        </button>
                    </div>
                </form>
            </div>
        @else
            <div class="alert alert-secondary mb-4">
                <i class="bi bi-lock-fill me-1"></i> El período <strong>{{ $periodoActivo?->nombre }}</strong> está cerrado; las órdenes están en modo solo lectura.
            </div>
        @endif

        <div class="ocean-card p-0 overflow-hidden">
            <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
                <table class="table ocean-table table-hover mb-0">
                    <thead class="position-sticky top-0" style="z-index: 2;">
                        <tr>
                            <th>N° Orden</th>
                            <th>Fecha</th>
                            <th>Cliente</th>
                            <th>Descripción</th>
                            <th class="text-end">Ingreso</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $estadosLabels = [
                                'pendiente' => ['Pendiente', 'bg-warning text-dark'],
                                'en_proceso' => ['En proceso', 'bg-info text-dark'],
                                'finalizada' => ['Finalizada', 'bg-success'],
                                'cancelada' => ['Cancelada', 'bg-danger'],
                            ];
                        @endphp
                        @forelse($ordenes as $orden)
                            @php
                                [$etiquetaEstado, $claseBadge] = $estadosLabels[$orden->estado] ?? [ucfirst($orden->estado), 'bg-secondary'];
                            @endphp
                            <tr>
                                <td class="fw-bold font-monospace text-primary">{{ $orden->numero_orden }}</td>
                                <td>{{ $orden->fecha?->format('d/m/Y') }}</td>
                                <td class="fw-semibold">{{ $orden->cliente }}</td>
                                <td class="small text-muted">{{ $orden->descripcion ?? '-' }}</td>
                                <td class="text-end fw-semibold">${{ number_format($orden->ingreso_total, 2) }}</td>
                                <td>
                                    <span class="badge {{ $claseBadge }}">{{ $etiquetaEstado }}</span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('costos.ordenes.hoja', $orden) }}" class="btn btn-sm btn-primary" title="Hoja de Costos">
                                        <i class="bi bi-calculator"></i> Costos
                                    </a>
                                    @if(!$estaCerrado)
                                        <button type="button" class="btn btn-sm btn-outline-primary" title="Editar"
                                                data-bs-toggle="modal" data-bs-target="#modalEditarOrden"
                                                onclick="cargarDatosOrden('{{ route('costos.ordenes.update', $orden) }}', '{{ addslashes($orden->numero_orden) }}', '{{ $orden->fecha?->format('Y-m-d') }}', '{{ addslashes($orden->cliente) }}', '{{ $orden->ingreso_total }}', '{{ addslashes($orden->estado) }}', '{{ addslashes($orden->descripcion ?? '') }}')">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form action="{{ route('costos.ordenes.destroy', $orden) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('¿Eliminar esta orden de servicio y su partida contable?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">No hay órdenes de servicio registradas en este período.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Modal Bootstrap para Editar Orden --}}
        <div class="modal fade" id="modalEditarOrden" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form id="formEditarOrden" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <h5 class="modal-title fw-bold">Editar Orden de Servicio</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">N° Orden *</label>
                                <input type="text" id="edit_numero_orden" name="numero_orden" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Fecha *</label>
                                <input type="date" id="edit_fecha" name="fecha" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Cliente *</label>
                                <input type="text" id="edit_cliente" name="cliente" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Ingreso ($) *</label>
                                <input type="number" step="0.01" id="edit_ingreso_total" name="ingreso_total" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Estado *</label>
                                <select id="edit_estado" name="estado" class="form-select">
                                    <option value="pendiente">Pendiente</option>
                                    <option value="en_proceso">En proceso</option>
                                    <option value="finalizada">Finalizada</option>
                                    <option value="cancelada">Cancelada</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Descripción *</label>
                                <input type="text" id="edit_descripcion" name="descripcion" class="form-control" required>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-ocean">Guardar Cambios</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script>
            function cargarDatosOrden(actionUrl, numero, fecha, cliente, ingreso, estado, descripcion) {
                document.getElementById('formEditarOrden').action = actionUrl;
                document.getElementById('edit_numero_orden').value = numero;
                document.getElementById('edit_fecha').value = fecha;
                document.getElementById('edit_cliente').value = cliente;
                document.getElementById('edit_ingreso_total').value = ingreso;
                document.getElementById('edit_estado').value = estado;
                document.getElementById('edit_descripcion').value = descripcion;
            }
        </script>
    @endif

    {{-- PESTAÑA 3: CENTROS DE COSTO Y TASA CIS DINÁMICA --}}
    @if($tab === 'cis')
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="ocean-card p-0 overflow-hidden h-100">
                    <div class="p-3 border-bottom bg-light">
                        <h5 class="fw-bold fs-6 mb-0">Costos Indirectos Reales Contabilizados ({{ $periodoActivo?->nombre }})</h5>
                        <small class="text-muted">Fuente: Cuentas 61xx del Libro Mayor · Base de prorrateo: {{ $comparativa['volumen_servicios'] }} órdenes</small>
                    </div>
                    <div class="table-responsive">
                        <table class="table ocean-table mb-0">
                            <thead>
                                <tr>
                                    <th>Cuenta Contable (Libro Mayor)</th>
                                    <th class="text-end">Alt. B (Real)</th>
                                    <th class="text-end">Alt. A (Vehículo)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($datosCis['desglose'] as $cuenta)
                                    <tr>
                                        <td><span class="font-monospace text-primary">{{ $cuenta->codigo }}</span> · {{ $cuenta->nombre }}</td>
                                        <td class="text-end">${{ number_format($cuenta->saldo, 2) }}</td>
                                        <td class="text-end">${{ number_format($cuenta->saldo, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center py-3 text-muted">
                                            No hay gastos operativos (cuentas 61xx) contabilizados en {{ $periodoActivo?->nombre }}.
                                        </td>
                                    </tr>
                                @endforelse
                                <tr class="table-warning">
                                    <td>Depreciación y Seguro Vehículo Propio (Proyección Alt. A)</td>
                                    <td class="text-end">$0.00</td>
                                    <td class="text-end fw-semibold">${{ number_format($datosCis['adicionales_alt_a'], 2) }}</td>
                                </tr>
                                <tr class="table-secondary fw-bold">
                                    <td>Total Costos Indirectos Fijos Mensuales</td>
                                    <td class="text-end">${{ number_format($comparativa['alt_b']['fijos_totales'], 2) }}</td>
                                    <td class="text-end">${{ number_format($comparativa['alt_a']['fijos_totales'], 2) }}</td>
                                </tr>
                                <tr class="table-info fw-bold">
                                    <td>Tasa CIS por Orden de Servicio (÷ {{ $comparativa['volumen_servicios'] }})</td>
                                    <td class="text-end text-success">${{ number_format($tasaCisAltB, 2) }}</td>
                                    <td class="text-end text-primary">${{ number_format($tasaCisAltA, 2) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="ocean-card h-100">
                    <h5 class="fw-bold fs-6 mb-3 pb-2 border-bottom">Integración Contable en Tiempo Real</h5>
                    <p class="small text-muted">
                        Este módulo lee dinámicamente los asientos contabilizados en las cuentas del grupo <strong>61 (Gastos de Administración)</strong> del período seleccionado:
                    </p>
                    <div class="p-3 rounded bg-light border mb-3 font-monospace small">
                        Tasa CIS = Saldo Real Cuentas 61xx / Volumen Órdenes<br>
                        Alt. B = ${{ number_format($comparativa['alt_b']['fijos_totales'], 2) }} / {{ $comparativa['volumen_servicios'] }} = <strong>${{ number_format($tasaCisAltB, 2) }}</strong><br>
                        Alt. A = ${{ number_format($comparativa['alt_a']['fijos_totales'], 2) }} / {{ $comparativa['volumen_servicios'] }} = <strong>${{ number_format($tasaCisAltA, 2) }}</strong>
                    </div>
                    <p class="small text-muted mb-0">
                        Cada orden y cada costo directo registrado genera automáticamente su asiento en el <strong>Libro Diario</strong> y actualiza el <strong>Estado de Resultados</strong>.
                    </p>
                </div>
            </div>
        </div>
    @endif

    {{-- PESTAÑA 4: COMPARATIVA ALT A VS ALT B --}}
    @if($tab === 'comparativa')
        <div class="ocean-card p-0 overflow-hidden">
            <div class="p-3 border-bottom bg-light d-flex justify-content-between align-items-center">
                <h5 class="fw-bold fs-6 mb-0">Evaluación Comparativa Mensual ({{ $comparativa['viajes_mes'] }} viajes locales / mes)</h5>
                <span class="badge bg-primary">Punto de Equilibrio: {{ $comparativa['punto_equilibrio'] }} viajes/mes</span>
            </div>
            <div class="table-responsive">
                <table class="table ocean-table mb-0">
                    <thead>
                        <tr>
                            <th>Rubro de Costo Mensual</th>
                            <th class="text-end">Alternativa B (Subcontratado)</th>
                            <th class="text-end">Alternativa A (Vehículo Propio)</th>
                            <th class="text-end">Diferencia (A - B)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Costos Indirectos Fijos Reales (Cuentas 61xx)</td>
                            <td class="text-end">${{ number_format($comparativa['alt_b']['fijos_base'], 2) }}</td>
                            <td class="text-end">${{ number_format($comparativa['alt_a']['fijos_base'], 2) }}</td>
                            <td class="text-end">$0.00</td>
                        </tr>
                        <tr>
                            <td>Costos Fijos Adicionales (Depreciación + Seguro Vehículo)</td>
                            <td class="text-end">${{ number_format($comparativa['alt_b']['fijos_adicionales'], 2) }}</td>
                            <td class="text-end">${{ number_format($comparativa['alt_a']['fijos_adicionales'], 2) }}</td>
                            <td class="text-end text-danger">+${{ number_format($comparativa['alt_a']['fijos_adicionales'], 2) }}</td>
                        </tr>
                        <tr>
                            <td>Transporte Variable Local ({{ $comparativa['viajes_mes'] }} viajes)</td>
                            <td class="text-end">${{ number_format($comparativa['alt_b']['var_transporte'], 2) }}</td>
                            <td class="text-end">${{ number_format($comparativa['alt_a']['var_transporte'], 2) }}</td>
                            <td class="text-end text-success">-${{ number_format($comparativa['alt_b']['var_transporte'] - $comparativa['alt_a']['var_transporte'], 2) }}</td>
                        </tr>
                        <tr>
                            <td>Costos Directos Acumulados en Órdenes del Período (Cuentas 51xx)</td>
                            <td class="text-end">${{ number_format($comparativa['alt_b']['otros_directos'], 2) }}</td>
                            <td class="text-end">${{ number_format($comparativa['alt_a']['otros_directos'], 2) }}</td>
                            <td class="text-end">$0.00</td>
                        </tr>
                        <tr class="table-secondary fw-bold">
                            <td>COSTO OPERATIVO TOTAL MENSUAL</td>
                            <td class="text-end text-success">${{ number_format($comparativa['alt_b']['total_mensual'], 2) }}</td>
                            <td class="text-end">${{ number_format($comparativa['alt_a']['total_mensual'], 2) }}</td>
                            <td class="text-end text-danger">+${{ number_format($comparativa['alt_a']['total_mensual'] - $comparativa['alt_b']['total_mensual'], 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection