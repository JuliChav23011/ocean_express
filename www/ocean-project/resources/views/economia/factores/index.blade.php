@extends('layouts.app')

@section('title', 'Factores financieros')

@section('content')

<div class="container-fluid">

    <h1 class="fw-bold">Factores y equivalencias financieras</h1>

    <p class="text-muted">
        Valor del dinero en el tiempo y conversion de tasas de interes.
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

    <div class="row g-4">

        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-body">

                    <h5 class="fw-bold mb-3">Datos del calculo</h5>

                    <form method="GET"
                          action="{{ route('economia.factores.index') }}">

                        <div class="mb-3">
                            <label class="form-label">Operacion</label>

                            <select name="tipo"
                                    id="tipo"
                                    class="form-select"
                                    required>

                                @foreach($tipos as $codigo => $nombre)
                                    <option value="{{ $codigo }}"
                                        @selected(request('tipo', 'FP') === $codigo)>
                                        {{ $nombre }}
                                    </option>
                                @endforeach

                            </select>
                        </div>

                        <div class="mb-3" id="grupoMonto">
                            <label class="form-label">Monto (USD)</label>

                            <input type="number"
                                   name="monto"
                                   id="monto"
                                   class="form-control"
                                   min="0"
                                   step="0.01"
                                   value="{{ request('monto', 1000) }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label" id="labelTasa">
                                Tasa por periodo (%)
                            </label>

                            <input type="number"
                                   name="tasa"
                                   class="form-control"
                                   min="0"
                                   max="100"
                                   step="0.0001"
                                   value="{{ request('tasa', 15) }}"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" id="labelPeriodos">
                                Numero de periodos
                            </label>

                            <input type="number"
                                   name="periodos"
                                   class="form-control"
                                   min="1"
                                   max="100"
                                   value="{{ request('periodos', 4) }}"
                                   required>
                        </div>

                        <button class="btn btn-primary">
                            Calcular
                        </button>

                        <a href="{{ route('economia.factores.index') }}"
                           class="btn btn-outline-secondary">
                            Limpiar
                        </a>

                    </form>

                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-body">

                    <h5 class="fw-bold">Resultado</h5>

                    @if($resultado !== null)

                        <p>{{ $tipos[request('tipo')] }}</p>

                        @if($resultado['factor'] !== null)

                            <p class="text-muted">Factor financiero</p>

                            <h4>
                                {{ number_format($resultado['factor'], 8) }}
                            </h4>

                            <hr>

                            <p class="text-muted">Monto equivalente</p>

                            <h2 class="text-primary">
                                USD {{ number_format($resultado['resultado'], 2) }}
                            </h2>

                        @else

                            <p class="text-muted">Tasa efectiva anual</p>

                            <h2 class="text-primary">
                                {{ number_format($resultado['resultado'], 4) }}%
                            </h2>

                        @endif

                    @else

                        <p class="text-muted">
                            Ingrese los datos para obtener el resultado.
                        </p>

                    @endif

                </div>
            </div>
        </div>

    </div>

    <div class="card shadow-sm mt-4">
        <div class="card-body">

            <h5 class="fw-bold">Formulas financieras</h5>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle text-center">                  
                  <thead class="table-light">
                        <tr>
                            <th>Factor</th>
                            <th>Formula</th>
                            <th>Aplicacion</th>
                        </tr>
                    </thead>
                    
                    <tbody>
                        <tr>
                            <td><strong>F/P</strong></td>
                            <td>\(\displaystyle (1+i)^n\)</td>
                            <td>Valor futuro</td>
                        </tr>

                        <tr>
                            <td><strong>P/F</strong></td>
                            <td>\(\displaystyle \frac{1}{(1+i)^n}\)</td>
                            <td>Valor presente</td>
                        </tr>

                        <tr>
                            <td><strong>F/A</strong></td>
                            <td>\(\displaystyle \frac{(1+i)^n-1}{i}\)</td>
                            <td>Acumulación de anualidades</td>
                        </tr>

                        <tr>
                            <td><strong>A/F</strong></td>
                            <td>\(\displaystyle \frac{i}{(1+i)^n-1}\)</td>
                            <td>Fondo de amortización</td>
                        </tr>

                        <tr>
                            <td><strong>P/A</strong></td>
                            <td>\(\displaystyle \frac{(1+i)^n-1}{i(1+i)^n}\)</td>
                            <td>Valor presente de anualidades</td>
                        </tr>

                        <tr>
                            <td><strong>A/P</strong></td>
                            <td>\(\displaystyle \frac{i(1+i)^n}{(1+i)^n-1}\)</td>
                            <td>Recuperación de capital</td>
                        </tr>

                        <tr>
                            <td><strong>Interés simple</strong></td>
                            <td>\(\displaystyle F=P(1+in)\)</td>
                            <td>Monto final</td>
                        </tr>

                        <tr>
                            <td><strong>Interés compuesto</strong></td>
                            <td>\(\displaystyle F=P(1+i)^n\)</td>
                            <td>Monto capitalizado</td>
                        </tr>

                        <tr>
                            <td><strong>Tasa efectiva</strong></td>
                            <td>\(\displaystyle i_{\mathrm{ef}}=\left(1+\frac{j}{m}\right)^m-1\)</td>
                            <td>Conversión de tasa nominal anual</td>
                        </tr>
                    </tbody>

                </table>
            </div>

            
            <div class="row g-2 small text-muted mb-0">

                <div class="col-6 col-md-3">
                    <div><strong>P:</strong> Valor presente.</div>
                    <div><strong>F:</strong> Valor futuro.</div>
                </div>

                <div class="col-6 col-md-3">
                    <div><strong>A:</strong> Anualidad.</div>
                    <div><strong>i:</strong> Tasa por período.</div>
                </div>

                <div class="col-6 col-md-3">
                    <div><strong>n:</strong> Número de períodos.</div>
                    <div><strong>j:</strong> Tasa nominal anual.</div>
                </div>

                <div class="col-6 col-md-3">
                    <div><strong>m:</strong> Capitalizaciones por año.</div>
                    <div>Las anualidades son vencidas.</div>
                </div>

                <div class="col-12 mt-2">
                    <span>
                        Para tasa cero, se utilizan los límites correspondientes
                        de los factores.
                    </span>
                </div>

            </div>


        </div>
    </div>

</div>

<script>
    const tipo = document.getElementById('tipo');
    const monto = document.getElementById('monto');

    function actualizarCampos() {
        const efectiva = tipo.value === 'efectiva';

        document.getElementById('grupoMonto').hidden = efectiva;

        monto.disabled = efectiva;
        monto.required = !efectiva;

        document.getElementById('labelTasa').textContent =
            efectiva ? 'Tasa nominal anual (%)' : 'Tasa por periodo (%)';

        document.getElementById('labelPeriodos').textContent =
            efectiva ? 'Capitalizaciones por año' : 'Numero de periodos';
    }

    tipo.addEventListener('change', actualizarCampos);
    actualizarCampos();
</script>
<script>
    window.MathJax = {
        tex: {
            inlineMath: [['\\(', '\\)']]
        }
    };
</script>

    <script defer
        src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-chtml.js">
    </script>

<style>
    .table mjx-container {
        font-size: 115% !important;
        margin: 10px 0 !important;
    }

    .table td {
        padding: 14px 18px;
    }
</style>

@endsection
