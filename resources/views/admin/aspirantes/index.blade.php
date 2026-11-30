@extends('layouts.app')

@section('titulo', 'Gestión de Aspirantes')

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
        font-size: .9rem;
        padding: 8px 16px 8px 40px;
        color: #8a939b;
        text-decoration: none;
        display: block;
        transition: color .2s;
    }

    .admin-nav-sub:hover {
        color: #ffffff;
    }

    .admin-nav i {
        font-size: 1.15rem;
    }

    .admin-logout {
        color: #ffb3b9;
    }

    .admin-logout:hover {
        color: #ffffff;
        background: rgba(220, 53, 69, .22);
    }

    .aspirantes-toolbar {
        display: flex;
        flex-wrap: nowrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        overflow-x: auto;
        padding-bottom: 4px;
    }

    .aspirantes-toolbar::-webkit-scrollbar {
        height: 4px;
    }

    .aspirantes-filtros {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-shrink: 0;
    }

    .aspirantes-buscador {
        display: flex;
        align-items: center;
        gap: 6px;
        min-width: 240px;
        max-width: 310px;
        flex-shrink: 0;
    }

    .fila-alerta-edad {
        background-color: rgba(255, 193, 7, 0.08);
    }

    .ficha-dato-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #6c757d;
        margin-bottom: 2px;
    }

    .ficha-dato-valor {
        font-size: 0.92rem;
        font-weight: 600;
        color: #212529;
        word-break: break-word;
    }

    .ficha-box {
        background-color: #f8f9fa;
        border: 1px solid #e9ecef;
        border-radius: 12px;
        padding: 14px 16px;
    }
</style>

