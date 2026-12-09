<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte Administrativo de Ingresos — SGAE Prepa 5</title>
    <style>
        @page {
            margin: 14mm 14mm 18mm 14mm;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8.5pt;
            color: #1f2937;
            margin: 0;
            padding: 0;
        }

        /* PIE DE PÁGINA FIJO */
        .pdf-footer {
            position: fixed;
            bottom: -12mm;
            left: 0;
            right: 0;
            border-top: 1px solid #cbd5e1;
            padding-top: 4px;
            font-size: 7.2pt;
            color: #64748b;
        }

        .pdf-footer table {
            width: 100%;
            border-collapse: collapse;
        }

        .page-number::after {
            content: "Página " counter(page);
        }

        /* ENCABEZADO INSTITUCIONAL */
        .header-box {
            border-bottom: 3px solid #198754;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .institucion-nombre {
            font-size: 13pt;
            font-weight: bold;
            color: #212529;
            letter-spacing: 0.4px;
            margin: 0 0 2px 0;
        }

        .documento-titulo {
            font-size: 11pt;
            font-weight: bold;
            color: #198754;
            text-transform: uppercase;
            margin: 0 0 3px 0;
        }

        .documento-subtitulo {
            font-size: 8pt;
            color: #4b5563;
            margin: 0;
        }

        .meta-box {
            background-color: #f4f6f9;
            border: 1px solid #d1d5db;
            padding: 7px 10px;
            font-size: 7.8pt;
            line-height: 1.45;
        }

        .meta-label {
            font-weight: bold;
            color: #212529;
        }

        /* TARJETAS KPI */
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 14px -8px;
        }

        .kpi-card {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-top: 3px solid #212529;
            padding: 8px 10px;
            vertical-align: top;
        }

        .kpi-card-primary {
            background-color: #ecfdf5;
            border: 1px solid #a7f3d0;
            border-top: 3px solid #198754;
        }

        .kpi-title {
            font-size: 7.2pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #475569;
            margin-bottom: 4px;
        }

        .kpi-value {
            font-size: 13.5pt;
            font-weight: bold;
            color: #111827;
        }

        .kpi-value-green {
            color: #15803d;
        }

        .kpi-note {
            font-size: 7pt;
            color: #64748b;
            margin-top: 2px;
        }

        /* TÍTULOS DE SECCIÓN */
        .section-title {
            font-size: 9.2pt;
            font-weight: bold;
            color: #212529;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border-left: 4px solid #198754;
            padding-left: 7px;
            margin: 12px 0 6px 0;
        }

        /* TABLAS DE DATOS */
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        table.data-table thead {
            display: table-header-group;
        }

        table.data-table tr {
            page-break-inside: avoid;
        }

        table.data-table th {
            background-color: #212529;
            color: #ffffff;
            font-size: 7.6pt;
            font-weight: bold;
            text-transform: uppercase;
            padding: 6px 7px;
            border: 1px solid #212529;
            text-align: left;
        }

        table.data-table td {
            padding: 5.5px 7px;
            border: 1px solid #d1d5db;
            vertical-align: top;
            font-size: 7.9pt;
        }

        table.data-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .nowrap { white-space: nowrap; }
        .fw-bold { font-weight: bold; }
        .text-muted { color: #64748b; }

        .total-row td {
            background-color: #e9ecef !important;
            font-weight: bold;
            font-size: 8.6pt;
            color: #111827;
            border-top: 2px solid #212529;
        }

        .total-highlight {
            color: #15803d;
            font-size: 9.4pt;
        }

        .concepto-item {
            margin: 0 0 2px 0;
            line-height: 1.3;
        }

        .concepto-item:last-child {
            margin-bottom: 0;
        }

        .nota-contable {
            background-color: #f8fafc;
            border-left: 3px solid #64748b;
            padding: 6px 9px;
            font-size: 7.4pt;
            color: #475569;
            margin: 8px 0 18px 0;
        }

        /* ZONA DE FIRMAS */
        .bloque-firmas {
            page-break-inside: avoid;
            margin-top: 26px;
        }

        .firmas-table {
            width: 100%;
            border-collapse: collapse;
        }

        .firmas-table td {
            width: 50%;
            text-align: center;
            vertical-align: bottom;
            padding: 0 36px;
        }

        .linea-firma {
            border-top: 1px solid #212529;
            margin-top: 34px;
            padding-top: 5px;
            font-size: 8pt;
            font-weight: bold;
            color: #111827;
        }

        .cargo-firma {
            font-size: 7.3pt;
            color: #4b5563;
            margin-top: 2px;
        }
    </style>
</head>
<body>

    {{-- PIE DE PÁGINA FIJO --}}
    <div class="pdf-footer">
        <table>
            <tr>
                <td>SGAE Prepa 5 · Reporte Administrativo de Ingresos (solo pagos acreditados)</td>
                <td class="text-right">
                    Emitido el {{ $fechaEmision->format('d/m/Y H:i') }} &nbsp;|&nbsp; <span class="page-number"></span>
                </td>
            </tr>
        </table>
    </div>

    {{-- ENCABEZADO INSTITUCIONAL --}}
    <div class="header-box">
        <table class="header-table">
            <tr>
                <td style="width: 62%; vertical-align: top;">
                    <div class="institucion-nombre">PREPARATORIA NO. 5 — SGAE</div>
                    <div class="documento-titulo">Reporte Administrativo de Ingresos</div>
                    <div class="documento-subtitulo">
                        Sistema de Gestión Administrativa Escolar · Control de Recaudación
                        @if($periodoActual !== '')
                            &nbsp;|&nbsp; Ciclo vigente: <strong>{{ $periodoActual }}</strong>
                        @endif
                    </div>
                </td>
                <td style="width: 38%; vertical-align: top;">
                    <div class="meta-box">
                        <div>
                            <span class="meta-label">Periodo consultado:</span>
                            {{ $inicio->format('d/m/Y') }} al {{ $fin->format('d/m/Y') }}
                            ({{ $diasCalendario }} {{ $diasCalendario === 1 ? 'día' : 'días' }})
                        </div>
                        <div>
                            <span class="meta-label">Filtro de servicio:</span>
                            @if($servicioFiltrado)
                                {{ $servicioFiltrado->articulo ? $servicioFiltrado->articulo . ' — ' : '' }}{{ \Illuminate\Support\Str::limit($servicioFiltrado->concepto, 58) }}
                            @else
                                Todos los servicios acreditados
                            @endif
                        </div>
                        <div>
                            <span class="meta-label">Fecha de emisión:</span>
                            {{ $fechaEmision->format('d/m/Y H:i') }} hrs
                        </div>
                        <div>
                            <span class="meta-label">Elaboró:</span>
                            {{ $emitidoPor }}
                        </div>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    {{-- TARJETAS DE RESUMEN EJECUTIVO --}}
    <table class="kpi-table">
        <tr>
            <td class="kpi-card kpi-card-primary" style="width: 36%;">
                <div class="kpi-title">Total Recaudado (MXN)</div>
                <div class="kpi-value kpi-value-green">${{ number_format($totalRecaudado, 2) }}</div>
                <div class="kpi-note">Suma exclusiva de solicitudes con estado PAGADA</div>
            </td>
            <td class="kpi-card" style="width: 32%;">
                <div class="kpi-title">Solicitudes Pagadas</div>
                <div class="kpi-value">{{ $totalSolicitudes }}</div>
                <div class="kpi-note">Folios acreditados dentro del intervalo</div>
            </td>
            <td class="kpi-card" style="width: 32%;">
                <div class="kpi-title">Conceptos / Trámites Cobrados</div>
                <div class="kpi-value">{{ $totalConceptos }}</div>
                <div class="kpi-note">Servicios individuales incluidos en los folios</div>
            </td>
        </tr>
    </table>

    {{-- 1. RESUMEN AGRUPADO POR CONCEPTO --}}
    <div class="section-title">1. Resumen de Ingresos por Concepto</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 17%;">Artículo</th>
                <th style="width: 57%;">Concepto del Servicio</th>
                <th class="text-center" style="width: 11%;">Cobros</th>
                <th class="text-right" style="width: 15%;">Importe</th>
            </tr>
        </thead>
        <tbody>
            @foreach($resumenServicios as $srv)
                <tr>
                    <td class="nowrap fw-bold">{{ $srv['articulo'] }}</td>
                    <td>{{ $srv['concepto'] }}</td>
                    <td class="text-center fw-bold">{{ $srv['cantidad'] }}</td>
                    <td class="text-right nowrap fw-bold">${{ number_format($srv['subtotal'], 2) }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="2" class="text-right">TOTAL POR CONCEPTOS</td>
                <td class="text-center">{{ $totalConceptos }}</td>
                <td class="text-right nowrap total-highlight">${{ number_format($totalRecaudado, 2) }}</td>
            </tr>
        </tbody>
    </table>

    {{-- 2. DESGLOSE DETALLADO DE PAGOS ACREDITADOS --}}
    <div class="section-title">2. Desglose Detallado de Pagos Acreditados</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 11%;">Folio</th>
                <th style="width: 12%;">Fecha de Pago</th>
                <th style="width: 11%;">Matrícula</th>
                <th style="width: 22%;">Nombre del Alumno</th>
                <th style="width: 33%;">Concepto(s) Cobrados</th>
                <th class="text-right" style="width: 11%;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($filasDetalle as $fila)
                <tr>
                    <td class="nowrap fw-bold">{{ $fila['folio'] }}</td>
                    <td class="nowrap">
                        {{ $fila['fecha_pago'] ? $fila['fecha_pago']->format('d/m/Y H:i') : 'N/D' }}
                    </td>
                    <td class="nowrap">{{ $fila['matricula'] }}</td>
                    <td class="fw-bold">{{ $fila['alumno'] }}</td>
                    <td>
                        @foreach($fila['conceptos'] as $item)
                            <div class="concepto-item">
                                &bull; {{ $item['concepto'] }}
                                <span class="text-muted nowrap">(${{ number_format($item['precio'], 2) }})</span>
                            </div>
                        @endforeach
                    </td>
                    <td class="text-right nowrap fw-bold">${{ number_format($fila['total'], 2) }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="5" class="text-right">GRAN TOTAL RECAUDADO ({{ $totalSolicitudes }} {{ $totalSolicitudes === 1 ? 'SOLICITUD' : 'SOLICITUDES' }})</td>
                <td class="text-right nowrap total-highlight">${{ number_format($totalRecaudado, 2) }}</td>
            </tr>
        </tbody>
    </table>

    {{-- NOTA CONTABLE --}}
    <div class="nota-contable">
        <strong>Nota contable:</strong> Este reporte incluye únicamente solicitudes con pago acreditado (estado <strong>PAGADA</strong>) filtradas por su fecha real de pago; las solicitudes pendientes y canceladas quedan excluidas.
        @if($servicioFiltrado)
            Al encontrarse activo un filtro por servicio específico, el importe total corresponde exclusivamente al concepto seleccionado dentro de cada folio.
        @endif
    </div>

    {{-- ZONA DE FIRMAS --}}
    <div class="bloque-firmas">
        <table class="firmas-table">
            <tr>
                <td>
                    <div class="linea-firma">{{ $emitidoPor }}</div>
                    <div class="cargo-firma">Elaboró · Administración SGAE</div>
                </td>
                <td>
                    <div class="linea-firma">Dirección / Control Escolar</div>
                    <div class="cargo-firma">Vo. Bo. · Preparatoria No. 5</div>
                </td>
            </tr>
        </table>
    </div>

</body>
</html>