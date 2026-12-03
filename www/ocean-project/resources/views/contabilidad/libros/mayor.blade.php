@extends('layouts.app')

@section('title', 'Libro Mayor - Ocean Express')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
        <div>
            <h1 class="page-title">Libro Mayor (Cuentas T)</h1>
            <p class="page-subtitle mb-0">Movimientos cronológicos y saldo acumulado por cuenta contable.</p>
        </div>
        <div class="btn-group">
            <a href="{{ route('contabilidad.libros.diario', request()->except('page')) }}" class="btn btn-outline-primary">
                <i class="bi bi-journal-text me-1"></i> Libro Diario
            </a>
            <a href="{{ route('contabilidad.libros.mayor', request()->except('page')) }}" class="btn btn-ocean">
                <i class="bi bi-book-half me-1"></i> Libro Mayor
            </a>
            <a href="{{ route('contabilidad.libros.balance', request()->except('page')) }}" class="btn btn-outline-primary">
                <i class="bi bi-clipboard-check me-1"></i> Balance Comprobación
            </a>
        </div>
    </div>

    @include('contabilidad.partials.nav')

    <div class="ocean-card mb-4">
        <form method="GET" action="{{ route('contabilidad.libros.mayor') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Periodo Contable</label>
                <select name="periodo_id" class="form-select">
                    <option value="">Todos los periodos</option>
                    @foreach($periodos as $periodo)
                        <option value="{{ $periodo->id }}" {{ (string) $periodoId === (string) $periodo->id ? 'selected' : '' }}>
                            {{ $periodo->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-5">
                <label class="form-label small fw-semibold">Cuenta Contable</label>
                <select name="cuenta_id" class="form-select">
                    <option value="">Todas las cuentas (con movimientos)</option>
                    @foreach($cuentas->where('permite_movimientos', true) as $cta)
                        <option value="{{ $cta->id }}" {{ (int) ($cuentaSeleccionada->id ?? 0) === (int) $cta->id ? 'selected' : '' }}>
                            {{ $cta->codigo }} - {{ $cta->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-ocean w-100"><i class="bi bi-search me-1"></i> Consultar</button>
                <a href="{{ route('contabilidad.libros.mayor') }}" class="btn btn-outline-secondary" title="Limpiar">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>
    </div>

    @forelse($cuentasMayorizadas as $item)
        @php
            $ctaActual = $item['cuenta'];
            $movsCuenta = $item['movimientos'];
            $saldoAcum = $saldoInicialCuenta;
            $esDeudora = ($ctaActual->naturaleza ?? 'deudora') === 'deudora';
            $totalDebeCuenta = 0.0;
            $totalHaberCuenta = 0.0;
        @endphp

        <div class="ocean-card p-0 overflow-hidden mb-4">
            <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center bg-light">
                <div>
                    <span class="small text-muted d-block">Cuenta Mayorizada</span>
                    <strong class="font-monospace">{{ $ctaActual->codigo }}</strong> — <strong>{{ $ctaActual->nombre }}</strong>
                    <span class="badge bg-light text-dark border ms-2 text-uppercase">{{ $ctaActual->naturaleza }}</span>
                </div>
                <small class="text-muted">Movimientos contabilizados: {{ $movsCuenta->count() }}</small>
            </div>

            <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
                <table class="table ocean-table table-hover mb-0">
                    <thead class="position-sticky top-0" style="z-index: 2;">
                        <tr>
                            <th>Fecha</th>
                            <th>Asiento</th>
                            <th>Concepto / Detalle</th>
                            <th class="text-end">Debe ($)</th>
                            <th class="text-end">Haber ($)</th>
                            <th class="text-end">Saldo ($)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($movsCuenta as $mov)
                            @php
                                $debe = (float) $mov->debe;
                                $haber = (float) $mov->haber;
                                $totalDebeCuenta += $debe;
                                $totalHaberCuenta += $haber;
                                $saldoAcum += $esDeudora ? ($debe - $haber) : ($haber - $debe);
                            @endphp
                            <tr>
                                <td>{{ $mov->asientoContable->fecha?->format('d/m/Y') }}</td>
                                <td class="font-monospace fw-bold">
                                    <a href="{{ route('contabilidad.asientos.show', $mov->asientoContable) }}" class="text-decoration-none">
                                        {{ $mov->asientoContable->numero_asiento }}
                                    </a>
                                </td>
                                <td>{{ $mov->descripcion ?: $mov->asientoContable->concepto }}</td>
                                <td class="text-end font-monospace">{{ $debe > 0 ? '$' . number_format($debe, 2) : '-' }}</td>
                                <td class="text-end font-monospace">{{ $haber > 0 ? '$' . number_format($haber, 2) : '-' }}</td>
                                <td class="text-end font-monospace fw-semibold">${{ number_format($saldoAcum, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">No hay movimientos contabilizados para esta cuenta.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($movsCuenta->isNotEmpty())
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="3" class="text-end">TOTALES / SALDO FINAL:</td>
                                <td class="text-end font-monospace">${{ number_format($totalDebeCuenta, 2) }}</td>
                                <td class="text-end font-monospace">${{ number_format($totalHaberCuenta, 2) }}</td>
                                <td class="text-end font-monospace text-primary">${{ number_format($saldoAcum, 2) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    @empty
        <div class="ocean-card text-center py-4 text-muted">
            No hay movimientos contabilizados para el filtro seleccionado.
        </div>
    @endforelse
@endsection