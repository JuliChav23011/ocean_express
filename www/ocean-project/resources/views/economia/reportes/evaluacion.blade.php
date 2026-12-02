<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">

    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #263238;
        }

        h1 {
            color: #123b5d;
            font-size: 23px;
            margin-bottom: 5px;
        }

        h2 {
            font-size: 15px;
            color: #123b5d;
            border-bottom: 1px solid #b0bec5;
            padding-bottom: 6px;
            margin-top: 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        th, td {
            border: 1px solid #cfd8dc;
            padding: 6px;
            text-align: left;
        }

        th {
            background: #edf3f7;
        }

        .encabezado {
            border-bottom: 3px solid #123b5d;
            padding-bottom: 8px;
        }

        .nota {
            background: #f1f5f9;
            padding: 12px;
            margin-top: 15px;
        }

        .pie {
            margin-top: 15px;
            font-size: 9px;
            color: #607d8b;
        }
    </style>
</head>

<body>

    <div class="encabezado">
        <h1>Ocean Express</h1>
        <strong>Reporte de evaluación económica</strong>
        <p>Ingeniería Económica</p>
    </div>

    <h2>1. Información general</h2>

    <table>
        <tr>
            <th>Empresa</th>
            <td>{{ $estudio->empresa->nombre }}</td>
        </tr>

        <tr>
            <th>Estudio</th>
            <td>{{ $estudio->nombre }}</td>
        </tr>

        <tr>
            <th>Alternativa</th>
            <td>{{ $alternativa->nombre }}</td>
        </tr>

        <tr>
            <th>Fecha de evaluación</th>
            <td>{{ $evaluacion->fecha_evaluacion }}</td>
        </tr>

        <tr>
            <th>Tipo de evaluación</th>
            <td>
                {{ $evaluacion->tipo_evaluacion === 'despues_impuestos' ? 'Después de impuestos' : 'Antes de impuestos' }}
            </td>
        </tr>

        <tr>
            <th>TMAR</th>
            <td>{{ number_format($evaluacion->tasa_descuento, 2) }}%</td>
        </tr>

        <tr>
            <th>Horizonte</th>
            <td>{{ $evaluacion->horizonte_anios }} años</td>
        </tr>

        <tr>
            <th>Método de depreciación</th>
            <td>
                {{ ucfirst(str_replace('_', ' ', $evaluacion->metodo_depreciacion)) }}
            </td>
        </tr>
    </table>

    <h2>2. Indicadores económicos y verificación cruzada</h2>

    <table>
        <thead>
            <tr>
                <th>Indicador</th>
                <th>Sistema</th>
                <th>Manual</th>
                <th>Diferencia</th>
            </tr>
        </thead>

        <tbody>

            @foreach([
                ['VPN', 'vpn', 'vpn_manual', 2],
                ['TIR (%)', 'tir', 'tir_manual', 4],
                ['CAUE', 'caue', 'caue_manual', 2],
                ['B/C', 'relacion_beneficio_costo', 'bc_manual', 4]
            ] as [$nombre, $campo, $manual, $decimales])

                <tr>
                    <th>{{ $nombre }}</th>

                    <td>
                        {{ $evaluacion->$campo === null
                            ? 'No aplica'
                            : number_format($evaluacion->$campo, $decimales) }}
                    </td>

                    <td>
                        {{ $evaluacion->$campo === null
                            ? 'No aplica'
                            : ($evaluacion->$manual === null
                                ? 'Pendiente'
                                : number_format($evaluacion->$manual, $decimales)) }}
                    </td>

                    <td>
                        {{ $evaluacion->$campo !== null && $evaluacion->$manual !== null
                            ? number_format(abs($evaluacion->$campo - $evaluacion->$manual), $decimales)
                            : '—' }}
                    </td>
                </tr>

            @endforeach

        </tbody>
    </table>

    <p>
        <strong>Moneda:</strong> {{ $estudio->moneda }}
    </p>

    <p>
        <strong>Periodo de recuperación:</strong>

        {{ $evaluacion->periodo_recuperacion === null
            ? 'No aplica'
            : number_format($evaluacion->periodo_recuperacion, 2) . ' años' }}
    </p>

    <h2>3. Estado de verificación</h2>

    <p>
        <strong>Resultado:</strong>

        @if($evaluacion->verificacion_correcta)
            Verificada
        @elseif($evaluacion->observaciones_verificacion)
            Con diferencias
        @else
            Pendiente
        @endif
    </p>

    <p>
        {{ $evaluacion->observaciones_verificacion
            ?? 'Sin observaciones registradas.' }}
    </p>

    <h2>4. Conclusiones</h2>

    <p>
        {{ $evaluacion->conclusion
            ?? 'La decisión final requiere comparar las alternativas del estudio.' }}
    </p>

    <div class="nota">
        Los resultados corresponden a la evaluación almacenada.
        Su interpretación depende de los supuestos y datos utilizados.
        Un VPN negativo en alternativas exclusivamente de costos
        no implica necesariamente que el servicio deba rechazarse.
    </div>

    <div class="pie">
        Reporte generado por el sistema Ocean Express.
        <br>
        Fecha de generación: {{ now()->format('d/m/Y H:i') }}
    </div>

</body>
</html>
