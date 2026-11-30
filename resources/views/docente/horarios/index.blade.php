@extends('layouts.app')

@section('titulo', 'Mi Horario Semanal')

@section('usuario_header')
    <span class="fs-6">
        <i class="bi bi-person-circle me-1"></i>
        {{ Auth::user()->nombre ?? 'Docente' }}
    </span>
@endsection

@section('contenido')

<style>
    .docente-panel {
        min-height: 100vh;
        background-color: #f4f6f9;
        color: #212529;
    }

    .docente-sidebar {
        background: #212529;
        border-right: 1px solid #343a40;
    }

    .docente-sidebar-title {
        font-weight: 800;
        letter-spacing: 1.2px;
        color: #ffffff;
    }

    .docente-nav {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 13px 16px;
        border-radius: 12px;
        color: #adb5bd;
        text-decoration: none;
        transition: background .2s, color .2s;
    }

    .docente-nav:hover {
        background: rgba(255, 255, 255, .1);
        color: #ffffff;
    }

    .docente-nav.active {
        background: #fd7e14;
        color: #ffffff;
        font-weight: 600;
    }

    .docente-nav i {
        font-size: 1.15rem;
    }

    .docente-muted {
        color: #6c757d;
    }

    .docente-logout {
        color: #ffb3b9;
    }

    .docente-logout:hover {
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

    .bloque-docente {
        border-radius: 10px;
        background-color: #fff8f2;
        border: 1px solid #ffd8b5;
        border-left: 4px solid #fd7e14;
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

<div class="container-fluid docente-panel">
    <div class="row min-vh-100">

        {{-- MENÚ LATERAL --}}
        <aside class="col-12 col-md-3 col-lg-2 docente-sidebar p-4">

            <div class="text-center mb-4">
                <div class="mb-2">
                    <i class="bi bi-mortarboard-fill fs-2 text-white"></i>
                </div>
                <h5 class="docente-sidebar-title mb-1">PANEL DOCENTE</h5>
                <small class="docente-muted">Gestión Académica</small>
            </div>

            <hr class="border-secondary mb-4">

            <nav class="d-grid gap-2" aria-label="Menú del docente">
                <a href="{{ route('docente.dashboard') }}" class="docente-nav">
                    <i class="bi bi-grid-1x2-fill"></i>
                    Inicio
                </a>

                <a href="{{ route('docente.materias') }}" class="docente-nav">
                    <i class="bi bi-journal-bookmark-fill"></i>
                    Mis Materias
                </a>

                <a href="{{ route('docente.horario') }}" class="docente-nav active" aria-current="page">
                    <i class="bi bi-calendar3-week-fill"></i>
                    Mi Horario
                </a>

                <a href="{{ route('docente.grupos') }}" class="docente-nav">
                    <i class="bi bi-people-fill"></i>
                    Mis Grupos
                </a>

                <a href="{{ route('docente.perfil') }}" class="docente-nav">
                    <i class="bi bi-person-badge-fill"></i>
                    Mi Perfil
                </a>

                <hr class="border-secondary my-3">

                <form action="{{ route('logout.seguro') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit"
                            class="docente-nav docente-logout"
                            style="background: none; border: none; cursor: pointer; width: 100%; text-align: left; font: inherit; display: flex; align-items: center; gap: 12px; white-space: nowrap;">
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Cerrar sesión</span>
                    </button>
                </form>
            </nav>
        </aside>

        {{-- CONTENIDO PRINCIPAL --}}
        <main class="col-12 col-md-9 col-lg-10 p-4 p-lg-5">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h2 class="fw-bold mb-1 text-dark">Mi Horario Semanal</h2>
                    <p class="docente-muted mb-0 small">
                        Consulta los bloques y grupos asignados para tus clases de la semana.
                    </p>
                </div>

                <span class="badge bg-dark rounded-pill px-3 py-2 fw-semibold">
                    <i class="bi bi-clock-fill me-1" style="color: #fd7e14;"></i>
                    {{ $totalBloques }} {{ $totalBloques === 1 ? 'bloque' : 'bloques' }} / semana
                </span>
            </div>

            @if(!$docente)
                <div class="alert alert-warning border-0 rounded-4 shadow-sm text-dark">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    Tu cuenta de usuario aún no está vinculada a un expediente de docente. Comunícate con Control Escolar.
                </div>
            @elseif($totalBloques === 0)
                <div class="card border-0 shadow-sm rounded-4 bg-white p-5 text-center">
                    <i class="bi bi-calendar-x fs-1 text-muted opacity-50 mb-2"></i>
                    <h6 class="fw-bold text-dark mb-1">Sin clases programadas todavía</h6>
                    <p class="text-muted small mb-0">
                        Aún no se han asignado bloques horarios para tus materias en el periodo actual.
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
                                                    <div class="bloque-docente">
                                                        <div class="fw-bold text-dark lh-sm" style="font-size: 0.82rem;">
                                                            {{ $celda->asignacion?->materia?->nombre ?? 'Sin materia' }}
                                                        </div>
                                                        <div class="mt-1 d-flex flex-wrap align-items-center gap-1">
                                                            <span class="badge rounded-pill" style="background-color: #fd7e14; font-size: 0.7rem;">
                                                                {{ $celda->asignacion?->materia?->semestre }}° {{ $celda->asignacion?->grupo }}
                                                            </span>
                                                            @if($celda->aula)
                                                                <span class="badge bg-dark rounded-pill" style="font-size: 0.68rem;">
                                                                    {{ $celda->aula }}
                                                                </span>
                                                            @endif
                                                        </div>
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
                                                <i class="bi bi-cup-hot-fill me-2" style="color: #fd7e14;"></i>
                                                RECESO &middot; {{ $receso['etiqueta'] }}
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- RESUMEN DE CARGA DOCENTE --}}
                @if($resumenMaterias->isNotEmpty())
                    <div class="card border-0 shadow-sm rounded-4 bg-white">
                        <div class="card-body p-3 px-4">
                            <div class="small fw-bold text-muted text-uppercase mb-2">
                                Resumen de carga semanal
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($resumenMaterias as $item)
                                    <span class="badge bg-light text-dark border rounded-pill px-3 py-2 fw-normal">
                                        <strong>{{ $item['materia'] }}</strong>
                                        <span class="text-muted ms-1">({{ $item['semestre'] }}° {{ $item['grupo'] }})</span>
                                        <span class="badge rounded-pill ms-1" style="background-color: #fd7e14;">
                                            {{ $item['horas'] }} h
                                        </span>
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