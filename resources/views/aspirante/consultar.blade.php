@extends('layouts.app')

@section('titulo', 'Consultar Estatus de Aspirante')

@section('contenido')

<div class="container py-5">
    <div class="mx-auto" style="max-width: 540px;">

        <div class="mb-3">
            <a href="{{ route('aspirante.portal') }}" class="btn btn-sm btn-outline-light rounded-pill px-3 fw-semibold">
                <i class="bi bi-arrow-left me-1"></i> Volver al Portal de Aspirantes
            </a>
        </div>

        <div class="card border-0 shadow-lg rounded-4 overflow-hidden bg-white text-dark">
            <div class="card-header bg-dark text-white p-4">
                <h5 class="fw-bold mb-1">
                    <i class="bi bi-search text-success me-2"></i>
                    Consultar Estatus / Subir Comprobante
                </h5>
                <p class="text-white-50 small mb-0">
                    Ingresa el Folio y la CURP que aparecen en tu Ficha de Pre-registro.
                </p>
            </div>

            <div class="card-body p-4">

                @if($errors->any())
                    <div class="alert alert-danger border-0 rounded-3 small fw-semibold mb-4">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('aspirante.consultar.buscar') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label for="folio" class="form-label fw-bold small">
                            Folio de Aspirante <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               id="folio"
                               name="folio"
                               class="form-control text-uppercase fw-bold"
                               value="{{ old('folio') }}"
                               placeholder="Ej. ASP-2026-0001"
                               required>
                    </div>

                    <div class="mb-4">
                        <label for="curp" class="form-label fw-bold small">
                            CURP (18 caracteres) <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               id="curp"
                               name="curp"
                               class="form-control text-uppercase fw-bold"
                               value="{{ old('curp') }}"
                               maxlength="18"
                               minlength="18"
                               placeholder="Tu CURP registrada"
                               required>
                    </div>

                    <button type="submit" class="btn btn-dark fw-bold w-100 rounded-pill py-2">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Entrar a mi Seguimiento
                    </button>
                </form>

                <hr class="my-4">

                <p class="small text-muted mb-0 text-center">
                    ¿Perdiste tu folio? Acude a Control Escolar con tu nombre completo o CURP para recuperarlo.
                </p>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        ['folio', 'curp'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', function () {
                    this.value = this.value.toUpperCase().replace(/\s+/g, '');
                });
            }
        });
    });
</script>
@endsection