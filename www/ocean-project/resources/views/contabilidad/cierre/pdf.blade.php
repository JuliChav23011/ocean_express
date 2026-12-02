<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Expediente Contable - {{ $periodo->nombre }}</title>
    <style>
        @page { margin: 18mm 15mm; }
        body {
            font-family: DejaVu Sans, "Segoe UI", Arial, sans-serif;
            font-size: 9.5px;
            color: #263849;
            line-height: 1.35;
        }
        .header {
            border-bottom: 2px solid #145a86;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header table { width: 100%; border-collapse: collapse; }
        .company-name {
            font-size: 16px;
            font-weight: bold;
            color: #10283f;
            margin: 0;
        }
        .doc-title {
            font-size: 12px;
            font-weight: bold;
            color: #145a86;
            text-transform: uppercase;
            text-align: right;
        }
        .meta { font-size: 8.5px; color: #708397; }
        .section-title {
            background-color: #eaf5fb;
            border-left: 4px solid #145a86;
            padding: 6px 9px;
            font-size: 10px;
            font-weight: bold;
            color: #10283f;
            margin: 14px 0 8px 0;
            text-transform: uppercase;
        }
        table.grid { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.grid th {
            background-color: #10283f;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
            padding: 5px 6px;
            font-size: 8.5px;
        }
        table.grid td {
            border-bottom: 1px solid #e5ebf1;
            padding: 4.5px 6px;
            vertical-align: top;
        }
        table.grid tr:nth-child(even) td { background-color: #f4f7fb; }
        table.grid tfoot td {
            background-color: #eaf5fb;
            color: #10283f;
            font-weight: bold;
            border-top: 1.5px solid #2187bc;
            border-bottom: 2px solid #10283f;
        }
        .text-end { text-align: right !important; }
        .text-center { text-align: center !important; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
        .bold { font-weight: bold; }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            font-size: 8px;
            font-weight: bold;
            border-radius: 4px;
            background-color: #eaf5fb;
            color: #145a86;
            border: 1px solid #2187bc;
        }
        .kpi-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .kpi-table td {
            width: 25%;
            border: 1px solid #e8eef3;
            background-color: #f4f7fb;
            padding: 7px 8px;
        }
        .kpi-label { font-size: 8px; color: #708397; text-transform: uppercase; font-weight: bold; }
        .kpi-val { font-size: 12px; font-weight: bold; color: #145a86; margin-top: 2px; }
        .page-break { page-break-before: always; }
        .signatures { margin-top: 35px; width: 100%; border-collapse: collapse; }
        .signatures td { width: 50%; text-align: center; padding-top: 25px; }
        .sig-line { width: 70%; margin: 0 auto 4px auto; border-top: 1px solid #263849; }
    </style>
</head>
<body>

    <div class="header">
        <table>
            <tr>
                <td>
                    <p class="company-name">{{ $empresa->nombre ?? 'Ocean Express' }}</p>
                    <div class="meta">
                        NIT: {{ $empresa->nit ?? '1123-220994-101-5' }} · NRC: {{ $empresa->nrc ?? '314589-2' }}<br>
                        {{ $empresa->direccion ?? 'Usulutan, El Salvador' }} · Moneda: USD ($)
                    </div>
                </td>
                <td class="text-end">
                    <div class="doc-title">Expediente Contable de Cierre</div>
                    <div class="meta">
                        Periodo: <strong>{{ $periodo->nombre }}</strong> ({{ $periodo->fecha_inicio->format('d/m/Y') }} al {{ $periodo->fecha_fin->format('d/m/Y') }})<br>
                        Estado del Periodo: <span class="badge">{{ strtoupper($periodo->estado) }}</span><br>
                        Generado: {{ now()->format('d/m/Y H:i') }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <table class="kpi-table">
        <tr>
            <td>
                <div class="kpi-label">Asientos Contabilizados</div>
                <div class="kpi-val">{{ $asientos->count() }}</div>
            </td>
            <td>
                <div class="kpi-label">Ingresos Operativos</div>
                <div class="kpi-val">${{ number_format($totalIngresos, 2) }}</div>
            </td>
            <td>
                <div class="kpi-label">Utilidad / Perdida Neta</div>
                <div class="kpi-val">${{ number_format($utilidadNeta, 2) }}</div>
            </td>
            <td>
                <div class="kpi-label">Total Activos</div>
                <div class="kpi-val">${{ number_format($totalActivos, 2) }}</div>
            </td>
        </tr>
    </table>

    <div class="section-title">1. Libro Diario del Periodo ({{ $periodo->nombre }})</div>
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 10%;">Fecha</th>
                <th style="width: 10%;">Asiento</th>
                <th style="width: 12%;">Codigo</th>
                <th style="width: 26%;">Cuenta Contable</th>
                <th style="width: 22%;">Concepto / Detalle</th>
                <th class="text-end" style="width: 10%;">Debe ($)</th>
                <th class="text-end" style="width: 10%;">Haber ($)</th>
            </tr>
        </thead>
        <tbody>
            @php $sumaDiarioDebe = 0; $sumaDiarioHaber = 0; @endphp
            @foreach($asientos as $asiento)
                @foreach($asiento->detalles as $det)
                    @php
                        $sumaDiarioDebe += (float) $det->debe;
                        $sumaDiarioHaber += (float) $det->haber;
                    @endphp
                    <tr>
                        <td>{{ $asiento->fecha->format('d/m/Y') }}</td>
                        <td class="mono bold">{{ $asiento->numero_asiento }}</td>
                        <td class="mono">{{ $det->cuentaContable->codigo ?? '-' }}</td>
                        <td>{{ $det->cuentaContable->nombre ?? '-' }}</td>
                        <td>{{ $det->descripcion ?: $asiento->concepto }}</td>
                        <td class="text-end mono">{{ $det->debe > 0 ? '$' . number_format($det->debe, 2) : '-' }}</td>
                        <td class="text-end mono">{{ $det->haber > 0 ? '$' . number_format($det->haber, 2) : '-' }}</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" class="text-end">TOTAL MOVIMIENTOS LIBRO DIARIO:</td>
                <td class="text-end mono">${{ number_format($sumaDiarioDebe, 2) }}</td>
                <td class="text-end mono">${{ number_format($sumaDiarioHaber, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="page-break"></div>
    <div class="section-title">2. Balance de Comprobacion de Sumas y Saldos</div>
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 14%;">Codigo</th>
                <th style="width: 38%;">Cuenta Contable</th>
                <th class="text-end" style="width: 12%;">Debe ($)</th>
                <th class="text-end" style="width: 12%;">Haber ($)</th>
                <th class="text-end" style="width: 12%;">S. Deudor ($)</th>
                <th class="text-end" style="width: 12%;">S. Acreedor ($)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($balanza as $fila)
                <tr>
                    <td class="mono">{{ $fila['cuenta']->codigo }}</td>
                    <td>{{ $fila['cuenta']->nombre }}</td>
                    <td class="text-end mono">${{ number_format($fila['debe'], 2) }}</td>
                    <td class="text-end mono">${{ number_format($fila['haber'], 2) }}</td>
                    <td class="text-end mono">{{ $fila['saldo_deudor'] > 0 ? '$' . number_format($fila['saldo_deudor'], 2) : '-' }}</td>
                    <td class="text-end mono">{{ $fila['saldo_acreedor'] > 0 ? '$' . number_format($fila['saldo_acreedor'], 2) : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2" class="text-end">TOTALES BALANCE DE COMPROBACION:</td>
                <td class="text-end mono">${{ number_format($totalesBalanza['debe'], 2) }}</td>
                <td class="text-end mono">${{ number_format($totalesBalanza['haber'], 2) }}</td>
                <td class="text-end mono">${{ number_format($totalesBalanza['saldo_deudor'], 2) }}</td>
                <td class="text-end mono">${{ number_format($totalesBalanza['saldo_acreedor'], 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="section-title">3. Estado de Resultados ({{ $periodo->nombre }})</div>
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 15%;">Rubro</th>
                <th style="width: 15%;">Codigo</th>
                <th style="width: 50%;">Cuenta Contable</th>
                <th class="text-end" style="width: 20%;">Saldo ($)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($ingresos as $item)
                <tr>
                    <td>Ingreso</td>
                    <td class="mono">{{ $item['cuenta']->codigo }}</td>
                    <td>{{ $item['cuenta']->nombre }}</td>
                    <td class="text-end mono">${{ number_format($item['saldo_neto'], 2) }}</td>
                </tr>
            @endforeach
            @foreach($costos as $item)
                <tr>
                    <td>Costo</td>
                    <td class="mono">{{ $item['cuenta']->codigo }}</td>
                    <td>{{ $item['cuenta']->nombre }}</td>
                    <td class="text-end mono">${{ number_format($item['saldo_neto'], 2) }}</td>
                </tr>
            @endforeach
            @foreach($gastos as $item)
                <tr>
                    <td>Gasto</td>
                    <td class="mono">{{ $item['cuenta']->codigo }}</td>
                    <td>{{ $item['cuenta']->nombre }}</td>
                    <td class="text-end mono">${{ number_format($item['saldo_neto'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" class="text-end">UTILIDAD / PERDIDA NETA DEL PERIODO:</td>
                <td class="text-end mono">${{ number_format($utilidadNeta, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="section-title">4. Balance General al {{ $periodo->fecha_fin->format('d/m/Y') }}</div>
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 15%;">Clasificacion</th>
                <th style="width: 15%;">Codigo</th>
                <th style="width: 50%;">Cuenta Contable</th>
                <th class="text-end" style="width: 20%;">Saldo ($)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($activos as $item)
                <tr>
                    <td>Activo</td>
                    <td class="mono">{{ $item['cuenta']->codigo }}</td>
                    <td>{{ $item['cuenta']->nombre }}</td>
                    <td class="text-end mono">
                        ${{ number_format($item['cuenta']->naturaleza === 'deudora' ? $item['saldo_neto'] : -$item['saldo_neto'], 2) }}
                    </td>
                </tr>
            @endforeach
            @foreach($pasivos as $item)
                <tr>
                    <td>Pasivo</td>
                    <td class="mono">{{ $item['cuenta']->codigo }}</td>
                    <td>{{ $item['cuenta']->nombre }}</td>
                    <td class="text-end mono">${{ number_format($item['saldo_neto'], 2) }}</td>
                </tr>
            @endforeach
            @foreach($patrimonio as $item)
                <tr>
                    <td>Patrimonio</td>
                    <td class="mono">{{ $item['cuenta']->codigo }}</td>
                    <td>{{ $item['cuenta']->nombre }}</td>
                    <td class="text-end mono">${{ number_format($item['saldo_neto'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2" class="text-end">TOTAL ACTIVOS: ${{ number_format($totalActivos, 2) }}</td>
                <td colspan="2" class="text-end">TOTAL PASIVO + PATRIMONIO: ${{ number_format($totalPasivoPatrimonio, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <table class="signatures">
        <tr>
            <td>
                <div class="sig-line"></div>
                <strong>{{ $empresa->representante_legal ?? 'Milena Vanessa Amaya Castillo' }}</strong><br>
                <span class="meta">Representante Legal · Ocean Express</span>
            </td>
            <td>
                <div class="sig-line"></div>
                <strong>Departamento de Contabilidad</strong><br>
                <span class="meta">Elaborado y Validado en Sistema</span>
            </td>
        </tr>
    </table>

</body>
</html>