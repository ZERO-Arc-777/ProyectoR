@extends('layouts.app')

@section('titulo', 'Mi Horario de Clases')

@section('usuario_header')
    <span class="fs-6">
        <i class="bi bi-person-circle me-1"></i>
        {{ Auth::user()->nombre ?? 'Alumno' }}
    </span>
@endsection

@section('contenido')

<style>
    .alumno-panel {
        min-height: 100vh;
        background-color: #f4f6f9;
    }

    .alumno-sidebar {
        background: #212529;
        border-right: 1px solid #343a40;
    }

    .alumno-sidebar-title {
        font-weight: 800;
        letter-spacing: 1.2px;
        color: #ffffff;
    }

    .alumno-nav {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 13px 16px;
        border-radius: 12px;
        color: #adb5bd;
        text-decoration: none;
        transition: background .2s, color .2s;
    }

    .alumno-nav:hover {
        background: rgba(255, 255, 255, .1);
        color: #ffffff;
    }

    .alumno-nav.active {
        background: #0d6efd;
        color: #ffffff;
        font-weight: 600;
    }

    .alumno-nav i {
        font-size: 1.15rem;
    }

    .alumno-muted {
        color: #6c757d;
    }

    .alumno-logout {
        color: #ffb3b9;
    }

    .alumno-logout:hover {
        color: #ffffff;
        background: rgba(220, 53, 69, .22);
    }

    .horario-table {
        table-layout: fixed;
        min-width: 800px;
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
        height: 82px;
        padding: 6px !important;
        vertical-align: middle;
    }

    .bloque-alumno {
        border-radius: 10px;
        background-color: #f8f9fa;
        border: 1px solid #dee2e6;
        border-left: 4px solid #212529;
        padding: 8px 10px;
        min-height: 68px;
    }

    .fila-receso td {
        background-color: #212529;
        color: #ffffff;
        font-size: 0.78rem;
        letter-spacing: 1px;
        padding: 7px 12px;
    }
</style>

<div class="container-fluid alumno-panel">
    <div class="row min-vh-100">

        {{-- MENÚ LATERAL --}}
        <aside class="col-12 col-md-3 col-lg-2 alumno-sidebar p-4">

            <div class="text-center mb-4">
                <div class="mb-2">
                    <i class="bi bi-mortarboard-fill fs-2 text-white"></i>
                </div>
                <h5 class="alumno-sidebar-title mb-1">SGAE PREPA 5</h5>
                <small class="text-white-50">Panel del Alumno</small>
            </div>

            <hr class="border-secondary mb-4">

            <nav class="d-grid gap-2" aria-label="Menú del alumno">
                <a href="{{ Route::has('alumno.dashboard') ? route('alumno.dashboard') : url('/alumno') }}" class="alumno-nav">
                    <i class="bi bi-grid-1x2-fill"></i>
                    Inicio
                </a>

                <a href="{{ route('alumno.materias') }}" class="alumno-nav">
                    <i class="bi bi-journal-bookmark-fill"></i>
                    Mis Calificaciones
                </a>

                <a href="{{ route('alumno.horario') }}" class="alumno-nav active" aria-current="page">
                    <i class="bi bi-calendar3-week-fill"></i>
                    Mi Horario
                </a>

                <a href="{{ route('alumno.documentos') }}" class="alumno-nav">
                    <i class="bi bi-folder-fill"></i>
                    Mi Expediente
                </a>

                <a href="{{ route('alumno.solicitudes') }}" class="alumno-nav">
                    <i class="bi bi-cash-coin"></i>
                    Solicitudes
                </a>

                <hr class="border-secondary my-3">

                <form action="{{ route('logout.seguro') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit"
                            class="alumno-nav alumno-logout"
                            style="background: none; border: none; cursor: pointer; width: 100%; text-align: left; font: inherit; display: flex; align-items: center; gap: 12px; white-space: nowrap;">
                        <i class="bi bi-power"></i>
                        <span>Cerrar sesión</span>
                    </button>
                </form>
            </nav>
        </aside>

        {{-- CONTENIDO PRINCIPAL --}}
        <main class="col-12 col-md-9 col-lg-10 p-4 p-lg-5">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h2 class="fw-bold mb-1 text-dark">Mi Horario de Clases</h2>
                    <p class="alumno-muted mb-0 small">
                        @if($alumno)
                            Grupo asignado: <strong class="text-dark">{{ $alumno->semestre }}° Semestre, Grupo {{ $alumno->grupo }}</strong>
                            &middot; Área: <strong class="text-dark">{{ $alumno->etiqueta_area }}</strong>
                            &middot; Matrícula: <strong class="text-dark">{{ $alumno->matricula }}</strong>
                        @else
                            Consulta las clases programadas para tu semestre y grupo.
                        @endif
                    </p>
                </div>

                @if($alumno && $totalBloques > 0)
                    <a href="{{ route('alumno.horario.pdf') }}"
                       class="btn btn-dark rounded-pill px-4 fw-semibold btn-sm shadow-sm">
                        <i class="bi bi-file-earmark-pdf-fill me-2"></i>Descargar Horario PDF
                    </a>
                @endif
            </div>

            @if($errors->any())
                <div class="alert alert-warning border-0 rounded-4 shadow-sm mb-4 text-dark">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}
                </div>
            @endif

            @if(!$alumno)
                <div class="alert alert-warning border-0 rounded-4 shadow-sm text-dark">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    Tu cuenta aún no está vinculada a un expediente de alumno. Acude a Control Escolar.
                </div>
            @elseif($totalBloques === 0)
                <div class="card border-0 shadow-sm rounded-4 bg-white p-5 text-center">
                    <i class="bi bi-calendar-x fs-1 text-muted opacity-50 mb-2"></i>
                    <h6 class="fw-bold text-dark mb-1">Horario aún no disponible</h6>
                    <p class="text-muted small mb-0">
                        Control Escolar todavía no ha cargado el horario para {{ $alumno->semestre }}° {{ $alumno->grupo }}.
                    </p>
                </div>
            @else
                {{-- CUADRÍCULA SEMANAL --}}
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white mb-4">
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0 horario-table">
                            <thead class="table-light text-center text-uppercase text-muted">
                                <tr>
                                    <th class="horario-hora-col py-3">Horario</th>
                                    @foreach($dias as $nombreDia)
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
                                                            : 'Por asignar';
                                                    @endphp
                                                    <div class="bloque-alumno">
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
                                                    </div>
                                                @else
                                                    <div class="text-center text-muted opacity-25 small">—</div>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>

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

                {{-- RESUMEN DE MATERIAS Y DOCENTES --}}
                @if($resumenMaterias->isNotEmpty())
                    <div class="card border-0 shadow-sm rounded-4 bg-white">
                        <div class="card-body p-3 px-4">
                            <div class="small fw-bold text-muted text-uppercase mb-2">
                                Materias y docentes del grupo ({{ $totalBloques }} bloques semanales)
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($resumenMaterias as $item)
                                    <span class="badge bg-light text-dark border rounded-pill px-3 py-2 fw-normal">
                                        <strong>{{ $item['materia'] }}</strong>
                                        <span class="text-muted ms-1">&middot; {{ $item['docente'] }}</span>
                                        <span class="badge bg-dark rounded-pill ms-1">{{ $item['horas'] }} h</span>
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            @endif

        </main>
    </div>
</div>
@endsection