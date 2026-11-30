@extends('layouts.app')

@section('titulo', 'Recuperar Contraseña')

@section('contenido')
<div class="container d-flex justify-content-center align-items-center" style="min-height: 85vh;">
    <div class="row w-100 align-items-center" style="max-width: 1000px;">

        <div class="col-md-6 mb-4 mb-md-0">
            <div class="card border-0 shadow-lg" style="background-color: #a3a7a6; border-radius: 25px;">
                <div class="card-body p-4 p-md-5 text-center">

                    <div class="bg-dark text-white py-3 px-3 mb-4" style="border-radius: 15px;">
                        <h5 class="mb-1 fw-bold">RECUPERAR CONTRASEÑA</h5>
                        <div class="small text-white-50 fw-semibold">
                            <i class="bi bi-envelope-check-fill me-1"></i>
                            ENVÍO DE ENLACE DE ACCESO
                        </div>
                    </div>

                    <p class="text-dark small text-start mb-4">
                        Ingresa el correo electrónico registrado en tu cuenta de SGAE Prepa 5 y te enviaremos un enlace temporal para crear una nueva contraseña.
                    </p>

                    @if(session('status'))
                        <div class="alert alert-success py-2 rounded-3 small fw-bold text-start">
                            <i class="bi bi-check-circle-fill me-1"></i>
                            {{ session('status') }}
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger py-2 rounded-3 small fw-bold text-start">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            {{ session('error') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger py-2 rounded-3 small fw-bold text-start">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form action="{{ route('password.email') }}" method="POST">
                        @csrf
                        @if(!empty($rolClave))
                            <input type="hidden" name="rol" value="{{ $rolClave }}">
                        @endif

                        <div class="mb-4 text-start">
                            <label for="correo" class="fw-bold text-dark mb-1 ms-2" style="font-size: 0.9rem;">CORREO ELECTRÓNICO</label>
                            <input type="email"
                                   id="correo"
                                   name="correo"
                                   value="{{ old('correo') }}"
                                   placeholder="usuario@ejemplo.com"
                                   class="form-control form-control-lg border-0 shadow-sm"
                                   style="background-color: #d1d5d6; border-radius: 12px;"
                                   required
                                   autofocus>
                        </div>

                        <button type="submit"
                                class="btn btn-lg px-4 fw-bold text-white mb-3 shadow w-100"
                                style="border-radius: 12px; background-color: #198754;">
                            <i class="bi bi-send-fill me-2"></i>ENVIAR ENLACE
                        </button>
                    </form>

                    <div class="pt-3 border-top border-secondary border-opacity-25">
                        @if(!empty($rolClave))
                            <a href="{{ route('login', ['rol' => $rolClave]) }}" class="text-dark fw-semibold small text-decoration-none">
                                <i class="bi bi-arrow-left me-1"></i> Volver al inicio de sesión
                            </a>
                        @else
                            <a href="{{ route('roles') }}" class="text-dark fw-semibold small text-decoration-none">
                                <i class="bi bi-arrow-left me-1"></i> Volver a selección de perfil
                            </a>
                        @endif
                    </div>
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