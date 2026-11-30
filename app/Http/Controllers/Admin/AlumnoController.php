<?php

namespace App\Http\Controllers\Admin;

use App\Models\Alumno;
use App\Models\Calificacion;
use App\Models\Configuracion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AlumnoController
{
    public function index(Request $request)
    {
        $datos = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', 'string', Rule::in(['ACTIVO', 'INACTIVO', 'BAJA', 'EGRESADO'])],
        ]);

        $buscar = trim($datos['buscar'] ?? '');
        $estado = $datos['estado'] ?? null;

        $alumnos = Alumno::with('usuario')
            ->when($buscar !== '', function ($query) use ($buscar) {
                $query->where(function ($q) use ($buscar) {
                    $q->where('matricula', 'LIKE', "%{$buscar}%")
                        ->orWhere('nombres', 'LIKE', "%{$buscar}%")
                        ->orWhere('apellido_paterno', 'LIKE', "%{$buscar}%")
                        ->orWhere('apellido_materno', 'LIKE', "%{$buscar}%")
                        ->orWhere('curp', 'LIKE', "%{$buscar}%");
                });
            })
            ->when($estado !== null, function ($query) use ($estado) {
                if ($estado === 'INACTIVO') {
                    $query->where('estado', '!=', 'ACTIVO');
                } else {
                    $query->where('estado', $estado);
                }
            })
            ->orderBy('matricula', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('admin.alumnos.index', compact('alumnos', 'buscar', 'estado'));
    }

    public function create()
    {
        $usuariosOcupados = Alumno::whereNotNull('id_usuario')
            ->pluck('id_usuario')
            ->toArray();

        $usuarios = User::where('id_rol', 3)
            ->whereNotIn('id_usuario', $usuariosOcupados)
            ->get();

        return view('admin.alumnos.create', compact('usuarios'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'curp'  => strtoupper(trim((string) $request->input('curp', ''))),
            'grupo' => strtoupper(trim((string) $request->input('grupo', ''))),
            'area'  => $request->filled('area') ? strtoupper(trim((string) $request->input('area'))) : null,
        ]);

        $datos = $request->validate([
            'id_usuario' => [
                'required',
                'integer',
                Rule::exists('usuarios', 'id_usuario')->where('id_rol', 3),
                Rule::unique('alumnos', 'id_usuario'),
            ],
            'matricula' => [
                'required',
                'string',
                'max:30',
                Rule::unique('alumnos', 'matricula'),
            ],
            'nombres' => ['required', 'string', 'max:100'],
            'apellido_paterno' => ['required', 'string', 'max:100'],
            'apellido_materno' => ['nullable', 'string', 'max:100'],
            'curp' => [
                'required',
                'string',
                'size:18',
                'regex:/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[A-Z0-9][0-9]$/',
                Rule::unique('alumnos', 'curp'),
            ],
            'semestre' => ['required', 'integer', Rule::in([1, 2, 3, 4, 5, 6])],
            'grupo' => ['required', 'string', Rule::in(['A', 'B'])],
            'area' => ['nullable', 'string', Rule::in(array_keys(Alumno::AREAS))],
        ]);

        [$grupoFinal, $areaFinal] = $this->sincronizarGrupoYArea(
            (int) $datos['semestre'],
            $datos['grupo'],
            $datos['area'] ?? null
        );

        Alumno::create([
            ...$datos,
            'grupo'  => $grupoFinal,
            'area'   => $areaFinal,
            'estado' => 'ACTIVO',
        ]);

        return redirect()
            ->route('admin.alumnos')
            ->with('success', 'Expediente de alumno creado correctamente.');
    }

    public function edit($id)
    {
        $alumno = Alumno::where('matricula', $id)->firstOrFail();

        $usuariosOcupados = Alumno::whereNotNull('id_usuario')
            ->where('matricula', '!=', $id)
            ->pluck('id_usuario')
            ->toArray();

        $usuarios = User::where('id_rol', 3)
            ->whereNotIn('id_usuario', $usuariosOcupados)
            ->get();

        $estadoBloqueo = $this->evaluarBloqueoAcademico($alumno);

        return view('admin.alumnos.editorA', [
            'alumno'                 => $alumno,
            'usuarios'               => $usuarios,
            'periodoActual'          => $estadoBloqueo['periodo_actual'],
            'periodoAbierto'         => $estadoBloqueo['periodo_abierto'],
            'cantidadCalifsPeriodo'  => $estadoBloqueo['calificaciones_periodo'],
            'bloqueoCambioAcademico' => $estadoBloqueo['bloqueado'],
        ]);
    }

    public function update(Request $request, $id)
    {
        $alumno = Alumno::where('matricula', $id)->firstOrFail();

        if (!$request->exists('matricula')) {
            $request->merge(['matricula' => $alumno->matricula]);
        }

        $request->merge([
            'curp'  => strtoupper(trim((string) $request->input('curp', ''))),
            'grupo' => strtoupper(trim((string) $request->input('grupo', $alumno->grupo))),
            'area'  => $request->filled('area') ? strtoupper(trim((string) $request->input('area'))) : null,
        ]);

        $datos = $request->validate([
            'id_usuario' => [
                'required',
                'integer',
                Rule::exists('usuarios', 'id_usuario')->where('id_rol', 3),
                Rule::unique('alumnos', 'id_usuario')->ignore($alumno->id_alumno, 'id_alumno'),
            ],
            'matricula' => [
                'required',
                'string',
                'max:30',
                Rule::unique('alumnos', 'matricula')->ignore($alumno->id_alumno, 'id_alumno'),
            ],
            'nombres' => ['required', 'string', 'max:100'],
            'apellido_paterno' => ['required', 'string', 'max:100'],
            'apellido_materno' => ['nullable', 'string', 'max:100'],
            'curp' => [
                'required',
                'string',
                'size:18',
                'regex:/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[A-Z0-9][0-9]$/',
                Rule::unique('alumnos', 'curp')->ignore($alumno->id_alumno, 'id_alumno'),
            ],
            'semestre' => ['required', 'integer', Rule::in([1, 2, 3, 4, 5, 6])],
            'grupo' => ['required', 'string', Rule::in(['A', 'B'])],
            'area' => ['nullable', 'string', Rule::in(array_keys(Alumno::AREAS))],
            'estado' => ['sometimes', 'required', Rule::in(['ACTIVO', 'BAJA', 'EGRESADO'])],
        ]);

        $semestreNuevo = (int) $datos['semestre'];
        [$grupoFinal, $areaFinal] = $this->sincronizarGrupoYArea(
            $semestreNuevo,
            $datos['grupo'],
            $datos['area'] ?? null
        );

        $areaActual = $alumno->area ?: Alumno::areaPorSemestreYGrupo((int) $alumno->semestre, (string) $alumno->grupo);
        $cambioAcademico = $semestreNuevo !== (int) $alumno->semestre
            || $grupoFinal !== strtoupper((string) $alumno->grupo)
            || $areaFinal !== $areaActual;

        if ($cambioAcademico) {
            $estadoBloqueo = $this->evaluarBloqueoAcademico($alumno);

            if ($estadoBloqueo['bloqueado']) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'area' => "No se puede modificar el semestre, grupo o área de este alumno porque ya tiene {$estadoBloqueo['calificaciones_periodo']} calificación(es) registrada(s) en el periodo escolar abierto ({$estadoBloqueo['periodo_actual']}).",
                    ]);
            }
        }

        $datos['semestre'] = $semestreNuevo;
        $datos['grupo'] = $grupoFinal;
        $datos['area'] = $areaFinal;

        $alumno->fill($datos);
        $alumno->save();

        return redirect()
            ->route('admin.alumnos')
            ->with('success', 'Expediente de alumno modificado correctamente.');
    }

    /**
     * Sincroniza grupo y área de forma consistente:
     * - 1° a 4°: siempre TRONCO_COMUN, conservando grupo A o B.
     * - 5° y 6°: SOCIALES <=> Grupo A | FISICO_MATEMATICO <=> Grupo B.
     */
    private function sincronizarGrupoYArea(int $semestre, string $grupo, ?string $areaSolicitada): array
    {
        $grupoLimpio = strtoupper(trim($grupo)) === 'B' ? 'B' : 'A';

        if ($semestre <= 4) {
            return [$grupoLimpio, Alumno::AREA_TRONCO_COMUN];
        }

        if ($areaSolicitada !== null && array_key_exists($areaSolicitada, Alumno::AREAS_ESPECIALIDAD)) {
            $grupoPorArea = Alumno::grupoPorArea($areaSolicitada) ?? $grupoLimpio;

            return [$grupoPorArea, $areaSolicitada];
        }

        return [$grupoLimpio, Alumno::areaPorSemestreYGrupo($semestre, $grupoLimpio)];
    }

    /**
     * Determina si el alumno tiene bloqueado el cambio de semestre, grupo o área.
     * Solo se bloquea cuando hay un periodo ABIERTO y el alumno ya tiene calificaciones en él.
     */
    private function evaluarBloqueoAcademico(Alumno $alumno): array
    {
        $periodoActual = trim((string) (Configuracion::where('clave', 'periodo_actual')->value('valor') ?? ''));
        $periodoEstado = Configuracion::where('clave', 'periodo_estado')->value('valor')
            ?? ($periodoActual !== '' ? 'ABIERTO' : 'CERRADO');

        $periodoAbierto = ($periodoActual !== '' && $periodoEstado === 'ABIERTO');
        $calificacionesPeriodo = 0;

        if ($periodoAbierto) {
            $calificacionesPeriodo = Calificacion::where('id_alumno', $alumno->id_alumno)
                ->where('periodo', $periodoActual)
                ->count();
        }

        return [
            'periodo_actual'         => $periodoActual,
            'periodo_abierto'        => $periodoAbierto,
            'calificaciones_periodo' => $calificacionesPeriodo,
            'bloqueado'              => $periodoAbierto && $calificacionesPeriodo > 0,
        ];
    }
}
