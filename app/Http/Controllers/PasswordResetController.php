<?php

namespace App\Http\Controllers;

use App\Mail\RecuperarContrasenaMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class PasswordResetController
{
    private const MINUTOS_EXPIRACION = 60;

    public function mostrarFormularioSolicitud(Request $request, ?string $rol = null)
    {
        if (Auth::check()) {
            $this->destruirSesion($request);
        }

        $rolClave = ($rol !== null && isset(AuthController::ROLES_ACCESO[$rol])) ? $rol : null;

        return view('auth.olvide-contrasena', compact('rolClave'));
    }

    public function enviarEnlace(Request $request)
    {
        if (Auth::check()) {
            $this->destruirSesion($request);
        }

        $datos = $request->validate([
            'correo' => ['required', 'email', 'max:150'],
            'rol'    => ['nullable', 'string'],
        ], [
            'correo.required' => 'Ingresa el correo electrónico registrado en tu cuenta.',
            'correo.email'    => 'Ingresa un correo electrónico con formato válido.',
        ]);

        $correo = strtolower(trim($datos['correo']));
        $mensajeNeutro = 'Si el correo ingresado corresponde a una cuenta activa en el sistema, recibirás en unos instantes un enlace para restablecer tu contraseña.';

        $usuario = User::where('correo', $correo)->first();

        if (!$usuario || strtoupper(trim((string) $usuario->estado)) !== 'ACTIVO') {
            return back()->with('status', $mensajeNeutro);
        }

        $tokenPlano = Str::random(64);

        DB::table('restablecimiento_contrasenas')
            ->where('correo', $correo)
            ->delete();

        DB::table('restablecimiento_contrasenas')->insert([
            'correo'     => $correo,
            'token'      => Hash::make($tokenPlano),
            'created_at' => now(),
        ]);

        $urlRestablecer = route('password.reset', [
            'token'  => $tokenPlano,
            'correo' => $correo,
        ]);

        $nombreRol = match ((int) $usuario->id_rol) {
            1 => 'Administrativo',
            2 => 'Docente',
            3 => 'Estudiante',
            default => 'Usuario',
        };

        try {
            Mail::to($usuario->correo)->send(new RecuperarContrasenaMail(
                nombreUsuario: (string) $usuario->nombre,
                urlRestablecer: $urlRestablecer,
                minutosExpiracion: self::MINUTOS_EXPIRACION,
                nombreRol: $nombreRol,
            ));
        } catch (\Throwable $e) {
            DB::table('restablecimiento_contrasenas')
                ->where('correo', $correo)
                ->delete();

            Log::error('Error al enviar correo de recuperación de contraseña', [
                'correo' => $correo,
                'error'  => $e->getMessage(),
            ]);

            return back()
                ->withInput(['correo' => $correo])
                ->with('error', 'No se pudo enviar el correo en este momento. Verifica la configuración del servidor de correo o intenta nuevamente más tarde.');
        }

        return back()->with('status', $mensajeNeutro);
    }

    public function mostrarFormularioRestablecer(Request $request, string $token)
    {
        if (Auth::check()) {
            $this->destruirSesion($request);
        }

        $correo = strtolower(trim((string) $request->query('correo', '')));
        $enlaceValido = false;
        $motivoInvalido = 'El enlace de recuperación no es válido o ya fue utilizado.';

        if ($correo !== '') {
            $registro = DB::table('restablecimiento_contrasenas')
                ->where('correo', $correo)
                ->first();

            if ($registro) {
                if ($this->tokenExpirado($registro->created_at)) {
                    DB::table('restablecimiento_contrasenas')
                        ->where('correo', $correo)
                        ->delete();
                    $motivoInvalido = 'Este enlace de recuperación ya caducó. Solicita uno nuevo para continuar.';
                } elseif (Hash::check($token, (string) $registro->token)) {
                    $enlaceValido = true;
                }
            }
        }

        return view('auth.restablecer-contrasena', compact(
            'token',
            'correo',
            'enlaceValido',
            'motivoInvalido'
        ));
    }

    public function actualizarContrasena(Request $request)
    {
        if (Auth::check()) {
            $this->destruirSesion($request);
        }

        $datos = $request->validate([
            'token'    => ['required', 'string'],
            'correo'   => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ], [
            'password.required'  => 'Ingresa tu nueva contraseña.',
            'password.min'       => 'La nueva contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
        ]);

        $correo = strtolower(trim($datos['correo']));

        $registro = DB::table('restablecimiento_contrasenas')
            ->where('correo', $correo)
            ->first();

        if (!$registro || !Hash::check($datos['token'], (string) $registro->token)) {
            return redirect()
                ->route('password.request')
                ->with('error', 'El enlace de recuperación no es válido o ya fue utilizado. Solicita uno nuevo.');
        }

        if ($this->tokenExpirado($registro->created_at)) {
            DB::table('restablecimiento_contrasenas')
                ->where('correo', $correo)
                ->delete();

            return redirect()
                ->route('password.request')
                ->with('error', 'El enlace de recuperación ha caducado. Solicita uno nuevo.');
        }

        $usuario = User::where('correo', $correo)->first();

        if (!$usuario || strtoupper(trim((string) $usuario->estado)) !== 'ACTIVO') {
            DB::table('restablecimiento_contrasenas')
                ->where('correo', $correo)
                ->delete();

            return redirect()
                ->route('roles')
                ->with('error', 'Tu cuenta no se encuentra activa. Comunícate con Control Escolar.');
        }

        $usuario->contrasena = Hash::make($datos['password']);
        $usuario->save();

        DB::table('restablecimiento_contrasenas')
            ->where('correo', $correo)
            ->delete();

        $rolLogin = match ((int) $usuario->id_rol) {
            1 => 'admin',
            2 => 'docente',
            3 => 'alumno',
            default => null,
        };

        if ($rolLogin !== null) {
            return redirect()
                ->route('login', ['rol' => $rolLogin])
                ->with('status', 'Contraseña actualizada correctamente. Ya puedes iniciar sesión con tu nueva clave.');
        }

        return redirect()
            ->route('roles')
            ->with('info', 'Contraseña actualizada correctamente.');
    }

    private function tokenExpirado(?string $createdAt): bool
    {
        if (!$createdAt) {
            return true;
        }

        return Carbon::parse($createdAt)
            ->addMinutes(self::MINUTOS_EXPIRACION)
            ->isPast();
    }

    private function destruirSesion(Request $request): void
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
