<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ficha de Pre-registro - {{ $aspirante->folio }}</title>
    <style>
        @page {
            margin: 1.5cm 1.6cm;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5pt;
            color: #111111;
            line-height: 1.4;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .header-table td {
            vertical-align: middle;
        }

        .logo-img {
            width: 68px;
            height: auto;
        }

        .school-title {
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0;
        }

        .doc-subtitle {
            font-size: 9pt;
            color: #444444;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 3px;
        }

        .folio-box {
            border: 2px solid #111111;
            padding: 8px 12px;
            text-align: center;
            background-color: #f4f4f4;
        }

        .folio-label {
            font-size: 7.5pt;
            text-transform: uppercase;
            color: #555555;
            font-weight: bold;
        }

        .folio-value {
            font-size: 12pt;
            font-weight: bold;
            margin-top: 2px;
        }

        .divider {
            border: 0;
            border-top: 1.5px solid #222222;
            margin: 12px 0 16px;
        }

        .section-title {
            background-color: #1a1a1a;
            color: #ffffff;
            font-size: 8.8pt;
            font-weight: bold;
            text-transform: uppercase;
            padding: 6px 10px;
            margin: 14px 0 8px;
            letter-spacing: 0.6px;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }

        .info-table td {
            padding: 6px 8px;
            border: 1px solid #cccccc;
            vertical-align: top;
        }

        .label-cell {
            width: 28%;
            background-color: #f4f4f4;
            font-weight: bold;
            font-size: 8.5pt;
            text-transform: uppercase;
        }

        .pago-box {
            border: 1.5px dashed #1a1a1a;
            background-color: #fafafa;
            padding: 12px 14px;
            margin-top: 14px;
        }

        .pago-monto {
            font-size: 13pt;
            font-weight: bold;
            margin: 6px 0;
        }

        .steps-list {
            margin: 8px 0 0 18px;
            padding: 0;
            font-size: 9pt;
        }

        .steps-list li {
            margin-bottom: 4px;
        }

        .footer-note {
            margin-top: 22px;
            text-align: center;
            font-size: 7.8pt;
            color: #555555;
            border-top: 1px dotted #666666;
            padding-top: 8px;
        }
    </style>
</head>
<body>

    <table class="header-table">
        <tr>
            @if($logoBase64)
                <td style="width: 78px;">
                    <img src="{{ $logoBase64 }}" alt="Logo Prepa 5" class="logo-img">
                </td>
            @endif
            <td>
                <div class="school-title">Escuela Preparatoria No. 5 del Estado</div>
                <div class="doc-subtitle">Ficha de Pre-registro de Aspirante &middot; SGAE</div>
                <div style="font-size: 8.5pt; margin-top: 3px;">
                    <strong>Periodo:</strong> {{ $aspirante->periodo }} &nbsp;|&nbsp;
                    <strong>Fecha:</strong> {{ $fechaEmision }}
                </div>
            </td>
            <td style="width: 165px;">
                <div class="folio-box">
                    <div class="folio-label">Folio de Aspirante</div>
                    <div class="folio-value">{{ $aspirante->folio }}</div>
                </div>
            </td>
        </tr>
    </table>

    <hr class="divider">

    <div class="section-title">1. Datos del Aspirante</div>
    <table class="info-table">
        <tr>
            <td class="label-cell">Nombre completo</td>
            <td>{{ $aspirante->nombre_completo }}</td>
        </tr>
        <tr>
            <td class="label-cell">CURP</td>
            <td><strong>{{ $aspirante->curp }}</strong></td>
        </tr>
        <tr>
            <td class="label-cell">Correo electr&oacute;nico</td>
            <td>{{ $aspirante->correo }}</td>
        </tr>
        <tr>
            <td class="label-cell">Tel&eacute;fono</td>
            <td>{{ $aspirante->telefono }}</td>
        </tr>
        <tr>
            <td class="label-cell">Domicilio</td>
            <td>{{ $aspirante->domicilio }}</td>
        </tr>
        <tr>
            <td class="label-cell">Tipo de ingreso</td>
            <td>
                {{ $aspirante->tipo_ingreso === 'NUEVO_INGRESO' ? 'Nuevo ingreso' : 'Traslado / Equivalencia' }}
                &mdash; <strong>{{ $aspirante->semestre_aspirado }}&deg; semestre</strong>
            </td>
        </tr>
    </table>

    <div class="section-title">2. Datos del Padre, Madre o Tutor</div>
    <table class="info-table">
        <tr>
            <td class="label-cell">Nombre del tutor</td>
            <td>{{ $aspirante->tutor_nombre }}</td>
        </tr>
        <tr>
            <td class="label-cell">Parentesco</td>
            <td>{{ $aspirante->tutor_parentesco }}</td>
        </tr>
        <tr>
            <td class="label-cell">Tel&eacute;fono</td>
            <td>{{ $aspirante->tutor_telefono }}</td>
        </tr>
    </table>

    <div class="pago-box">
        <div style="font-weight: bold; text-transform: uppercase; font-size: 9pt;">
            Indicaciones de pago y seguimiento
        </div>

        @if($servicioInscripcion)
            <div style="font-size: 8.5pt; margin-top: 4px;">
                <strong>Concepto:</strong> {{ $servicioInscripcion->concepto }}
                @if($servicioInscripcion->articulo)
                    ({{ $servicioInscripcion->articulo }})
                @endif
            </div>
            <div class="pago-monto">
                Cuota vigente: ${{ number_format((float) $servicioInscripcion->total, 2) }} MXN
            </div>
        @endif

        <ol class="steps-list">
            <li>Conserva esta ficha impresa o en tu dispositivo; contiene tu <strong>Folio ({{ $aspirante->folio }})</strong> y tu <strong>CURP</strong>.</li>
            <li>Realiza el pago de inscripci&oacute;n conforme a las indicaciones de Control Escolar de la Preparatoria No. 5.</li>
            <li>Ingresa nuevamente al sistema en <strong>Aspirante &rarr; Consultar mi Solicitud</strong> con tu Folio y CURP para subir tu comprobante (PDF o foto legible).</li>
            <li>Una vez validado tu pago por Control Escolar, recibir&aacute;s tu matr&iacute;cula, grupo y credenciales de acceso al portal Estudiante.</li>
        </ol>
    </div>

    <div class="footer-note">
        Este documento acredita &uacute;nicamente el pre-registro de datos y no constituye inscripci&oacute;n definitiva hasta validar el pago correspondiente.<br>
        SGAE &middot; Escuela Preparatoria No. 5 del Estado
    </div>

</body>
</html>