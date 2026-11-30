<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Horario de Clases — {{ $alumno->matricula }}</title>
    <style>
        @page {
            margin: 18px 22px;
        }

        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10px;
            color: #212529;
            margin: 0;
            padding: 0;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            border-bottom: 2px solid #212529;
            padding-bottom: 8px;
        }

        .header-table td {
            vertical-align: middle;
        }

        .logo-cell {
            width: 66px;
        }

        .logo-img {
            width: 56px;
            height: auto;
        }

        .institucion-titulo {
            font-size: 14px;
            font-weight: bold;
            margin: 0 0 2px 0;
            letter-spacing: 0.4px;
        }

        .institucion-sub {
            font-size: 10px;
            color: #495057;
            margin: 0;
        }

        .doc-badge {
            text-align: right;
        }

        .doc-titulo {
            display: inline-block;
            background-color: #212529;
            color: #ffffff;
            font-weight: bold;
            font-size: 11px;
            padding: 5px 12px;
            border-radius: 4px;
            letter-spacing: 0.5px;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
        }

        .meta-table td {
            padding: 6px 10px;
            font-size: 9.5px;
        }

        .meta-label {
            color: #6c757d;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8px;
            display: block;
            margin-bottom: 2px;
        }

        .meta-valor {
            color: #212529;
            font-weight: bold;
            font-size: 10px;
        }

        .grid-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .grid-table th {
            background-color: #212529;
            color: #ffffff;
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 7px 5px;
            border: 1px solid #212529;
            text-align: center;
        }

        .grid-table td {
            border: 1px solid #ced4da;
            padding: 5px 6px;
            vertical-align: middle;
            height: 40px;
        }

        .col-hora {
            width: 13%;
            background-color: #f1f3f5;
            text-align: center;
        }

        .hora-texto {
            font-weight: bold;
            font-size: 9px;
            color: #212529;
        }

        .bloque-sub {
            font-size: 7.5px;
            color: #6c757d;
            margin-top: 2px;
        }

        .celda-ocupada {
            background-color: #f8f9fa;
            border-left: 3px solid #212529 !important;
        }

        .materia-nombre {
            font-weight: bold;
            font-size: 9px;
            color: #212529;
            line-height: 1.2;
        }

        .docente-nombre {
            font-size: 8px;
            color: #495057;
            margin-top: 2px;
        }

        .aula-tag {
            display: inline-block;
            background-color: #212529;
            color: #ffffff;
            font-size: 7.5px;
            font-weight: bold;
            padding: 1px 5px;
            border-radius: 3px;
            margin-top: 3px;
        }

        .celda-vacia {
            text-align: center;
            color: #adb5bd;
            font-size: 9px;
        }

        .receso-row td {
            background-color: #343a40;
            color: #ffffff;
            text-align: center;
            font-weight: bold;
            font-size: 8.5px;
            letter-spacing: 1px;
            height: 18px;
            padding: 4px;
            border: 1px solid #343a40;
        }

        .footer-note {
            margin-top: 10px;
            width: 100%;
            border-collapse: collapse;
            font-size: 8px;
            color: #6c757d;
        }
    </style>
</head>
<body>

    <table class="header-table">
        <tr>
            @if($logoBase64)
                <td class="logo-cell">
                    <img src="{{ $logoBase64 }}" alt="Prepa 5" class="logo-img">
                </td>
            @endif
            <td>
                <p class="institucion-titulo">ESCUELA PREPARATORIA NÚMERO 5 DEL ESTADO</p>
                <p class="institucion-sub">Sistema de Gestión Administrativa Escolar (SGAE Prepa 5)</p>
            </td>
            <td class="doc-badge">
                <span class="doc-titulo">HORARIO DE CLASES</span>
            </td>
        </tr>
    </table>

    <table class="meta-table">
        <tr>
            <td style="width: 38%;">
                <span class="meta-label">Alumno</span>
                <span class="meta-valor">
                    {{ trim(($alumno->apellido_paterno ?? '') . ' ' . ($alumno->apellido_materno ?? '') . ' ' . ($alumno->nombres ?? '')) }}
                </span>
            </td>
            <td style="width: 18%;">
                <span class="meta-label">Matrícula</span>
                <span class="meta-valor">{{ $alumno->matricula }}</span>
            </td>
            <td style="width: 16%;">
                <span class="meta-label">Semestre, Grupo y Área</span>
                <span class="meta-valor">{{ $alumno->semestre }}° {{ $alumno->grupo }} — {{ $alumno->etiqueta_area }}</span>
            </td>
            <td style="width: 28%;">
                <span class="meta-label">Periodo Escolar</span>
                <span class="meta-valor">{{ $periodoActual }}</span>
            </td>
        </tr>
    </table>

    <table class="grid-table">
        <thead>
            <tr>
                <th class="col-hora">Horario</th>
                @foreach($dias as $nombreDia)
                    <th>{{ $nombreDia }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($bloques as $numBloque => $infoBloque)
                <tr>
                    <td class="col-hora">
                        <div class="hora-texto">{{ $infoBloque['etiqueta'] }}</div>
                        <div class="bloque-sub">Bloque {{ $numBloque }}</div>
                    </td>

                    @foreach($dias as $numDia => $nombreDia)
                        @php
                            $celda = $mapaHorarios[$numDia . '-' . $numBloque] ?? null;
                        @endphp

                        @if($celda)
                            @php
                                $doc = $celda->asignacion?->docente;
                                $nombreDoc = $doc
                                    ? trim("{$doc->nombres} {$doc->apellido_paterno}")
                                    : 'Por asignar';
                            @endphp
                            <td class="celda-ocupada">
                                <div class="materia-nombre">{{ $celda->asignacion?->materia?->nombre ?? 'Sin materia' }}</div>
                                <div class="docente-nombre">{{ $nombreDoc }}</div>
                                @if($celda->aula)
                                    <span class="aula-tag">{{ $celda->aula }}</span>
                                @endif
                            </td>
                        @else
                            <td class="celda-vacia">—</td>
                        @endif
                    @endforeach
                </tr>

                @if($numBloque === $receso['despues_de_bloque'])
                    <tr class="receso-row">
                        <td colspan="6">RECESO ({{ $receso['etiqueta'] }})</td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>

    <table class="footer-note">
        <tr>
            <td>Total de bloques programados: <strong>{{ $totalBloques }}</strong> por semana.</td>
            <td style="text-align: right;">Emitido el {{ $fechaEmision }}</td>
        </tr>
    </table>

</body>
</html>