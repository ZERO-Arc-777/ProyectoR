@extends('layouts.app')

@section('titulo', 'Editar Expediente de Alumno')

@section('usuario_header')
    <span class="fs-6">
        <i class="bi bi-person-circle me-1"></i>
        {{ Auth::user()->nombre ?? 'Administrador' }}
    </span>
@endsection

@section('contenido')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<style>
    .admin-panel {
        min-height: 100vh;
        background-color: #f4f6f9;
    }

    .admin-sidebar {
        background: #212529;
        border-right: 1px solid #343a40;
    }

    .admin-sidebar-title {
        font-weight: 800;
        letter-spacing: 1.2px;
        color: #ffffff;
    }

    .admin-nav {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 13px 16px;
        border-radius: 12px;
        color: #adb5bd;
        text-decoration: none;
        transition: background .2s, color .2s;
    }

    .admin-nav:hover {
        background: rgba(255, 255, 255, .1);
        color: #ffffff;
    }

    .admin-nav.active {
        background: #198754;
        color: #ffffff;
        font-weight: 600;
    }

    .admin-nav-sub {
        font-size: 0.9rem;
        padding: 8px 16px 8px 40px;
        color: #8a939b;
        text-decoration: none;
        display: block;
        transition: color .2s;
    }

    .admin-nav-sub:hover { color: #ffffff; }
    .admin-nav i { font-size: 1.15rem; }

    .admin-logout { color: #ffb3b9; }
    .admin-logout:hover { color: #ffffff; background: rgba(220, 53, 69, .22); }

    .select2-container--default .select2-selection--single {
        background-color: #fff;
        border: 0 !important;
        border-radius: 0.375rem !important;
        height: calc(3.5rem + 2px) !important;
        padding: 0.75rem 0.75rem !important;
        box-shadow: 0 .125rem .25rem rgba(0,0,0,.075) !important;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #212529 !important;
        line-height: 1.5 !important;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: calc(3.5rem + 2px) !important;
        right: 10px !important;
    }
</style>

@php
    $bloqueado = $bloqueoCambioAcademico ?? false;
    $areaActual = old(
        'area',
        $alumno->area ?: \App\Models\Alumno::areaPorSemestreYGrupo((int) $alumno->semestre, (string) $alumno->grupo)
    );
@endphp

<div class="container-fluid admin-panel">
    <div class="row min-vh-100">

        <aside class="col-12 col-md-3 col-lg-2 admin-sidebar p-4">

            <div class="text-center mb-4">
                <div class="mb-2">
                    <i class="bi bi-shield-lock-fill fs-2 text-white"></i>
                </div>
                <h5 class="admin-sidebar-title mb-1">SGAE PREPA 5</h5>
                <small class="text-white-50">Panel Administrativo</small>
            </div>

            <hr class="border-secondary mb-4">

            <nav class="d-grid gap-2" aria-label="Menú del administrador">
                <a href="{{ route('admin.dashboard') }}" class="admin-nav">
                    <i class="bi bi-grid-1x2-fill"></i> Inicio
                </a>
                <a href="{{ route('admin.aspirantes') }}" class="admin-nav">
                    <i class="bi bi-person-plus-fill"></i> Aspirantes
                </a>
                <a href="{{ route('admin.usuarios') }}" class="admin-nav">
                    <i class="bi bi-people-fill"></i> Usuarios
                </a>
                <a href="{{ route('admin.alumnos') }}" class="admin-nav active" aria-current="page">
                    <i class="bi bi-mortarboard-fill"></i> Alumnos
                </a>
                <a href="{{ route('admin.docentes') }}" class="admin-nav">
                    <i class="bi bi-person-workspace"></i> Docentes
                </a>
                <a href="{{ route('admin.materias') }}" class="admin-nav">
                    <i class="bi bi-journal-text"></i> Materias
                </a>
                <a href="{{ route('admin.horarios') }}" class="admin-nav">
                    <i class="bi bi-calendar3-week-fill"></i> Horarios
                </a>
                <a href="{{ route('admin.periodo.index') }}" class="admin-nav">
                    <i class="bi bi-calendar-range-fill"></i> Periodo Escolar
                </a>
                <a href="{{ route('admin.pagos') }}" class="admin-nav">
                    <i class="bi bi-cash-coin"></i> Pagos
                </a>

                <div class="mt-2 mb-1 ps-3 text-white-50 small fw-bold" style="letter-spacing: 0.5px;">REVISIONES</div>

                <a href="{{ route('admin.revision.inscripciones') }}" class="admin-nav-sub">
                    <i class="bi bi-arrow-return-right me-1"></i> Inscripciones
                </a>
                <a href="{{ route('admin.revision.reinscripciones') }}" class="admin-nav-sub">
                    <i class="bi bi-arrow-return-right me-1"></i> Reinscripciones
                </a>
                <a href="{{ route('admin.revision.egresos') }}" class="admin-nav-sub">
                    <i class="bi bi-arrow-return-right me-1"></i> Egresos
                </a>

                <hr class="border-secondary my-3">

                <!-- CERRAR SESIÓN SEGURO -->
                <form action="{{ route('logout.seguro') }}" method="POST" class="m-0">
                    @csrf

                    <button type="submit"
                            class="admin-nav admin-logout"
                            style="background: none;
                                   border: none;
                                   cursor: pointer;
                                   width: 100%;
                                   text-align: left;
                                   font: inherit;
                                   display: flex;
                                   align-items: center;
                                   gap: 12px;
                                   white-space: nowrap;">
                        <i class="bi bi-power"></i>
                        <span>Cerrar sesión</span>
                    </button>
                </form>
            </nav>
        </aside>

        <main class="col-12 col-md-9 col-lg-10 p-4 p-lg-5">

            <div class="card shadow-sm border-0 rounded-4 w-100 mx-auto" style="max-width: 750px; background-color: #d1d5d6;">
                <div class="card-header bg-dark text-white text-center py-3" style="border-top-left-radius: 15px; border-top-right-radius: 15px;">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-mortarboard-fill me-2"></i>DATOS DEL ESTUDIANTE</h5>
                </div>

                <div class="card-body p-4 p-md-5">

                    @if ($errors->any())
                        <div class="alert alert-danger fw-bold rounded-3 shadow-sm border-0 mb-4">
                            <div class="d-flex align-items-center mb-2">
                                <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                                <span>Por favor, corrige los siguientes errores:</span>
                            </div>

                            <ul class="mb-0 ps-4">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('admin.alumnos.update', $alumno->matricula) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row">
                            <div class="col-12 mb-3 text-start">
                                <label class="fw-bold text-dark mb-1 ms-1">Vincular a Cuenta de Usuario</label>
                                <select name="id_usuario" id="buscador-usuarios" class="form-select border-0 shadow-sm" required>
                                    <option value="">-- Selecciona una cuenta --</option>
                                    @foreach($usuarios as $user)
                                        <option value="{{ $user->id_usuario }}" {{ old('id_usuario', $alumno->id_usuario) == $user->id_usuario ? 'selected' : '' }}>
                                            {{ $user->nombre }} ({{ $user->correo }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12 mb-3 text-start">
                                <label class="fw-bold text-dark mb-1 ms-1">Matrícula</label>
                                <input type="text" name="matricula" class="form-control border-0 shadow-sm fw-bold" maxlength="30" value="{{ old('matricula', $alumno->matricula) }}" required>
                            </div>

                            <div class="col-12 mb-3 text-start">
                                <label class="fw-bold text-dark mb-1 ms-1">CURP</label>
                                <input type="text" name="curp" class="form-control border-0 shadow-sm text-uppercase fw-bold" maxlength="18" value="{{ old('curp', $alumno->curp) }}" required>
                            </div>

                            <div class="col-md-12 mb-3 text-start">
                                <label class="fw-bold text-dark mb-1 ms-1">Nombre(s)</label>
                                <input type="text" name="nombres" class="form-control border-0 shadow-sm" maxlength="100" value="{{ old('nombres', $alumno->nombres) }}" required>
                            </div>

                            <div class="col-md-6 mb-3 text-start">
                                <label class="fw-bold text-dark mb-1 ms-1">Apellido Paterno</label>
                                <input type="text" name="apellido_paterno" class="form-control border-0 shadow-sm" maxlength="100" value="{{ old('apellido_paterno', $alumno->apellido_paterno) }}" required>
                            </div>

                            <div class="col-md-6 mb-3 text-start">
                                <label class="fw-bold text-dark mb-1 ms-1">Apellido Materno</label>
                                <input type="text" name="apellido_materno" class="form-control border-0 shadow-sm" maxlength="100" value="{{ old('apellido_materno', $alumno->apellido_materno) }}">
                            </div>

                            @if($bloqueado)
                                <div class="col-12 mb-3">
                                    <div class="alert alert-warning border-0 rounded-3 shadow-sm small mb-0 text-dark">
                                        <i class="bi bi-lock-fill me-1"></i>
                                        <strong>Semestre, grupo y área bloqueados:</strong>
                                        el alumno ya tiene {{ $cantidadCalifsPeriodo }} calificación(es) registrada(s) en el periodo abierto ({{ $periodoActual }}). Puedes editar sus demás datos personales normalmente.
                                    </div>
                                </div>
                            @endif

                            <div class="col-md-3 mb-4 text-start">
                                <label class="fw-bold text-dark mb-1 ms-1">Semestre</label>
                                <select name="semestre" id="semestreAlumno" class="form-select border-0 shadow-sm fw-bold" {{ $bloqueado ? 'disabled' : 'required' }}>
                                    @for($s = 1; $s <= 6; $s++)
                                        <option value="{{ $s }}" {{ old('semestre', $alumno->semestre) == $s ? 'selected' : '' }}>{{ $s }}° Semestre</option>
                                    @endfor
                                </select>
                                @if($bloqueado)
                                    <input type="hidden" name="semestre" value="{{ $alumno->semestre }}">
                                @endif
                            </div>

                            <div class="col-md-3 mb-4 text-start">
                                <label class="fw-bold text-dark mb-1 ms-1">Grupo</label>
                                <select name="grupo" id="grupoAlumno" class="form-select border-0 shadow-sm fw-bold" {{ $bloqueado ? 'disabled' : 'required' }}>
                                    <option value="A" {{ old('grupo', $alumno->grupo) == 'A' ? 'selected' : '' }}>Grupo A</option>
                                    <option value="B" {{ old('grupo', $alumno->grupo) == 'B' ? 'selected' : '' }}>Grupo B</option>
                                </select>
                                @if($bloqueado)
                                    <input type="hidden" name="grupo" value="{{ $alumno->grupo }}">
                                @endif
                            </div>

                            <div class="col-md-3 mb-4 text-start">
                                <label class="fw-bold text-dark mb-1 ms-1">Área</label>

                                @if($bloqueado)
                                    <input type="text"
                                           class="form-control border-0 shadow-sm bg-light text-muted fw-semibold"
                                           value="{{ $alumno->etiqueta_area }}"
                                           readonly>
                                    <input type="hidden" name="area" value="{{ $areaActual }}">
                                @else
                                    <div id="bloqueAreaTronco">
                                        <input type="text"
                                               class="form-control border-0 shadow-sm bg-light text-muted fw-semibold"
                                               value="Tronco Común"
                                               readonly>
                                        <input type="hidden" id="areaHiddenTronco" name="area" value="{{ \App\Models\Alumno::AREA_TRONCO_COMUN }}">
                                    </div>

                                    <div id="bloqueAreaEspecialidad" class="d-none">
                                        <select name="area" id="areaAlumno" class="form-select border-0 shadow-sm fw-bold" disabled>
                                            <option value="{{ \App\Models\Alumno::AREA_SOCIALES }}"
                                                {{ $areaActual === \App\Models\Alumno::AREA_SOCIALES ? 'selected' : '' }}>
                                                Sociales (A)
                                            </option>
                                            <option value="{{ \App\Models\Alumno::AREA_FISICO_MATEMATICO }}"
                                                {{ $areaActual === \App\Models\Alumno::AREA_FISICO_MATEMATICO ? 'selected' : '' }}>
                                                Físico-Mat. (B)
                                            </option>
                                        </select>
                                    </div>
                                @endif
                            </div>

                            <div class="col-md-3 mb-4 text-start">
                                <label class="fw-bold text-dark mb-1 ms-1">Estado</label>
                                <select name="estado" class="form-select border-0 shadow-sm fw-bold" required>
                                    <option value="ACTIVO" {{ old('estado', $alumno->estado) == 'ACTIVO' ? 'selected' : '' }}>Activo</option>
                                    <option value="BAJA" {{ old('estado', $alumno->estado) == 'BAJA' ? 'selected' : '' }}>Baja</option>
                                    <option value="EGRESADO" {{ old('estado', $alumno->estado) == 'EGRESADO' ? 'selected' : '' }}>Egresado</option>
                                </select>
                            </div>

                            @if(!$bloqueado)
                                <div class="col-12 mb-3 d-none" id="notaSextoArea">
                                    <small class="text-dark opacity-75">
                                        <i class="bi bi-info-circle me-1"></i>
                                        En 6° semestre normalmente se conserva el área cursada en 5°; modifícala únicamente para correcciones o traslados.
                                    </small>
                                </div>
                            @endif
                        </div>

                        <div class="d-flex justify-content-end mt-2 gap-3">
                            <a href="{{ route('admin.alumnos') }}" class="btn btn-outline-dark fw-bold px-4 shadow-sm">Cancelar</a>
                            <button type="submit" class="btn text-white fw-bold px-4 shadow-sm" style="background-color: #198754;">
                                <i class="bi bi-save me-1"></i> Guardar Cambios
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </main>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('#buscador-usuarios').select2({
            placeholder: "-- Escribe el nombre o correo del usuario --",
            allowClear: true,
            width: '100%'
        });

        @if(!$bloqueado)
        const selectSemestre = document.getElementById('semestreAlumno');
        const selectGrupo = document.getElementById('grupoAlumno');
        const bloqueTronco = document.getElementById('bloqueAreaTronco');
        const hiddenTronco = document.getElementById('areaHiddenTronco');
        const bloqueEsp = document.getElementById('bloqueAreaEspecialidad');
        const selectArea = document.getElementById('areaAlumno');
        const notaSexto = document.getElementById('notaSextoArea');

        function actualizarPorSemestre() {
            const sem = parseInt(selectSemestre.value, 10) || 1;
            const esEsp = sem >= 5;

            bloqueTronco.classList.toggle('d-none', esEsp);
            hiddenTronco.disabled = esEsp;

            bloqueEsp.classList.toggle('d-none', !esEsp);
            selectArea.disabled = !esEsp;
            selectArea.required = esEsp;

            if (notaSexto) {
                notaSexto.classList.toggle('d-none', sem !== 6);
            }

            if (esEsp) {
                selectArea.value = selectGrupo.value === 'B'
                    ? '{{ \App\Models\Alumno::AREA_FISICO_MATEMATICO }}'
                    : '{{ \App\Models\Alumno::AREA_SOCIALES }}';
            }
        }

        selectSemestre.addEventListener('change', actualizarPorSemestre);

        selectGrupo.addEventListener('change', function () {
            if ((parseInt(selectSemestre.value, 10) || 1) >= 5) {
                selectArea.value = selectGrupo.value === 'B'
                    ? '{{ \App\Models\Alumno::AREA_FISICO_MATEMATICO }}'
                    : '{{ \App\Models\Alumno::AREA_SOCIALES }}';
            }
        });

        selectArea.addEventListener('change', function () {
            selectGrupo.value = selectArea.value === '{{ \App\Models\Alumno::AREA_FISICO_MATEMATICO }}' ? 'B' : 'A';
        });

        actualizarPorSemestre();
        @endif
    });
</script>
@endsection