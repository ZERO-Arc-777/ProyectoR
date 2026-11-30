@extends('layouts.app')

@section('titulo', 'Gestión de Horarios')

@section('usuario_header')
    <span class="fs-6">
        <i class="bi bi-person-circle me-1"></i>
        {{ Auth::user()->nombre ?? 'Administrador' }}
    </span>
@endsection

@section('contenido')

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

    .admin-nav-sub:hover {
        color: #ffffff;
    }

    .admin-nav i { font-size: 1.15rem; }

    .admin-logout { color: #ffb3b9; }
    .admin-logout:hover { color: #ffffff; background: rgba(220, 53, 69, .22); }

    /* CUADRÍCULA DE HORARIO */
    .horario-table {
        table-layout: fixed;
        min-width: 820px;
    }

    .horario-table th {
        font-size: 0.78rem;
        letter-spacing: 0.6px;
    }

    .horario-hora-col {
        width: 128px;
        background-color: #f8f9fa;
        vertical-align: middle;
    }

    .horario-celda {
        height: 86px;
        padding: 6px !important;
        vertical-align: middle;
    }

    .bloque-vacio-btn {
        width: 100%;
        height: 100%;
        min-height: 72px;
        border: 1px dashed #ced4da;
        border-radius: 10px;
        background: transparent;
        color: #adb5bd;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all .18s ease;
    }

    .bloque-vacio-btn:hover {
        border-color: #212529;
        background-color: rgba(33, 37, 41, 0.04);
        color: #212529;
    }

    .bloque-clase-card {
        width: 100%;
        min-height: 72px;
        border-radius: 10px;
        background-color: #f8f9fa;
        border: 1px solid #dee2e6;
        border-left: 4px solid #212529;
        padding: 8px 10px;
        text-align: left;
        cursor: pointer;
        transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease;
    }

    .bloque-clase-card:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
        border-left-color: #198754;
    }

    .fila-receso td {
        background-color: #212529;
        color: #ffffff;
        font-size: 0.78rem;
        letter-spacing: 1px;
        padding: 7px 12px;
    }
</style>

<div class="container-fluid admin-panel">
    <div class="row min-vh-100">

        {{-- MENÚ LATERAL --}}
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

                <a href="{{ route('admin.alumnos') }}" class="admin-nav">
                    <i class="bi bi-mortarboard-fill"></i> Alumnos
                </a>

                <a href="{{ route('admin.docentes') }}" class="admin-nav">
                    <i class="bi bi-person-workspace"></i> Docentes
                </a>

                <a href="{{ route('admin.materias') }}" class="admin-nav">
                    <i class="bi bi-journal-text"></i> Materias
                </a>

                <a href="{{ route('admin.horarios') }}" class="admin-nav active" aria-current="page">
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

                <form action="{{ route('logout.seguro') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit"
                            class="admin-nav admin-logout"
                            style="background: none; border: none; cursor: pointer; width: 100%; text-align: left; font: inherit; display: flex; align-items: center; gap: 12px; white-space: nowrap;">
                        <i class="bi bi-power"></i>
                        <span>Cerrar sesión</span>
                    </button>
                </form>
            </nav>
        </aside>

        {{-- CONTENIDO PRINCIPAL --}}
        <main class="col-12 col-md-9 col-lg-10 p-4 p-lg-5">

            {{-- ENCABEZADO --}}
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h2 class="fw-bold text-dark mb-1">Gestión de Horarios</h2>
                    <p class="text-muted mb-0 small">
                        Arma la carga semanal por semestre y grupo. El sistema valida automáticamente empalmes de grupo y docente.
                    </p>
                </div>

                @if($periodoAbierto && $asignacionesGrupo->isNotEmpty())
                    <button type="button"
                            class="btn btn-dark rounded-pill px-4 fw-semibold btn-sm shadow-sm btn-nuevo-bloque"
                            data-bs-toggle="modal"
                            data-bs-target="#modalAgregarBloque"
                            data-dia="1"
                            data-bloque="1">
                        <i class="bi bi-plus-lg me-1"></i> Agregar clase
                    </button>
                @endif
            </div>

            {{-- ALERTAS --}}
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show border-0 rounded-4 shadow-sm mb-4" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show border-0 rounded-4 shadow-sm mb-4" role="alert">
                    <div class="fw-bold mb-1">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>No se pudo guardar el horario:
                    </div>
                    <ul class="mb-0 ps-4 small">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            @endif

            @if(!$periodoAbierto)
                <div class="alert alert-warning border-0 rounded-4 shadow-sm mb-4 text-dark">
                    <i class="bi bi-lock-fill me-2"></i>
                    <strong>Periodo cerrado:</strong> Abre un periodo escolar desde <strong>Periodo Escolar</strong> para crear o modificar horarios.
                </div>
            @endif

            {{-- BARRA SELECTORA DE SEMESTRE Y GRUPO --}}
            <div class="card border-0 shadow-sm rounded-4 bg-white mb-4">
                <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">

                    {{-- SEMESTRES --}}
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="small fw-bold text-muted text-uppercase me-1">Semestre:</span>
                        @for($s = 1; $s <= 6; $s++)
                            <a href="{{ route('admin.horarios', ['semestre' => $s, 'grupo' => $grupo]) }}"
                               class="btn btn-sm rounded-pill px-3 fw-semibold {{ $semestre === $s ? 'btn-dark' : 'btn-outline-secondary' }}">
                                {{ $s }}°
                            </a>
                        @endfor
                    </div>

                    {{-- GRUPOS --}}
                    <div class="d-flex align-items-center gap-2">
                        <span class="small fw-bold text-muted text-uppercase me-1">Grupo:</span>
                        @foreach(['A', 'B'] as $g)
                            <a href="{{ route('admin.horarios', ['semestre' => $semestre, 'grupo' => $g]) }}"
                               class="btn btn-sm rounded-pill px-3 fw-semibold {{ $grupo === $g ? 'btn-dark' : 'btn-outline-secondary' }}">
                                Grupo {{ $g }}
                            </a>
                        @endforeach

                        <span class="badge bg-light text-dark border rounded-pill ms-2 px-3 py-2">
                            {{ $totalHorasGrupo }} {{ $totalHorasGrupo === 1 ? 'bloque' : 'bloques' }} / semana
                        </span>
                    </div>
                </div>
            </div>

            {{-- AVISO SI EL GRUPO NO TIENE ASIGNACIONES --}}
            @if($periodoAbierto && $asignacionesGrupo->isEmpty())
                <div class="alert alert-light border rounded-4 shadow-sm mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3 text-dark">
                    <div class="small">
                        <i class="bi bi-info-circle-fill text-dark me-2"></i>
                        El grupo <strong>{{ $semestre }}° {{ $grupo }}</strong> aún no tiene materias asignadas a docentes en el periodo actual.
                    </div>
                    <a href="{{ route('admin.docentes') }}" class="btn btn-sm btn-dark rounded-pill px-3 fw-semibold">
                        <i class="bi bi-person-workspace me-1"></i> Ir a Docentes
                    </a>
                </div>
            @endif

            {{-- CUADRÍCULA SEMANAL --}}
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white mb-4">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="bi bi-calendar3-week me-2"></i>
                        Horario Semanal — {{ $semestre }}° Semestre, Grupo {{ $grupo }}
                    </h6>
                    <small class="text-muted">Haz clic en cualquier casilla para agregar o editar</small>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0 horario-table">
                        <thead class="table-light text-center text-uppercase text-muted">
                            <tr>
                                <th class="horario-hora-col py-3">Horario</th>
                                @foreach($dias as $numDia => $nombreDia)
                                    <th class="py-3">{{ $nombreDia }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($bloques as $numBloque => $infoBloque)
                                <tr>
                                    <td class="horario-hora-col text-center">
                                        <div class="fw-bold text-dark small">{{ $infoBloque['etiqueta'] }}</div>
                                        <div class="text-muted" style="font-size: 0.7rem;">Bloque {{ $numBloque }}</div>
                                    </td>

                                    @foreach($dias as $numDia => $nombreDia)
                                        @php
                                            $celda = $mapaHorarios[$numDia . '-' . $numBloque] ?? null;
                                        @endphp

                                        <td class="horario-celda">
                                            @if($celda)
                                                @php
                                                    $doc = $celda->asignacion?->docente;
                                                    $nombreDoc = $doc
                                                        ? trim("{$doc->nombres} {$doc->apellido_paterno}")
                                                        : 'Sin docente';
                                                    $payloadEditar = [
                                                        'id_horario'    => $celda->id_horario,
                                                        'id_asignacion' => $celda->id_asignacion,
                                                        'dia_semana'    => $celda->dia_semana,
                                                        'bloque'        => $celda->bloque,
                                                        'aula'          => $celda->aula ?? '',
                                                        'materia'       => $celda->asignacion?->materia?->nombre ?? 'Materia',
                                                        'docente'       => $nombreDoc,
                                                        'url_update'    => route('admin.horarios.update', $celda->id_horario),
                                                        'url_destroy'   => route('admin.horarios.destroy', $celda->id_horario),
                                                    ];
                                                @endphp

                                                <button type="button"
                                                        class="bloque-clase-card btn-editar-bloque"
                                                        @if($periodoAbierto)
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#modalEditarBloque"
                                                            data-bloque-info='@json($payloadEditar)'
                                                        @else
                                                            disabled
                                                        @endif>
                                                    <div class="fw-bold text-dark lh-sm" style="font-size: 0.82rem;">
                                                        {{ $celda->asignacion?->materia?->nombre ?? 'Sin materia' }}
                                                    </div>
                                                    <div class="text-muted mt-1 text-truncate" style="font-size: 0.74rem;">
                                                        <i class="bi bi-person me-1"></i>{{ $nombreDoc }}
                                                    </div>
                                                    @if($celda->aula)
                                                        <div class="mt-1">
                                                            <span class="badge bg-dark rounded-pill" style="font-size: 0.68rem;">
                                                                {{ $celda->aula }}
                                                            </span>
                                                        </div>
                                                    @endif
                                                </button>
                                            @else
                                                @if($periodoAbierto && $asignacionesGrupo->isNotEmpty())
                                                    <button type="button"
                                                            class="bloque-vacio-btn btn-nuevo-bloque"
                                                            title="Agregar clase el {{ $nombreDia }} ({{ $infoBloque['etiqueta'] }})"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#modalAgregarBloque"
                                                            data-dia="{{ $numDia }}"
                                                            data-bloque="{{ $numBloque }}">
                                                        <i class="bi bi-plus-lg"></i>
                                                    </button>
                                                @else
                                                    <div class="text-center text-muted opacity-25 small">—</div>
                                                @endif
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>

                                {{-- FRANJA DE RECESO DESPUÉS DEL BLOQUE 3 --}}
                                @if($numBloque === $receso['despues_de_bloque'])
                                    <tr class="fila-receso">
                                        <td colspan="6" class="text-center fw-bold">
                                            <i class="bi bi-cup-hot-fill me-2"></i>
                                            RECESO &middot; {{ $receso['etiqueta'] }}
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- RESUMEN DE MATERIAS ASIGNADAS AL GRUPO --}}
            @if($asignacionesGrupo->isNotEmpty())
                <div class="card border-0 shadow-sm rounded-4 bg-white">
                    <div class="card-body p-3 px-4">
                        <div class="small fw-bold text-muted text-uppercase mb-2">
                            Materias asignadas a {{ $semestre }}° {{ $grupo }}
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($asignacionesGrupo as $asig)
                                @php
                                    $docNombre = $asig->docente
                                        ? trim("{$asig->docente->nombres} {$asig->docente->apellido_paterno}")
                                        : 'Sin docente';
                                @endphp
                                <span class="badge bg-light text-dark border rounded-pill px-3 py-2 fw-normal">
                                    <strong>{{ $asig->materia?->nombre }}</strong>
                                    <span class="text-muted">({{ $docNombre }})</span>
                                    <span class="badge {{ $asig->horarios_count > 0 ? 'bg-dark' : 'bg-secondary' }} rounded-pill ms-1">
                                        {{ $asig->horarios_count }} h
                                    </span>
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

        </main>
    </div>
