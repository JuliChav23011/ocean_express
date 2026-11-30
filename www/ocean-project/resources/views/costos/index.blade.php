@extends('layouts.app')

@section('title', 'Sistema de Costos - Ocean Express')

@section('content')
    {{-- Encabezado igual al módulo de Contabilidad --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h1 class="page-title">Sistema de Costos</h1>
            <p class="page-subtitle mb-0">
                {{ $empresa->nombre_comercial ?? 'Ocean Express' }} · NIT: {{ $empresa->nit ?? '1123-220994-101-5' }} · Período: <strong>Septiembre 2026</strong>
                <span class="badge bg-success ms-2">ABIERTO</span>
            </p>
        </div>
        <a href="{{ route('costos.index', ['tab' => 'ordenes']) }}#nueva-orden" class="btn btn-ocean">
            <i class="bi bi-plus-circle me-1"></i> Nueva Orden de Servicio
        </a>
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
            <strong>Revisa los campos del formulario:</strong>
            <ul class="mb-0 mt-1 small">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Navegación por Pestañas estilo Ocean Express --}}
    <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'resumen' ? 'active fw-semibold' : 'text-secondary' }}"
               href="{{ route('costos.index', ['tab' => 'resumen']) }}">
                <i class="bi bi-speedometer2 me-1"></i> Resumen
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'ordenes' ? 'active fw-semibold' : 'text-secondary' }}"
               href="{{ route('costos.index', ['tab' => 'ordenes']) }}">
                <i class="bi bi-box-seam me-1"></i> Órdenes de Servicio
                <span class="badge bg-secondary ms-1">{{ $ordenes->count() }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'cis' ? 'active fw-semibold' : 'text-secondary' }}"
               href="{{ route('costos.index', ['tab' => 'cis']) }}">
                <i class="bi bi-diagram-3 me-1"></i> Centros de Costo y Tasa CIS
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'comparativa' ? 'active fw-semibold' : 'text-secondary' }}"
               href="{{ route('costos.index', ['tab' => 'comparativa']) }}">
                <i class="bi bi-bar-chart-line me-1"></i> Comparativa (Alt. A vs. B)
            </a>
        </li>
    </ul>

    {{-- PESTAÑA 1: RESUMEN --}}
    @if($tab === 'resumen')
        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="ocean-card h-100">
                    <div class="text-uppercase text-muted small fw-bold">Órdenes Registradas</div>
                    <div class="fs-3 fw-bold text-primary my-1">
                        {{ $ordenes->count() }} <span class="fs-6 fw-normal text-muted">/ {{ $comparativa['volumen_servicios'] }} base</span>
                    </div>
                    <div class="small text-muted">Servicios en período activo</div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="ocean-card h-100">
                    <div class="text-uppercase text-muted small fw-bold">Costos Indirectos Fijos</div>
                    <div class="fs-3 fw-bold text-dark my-1">${{ number_format($comparativa['alt_b']['fijos_totales'], 2) }}</div>
                    <div class="small text-muted">Alquileres, salarios y depr.</div>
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
                    <div class="small text-muted">Ahorra $55.00/mes (PE: {{ $comparativa['punto_equilibrio'] }} viajes)</div>
                </div>
            </div>
        </div>

        <div class="ocean-card p-0 overflow-hidden">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-light">
                <h5 class="mb-0 fw-bold fs-6">Últimas Órdenes de Servicio</h5>
                <a href="{{ route('costos.index', ['tab' => 'ordenes']) }}" class="btn btn-sm btn-outline-primary">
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
                                <td class="text-end">${{ number_format($orden->costos->sum('monto'), 2) }}</td>
                                <td class="text-end">
                                    <a href="{{ route('costos.ordenes.hoja', $orden) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-file-earmark-spreadsheet me-1"></i> Hoja de Costos
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    No hay órdenes registradas todavía. Haz clic en <strong>+ Nueva Orden de Servicio</strong> para comenzar.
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
        <div id="nueva-orden" class="ocean-card mb-4">
            <h5 class="fw-bold fs-6 mb-3 pb-2 border-bottom">
                <i class="bi bi-plus-square me-1 text-primary"></i> Registrar Nueva Orden de Servicio
            </h5>
            <form action="{{ route('costos.ordenes.store') }}" method="POST" class="row g-3">
                @csrf
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">N° Orden *</label>
                    <input type="text" name="numero_orden" class="form-control" placeholder="OS-2026-001" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Fecha *</label>
                    <input type="date" name="fecha" class="form-control" value="2026-09-15" required>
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
                    <label class="form-label small fw-semibold">Descripción / Detalle del envío</label>
                    <input type="text" name="descripcion" class="form-control" placeholder="Ej. Encomienda 25 lbs San Salvador - Los Ángeles (FacturaSV)">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-ocean w-100">
                        <i class="bi bi-save me-1"></i> Guardar Orden
                    </button>
                </div>
            </form>
        </div>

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
                        @forelse($ordenes as $orden)
                            <tr>
                                <td class="fw-bold font-monospace text-primary">{{ $orden->numero_orden }}</td>
                                <td>{{ $orden->fecha?->format('d/m/Y') }}</td>
                                <td class="fw-semibold">{{ $orden->cliente }}</td>
                                <td class="small text-muted">{{ $orden->descripcion ?? '-' }}</td>
                                <td class="text-end fw-semibold">${{ number_format($orden->ingreso_total, 2) }}</td>
                                <td>
                                    <span class="badge {{ $orden->estado === 'Facturada' ? 'bg-success' : ($orden->estado === 'Completada' ? 'bg-info text-dark' : 'bg-warning text-dark') }}">
                                        {{ $orden->estado }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('costos.ordenes.hoja', $orden) }}" class="btn btn-sm btn-primary" title="Hoja de Costos">
                                        <i class="bi bi-calculator"></i> Costos
                                    </a>
                                    <button type="button" class="btn btn-sm btn-outline-primary" title="Editar"
                                            data-bs-toggle="modal" data-bs-target="#modalEditarOrden"
                                            onclick="cargarDatosOrden({{ $orden->id }}, '{{ addslashes($orden->numero_orden) }}', '{{ $orden->fecha?->format('Y-m-d') }}', '{{ addslashes($orden->cliente) }}', '{{ $orden->ingreso_total }}', '{{ addslashes($orden->estado) }}', '{{ addslashes($orden->descripcion ?? '') }}')">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form action="{{ route('costos.ordenes.destroy', $orden) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('¿Eliminar esta orden y sus costos?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">No hay órdenes de servicio registradas.</td>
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
                                <label class="form-label small fw-semibold">Descripción</label>
                                <input type="text" id="edit_descripcion" name="descripcion" class="form-control">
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
            function cargarDatosOrden(id, numero, fecha, cliente, ingreso, estado, descripcion) {
                document.getElementById('formEditarOrden').action = '/costos/ordenes/' + id;
                document.getElementById('edit_numero_orden').value = numero;
                document.getElementById('edit_fecha').value = fecha;
                document.getElementById('edit_cliente').value = cliente;
                document.getElementById('edit_ingreso_total').value = ingreso;
                document.getElementById('edit_estado').value = estado;
                document.getElementById('edit_descripcion').value = descripcion;
            }
        </script>
    @endif

    {{-- PESTAÑA 3: CENTROS DE COSTO Y TASA CIS --}}
    @if($tab === 'cis')
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="ocean-card p-0 overflow-hidden h-100">
                    <div class="p-3 border-bottom bg-light">
                        <h5 class="fw-bold fs-6 mb-0">Composición de Costos Indirectos Fijos (CIS)</h5>
                        <small class="text-muted">Base de prorrateo: {{ $comparativa['volumen_servicios'] }} órdenes de servicio facturadas</small>
                    </div>
                    <div class="table-responsive">
                        <table class="table ocean-table mb-0">
                            <thead>
                                <tr>
                                    <th>Concepto / Cuenta</th>
                                    <th class="text-end">Alt. B (Actual)</th>
                                    <th class="text-end">Alt. A (Vehículo)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Alquiler Local Usulután (6102-01)</td>
                                    <td class="text-end">$200.00</td>
                                    <td class="text-end">$200.00</td>
                                </tr>
                                <tr>
                                    <td>Alquiler Bodega EE. UU. (6102-02)</td>
                                    <td class="text-end">$200.00</td>
                                    <td class="text-end">$200.00</td>
                                </tr>
                                <tr>
                                    <td>Salarios Administrativos (6101-01)</td>
                                    <td class="text-end">$200.00</td>
                                    <td class="text-end">$200.00</td>
                                </tr>
                                <tr>
                                    <td>Depreciación Equipo Base (P-004)</td>
                                    <td class="text-end">$65.83</td>
                                    <td class="text-end">$65.83</td>
                                </tr>
                                <tr class="table-warning">
                                    <td>Depreciación Vehículo Propio ($12,000 / 5 años)</td>
                                    <td class="text-end">$0.00</td>
                                    <td class="text-end fw-semibold">$200.00</td>
                                </tr>
                                <tr class="table-warning">
                                    <td>Seguro y Refrenda Vehículo</td>
                                    <td class="text-end">$0.00</td>
                                    <td class="text-end fw-semibold">$35.00</td>
                                </tr>
                                <tr class="table-secondary fw-bold">
                                    <td>Total Costos Indirectos Fijos / Mes</td>
                                    <td class="text-end">${{ number_format($comparativa['alt_b']['fijos_totales'], 2) }}</td>
                                    <td class="text-end">${{ number_format($comparativa['alt_a']['fijos_totales'], 2) }}</td>
                                </tr>
                                <tr class="table-info fw-bold">
                                    <td>Tasa CIS Predeterminada (÷ {{ $comparativa['volumen_servicios'] }} órdenes)</td>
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
                    <h5 class="fw-bold fs-6 mb-3">Centros de Costo Operativos</h5>
                    <div class="border rounded p-3 mb-3 bg-light">
                        <div class="fw-bold text-dark mb-1">1. Logística Internacional</div>
                        <p class="small text-muted mb-0">Pasajes aéreos del viajero (5101-01), aranceles/aduanas (5101-02) y materiales de empaque (5101-04).</p>
                    </div>
                    <div class="border rounded p-3 mb-3 bg-light">
                        <div class="fw-bold text-dark mb-1">2. Transporte Local y Aeropuerto</div>
                        <p class="small text-muted mb-0">Flete terrestre subcontratado (Alt. B: $75.00/viaje, cuenta 5101-03) o costos de vehículo propio (Alt. A).</p>
                    </div>
                    <div class="border rounded p-3 bg-light">
                        <div class="fw-bold text-dark mb-1">3. Administración y Tienda</div>
                        <p class="small text-muted mb-0">Alquileres en Usulután y EE. UU., salarios administrativos y depreciación prorrateados mediante Tasa CIS.</p>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- PESTAÑA 4: COMPARATIVA ALTERNATIVAS (A vs. B) --}}
    @if($tab === 'comparativa')
        <div class="ocean-card">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <div>
                    <h5 class="fw-bold fs-6 mb-1">Comparativa de Costos Operativos: Alternativa A vs. Alternativa B</h5>
                    <small class="text-muted">Base operativa: {{ $comparativa['viajes_mes'] }} viajes mensuales y {{ $comparativa['volumen_servicios'] }} órdenes de servicio.</small>
                </div>
                <span class="badge bg-success fs-6">
                    Punto de Equilibrio: {{ $comparativa['punto_equilibrio'] }} viajes/mes
                </span>
            </div>

            <div class="table-responsive">
                <table class="table ocean-table table-hover">
                    <thead>
                        <tr>
                            <th>Rubro de Costo Mensual</th>
                            <th class="text-end">Alternativa A (Vehículo Propio)</th>
                            <th class="text-end">Alternativa B (Flete Subcontratado)</th>
                            <th class="text-end">Diferencia (A - B)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Costos Indirectos Fijos Mensuales</td>
                            <td class="text-end">${{ number_format($comparativa['alt_a']['fijos_totales'], 2) }}</td>
                            <td class="text-end">${{ number_format($comparativa['alt_b']['fijos_totales'], 2) }}</td>
                            <td class="text-end text-danger fw-semibold">+$235.00</td>
                        </tr>
                        <tr>
                            <td>Costo Variable Transporte Local ({{ $comparativa['viajes_mes'] }} viajes)</td>
                            <td class="text-end">${{ number_format($comparativa['alt_a']['var_transporte'], 2) }}</td>
                            <td class="text-end">${{ number_format($comparativa['alt_b']['var_transporte'], 2) }}</td>
                            <td class="text-end text-success fw-semibold">-$180.00</td>
                        </tr>
                        <tr>
                            <td>Otros Costos Directos (Pasajes, Aduana, Empaque)</td>
                            <td class="text-end">${{ number_format($comparativa['alt_a']['otros_directos'], 2) }}</td>
                            <td class="text-end">${{ number_format($comparativa['alt_b']['otros_directos'], 2) }}</td>
                            <td class="text-end text-muted">$0.00</td>
                        </tr>
                        <tr class="table-secondary fw-bold">
                            <td>Costo Operativo Total Mensual</td>
                            <td class="text-end">${{ number_format($comparativa['alt_a']['total_mensual'], 2) }}</td>
                            <td class="text-end text-success">${{ number_format($comparativa['alt_b']['total_mensual'], 2) }}</td>
                            <td class="text-end text-danger">+$55.00 / mes</td>
                        </tr>
                        <tr class="table-info fw-bold">
                            <td>Costo Unitario Promedio por Orden ({{ $comparativa['volumen_servicios'] }} órdenes)</td>
                            <td class="text-end">${{ number_format($comparativa['alt_a']['total_mensual'] / $comparativa['volumen_servicios'], 2) }}</td>
                            <td class="text-end text-success">${{ number_format($comparativa['alt_b']['total_mensual'] / $comparativa['volumen_servicios'], 2) }}</td>
                            <td class="text-end">+$2.20 / orden</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="alert alert-info mb-0 mt-2 small">
                <i class="bi bi-info-circle-fill me-1"></i>
                <strong>Dictamen Técnico:</strong> Con {{ $comparativa['viajes_mes'] }} viajes mensuales ({{ $comparativa['volumen_servicios'] }} órdenes), la <strong>Alternativa B (Flete Subcontratado)</strong> ahorra <strong>$55.00 mensuales</strong> ($660.00/año). Comprar vehículo propio (Alternativa A) conviene únicamente a partir de <strong>6 viajes mensuales</strong> (Punto de Equilibrio = {{ $comparativa['punto_equilibrio'] }} viajes/mes).
            </div>
        </div>
    @endif
@endsection