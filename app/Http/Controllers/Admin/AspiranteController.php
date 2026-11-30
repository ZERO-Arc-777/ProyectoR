<?php

namespace App\Http\Controllers\Admin;

use App\Models\Alumno;
use App\Models\Aspirante;
use App\Models\Configuracion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AspiranteController
{
    public function index(Request $request)
    {
        $datos = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'estado' => [
                'nullable',
                'string',
                Rule::in([
                    'TODOS',
                    Aspirante::ESTADO_COMPROBANTE_SUBIDO,
                    Aspirante::ESTADO_ESPERANDO_PAGO,
                    Aspirante::ESTADO_COMPROBANTE_RECHAZADO,
                    Aspirante::ESTADO_INSCRITO,
                    'ALERTA_20',
                ]),
            ],
        ]);

        $buscar = trim((string) ($datos['buscar'] ?? ''));
        $estado = $datos['estado'] ?? 'TODOS';

        $convocatoria = Configuracion::where('clave', 'convocatoria_aspirantes')->value('valor') ?? 'ABIERTA';

        $aspirantes = Aspirante::with('alumno')
            ->where('estado', '!=', Aspirante::ESTADO_DESCARTADO)
            ->when($buscar !== '', function ($query) use ($buscar) {
                $query->where(function ($q) use ($buscar) {
                    $q->where('folio', 'LIKE', "%{$buscar}%")
                        ->orWhere('nombres', 'LIKE', "%{$buscar}%")
                        ->orWhere('apellido_paterno', 'LIKE', "%{$buscar}%")
                        ->orWhere('apellido_materno', 'LIKE', "%{$buscar}%")
                        ->orWhere('curp', 'LIKE', "%{$buscar}%")
                        ->orWhere('correo', 'LIKE', "%{$buscar}%")
                        ->orWhere('tutor_nombre', 'LIKE', "%{$buscar}%");
                });
            })
            ->when($estado !== 'TODOS', function ($query) use ($estado) {
                if ($estado === 'ALERTA_20') {
                    $query->where('alerta_mayor_20', true);
                } else {
                    $query->where('estado', $estado);
                }
            })
            ->orderByRaw("FIELD(estado, 'COMPROBANTE_SUBIDO', 'ESPERANDO_PAGO', 'COMPROBANTE_RECHAZADO', 'INSCRITO')")
            ->orderByDesc('id_aspirante')
            ->paginate(15)
            ->withQueryString();

        $baseActivos = Aspirante::where('estado', '!=', Aspirante::ESTADO_DESCARTADO);

        $contadores = [
            'todos'                 => (clone $baseActivos)->count(),
            'comprobante_subido'    => (clone $baseActivos)->where('estado', Aspirante::ESTADO_COMPROBANTE_SUBIDO)->count(),
            'esperando_pago'        => (clone $baseActivos)->where('estado', Aspirante::ESTADO_ESPERANDO_PAGO)->count(),
            'comprobante_rechazado' => (clone $baseActivos)->where('estado', Aspirante::ESTADO_COMPROBANTE_RECHAZADO)->count(),
            'inscrito'              => (clone $baseActivos)->where('estado', Aspirante::ESTADO_INSCRITO)->count(),
            'alertas_pendientes'    => (clone $baseActivos)
                ->where('alerta_mayor_20', true)
                ->where('alerta_revisada', false)
                ->count(),
            'alertas_total'         => (clone $baseActivos)
                ->where('alerta_mayor_20', true)
                ->count(),
        ];

        return view('admin.aspirantes.index', compact(
            'aspirantes',
            'buscar',
            'estado',
            'convocatoria',
            'contadores'
        ));
    }

    public function toggleConvocatoria()
    {
        $actual = Configuracion::where('clave', 'convocatoria_aspirantes')->value('valor') ?? 'ABIERTA';
        $nuevoEstado = $actual === 'ABIERTA' ? 'CERRADA' : 'ABIERTA';

        Configuracion::updateOrCreate(
            ['clave' => 'convocatoria_aspirantes'],
            ['valor' => $nuevoEstado]
        );

        $mensaje = $nuevoEstado === 'ABIERTA'
            ? 'Convocatoria de aspirantes ABIERTA. El formulario público ya recibe pre-registros.'
            : 'Convocatoria de aspirantes CERRADA. Quienes ya se registraron aún pueden consultar estatus y subir comprobantes.';

        return redirect()
            ->route('admin.aspirantes')
            ->with('success', $mensaje);
    }

    public function verComprobante(int $id_aspirante)
    {
        $aspirante = Aspirante::findOrFail($id_aspirante);

        if (!$aspirante->comprobante_ruta || !Storage::disk('public')->exists($aspirante->comprobante_ruta)) {
            abort(404, 'El archivo de comprobante no se encuentra disponible.');
        }

        return response()->file(Storage::disk('public')->path($aspirante->comprobante_ruta));
    }

    public function rechazarComprobante(Request $request, int $id_aspirante)
    {
        $aspirante = Aspirante::findOrFail($id_aspirante);

        if ($aspirante->estado !== Aspirante::ESTADO_COMPROBANTE_SUBIDO) {
            return back()->withErrors([
                'rechazo' => 'Solo se puede rechazar el comprobante cuando la solicitud está en estado "Por validar".',
            ]);
        }

        $datos = $request->validate([
            'observacion_admin' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'observacion_admin.required' => 'Indica el motivo del rechazo para que el aspirante sepa qué corregir.',
            'observacion_admin.min'      => 'Describe el motivo del rechazo con al menos 5 caracteres.',
        ]);

        $aspirante->update([
            'estado'            => Aspirante::ESTADO_COMPROBANTE_RECHAZADO,
            'observacion_admin' => trim($datos['observacion_admin']),
        ]);

        return back()->with(
            'success',
            "Comprobante de {$aspirante->folio} rechazado. El aspirante verá tu observación y podrá subir un nuevo archivo."
        );
    }

    public function inscribir(Request $request, int $id_aspirante)
    {
        $aspirante = Aspirante::findOrFail($id_aspirante);

        // Regla estricta: nadie puede ser inscrito sin haber subido su comprobante de pago.
        if ($aspirante->estado !== Aspirante::ESTADO_COMPROBANTE_SUBIDO || empty($aspirante->comprobante_ruta)) {
            return back()->withErrors([
                'inscripcion' => 'No es posible inscribir a este aspirante porque aún no ha subido un comprobante de pago por validar.',
            ]);
        }

        $request->merge([
            'matricula' => strtoupper(trim((string) $request->input('matricula', ''))),
            'grupo'     => strtoupper(trim((string) $request->input('grupo', ''))),
            'correo'    => strtolower(trim((string) $request->input('correo', $aspirante->correo ?? ''))),
        ]);

        $datos = $request->validate([
            'matricula' => ['required', 'string', 'max:30', Rule::unique('alumnos', 'matricula')],
            'semestre'  => ['required', 'integer', Rule::in([1, 2, 3, 4, 5, 6])],
            'grupo'     => ['required', 'string', Rule::in(['A', 'B'])],
            'correo'    => ['required', 'email', 'max:100', Rule::unique('usuarios', 'correo')],
        ], [
            'matricula.unique' => 'Esa matrícula ya está asignada a otro alumno.',
            'correo.unique'    => 'Ese correo ya existe en Usuarios. Ajústalo para poder crear la cuenta del alumno.',
            'grupo.in'         => 'El grupo solo puede ser A o B.',
        ]);

        if (Alumno::where('curp', $aspirante->curp)->exists()) {
            return back()->withErrors([
                'inscripcion' => "Ya existe un expediente en Alumnos con la CURP {$aspirante->curp}. Revisa el módulo de Alumnos antes de continuar.",
            ]);
        }

        $semestreFinal = (int) $datos['semestre'];
        $areaFinal = Alumno::areaPorSemestreYGrupo($semestreFinal, $datos['grupo']);
        $contrasenaTemporal = $this->generarContrasenaTemporal();

        $alumnoCreado = DB::transaction(function () use ($aspirante, $datos, $semestreFinal, $areaFinal, $contrasenaTemporal) {
            $usuario = User::create([
                'id_rol'     => 3,
                'nombre'     => $aspirante->nombre_completo,
                'correo'     => $datos['correo'],
                'contrasena' => Hash::make($contrasenaTemporal),
                'estado'     => 'ACTIVO',
            ]);

            $alumno = Alumno::create([
                'id_usuario'       => $usuario->id_usuario,
                'matricula'        => $datos['matricula'],
                'nombres'          => $aspirante->nombres,
                'apellido_paterno' => $aspirante->apellido_paterno,
                'apellido_materno' => $aspirante->apellido_materno,
                'curp'             => $aspirante->curp,
                'fecha_nacimiento' => $aspirante->fecha_nacimiento?->toDateString(),
                'correo'           => $datos['correo'],
                'telefono'         => $aspirante->telefono,
                'semestre'         => $semestreFinal,
                'grupo'            => $datos['grupo'],
                'area'             => $areaFinal,
                'estado'           => 'ACTIVO',
            ]);

            $aspirante->update([
                'correo'            => $datos['correo'],
                'estado'            => Aspirante::ESTADO_INSCRITO,
                'metodo_pago'       => 'COMPROBANTE',
                'id_alumno'         => $alumno->id_alumno,
                'alerta_revisada'   => true,
                'observacion_admin' => null,
            ]);

            return $alumno;
        });

        $etiquetaArea = $alumnoCreado->etiqueta_area;

        return redirect()
            ->route('admin.aspirantes')
            ->with('success', "Pago validado y alumno {$alumnoCreado->matricula} inscrito en {$alumnoCreado->semestre}° {$alumnoCreado->grupo} ({$etiquetaArea}).")
            ->with('credenciales_creadas', [
                'folio'      => $aspirante->folio,
                'nombre'     => $aspirante->nombre_completo,
                'matricula'  => $alumnoCreado->matricula,
                'semestre'   => $alumnoCreado->semestre,
                'grupo'      => $alumnoCreado->grupo,
                'area'       => $etiquetaArea,
                'correo'     => $datos['correo'],
                'contrasena' => $contrasenaTemporal,
            ]);
    }

    public function marcarAlertaRevisada(int $id_aspirante)
    {
        $aspirante = Aspirante::findOrFail($id_aspirante);

        $aspirante->update([
            'alerta_revisada' => true,
        ]);

        return back()->with(
            'success',
            "Notificación de edad (> 20 años) para {$aspirante->folio} marcada como revisada."
        );
    }

    public function destroy(int $id_aspirante)
    {
        $aspirante = Aspirante::findOrFail($id_aspirante);

        if ($aspirante->estado === Aspirante::ESTADO_INSCRITO) {
            return back()->withErrors([
                'eliminar' => 'No se permite eliminar el registro histórico de un aspirante ya inscrito.',
            ]);
        }

        if ($aspirante->comprobante_ruta && Storage::disk('public')->exists($aspirante->comprobante_ruta)) {
            Storage::disk('public')->delete($aspirante->comprobante_ruta);
        }

        $folio = $aspirante->folio;
        $aspirante->delete();

        return back()->with('success', "Solicitud {$folio} eliminada correctamente.");
    }

    private function generarContrasenaTemporal(): string
    {
        $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $codigo = '';
        $max = strlen($alfabeto) - 1;

        for ($i = 0; $i < 6; $i++) {
            $codigo .= $alfabeto[random_int(0, $max)];
        }

        return 'P5-' . $codigo;
    }
}
