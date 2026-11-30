@extends('layouts.app')

@section('titulo', 'Portal de Aspirantes')

@section('contenido')

<style>
    .asp-wrapper {
        min-height: 82vh;
        padding: 2.5rem 1rem;
    }

    .asp-container {
        max-width: 960px;
        backdrop-filter: blur(6px);
    }

    .asp-option-card {
        background-color: #ffffff;
        border: 1px solid #dee2e6;
        border-radius: 1rem;
        padding: 2rem 1.75rem;
        color: #212529;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .asp-option-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 1rem 2rem rgba(0, 0, 0, 0.25) !important;
    }

    .asp-icon-box {
        width: 68px;
        height: 68px;
        border-radius: 16px;
        background-color: #212529;
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.9rem;
        margin-bottom: 1.25rem;
    }
</style>

<div class="container asp-wrapper d-flex flex-column justify-content-center align-items-center">

    <div class="w-100 asp-container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <span class="badge bg-success rounded-pill px-3 py-2 mb-2">
                    <i class="bi bi-calendar-event me-1"></i>
                    Periodo: {{ $estadoRegistro['periodo'] }}
                </span>
                <h2 class="text-white fw-bold mb-1">Portal de Aspirantes</h2>
                <p class="text-light opacity-75 mb-0">
                    Nuevo ingreso a 1° semestre y solicitudes de traslado a semestres avanzados.
                </p>
            </div>

            <a href="{{ route('roles') }}" class="btn btn-outline-light rounded-pill px-3 fw-semibold">
                <i class="bi bi-arrow-left me-1"></i> Volver al inicio
            </a>
        </div>

        @if(session('info'))
            <div class="alert alert-info border-0 rounded-4 shadow-sm mb-4">
                <i class="bi bi-info-circle-fill me-2"></i>{{ session('info') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-warning border-0 rounded-4 shadow-sm mb-4 text-dark">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}
            </div>
        @endif

        <div class="border border-secondary rounded-4 bg-dark bg-opacity-50 p-4 p-md-5 shadow-lg">
            <div class="row g-4">

                {{-- OPCIÓN 1: NUEVO PRE-REGISTRO --}}
                <div class="col-12 col-md-6">
                    <div class="asp-option-card h-100 d-flex flex-column shadow-sm">
                        <div class="asp-icon-box">
                            <i class="bi bi-file-earmark-person-fill"></i>
                        </div>

                        <h5 class="fw-bold mb-2">Nuevo Pre-registro</h5>
                        <p class="text-muted small mb-3">
                            Llena el formulario con tus datos personales y los de tu tutor para obtener tu folio de aspirante y descargar tu ficha de pago.
                        </p>

                        @if($servicioInscripcion)
                            <div class="bg-light border rounded-3 p-2 px-3 small mb-4">
                                <span class="text-muted">Cuota de registro vigente:</span>
                                <strong class="text-dark ms-1">${{ number_format((float) $servicioInscripcion->total, 2) }} MXN</strong>
                            </div>
                        @endif

                        <div class="mt-auto">
                            @if($estadoRegistro['disponible'])
                                <div class="small text-muted mb-2">
                                    <i class="bi bi-ticket-perforated-fill text-success me-1"></i>
                                    Fichas disponibles: <strong>{{ $estadoRegistro['fichas_disponibles'] }}</strong> de {{ $estadoRegistro['limite_fichas'] }}
                                </div>
                                <a href="{{ route('aspirante.registro') }}"
                                   class="btn btn-success fw-bold w-100 rounded-pill py-2">
                                    <i class="bi bi-pencil-square me-1"></i> Iniciar Pre-registro
                                </a>
                            @else
                                <button type="button" class="btn btn-secondary fw-bold w-100 rounded-pill py-2" disabled>
                                    <i class="bi bi-lock-fill me-1"></i>
                                    {{ !empty($estadoRegistro['cupo_agotado']) ? 'Cupo agotado (' . $estadoRegistro['limite_fichas'] . '/' . $estadoRegistro['limite_fichas'] . ')' : 'Convocatoria cerrada' }}
                                </button>
                                <small class="text-danger d-block mt-2">
                                    {{ $estadoRegistro['motivo'] }}
                                </small>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- OPCIÓN 2: CONSULTAR ESTATUS / SUBIR COMPROBANTE --}}
                <div class="col-12 col-md-6">
                    <div class="asp-option-card h-100 d-flex flex-column shadow-sm">
                        <div class="asp-icon-box">
                            <i class="bi bi-cloud-arrow-up-fill"></i>
                        </div>

                        <h5 class="fw-bold mb-2">Consultar Estatus y Subir Comprobante</h5>
                        <p class="text-muted small mb-4">
                            ¿Ya realizaste tu pre-registro? Ingresa con tu <strong>Folio y CURP</strong> para volver a descargar tu ficha PDF, subir tu comprobante de pago o revisar si tu matrícula ya fue generada.
                        </p>

                        <div class="mt-auto">
                            <a href="{{ route('aspirante.consultar') }}"
                               class="btn btn-dark fw-bold w-100 rounded-pill py-2">
                                <i class="bi bi-search me-1"></i> Consultar mi Solicitud
                            </a>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

</div>
@endsection