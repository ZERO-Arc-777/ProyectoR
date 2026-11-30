@extends('layouts.app')

@section('titulo', 'Seguimiento de Solicitud - ' . $aspirante->folio)

@section('contenido')

@php
    $badgeClase = match ($aspirante->estado) {
        \App\Models\Aspirante::ESTADO_ESPERANDO_PAGO         => 'bg-warning text-dark',
        \App\Models\Aspirante::ESTADO_COMPROBANTE_SUBIDO     => 'bg-info text-dark',
        \App\Models\Aspirante::ESTADO_COMPROBANTE_RECHAZADO  => 'bg-danger',
        \App\Models\Aspirante::ESTADO_INSCRITO               => 'bg-success',
        \App\Models\Aspirante::ESTADO_DESCARTADO             => 'bg-secondary',
        default                                              => 'bg-dark',
    };
@endphp

<div class="container py-4 py-md-5">
    <div class="mx-auto" style="max-width: 860px;">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <a href="{{ route('aspirante.portal') }}" class="btn btn-sm btn-outline-light rounded-pill px-3 fw-semibold">
                <i class="bi bi-arrow-left me-1"></i> Portal de Aspirantes
            </a>

            <a href="{{ route('aspirante.ficha.pdf', $aspirante->token_acceso) }}"
               target="_blank"
               class="btn btn-sm btn-light rounded-pill px-3 fw-bold">
                <i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i> Descargar Ficha PDF
            </a>
        </div>

        @if(session('registro_exitoso'))
            <div class="alert alert-success border-0 rounded-4 shadow-sm mb-4">
                <i class="bi bi-check-circle-fill me-2"></i>
                <strong>{{ session('registro_exitoso') }}</strong>
            </div>
        @endif

        @if(session('success'))
            <div class="alert alert-success border-0 rounded-4 shadow-sm mb-4">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger border-0 rounded-4 shadow-sm mb-4">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}
            </div>
        @endif

        <div class="card border-0 shadow-lg rounded-4 overflow-hidden bg-white text-dark">
            {{-- ENCABEZADO --}}
            <div class="card-header bg-dark text-white p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <div class="small text-white-50 text-uppercase fw-bold">Folio de Aspirante</div>
                    <h3 class="fw-bold mb-0">{{ $aspirante->folio }}</h3>
                    <small class="text-white-50">Periodo: {{ $aspirante->periodo }}</small>
                </div>

                <span class="badge rounded-pill px-3 py-2 fs-6 {{ $badgeClase }}">
                    {{ $aspirante->etiquetaEstado() }}
                </span>
            </div>

            <div class="card-body p-4 p-md-5">

                {{-- RESUMEN DE DATOS REGISTRADOS --}}
                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-6">
                        <div class="p-3 bg-light rounded-3 border h-100">
                            <div class="small text-muted text-uppercase fw-bold mb-2">Aspirante</div>
                            <div class="fw-bold text-dark">{{ $aspirante->nombre_completo }}</div>
                            <div class="small text-muted mt-1"><strong>CURP:</strong> {{ $aspirante->curp }}</div>
                            <div class="small text-muted"><strong>Correo:</strong> {{ $aspirante->correo }}</div>
                            <div class="small text-muted"><strong>Teléfono:</strong> {{ $aspirante->telefono }}</div>
                            <div class="small text-muted">
                                <strong>Ingreso:</strong>
                                {{ $aspirante->tipo_ingreso === 'NUEVO_INGRESO' ? 'Nuevo ingreso' : 'Traslado / Equivalencia' }}
                                ({{ $aspirante->semestre_aspirado }}° semestre)
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="p-3 bg-light rounded-3 border h-100">
                            <div class="small text-muted text-uppercase fw-bold mb-2">Tutor Responsable</div>
                            <div class="fw-bold text-dark">{{ $aspirante->tutor_nombre }}</div>
                            <div class="small text-muted mt-1"><strong>Parentesco:</strong> {{ $aspirante->tutor_parentesco }}</div>
                            <div class="small text-muted"><strong>Teléfono:</strong> {{ $aspirante->tutor_telefono }}</div>
                            <div class="small text-muted mt-2"><strong>Domicilio:</strong> {{ $aspirante->domicilio }}</div>
                        </div>
                    </div>
                </div>

                {{-- =============================================== --}}
                {{-- ESCENARIO 1 Y 3: ESPERANDO PAGO O RECHAZADO     --}}
                {{-- =============================================== --}}
                @if(in_array($aspirante->estado, [\App\Models\Aspirante::ESTADO_ESPERANDO_PAGO, \App\Models\Aspirante::ESTADO_COMPROBANTE_RECHAZADO], true))

                    @if($aspirante->estado === \App\Models\Aspirante::ESTADO_COMPROBANTE_RECHAZADO)
                        <div class="alert alert-danger border-0 rounded-3 mb-4">
                            <div class="fw-bold mb-1">
                                <i class="bi bi-x-circle-fill me-1"></i> Tu comprobante anterior fue rechazado
                            </div>
                            <p class="small mb-0">
                                <strong>Motivo indicado por Control Escolar:</strong>
                                {{ $aspirante->observacion_admin ?: 'El archivo no pudo ser validado. Sube un comprobante legible.' }}
                            </p>
                        </div>
                    @endif

                    {{-- DATOS DE PAGO --}}
                    <div class="p-4 rounded-4 border border-secondary bg-light mb-4">
                        <h6 class="fw-bold text-dark mb-2">
                            <i class="bi bi-cash-coin text-success me-2"></i>
                            Paso 1: Realiza tu pago de inscripción
                        </h6>

                        @if($servicioInscripcion)
                            <p class="small text-muted mb-2">
                                <strong>Concepto:</strong> {{ $servicioInscripcion->concepto }}
                                @if($servicioInscripcion->articulo)
                                    ({{ $servicioInscripcion->articulo }})
                                @endif
                            </p>
                            <div class="fs-5 fw-bold text-success mb-2">
                                Monto vigente: ${{ number_format((float) $servicioInscripcion->total, 2) }} MXN
                            </div>
                        @endif

                        <p class="small text-muted mb-0">
                            Presenta tu <strong>Ficha PDF</strong> y tu folio <strong>{{ $aspirante->folio }}</strong> al realizar el pago en ventanilla o transferencia según las indicaciones de la Escuela Preparatoria No. 5.
                        </p>
                    </div>

                    {{-- SUBIR COMPROBANTE --}}
                    <div class="p-4 rounded-4 border border-success bg-white mb-4">
                        <h6 class="fw-bold text-dark mb-2">
                            <i class="bi bi-cloud-arrow-up-fill text-success me-2"></i>
                            Paso 2: Sube tu comprobante de pago
                        </h6>
                        <p class="small text-muted mb-3">
                            Formatos aceptados: <strong>PDF, JPG o PNG</strong> (máximo 5 MB). Asegúrate de que el monto, fecha y referencia sean legibles.
                        </p>

                        <form action="{{ route('aspirante.comprobante.subir', $aspirante->token_acceso) }}"
                              method="POST"
                              enctype="multipart/form-data">
                            @csrf
                            <div class="row g-3 align-items-end">
                                <div class="col-12 col-md-8">
                                    <label for="comprobante" class="form-label fw-bold small mb-1">
                                        Archivo de comprobante
                                    </label>
                                    <input type="file"
                                           id="comprobante"
                                           name="comprobante"
                                           class="form-control"
                                           accept=".pdf,.jpg,.jpeg,.png"
                                           required>
                                </div>
                                <div class="col-12 col-md-4">
                                    <button type="submit" class="btn btn-success fw-bold w-100 rounded-pill">
                                        <i class="bi bi-upload me-1"></i> Enviar Comprobante
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    {{-- ENLACE PERSONAL PARA REGRESAR --}}
                    <div class="p-3 bg-light rounded-3 border">
                        <label for="enlacePersonal" class="form-label fw-bold small text-dark mb-1">
                            <i class="bi bi-link-45deg me-1"></i> Enlace directo a tu seguimiento (guárdalo o usa tu Folio + CURP)
                        </label>
                        <div class="input-group input-group-sm">
                            <input type="text"
                                   id="enlacePersonal"
                                   class="form-control bg-white"
                                   value="{{ $enlaceSeguimiento }}"
                                   readonly>
                            <button type="button" class="btn btn-dark fw-semibold" id="btnCopiarEnlace">
                                <i class="bi bi-clipboard me-1"></i> Copiar
                            </button>
                        </div>
                        <small id="msgCopiado" class="text-success fw-semibold d-none mt-1">
                            Enlace copiado al portapapeles.
                        </small>
                    </div>

                {{-- =============================================== --}}
                {{-- ESCENARIO 2: COMPROBANTE EN REVISIÓN            --}}
                {{-- =============================================== --}}
                @elseif($aspirante->estado === \App\Models\Aspirante::ESTADO_COMPROBANTE_SUBIDO)

                    <div class="alert alert-info border-0 rounded-4 p-4 mb-0">
                        <div class="d-flex align-items-start gap-3">
                            <i class="bi bi-hourglass-split fs-2 text-dark"></i>
                            <div>
                                <h5 class="fw-bold text-dark mb-1">Comprobante recibido y en revisión</h5>
                                <p class="small text-dark mb-2">
                                    Control Escolar está verificando tu pago de inscripción. Puedes volver a consultar este enlace o entrar con tu <strong>Folio y CURP</strong> para ver cuando tu inscripción sea aprobada.
                                </p>
                                @if($aspirante->comprobante_ruta)
                                    <a href="{{ asset('storage/' . $aspirante->comprobante_ruta) }}"
                                       target="_blank"
                                       class="btn btn-sm btn-dark rounded-pill px-3 fw-semibold">
                                        <i class="bi bi-eye me-1"></i> Ver archivo enviado
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>

                {{-- =============================================== --}}
                {{-- ESCENARIO 4: INSCRITO (NUNCA MUESTRA PASSWORD)  --}}
                {{-- =============================================== --}}
                @elseif($aspirante->estado === \App\Models\Aspirante::ESTADO_INSCRITO)

                    <div class="alert alert-success border-0 rounded-4 p-4 mb-0">
                        <div class="d-flex align-items-start gap-3">
                            <i class="bi bi-mortarboard-fill fs-1 text-success"></i>
                            <div class="w-100">
                                <h4 class="fw-bold text-dark mb-1">¡Bienvenido a Prepa 5! Tu inscripción fue completada</h4>
                                <p class="small text-dark mb-3">
                                    Tu pago fue validado y tu expediente de alumno ya está activo en el sistema.
                                </p>

                                @if($aspirante->alumno)
                                    <div class="row g-2 mb-3">
                                        <div class="col-12 col-sm-4">
                                            <div class="bg-white rounded-3 p-2 px-3 border">
                                                <div class="small text-muted">Matrícula</div>
                                                <div class="fw-bold fs-5 text-dark">{{ $aspirante->alumno->matricula }}</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-sm-4">
                                            <div class="bg-white rounded-3 p-2 px-3 border">
                                                <div class="small text-muted">Semestre</div>
                                                <div class="fw-bold fs-5 text-dark">{{ $aspirante->alumno->semestre }}°</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-sm-4">
                                            <div class="bg-white rounded-3 p-2 px-3 border">
                                                <div class="small text-muted">Grupo</div>
                                                <div class="fw-bold fs-5 text-dark">{{ $aspirante->alumno->grupo }}</div>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                <p class="small text-muted mb-3">
                                    Por seguridad, tu contraseña de primer acceso se entrega directamente en Control Escolar.
                                </p>

                                <a href="{{ route('login') }}" class="btn btn-success fw-bold rounded-pill px-4">
                                    <i class="bi bi-box-arrow-in-right me-1"></i> Ir al Portal Estudiante
                                </a>
                            </div>
                        </div>
                    </div>

                {{-- =============================================== --}}
                {{-- ESCENARIO 5: DESCARTADO                         --}}
                {{-- =============================================== --}}
                @else

                    <div class="alert alert-secondary border-0 rounded-4 p-4 mb-0">
                        <h5 class="fw-bold text-dark mb-1">
                            <i class="bi bi-slash-circle me-1"></i> Solicitud cerrada / descartada
                        </h5>
                        <p class="small text-dark mb-0">
                            Esta solicitud de pre-registro fue cerrada por Control Escolar.
                            @if($aspirante->observacion_admin)
                                <br><strong>Observación:</strong> {{ $aspirante->observacion_admin }}
                            @endif
                        </p>
                    </div>

                @endif

            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const btnCopiar = document.getElementById('btnCopiarEnlace');
        const inputEnlace = document.getElementById('enlacePersonal');
        const msgCopiado = document.getElementById('msgCopiado');

        if (btnCopiar && inputEnlace) {
            btnCopiar.addEventListener('click', function () {
                inputEnlace.select();
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(inputEnlace.value);
                } else {
                    document.execCommand('copy');
                }
                if (msgCopiado) {
                    msgCopiado.classList.remove('d-none');
                    setTimeout(function () {
                        msgCopiado.classList.add('d-none');
                    }, 3000);
                }
            });
        }
    });
</script>
@endsection