@extends('layouts.app')

@section('titulo', 'Pre-registro de Aspirante')

@section('contenido')

<style>
    .registro-wrapper {
        padding: 2rem 1rem 3.5rem;
    }

    .registro-card {
        max-width: 860px;
        background-color: #ffffff;
        color: #212529;
        border-radius: 1.25rem;
        overflow: hidden;
    }

    .section-divider-title {
        font-size: 0.9rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        color: #212529;
        border-bottom: 2px solid #e9ecef;
        padding-bottom: 0.5rem;
        margin-bottom: 1.25rem;
    }

    /* Campo trampa anti-bots fuera de la vista */
    .hp-field {
        position: absolute;
        left: -9999px;
        width: 1px;
        height: 1px;
        overflow: hidden;
        opacity: 0;
        pointer-events: none;
    }
</style>

<div class="container registro-wrapper">
    <div class="mx-auto" style="max-width: 860px;">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <a href="{{ route('aspirante.portal') }}" class="btn btn-sm btn-outline-light rounded-pill px-3 fw-semibold">
                <i class="bi bi-arrow-left me-1"></i> Volver al Portal de Aspirantes
            </a>
            <span class="badge bg-success rounded-pill px-3 py-2">
                Periodo: {{ $estadoRegistro['periodo'] }}
            </span>
        </div>

        <div class="card registro-card border-0 shadow-lg mx-auto">
            <div class="card-header bg-dark text-white p-4">
                <h4 class="fw-bold mb-1">
                    <i class="bi bi-person-plus-fill text-success me-2"></i>
                    Formulario de Pre-registro de Aspirante
                </h4>
                <p class="text-white-50 small mb-0">
                    Todos los campos marcados con <span class="text-danger fw-bold">*</span> son obligatorios. Verifica que tu CURP y correo estén escritos correctamente.
                </p>
            </div>

            <div class="card-body p-4 p-md-5">

                @if($errors->any())
                    <div class="alert alert-danger border-0 rounded-3 shadow-sm mb-4">
                        <div class="fw-bold mb-1">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            Corrige los siguientes datos antes de continuar:
                        </div>
                        <ul class="mb-0 ps-4 small">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('aspirante.store') }}" method="POST" id="formAspirante">
                    @csrf

                    {{-- CAMPO TRAMPA ANTI-BOTS (HONEYPOT) --}}
                    <div class="hp-field" aria-hidden="true">
                        <label for="website_hp">Sitio web</label>
                        <input type="text" name="website_hp" id="website_hp" tabindex="-1" autocomplete="off">
                    </div>

                    {{-- BLOQUE 1: DATOS DEL ASPIRANTE --}}
                    <div class="section-divider-title">
                        <i class="bi bi-person-vcard-fill me-2 text-success"></i>
                        1. Datos del Aspirante
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-12 col-md-4">
                            <label for="nombres" class="form-label fw-bold small">
                                Nombre(s) <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   id="nombres"
                                   name="nombres"
                                   class="form-control @error('nombres') is-invalid @enderror"
                                   value="{{ old('nombres') }}"
                                   maxlength="100"
                                   required>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="apellido_paterno" class="form-label fw-bold small">
                                Apellido Paterno <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   id="apellido_paterno"
                                   name="apellido_paterno"
                                   class="form-control @error('apellido_paterno') is-invalid @enderror"
                                   value="{{ old('apellido_paterno') }}"
                                   maxlength="100"
                                   required>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="apellido_materno" class="form-label fw-bold small">
                                Apellido Materno
                            </label>
                            <input type="text"
                                   id="apellido_materno"
                                   name="apellido_materno"
                                   class="form-control @error('apellido_materno') is-invalid @enderror"
                                   value="{{ old('apellido_materno') }}"
                                   maxlength="100">
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="curp" class="form-label fw-bold small">
                                CURP (18 caracteres) <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   id="curp"
                                   name="curp"
                                   class="form-control text-uppercase fw-semibold @error('curp') is-invalid @enderror"
                                   value="{{ old('curp') }}"
                                   maxlength="18"
                                   minlength="18"
                                   placeholder="Ej. ABCD080515HCSXYZ01"
                                   required>
                            <div class="form-text">Tu fecha de nacimiento y edad se validan automáticamente con tu CURP.</div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="correo" class="form-label fw-bold small">
                                Correo Electrónico <span class="text-danger">*</span>
                            </label>
                            <input type="email"
                                   id="correo"
                                   name="correo"
                                   class="form-control @error('correo') is-invalid @enderror"
                                   value="{{ old('correo') }}"
                                   maxlength="100"
                                   placeholder="ejemplo@correo.com"
                                   required>
                        </div>

                        <div class="col-12 col-md-5">
                            <label for="telefono" class="form-label fw-bold small">
                                Teléfono del Aspirante <span class="text-danger">*</span>
                            </label>
                            <input type="tel"
                                   id="telefono"
                                   name="telefono"
                                   class="form-control @error('telefono') is-invalid @enderror"
                                   value="{{ old('telefono') }}"
                                   maxlength="20"
                                   placeholder="10 dígitos"
                                   required>
                        </div>

                        <div class="col-12 col-md-7">
                            <label for="domicilio" class="form-label fw-bold small">
                                Domicilio / Dirección Completa <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   id="domicilio"
                                   name="domicilio"
                                   class="form-control @error('domicilio') is-invalid @enderror"
                                   value="{{ old('domicilio') }}"
                                   maxlength="255"
                                   placeholder="Calle, número exterior/interior, colonia y municipio"
                                   required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="tipo_ingreso" class="form-label fw-bold small">
                                Tipo de Ingreso <span class="text-danger">*</span>
                            </label>
                            <select name="tipo_ingreso"
                                    id="tipo_ingreso"
                                    class="form-select @error('tipo_ingreso') is-invalid @enderror"
                                    required>
                                <option value="NUEVO_INGRESO" {{ old('tipo_ingreso', 'NUEVO_INGRESO') === 'NUEVO_INGRESO' ? 'selected' : '' }}>
                                    Ingreso a 1° semestre
                                </option>
                                <option value="TRASLADO" {{ old('tipo_ingreso') === 'TRASLADO' ? 'selected' : '' }}>
                                    Traslado a un semestre avanzado
                                </option>
                            </select>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="semestre_aspirado" class="form-label fw-bold small">
                                Semestre al que aspira <span class="text-danger">*</span>
                            </label>
                            <select name="semestre_aspirado"
                                    id="semestre_aspirado"
                                    class="form-select @error('semestre_aspirado') is-invalid @enderror"
                                    required>
                                <option value="1" {{ (int) old('semestre_aspirado', 1) === 1 ? 'selected' : '' }}>1° Semestre</option>
                                <option value="2" {{ (int) old('semestre_aspirado') === 2 ? 'selected' : '' }}>2° Semestre</option>
                                <option value="3" {{ (int) old('semestre_aspirado') === 3 ? 'selected' : '' }}>3° Semestre</option>
                                <option value="4" {{ (int) old('semestre_aspirado') === 4 ? 'selected' : '' }}>4° Semestre</option>
                                <option value="5" {{ (int) old('semestre_aspirado') === 5 ? 'selected' : '' }}>5° Semestre</option>
                                <option value="6" {{ (int) old('semestre_aspirado') === 6 ? 'selected' : '' }}>6° Semestre</option>
                            </select>
                        </div>
                    </div>

                    {{-- BLOQUE 2: DATOS DEL TUTOR --}}
                    <div class="section-divider-title mt-4">
                        <i class="bi bi-people-fill me-2 text-success"></i>
                        2. Datos del Padre, Madre o Tutor
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-12 col-md-5">
                            <label for="tutor_nombre" class="form-label fw-bold small">
                                Nombre Completo del Tutor <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   id="tutor_nombre"
                                   name="tutor_nombre"
                                   class="form-control @error('tutor_nombre') is-invalid @enderror"
                                   value="{{ old('tutor_nombre') }}"
                                   maxlength="150"
                                   required>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="tutor_telefono" class="form-label fw-bold small">
                                Teléfono del Tutor <span class="text-danger">*</span>
                            </label>
                            <input type="tel"
                                   id="tutor_telefono"
                                   name="tutor_telefono"
                                   class="form-control @error('tutor_telefono') is-invalid @enderror"
                                   value="{{ old('tutor_telefono') }}"
                                   maxlength="20"
                                   placeholder="10 dígitos"
                                   required>
                        </div>

                        <div class="col-12 col-md-3">
                            <label for="tutor_parentesco" class="form-label fw-bold small">
                                Parentesco <span class="text-danger">*</span>
                            </label>
                            <select name="tutor_parentesco"
                                    id="tutor_parentesco"
                                    class="form-select @error('tutor_parentesco') is-invalid @enderror"
                                    required>
                                <option value="">Seleccionar...</option>
                                @foreach(['Madre', 'Padre', 'Hermano(a)', 'Abuelo(a)', 'Tío(a)', 'Tutor Legal', 'Otro'] as $par)
                                    <option value="{{ $par }}" {{ old('tutor_parentesco') === $par ? 'selected' : '' }}>
                                        {{ $par }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- AVISO SOBRE PAGO Y MATRÍCULA --}}
                    <div class="alert alert-light border rounded-3 small text-muted mb-4">
                        <i class="bi bi-info-circle-fill text-dark me-1"></i>
                        Al enviar este formulario recibirás tu <strong>Folio de Aspirante</strong> y una <strong>Ficha PDF</strong> con las indicaciones de pago. Tu cuenta de alumno y matrícula se generarán únicamente después de que Control Escolar valide tu pago de inscripción.
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-success fw-bold rounded-pill px-4 py-2 shadow-sm">
                            <i class="bi bi-send-check-fill me-1"></i> Enviar Pre-registro
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const tipoSelect = document.getElementById('tipo_ingreso');
        const semestreSelect = document.getElementById('semestre_aspirado');
        const curpInput = document.getElementById('curp');

        const sincronizarSemestre = function () {
            const esNuevo = tipoSelect.value === 'NUEVO_INGRESO';

            Array.from(semestreSelect.options).forEach(function (opt) {
                const val = parseInt(opt.value, 10);
                if (esNuevo) {
                    opt.disabled = val !== 1;
                } else {
                    opt.disabled = val === 1;
                }
            });

            if (esNuevo) {
                semestreSelect.value = '1';
            } else if (parseInt(semestreSelect.value, 10) < 2) {
                semestreSelect.value = '2';
            }
        };

        if (tipoSelect && semestreSelect) {
            sincronizarSemestre();
            tipoSelect.addEventListener('change', sincronizarSemestre);
        }

        if (curpInput) {
            curpInput.addEventListener('input', function () {
                this.value = this.value.toUpperCase().replace(/\s+/g, '');
            });
        }
    });
</script>
@endsection