@extends('layouts.app')

@section('titulo', 'Iniciar Sesión — ' . ($rolInfo['titulo'] ?? 'SGAE'))

@section('contenido')
<div class="container d-flex justify-content-center align-items-center" style="min-height: 85vh;">
    <div class="row w-100 align-items-center" style="max-width: 1000px;">

        <div class="col-md-6 mb-4 mb-md-0">
            <div class="card border-0 shadow-lg" style="background-color: #a3a7a6; border-radius: 25px;">
                <div class="card-body p-4 p-md-5 text-center">

                    <div class="bg-dark text-white py-3 px-3 mb-4" style="border-radius: 15px;">
                        <h5 class="mb-1 fw-bold">INICIO DE SESIÓN</h5>
                        <div class="small text-white-50 fw-semibold">
                            <i class="bi {{ $rolInfo['icono'] ?? 'bi-person-fill' }} me-1"></i>
                            ACCESO {{ $rolInfo['titulo'] ?? 'SGAE' }}
                        </div>
                    </div>

                    @if(session('error'))
                        <div class="alert alert-danger py-2 rounded-3 small fw-bold text-start">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            {{ session('error') }}
                        </div>
                    @endif

                    @if(session('status'))
                        <div class="alert alert-success py-2 rounded-3 small fw-bold text-start">
                            <i class="bi bi-check-circle-fill me-1"></i>
                            {{ session('status') }}
                        </div>
                    @endif

                    <form action="{{ route('login.post', ['rol' => $rolClave]) }}" method="POST">
                        @csrf
                        <input type="hidden" name="rol" value="{{ $rolClave }}">

                        <div class="mb-4 text-start">
                            <label for="username" class="fw-bold text-dark mb-1 ms-2" style="font-size: 0.9rem;">CORREO ELECTRÓNICO</label>
                            <input type="email"
                                   id="username"
                                   name="username"
                                   value="{{ old('username') }}"
                                   class="form-control form-control-lg border-0 shadow-sm"
                                   style="background-color: #d1d5d6; border-radius: 12px;"
                                   required
                                   autofocus>
                        </div>

                        <div class="mb-4 text-start">
                            <label for="password" class="fw-bold text-dark mb-1 ms-2" style="font-size: 0.9rem;">CONTRASEÑA</label>
                            <div class="position-relative">
                                <input type="password"
                                    id="password"
                                    name="password"
                                    class="form-control form-control-lg border-0 shadow-sm pe-5"
                                    style="background-color: #d1d5d6; border-radius: 12px;"
                                    required>
                                <button type="button"
                                        class="btn border-0 position-absolute top-50 end-0 translate-middle-y me-1 text-dark opacity-75 toggle-password"
                                        data-target="password"
                                        aria-label="Mostrar u ocultar contraseña"
                                        tabindex="-1">
                                    <i class="bi bi-eye-fill fs-5"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-dark btn-lg px-5 fw-bold mb-3 shadow" style="border-radius: 12px; background: linear-gradient(180deg, #4a4a5a, #1a1a1a);">
                            ACEPTAR
                        </button>
                    </form>

                    <div class="d-flex flex-column gap-2 pt-3 border-top border-secondary border-opacity-25">
                        <a href="{{ route('password.request', ['rol' => $rolClave]) }}"
                           class="text-dark fw-bold small text-decoration-none">
                            <i class="bi bi-key-fill me-1"></i> ¿Olvidaste tu contraseña?
                        </a>
                        <a href="{{ route('roles') }}" class="text-dark fw-semibold small text-decoration-none opacity-75">
                            <i class="bi bi-arrow-left me-1"></i> Cambiar de perfil
                        </a>
                    </div>

                </div>
            </div>
        </div>

        <div class="col-md-6 text-center text-white ps-md-5">
            <img src="{{ asset('img/logo-prepa5.png') }}" alt="Logo Prepa 5" class="img-fluid mb-4 shadow-lg rounded-circle" style="max-width: 320px; border: 5px solid #28a745;">

            <!-- Textos institucionales -->
            <h6 class="fw-bold mb-1" style="letter-spacing: 0.5px;">EDUCAR CON CONCIENCIA, DEMOCRACIA Y LIBERTAD</h6>
            <h6 class="fw-bold">CLAVE: 07EBH0019D</h6>
        </div>

    </div>
</div>
@endsection