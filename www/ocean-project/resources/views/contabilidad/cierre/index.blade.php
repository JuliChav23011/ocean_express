@extends('layouts.app')

@section('title', 'Cierre Contable - Ocean Express')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
        <div>
            <h1 class="page-title">Cierre Contable de Periodos</h1>
            <p class="page-subtitle mb-0">Verificacion de partidas, resultado del periodo y blqueo historico.</p>
        </div>
        
        @if($periodoSeleccionado)
            <a href="{{ route('contabilidad.cierre.pdf', $periodoSeleccionado) }}" class="btn btn-ocean-outline">
                <i class="bi bi-file-earmark-pdf me-1"></i> Descargar Expediente PDF ({{ $periodoSeleccionado->nombre }})
            </a>
        @endif
    </div>

    @include('contabilidad.partials.nav')

    @if($periodoSeleccionado)
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="ocean-card">
                    <small class="text-muted d-block">Asientos Contabilizados</small>
                    <div class="fs-4 fw-bold font-monospace text-success">{{ $resumen['contabilizados'] }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="ocean-card">
                    <small class="text-muted d-block">Borradores Pendientes</small>
                    <div class="fs-4 fw-bold font-monospace {{ $resumen['borradores'] > 0 ? 'text-danger' : 'text-muted' }}">
                        {{ $resumen['borradores'] }}
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="ocean-card">
                    <small class="text-muted d-block">Ingresos del Periodo</small>
                    <div class="fs-4 fw-bold font-monospace">${{ number_format($resumen['ingresos'], 2) }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="ocean-card">
                    <small class="text-muted d-block">Utilidad / Perdida Neta</small>
                    <div class="fs-4 fw-bold font-monospace {{ $resumen['utilidad_neta'] >= 0 ? 'text-success' : 'text-danger' }}">
                        ${{ number_format($resumen['utilidad_neta'], 2) }}
                    </div>
                </div>
            </div>
        </div>

        @if($periodoSeleccionado->estaAbierto())
            <div class="ocean-card mb-4 border-warning">
                <h3 class="mb-2"><i class="bi bi-lock me-2 text-warning"></i>Ejecutar Cierre: {{ $periodoSeleccionado->nombre }}</h3>
                <p class="text-muted small mb-3">
                    Al cerrar el periodo ya no podran registrarse, editarse ni anularse partidas dentro de sus fechas.
                </p>

                @if($resumen['borradores'] > 0)
                    <div class="alert alert-danger py-2 small mb-3">
                        Tienes {{ $resumen['borradores'] }} asiento(s) en borrador en este periodo. Contabilizalos o anula los que no correspondan antes de cerrar.
                    </div>
                @endif

                <form action="{{ route('contabilidad.cierre.ejecutar', $periodoSeleccionado) }}" method="POST"
                      onsubmit="return confirm('Confirmas ejecutar el cierre contable de este periodo?');">
                    @csrf
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="generar_asiento_cierre" value="1" id="chkCierre" checked>
                        <label class="form-check-label small" for="chkCierre">
                            Generar partida automatica de cierre de cuentas de ingreso, costo y gasto
                        </label>
                    </div>
                    <button type="submit" class="btn btn-ocean" {{ $resumen['borradores'] > 0 ? 'disabled' : '' }}>
                        <i class="bi bi-check2-circle me-1"></i> Ejecutar Cierre Contable
                    </button>
                </form>
            </div>
        @else
            <div class="alert alert-secondary mb-4">
                El periodo <strong>{{ $periodoSeleccionado->nombre }}</strong> ya esta cerrado. Si necesitas hacer ajustes, puedes reabrirlo desde Periodos Contables.
            </div>
        @endif
    @endif

    <div class="ocean-card p-0 overflow-hidden">
        <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
            <table class="table ocean-table table-hover mb-0">
                <thead class="position-sticky top-0" style="z-index: 2;">
                    <tr>
                        <th>Periodo</th>
                        <th>Rango de Fechas</th>
                        <th class="text-center">Asientos</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($periodos as $per)
                        <tr class="{{ ($periodoSeleccionado->id ?? null) === $per->id ? 'table-active' : '' }}">
                            <td class="fw-bold">{{ $per->nombre }}</td>
                            <td>{{ $per->fecha_inicio->format('d/m/Y') }} - {{ $per->fecha_fin->format('d/m/Y') }}</td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border">{{ $per->asientos_contables_count }}</span>
                            </td>
                            <td>
                                @if($per->estaAbierto())
                                    <span class="badge bg-success">Abierto</span>
                                @else
                                    <span class="badge bg-secondary"><i class="bi bi-lock-fill me-1"></i>Cerrado</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('contabilidad.cierre.index', ['periodo_id' => $per->id]) }}" class="btn btn-sm btn-outline-primary">
                                    Revisar
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">No hay periodos contables registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($periodos->hasPages())
            <div class="d-flex flex-wrap justify-content-between align-items-center px-3 py-2 border-top bg-light">
                <small class="text-muted">
                    Mostrando {{ $periodos->firstItem() }}–{{ $periodos->lastItem() }} de {{ $periodos->total() }} periodos
                </small>
                {{ $periodos->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
@endsection