<div class="container-fluid admin-panel">
    <div class="row min-vh-100">

        {{-- BARRA LATERAL --}}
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

                <a href="{{ route('admin.aspirantes') }}" class="admin-nav active" aria-current="page">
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

                <div class="mt-2 mb-1 ps-3 text-white-50 small fw-bold" style="letter-spacing: .5px;">
                    REVISIONES
                </div>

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

            {{-- ENCABEZADO + INTERRUPTOR DE CONVOCATORIA --}}
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h2 class="fw-bold text-dark mb-1">Gestión de Aspirantes</h2>
                    <p class="text-muted mb-0 small">
                        Consulta fichas, valida comprobantes de pago y da de alta a los nuevos alumnos.
                    </p>
                </div>

                <form action="{{ route('admin.aspirantes.convocatoria') }}" method="POST" class="m-0">
                    @csrf
                    @if($convocatoria === 'ABIERTA')
                        <button type="submit"
                                class="btn btn-dark rounded-pill px-3 fw-semibold btn-sm d-inline-flex align-items-center gap-2 shadow-sm">
                            <span class="badge bg-success rounded-pill">ABIERTA</span>
                            <span>Cerrar convocatoria</span>
                        </button>
                    @else
                        <button type="submit"
                                class="btn btn-success rounded-pill px-3 fw-semibold btn-sm d-inline-flex align-items-center gap-2 shadow-sm">
                            <span class="badge bg-dark rounded-pill">CERRADA</span>
                            <span>Abrir convocatoria</span>
                        </button>
                    @endif
                </form>
            </div>

            {{-- CREDENCIALES GENERADAS (SE MUESTRA UNA SOLA VEZ AL INSCRIBIR) --}}
            @if(session('credenciales_creadas'))
                @php $cred = session('credenciales_creadas'); @endphp
                <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
                    <div class="card-header bg-dark text-white py-2 px-4 d-flex justify-content-between align-items-center">
                        <span class="fw-bold small">
                            <i class="bi bi-key-fill text-warning me-2"></i>
                            CREDENCIALES DE PRIMER ACCESO — {{ $cred['folio'] }}
                        </span>
                        <button type="button"
                                class="btn btn-sm btn-success fw-bold rounded-pill px-3"
                                id="btnCopiarCredenciales"
                                data-texto="Alumno: {{ $cred['nombre'] }} | Matrícula: {{ $cred['matricula'] }} ({{ $cred['semestre'] }}° {{ $cred['grupo'] }}) | Correo: {{ $cred['correo'] }} | Contraseña temporal: {{ $cred['contrasena'] }}">
                            <i class="bi bi-clipboard me-1"></i> Copiar datos
                        </button>
                    </div>
                    <div class="card-body bg-white p-3 px-4">
                        <div class="row g-2 align-items-center small">
                            <div class="col-12 col-md-4">
                                <span class="text-muted">Alumno:</span>
                                <strong class="text-dark d-block">{{ $cred['nombre'] }}</strong>
                            </div>
                            <div class="col-6 col-md-2">
                                <span class="text-muted">Matrícula / Grupo:</span>
                                <strong class="text-dark d-block">{{ $cred['matricula'] }} ({{ $cred['semestre'] }}° {{ $cred['grupo'] }})</strong>
                            </div>
                            <div class="col-6 col-md-3">
                                <span class="text-muted">Correo de acceso:</span>
                                <strong class="text-dark d-block">{{ $cred['correo'] }}</strong>
                            </div>
                            <div class="col-12 col-md-3">
                                <span class="text-muted">Contraseña temporal:</span>
                                <span class="badge bg-success fs-6 px-3 py-1 d-inline-block mt-1">{{ $cred['contrasena'] }}</span>
                            </div>
                        </div>
                        <small class="text-muted d-block mt-2">
                            <i class="bi bi-shield-exclamation me-1"></i>
                            Entrega estos datos al estudiante; por seguridad la contraseña no volverá a mostrarse al recargar la página.
                        </small>
                    </div>
                </div>
            @endif

            {{-- ALERTA DE ÉXITO --}}
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show border-0 rounded-4 shadow-sm mb-4" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            @endif

            {{-- ERRORES DE VALIDACIÓN --}}
            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show border-0 rounded-4 shadow-sm mb-4" role="alert">
                    <div class="fw-bold mb-1">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>No se pudo completar la acción:
                    </div>
                    <ul class="mb-0 ps-4 small">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            @endif

            {{-- NOTIFICACIÓN DESTACADA: ASPIRANTES MAYORES DE 20 AÑOS --}}
            @if($contadores['alertas_pendientes'] > 0)
                <div class="alert alert-warning border-0 rounded-4 shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 text-dark">
                    <div>
                        <i class="bi bi-exclamation-octagon-fill text-danger me-2 fs-5"></i>
                        <strong>Notificación de edad:</strong>
                        Hay <strong>{{ $contadores['alertas_pendientes'] }}</strong> aspirante(s) que superaron los <strong>20 años</strong> al llenar su formulario pendientes de revisión.
                    </div>
                    <a href="{{ route('admin.aspirantes', ['estado' => 'ALERTA_20']) }}"
                       class="btn btn-sm btn-dark rounded-pill px-3 fw-semibold">
                        <i class="bi bi-funnel-fill me-1"></i> Ver mayores de 20 años
                    </a>
                </div>
            @endif

            {{-- TARJETA PRINCIPAL DE TABLA --}}
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">

                {{-- BARRA COMPACTA DE UNA SOLA LÍNEA: FILTROS + BUSCADOR --}}
                <div class="card-header bg-white border-bottom p-3">
                    <div class="aspirantes-toolbar">
                        <div class="aspirantes-filtros">
                            <a href="{{ route('admin.aspirantes', ['buscar' => $buscar ?: null]) }}"
                               class="btn btn-sm rounded-pill fw-semibold {{ $estado === 'TODOS' ? 'btn-dark' : 'btn-outline-secondary' }}">
                                Todos ({{ $contadores['todos'] }})
                            </a>

                            <a href="{{ route('admin.aspirantes', ['estado' => 'COMPROBANTE_SUBIDO', 'buscar' => $buscar ?: null]) }}"
                               class="btn btn-sm rounded-pill fw-semibold {{ $estado === 'COMPROBANTE_SUBIDO' ? 'btn-dark' : 'btn-outline-secondary' }}">
                                Por validar
                                <span class="badge {{ $contadores['comprobante_subido'] > 0 ? 'bg-warning text-dark' : 'bg-secondary' }} ms-1">
                                    {{ $contadores['comprobante_subido'] }}
                                </span>
                            </a>

                            <a href="{{ route('admin.aspirantes', ['estado' => 'ESPERANDO_PAGO', 'buscar' => $buscar ?: null]) }}"
                               class="btn btn-sm rounded-pill fw-semibold {{ $estado === 'ESPERANDO_PAGO' ? 'btn-dark' : 'btn-outline-secondary' }}">
                                Sin pago ({{ $contadores['esperando_pago'] }})
                            </a>

                            <a href="{{ route('admin.aspirantes', ['estado' => 'COMPROBANTE_RECHAZADO', 'buscar' => $buscar ?: null]) }}"
                               class="btn btn-sm rounded-pill fw-semibold {{ $estado === 'COMPROBANTE_RECHAZADO' ? 'btn-dark' : 'btn-outline-secondary' }}">
                                Rechazados ({{ $contadores['comprobante_rechazado'] }})
                            </a>

                            <a href="{{ route('admin.aspirantes', ['estado' => 'INSCRITO', 'buscar' => $buscar ?: null]) }}"
                               class="btn btn-sm rounded-pill fw-semibold {{ $estado === 'INSCRITO' ? 'btn-dark' : 'btn-outline-secondary' }}">
                                Inscritos ({{ $contadores['inscrito'] }})
                            </a>

                            <a href="{{ route('admin.aspirantes', ['estado' => 'ALERTA_20', 'buscar' => $buscar ?: null]) }}"
                               class="btn btn-sm rounded-pill fw-semibold {{ $estado === 'ALERTA_20' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' }}">
                                &gt;20 años ({{ $contadores['alertas_total'] }})
                            </a>
                        </div>

                        <form action="{{ route('admin.aspirantes') }}" method="GET" class="aspirantes-buscador m-0">
                            @if($estado !== 'TODOS')
                                <input type="hidden" name="estado" value="{{ $estado }}">
                            @endif
                            <input type="text"
                                   name="buscar"
                                   value="{{ $buscar }}"
                                   class="form-control form-control-sm rounded-pill"
                                   placeholder="Buscar folio, nombre, CURP...">
                            <button type="submit" class="btn btn-sm btn-dark rounded-pill px-3 fw-semibold">
                                <i class="bi bi-search"></i>
                            </button>
                            @if($buscar !== '')
                                <a href="{{ route('admin.aspirantes', ['estado' => $estado !== 'TODOS' ? $estado : null]) }}"
                                   class="btn btn-sm btn-outline-secondary rounded-pill"
                                   title="Limpiar búsqueda">
                                    <i class="bi bi-x-lg"></i>
                                </a>
                            @endif
                        </form>
                    </div>
                </div>

                {{-- TABLA LIMPIA DE 5 COLUMNAS --}}
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light text-uppercase text-muted">
                            <tr>
                                <th class="ps-4">Folio</th>
                                <th>Aspirante</th>
                                <th>Ingreso</th>
                                <th class="text-center">Estado / Pago</th>
                                <th class="text-end pe-4">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($aspirantes as $asp)
                                @php
                                    $badgeEstado = match ($asp->estado) {
                                        \App\Models\Aspirante::ESTADO_COMPROBANTE_SUBIDO    => 'bg-info text-dark',
                                        \App\Models\Aspirante::ESTADO_ESPERANDO_PAGO        => 'bg-warning text-dark',
                                        \App\Models\Aspirante::ESTADO_COMPROBANTE_RECHAZADO => 'bg-danger',
                                        \App\Models\Aspirante::ESTADO_INSCRITO              => 'bg-success',
                                        default                                             => 'bg-dark',
                                    };

                                    $payload = [
                                        'folio'             => $asp->folio,
                                        'fecha_registro'    => $asp->fecha_registro?->format('d/m/Y') ?? 'N/D',
                                        'periodo'           => $asp->periodo ?? 'N/D',
                                        'nombre_completo'   => $asp->nombre_completo,
                                        'curp'              => $asp->curp,
                                        'fecha_nacimiento'  => $asp->fecha_nacimiento?->format('d/m/Y') ?? 'N/D',
                                        'edad_registro'     => $asp->edad_registro,
                                        'alerta_mayor_20'   => $asp->alerta_mayor_20,
                                        'correo'            => $asp->correo,
                                        'telefono'          => $asp->telefono,
                                        'domicilio'         => $asp->domicilio,
                                        'tipo_ingreso_txt'  => $asp->tipo_ingreso === 'NUEVO_INGRESO' ? 'Nuevo ingreso' : 'Traslado / Equivalencia',
                                        'semestre_aspirado' => $asp->semestre_aspirado,
                                        'tutor_nombre'      => $asp->tutor_nombre,
                                        'tutor_telefono'    => $asp->tutor_telefono,
                                        'tutor_parentesco'  => $asp->tutor_parentesco,
                                        'estado'            => $asp->estado,
                                        'estado_etiqueta'   => $asp->etiquetaEstado(),
                                        'observacion_admin' => $asp->observacion_admin,
                                        'matricula'         => $asp->alumno?->matricula,
                                        'grupo_asignado'    => $asp->alumno ? ($asp->alumno->semestre . '° ' . $asp->alumno->grupo) : null,
                                        'url_seguimiento'   => route('aspirante.seguimiento', $asp->token_acceso),
                                        'url_comprobante'   => $asp->comprobante_ruta ? route('admin.aspirantes.comprobante', $asp->id_aspirante) : null,
                                        'url_inscribir'     => route('admin.aspirantes.inscribir', $asp->id_aspirante),
                                        'url_rechazar'      => route('admin.aspirantes.rechazar', $asp->id_aspirante),
                                        'url_destroy'       => route('admin.aspirantes.destroy', $asp->id_aspirante),
                                    ];
                                @endphp

                                <tr class="{{ ($asp->alerta_mayor_20 && !$asp->alerta_revisada) ? 'fila-alerta-edad' : '' }}">
                                    <td class="ps-4 py-3">
                                        <div class="fw-bold text-dark">{{ $asp->folio }}</div>
                                        <div class="text-muted" style="font-size: 0.76rem;">
                                            {{ $asp->fecha_registro?->format('d/m/Y') }}
                                        </div>
                                    </td>

                                    <td class="py-3">
                                        <div class="fw-bold text-dark d-flex flex-wrap align-items-center gap-2">
                                            <span>{{ $asp->nombre_por_apellidos }}</span>
                                            @if($asp->alerta_mayor_20)
                                                <span class="badge {{ $asp->alerta_revisada ? 'bg-secondary' : 'bg-danger' }} rounded-pill"
                                                      title="Superó los 20 años al llenar el formulario">
                                                    {{ $asp->edad_registro }} años (&gt;20)
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="py-3">
                                        <span class="badge bg-dark rounded-pill">
                                            {{ $asp->semestre_aspirado }}° Semestre
                                        </span>
                                        @if($asp->tipo_ingreso === 'TRASLADO')
                                            <span class="badge bg-light text-dark border rounded-pill ms-1">Traslado</span>
                                        @endif
                                    </td>

                                    <td class="text-center py-3">
                                        <span class="badge rounded-pill px-3 py-1 {{ $badgeEstado }}">
                                            {{ $asp->etiquetaEstado() }}
                                        </span>

                                        @if($asp->estado === \App\Models\Aspirante::ESTADO_INSCRITO && $asp->alumno)
                                            <div class="mt-1 fw-bold text-success" style="font-size: 0.76rem;">
                                                Mat. {{ $asp->alumno->matricula }} &middot; {{ $asp->alumno->semestre }}° {{ $asp->alumno->grupo }}
                                            </div>
                                        @elseif($asp->estado === \App\Models\Aspirante::ESTADO_COMPROBANTE_SUBIDO && $asp->comprobante_ruta)
                                            <div class="mt-1">
                                                <a href="{{ route('admin.aspirantes.comprobante', $asp->id_aspirante) }}"
                                                   target="_blank"
                                                   class="btn btn-sm btn-outline-dark py-0 px-2 rounded-pill fw-semibold"
                                                   style="font-size: 0.74rem;">
                                                    <i class="bi bi-file-earmark-check me-1"></i>Ver comprobante
                                                </a>
                                            </div>
                                        @endif
                                    </td>

                                    <td class="text-end pe-4 py-3">
                                        <div class="d-inline-flex flex-wrap justify-content-end gap-1">

                                            {{-- MARCAR ALERTA >20 COMO REVISADA --}}
                                            @if($asp->alerta_mayor_20 && !$asp->alerta_revisada)
                                                <form action="{{ route('admin.aspirantes.alerta.revisada', $asp->id_aspirante) }}"
                                                      method="POST"
                                                      class="m-0">
                                                    @csrf
                                                    <button type="submit"
                                                            class="btn btn-sm btn-warning text-dark fw-semibold rounded-pill"
                                                            title="Marcar alerta de mayor de 20 años como revisada">
                                                        <i class="bi bi-bell-slash-fill"></i>
                                                    </button>
                                                </form>
                                            @endif

                                            {{-- VER FICHA (SOLO LECTURA) --}}
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-dark rounded-pill px-3 fw-semibold btn-ver-ficha"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalVerFicha"
                                                    data-aspirante='@json($payload)'>
                                                <i class="bi bi-eye-fill me-1"></i>Ver ficha
                                            </button>

                                            {{-- SOLO CUANDO YA SUBIÓ COMPROBANTE (POR VALIDAR) --}}
                                            @if($asp->estado === \App\Models\Aspirante::ESTADO_COMPROBANTE_SUBIDO)
                                                <button type="button"
                                                        class="btn btn-sm btn-success fw-semibold rounded-pill px-3 btn-inscribir-aspirante"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#modalInscribirAspirante"
                                                        data-aspirante='@json($payload)'>
                                                    <i class="bi bi-person-check-fill me-1"></i>Inscribir
                                                </button>

                                                <button type="button"
                                                        class="btn btn-sm btn-outline-danger rounded-pill btn-rechazar-comprobante"
                                                        title="Rechazar comprobante con motivo"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#modalRechazarComprobante"
                                                        data-aspirante='@json($payload)'>
                                                    <i class="bi bi-x-circle"></i>
                                                </button>
                                            @endif

                                            {{-- ELIMINAR (SOLO SI NO ESTÁ INSCRITO) --}}
                                            @if($asp->estado !== \App\Models\Aspirante::ESTADO_INSCRITO)
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-danger rounded-pill btn-eliminar-aspirante"
                                                        title="Eliminar solicitud"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#modalEliminarAspirante"
                                                        data-aspirante='@json($payload)'>
                                                    <i class="bi bi-trash-fill"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                                        No se encontraron solicitudes de aspirantes con los filtros actuales.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($aspirantes->hasPages())
                    <div class="card-footer bg-white border-top py-3 px-4">
                        {{ $aspirantes->links() }}
                    </div>
                @endif
            </div>

        </main>
    </div>
