@extends('layouts.app')

@section('titulo', 'Panel de Administrador')

@section('usuario_header')
    <span class="fs-6">
        <i class="bi bi-person-circle me-1"></i>
        {{ Auth::user()->nombre ?? 'Administrador' }}
    </span>
@endsection

@section('contenido')

@php
    $horaActual = now()->hour;
    $saludo = match (true) {
        $horaActual < 12 => 'Buenos días',
        $horaActual < 19 => 'Buenas tardes',
        default => 'Buenas noches',
    };

    $pagosPendientes = \App\Models\Solicitud::where('estado', 'PENDIENTE')->count();
    $documentosPendientes = \Illuminate\Support\Facades\DB::table('documentos')
        ->where('estado_validacion', 'PENDIENTE')
        ->count();

    $aspirantesPorValidar = \App\Models\Aspirante::where(
        'estado',
        \App\Models\Aspirante::ESTADO_COMPROBANTE_SUBIDO
    )->count();

    $aspirantesMayoresRecientes = \App\Models\Aspirante::where('alerta_mayor_20', true)
        ->where('alerta_revisada', false)
        ->where('estado', '!=', \App\Models\Aspirante::ESTADO_DESCARTADO)
        ->orderByDesc('id_aspirante')
        ->limit(5)
        ->get();

    $aspirantesAlertasEdad = \App\Models\Aspirante::where('alerta_mayor_20', true)
        ->where('alerta_revisada', false)
        ->where('estado', '!=', \App\Models\Aspirante::ESTADO_DESCARTADO)
        ->count();

    $hayActividad = $pagosPendientes > 0
        || $documentosPendientes > 0
        || $aspirantesPorValidar > 0
        || $aspirantesAlertasEdad > 0;

    // SEMÁFORO DE RESPALDOS VINCULADO AL PERIODO ESCOLAR
    // Verde: 0 a 7 días | Amarillo: 8 a 14 días | Rojo: 15 días o más
    $configsRespaldo = \Illuminate\Support\Facades\DB::table('configuraciones')
        ->whereIn('clave', ['periodo_actual', 'periodo_estado', 'periodo_apertura_fecha', 'ultimo_respaldo_bd'])
        ->get()
        ->keyBy('clave');

    $periodoActualCfg = trim((string) optional($configsRespaldo->get('periodo_actual'))->valor);
    $periodoEstadoCfg = (string) optional($configsRespaldo->get('periodo_estado'))->valor;
    if ($periodoEstadoCfg !== 'ABIERTO' && $periodoEstadoCfg !== 'CERRADO') {
        $periodoEstadoCfg = $periodoActualCfg !== '' ? 'ABIERTO' : 'CERRADO';
    }

    $mostrarSemaforoRespaldo = ($periodoEstadoCfg === 'ABIERTO' && $periodoActualCfg !== '');

    $ultimoRespaldoFecha = null;
    $rawUltimoRespaldo = optional($configsRespaldo->get('ultimo_respaldo_bd'))->valor;
    if (!empty($rawUltimoRespaldo)) {
        try {
            $ultimoRespaldoFecha = \Illuminate\Support\Carbon::parse($rawUltimoRespaldo);
        } catch (\Throwable $e) {
            $ultimoRespaldoFecha = null;
        }
    }

    $fechaAperturaPeriodo = null;
    $rawApertura = optional($configsRespaldo->get('periodo_apertura_fecha'))->valor;
    if (!empty($rawApertura)) {
        try {
            $fechaAperturaPeriodo = \Illuminate\Support\Carbon::parse($rawApertura);
        } catch (\Throwable $e) {
            $fechaAperturaPeriodo = null;
        }
    } elseif ($configsRespaldo->has('periodo_actual') && !empty($configsRespaldo->get('periodo_actual')->updated_at)) {
        try {
            $fechaAperturaPeriodo = \Illuminate\Support\Carbon::parse($configsRespaldo->get('periodo_actual')->updated_at);
        } catch (\Throwable $e) {
            $fechaAperturaPeriodo = now();
        }
    } else {
        $fechaAperturaPeriodo = now();
    }

    $fechaReferenciaRespaldo = $ultimoRespaldoFecha ?? $fechaAperturaPeriodo;
    $diasTranscurridosRespaldo = max(0, (int) floor($fechaReferenciaRespaldo->diffInDays(now(), false)));

    if ($diasTranscurridosRespaldo <= 7) {
        $semaforoNivel = 'verde';
        $semaforoClaseAlerta = 'alert-success';
        $semaforoBorde = '#198754';
        $semaforoIcono = 'bi-shield-check text-success';
        $semaforoBadge = 'bg-success';
        $semaforoEtiqueta = 'Estado óptimo (0–7 días)';
        $semaforoBtnClase = 'btn-success';
    } elseif ($diasTranscurridosRespaldo <= 14) {
        $semaforoNivel = 'amarillo';
        $semaforoClaseAlerta = 'alert-warning';
        $semaforoBorde = '#ffc107';
        $semaforoIcono = 'bi-database-exclamation text-warning-emphasis';
        $semaforoBadge = 'bg-warning text-dark';
        $semaforoEtiqueta = 'Respaldo preventivo (8–14 días)';
        $semaforoBtnClase = 'btn-dark';
    } else {
        $semaforoNivel = 'rojo';
        $semaforoClaseAlerta = 'alert-danger';
        $semaforoBorde = '#dc3545';
        $semaforoIcono = 'bi-exclamation-octagon-fill text-danger';
        $semaforoBadge = 'bg-danger';
        $semaforoEtiqueta = 'Respaldo vencido (15+ días)';
        $semaforoBtnClase = 'btn-danger';
    }
