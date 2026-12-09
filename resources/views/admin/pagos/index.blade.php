@extends('layouts.app')

@section('titulo', 'Seguimiento de Pagos')

@section('usuario_header')
    <span class="fs-6">
        <i class="bi bi-person-circle me-1"></i>
        {{ Auth::user()->nombre ?? 'Administrador' }}
    </span>
@endsection

@section('contenido')

@php
    $hoy = now()->toDateString();
    $hace7Dias = now()->subDays(6)->toDateString();
    $inicioMes = now()->startOfMonth()->toDateString();
    $finMes = now()->endOfMonth()->toDateString();
    $inicioMesAnt = now()->subMonthNoOverflow()->startOfMonth()->toDateString();
    $finMesAnt = now()->subMonthNoOverflow()->endOfMonth()->toDateString();

    $hayFiltroFechas = ($fechaInicio !== '' || $fechaFin !== '');
    $paramsBase = array_filter([
        'buscar'       => $buscar !== '' ? $buscar : null,
        'tipo_fecha'   => $tipoFecha,
        'fecha_inicio' => $fechaInicio !== '' ? $fechaInicio : null,
        'fecha_fin'    => $fechaFin !== '' ? $fechaFin : null,
    ], fn ($v) => $v !== null);

    // Fechas seguras para los atajos del modal de Reporte PDF (siempre dentro de [fechaMinimaReporte, hoy] y <= 180 días)
    $limite180Inicio = max($fechaMinimaReporte, now()->subDays(179)->toDateString());
    $atajoMesInicio = min(max($fechaMinimaReporte, $inicioMes), $hoy);
    $reporteInicioDefault = old('reporte_fecha_inicio', $atajoMesInicio);
    $reporteFinDefault = old('reporte_fecha_fin', $hoy);
    $reporteServicioDefault = old('reporte_id_servicio', '');
    $abrirModalReporte = $errors->reportePdf->any();