</div>

{{-- ====================================================== --}}
{{-- MODAL 1: VER FICHA DEL ASPIRANTE (100% SOLO LECTURA)   --}}
{{-- ====================================================== --}}
<div class="modal fade" id="modalVerFicha" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content text-dark border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white">
                <h6 class="modal-title fw-bold">
                    <i class="bi bi-person-vcard-fill me-2"></i>
                    Ficha de Aspirante: <span id="verFolioTitulo"></span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body p-4">
                {{-- ALERTA > 20 AÑOS --}}
                <div id="verAlertaEdad" class="alert alert-warning border-0 rounded-3 small py-2 mb-3 text-dark d-none">
                    <i class="bi bi-exclamation-octagon-fill text-danger me-1"></i>
                    <strong>Notificación de edad:</strong> Superó los 20 años al registrarse (<span id="verEdadAlerta" class="fw-bold"></span> años).
                </div>

                {{-- SECCIÓN 1: ASPIRANTE --}}
                <div class="ficha-box mb-3">
                    <div class="fw-bold text-dark small text-uppercase mb-3 border-bottom pb-2">
                        <i class="bi bi-person-fill text-success me-1"></i> Datos del Aspirante
                    </div>

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <div class="ficha-dato-label">Nombre completo</div>
                            <div class="ficha-dato-valor" id="verNombre"></div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="ficha-dato-label">CURP</div>
                            <div class="ficha-dato-valor" id="verCurp"></div>
                        </div>
                        <div class="col-6 col-md-4">
                            <div class="ficha-dato-label">Fecha de nacimiento</div>
                            <div class="ficha-dato-valor" id="verFechaNac"></div>
                        </div>
                        <div class="col-6 col-md-4">
                            <div class="ficha-dato-label">Edad al registro</div>
                            <div class="ficha-dato-valor" id="verEdad"></div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="ficha-dato-label">Teléfono</div>
                            <div class="ficha-dato-valor" id="verTelefono"></div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="ficha-dato-label">Correo electrónico</div>
                            <div class="ficha-dato-valor" id="verCorreo"></div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="ficha-dato-label">Tipo de ingreso / Semestre</div>
                            <div class="ficha-dato-valor" id="verIngreso"></div>
                        </div>
                        <div class="col-12">
                            <div class="ficha-dato-label">Domicilio</div>
                            <div class="ficha-dato-valor" id="verDomicilio"></div>
                        </div>
                    </div>
                </div>

                {{-- SECCIÓN 2: TUTOR --}}
                <div class="ficha-box mb-3">
                    <div class="fw-bold text-dark small text-uppercase mb-3 border-bottom pb-2">
                        <i class="bi bi-people-fill text-success me-1"></i> Datos del Tutor
                    </div>

                    <div class="row g-3">
                        <div class="col-12 col-md-5">
                            <div class="ficha-dato-label">Nombre del tutor</div>
                            <div class="ficha-dato-valor" id="verTutorNombre"></div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="ficha-dato-label">Parentesco</div>
                            <div class="ficha-dato-valor" id="verTutorParentesco"></div>
                        </div>
                        <div class="col-6 col-md-4">
                            <div class="ficha-dato-label">Teléfono del tutor</div>
                            <div class="ficha-dato-valor" id="verTutorTelefono"></div>
                        </div>
                    </div>
                </div>

                {{-- SECCIÓN 3: ESTADO Y REGISTRO --}}
                <div class="ficha-box">
                    <div class="row g-3 align-items-center">
                        <div class="col-6 col-md-4">
                            <div class="ficha-dato-label">Fecha de registro</div>
                            <div class="ficha-dato-valor" id="verFechaReg"></div>
                        </div>
                        <div class="col-6 col-md-4">
                            <div class="ficha-dato-label">Periodo registrado</div>
                            <div class="ficha-dato-valor" id="verPeriodo"></div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="ficha-dato-label">Estado actual</div>
                            <div class="ficha-dato-valor" id="verEstado"></div>
                        </div>
                        <div class="col-12 d-none" id="verBloqueObservacion">
                            <div class="ficha-dato-label text-danger">Última observación de rechazo</div>
                            <div class="ficha-dato-valor text-danger" id="verObservacion"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer border-0 bg-light d-flex justify-content-between">
                <a href="#" id="verBtnComprobante" target="_blank" class="btn btn-sm btn-outline-dark rounded-pill px-3 fw-semibold d-none">
                    <i class="bi bi-file-earmark-check me-1"></i> Ver comprobante subido
                </a>
                <button type="button" class="btn btn-dark rounded-pill px-4 fw-semibold ms-auto" data-bs-dismiss="modal">
                    Cerrar
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ====================================================== --}}
{{-- MODAL 2: VALIDAR COMPROBANTE E INSCRIBIR ALUMNO        --}}
{{-- ====================================================== --}}
<div class="modal fade" id="modalInscribirAspirante" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-dark border-0 shadow-lg rounded-4 overflow-hidden">
            <form method="POST" id="formInscribirAspirante" action="">
                @csrf

                <div class="modal-header bg-dark text-white">
                    <h6 class="modal-title fw-bold">
                        <i class="bi bi-person-check-fill text-success me-2"></i>
                        Validar Pago e Inscribir Alumno
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="ficha-box mb-3 d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-bold text-dark" id="insNombre"></div>
                            <div class="small text-muted">
                                Folio: <strong id="insFolio"></strong> &middot; CURP: <strong id="insCurp"></strong>
                            </div>
                        </div>
                        <a href="#" id="insBtnVerComprobante" target="_blank" class="btn btn-sm btn-outline-dark rounded-pill fw-semibold flex-shrink-0">
                            <i class="bi bi-file-earmark-check me-1"></i> Comprobante
                        </a>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12">
                            <label for="insMatricula" class="form-label fw-bold small text-dark">
                                Matrícula asignada <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   name="matricula"
                                   id="insMatricula"
                                   class="form-control fw-bold text-uppercase"
                                   maxlength="30"
                                   placeholder="Ej. 2026001"
                                   required>
                        </div>

                        <div class="col-6">
                            <label for="insSemestre" class="form-label fw-bold small text-dark">
                                Semestre <span class="text-danger">*</span>
                            </label>
                            <select name="semestre" id="insSemestre" class="form-select fw-bold" required>
                                @for($s = 1; $s <= 6; $s++)
                                    <option value="{{ $s }}">{{ $s }}° Semestre</option>
                                @endfor
                            </select>
                        </div>

                        <div class="col-6">
                            <label for="insGrupo" class="form-label fw-bold small text-dark">
                                Grupo <span class="text-danger">*</span>
                            </label>
                            <select name="grupo" id="insGrupo" class="form-select fw-bold" required>
                                <option value="A">Grupo A</option>
                                <option value="B">Grupo B</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="insCorreo" class="form-label fw-bold small text-dark">
                                Correo para la cuenta de Alumno <span class="text-danger">*</span>
                            </label>
                            <input type="email"
                                   name="correo"
                                   id="insCorreo"
                                   class="form-control"
                                   maxlength="100"
                                   required>
                        </div>
                    </div>

                    <div class="alert alert-light border small text-muted mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        Se creará su cuenta en <strong>Usuarios</strong> con contraseña temporal y su expediente activo en <strong>Alumnos</strong>.
                    </div>
                </div>

                <div class="modal-footer border-0 bg-light">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-success fw-bold rounded-pill px-4">
                        <i class="bi bi-check-circle-fill me-1"></i> Confirmar e Inscribir
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ====================================================== --}}
{{-- MODAL 3: RECHAZAR COMPROBANTE                          --}}
{{-- ====================================================== --}}
<div class="modal fade" id="modalRechazarComprobante" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-dark border-0 shadow-lg rounded-4 overflow-hidden">
            <form method="POST" id="formRechazarComprobante" action="">
                @csrf

                <div class="modal-header bg-dark text-white">
                    <h6 class="modal-title fw-bold">
                        <i class="bi bi-x-circle-fill text-danger me-2"></i>
                        Rechazar Comprobante de Pago
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body p-4">
                    <p class="small mb-2 text-dark">
                        Aspirante: <strong id="recNombre"></strong> (<span id="recFolio"></span>)
                    </p>
                    <label for="recObservacion" class="form-label fw-bold small text-dark">
                        Motivo del rechazo <span class="text-danger">*</span>
                    </label>
                    <textarea name="observacion_admin"
                              id="recObservacion"
                              rows="3"
                              class="form-control"
                              placeholder="Ej. La imagen está borrosa o el monto no coincide con la cuota vigente."
                              required></textarea>
                    <div class="form-text">Este mensaje le aparecerá al aspirante para que vuelva a subir un comprobante válido.</div>
                </div>

                <div class="modal-footer border-0 bg-light">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-danger fw-bold rounded-pill px-4">
                        Rechazar Comprobante
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ====================================================== --}}
{{-- MODAL 4: ELIMINAR SOLICITUD                            --}}
{{-- ====================================================== --}}
<div class="modal fade" id="modalEliminarAspirante" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-dark border-0 shadow-lg rounded-4 overflow-hidden">
            <form method="POST" id="formEliminarAspirante" action="">
                @csrf
                @method('DELETE')

                <div class="modal-header bg-dark text-white">
                    <h6 class="modal-title fw-bold">
                        <i class="bi bi-trash-fill text-danger me-2"></i>
                        Eliminar Solicitud
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body p-4">
                    <p class="small text-dark mb-0">
                        Se eliminará permanentemente la solicitud <strong id="delFolio"></strong> de <strong id="delNombre"></strong> junto con cualquier comprobante adjunto. Esta acción no se puede deshacer.
                    </p>
                </div>

                <div class="modal-footer border-0 bg-light">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-danger fw-bold rounded-pill px-4">
                        Eliminar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Copiar credenciales generadas
        const btnCopiarCred = document.getElementById('btnCopiarCredenciales');
        if (btnCopiarCred) {
            btnCopiarCred.addEventListener('click', function () {
                const texto = this.dataset.texto || '';
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(texto);
                }
                this.innerHTML = '<i class="bi bi-check2 me-1"></i> Copiado';
                setTimeout(() => {
                    this.innerHTML = '<i class="bi bi-clipboard me-1"></i> Copiar datos';
                }, 2500);
            });
        }

        // Modal 1: Ver Ficha (Solo lectura)
        document.querySelectorAll('.btn-ver-ficha').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const data = JSON.parse(this.dataset.aspirante);

                document.getElementById('verFolioTitulo').textContent = data.folio;
                document.getElementById('verNombre').textContent = data.nombre_completo;
                document.getElementById('verCurp').textContent = data.curp;
                document.getElementById('verFechaNac').textContent = data.fecha_nacimiento;
                document.getElementById('verEdad').textContent = data.edad_registro !== null ? (data.edad_registro + ' años') : 'N/D';
                document.getElementById('verTelefono').textContent = data.telefono || 'N/D';
                document.getElementById('verCorreo').textContent = data.correo || 'N/D';
                document.getElementById('verIngreso').textContent = data.tipo_ingreso_txt + ' (' + data.semestre_aspirado + '° semestre)';
                document.getElementById('verDomicilio').textContent = data.domicilio || 'N/D';
                document.getElementById('verTutorNombre').textContent = data.tutor_nombre || 'N/D';
                document.getElementById('verTutorParentesco').textContent = data.tutor_parentesco || 'N/D';
                document.getElementById('verTutorTelefono').textContent = data.tutor_telefono || 'N/D';
                document.getElementById('verFechaReg').textContent = data.fecha_registro;
                document.getElementById('verPeriodo').textContent = data.periodo;

                let estadoTxt = data.estado_etiqueta;
                if (data.matricula) {
                    estadoTxt += ' · Mat. ' + data.matricula + ' (' + data.grupo_asignado + ')';
                }
                document.getElementById('verEstado').textContent = estadoTxt;

                const alertaEdad = document.getElementById('verAlertaEdad');
                if (data.alerta_mayor_20) {
                    document.getElementById('verEdadAlerta').textContent = data.edad_registro;
                    alertaEdad.classList.remove('d-none');
                } else {
                    alertaEdad.classList.add('d-none');
                }

                const bloqueObs = document.getElementById('verBloqueObservacion');
                if (data.observacion_admin) {
                    document.getElementById('verObservacion').textContent = data.observacion_admin;
                    bloqueObs.classList.remove('d-none');
                } else {
                    bloqueObs.classList.add('d-none');
                }

                const btnComp = document.getElementById('verBtnComprobante');
                if (data.url_comprobante) {
                    btnComp.href = data.url_comprobante;
                    btnComp.dataset.sgaeHref = data.url_comprobante;
                    btnComp.classList.remove('d-none');
                } else {
                    btnComp.classList.add('d-none');
                }
            });
        });

        // Modal 2: Validar Pago e Inscribir
        document.querySelectorAll('.btn-inscribir-aspirante').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const data = JSON.parse(this.dataset.aspirante);
                document.getElementById('formInscribirAspirante').action = data.url_inscribir;
                document.getElementById('insNombre').textContent = data.nombre_completo;
                document.getElementById('insFolio').textContent = data.folio;
                document.getElementById('insCurp').textContent = data.curp;
                document.getElementById('insMatricula').value = '';
                document.getElementById('insSemestre').value = String(data.semestre_aspirado);
                document.getElementById('insGrupo').value = 'A';
                document.getElementById('insCorreo').value = data.correo;

                const btnComp = document.getElementById('insBtnVerComprobante');
                if (data.url_comprobante) {
                    btnComp.href = data.url_comprobante;
                    btnComp.dataset.sgaeHref = data.url_comprobante;
                    btnComp.classList.remove('d-none');
                } else {
                    btnComp.classList.add('d-none');
                }
            });
        });

        // Modal 3: Rechazar Comprobante
        document.querySelectorAll('.btn-rechazar-comprobante').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const data = JSON.parse(this.dataset.aspirante);
                document.getElementById('formRechazarComprobante').action = data.url_rechazar;
                document.getElementById('recNombre').textContent = data.nombre_completo;
                document.getElementById('recFolio').textContent = data.folio;
                document.getElementById('recObservacion').value = '';
            });
        });

        // Modal 4: Eliminar Solicitud
        document.querySelectorAll('.btn-eliminar-aspirante').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const data = JSON.parse(this.dataset.aspirante);
                document.getElementById('formEliminarAspirante').action = data.url_destroy;
                document.getElementById('delNombre').textContent = data.nombre_completo;
                document.getElementById('delFolio').textContent = data.folio;
            });
        });
    });
</script>

@endsection