</div>

{{-- ====================================================== --}}
{{-- MODAL 1: AGREGAR BLOQUE HORARIO                        --}}
{{-- ====================================================== --}}
<div class="modal fade" id="modalAgregarBloque" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-dark border-0 shadow-lg rounded-4 overflow-hidden">
            <form method="POST" action="{{ route('admin.horarios.store') }}">
                @csrf

                <div class="modal-header bg-dark text-white">
                    <h6 class="modal-title fw-bold">
                        <i class="bi bi-plus-circle-fill me-2"></i>
                        Agregar Clase — {{ $semestre }}° {{ $grupo }}
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-6">
                            <label for="addDia" class="form-label fw-bold small text-dark">Día <span class="text-danger">*</span></label>
                            <select name="dia_semana" id="addDia" class="form-select" required>
                                @foreach($dias as $numDia => $nombreDia)
                                    <option value="{{ $numDia }}">{{ $nombreDia }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-6">
                            <label for="addBloque" class="form-label fw-bold small text-dark">Bloque horario <span class="text-danger">*</span></label>
                            <select name="bloque" id="addBloque" class="form-select" required>
                                @foreach($bloques as $numBloque => $infoBloque)
                                    <option value="{{ $numBloque }}">{{ $infoBloque['etiqueta'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="addAsignacion" class="form-label fw-bold small text-dark">Materia y Docente <span class="text-danger">*</span></label>
                            <select name="id_asignacion" id="addAsignacion" class="form-select" required>
                                <option value="">Selecciona una materia...</option>
                                @foreach($asignacionesGrupo as $asig)
                                    @php
                                        $docTexto = $asig->docente
                                            ? trim("{$asig->docente->nombres} {$asig->docente->apellido_paterno}")
                                            : 'Sin docente';
                                    @endphp
                                    <option value="{{ $asig->id_asignacion }}">
                                        {{ $asig->materia?->nombre }} — {{ $docTexto }} ({{ $asig->horarios_count }} h)
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="addAula" class="form-label fw-bold small text-dark">Aula / Salón <span class="text-muted fw-normal">(opcional)</span></label>
                            <input type="text"
                                   name="aula"
                                   id="addAula"
                                   class="form-control"
                                   maxlength="30"
                                   placeholder="Ej. Salón 1">
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0 bg-light">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-success fw-bold rounded-pill px-4">
                        <i class="bi bi-check-circle-fill me-1"></i> Guardar clase
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ====================================================== --}}
{{-- MODAL 2: EDITAR / ELIMINAR BLOQUE HORARIO              --}}
{{-- ====================================================== --}}
<div class="modal fade" id="modalEditarBloque" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-dark border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white">
                <h6 class="modal-title fw-bold">
                    <i class="bi bi-pencil-square me-2"></i>
                    Editar Bloque — {{ $semestre }}° {{ $grupo }}
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form method="POST" id="formEditarBloque" action="">
                @csrf
                @method('PUT')

                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-6">
                            <label for="editDia" class="form-label fw-bold small text-dark">Día <span class="text-danger">*</span></label>
                            <select name="dia_semana" id="editDia" class="form-select" required>
                                @foreach($dias as $numDia => $nombreDia)
                                    <option value="{{ $numDia }}">{{ $nombreDia }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-6">
                            <label for="editBloque" class="form-label fw-bold small text-dark">Bloque horario <span class="text-danger">*</span></label>
                            <select name="bloque" id="editBloque" class="form-select" required>
                                @foreach($bloques as $numBloque => $infoBloque)
                                    <option value="{{ $numBloque }}">{{ $infoBloque['etiqueta'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="editAsignacion" class="form-label fw-bold small text-dark">Materia y Docente <span class="text-danger">*</span></label>
                            <select name="id_asignacion" id="editAsignacion" class="form-select" required>
                                @foreach($asignacionesGrupo as $asig)
                                    @php
                                        $docTexto = $asig->docente
                                            ? trim("{$asig->docente->nombres} {$asig->docente->apellido_paterno}")
                                            : 'Sin docente';
                                    @endphp
                                    <option value="{{ $asig->id_asignacion }}">
                                        {{ $asig->materia?->nombre }} — {{ $docTexto }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="editAula" class="form-label fw-bold small text-dark">Aula / Salón <span class="text-muted fw-normal">(opcional)</span></label>
                            <input type="text"
                                   name="aula"
                                   id="editAula"
                                   class="form-control"
                                   maxlength="30"
                                   placeholder="Ej. Salón 1">
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0 bg-light d-flex justify-content-between">
                    <button type="button"
                            class="btn btn-outline-danger rounded-pill px-3 fw-semibold"
                            id="btnAbrirEliminarBloque">
                        <i class="bi bi-trash-fill me-1"></i> Quitar
                    </button>

                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold" data-bs-dismiss="modal">
                            Cancelar
                        </button>
                        <button type="submit" class="btn btn-success fw-bold rounded-pill px-4">
                            <i class="bi bi-save me-1"></i> Guardar cambios
                        </button>
                    </div>
                </div>
            </form>

            {{-- FORMULARIO OCULTO PARA ELIMINAR --}}
            <form method="POST" id="formEliminarBloque" action="" class="d-none">
                @csrf
                @method('DELETE')
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Pre-llenar modal Agregar con el día y bloque clicado
        document.querySelectorAll('.btn-nuevo-bloque').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById('addDia').value = this.dataset.dia || '1';
                document.getElementById('addBloque').value = this.dataset.bloque || '1';
                document.getElementById('addAsignacion').value = '';
                document.getElementById('addAula').value = '';
            });
        });

        // Pre-llenar modal Editar con los datos del bloque existente
        let materiaSeleccionada = '';
        document.querySelectorAll('.btn-editar-bloque').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const info = JSON.parse(this.dataset.bloqueInfo);
                materiaSeleccionada = info.materia || 'esta clase';

                document.getElementById('formEditarBloque').action = info.url_update;
                document.getElementById('formEliminarBloque').action = info.url_destroy;
                document.getElementById('editDia').value = String(info.dia_semana);
                document.getElementById('editBloque').value = String(info.bloque);
                document.getElementById('editAsignacion').value = String(info.id_asignacion);
                document.getElementById('editAula').value = info.aula || '';
            });
        });

        // Confirmación antes de quitar el bloque
        const btnEliminar = document.getElementById('btnAbrirEliminarBloque');
        if (btnEliminar) {
            btnEliminar.addEventListener('click', function () {
                if (confirm('¿Deseas quitar «' + materiaSeleccionada + '» de este bloque horario?')) {
                    document.getElementById('formEliminarBloque').submit();
                }
            });
        }
    });
</script>

@endsection