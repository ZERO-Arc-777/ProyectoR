<?php

namespace App\Http\Controllers\Admin;

use App\Models\AsignacionAcademica;
use App\Models\Configuracion;
use App\Models\Materia;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MateriaController
{
    public function index(Request $request)
    {
        $datos =$request->validate([
            'buscar' => 'nullable|string|max:100',
            'estado' => 'nullable|string|in:ACTIVA,INACTIVA',
        ]);

        $buscar = trim($datos['buscar'] ?? '');
        $estado =$datos['estado'] ?? null;

        $materias = Materia::query()
            ->when($buscar !== '', function ($query) use ($buscar) {
                $query->where('nombre', 'LIKE', "\%{$buscar}%");
            })
            ->when($estado !== null, function ($query) use ($estado) {
                $query->where('estado',$estado);
            })
            ->orderBy('semestre', 'asc')
            ->orderBy('nombre', 'asc')
            ->paginate(10)
            ->withQueryString();

        return view(
            'admin.materias.index',
            compact('materias', 'buscar', 'estado')
        );
    }

    public function create()
    {
        return view('admin.materias.creadorM');
    }

    public function store(Request $request)
    {
        $semestre = (int)$request->input('semestre', 0);

        $datos =$request->validate([
            'nombre'   => ['required', 'string', 'max:100'],
            'semestre' => ['required', 'integer', 'between:1,6'],
            'area'     => $semestre >= 5
                ? ['required', 'string', Rule::in(array_keys(Materia::AREAS_ESPECIALIDAD))]
                : ['nullable', 'string', Rule::in(array_keys(Materia::AREAS))],
        ], [
            'area.required' => 'Para materias de 5° y 6° semestre debes seleccionar un área.',
            'area.in'       => 'El área seleccionada no es válida para este semestre.',
        ]);

        $areaFinal = Materia::normalizarAreaParaSemestre(
            (int) $datos['semestre'],$datos['area'] ?? null
        );

        Materia::create([
            'nombre'   => strtoupper(trim($datos['nombre'])),
            'semestre' => (int) $datos['semestre'],
            'area'     => $areaFinal,
            'estado'   => 'ACTIVA',
        ]);

        return redirect()
            ->route('admin.materias')
            ->with('success', 'Materia registrada correctamente.');
    }

    public function edit($id_materia)
    {
        $materia = Materia::findOrFail($id_materia);

        return view('admin.materias.editorM', compact('materia'));
    }

    public function update(Request $request,$id_materia)
    {
        $semestre = (int)$request->input('semestre', 0);

        $datos =$request->validate([
            'nombre'   => ['required', 'string', 'max:100'],
            'semestre' => ['required', 'integer', 'between:1,6'],
            'area'     => $semestre >= 5
                ? ['required', 'string', Rule::in(array_keys(Materia::AREAS_ESPECIALIDAD))]
                : ['nullable', 'string', Rule::in(array_keys(Materia::AREAS))],
            'estado'   => ['required', Rule::in(['ACTIVA', 'INACTIVA'])],
        ], [
            'area.required' => 'Para materias de 5° y 6° semestre debes seleccionar un área.',
            'area.in'       => 'El área seleccionada no es válida para este semestre.',
        ]);

        $materia = Materia::findOrFail($id_materia);$areaFinal = Materia::normalizarAreaParaSemestre(
            (int) $datos['semestre'],$datos['area'] ?? null
        );

        // Evitar dejar asignaciones incompatibles en el periodo escolar abierto
        $periodoActual = trim((string) (Configuracion::where('clave', 'periodo_actual')->value('valor') ?? ''));$periodoEstado = Configuracion::where('clave', 'periodo_estado')->value('valor')
            ?? ($periodoActual !== '' ? 'ABIERTO' : 'CERRADO');

        if ($periodoActual !== '' && $periodoEstado === 'ABIERTO') {$materiaSimulada = new Materia([
                'semestre' => (int) $datos['semestre'],
                'area'     => $areaFinal,
            ]);

            $incompatibles = AsignacionAcademica::where('id_materia',$materia->id_materia)
                ->where('periodo', $periodoActual)
                ->get()
                ->filter(fn ($asig) => !$materiaSimulada->esCompatibleConGrupo((string)$asig->grupo));

            if ($incompatibles->isNotEmpty()) {
                $gruposTexto =$incompatibles
                    ->pluck('grupo')
                    ->map(fn ($g) => "Grupo {$g}")
                    ->unique()
                    ->implode(', ');

                return back()
                    ->withInput()
                    ->withErrors([
                        'area' => 'No puedes cambiar esta materia al área ' . Materia::nombreArea($areaFinal)
                            . " porque ya está asignada a {$gruposTexto} en el periodo abierto ({$periodoActual}). Retira primero esa asignación en Docentes.",
                    ]);
            }
        }

        $materia->update([
            'nombre'   => strtoupper(trim($datos['nombre'])),
            'semestre' => (int) $datos['semestre'],
            'area'     => $areaFinal,
            'estado'   => $datos['estado'],
        ]);

        return redirect()
            ->route('admin.materias')
            ->with('success', 'Materia actualizada correctamente.');
    }
}