@endphp

<style>
    .admin-panel {
        min-height: 100vh;
        background-color: #f4f6f9;
    }

    /* MENÚ LATERAL */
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

    /* ENCABEZADO Y TARJETAS */
    .admin-welcome {
        background: #212529;
        border-radius: 20px;
        padding: 32px;
        color: #ffffff;
    }

    .admin-welcome-icon {
        width: 66px;
        height: 66px;
        border-radius: 18px;
        background: rgba(25, 135, 84, 0.15);
        color: #198754;
        display: grid;
        place-items: center;
        font-size: 2rem;
    }

    .admin-card {
        background: #d1d5d6;
        border: 1px solid #c0c4c5;
        border-radius: 18px;
        height: 100%;
        color: #212529;
        text-decoration: none;
        transition: transform .2s, box-shadow .2s, border-color .2s;
        display: block;
    }

    .admin-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        border-color: #198754;
        color: #212529;
    }

    .admin-card-icon {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        display: grid;
        place-items: center;
        background: #212529;
        color: #198754;
        font-size: 1.5rem;
    }

    .admin-muted { color: #6c757d; }

    .admin-status {
        display: inline-flex;
        align-items: center;
        background: rgba(25, 135, 84, .15);
        color: #198754;
        border-radius: 30px;
        padding: 6px 12px;
        font-size: .78rem;
        font-weight: 600;
    }

    .admin-backup-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #212529;
        color: #ffffff;
        border: 1px solid #343a40;
        border-radius: 30px;
        padding: 6px 14px;
        font-size: .78rem;
        font-weight: 600;
        cursor: pointer;
        transition: background .2s, border-color .2s, transform .15s;
    }

    .admin-backup-btn i {
        color: #20c997;
        font-size: .92rem;
    }

    .admin-backup-btn:hover {
        background: #198754;
        border-color: #198754;
        color: #ffffff;
    }

    .admin-backup-btn:hover i {
        color: #ffffff;
    }

    .admin-backup-btn:disabled {
        opacity: .75;
        cursor: wait;
    }

    .admin-logout { color: #ffb3b9; }
    .admin-logout:hover { color: #ffffff; background: rgba(220, 53, 69, .22); }
</style>

<div class="container-fluid admin-panel">
    <div class="row min-vh-100">

        <!-- MENÚ LATERAL COMPLETO -->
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

                <a href="{{ route('admin.dashboard') }}" class="admin-nav active" aria-current="page">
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

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h2 class="fw-bold mb-1 text-dark">{{ $saludo }}, {{ Auth::user()->nombre ?? 'ADMIN' }}</h2>
                    <p class="admin-muted mb-0">Bienvenido al Sistema de Gestión Escolar</p>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <form action="{{ route('admin.respaldo.descargar') }}" method="POST" class="m-0 js-form-respaldo-bd" id="formRespaldoBd">
                        @csrf
                        <button type="submit"
                                id="btnRespaldoBd"
                                class="admin-backup-btn"
                                title="Descargar copia completa de la base de datos en formato .sql">
                            <i class="bi bi-database-down"></i>
                            <span id="txtRespaldoBd">Respaldar BD (.sql)</span>
                        </button>
                    </form>

                    <span class="admin-status">
                        <i class="bi bi-circle-fill me-1" style="font-size: .5rem;"></i>
                        Módulo Administrativo
                    </span>
                </div>
            </div>

            {{-- SEMÁFORO DE RESPALDO DE BASE DE DATOS --}}
            @if ($mostrarSemaforoRespaldo)
                <div id="alertaSemaforoRespaldo"
                     class="alert {{ $semaforoClaseAlerta }} border-0 shadow-sm rounded-4 p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3 text-dark"
                     style="border-left: 5px solid {{ $semaforoBorde }} !important;">
                    <div class="d-flex align-items-start gap-3">
                        <div class="fs-4 lh-1 mt-1">
                            <i id="iconoSemaforoRespaldo" class="bi {{ $semaforoIcono }}"></i>
                        </div>
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <h6 class="fw-bold mb-0">Control de respaldo de base de datos</h6>
                                <span id="badgeSemaforoRespaldo" class="badge {{ $semaforoBadge }} rounded-pill">
                                    {{ $semaforoEtiqueta }}
                                </span>
                            </div>

                            <p class="mb-0 small text-secondary" id="textoSemaforoRespaldo">
                                @if ($ultimoRespaldoFecha === null)
                                    @if ($semaforoNivel === 'verde')
                                        El ciclo <strong>{{ $periodoActualCfg }}</strong> está activo (día {{ $diasTranscurridosRespaldo }}). Recuerda que puedes descargar un respaldo en <code>.sql</code> en cualquier momento; se recomienda hacerlo cada <strong>14 días</strong>.
                                    @elseif ($semaforoNivel === 'amarillo')
                                        El ciclo <strong>{{ $periodoActualCfg }}</strong> lleva <strong>{{ $diasTranscurridosRespaldo }} días</strong> sin un respaldo inicial. Descarga una copia <code>.sql</code> antes de cumplir los 14 días.
                                    @else
                                        El ciclo <strong>{{ $periodoActualCfg }}</strong> acumula <strong>{{ $diasTranscurridosRespaldo }} días</strong> sin ningún respaldo registrado. Descarga una copia <code>.sql</code> cuanto antes para proteger la información escolar.
                                    @endif
                                @else
                                    @if ($semaforoNivel === 'verde')
                                        Último respaldo realizado {{ $diasTranscurridosRespaldo === 0 ? 'hoy' : "hace {$diasTranscurridosRespaldo} día(s)" }} ({{ $ultimoRespaldoFecha->format('d/m/Y H:i') }}). Tu base de datos se encuentra al día.
                                    @elseif ($semaforoNivel === 'amarillo')
                                        Han pasado <strong>{{ $diasTranscurridosRespaldo }} días</strong> desde el último respaldo ({{ $ultimoRespaldoFecha->format('d/m/Y H:i') }}). Te recomendamos descargar una nueva copia esta semana.
                                    @else
                                        Han pasado <strong>{{ $diasTranscurridosRespaldo }} días</strong> desde el último respaldo ({{ $ultimoRespaldoFecha->format('d/m/Y H:i') }}). Se superó el límite de 14 días; descarga una copia <code>.sql</code> de inmediato.
                                    @endif
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <form action="{{ route('admin.respaldo.descargar') }}" method="POST" class="m-0 js-form-respaldo-bd">
                            @csrf
                            <button type="submit"
                                    id="btnSemaforoRespaldo"
                                    class="btn {{ $semaforoBtnClase }} btn-sm rounded-pill px-3 fw-bold">
                                <i class="bi bi-database-down me-1"></i>
                                <span>Descargar respaldo (.sql)</span>
                            </button>
                        </form>
                        @if ($semaforoNivel === 'verde')
                            <button type="button"
                                    class="btn-close"
                                    data-bs-dismiss="alert"
                                    aria-label="Ocultar aviso"></button>
                        @endif
                    </div>
                </div>
            @endif

            <div class="row g-4 mb-5">

                <div class="col-12 col-md-6 col-lg-3">
                    <a href="{{ route('admin.usuarios') }}" class="admin-card p-4 text-center d-flex flex-column justify-content-center">
                        <div class="admin-card-icon mx-auto mb-3">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <h6 class="fw-bold mb-0">USUARIOS</h6>
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <a href="{{ route('admin.aspirantes') }}" class="admin-card p-4 text-center d-flex flex-column justify-content-center">
                        <div class="admin-card-icon mx-auto mb-3">
                            <i class="bi bi-person-plus-fill"></i>
                        </div>
                        <h6 class="fw-bold mb-0">ASPIRANTES</h6>
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <a href="{{ route('admin.alumnos') }}" class="admin-card p-4 text-center d-flex flex-column justify-content-center">
                        <div class="admin-card-icon mx-auto mb-3">
                            <i class="bi bi-mortarboard-fill"></i>
                        </div>
                        <h6 class="fw-bold mb-0">ALUMNOS</h6>
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <a href="{{ route('admin.docentes') }}" class="admin-card p-4 text-center d-flex flex-column justify-content-center">
                        <div class="admin-card-icon mx-auto mb-3">
                            <i class="bi bi-person-workspace"></i>
                        </div>
                        <h6 class="fw-bold mb-0">DOCENTES</h6>
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <a href="{{ route('admin.materias') }}" class="admin-card p-4 text-center d-flex flex-column justify-content-center">
                        <div class="admin-card-icon mx-auto mb-3">
                            <i class="bi bi-journal-text"></i>
                        </div>
                        <h6 class="fw-bold mb-0">MATERIAS</h6>
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <a href="{{ route('admin.periodo.index') }}" class="admin-card p-4 text-center d-flex flex-column justify-content-center">
                        <div class="admin-card-icon mx-auto mb-3">
                            <i class="bi bi-calendar-range-fill"></i>
                        </div>
                        <h6 class="fw-bold mb-1">PERIODO ESCOLAR</h6>
                        <small class="admin-muted fw-semibold">
                            {{ $periodoEscolarGlobal ?? 'Sin definir' }}
                        </small>
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <a href="{{ route('admin.horarios') }}" class="admin-card p-4 text-center d-flex flex-column justify-content-center">
                        <div class="admin-card-icon mx-auto mb-3">
                            <i class="bi bi-calendar3-week-fill"></i>
                        </div>
                        <h6 class="fw-bold mb-0">HORARIOS</h6>
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <a href="{{ route('admin.pagos') }}" class="admin-card p-4 text-center d-flex flex-column justify-content-center">
                        <div class="admin-card-icon mx-auto mb-3">
                            <i class="bi bi-cash-coin"></i>
                        </div>
                        <h6 class="fw-bold mb-0 text-uppercase" style="font-size: 0.9rem;">Seguimiento de Pagos</h6>
                    </a>
                </div>

                <div class="col-12">
                    <div class="card h-100 border-0 shadow-sm" style="background-color: #c0c4c5; border-radius: 18px;">
                        <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="admin-card-icon">
                                    <i class="bi bi-folder-check"></i>
                                </div>
                                <div>
                                    <h6 class="fw-bold text-dark mb-0">EXPEDIENTES Y DOCUMENTOS</h6>
                                    <small class="text-dark opacity-75">Revisión de trámites documentales de alumnos</small>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ route('admin.revision.inscripciones') }}" class="btn btn-dark fw-bold px-3">Inscripciones</a>
                                <a href="{{ route('admin.revision.reinscripciones') }}" class="btn btn-dark fw-bold px-3">Reinscripciones</a>
                                <a href="{{ route('admin.revision.egresos') }}" class="btn btn-dark fw-bold px-3">Egresos</a>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- ACTIVIDAD RECIENTE -->
            <div class="mt-4">
                <h6 class="fw-bold text-dark mb-3" style="border-bottom: 2px dashed #c0c4c5; padding-bottom: 8px; letter-spacing: 1px;">
                    ACTIVIDAD RECIENTE
                </h6>

                @if (!$hayActividad)
                    <div class="admin-muted small">
                        <i class="bi bi-check-circle-fill text-success me-1"></i>
                        <span>No hay notificaciones de aspirantes, pagos ni documentos pendientes de revisión.</span>
                    </div>
                @else
                    <div class="d-flex flex-column gap-2 small">
                        @if ($aspirantesAlertasEdad > 0)
                            <div class="alert alert-warning border-0 rounded-3 py-2 px-3 mb-1 text-dark shadow-sm">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div>
                                        <i class="bi bi-exclamation-octagon-fill text-danger me-1"></i>
                                        <strong>Alerta de edad (&gt; 20 años):</strong>
                                        {{ $aspirantesAlertasEdad === 1 ? 'Un aspirante superó' : "{$aspirantesAlertasEdad} aspirantes superaron" }} los 20 años al llenar el formulario.
                                    </div>
                                    <a href="{{ route('admin.aspirantes', ['estado' => 'ALERTA_20']) }}"
                                       class="btn btn-sm btn-dark rounded-pill px-3 fw-semibold">
                                        Revisar alertas
                                    </a>
                                </div>

                                <ul class="mb-0 mt-2 ps-4" style="font-size: 0.82rem;">
                                    @foreach($aspirantesMayoresRecientes as $alertaAsp)
                                        <li>
                                            <strong>{{ $alertaAsp->folio }}</strong> — {{ $alertaAsp->nombre_por_apellidos }}
                                            <span class="badge bg-danger rounded-pill ms-1">{{ $alertaAsp->edad_registro }} años</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if ($aspirantesPorValidar > 0)
                            <div>
                                <i class="bi bi-person-check-fill text-info me-1"></i>
                                Tienes <strong>{{ $aspirantesPorValidar }}</strong> {{ $aspirantesPorValidar === 1 ? 'comprobante de aspirante pendiente' : 'comprobantes de aspirantes pendientes' }} de validación.
                                <a href="{{ route('admin.aspirantes', ['estado' => 'COMPROBANTE_SUBIDO']) }}" class="text-success fw-bold text-decoration-none ms-1">
                                    Validar aspirantes
                                </a>
                            </div>
                        @endif

                        @if ($pagosPendientes > 0)
                            <div>
                                <i class="bi bi-clock-history text-warning me-1"></i>
                                Tienes <strong>{{ $pagosPendientes }}</strong> {{ $pagosPendientes === 1 ? 'solicitud de pago pendiente' : 'solicitudes de pago pendientes' }}.
                                <a href="{{ route('admin.pagos', ['estado' => 'PENDIENTE']) }}" class="text-success fw-bold text-decoration-none ms-1">
                                    Revisar pagos
                                </a>
                            </div>
                        @endif

                        @if ($documentosPendientes > 0)
                            <div>
                                <i class="bi bi-file-earmark-text text-primary me-1"></i>
                                Tienes <strong>{{ $documentosPendientes }}</strong> {{ $documentosPendientes === 1 ? 'documento pendiente' : 'documentos pendientes' }} de validación.
                                <a href="{{ route('admin.revision.inscripciones') }}" class="text-success fw-bold text-decoration-none ms-1">
                                    Ir a revisiones
                                </a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

        </main>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const formsRespaldo = document.querySelectorAll('.js-form-respaldo-bd');
        const alerta = document.getElementById('alertaSemaforoRespaldo');
        const icono = document.getElementById('iconoSemaforoRespaldo');
        const badge = document.getElementById('badgeSemaforoRespaldo');
        const texto = document.getElementById('textoSemaforoRespaldo');
        const btnSemaforo = document.getElementById('btnSemaforoRespaldo');

        formsRespaldo.forEach(function (form) {
            form.addEventListener('submit', function () {
                const btn = form.querySelector('button[type="submit"]');
                const span = btn ? btn.querySelector('span') : null;
                const textoOriginal = span ? span.textContent : '';

                if (btn && span) {
                    btn.disabled = true;
                    span.textContent = 'Generando...';

                    setTimeout(function () {
                        btn.disabled = false;
                        span.textContent = textoOriginal;
                    }, 3000);
                }

                if (alerta) {
                    alerta.classList.remove('alert-warning', 'alert-danger');
                    alerta.classList.add('alert-success');
                    alerta.style.borderLeft = '5px solid #198754';
                }

                if (icono) {
                    icono.className = 'bi bi-shield-check text-success';
                }

                if (badge) {
                    badge.className = 'badge bg-success rounded-pill';
                    badge.textContent = 'Estado óptimo (0–7 días)';
                }

                if (btnSemaforo) {
                    btnSemaforo.classList.remove('btn-dark', 'btn-danger');
                    btnSemaforo.classList.add('btn-success');
                }

                if (texto) {
                    texto.textContent = 'Respaldo generado hoy correctamente. Tu base de datos se encuentra al día; el aviso pasará a preventivo en 8 días.';
                }
            });
        });
    });
</script>
@endsection