@endphp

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

    .admin-nav-sub.active {
        color: #198754;
        font-weight: bold;
    }

    .admin-nav i { font-size: 1.15rem; }

    .admin-card-content {
        background: #d1d5d6;
        border: 1px solid #c0c4c5;
        border-radius: 18px;
    }

    .admin-muted { color: #6c757d; }

    .admin-logout { color: #ffb3b9; }
    .admin-logout:hover { color: #ffffff; background: rgba(220, 53, 69, .22); }
</style>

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

                <a href="{{ route('admin.pagos') }}" class="admin-nav active" aria-current="page">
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

            <!-- ENCABEZADO -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h2 class="fw-bold mb-1 text-dark">Seguimiento de Pagos</h2>
                    <p class="admin-muted mb-0">Gestiona las solicitudes de pago y consulta el historial por fechas.</p>
                </div>

                <div class="d-flex flex-column align-items-sm-end">
                    <button type="button"
                            class="btn btn-success fw-bold px-3 py-2 shadow-sm text-nowrap"
                            data-bs-toggle="modal"
                            data-bs-target="#modalReporteIngresos"
                            {{ $hayPagosAcreditados ? '' : 'disabled' }}
                            title="{{ $hayPagosAcreditados ? 'Generar Reporte Administrativo de Ingresos en PDF' : 'Aún no existen pagos acreditados para generar el reporte' }}">
                        <i class="bi bi-file-earmark-pdf-fill me-2"></i>
                        Reporte de Ingresos (PDF)
                    </button>
                    @if(!$hayPagosAcreditados)
                        <small class="text-muted mt-1">Disponible al acreditar el primer pago</small>
                    @endif
                </div>
            </div>

            @if(session('success'))
                <div class="alert alert-success fw-bold rounded-3 shadow-sm border-0 mb-4">
                    <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
                </div>
            @endif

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

            @if (session('error'))
                <div class="alert alert-danger fw-bold rounded-3 shadow-sm border-0 mb-4">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
                </div>
            @endif

            <!-- BARRA DE ACCIONES EN UNA MISMA LÍNEA -->
            <div class="d-flex flex-wrap flex-xl-nowrap justify-content-between align-items-center mb-3 gap-3">
                <a href="{{ route('admin.pagos.catalogo') }}"
                   class="btn btn-dark fw-bold px-3 py-2 shadow-sm text-nowrap">
                    <i class="bi bi-card-list me-2"></i> Editar Catálogo de Pagos
                </a>

                <ul class="nav nav-pills flex-nowrap bg-white p-1 rounded-3 shadow-sm border border-secondary">
                    <li class="nav-item">
                        <a class="nav-link px-3 text-nowrap {{ $estadoFiltro == 'PENDIENTE' ? 'active fw-bold' : 'text-dark' }}"
                           style="{{ $estadoFiltro == 'PENDIENTE' ? 'background-color: #212529; color: white;' : '' }}"
                           href="{{ route('admin.pagos', array_merge($paramsBase, ['estado' => 'PENDIENTE', 'tipo_fecha' => 'created_at'])) }}">
                            <i class="bi bi-clock-history me-1"></i> Pendientes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3 text-nowrap {{ $estadoFiltro == 'PAGADA' ? 'active fw-bold' : 'text-dark' }}"
                           style="{{ $estadoFiltro == 'PAGADA' ? 'background-color: #198754; color: white;' : '' }}"
                           href="{{ route('admin.pagos', array_merge($paramsBase, ['estado' => 'PAGADA'])) }}">
                            <i class="bi bi-check-circle me-1"></i> Pagadas
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3 text-nowrap {{ $estadoFiltro == 'CANCELADA' ? 'active fw-bold' : 'text-dark' }}"
                           style="{{ $estadoFiltro == 'CANCELADA' ? 'background-color: #dc3545; color: white;' : '' }}"
                           href="{{ route('admin.pagos', array_merge($paramsBase, ['estado' => 'CANCELADA', 'tipo_fecha' => 'created_at'])) }}">
                            <i class="bi bi-x-circle me-1"></i> Canceladas
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3 text-nowrap {{ $estadoFiltro == 'TODAS' ? 'active fw-bold' : 'text-dark' }}"
                           style="{{ $estadoFiltro == 'TODAS' ? 'background-color: #495057; color: white;' : '' }}"
                           href="{{ route('admin.pagos', array_merge($paramsBase, ['estado' => 'TODAS'])) }}">
                            <i class="bi bi-list-ul me-1"></i> Todas
                        </a>
                    </li>
                </ul>

                <form action="{{ route('admin.pagos') }}" method="GET" class="d-flex flex-grow-1" style="max-width: 340px; min-width: 240px;">
                    <input type="hidden" name="estado" value="{{ $estadoFiltro }}">
                    <input type="hidden" name="tipo_fecha" value="{{ $tipoFecha }}">
                    @if($fechaInicio !== '')
                        <input type="hidden" name="fecha_inicio" value="{{ $fechaInicio }}">
                    @endif
                    @if($fechaFin !== '')
                        <input type="hidden" name="fecha_fin" value="{{ $fechaFin }}">
                    @endif

                    <div class="input-group shadow-sm">
                        <input type="text" name="buscar" class="form-control border-0" placeholder="Buscar folio, matrícula o nombre..." value="{{ $buscar ?? '' }}">
                        <button type="submit" class="btn text-white fw-bold px-3" style="background-color: #198754;">
                            <i class="bi bi-search"></i>
                        </button>
                        @if($buscar !== '')
                            <a href="{{ route('admin.pagos', array_merge($paramsBase, ['estado' => $estadoFiltro, 'buscar' => null])) }}"
                               class="btn btn-secondary px-3 text-white"
                               title="Limpiar búsqueda">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- HISTORIAL POR FECHAS Y RESUMEN -->
            <div class="bg-white rounded-3 border border-secondary shadow-sm p-3 mb-4">
                <form action="{{ route('admin.pagos') }}" method="GET" class="row g-2 align-items-end">
                    <input type="hidden" name="estado" value="{{ $estadoFiltro }}">
                    @if($buscar !== '')
                        <input type="hidden" name="buscar" value="{{ $buscar }}">
                    @endif

                    <div class="col-12 col-sm-6 col-lg-3">
                        <label for="tipo_fecha" class="form-label small fw-bold text-muted mb-1">
                            <i class="bi bi-funnel me-1"></i> Filtrar por
                        </label>
                        <select name="tipo_fecha" id="tipo_fecha" class="form-select form-select-sm fw-semibold">
                            <option value="created_at" {{ $tipoFecha === 'created_at' ? 'selected' : '' }}>
                                Fecha de solicitud
                            </option>
                            @if(in_array($estadoFiltro, ['PAGADA', 'TODAS'], true))
                                <option value="fecha_pago" {{ $tipoFecha === 'fecha_pago' ? 'selected' : '' }}>
                                    Fecha de pago
                                </option>
                            @endif
                        </select>
                    </div>

                    <div class="col-6 col-lg-2">
                        <label for="fecha_inicio" class="form-label small fw-bold text-muted mb-1">Desde</label>
                        <input type="date"
                               id="fecha_inicio"
                               name="fecha_inicio"
                               value="{{ $fechaInicio }}"
                               class="form-control form-control-sm">
                    </div>

                    <div class="col-6 col-lg-2">
                        <label for="fecha_fin" class="form-label small fw-bold text-muted mb-1">Hasta</label>
                        <input type="date"
                               id="fecha_fin"
                               name="fecha_fin"
                               value="{{ $fechaFin }}"
                               class="form-control form-control-sm">
                    </div>

                    <div class="col-12 col-lg-5 d-flex flex-wrap align-items-center justify-content-lg-end gap-2">
                        <button type="submit" class="btn btn-sm btn-success fw-bold px-3">
                            <i class="bi bi-calendar-check me-1"></i> Filtrar
                        </button>

                        @if($hayFiltroFechas || $tipoFecha !== 'created_at')
                            <a href="{{ route('admin.pagos', array_filter(['estado' => $estadoFiltro, 'buscar' => $buscar ?: null])) }}"
                               class="btn btn-sm btn-outline-secondary fw-semibold">
                                <i class="bi bi-arrow-counterclockwise me-1"></i> Limpiar fechas
                            </a>
                        @endif

                        <div class="vr d-none d-lg-inline-block mx-1"></div>

                        {{-- ATAJOS RÁPIDOS DE FECHA --}}
                        <a href="{{ route('admin.pagos', array_filter(['estado' => $estadoFiltro, 'buscar' => $buscar ?: null, 'tipo_fecha' => $tipoFecha, 'fecha_inicio' => $hoy, 'fecha_fin' => $hoy])) }}"
                           class="btn btn-sm {{ ($fechaInicio === $hoy && $fechaFin === $hoy) ? 'btn-dark' : 'btn-outline-dark' }}">
                            Hoy
                        </a>
                        <a href="{{ route('admin.pagos', array_filter(['estado' => $estadoFiltro, 'buscar' => $buscar ?: null, 'tipo_fecha' => $tipoFecha, 'fecha_inicio' => $hace7Dias, 'fecha_fin' => $hoy])) }}"
                           class="btn btn-sm {{ ($fechaInicio === $hace7Dias && $fechaFin === $hoy) ? 'btn-dark' : 'btn-outline-dark' }}">
                            7 días
                        </a>
                        <a href="{{ route('admin.pagos', array_filter(['estado' => $estadoFiltro, 'buscar' => $buscar ?: null, 'tipo_fecha' => $tipoFecha, 'fecha_inicio' => $inicioMes, 'fecha_fin' => $finMes])) }}"
                           class="btn btn-sm {{ ($fechaInicio === $inicioMes && $fechaFin === $finMes) ? 'btn-dark' : 'btn-outline-dark' }}">
                            Este mes
                        </a>
                        <a href="{{ route('admin.pagos', array_filter(['estado' => $estadoFiltro, 'buscar' => $buscar ?: null, 'tipo_fecha' => $tipoFecha, 'fecha_inicio' => $inicioMesAnt, 'fecha_fin' => $finMesAnt])) }}"
                           class="btn btn-sm {{ ($fechaInicio === $inicioMesAnt && $fechaFin === $finMesAnt) ? 'btn-dark' : 'btn-outline-dark' }}">
                            Mes ant.
                        </a>
                    </div>
                </form>

                {{-- RESUMEN CONTABLE DEL RANGO --}}
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pt-2 border-top small">
                    <div class="text-muted">
                        <i class="bi bi-receipt me-1 text-dark"></i>
                        Mostrando <strong class="text-dark">{{ $resumen['registros'] }}</strong>
                        {{ $resumen['registros'] === 1 ? 'solicitud' : 'solicitudes' }}
                        @if($hayFiltroFechas)
                            <span class="ms-1">
                                ({{ $tipoFecha === 'fecha_pago' ? 'por fecha de pago' : 'por fecha de solicitud' }}:
                                <strong>{{ $fechaInicio ? \Carbon\Carbon::parse($fechaInicio)->format('d/m/Y') : 'Inicio' }}</strong>
                                a
                                <strong>{{ $fechaFin ? \Carbon\Carbon::parse($fechaFin)->format('d/m/Y') : 'Hoy' }}</strong>)
                            </span>
                        @endif
                    </div>

                    <div class="d-flex flex-wrap gap-3">
                        @if($estadoFiltro === 'TODAS')
                            <span>
                                Recaudado:
                                <strong class="text-success">${{ number_format($resumen['pagado'], 2) }}</strong>
                            </span>
                            <span>
                                Pendiente:
                                <strong class="text-warning">${{ number_format($resumen['pendiente'], 2) }}</strong>
                            </span>
                        @else
                            <span>
                                Total en vista ({{ strtolower($estadoFiltro) }}):
                                <strong class="{{ $estadoFiltro === 'PAGADA' ? 'text-success' : ($estadoFiltro === 'CANCELADA' ? 'text-danger' : 'text-dark') }}">
                                    ${{ number_format($resumen['monto'], 2) }}
                                </strong>
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card admin-card-content shadow-sm p-4">

                <div class="table-responsive bg-white rounded-3 border border-secondary shadow-sm">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-muted small">
                            <tr>
                                <th class="ps-4">FOLIO</th>
                                <th>MATRÍCULA</th>
                                <th>NOMBRE DEL ALUMNO</th>
                                <th>CONCEPTOS SOLICITADOS</th>
                                <th>FECHAS</th>
                                <th>TOTAL</th>
                                <th class="text-center">ESTADO</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($solicitudes as $solicitud)
                                <tr>
                                    <td class="fw-bold text-dark ps-4">{{ $solicitud->folio }}</td>
                                    <td class="fw-bold text-secondary">{{ $solicitud->alumno->matricula ?? 'N/D' }}</td>
                                    <td class="fw-bold text-dark">
                                        {{ $solicitud->alumno->apellido_paterno ?? '' }}
                                        {{ $solicitud->alumno->apellido_materno ?? '' }}
                                        {{ $solicitud->alumno->nombres ?? '' }}
                                    </td>
                                    <td>
                                        <ul class="mb-0 ps-3 list-unstyled small">
                                            @foreach($solicitud->detalles as $detalle)
                                                <li>
                                                    <i class="bi bi-dot text-success"></i>
                                                    {{ $detalle->servicio->concepto ?? 'Servicio no encontrado' }}
                                                    <strong class="ms-1">${{ number_format($detalle->precio_cobrado, 2) }}</strong>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </td>
                                    <td class="small text-nowrap">
                                        <div class="text-muted">
                                            <i class="bi bi-calendar-plus me-1"></i>
                                            <span class="fw-semibold text-dark">Creada:</span>
                                            {{ $solicitud->created_at ? $solicitud->created_at->format('d/m/Y H:i') : 'N/D' }}
                                        </div>
                                        @if($solicitud->fecha_pago)
                                            <div class="text-success mt-1">
                                                <i class="bi bi-calendar-check me-1"></i>
                                                <span class="fw-semibold">Pagada:</span>
                                                {{ $solicitud->fecha_pago->format('d/m/Y H:i') }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="fw-bold text-success fs-6 text-nowrap">${{ number_format($solicitud->total_pagar, 2) }}</td>
                                    <td class="text-center px-3" style="width: 220px;">
                                        <form action="{{ route('admin.pagos.updateEstado', $solicitud->id_solicitud) }}" method="POST" class="d-flex align-items-center bg-light rounded-pill p-1 border">
                                            @csrf
                                            @method('PUT')
                                            <select name="estado" class="form-select form-select-sm border-0 bg-transparent fw-bold shadow-none
                                                {{ $solicitud->estado == 'PENDIENTE' ? 'text-warning' : ($solicitud->estado == 'PAGADA' ? 'text-success' : 'text-danger') }}">
                                                <option class="text-dark" value="PENDIENTE" {{ $solicitud->estado == 'PENDIENTE' ? 'selected' : '' }}>Pendiente</option>
                                                <option class="text-dark" value="PAGADA" {{ $solicitud->estado == 'PAGADA' ? 'selected' : '' }}>Pagada</option>
                                                <option class="text-dark" value="CANCELADA" {{ $solicitud->estado == 'CANCELADA' ? 'selected' : '' }}>Cancelada</option>
                                            </select>
                                            <button type="submit" class="btn btn-sm text-white rounded-pill px-3" style="background-color: #212529;">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5">
                                        <i class="bi bi-file-earmark-text fs-1 text-muted opacity-50 d-block mb-2"></i>
                                        <span class="fw-bold text-muted">
                                            No hay solicitudes
                                            {{ $estadoFiltro === 'TODAS' ? '' : 'en estado ' . $estadoFiltro }}
                                            para los filtros seleccionados.
                                        </span>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-end mt-4">
                    {{ $solicitudes->appends(request()->query())->links() }}
                </div>

            </div>

        </main>
    </div>
</div>

{{-- MODAL: REPORTE ADMINISTRATIVO DE INGRESOS (PDF) --}}
@if($hayPagosAcreditados)
<div class="modal fade" id="modalReporteIngresos" tabindex="-1" aria-labelledby="modalReporteIngresosLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white">
                <h6 class="modal-title fw-bold" id="modalReporteIngresosLabel">
                    <i class="bi bi-file-earmark-pdf-fill text-success me-2"></i>
                    Reporte Administrativo de Ingresos (PDF)
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form action="{{ route('admin.pagos.reporte.pdf') }}" method="POST" id="formReporteIngresos">
                @csrf
                <div class="modal-body text-dark p-4">
                    <p class="small text-muted mb-3">
                        Genera un corte oficial en PDF únicamente con las solicitudes en estado <strong class="text-success">PAGADA</strong> dentro del intervalo seleccionado, incluyendo resumen por concepto y desglose de folios.
                    </p>

                    @if($errors->reportePdf->any())
                        <div class="alert alert-danger border-0 rounded-3 py-2 px-3 small fw-semibold mb-3">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            <ul class="mb-0 ps-3 mt-1">
                                @foreach($errors->reportePdf->all() as $errorPdf)
                                    <li>{{ $errorPdf }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- ATAJOS RÁPIDOS DE RANGO --}}
                    <div class="mb-3">
                        <span class="d-block small fw-bold text-muted mb-2">Atajos rápidos de intervalo:</span>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button"
                                    class="btn btn-sm btn-outline-dark rounded-pill px-3 js-atajo-reporte"
                                    data-inicio="{{ $hoy }}"
                                    data-fin="{{ $hoy }}">
                                Hoy
                            </button>
                            <button type="button"
                                    class="btn btn-sm btn-outline-dark rounded-pill px-3 js-atajo-reporte"
                                    data-inicio="{{ $atajoMesInicio }}"
                                    data-fin="{{ $hoy }}">
                                Este mes
                            </button>
                            @if($fechaInicioCicloReporte)
                                <button type="button"
                                        class="btn btn-sm btn-outline-dark rounded-pill px-3 js-atajo-reporte"
                                        data-inicio="{{ $fechaInicioCicloReporte }}"
                                        data-fin="{{ $hoy }}">
                                    Ciclo actual{{ $periodoActualReporte !== '' ? " ({$periodoActualReporte})" : '' }}
                                </button>
                            @endif
                            <button type="button"
                                    class="btn btn-sm btn-outline-dark rounded-pill px-3 js-atajo-reporte"
                                    data-inicio="{{ $limite180Inicio }}"
                                    data-fin="{{ $hoy }}">
                                Últimos 180 días
                            </button>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="rep_fecha_inicio" class="form-label small fw-bold mb-1">
                                Fecha de pago inicial <span class="text-danger">*</span>
                            </label>
                            <input type="date"
                                   id="rep_fecha_inicio"
                                   name="reporte_fecha_inicio"
                                   value="{{ $reporteInicioDefault }}"
                                   min="{{ $fechaMinimaReporte }}"
                                   max="{{ $hoy }}"
                                   class="form-control"
                                   required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="rep_fecha_fin" class="form-label small fw-bold mb-1">
                                Fecha de pago final <span class="text-danger">*</span>
                            </label>
                            <input type="date"
                                   id="rep_fecha_fin"
                                   name="reporte_fecha_fin"
                                   value="{{ $reporteFinDefault }}"
                                   min="{{ $fechaMinimaReporte }}"
                                   max="{{ $hoy }}"
                                   class="form-control"
                                   required>
                        </div>

                        <div class="col-12">
                            <label for="rep_id_servicio" class="form-label small fw-bold mb-1">
                                Filtrar por servicio (opcional)
                            </label>
                            <select name="reporte_id_servicio" id="rep_id_servicio" class="form-select">
                                <option value="">Todos los servicios acreditados</option>
                                @foreach($serviciosCatalogo as $srv)
                                    <option value="{{ $srv->id_servicio }}"
                                            {{ (string) $reporteServicioDefault === (string) $srv->id_servicio ? 'selected' : '' }}>
                                        {{ $srv->articulo ? "[{$srv->articulo}] " : '' }}{{ \Illuminate\Support\Str::limit($srv->concepto, 95) }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text">
                                Si eliges un servicio específico, el PDF contabilizará únicamente el monto de ese concepto en cada folio.
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 bg-light border rounded-3 px-3 py-2 mt-3 small">
                        <span class="text-muted">
                            <i class="bi bi-shield-check text-success me-1"></i>
                            Rango disponible: <strong>{{ \Carbon\Carbon::parse($fechaMinimaReporte)->format('d/m/Y') }}</strong> a <strong>{{ \Carbon\Carbon::parse($hoy)->format('d/m/Y') }}</strong> · Máximo <strong>180 días</strong>.
                        </span>
                        <span id="badgeDiasReporte" class="badge bg-dark rounded-pill"></span>
                    </div>
                </div>

                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-secondary fw-bold" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success fw-bold px-4" id="btnDescargarReportePdf">
                        <i class="bi bi-download me-1"></i>
                        <span id="txtDescargarReportePdf">Descargar PDF</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const MAX_DIAS = 180;
        const MIN_GLOBAL = @json($fechaMinimaReporte);
        const MAX_GLOBAL = @json($hoy);
        const inputInicio = document.getElementById('rep_fecha_inicio');
        const inputFin = document.getElementById('rep_fecha_fin');
        const badgeDias = document.getElementById('badgeDiasReporte');
        const btnDescargar = document.getElementById('btnDescargarReportePdf');
        const txtDescargar = document.getElementById('txtDescargarReportePdf');
        const formReporte = document.getElementById('formReporteIngresos');

        function parseIso(str) {
            if (!str) return null;
            const p = str.split('-').map(Number);
            if (p.length !== 3) return null;
            return new Date(Date.UTC(p[0], p[1] - 1, p[2]));
        }

        function formatIso(dateObj) {
            const y = dateObj.getUTCFullYear();
            const m = String(dateObj.getUTCMonth() + 1).padStart(2, '0');
            const d = String(dateObj.getUTCDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        }

        function sincronizarLimites() {
            if (!inputInicio || !inputFin) return;

            const inicio = parseIso(inputInicio.value);
            const maxGlobalDate = parseIso(MAX_GLOBAL);

            if (inicio) {
                inputFin.min = inputInicio.value;

                const topeDesdeInicio = new Date(inicio.getTime());
                topeDesdeInicio.setUTCDate(topeDesdeInicio.getUTCDate() + (MAX_DIAS - 1));

                const maxPermitidoFin = topeDesdeInicio < maxGlobalDate ? topeDesdeInicio : maxGlobalDate;
                const maxPermitidoFinStr = formatIso(maxPermitidoFin);
                inputFin.max = maxPermitidoFinStr;

                if (!inputFin.value || inputFin.value < inputInicio.value) {
                    inputFin.value = inputInicio.value;
                } else if (inputFin.value > maxPermitidoFinStr) {
                    inputFin.value = maxPermitidoFinStr;
                }
            } else {
                inputFin.min = MIN_GLOBAL;
                inputFin.max = MAX_GLOBAL;
            }

            const dIni = parseIso(inputInicio.value);
            const dFin = parseIso(inputFin.value);

            if (badgeDias && dIni && dFin) {
                const dias = Math.round((dFin - dIni) / 86400000) + 1;
                if (dias >= 1 && dias <= MAX_DIAS) {
                    badgeDias.className = 'badge bg-success rounded-pill';
                    badgeDias.textContent = `${dias} ${dias === 1 ? 'día' : 'días'} de ${MAX_DIAS} máx.`;
                } else {
                    badgeDias.className = 'badge bg-danger rounded-pill';
                    badgeDias.textContent = 'Intervalo inválido';
                }
            }
        }

        if (inputInicio && inputFin) {
            inputInicio.addEventListener('change', sincronizarLimites);
            inputFin.addEventListener('change', sincronizarLimites);
            sincronizarLimites();
        }

        document.querySelectorAll('.js-atajo-reporte').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (inputInicio && inputFin) {
                    inputInicio.value = btn.dataset.inicio;
                    inputFin.value = btn.dataset.fin;
                    sincronizarLimites();
                }
            });
        });

        if (formReporte && btnDescargar && txtDescargar) {
            formReporte.addEventListener('submit', function () {
                const original = txtDescargar.textContent;
                btnDescargar.disabled = true;
                txtDescargar.textContent = 'Generando PDF...';

                setTimeout(function () {
                    btnDescargar.disabled = false;
                    txtDescargar.textContent = original;
                }, 3000);
            });
        }

        @if($abrirModalReporte)
            const modalEl = document.getElementById('modalReporteIngresos');
            if (modalEl && typeof bootstrap !== 'undefined') {
                new bootstrap.Modal(modalEl).show();
            }
        @endif
    });
</script>
@endif

@endsection