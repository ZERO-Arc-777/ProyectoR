@extends('layouts.app')

@section('titulo', 'Restablecer Contraseña')

@section('contenido')
<div class="container d-flex justify-content-center align-items-center" style="min-height: 85vh;">
    <div class="row w-100 align-items-center" style="max-width: 1000px;">

        <div class="col-md-6 mb-4 mb-md-0">
            <div class="card border-0 shadow-lg" style="background-color: #a3a7a6; border-radius: 25px;">
                <div class="card-body p-4 p-md-5 text-center">

                    <div class="bg-dark text-white py-3 px-3 mb-4" style="border-radius: 15px;">
                        <h5 class="mb-1 fw-bold">NUEVA CONTRASEÑA</h5>
                        <div class="small text-white-50 fw-semibold">
                            <i class="bi bi-shield-lock-fill me-1"></i>
                            RESTABLECIMIENTO DE ACCESO
                        </div>
                    </div>

                    @if(!$enlaceValido)
                        <div class="alert alert-danger py-3 rounded-3 small fw-bold text-start mb-4">
                            <i class="bi bi-exclamation-octagon-fill me-1"></i>
                            {{ $motivoInvalido }}
                        </div>

                        <a href="{{ route('password.request') }}"
                           class="btn btn-dark btn-lg px-4 fw-bold shadow w-100 mb-3"
                           style="border-radius: 12px;">
                            Solicitar un nuevo enlace
                        </a>

                        <div class="pt-2">
                            <a href="{{ route('roles') }}" class="text-dark fw-semibold small text-decoration-none">
                                <i class="bi bi-arrow-left me-1"></i> Volver al inicio
                            </a>
                        </div>
                    @else
                        @if($errors->any())
                            <div class="alert alert-danger py-2 rounded-3 small fw-bold text-start mb-3">
                                <ul class="mb-0 ps-3">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form action="{{ route('password.update') }}" method="POST">
                            @csrf
                            <input type="hidden" name="token" value="{{ $token }}">
                            <input type="hidden" name="correo" value="{{ $correo }}">

                            <div class="mb-3 text-start">
                                <label class="fw-bold text-dark mb-1 ms-2" style="font-size: 0.85rem;">CUENTA</label>
                                <input type="email"
                                       value="{{ $correo }}"
                                       class="form-control border-0 shadow-sm fw-semibold text-muted"
                                       style="background-color: #e2e5e6; border-radius: 12px;"
                                       readonly>
                            </div>

                            <div class="mb-3 text-start">
                                <label for="password" class="fw-bold text-dark mb-1 ms-2" style="font-size: 0.9rem;">NUEVA CONTRASEÑA</label>
                                <input type="password"
                                       id="password"
                                       name="password"
                                       minlength="8"
                                       maxlength="72"
                                       placeholder="Mínimo 8 caracteres"
                                       class="form-control form-control-lg border-0 shadow-sm"
                                       style="background-color: #d1d5d6; border-radius: 12px;"
                                       required
                                       autofocus>
                            </div>

                            <div class="mb-4 text-start">
                                <label for="password_confirmation" class="fw-bold text-dark mb-1 ms-2" style="font-size: 0.9rem;">CONFIRMAR CONTRASEÑA</label>
                                <input type="password"
                                       id="password_confirmation"
                                       name="password_confirmation"
                                       minlength="8"
                                       maxlength="72"
                                       placeholder="Repite tu nueva contraseña"
                                       class="form-control form-control-lg border-0 shadow-sm"
                                       style="background-color: #d1d5d6; border-radius: 12px;"
                                       required>
                            </div>

                            <button type="submit"
                                    class="btn btn-lg px-4 fw-bold text-white mb-3 shadow w-100"
                                    style="border-radius: 12px; background-color: #198754;">
                                <i class="bi bi-check-circle-fill me-2"></i>GUARDAR CONTRASEÑA
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-6 text-center text-white ps-md-5">
            <img src="{{ asset('img/logo-prepa5.png') }}" alt="Logo Prepa 5" class="img-fluid mb-4 shadow-lg rounded-circle" style="max-width: 320px; border: 5px solid #28a745;">

            <h6 class="fw-bold mb-1" style="letter-spacing: 0.5px;">EDUCAR CON CONCIENCIA, DEMOCRACIA Y LIBERTAD</h6>
            <h6 class="fw-bold">CLAVE: 07EBH0019D</h6>
        </div>

    </div>
</div>
@endsection