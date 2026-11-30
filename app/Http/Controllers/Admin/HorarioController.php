<?php

namespace App\Http\Controllers\Admin;

use App\Models\AsignacionAcademica;
use App\Models\Configuracion;
use App\Models\Horario;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HorarioController
{
    private const GRUPOS_PERMITIDOS = ['A', 'B'];

    public function index(Request $request)
    {
        $filtros = $request->validate([
            'semestre' => ['nullable', 'integer', 'between:1,6'],
            'grupo'    => ['nullable', 'string', Rule::in(self::GRUPOS_PERMITIDOS)],
        ]);

        $semestre = (int) ($filtros['semestre'] ?? 1);
        $grupo = strtoupper((string) ($filtros['grupo'] ?? 'A'));

        $periodoActual = $this->obtenerPeriodoActual();
        $periodoAbierto = $this->estaPeriodoAbierto($periodoActual);

        $asignacionesGrupo = collect();
        $mapaHorarios = [];
        $totalHorasGrupo = 0;

        if ($periodoActual !== '') {
            $asignacionesGrupo = AsignacionAcademica::with(['materia', 'docente'])
                ->withCount('horarios')
                ->where('periodo', $periodoActual)
                ->where('grupo', $grupo)
                ->whereHas('materia', fn ($q) => $q->where('semestre', $semestre))
                ->get()
                ->sortBy(fn ($a) => $a->materia?->nombre ?? '')
                ->values();

            $horarios = Horario::with(['asignacion.materia', 'asignacion.docente'])
                ->whereHas('asignacion', function ($q) use ($periodoActual, $grupo, $semestre) {
                    $q->where('periodo', $periodoActual)
                        ->where('grupo', $grupo)
                        ->whereHas('materia', fn ($m) => $m->where('semestre', $semestre));
                })
                ->orderBy('dia_semana')
                ->orderBy('bloque')
                ->get();

            $totalHorasGrupo = $horarios->count();

            foreach ($horarios as $horario) {
                $mapaHorarios[$horario->dia_semana . '-' . $horario->bloque] = $horario;
            }
        }

        $dias = Horario::DIAS;
        $bloques = Horario::BLOQUES;
        $receso = Horario::RECESO;

        return view('admin.horarios.index', compact(
            'semestre',
            'grupo',
            'periodoActual',
            'periodoAbierto',
            'asignacionesGrupo',
            'mapaHorarios',
            'totalHorasGrupo',
            'dias',
            'bloques',
            'receso'
        ));
    }

    public function store(Request $request)
    {
        $periodoActual = $this->obtenerPeriodoActual();

        if (!$this->estaPeriodoAbierto($periodoActual)) {
            return back()->withErrors([
                'horario' => 'No es posible crear bloques horarios porque el periodo escolar no se encuentra abierto.',
            ]);
        }

        $datos = $this->validarBloque($request);

        $asignacion = AsignacionAcademica::with(['materia', 'docente'])
            ->findOrFail($datos['id_asignacion']);

        if ($asignacion->periodo !== $periodoActual || !$asignacion->materia) {
            return back()->withErrors([
                'horario' => 'La asignación seleccionada no pertenece al periodo escolar activo.',
            ]);
        }

        if ($errorConflicto = $this->detectarConflicto($asignacion, (int) $datos['dia_semana'], (int) $datos['bloque'], $periodoActual)) {
            return back()->withInput()->withErrors(['horario' => $errorConflicto]);
        }

        $infoBloque = Horario::datosBloque((int) $datos['bloque']);

        Horario::create([
            'id_asignacion' => $asignacion->id_asignacion,
            'dia_semana'    => (int) $datos['dia_semana'],
            'bloque'        => (int) $datos['bloque'],
            'hora_inicio'   => $infoBloque['inicio'] . ':00',
            'hora_fin'      => $infoBloque['fin'] . ':00',
            'aula'          => isset($datos['aula']) && trim((string) $datos['aula']) !== ''
                ? trim((string) $datos['aula'])
                : null,
        ]);

        return redirect()
            ->route('admin.horarios', [
                'semestre' => $asignacion->materia->semestre,
                'grupo'    => $asignacion->grupo,
            ])
            ->with('success', "Clase de {$asignacion->materia->nombre} agregada el " . Horario::DIAS[(int) $datos['dia_semana']] . " ({$infoBloque['etiqueta']}).");
    }

    public function update(Request $request, int $id_horario)
    {
        $periodoActual = $this->obtenerPeriodoActual();

        if (!$this->estaPeriodoAbierto($periodoActual)) {
            return back()->withErrors([
                'horario' => 'No es posible modificar horarios porque el periodo escolar no se encuentra abierto.',
            ]);
        }

        $horario = Horario::with('asignacion.materia')->findOrFail($id_horario);

        if ($horario->asignacion?->periodo !== $periodoActual) {
            return back()->withErrors([
                'horario' => 'No puedes editar un bloque horario de un periodo escolar cerrado.',
            ]);
        }

        $datos = $this->validarBloque($request);

        $asignacion = AsignacionAcademica::with(['materia', 'docente'])
            ->findOrFail($datos['id_asignacion']);

        if ($asignacion->periodo !== $periodoActual || !$asignacion->materia) {
            return back()->withErrors([
                'horario' => 'La asignación seleccionada no pertenece al periodo escolar activo.',
            ]);
        }

        if ($errorConflicto = $this->detectarConflicto($asignacion, (int) $datos['dia_semana'], (int) $datos['bloque'], $periodoActual, $horario->id_horario)) {
            return back()->withInput()->withErrors(['horario' => $errorConflicto]);
        }

        $infoBloque = Horario::datosBloque((int) $datos['bloque']);

        $horario->update([
            'id_asignacion' => $asignacion->id_asignacion,
            'dia_semana'    => (int) $datos['dia_semana'],
            'bloque'        => (int) $datos['bloque'],
            'hora_inicio'   => $infoBloque['inicio'] . ':00',
            'hora_fin'      => $infoBloque['fin'] . ':00',
            'aula'          => isset($datos['aula']) && trim((string) $datos['aula']) !== ''
                ? trim((string) $datos['aula'])
                : null,
        ]);

        return redirect()
            ->route('admin.horarios', [
                'semestre' => $asignacion->materia->semestre,
                'grupo'    => $asignacion->grupo,
            ])
            ->with('success', "Bloque horario actualizado correctamente ({$asignacion->materia->nombre}).");
    }

    public function destroy(int $id_horario)
    {
        $periodoActual = $this->obtenerPeriodoActual();

        if (!$this->estaPeriodoAbierto($periodoActual)) {
            return back()->withErrors([
                'horario' => 'No es posible eliminar bloques horarios porque el periodo escolar no se encuentra abierto.',
            ]);
        }

        $horario = Horario::with('asignacion.materia')->findOrFail($id_horario);

        if ($horario->asignacion?->periodo !== $periodoActual) {
            return back()->withErrors([
                'horario' => 'No puedes eliminar un bloque horario de un periodo escolar cerrado.',
            ]);
        }

        $semestre = $horario->asignacion?->materia?->semestre ?? 1;
        $grupo = $horario->asignacion?->grupo ?? 'A';
        $materiaNombre = $horario->asignacion?->materia?->nombre ?? 'la clase';
        $diaNombre = $horario->nombreDia();
        $etiqueta = $horario->etiquetaBloque();

        $horario->delete();

        return redirect()
            ->route('admin.horarios', ['semestre' => $semestre, 'grupo' => $grupo])
            ->with('success', "Se retiró {$materiaNombre} del {$diaNombre} ({$etiqueta}).");
    }

    // ==========================================
    // VALIDACIONES Y DETECTOR DE EMPALMES
    // ==========================================

    private function validarBloque(Request $request): array
    {
        return $request->validate([
            'id_asignacion' => ['required', 'integer', 'exists:asignaciones_academicas,id_asignacion'],
            'dia_semana'    => ['required', 'integer', Rule::in(array_keys(Horario::DIAS))],
            'bloque'        => ['required', 'integer', Rule::in(array_keys(Horario::BLOQUES))],
            'aula'          => ['nullable', 'string', 'max:30'],
        ], [
            'id_asignacion.required' => 'Selecciona la materia asignada.',
            'dia_semana.in'          => 'Selecciona un día válido de lunes a viernes.',
            'bloque.in'              => 'Selecciona uno de los 8 bloques horarios oficiales.',
            'aula.max'               => 'El campo aula/salón no debe superar 30 caracteres.',
        ]);
    }

    private function detectarConflicto(
        AsignacionAcademica $asignacion,
        int $diaSemana,
        int $bloque,
        string $periodoActual,
        ?int $ignorarIdHorario = null
    ): ?string {
        $semestre = (int) $asignacion->materia->semestre;
        $grupo = strtoupper((string) $asignacion->grupo);
        $diaTexto = Horario::DIAS[$diaSemana] ?? "Día {$diaSemana}";
        $bloqueTexto = Horario::BLOQUES[$bloque]['etiqueta'] ?? "Bloque {$bloque}";

        // 1. Empalme de GRUPO: mismo semestre + grupo en el mismo día y bloque
        $choqueGrupo = Horario::with(['asignacion.materia', 'asignacion.docente'])
            ->where('dia_semana', $diaSemana)
            ->where('bloque', $bloque)
            ->when($ignorarIdHorario !== null, fn ($q) => $q->where('id_horario', '!=', $ignorarIdHorario))
            ->whereHas('asignacion', function ($q) use ($periodoActual, $grupo, $semestre) {
                $q->where('periodo', $periodoActual)
                    ->where('grupo', $grupo)
                    ->whereHas('materia', fn ($m) => $m->where('semestre', $semestre));
            })
            ->first();

        if ($choqueGrupo) {
            $materiaOcupada = $choqueGrupo->asignacion?->materia?->nombre ?? 'otra materia';

            return "Empalme de grupo: {$semestre}° {$grupo} ya tiene asignada «{$materiaOcupada}» el {$diaTexto} de {$bloqueTexto}.";
        }

        // 2. Empalme de DOCENTE: mismo profesor en otro grupo el mismo día y bloque
        $choqueDocente = Horario::with(['asignacion.materia', 'asignacion.docente'])
            ->where('dia_semana', $diaSemana)
            ->where('bloque', $bloque)
            ->when($ignorarIdHorario !== null, fn ($q) => $q->where('id_horario', '!=', $ignorarIdHorario))
            ->whereHas('asignacion', function ($q) use ($periodoActual, $asignacion) {
                $q->where('periodo', $periodoActual)
                    ->where('id_docente', $asignacion->id_docente);
            })
            ->first();

        if ($choqueDocente) {
            $docente = $asignacion->docente;
            $nombreDocente = $docente
                ? trim("{$docente->nombres} {$docente->apellido_paterno} {$docente->apellido_materno}")
                : 'El docente';
            $otraMateria = $choqueDocente->asignacion?->materia?->nombre ?? 'otra clase';
            $otroSemestre = $choqueDocente->asignacion?->materia?->semestre ?? '?';
            $otroGrupo = $choqueDocente->asignacion?->grupo ?? '?';

            return "Empalme de docente: {$nombreDocente} ya imparte «{$otraMateria}» en {$otroSemestre}° {$otroGrupo} el {$diaTexto} de {$bloqueTexto}.";
        }

        return null;
    }

    private function obtenerPeriodoActual(): string
    {
        return trim((string) (Configuracion::where('clave', 'periodo_actual')->value('valor') ?? ''));
    }

    private function estaPeriodoAbierto(string $periodoActual): bool
    {
        if ($periodoActual === '') {
            return false;
        }

        $estado = Configuracion::where('clave', 'periodo_estado')->value('valor') ?? 'ABIERTO';

        return $estado === 'ABIERTO';
    }
}
