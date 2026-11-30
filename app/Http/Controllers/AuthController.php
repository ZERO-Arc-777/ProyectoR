<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController
{
    public const ROLES_ACCESO = [
        'admin' => [
            'id'     => 1,
            'titulo' => 'ADMINISTRATIVO',
            'icono'  => 'bi-shield-lock-fill',
            'ruta'   => 'admin.dashboard',
        ],
        'docente' => [
            'id'     => 2,
            'titulo' => 'DOCENTES',
            'icono'  => 'bi-person-workspace',
            'ruta'   => 'docente.dashboard',
        ],
        'alumno' => [
            'id'     => 3,
            'titulo' => 'ESTUDIANTE',
            'icono'  => 'bi-mortarboard-fill',
            'ruta'   => 'alumno.dashboard',
        ],
    ];

    public function mostrarRoles(Request $request)
    {
        $sesionCerradaPorSeguridad = false;

        if (Auth::check()) {
            $this->destruirSesion($request);
            $sesionCerradaPorSeguridad = true;
        }

        return view('auth.roles', compact('sesionCerradaPorSeguridad'));
    }

    public function mostrarLogin(Request $request, ?string $rol = null)
    {
        if (Auth::check()) {
            $this->destruirSesion($request);
        }

        if ($rol === null || !isset(self::ROLES_ACCESO[$rol])) {
            return redirect()
                ->route('roles')
                ->with('info', 'Selecciona tu perfil para iniciar sesión.');
        }

        $rolClave = $rol;
        $rolInfo = self::ROLES_ACCESO[$rol];

        return view('logeo', compact('rolClave', 'rolInfo'));
    }

    public function iniciarSesion(Request $request, ?string $rol = null)
    {
        if (Auth::check()) {
            $this->destruirSesion($request);
        }

        $rolClave = $rol ?? (string) $request->input('rol', '');

        if (!isset(self::ROLES_ACCESO[$rolClave])) {
            return redirect()
                ->route('roles')
                ->with('error', 'Selecciona un perfil válido antes de iniciar sesión.');
        }

        $request->validate([
            'username' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Ingresa tu correo electrónico.',
            'password.required' => 'Ingresa tu contraseña.',
        ]);

        $correo = strtolower(trim((string) $request->input('username')));
        $contrasena = (string) $request->input('password');
        $rolEsperado = self::ROLES_ACCESO[$rolClave];

        $usuario = User::where('correo', $correo)->first();

        if (!$usuario || !Hash::check($contrasena, (string) $usuario->contrasena)) {
            return back()
                ->withInput(['username' => $correo])
                ->with('error', 'Correo electrónico o contraseña incorrectos.');
        }

        if (strtoupper(trim((string) $usuario->estado)) !== 'ACTIVO') {
            return back()
                ->withInput(['username' => $correo])
                ->with('error', 'Tu cuenta de usuario se encuentra inactiva. Comunícate con Control Escolar.');
        }

        if ((int) $usuario->id_rol !== $rolEsperado['id']) {
            return back()
                ->withInput(['username' => $correo])
                ->with('error', "Esta cuenta no corresponde al acceso de {$rolEsperado['titulo']}. Regresa a la selección de perfil e ingresa por el módulo correcto.");
        }

        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect()->route($rolEsperado['ruta']);
    }

    public function cerrarSesion(Request $request)
    {
        $this->destruirSesion($request);

        return redirect()
            ->route('roles')
            ->with('info', 'Sesión cerrada correctamente.');
    }

    private function destruirSesion(Request $request): void
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
