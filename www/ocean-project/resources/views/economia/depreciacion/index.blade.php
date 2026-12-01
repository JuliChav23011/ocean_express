@extends('layouts.app')

@section('title', 'Depreciación')

@section('content')

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">

        <div>
            <h2 class="fw-bold">Depreciación</h2>
            <p class="text-muted mb-0">
                Cálculo y comparación de métodos de depreciación.
            </p>
        </div>

        <a href="{{ route('economia.index') }}"
           class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Volver
        </a>

    </div>

    <div class="card shadow-sm border-0">

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>Código</th>
                            <th>Alternativa</th>
                            <th>Estudio</th>
                            <th>Inversión inicial</th>
                            <th>Vida útil</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($alternativas as $alternativa)

                            @php
                                $aplica = $alternativa->tipo === 'compra_activo'
                                    && $alternativa->metodo_depreciacion !== 'no_aplica';
                            @endphp

                            <tr>

                                <td>{{ $alternativa->codigo }}</td>

                                <td>{{ $alternativa->nombre }}</td>

                                <td>{{ $alternativa->estudioInversion->nombre }}</td>

                                <td>
                                    {{ $alternativa->estudioInversion->moneda }}
                                    {{ number_format($alternativa->inversion_inicial, 2) }}
                                </td>

                                <td>
                                    {{ $alternativa->vida_util_anios
                                        ? $alternativa->vida_util_anios . ' años'
                                        : 'No aplica' }}
                                </td>

                                <td>
                                    @if($aplica)
                                        <span class="badge bg-success">
                                            Aplica
                                        </span>
                                    @else
                                        <span class="badge bg-secondary">
                                            No aplica
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    <a href="{{ route('economia.depreciacion.show', $alternativa) }}"
                                       class="btn btn-sm btn-primary">
                                        <i class="bi bi-calculator"></i>
                                        {{ $aplica ? 'Calcular' : 'Consultar' }}
                                    </a>
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="7" class="text-center text-muted">
                                    No hay alternativas registradas.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            {{ $alternativas->links('pagination::bootstrap-5') }}

        </div>

    </div>

</div>

@endsection
